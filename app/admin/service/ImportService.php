<?php
namespace app\admin\service;

use app\admin\controller\Base;
use think\facade\Db;
use think\facade\Filesystem;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use app\common\model\goods\Goods;
use app\common\model\seller\Seller;
use app\common\model\ImportTask;
use think\Exception;
use ZipArchive;
use TCPDF;
use setasign\Fpdi\Tcpdf\Fpdi;

class ImportService extends Base
{
    protected $createdCount = 0;
    protected $updatedCount = 0;
    // 记录当前 Excel 每行从单元格内嵌图抽出的图纸文件（sheet行 => [ppdf|img2d|img3d => /storage 地址]）
    protected $embeddedMap = [];
    // 列映射配置
    protected $columnMap = [
        'sku' => 'A',          // A列: SKU 唯一
        'seller_id' => 'B',     // B列: 供应商ID
        'name' => 'C',          // C列: 产品名称
        'cate_str' => 'D',      // D列: 分类(大类|子类)
        'price' => 'E',         // E列: 未税/含税单价
        'original_price' => 'F', // F列: 交期
        'moq' => 'G',          // G列: 最小起订量
        'bzs' => 'H',          // H列: 最小包装数量
        'bzdw' => 'I',         // I列: 包装单位
        'epdf' => 'J',         // J列: PDF图纸
        'img2d' => 'K',        // K列: CAD图纸
        'img3d' => 'L'         // L列: 3D图纸
    ];

    protected $fieldNameMap = [
        'logoimg' => '产品LOGO',
        'slider_image' => '轮播图',
        'epdf' => '工程PDF',
        'ppdf' => '产品PDF',
        'img2d' => '2D图纸',
        'img3d' => '3D模型',
        'sgsimg' => 'SGS证书',
        'comimg' => '质量承诺书'
    ];


    // 需要处理的文件字段

    protected $fileFields = [
        'logoimg', 'epdf', 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg',
        'slider_image' // 新增slider_image字段
    ];

    public function __construct()
    {
        // 只有在 Web 环境中才调用父类构造函数
        if (!extension_loaded('swoole')) {
            parent::__construct();
        }
        // 在 Swoole 任务环境中跳过父类构造
    }


    // 必传文件字段
    public function getFieldNameMap(): array
    {
        return $this->fieldNameMap;
    }

    /**
     * 依据表头文字自动识别各字段所在列，兼容不同列序、缺列的模板
     * （替代原先固定 A-L 列号：列序一变就会整体错位）
     * @param object $sheet
     * @return void
     */
    protected function buildColumnMapFromHeader($sheet)
    {
        // 每个商品字段对应一组可识别的表头关键词（命中即定位该列）
        $keywordMap = [
            'sku' => ['SKU', '产品料号', '料号'],
            'seller_id' => ['供应商', '供货商'],
            'name' => ['产品名称', '商品名称', '名称'],
            'cate_str' => ['分类', '类目'],
            'price' => ['单价', '含税价', '未税', '价格', '出厂价', '基本价'],
            'original_price' => ['交期', '生产周期'],
            'moq' => ['起订量', 'MOQ'],
            'bzs' => ['包装数量', '最小包装', '起批量'],
            'bzdw' => ['包装单位', '包装方式', '单位'],
            'epdf' => ['PDF'],
            'img2d' => ['CAD', '2D'],
            'img3d' => ['3D'],
        ];

        // 读取表头行（第 1 行）
        $headers = [];
        $row = $sheet->getRowIterator(1, 1)->current();
        if ($row) {
            foreach ($row->getCellIterator() as $cell) {
                $coord = $cell->getCoordinate();
                if (!preg_match('/^([A-Z]+)/', $coord, $m)) {
                    continue;
                }
                $col = $m[1];
                $val = trim((string) $cell->getValue());
                if ($val === '') {
                    continue;
                }
                // 归一化：去掉所有空白与换行、统一大写，便于关键词匹配
                $headers[$col] = mb_strtoupper(preg_replace('/\s+/u', '', $val));
            }
        }

        $newMap = [];
        $used = [];
        foreach ($keywordMap as $field => $keys) {
            foreach ($headers as $col => $norm) {
                if (isset($used[$col])) {
                    continue;
                }
                foreach ($keys as $kw) {
                    $kwU = mb_strtoupper($kw);
                    if ($norm === $kwU || mb_strpos($norm, $kwU) !== false) {
                        $newMap[$field] = $col;
                        $used[$col] = true;
                        continue 3;
                    }
                }
            }
        }

        $this->columnMap = $newMap;
    }

    /**
     * 抽取 Excel 单元格内嵌图片（别人粘贴进单元格的图纸），并转换为可显示/可下载文件存入 storage。
     * 规则：I列图->ppdf、J列图(CAD)->img2d、K列图(3D)->img3d；每行每格只取第 1 张。
     * 说明：粘贴进 Excel 的图底层多为 EMF，需用 LibreOffice(soffice) 转成 PNG；
     *       若为 PNG/JPG 则直接使用。
     * @param string $filePath Excel文件绝对路径
     * @return array [sheet行号 => [字段 => '/storage/...地址']]
     */
    protected function buildEmbeddedImageMap(string $filePath): array
    {
        $map = [];
        if (!class_exists('ZipArchive')) {
            return $map;
        }

        $zip = new \ZipArchive();
        if (@$zip->open($filePath) !== true) {
            return $map;
        }

        // 定位 VML 图片定义与 rels
        $vmlPath = null;
        $relsPath = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($vmlPath === null && preg_match('~^xl/drawings/vmlDrawing\d+\.vml$~', $n)) {
                $vmlPath = $n;
            }
            if ($relsPath === null && preg_match('~^xl/drawings/_rels/vmlDrawing\d+\.vml\.rels$~', $n)) {
                $relsPath = $n;
            }
        }
        if ($vmlPath === null || $relsPath === null) {
            $zip->close();
            return $map;
        }

        $vml = (string)$zip->getFromName($vmlPath);
        $rels = (string)$zip->getFromName($relsPath);

        // relId -> media 文件
        $rid2target = [];
        if (preg_match_all('~<Relationship[^>]*Id="([^"]+)"[^>]*Target="([^"]+)"~', $rels, $m, PREG_SET_ORDER)) {
            foreach ($m as $mm) {
                $rid2target[$mm[1]] = $mm[2];
            }
        }
        if (!preg_match_all('~<v:shape\b.*?</v:shape>~s', $vml, $shapes, PREG_SET_ORDER)) {
            $zip->close();
            return $map;
        }

        // 目标列：0-based I=8(ppdf) J=9(img2d) K=10(img3d)
        $colField = [8 => 'ppdf', 9 => 'img2d', 10 => 'img3d'];

        $uniq = uniqid();
        $inDir = sys_get_temp_dir() . '/zzemf_' . $uniq;
        $outDir = sys_get_temp_dir() . '/zzpng_' . $uniq;
        @mkdir($inDir, 0777, true);
        @mkdir($outDir, 0777, true);

        $jobs = []; // key(row|field) => ['src'=>文件,'ext'=>扩展名]
        foreach ($shapes as $s) {
            $blk = $s[0];
            if (!preg_match('~<v:imagedata[^>]*o:relid="([^"]+)"~', $blk, $r)) {
                if (!preg_match('~<v:imagedata[^>]*r:id="([^"]+)"~', $blk, $r)) {
                    continue;
                }
            }
            $rid = $r[1];
            if (!isset($rid2target[$rid])) {
                continue;
            }
            if (!preg_match('~<x:Anchor>([^<]+)</x:Anchor>~', $blk, $a)) {
                continue;
            }
            $tok = preg_split('/[\s,]+/', trim($a[1]));
            if (count($tok) < 3) {
                continue;
            }
            $startCol = (int)$tok[0];
            $startRow = (int)$tok[2];
            if (!isset($colField[$startCol])) {
                continue;
            }
            $field = $colField[$startCol];
            $sheetRow = $startRow + 1; // anchor 0-based 行 -> Excel 1-based 行
            $key = $sheetRow . '|' . $field;
            if (isset($jobs[$key])) {
                continue; // 每格只取第 1 张
            }
            $target = $rid2target[$rid];
            $mediaName = basename($target);
            $ext = strtolower(pathinfo($mediaName, PATHINFO_EXTENSION));
            $data = $zip->getFromName('xl/media/' . $mediaName);
            if ($data === false) {
                continue;
            }
            $srcPath = $inDir . '/' . preg_replace('/[^A-Za-z0-9]/', '_', $field) . '_' . $startRow . '.' . $ext;
            file_put_contents($srcPath, $data);
            $jobs[$key] = ['src' => $srcPath, 'ext' => $ext];
        }
        $zip->close();

        $done = []; // key(row|field) => 可用图像文件路径
        $emfFiles = [];
        foreach ($jobs as $k => $j) {
            if (in_array($j['ext'], ['emf', 'wmf'], true)) {
                $emfFiles[] = $j['src'];
            } else {
                $done[$k] = $j['src'];
            }
        }
        if ($emfFiles) {
            $profDir = $inDir . '/lo_prof';
            $cmd = 'HOME=' . escapeshellarg($inDir)
                . ' soffice --headless --norestore --nolockcheck'
                . ' -env:UserInstallation=' . escapeshellarg('file://' . $profDir)
                . ' --convert-to png --outdir ' . escapeshellarg($outDir) . ' '
                . implode(' ', array_map('escapeshellarg', $emfFiles)) . ' 2>&1';
            exec($cmd, $execOut, $rc);
            foreach ($jobs as $k => $j) {
                if (!in_array($j['ext'], ['emf', 'wmf'], true)) {
                    continue;
                }
                $bn = pathinfo($j['src'], PATHINFO_FILENAME);
                $png = $outDir . '/' . $bn . '.png';
                if (file_exists($png)) {
                    $done[$k] = $png;
                }
            }
        }

        if ($done) {
            $disk = \think\facade\Filesystem::disk('public');
            $yn = date('Ym');
            foreach ($done as $key => $png) {
                $parts = explode('|', $key);
                $row = (int)$parts[0];
                $field = $parts[1];
                $bytes = @file_get_contents($png);
                if ($bytes === false) {
                    continue;
                }
                $saveName = $field . '_' . md5($key . $uniq) . '.png';
                $rel = 'files/' . $yn . '/' . $saveName;
                try {
                    $disk->put($rel, $bytes);
                    $map[$row][$field] = '/storage/' . $rel;
                } catch (\Throwable $e) {
                    // 存盘失败则跳过，避免打断整次导入
                }
            }
        }

        // 清理临时目录
        foreach ([$inDir, $outDir] as $d) {
            if (is_dir($d)) {
                $it = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($d, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST
                );
                foreach ($it as $f) {
                    @unlink($f->getPathname());
                }
                @rmdir($d);
            }
        }

        return $map;
    }

    /**
     * 抽取 Excel 单元格内嵌的 OLE 原始图纸文件（PDF/DWG/IGS/STP/STEP 等）。
     * Excel 将贴入单元格的图纸以 OLE 复合对象存入 xl/embeddings/oleObject*.bin：
     *   - 普通包类(dwg/igs/stp/step)：流 \x01Ole10Native，内含原文件名与文件数据；
     *   - PDF(Acrobat)：流 CONTENTS 即原始 PDF。
     * 列→商品字段按第 1 行表头文字定位：含"PDF"→ppdf、含"CAD/2D"→img2d、含"3D"→img3d。
     * 这样能兼容 A-K 模板(I/J/K)及列位略有变化的同类文件，不依赖固定列号。
     * @param string $filePath 上传的 xlsx 绝对路径
     * @param object $sheet    PhpSpreadsheet 工作表（用于读表头）
     * @return array [Excel行号 => [字段 => ['name'=>..,'ext'=>..,'data'=>..]]]
     */
    protected function extractOleDrawings(string $filePath, $sheet): array
    {
        $result = [];
        if (!class_exists('ZipArchive')) {
            return $result;
        }

        // 表头列字母 -> 图纸字段
        $headerField = [];
        foreach ($sheet->getRowIterator(1, 1) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $h = mb_strtoupper(trim((string) $cell->getValue()));
                if ($h === '') {
                    continue;
                }
                $col = $cell->getColumn();
                if (mb_strpos($h, 'PDF') !== false) {
                    $headerField[$col] = 'ppdf';
                } elseif (mb_strpos($h, 'CAD') !== false || mb_strpos($h, '2D') !== false) {
                    $headerField[$col] = 'img2d';
                } elseif (mb_strpos($h, '3D') !== false) {
                    $headerField[$col] = 'img3d';
                }
            }
        }
        if (!$headerField) {
            return $result;
        }

        $zip = new \ZipArchive();
        if (@$zip->open($filePath) !== true) {
            return $result;
        }

        $relsXml = null;
        $sheetXml = null;
        $vml = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($relsXml === null && preg_match('~^xl/worksheets/_rels/sheet1\.xml\.rels$~', $n)) {
                $relsXml = $zip->getFromName($n);
            }
            if ($sheetXml === null && preg_match('~^xl/worksheets/sheet1\.xml$~', $n)) {
                $sheetXml = $zip->getFromName($n);
            }
            if ($vml === null && preg_match('~^xl/drawings/vmlDrawing\d+\.vml$~', $n)) {
                $vml = $zip->getFromName($n);
            }
        }
        if ($sheetXml === null || $relsXml === null || $vml === null) {
            $zip->close();
            return $result;
        }

        // relId -> oleObject*.bin
        $relId2bin = [];
        if (preg_match_all('~<Relationship[^>]*Id="([^"]+)"[^>]*Type="[^"]*oleObject"[^>]*Target="([^"]+)"~', $relsXml, $m, PREG_SET_ORDER)) {
            foreach ($m as $mm) {
                $relId2bin[$mm[1]] = basename($mm[2]);
            }
        }
        if (!$relId2bin) {
            $zip->close();
            return $result;
        }

        // vml shape id -> (row0, col0)
        $shapeAnchor = [];
        if (preg_match_all('~id="_x0000_s(\d+)"[\s\S]*?<x:Anchor>\s*([\d,\s]+?)\s*</x:Anchor>~', $vml, $ma, PREG_SET_ORDER)) {
            foreach ($ma as $a) {
                $vals = preg_split('/[\s,]+/', trim($a[2]));
                if (count($vals) >= 4) {
                    $shapeAnchor[(int) $a[1]] = ['row' => (int) $vals[2], 'col' => (int) $vals[0]];
                }
            }
        }

        // oleObject: shapeId -> r:id
        $oleShapes = [];
        if (preg_match_all('~<oleObject[^>]*shapeId="(\d+)"[^>]*r:id="([^"]+)"~', $sheetXml, $mo, PREG_SET_ORDER)) {
            foreach ($mo as $oo) {
                $oleShapes[(int) $oo[1]] = $oo[2];
            }
        }

        $colLetters = range('A', 'Z');
        foreach ($oleShapes as $shape => $rid) {
            if (!isset($relId2bin[$rid]) || !isset($shapeAnchor[$shape])) {
                continue;
            }
            $c0 = $shapeAnchor[$shape]['col'];
            $r0 = $shapeAnchor[$shape]['row'];
            $colLetter = isset($colLetters[$c0]) ? $colLetters[$c0] : '';
            if ($colLetter === '' || !isset($headerField[$colLetter])) {
                continue;
            }
            $field = $headerField[$colLetter];
            $bin = $zip->getFromName('xl/embeddings/' . $relId2bin[$rid]);
            if ($bin === false) {
                continue;
            }
            $info = $this->oleObjectInfo($bin);
            if ($info === null) {
                continue;
            }
            $excelRow = $r0 + 1;
            if (isset($result[$excelRow][$field])) {
                continue; // 每格只取 1 个
            }
            $result[$excelRow][$field] = $info;
        }

        $zip->close();
        return $result;
    }

    /**
     * 解析单个 oleObject*.bin，返回原始图纸信息。
     * @param string $bin oleObject 二进制内容
     * @return array|null ['name'=>原始文件名,'ext'=>扩展名,'data'=>文件字节]
     */
    protected function oleObjectInfo(string $bin): ?array
    {
        $st = $this->cfbReadStream($bin, "\x01Ole10Native");
        if ($st !== null) {
            $name = '';
            $nul = strpos($st, "\x00", 6);
            if ($nul !== false) {
                $name = substr($st, 6, $nul - 6);
            }
            $ext = '';
            $dot = strrpos($name, '.');
            if ($dot !== false) {
                $ext = strtolower(substr($name, $dot + 1));
            }
            $data = $this->oleEmbeddedContent($st, $ext);
            if ($data === null) {
                return null;
            }
            return ['name' => $name, 'ext' => $ext !== '' ? $ext : 'bin', 'data' => $data];
        }

        $cont = $this->cfbReadStream($bin, 'CONTENTS');
        if ($cont !== null) {
            return ['name' => '', 'ext' => substr($cont, 0, 4) === '%PDF' ? 'pdf' : 'bin', 'data' => $cont];
        }

        return null;
    }

    /**
     * 从 OLE CFB 复合文件按数据流名读取内容。
     */
    protected function cfbReadStream(string $bin, string $want): ?string
    {
        if (strlen($bin) < 512 || strncmp($bin, "\xd0\xcf\x11\xe0\xa1\xb1\x1a\xe1", 8) !== 0) {
            return null;
        }
        $ss = 1 << ord($bin[30]);
        $cutoff = unpack('V', substr($bin, 56, 4))[1];
        $sect = function ($sid) use ($bin, $ss) {
            $o = 512 + $sid * $ss;
            return substr($bin, $o, $ss);
        };
        $difat = unpack('V109', substr($bin, 76, 436)) ?: [];
        $fatSects = [];
        foreach ($difat as $v) {
            if ($v != 0xFFFFFFFE && $v != 0xFFFFFFFF && $v != 0xFFFFFFFD) {
                $fatSects[] = $v;
            }
        }
        $fat = [];
        foreach ($fatSects as $fs) {
            $fat = array_merge($fat, array_values(unpack('V' . ($ss / 4), $sect($fs))));
        }
        $chain = function ($st) use ($fat) {
            $o = [];
            $c = $st;
            $guard = 0;
            while ($c != 0xFFFFFFFE && $c != 0xFFFFFFFF && $c != 0xFFFFFFFD && isset($fat[$c]) && !in_array($c, $o, true) && $guard++ < 100000) {
                $o[] = $c;
                $c = $fat[$c];
            }
            return $o;
        };
        $firstDir = unpack('V', substr($bin, 48, 4))[1];
        $ent = null;
        foreach ($chain($firstDir) as $ds) {
            $blk = $sect($ds);
            for ($o = 0; $o < strlen($blk); $o += 128) {
                $e = substr($blk, $o, 128);
                $ln = unpack('v', substr($e, 64, 2))[1];
                if ($ln <= 0) {
                    continue;
                }
                $nm = @iconv('UTF-16LE', 'UTF-8', substr($e, 0, $ln - 2));
                if ($nm === $want && (ord($e[66]) == 2 || ord($e[66]) == 1)) {
                    $ent = $e;
                    break;
                }
            }
            if ($ent) {
                break;
            }
        }
        if (!$ent) {
            return null;
        }
        $start = unpack('V', substr($ent, 116, 4))[1];
        $sz = unpack('V', substr($ent, 120, 4))[1];
        $out = '';
        foreach ($chain($start) as $c) {
            $out .= $sect($c);
        }
        return substr($out, 0, $sz);
    }

    /**
     * 从 \x01Ole10Native 流中切出嵌入的原文件字节。
     * 规则：文件数据是流末块，紧邻其前有一个等于"流长-位置-4"的 4 字节长度字段；
     * 命中后以扩展名魔数校验，失败则按特征签名兜底。
     */
    protected function oleEmbeddedContent(string $stream, string $ext): ?string
    {
        $len = strlen($stream);
        $best = -1;
        for ($pos = 0; $pos < $len - 5; $pos++) {
            $N = unpack('V', substr($stream, $pos, 4))[1];
            if ($N === ($len - $pos - 4) && $N >= 1) {
                $best = $pos;
            }
        }
        if ($best >= 0) {
            $data = substr($stream, $best + 4);
            if ($this->oleEmbeddedOk($data, $ext)) {
                return $data;
            }
        }
        // 兜底：按特征签名
        $sig = null;
        if ($ext === 'dwg') {
            $sig = 'AC1';
        } elseif ($ext === 'pdf') {
            $sig = '%PDF';
        } elseif (in_array($ext, ['stp', 'step'], true)) {
            $sig = 'ISO-10303-21';
        } elseif ($ext === 'igs') {
            $sig = 'IGES';
        }
        $i = $sig ? strpos($stream, $sig) : false;
        if ($i !== false) {
            return substr($stream, $i);
        }
        return null;
    }

    /**
     * 校验切出的文件字节是否与扩展名匹配（降低误切风险）。
     */
    protected function oleEmbeddedOk(string $data, string $ext): bool
    {
        if ($data === '') {
            return false;
        }
        if ($ext === 'dwg') {
            return strncmp($data, 'AC1', 3) === 0;
        }
        if (in_array($ext, ['stp', 'step'], true)) {
            return strncmp($data, 'ISO-', 4) === 0;
        }
        return true;
    }

    /**
     * 把 OLE 抽取的原文件保存到 storage，返回 /storage 地址；失败返回 ''。
     * @param string $data 文件字节
     * @param string $ext  扩展名(小写)
     * @param string $sku  商品料号
     * @param string $field 字段名(ppdf/img2d/img3d)
     * @return string
     */
    protected function saveOleDrawing(string $data, string $ext, string $sku, string $field): string
    {
        if ($data === '') {
            return '';
        }
        $ext = preg_replace('/[^a-z0-9]/', '', strtolower($ext));
        if ($ext === '') {
            $ext = 'bin';
        }
        $safe = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sku);
        if ($safe === '') {
            $safe = 'file';
        }
        $rel = 'goods/' . date('Ym') . '/' . $safe . '_' . $field . '.' . $ext;
        try {
            \think\facade\Filesystem::disk('public')->put($rel, $data);
            return '/storage/' . $rel;
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * 处理Excel导入
     * @param string $filePath Excel文件路径
     * @param int $userId 用户ID
     * @return array
     * @throws Exception
     */
    public function processExcelImport(string $filePath, int $userId): array
    {
        ini_set('memory_limit', '2108M');

        // 重置计数器
        $this->createdCount = 0;
        $this->updatedCount = 0;
        Db::startTrans();
        try {
            // 读取Excel文件
            $reader = IOFactory::createReaderForFile($filePath);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            $importId = uniqid();
            $pendingFiles = [];
            $successCount = 0;
            $failedCount = 0;

            // 创建导入任务
            $task = ImportTask::createTask([
                'user_id' => $userId,
                'task_name' => '商品导入-' . date('YmdHis'),
                'import_id' => $importId
            ]);


            // 依据表头文字自动定位字段所在列（替代固定 A-L，避免列序变化导致错位）
            $this->buildColumnMapFromHeader($sheet);

            // 必须能识别出 SKU 列，否则文件不是可用的导入模板
            if (empty($this->columnMap['sku'])) {
                throw new Exception('无法识别文件表头：未找到 SKU/产品料号 列，请使用标准导入模板');
            }

            // 定义需要读取的列（仅读取识别到的列）
            $requiredColumns = array_values(array_unique(array_values($this->columnMap)));

            // 抽取 Excel 单元格内嵌图纸（I→ppdf / J→img2d / K→img3d）
            $this->embeddedMap = $this->buildEmbeddedImageMap($filePath);

            // 抽取 Excel 单元格内嵌 OLE 原始图纸文件（PDF/DWG/IGS/STP），按表头列定位
            $oleDrawings = $this->extractOleDrawings($filePath, $sheet);

            // 遍历每一行数据
            foreach ($sheet->getRowIterator(2) as $row) {
                $rowIndex = $row->getRowIndex();
                $rowData = [];
                $isEmptyRow = true;

                // 只读取需要的列
                foreach ($requiredColumns as $col) {
                    $cell = $sheet->getCell($col . $rowIndex);
                    $value = $cell->getFormattedValue();
                    $rowData[$col] = $value;

                    if (!empty($value)) {
                        $isEmptyRow = false;
                    }
                }

                // 跳过空行
                if ($isEmptyRow) {
                    continue;
                }

                // 跳过模板底部的备注/说明行（如"备注：提供公司营业执照..."），不属于数据
                $remarkSku = trim((string)($rowData[$this->columnMap['sku']] ?? ''));
                if (mb_strpos($remarkSku, '备注') !== false) {
                    continue;
                }

                // 验证SKU
                if (empty($rowData[$this->columnMap['sku']])) {
                    throw new Exception("第{$rowIndex}行缺少SKU值");
                }

                // 处理商品数据
                $goodsData = $this->processGoodsData($rowData, $rowIndex);

                // 写入该行单元格内嵌图纸地址（ppdf/img2d/img3d）
                if (!empty($this->embeddedMap[$rowIndex])) {
                    foreach ($this->embeddedMap[$rowIndex] as $ef => $epath) {
                        $goodsData[$ef] = $epath;
                    }
                }

                // 写入该行单元格内嵌 OLE 原始图纸（PDF/DWG/IGS/STP），优先于预览图
                if (!empty($oleDrawings[$rowIndex])) {
                    $oleSku = trim((string) ($rowData[$this->columnMap['sku']] ?? ''));
                    foreach ($oleDrawings[$rowIndex] as $of => $oinfo) {
                        if (empty($oinfo['data'])) {
                            continue;
                        }
                        $ourl = $this->saveOleDrawing($oinfo['data'], $oinfo['ext'] ?? 'bin', $oleSku, $of);
                        if ($ourl !== '') {
                            $goodsData[$of] = $ourl;
                        }
                    }
                }

                // 保存商品
                $goods = $this->saveGoods($goodsData);


                // 处理分类关联
                $this->processCategoryRelation($goods, $goodsData);

                // 处理商品规则
                $this->processGoodsRule($goods, $goodsData);

                // 收集需要上传的文件
                $this->collectPendingFiles(
                    $importId,
                    $goods,
                    $rowData,
                    $pendingFiles
                );

                $successCount++;
            }


            // 更新任务信息
            $task->total_count = $successCount + $failedCount;
            $task->created_count = $this->createdCount;
            $task->updated_count = $this->updatedCount;
            $task->success_count = $successCount;
            $task->failed_count = $failedCount;
            $task->pending_files = $pendingFiles;


            $task->updateStatus(ImportTask::STATUS_PROCESSING);


            Db::commit();

            return [
                'import_id' => $importId,
                'success_count' => $successCount,
                'pending_files' => $pendingFiles,
                'created_count' => $this->createdCount,
                'updated_count' => $this->updatedCount,
                'task_id' => $task->id
            ];

        } catch (Exception $e) {
            Db::rollback();
            throw $e;
        } finally {
            @unlink($filePath);
        }
    }

    /**
     * 商品 Excel 导入 —— 自动识别模板类型分派
     * 依据首行表头文字判断：命中 "型号"+"描述" 视为模板二(szlcsc)，否则按模板一处理。
     * @param string $filePath Excel文件绝对路径
     * @param int $userId 用户ID
     * @param string $type 可选显式指定：'szlcsc' 强制模板二 / 'product' 强制模板一 / '' 自动
     * @return array
     * @throws Exception
     */
    public function processExcelImportAuto(string $filePath, int $userId, string $type = 'product'): array
    {
        // 由用户在前端选择模板类型，按 type 显式分派，不做表头自动识别
        if ($type === 'szlcsc') {
            return $this->processExcelImportTop5($filePath, $userId);
        }
        return $this->processExcelImport($filePath, $userId);
    }

    /**
     * 商品 Excel 导入 —— 模板二（szlcsc TOP5）
     * 独立于模板一解析路径，按模板二固定表头文字定位列，逐行入库并自动下载远程图片/PDF。
     * 列说明：描述|型号|分类|轮播图图片链接|最大数量档价格|包装方式|现货|数据手册PDF链接|最少起订量|包装规格|商品毛重
     * 商品图片(slider_image)用 "|" 分隔多张远程URL，数据手册(ppdf)为单个远程URL。
     * 分类列留空或填 0 时默认归入 369。
     * @param string $filePath Excel文件绝对路径
     * @param int $userId 用户ID
     * @return array
     * @throws Exception
     */
    public function processExcelImportTop5(string $filePath, int $userId): array
    {
        ini_set('memory_limit', '2108M');
        $this->createdCount = 0;
        $this->updatedCount = 0;

        Db::startTrans();
        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            // 依据表头文字定位字段列
            $this->buildTop5ColumnMapFromHeader($sheet);
            if (empty($this->columnMap['sku'])) {
                throw new Exception('无法识别模板二表头：未找到 "型号" 列，请使用 TOP5 导入模板');
            }

            $successCount = 0;
            $failedCount = 0;
            $rowErrors = [];

            foreach ($sheet->getRowIterator(2) as $row) {
                $rowIndex = $row->getRowIndex();
                $rowData = [];
                $isEmptyRow = true;
                foreach (array_values($this->columnMap) as $col) {
                    $cell = $sheet->getCell($col . $rowIndex);
                    $value = trim((string)$cell->getFormattedValue());
                    $rowData[$col] = $value;
                    if ($value !== '') {
                        $isEmptyRow = false;
                    }
                }
                if ($isEmptyRow) {
                    continue;
                }

                try {
                    $this->importTop5Row($rowData, $rowIndex);
                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $rowErrors[] = '第' . $rowIndex . '行: ' . $e->getMessage();
                }
            }

            Db::commit();

            return [
                'success_count' => $successCount,
                'created_count' => $this->createdCount,
                'updated_count' => $this->updatedCount,
                'failed_count' => $failedCount,
                'row_errors' => $rowErrors,
                'pending_files' => [],
                'import_id' => '',
                'task_id' => 0
            ];

        } catch (Exception $e) {
            Db::rollback();
            throw $e;
        } finally {
            @unlink($filePath);
        }
    }

    /**
     * 模板二表头关键词映射（文字定位列，与模板一区分开）
     * @param object $sheet
     * @return void
     */
    protected function buildTop5ColumnMapFromHeader($sheet)
    {
        $keywordMap = [
            'sku' => ['型号'],
            'name' => ['描述'],
            'cate_str' => ['分类'],
            'slider_raw' => ['轮播图'],
            'high_price_raw' => ['最大数量档价格', '价格'],
            'bzdw' => ['包装方式', '包装'],
            'stock' => ['现货', '库存'],
            'ppdf_raw' => ['数据手册'],
            'moq' => ['最少起订量', '起订量'],
            'bzs_raw' => ['包装规格'],
            'weight_raw' => ['商品毛重', '毛重'],
        ];

        $headers = [];
        $row = $sheet->getRowIterator(1, 1)->current();
        if ($row) {
            foreach ($row->getCellIterator() as $cell) {
                $coord = $cell->getCoordinate();
                if (!preg_match('/^([A-Z]+)/', $coord, $m)) {
                    continue;
                }
                $val = trim((string)$cell->getValue());
                if ($val === '') {
                    continue;
                }
                $headers[$m[1]] = mb_strtoupper(preg_replace('/\s+/u', '', $val));
            }
        }

        $newMap = [];
        $used = [];
        foreach ($keywordMap as $field => $keys) {
            foreach ($headers as $col => $norm) {
                if (isset($used[$col])) {
                    continue;
                }
                foreach ($keys as $kw) {
                    $kwU = mb_strtoupper($kw);
                    if ($norm === $kwU || mb_strpos($norm, $kwU) !== false) {
                        $newMap[$field] = $col;
                        $used[$col] = true;
                        continue 3;
                    }
                }
            }
        }
        $this->columnMap = $newMap;
    }

    /**
     * 导入一行 TOP5 数据入库
     * @param array $rowData
     * @param int $rowIndex
     * @return void
     * @throws Exception
     */
    protected function importTop5Row(array $rowData, int $rowIndex): void
    {
        $get = function (string $field) use ($rowData): string {
            $col = $this->columnMap[$field] ?? null;
            return ($col && isset($rowData[$col])) ? trim($rowData[$col]) : '';
        };

        $sku = $get('sku');
        $name = $get('name');
        if ($sku === '') {
            throw new Exception('缺少 型号(SKU)');
        }
        if ($name === '') {
            $name = $sku; // 名称缺省时用 SKU 兜底，避免入库报错
        }

        // 剥离纯数字字段单位/前缀
        $num = function (string $v) {
            if (preg_match('/-?\d+(\.\d+)?/', str_replace([',', '，'], '', $v), $m)) {
                return $m[0];
            }
            return '0';
        };

        $highPriceRaw = $get('high_price_raw');
        $highPrice = (float)$num($highPriceRaw);

        $data = [
            'seller_id' => 0,
            'name' => $name,
            'sku' => $sku,
            'unit' => 'PCS',
            'sales' => 0,
            'views' => 0,
            'collects' => 0,
            'spec' => 1,
            'is_show' => 1,
            'is_hot' => 2,
            'is_recommend' => 2,
            'is_new' => 2,
            'is_del' => 2,
            'status' => 2,
            'freight' => 2,
            'brand_id' => 0,
            'gid' => 0,
            'isxian' => 0,
            'isbrand' => 0,
            'is_copy' => 0,
            'is_edit' => 0,
            'sort' => 0,
            'zhekou' => 1.00,
            'create_time' => now(),
            'update_time' => now(),
        ];

        // 价格：基准价存 highest_price，price = highest_price × 0.95
        $data['highest_price'] = $highPrice;
        $data['price'] = round($highPrice * 0.95, 3);

        // 分类：有值走 parseCategory(数字 大类|子类)，否则/失败默认 369
        $cateStr = $get('cate_str');
        $cateInfo = $this->parseCategory($cateStr);
        $data['cate_id'] = $cateInfo['main'];
        $data['cate_pid'] = $cateInfo['sub'];
        if (empty($data['cate_id'])) {
            $data['cate_id'] = 369;
            $data['cate_pid'] = 0;
        }

        $bzdw = $get('bzdw');
        $data['bzdw'] = $bzdw !== '' ? $bzdw : '';
        $data['stock'] = (int)$num($get('stock'));
        $data['moq'] = (int)$num($get('moq'));
        $data['bzs'] = (int)$num($get('bzs_raw'));

        $weightRaw = $get('weight_raw');
        $data['weight'] = round((float)$num($weightRaw), 6);

        // 关联文件字段初始化
        $data['slider_image'] = json_encode([]);
        $data['logoimg'] = '';
        $data['epdf'] = '';
        $data['ppdf'] = '';
        $data['img2d'] = '';
        $data['img3d'] = '';
        $data['sgsimg'] = '';
        $data['comimg'] = '';

        // 新/旧商品
        $goods = Goods::where('sku', $sku)->find();
        $isNew = !$goods;
        if ($isNew) {
            $goods = new Goods();
        }

        // 自动下载远程资源到 storage 并回写字段
        $goods->sku = $sku;
        $this->downloadTop5Resources($goods, $sku, $get('slider_raw'), $get('ppdf_raw'), $data, $isNew);

        foreach ($data as $field => $value) {
            $goods->$field = $value;
        }
        $goods->save();

        // 与模板一保持一致：写分类关联表与商品规则表，保证前台按分类/店铺能检索到
        $this->processCategoryRelation($goods, $data);
        $this->processGoodsRule($goods, $data);

        if ($isNew) {
            $this->createdCount++;
        } else {
            $this->updatedCount++;
        }
    }

    /**
     * 下载 TOP5 远程轮播图/PDF 到本地 storage，并写回商品数据
     * @param Goods $goods
     * @param string $sku
     * @param string $sliderRaw 用 "|" 分隔的多张图片URL
     * @param string $ppdfRaw 数据手册URL
     * @param array $data 引用要写入商品的数据
     * @param bool $isNew
     * @return void
     */
    protected function downloadTop5Resources($goods, string $sku, string $sliderRaw, string $ppdfRaw, array &$data, bool $isNew): void
    {
        $sliderUrls = array_values(array_filter(array_map('trim', preg_split('/[\|,\s]+/u', $sliderRaw))));

        $downloadedImgs = [];
        $i = 0;
        foreach ($sliderUrls as $url) {
            if (!preg_match('~^https?://~i', $url)) {
                continue;
            }
            $i++;
            $localPath = $this->downloadRemoteToStorage($url, $sku, 'slider_' . $i);
            if ($localPath !== '') {
                $downloadedImgs[] = $localPath;
            }
        }
        $data['slider_image'] = json_encode($downloadedImgs);

        // 数据手册：只取第一个有效PDF链接
        $ppdfPath = '';
        if ($ppdfRaw !== '' && preg_match('~https?://\S+~i', $ppdfRaw, $m)) {
            $ppdfPath = $this->downloadRemoteToStorage($m[0], $sku, 'ppdf');
        }
        $data['ppdf'] = $ppdfPath;
    }

    /**
     * 下载远程文件到 public storage，返回 /storage/... 相对可访问路径；失败返回 ''
     * @param string $url
     * @param string $sku
     * @param string $tag 文件名标记
     * @return string
     */
    protected function downloadRemoteToStorage(string $url, string $sku, string $tag): string
    {
        try {
            $url = trim($url);
            $content = @file_get_contents($url, false, stream_context_create([
                'http' => ['timeout' => 60, 'ignore_errors' => true],
                'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
            ]));
            if ($content === false || $content === '') {
                // 兜底尝试 curl
                if (function_exists('curl_init')) {
                    $ch = curl_init($url);
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_TIMEOUT => 60,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false
                    ]);
                    $content = curl_exec($ch);
                    curl_close($ch);
                }
            }
            if ($content === false || $content === '') {
                return '';
            }

            // 从URL推断扩展名
            $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'webp'])) {
                $ext = (strpos($url, '.pdf') !== false || strpos($content, '%PDF') === 0) ? 'pdf' : 'jpg';
            }

            $safeSku = preg_replace('/[^A-Za-z0-9_\-]/', '_', $sku) ?: 'sku';
            $dir = 'Product/' . $safeSku;
            $file = $tag . '_' . date('YmdHis') . '_' . substr(md5($url), 0, 6) . '.' . $ext;

            // 确保目录存在
            $fullDir = Filesystem::disk('public')->path($dir);
            if (!is_dir($fullDir)) {
                @mkdir($fullDir, 0755, true);
            }
            Filesystem::disk('public')->put($dir . '/' . $file, $content);

            return '/storage/' . $dir . '/' . $file;
        } catch (\Exception $e) {
            return '';
        }
    }


    /**
     * 处理商品数据
     * @param array $rowData 行数据
     * @param int $rowIndex 行号
     * @return array
     */
    protected function processGoodsData(array $rowData, int $rowIndex): array
    {
        $seller = new Seller();
        $data = [];


        foreach ($this->fileFields as $field) {
            $column = $this->columnMap[$field] ?? null;
            $value = $column && isset($rowData[$column]) ? trim($rowData[$column], '[]"') : '';

            if ($field === 'slider_image') {
                $data[$field] = !empty($value) ? $this->parseImages($value) : json_encode([]);
            } else {
                $data[$field] = $value;
            }
        }

        // 修改slider_image处理逻辑


        $data['slider_image'] = '';
        $data['sales'] = 0;
        $data['isxian'] = 0;
        $data['isbrand'] = 0;
        $data['gid'] = 0;
        $data['brand_id'] = 0;
        $data['status'] = 2;
        $data['is_del'] = 2;
        $data['is_new'] = 2;
        $data['is_recommend'] = 2;
        $data['is_show'] = 1;

        $data['collects'] = 0;
        $data['views'] = 0;
        $data['create_time'] = now();
        $data['update_time'] = now();
        $data['unit'] = 'PCS';


        // 处理基本字段
        foreach ($this->columnMap as $field => $column) {

            if (!isset($rowData[$column])) {
                continue;
            }

            $value = $rowData[$column];

            switch ($field) {
                case 'seller_id':
                    $sid = $seller->where('code', trim($value))->value('id');
                    $data['seller_id'] = $sid ?: 0; // 找不到供应商时归为自营(0)
                    break;

                case 'stock':
                    $data['stock'] = $value;
                    break;
                case 'moq':
                    $data['moq'] = $value;
                    break;

                case 'price':
                    $data['price'] = $value;
                    break;

                case 'original_price':
                    $data['original_price'] = $value;
                    break;
                case 'cate_str':
                    $cateInfo = $this->parseCategory($value);
                    $data['cate_id'] = $cateInfo['main'];
                    $data['cate_pid'] = $cateInfo['sub'];
                    break;

                default:
                    $data[$field] = $value;
            }
        }

        // 未提供“分类”列或未解析出分类时，默认归入 369（商品信息-默认分类）
        if (empty($data['cate_id'])) {
            $data['cate_id'] = 369;
            $data['cate_pid'] = 0;
        }

        return $data;
    }

    /**
     * 保存商品
     * @param array $data 商品数据
     * @return Goods
     * @throws Exception
     */
    protected function saveGoods(array $data)
    {

        $goods = Goods::where('sku', $data['sku'])->find();

        if ($goods) {
            $updateData = $this->getUpdateData($data);
            $goods->save($updateData);
            // $goods->save($data);
            $this->updatedCount++;
        } else {
            $goods = new Goods();
            $goods->save($data);
            $this->createdCount++;
        }


        return $goods;
    }


    /**
     * 获取更新数据 - 保护已有的文件字段不被清空
     * @param Goods $goods 商品对象
     * @param array $newData 新数据
     * @return array
     */
    protected function getUpdateData(array $newData): array
    {
        // 只允许更新这些字段
        $allowedFields = [
            'seller_id', 'name', 'cate_str', 'price', 'original_price',
            'moq', 'bzs', 'bzdw', 'epdf', 'ppdf', 'img2d', 'img3d'
        ];

        $updateData = [];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $newData)) {
                $updateData[$field] = $newData[$field];
            }
        }

        // 确保更新时间
        $updateData['update_time'] = now();

        return $updateData;
    }

    /**
     * 处理分类关联
     * @param Goods $goods 商品对象
     * @param array $data 商品数据
     */
    protected function processCategoryRelation(Goods $goods, array $data)
    {
        // $data['cate_id']=一级(main)，$data['cate_pid']=二级(sub)
        // 组装分类结构后统一生成 主末级/主一级/全量(cate_ids JSON)
        $main = (int) ($data['cate_id'] ?? 0);
        $sub = (int) ($data['cate_pid'] ?? 0);
        $cate = buildGoodsCateIds($sub > 0 ? [[$main, $sub]] : [[$main]]);

        if ($cate['cate_id'] > 0) {
            Goods::where('id', $goods->id)->update([
                'cate_id' => $cate['cate_id'],
                'cate_pid' => $cate['cate_pid'],
                'cate_ids' => $cate['cate_ids'],
            ]);
        }
    }

    /**
     * 处理商品规则
     * @param Goods $goods 商品对象
     * @param array $data 商品数据
     */
    protected function processGoodsRule(Goods $goods, array $data)
    {
        // sp_goods_rule 表已删除（原表为空壳，规则数据并入 sp_goods.skus），此处不再写库，保留方法签名以兼容调用方
    }

    /**
     * 收集需要上传的文件
     * @param string $importId 导入ID
     * @param Goods $goods 商品对象
     * @param array $rowData 行数据
     * @param array &$pendingFiles 待上传文件列表
     */
    protected function collectPendingFiles(string $importId, Goods $goods, array $rowData, array &$pendingFiles)
    {
        foreach ($this->fileFields as $field) {
            $column = $this->columnMap[$field] ?? null;
            if (!$column) continue;

            $value = isset($rowData[$column]) ? trim($rowData[$column], '[]"') : '';

            // 特殊处理slider_image的多文件
            if ($field === 'slider_image') {
                $urls = !empty($value) ? array_filter(explode(',', $value)) : [];

                // 即使没有URL也至少创建一个上传位置
                if (empty($urls)) {
                    $pendingFiles[] = [
                        'import_id' => $importId,
                        'goods_id' => $goods->id,
                        'sku' => $goods->sku,
                        'field_name' => $field,
                        'original_url' => '',
                        'required' => false,
                        'status' => 'pending',
                        'is_slider' => true,
                        'item_index' => 0
                    ];
                } else {
                    foreach ($urls as $index => $url) {
                        $pendingFiles[] = [
                            'import_id' => $importId,
                            'goods_id' => $goods->id,
                            'sku' => $goods->sku,
                            'field_name' => $field,
                            'original_url' => trim($url),
                            'required' => false,
                            'status' => 'pending',
                            'is_slider' => true,
                            'item_index' => $index
                        ];
                    }
                }
            } // 其他文件字段
            else {
                $pendingFiles[] = [
                    'import_id' => $importId,
                    'goods_id' => $goods->id,
                    'sku' => $goods->sku,
                    'field_name' => $field,
                    'original_url' => $value,
                    'required' => false,
                    'status' => empty($value) ? 'empty' : 'pending',
                    'is_slider' => false
                ];
            }
        }
    }

    /**
     * 自定义路径验证规则
     */
    private function isValidFileUrl(string $url): bool
    {
        $url = trim($url);
        if (empty($url)) return false;

        // 允许的格式：
        // 1. 纯文件名（如：image.jpg）
        // 2. 相对路径（如：uploads/image.jpg）
        // 3. 完整URL（如：http://example.com/image.jpg）
        return preg_match('/^([a-zA-Z0-9_\-\/\.]+|https?:.*)$/', $url);
    }

    /**
     * 上传文件
     * @param \think\File $file 文件对象
     * @param string $importId 导入ID
     * @param string $field 字段名
     * @param int $goodsId 商品ID
     * @param string $originalUrl 原始URL
     * @return array
     * @throws Exception
     */
    public function uploadFile($file, string $importId, string $field, int $goodsId, string $originalUrl): array
    {
        // 验证字段（服务层内部验证，移除Validate依赖）
        if (!in_array($field, $this->fileFields)) {
            throw new Exception('非法的文件字段: ' . $field);
        }

        // 验证文件类型
        $mime = $file->getMime();
        $allowedMimes = [
            'logoimg' => ['image/jpeg', 'image/png', 'image/gif'],
            'slider_image' => ['image/jpeg', 'image/png', 'image/gif'],
            'epdf' => ['application/pdf'],
            'ppdf' => ['application/pdf'],
            'img2d' => ['image/jpeg', 'image/png', 'image/gif', 'application/octet-stream'],
            'img3d' => ['image/jpeg', 'image/png', 'image/gif', 'application/octet-stream'],
            'sgsimg' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'],
            'comimg' => ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']
        ];

        if (!in_array($mime, $allowedMimes[$field])) {
            throw new Exception('不支持的文件类型: ' . $mime . ' for field ' . $field);
        }

        // 获取商品信息
        $goods = Goods::find($goodsId);
        if (!$goods) {
            throw new Exception('商品不存在');
        }

        // 生成保存文件名 - 只有PDF和2D/3D文件使用SKU命名
        $saveName = $this->generateFileName($goods->sku, $field, $file->getOriginalExtension());

        // 保存文件
        $savePath = 'goods/' . date('Ym') . '/' . $goodsId;
        $filePath = Filesystem::disk('public')->putFileAs($savePath, $file, $saveName);
        $fileUrl = '/storage/' . $filePath;

        // 更新商品字段（特殊处理slider_image）
        if ($field === 'slider_image') {
            // 合并到现有的轮播图数组
            $currentImages = json_decode($goods->slider_image, true) ?: [];
            $currentImages[] = $filePath;
            $goods->slider_image = json_encode(array_unique($currentImages));
        } else {
            $goods->$field = $filePath;
        }

        $goods->save();

        // 更新任务中的文件状态
        $task = ImportTask::where('import_id', $importId)->find();
        if ($task) {
            $task->updateFileStatus($field, 'uploaded', $fileUrl);
        }

        return [
            'field_name' => $field,
            'file_url' => $fileUrl,
            'goods_id' => $goodsId,
            'sku' => $goods->sku
        ];
    }

    /**
     * 完成导入
     * @param string $importId 导入ID
     * @return array
     * @throws Exception
     */
    public function completeImport(string $importId)
    {
        $task = ImportTask::where('import_id', $importId)->find();
        if (!$task) {

            return json([
                'code' => -1,
                'msg' => " 导入任务不存在",
                'data' => []
            ]);
        }

        // 从任务中获取之前记录的统计信息
        $createdCount = $task->created_count ?? 0;
        $updatedCount = $task->updated_count ?? 0;

        // 检查必传文件是否都已上传
        $pendingFiles = $task->pending_files;


//        foreach ($pendingFiles as $file) {
//         if (  $file['status'] !== 'uploaded') {
//                return json([
//                    'code' => -1,
//                    'msg' => '必传文件'. $file['field_name']. '尚未上传',
//                    'data' => []
//                ]);
//               }
//        }


        // 更新任务状态


        $task->updateStatus(ImportTask::STATUS_COMPLETED);

        return [
            'import_id' => $importId,
            'success_count' => $task->success_count,
            'pending_files' => $pendingFiles,
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
            'task_id' => $task->id
        ];
    }

    // ========== 辅助方法 ==========

    protected function parseDateTime($value): string
    {
        if (empty($value)) {
            return date('Y-m-d H:i:s');
        }

        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d H:i:s');
            } catch (\Exception $e) {
                return date('Y-m-d H:i:s');
            }
        }

        return date('Y-m-d H:i:s', strtotime($value));
    }

    protected function parseImages(string $value): string
    {
        if (empty($value) || $value == '[]') {
            return json_encode([]);
        }

        try {
            if (strpos($value, '["') === 0) {
                $images = json_decode($value, true);
            } else {
                $images = explode(',', trim($value, '[]"'));
            }

            return json_encode(array_filter($images));
        } catch (\Exception $e) {
            return json_encode([]);
        }
    }


    protected function parseCategory(string $value): array
    {
        if (empty($value)) {
            return ['main' => 369, 'sub' => 0]; // 默认归入 商品信息(默认分类)
        }

        $parts = explode('|', $value);
        return [
            'main' => intval($parts[0] ?? 0),
            'sub' => intval($parts[1] ?? 0)
        ];
    }


    /**
     * 处理文件夹导入 - 添加异步支持
     * @param string $sourcePath 源路径
     * @param int $userId 用户ID
     * @param int $batchSize 批次大小，默认10个文件夹
     * @return array
     * @throws Exception
     */


    public function processFolderImport(string $sourcePath, int $userId, int $batchSize = 10): array
    {
        // 如果是 Swoole 任务环境，强制使用同步处理
        if (extension_loaded('swoole') && php_sapi_name() === 'cli') {
            // === 关键修改：设置 importId 供后续使用 ===
            $this->importId = $this->getImportIdFromContext();
            return $this->processFolderImportSync($sourcePath, $userId, $batchSize);
        }

        // 原有逻辑保持不变
        if (extension_loaded('swoole') && function_exists('swoole_coroutine')) {
            return $this->processFolderImportAsync($sourcePath, $userId, $batchSize);
        } else {
            return $this->processFolderImportSync($sourcePath, $userId, $batchSize);
        }
    }

    public function setImportId(string $importId): void
    {
        $this->importId = $importId;
    }

    protected function getImportIdFromContext(): string
    {
        // 这里需要根据您的实际上下文获取 import_id
        // 假设在 Swoole 任务中，import_id 是通过构造函数或方法参数传递的
        // 您可能需要调整这部分逻辑
        return $this->importId ?? '';
    }

    /**
     * 异步处理文件夹导入
     */
    protected function processFolderImportAsync(string $sourcePath, int $userId, int $batchSize): array
    {
        $importId = uniqid();

        // 创建导入任务
        $task = ImportTask::createTask([
            'user_id' => $userId,
            'task_name' => '文件夹导入-' . date('YmdHis'),
            'import_id' => $importId,
            'type' => 'folder',
            'status' => ImportTask::STATUS_PROCESSING,
            'total_count' => 0,
            'success_count' => 0,
            'failed_count' => 0,
            'pending_files' => []
        ]);

        // 使用协程异步执行
        \Swoole\Coroutine::create(function () use ($sourcePath, $userId, $batchSize, $importId) {
            try {
                // 在协程中执行同步处理
                $result = $this->processFolderImportSync($sourcePath, $userId, $batchSize);

                // 更新任务状态 - 使用新的import_id
                $task = ImportTask::where('import_id', $result['import_id'])->find();
                if ($task) {
                    $task->success_count = $result['success_count'];
                    $task->failed_count = $result['failed_count'];
                    $task->pending_files = $result['pending_files'];
                    $task->total_count = $result['total_folders'];
                    $task->updateStatus(ImportTask::STATUS_COMPLETED);
                    $task->save();

                    error_log("文件夹异步导入完成: 成功 {$result['success_count']} 个, 失败 {$result['failed_count']} 个");
                }
            } catch (Exception $e) {
                // 更新任务状态为失败
                $task = ImportTask::where('import_id', $importId)->find();
                if ($task) {
                    $task->updateStatus(ImportTask::STATUS_FAILED);
                    $task->save();
                }
                error_log("文件夹异步导入失败: " . $e->getMessage());
            }
        });

        // 立即返回任务信息
        return [
            'import_id' => $importId,
            'status' => 'processing',
            'message' => '文件夹导入任务已开始异步处理',
            'task_id' => $task->id,
            'progress' => 0,
            'processed' => 0,
            'total' => 0,
            'success_count' => 0,
            'failed_count' => 0
        ];
    }

    /**
     * 同步处理文件夹导入（原有的处理逻辑）
     */
    protected function processFolderImportSync(string $sourcePath, int $userId, int $batchSize = 10): array
    {

        // 设置PHP执行参数
        ini_set('memory_limit', '512M');
        set_time_limit(0);

        error_log("开始处理文件夹导入，源路径: {$sourcePath}");

        // 解压处理（如果是压缩包）
        if (pathinfo($sourcePath, PATHINFO_EXTENSION) == 'zip') {
            error_log("检测到ZIP文件，开始解压...");
            $sourcePath = $this->extractZip($sourcePath);
            error_log("解压完成，路径: {$sourcePath}");
        }


        if (!is_dir($sourcePath)) {
            throw new Exception("无效的导入源路径: {$sourcePath}");
        }

        // === 关键修改：不再创建新任务，使用传入的 import_id ===
        // 扫描文件夹
        $items = scandir($sourcePath);


        $skuFolders = array_filter($items, function ($item) use ($sourcePath) {
            return !in_array($item, ['.', '..']) && is_dir($sourcePath . '/' . $item);
        });

        $skuFolders = array_values($skuFolders);
        $totalFolders = count($skuFolders);

        $pendingFiles = [];
        $successCount = 0;
        $failedCount = 0;

        try {
            // === 关键修改：更新现有任务的总数 ===
            $task = ImportTask::where('import_id', $this->importId)->find();
            if ($task) {
                $task->total_count = $totalFolders;
                $task->save();
                error_log("📊 更新任务总数: {$totalFolders}");
            }

            error_log("开始处理 {$totalFolders} 个文件夹");

            // 逐个处理文件夹
            foreach ($skuFolders as $index => $item) {

                try {
                    $skuPath = $sourcePath . '/' . $item;

                    // 检查文件夹是否存在
                    if (!is_dir($skuPath)) {
                        error_log("SKU文件夹不存在: {$skuPath}");
                        $failedCount++;
                        $this->updateTaskProgress($successCount, $failedCount);
                        continue;
                    }

                    // 获取SKU（文件夹名即为SKU）
                    $sku = $item;

                    $isPinFolder = strtolower(substr($sku, -4)) === '-pin';
                    $actualSku = $isPinFolder ? substr($sku, 0, -4) : $sku;


                    $goods = Goods::where('sku', $actualSku)->find();

                    if (!$goods) {
                        error_log("SKU不存在: {$sku}");
                        $failedCount++;
                        $this->updateTaskProgress($successCount, $failedCount);
                        continue;
                    }


                    // 每个文件夹使用独立事务
                    Db::startTrans();
                    try {
                        // 处理单个文件夹
                        $folderResult = $this->processSingleFolder($skuPath, $sku, $goods, $this->importId);

                        if ($folderResult['success']) {
                            $pendingFiles = array_merge($pendingFiles, $folderResult['pendingFiles']);
                            $successCount++;
                            error_log("✅ SKU {$sku} 处理成功");
                        } else {
                            $failedCount++;
                            error_log("❌ SKU {$sku} 处理失败");
                        }

                        Db::commit();

                        // === 关键修改：实时更新进度到现有任务 ===
                        $this->updateTaskProgress($successCount, $failedCount, $pendingFiles);

                    } catch (Exception $e) {

                        Db::rollback();
                        error_log("处理SKU文件夹事务失败: {$item} - " . $e->getMessage());
                        $failedCount++;
                        $this->updateTaskProgress($successCount, $failedCount);
                        continue;
                    }

                } catch (Exception $e) {

                    error_log("处理SKU文件夹失败: {$item} - " . $e->getMessage());
                    $failedCount++;
                    $this->updateTaskProgress($successCount, $failedCount);
                    continue;
                }

                // 每处理5个文件夹输出一次进度
                if (($index + 1) % 5 === 0) {
                    $progress = $totalFolders > 0 ? round((($successCount + $failedCount) / $totalFolders) * 100) : 0;
                    error_log("📈 处理进度: " . ($successCount + $failedCount) . "/{$totalFolders} ({$progress}%) - 成功: {$successCount}, 失败: {$failedCount}");
                }

                // 清理内存
                if (($index + 1) % 10 === 0) {
                    $this->cleanupMemory();
                }
            }

            // === 关键修改：更新现有任务的最终状态 ===
            if ($task) {
                $task->success_count = $successCount;
                $task->failed_count = $failedCount;
                $task->pending_files = $pendingFiles;
                $task->updateStatus(ImportTask::STATUS_COMPLETED);
                error_log("🎉 文件夹导入完成: 成功 {$successCount} 个, 失败 {$failedCount} 个");
            }

            return [
                'import_id' => $this->importId,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'pending_files' => $pendingFiles,
                'task_id' => $task ? $task->id : 0,
                'total_folders' => $totalFolders,
                'status' => 'completed'
            ];

        } catch (Exception $e) {

            // === 关键修改：更新现有任务状态为失败 ===
            if (isset($task)) {
                $task->updateStatus(ImportTask::STATUS_FAILED);
                $task->save();
            }

            error_log("❌ 文件夹导入失败: " . $e->getMessage());
            throw $e;
        } finally {
            // 清理临时文件
            if (isset($sourcePath) && is_dir($sourcePath)) {
                error_log("开始清理临时文件: {$sourcePath}");
                $this->removeDirectory($sourcePath);
                error_log("临时文件清理完成");
            }
        }
    }

    /**
     * 实时更新任务进度到数据库
     */
    protected function updateTaskProgress(int $successCount, int $failedCount, array $pendingFiles = []): void
    {
        try {
            $task = ImportTask::where('import_id', $this->importId)->find();
            if ($task) {
                $task->success_count = $successCount;
                $task->failed_count = $failedCount;

                // 如果有新的待处理文件，合并到现有列表中
                if (!empty($pendingFiles)) {
                    $currentPendingFiles = $task->pending_files ?: [];
                    $task->pending_files = array_merge($currentPendingFiles, $pendingFiles);
                }

                $task->save();

                error_log("🔄 实时更新进度: 成功 {$successCount}, 失败 {$failedCount}");
            }
        } catch (Exception $e) {
            error_log("⚠️ 更新进度失败: " . $e->getMessage());
        }
    }

    /**
     * 处理文件夹批次（使用独立事务）
     */
    protected function processFolderBatchWithTransaction(array $batchFolders, string $sourcePath, string $importId, int $batchNumber): array
    {
        $batchSuccess = 0;
        $batchFailed = 0;
        $batchPendingFiles = [];

        // 每个批次使用独立事务
        Db::startTrans();
        try {
            foreach ($batchFolders as $index => $item) {
                try {
                    $skuPath = $sourcePath . '/' . $item;

                    // 检查文件夹是否存在
                    if (!is_dir($skuPath)) {
                        error_log("SKU文件夹不存在: {$skuPath}");
                        $batchFailed++;
                        $this->updateRealTimeProgress($importId, $batchSuccess, $batchFailed);
                        continue;
                    }

                    // 获取SKU（文件夹名即为SKU）
                    $sku = $item;
                    $goods = Goods::where('sku', $sku)->find();
                    if (!$goods) {
                        error_log("SKU不存在: {$sku}");
                        $batchFailed++;
                        $this->updateRealTimeProgress($importId, $batchSuccess, $batchFailed);
                        continue;
                    }

                    // 处理单个文件夹
                    $folderResult = $this->processSingleFolder($skuPath, $sku, $goods, $importId);

                    if ($folderResult['success']) {
                        $batchPendingFiles = array_merge($batchPendingFiles, $folderResult['pendingFiles']);
                        $batchSuccess++;
                        error_log("SKU {$sku} 处理成功");
                    } else {
                        $batchFailed++;
                        error_log("SKU {$sku} 处理失败");
                    }

                    // === 关键修改：实时更新进度 ===
                    $this->updateRealTimeProgress($importId, $batchSuccess, $batchFailed);

                } catch (Exception $e) {
                    error_log("处理SKU文件夹失败: {$item} - " . $e->getMessage());
                    $batchFailed++;
                    $this->updateRealTimeProgress($importId, $batchSuccess, $batchFailed);
                    continue;
                }

                // 每处理5个文件夹输出一次进度
                if (($index + 1) % 5 === 0) {
                    error_log("当前批次进度: " . ($index + 1) . "/" . count($batchFolders));
                }
            }

            Db::commit();

            return [
                'success' => $batchSuccess,
                'failed' => $batchFailed,
                'pendingFiles' => $batchPendingFiles
            ];

        } catch (Exception $e) {
            Db::rollback();
            error_log("批次 {$batchNumber} 处理失败: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 实时更新进度到数据库
     */
    protected function updateRealTimeProgress(string $importId, int $successCount, int $failedCount): void
    {
        try {
            $task = ImportTask::where('import_id', $importId)->find();
            if ($task) {
                $task->success_count = $successCount;
                $task->failed_count = $failedCount;
                $task->save();

                error_log("实时更新进度: 成功 {$successCount}, 失败 {$failedCount}, 总计 " . ($successCount + $failedCount));
            }
        } catch (Exception $e) {
            error_log("更新进度失败: " . $e->getMessage());
            // 不抛出异常，避免影响主流程
        }
    }

    /**
     * 处理单个文件夹
     */
    protected function processSingleFolder(string $folderPath, string $sku, Goods $goods, string $importId): array
    {
        $files = $this->scanFolder($folderPath);


        $goodsData = [];
        $currentPendingFiles = [];
        $currentImages = [];
        $img3dList = []; // 新增：用于存储3D文件列表

        // 检查是否是-pin文件夹
        $isPinFolder = strtolower(substr($sku, -4)) === '-pin';
        $actualSku = $isPinFolder ? substr($sku, 0, -4) : $sku;

        // 如果是-pin文件夹，验证实际SKU是否存在
        if ($isPinFolder) {
            $actualGoods = Goods::where('sku', $actualSku)->find();
            if (!$actualGoods) {
                error_log("实际SKU不存在: {$actualSku} (来自-pin文件夹: {$sku})");
                return [
                    'success' => false,
                    'pendingFiles' => []
                ];
            }
            // 更新goods对象为实际SKU的商品
            $goods = $actualGoods;
            error_log("检测到-pin文件夹，实际SKU: {$actualSku}，只对图片文件保留原文件名");
        }


        // === 新增：查找并处理3D压缩包 ===
        $this->process3dZipFiles($folderPath, $actualSku, $goods, $img3dList, $currentPendingFiles, $importId);

        error_log("3D压缩包处理完成，找到 " . count($img3dList) . " 个3D文件");
        //  file_put_contents('/tmp/vendor_import.log', json_encode($files) . PHP_EOL, FILE_APPEND);
        foreach ($files as $fileIndex => $file) {
            try {
                $field = $this->determineField($file['filename']);

                if (!$field) {
                    error_log("无法确定文件字段: {$file['filename']}");
                    continue;
                }

                // === 修改：跳过已处理的3D压缩包 ===
                if ($field === 'img3d' && $this->is3dZipFile($file['filename'])) {
                    error_log("跳过已处理的3D压缩包: {$file['filename']}");
                    continue;
                }

                // 生成文件名逻辑修改：只有-pin文件夹中的图片文件才保留原文件名
                if ($isPinFolder && $field === 'slider_image') {
                    // -pin文件夹中的图片：使用原文件名
                    $saveName = $file['filename'];
                    error_log("📸 -pin文件夹图片保留原文件名: {$file['filename']}");
                } else {
                    // 其他情况：按规则生成文件名
                    $saveName = $this->generateFileName($actualSku, $field, $file['extension']);
                }

                $savePath = 'Product/' . $actualSku . '/';

                // 检查源文件是否存在且可读
                if (!file_exists($file['path']) || !is_readable($file['path'])) {
                    error_log("源文件不可读: {$file['path']}");
                    continue;
                }

                $filePath = $this->saveUploadedFile($file['path'], $savePath . $saveName, $field);

                $storagePath = '/storage/' . $filePath;

                // 特殊处理产品图PDF - 添加水印并保存为工程PDF
                if ($field === 'ppdf' && strpos(strtolower($file['filename']), '产品图') !== false) {

                    try {
                        $watermarkedPath = $this->addWatermarkToFile($file['path']);
                        $epdfSaveName = $this->generateFileName($actualSku, 'epdf', 'pdf');
                        $epdfPath = $this->saveUploadedFile($watermarkedPath, $savePath . $epdfSaveName, 'epdf');
                        $goodsData['epdf'] = '/storage/' . $epdfPath;

                        // 清理临时文件
                        if ($watermarkedPath != $file['path'] && file_exists($watermarkedPath)) {
                            unlink($watermarkedPath);
                        }
                    } catch (Exception $e) {

                        error_log("PDF水印处理失败: " . $e->getMessage());
                    }
                }

                // 特殊处理图片
                if ($field === 'slider_image') {

                    // 如果没有logo，使用第一张轮播图作为logo（加水印）
                    if (empty($goodsData['logoimg'])) {
                        try {
                            $watermarkedPath = $this->addWatermarkToFile($file['path']);
                            $logoName = $this->generateFileName($actualSku, 'logoimg', $file['extension']);
                            $logoPath = $this->saveUploadedFile($watermarkedPath, $savePath . $logoName, 'logoimg');
                            $goodsData['logoimg'] = '/storage/' . $logoPath;

                            // 清理临时文件
                            if ($watermarkedPath != $file['path'] && file_exists($watermarkedPath)) {
                                unlink($watermarkedPath);
                            }
                        } catch (Exception $e) {

                            error_log("LOGO水印处理失败: " . $e->getMessage());
                        }
                    }

                    $currentImages[] = $storagePath;
                    $goodsData['slider_image'] = json_encode(array_unique($currentImages));
                } else {
                    $goodsData[$field] = $storagePath;
                }

                $currentPendingFiles[] = [
                    'import_id' => $importId,
                    'goods_id' => $goods->id,
                    'sku' => $actualSku,
                    'original_sku_folder' => $sku,
                    'field_name' => $field,
                    'original_path' => $file['path'],
                    'required' => false,
                    'status' => 'completed',
                    'is_slider' => $field === 'slider_image',
                    'watermark' => $this->needsWatermark($field, $file['filename']),
                    'is_pin_folder' => $isPinFolder,
                    'original_filename' => $file['filename'],
                    'keep_original_name' => ($isPinFolder && $field === 'slider_image') // 标记是否保留了原文件名
                ];

            } catch (Exception $e) {

                error_log("文件处理失败: {$file['path']} - " . $e->getMessage());
                continue;
            }
        }

        // === 关键修改：更新img3dlist字段到数据库 ===
        if (!empty($img3dList)) {
            // 获取现有的3D文件列表（如果有的话）
            $existing3dList = json_decode($goods->img3dlist, true) ?: [];

            // 合并现有的和新的3D文件，去重
            $merged3dList = array_unique(array_merge($existing3dList, $img3dList));

            // 更新goodsData中的img3dlist字段
            $goodsData['img3dlist'] = json_encode($merged3dList, JSON_UNESCAPED_UNICODE);

            error_log("更新img3dlist字段: " . count($merged3dList) . "个3D文件");
        } else {
            // 如果没有3D文件，确保字段为空
            $goodsData['img3dlist'] = json_encode([]);
        }

        // 更新商品数据
        if (!empty($goodsData)) {
            $goods->save($goodsData);
            return [
                'success' => true,
                'pendingFiles' => $currentPendingFiles,
                'is_pin_folder' => $isPinFolder,
                'original_sku' => $sku,
                'actual_sku' => $actualSku
            ];
        } else {
            return [
                'success' => false,
                'pendingFiles' => []
            ];
        }
    }

    /**
     * 处理3D压缩包文件
     * @param string $folderPath 文件夹路径
     * @param string $sku SKU
     * @param Goods $goods 商品对象
     * @param array &$img3dList 3D文件列表引用
     * @param array &$currentPendingFiles 待处理文件列表引用
     * @param string $importId 导入ID
     */
    protected function process3dZipFiles(string $folderPath, string $sku, Goods $goods, array &$img3dList, array &$currentPendingFiles, string $importId): void
    {
        $files = $this->scanFolder($folderPath);

        foreach ($files as $file) {
            // 检查是否为3D压缩包
            if ($this->is3dZipFile($file['filename'])) {
                try {
                    error_log("发现3D压缩包: {$file['filename']}, 路径: {$file['path']}");

                    // 创建临时解压目录
                    $tempExtractDir = sys_get_temp_dir() . '/' . uniqid('3d_extract_');
                    if (!mkdir($tempExtractDir, 0755, true)) {
                        throw new Exception("无法创建临时目录: {$tempExtractDir}");
                    }

                    // 解压压缩包
                    $zip = new ZipArchive();
                    if ($zip->open($file['path']) === true) {
                        $zip->extractTo($tempExtractDir);
                        $zip->close();

                        // 获取解压文件数量
                        $extractedItems = array_diff(scandir($tempExtractDir), ['.', '..']);
                        $extractedCount = count($extractedItems);
                        error_log("解压3D压缩包成功: {$file['filename']}, 解压出 {$extractedCount} 个项目");

                        // 扫描解压后的文件
                        $extractedFiles = $this->scanFolderRecursive($tempExtractDir);
                        error_log("扫描到 " . count($extractedFiles) . " 个文件");

                        // 统计处理的3D文件数量
                        $processed3dCount = 0;

                        foreach ($extractedFiles as $extractedFile) {
                            // 检查是否为3D文件
                            if ($this->is3dFile($extractedFile['filename'])) {
                                try {
                                    // 使用原始文件名，避免重复
                                    $originalName = $extractedFile['filename'];
                                    $extension = $extractedFile['extension'];

                                    // 确保3d目录存在
                                    $baseSavePath = 'Product/' . $sku . '/3d/';
                                    $fullBasePath = Filesystem::disk('public')->path($baseSavePath);

                                    if (!is_dir($fullBasePath)) {
                                        mkdir($fullBasePath, 0755, true);
                                    }

                                    // 检查文件名是否已存在
                                    $saveName = $originalName;
                                    $counter = 1;
                                    while (file_exists($fullBasePath . $saveName)) {
                                        $nameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
                                        $saveName = $nameWithoutExt . '_' . $counter . '.' . $extension;
                                        $counter++;
                                    }

                                    $savePath = $baseSavePath . $saveName;

                                    // 保存文件
                                    error_log("保存3D文件: {$extractedFile['path']} -> {$savePath}");
                                    $filePath = $this->saveUploadedFile(
                                        $extractedFile['path'],
                                        $savePath,
                                        'img3d'
                                    );

                                    if ($filePath) {
                                        $storagePath = '/storage/' . $filePath;
                                        $img3dList[] = $storagePath;

                                        // 添加到待处理文件列表
                                        $currentPendingFiles[] = [
                                            'import_id' => $importId,
                                            'goods_id' => $goods->id,
                                            'sku' => $sku,
                                            'field_name' => 'img3d',
                                            'original_path' => $file['path'],
                                            'extracted_path' => $extractedFile['path'],
                                            'saved_path' => $filePath,
                                            'required' => false,
                                            'status' => 'completed',
                                            'is_slider' => false,
                                            'watermark' => false,
                                            'is_pin_folder' => false,
                                            'original_filename' => $extractedFile['filename'],
                                            'keep_original_name' => false,
                                            'is_3d_zip' => true,
                                            'zip_filename' => $file['filename']
                                        ];

                                        $processed3dCount++;
                                        error_log("处理3D文件成功: {$extractedFile['filename']} -> {$filePath}");
                                    }

                                } catch (Exception $e) {
                                    error_log("处理3D文件失败: {$extractedFile['path']} - " . $e->getMessage());
                                    continue;
                                }
                            } else {
                                error_log("跳过非3D文件: {$extractedFile['filename']}");
                            }
                        }

                        error_log("共处理 {$processed3dCount} 个3D文件");

                        // 清理临时目录
                        $this->removeDirectory($tempExtractDir);

                    } else {
                        error_log("无法打开压缩包: {$file['path']}");
                        throw new Exception("无法打开压缩包");
                    }

                } catch (Exception $e) {
                    error_log("处理3D压缩包失败: " . $e->getMessage());
                    continue;
                }
            }
        }
    }



    /**
     * 判断文件是否为3D压缩包 - 简化条件
     */
    protected function is3dZipFile(string $filename): bool
    {
        $filename = strtolower($filename);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // 简化判断：只要是zip文件且文件名包含3d
        return ($extension === 'zip' && strpos($filename, '3d') !== false);
    }

    /**
     * 判断文件是否为3D文件 - 简化条件
     */
    protected function is3dFile(string $filename): bool
    {
        $filename = strtolower($filename);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // 常见3D文件格式
        $extensions = ['stp', 'step', 'igs', 'iges', 'stl', 'obj', 'fbx', 'dwg'];

        return in_array($extension, $extensions);
    }
    /**
     * 扫描解压后的文件 - 改进版本
     */
    protected function scanFolderRecursive(string $path): array
    {
        $files = [];

        if (!is_dir($path)) {
            error_log("递归扫描失败，路径不是目录: {$path}");
            return $files;
        }

        try {
            $items = scandir($path);
            if ($items === false) {
                return $files;
            }

            $fileCount = 0;
            $dirCount = 0;

            foreach ($items as $item) {
                if ($item == '.' || $item == '..') continue;

                $fullPath = $path . '/' . $item;

                if (is_dir($fullPath)) {
                    $dirCount++;
                    // 递归扫描子目录
                    $subFiles = $this->scanFolderRecursive($fullPath);
                    $files = array_merge($files, $subFiles);
                } elseif (is_file($fullPath)) {
                    $fileCount++;
                    $files[] = [
                        'path' => $fullPath,
                        'filename' => $item,
                        'extension' => strtolower(pathinfo($item, PATHINFO_EXTENSION))
                    ];
                }
            }

            error_log("扫描目录 {$path}: 找到 {$fileCount} 个文件, {$dirCount} 个目录");

        } catch (Exception $e) {
            error_log("扫描目录出错: {$path} - " . $e->getMessage());
        }

        return $files;
    }


    /**
     * 判断文件是否为图片
     */
    protected function isImageFile(string $filename): bool
    {
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $imageExtensions);
    }


    /**
     * 清理内存
     */
    protected function cleanupMemory(): void
    {
        $memoryBefore = memory_get_usage(true);
        gc_collect_cycles();
        $memoryAfter = memory_get_usage(true);
        error_log("内存清理: " . ($memoryBefore - $memoryAfter) / 1024 . " KB 被释放");

        // 添加延迟避免服务器过载
        usleep(300000); // 300ms延迟
    }


    /**
     * 处理文件夹批次 - 添加更多错误处理
     */
    protected function processFolderBatch(array $batchFolders, string $sourcePath, string $importId): array
    {
        $batchSuccess = 0;
        $batchFailed = 0;
        $batchPendingFiles = [];

        foreach ($batchFolders as $index => $item) {
            try {
                $skuPath = $sourcePath . '/' . $item;

                // 检查文件夹是否存在
                if (!is_dir($skuPath)) {
                    error_log("SKU文件夹不存在: {$skuPath}");
                    $batchFailed++;
                    continue;
                }

                // 获取SKU（文件夹名即为SKU）
                $sku = $item;
                $goods = Goods::where('sku', $sku)->find();
                if (!$goods) {
                    error_log("SKU不存在: {$sku}");
                    $batchFailed++;
                    continue;
                }

                // 只扫描当前SKU文件夹（不递归）
                $files = $this->scanFolder($skuPath);
                error_log("SKU {$sku} 找到 " . count($files) . " 个文件");

                $goodsData = [];
                $currentPendingFiles = [];
                $currentImages = [];

                foreach ($files as $fileIndex => $file) {
                    try {
                        $field = $this->determineField($file['filename']);
                        if (!$field) {
                            error_log("无法确定文件字段: {$file['filename']}");
                            continue;
                        }

                        // 生成文件名
                        $saveName = $this->generateFileName($sku, $field, $file['extension']);
                        $savePath = 'Product/' . $sku . '/';

                        // 检查源文件是否存在且可读
                        if (!file_exists($file['path']) || !is_readable($file['path'])) {
                            error_log("源文件不可读: {$file['path']}");
                            continue;
                        }

                        $filePath = $this->saveUploadedFile($file['path'], $savePath . $saveName, $field);
                        $storagePath = '/storage/' . $filePath;

                        // 特殊处理产品图PDF - 添加水印并保存为工程PDF
                        if ($field === 'ppdf' && strpos(strtolower($file['filename']), '产品图') !== false) {
                            try {
                                $watermarkedPath = $this->addWatermarkToFile($file['path']);
                                $epdfSaveName = $this->generateFileName($sku, 'epdf', 'pdf');
                                $epdfPath = $this->saveUploadedFile($watermarkedPath, $savePath . $epdfSaveName, 'epdf');
                                $goodsData['epdf'] = '/storage/' . $epdfPath;

                                // 清理临时文件
                                if ($watermarkedPath != $file['path'] && file_exists($watermarkedPath)) {
                                    unlink($watermarkedPath);
                                }
                            } catch (Exception $e) {
                                error_log("PDF水印处理失败: " . $e->getMessage());
                            }
                        }

                        // 特殊处理图片
                        if ($field === 'slider_image') {
                            // 如果没有logo，使用第一张轮播图作为logo（加水印）
                            if (empty($goodsData['logoimg'])) {
                                try {
                                    $watermarkedPath = $this->addWatermarkToFile($file['path']);
                                    $logoPath = $this->saveUploadedFile($watermarkedPath, $savePath . 'logoimg_' . md5(uniqid()) . '.' . $file['extension'], 'logoimg');
                                    $goodsData['logoimg'] = '/storage/' . $logoPath;

                                    // 清理临时文件
                                    if ($watermarkedPath != $file['path'] && file_exists($watermarkedPath)) {
                                        unlink($watermarkedPath);
                                    }
                                } catch (Exception $e) {
                                    error_log("LOGO水印处理失败: " . $e->getMessage());
                                }
                            }

                            $currentImages[] = $storagePath;
                            $goodsData['slider_image'] = json_encode(array_unique($currentImages));
                        } else {
                            $goodsData[$field] = $storagePath;
                        }

                        $currentPendingFiles[] = [
                            'import_id' => $importId,
                            'goods_id' => $goods->id,
                            'sku' => $sku,
                            'field_name' => $field,
                            'original_path' => $file['path'],
                            'required' => false,
                            'status' => 'completed',
                            'is_slider' => $field === 'slider_image',
                            'watermark' => $this->needsWatermark($field, $file['filename'])
                        ];

                    } catch (Exception $e) {
                        error_log("文件处理失败: {$file['path']} - " . $e->getMessage());
                        continue;
                    }
                }

                if (!empty($goodsData)) {
                    $goods->save($goodsData);
                    $batchPendingFiles = array_merge($batchPendingFiles, $currentPendingFiles);
                    $batchSuccess++;
                    error_log("SKU {$sku} 处理成功");
                } else {
                    $batchFailed++;
                    error_log("SKU {$sku} 没有有效文件数据");
                }

            } catch (Exception $e) {
                error_log("处理SKU文件夹失败: {$item} - " . $e->getMessage());
                $batchFailed++;
                continue;
            }

            // 每处理5个文件夹输出一次进度
            if (($index + 1) % 5 === 0) {
                error_log("当前批次进度: " . ($index + 1) . "/" . count($batchFolders));
            }
        }

        return [
            'success' => $batchSuccess,
            'failed' => $batchFailed,
            'pendingFiles' => $batchPendingFiles
        ];
    }

    /**
     * 保存上传的文件
     * @param string $sourcePath 源文件路径
     * @param string $destination 目标路径
     * @param string $field 字段名
     * @return string 保存后的文件路径
     */
    protected function saveUploadedFile(string $sourcePath, string $destination, string $field): string
    {
        // 验证源文件
        if (!file_exists($sourcePath)) {
            throw new Exception("源文件不存在: {$sourcePath}");
        }

        // 验证目标路径是否属于当前SKU
        $parts = explode('/', $destination);
        $sku = $parts[1] ?? '';
        if (!Goods::where('sku', $sku)->find()) {
            throw new Exception("无效的SKU路径: {$destination}");
        }

        $content = file_get_contents($sourcePath);
        if ($content === false) {
            throw new Exception("无法读取文件内容: {$sourcePath}");
        }

        // 确保目录存在 - 修改为更可靠的方法
        $fullPath = Filesystem::disk('public')->path($destination);
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new Exception("无法创建目录: {$dir}");
            }
        }

        $result = Filesystem::disk('public')->put($destination, $content);

        if (!$result) {
            throw new Exception("文件保存失败: {$destination}");
        }

        return $destination;
    }

    /**
     * 为文件添加水印并返回临时文件路径
     * @param string $filePath 文件路径
     * @return string 加水印后的临时文件路径
     */
    protected function addWatermarkToFile(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $tempPath = tempnam(sys_get_temp_dir(), 'watermark_');


        try {
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {

                $image = \think\Image::open($filePath);
                //  $image->text('电子元件之家', '/www/wwwroot/connector_shopping/public/statics/font/simhei.ttf', 20, '#ffffff', 9,5,2)
                //     ->save($tempPath);

                $image->water(public_path('statics/home/default/image/shuiyin.png'))->save($tempPath);

                //  $image->water('D:\phpstudy_pro\WWW\nshop\api\public\statics/home/default/image/shuiyin.png')->save($tempPath);


            } elseif ($extension === 'pdf') {
                $tempPath = $this->addPdfWatermark($filePath, $tempPath);
            } else {
                copy($filePath, $tempPath);
            }

            return $tempPath;
        } catch (\Exception $e) {
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }
            throw $e;
        }
    }

    /**
     * 上传文件夹文件
     * @param \think\File $file 文件对象
     * @param string $importId 导入ID
     * @param string $field 字段名
     * @param int $goodsId 商品ID
     * @param string $originalPath 原始文件路径
     * @param bool $watermark 是否加水印
     * @return array
     * @throws Exception
     */
    public function uploadFolderFile($file, string $importId, string $field, int $goodsId, string $originalPath, bool $watermark = false): array
    {
        //  file_put_contents('/tmp/vendor_import.log', 3 . PHP_EOL, FILE_APPEND);
        // 验证字段
        if (!in_array($field, $this->fileFields)) {
            throw new Exception('非法的文件字段: ' . $field);
        }

        // 获取商品信息
        $goods = Goods::find($goodsId);

        if (!$goods) {
            throw new Exception('商品不存在');
        }

        // 目标路径
        $savePath = '/storage/Product/' . $goods->sku . '/';
        $saveName = $savePath . $field . '_' . md5(uniqid()) . '.' . $file->getOriginalExtension();


        // 处理文件
        if ($watermark) {
            $this->addWatermark($file->getRealPath(), $field);


        }

        // 保存文件
        $filePath = Filesystem::disk('public')->putFileAs(
            $savePath,
            $file,
            $saveName
        );

        if (!$filePath) {

            throw new Exception('文件保存失败');
        }

        $fileUrl = '/storage/' . $filePath;

        // 更新商品字段
        if ($field === 'slider_image') {
            $currentImages = json_decode($goods->slider_image, true) ?: [];
            $currentImages[] = $filePath;
            $goods->slider_image = json_encode(array_unique($currentImages));
        } else {
            $goods->$field = $filePath;
        }

        $goods->save();

        // 更新任务状态
        $task = ImportTask::where('import_id', $importId)->find();
        if ($task) {
            $task->updateFileStatus($field, 'uploaded', $fileUrl);
        }

        return [
            'field_name' => $field,
            'file_url' => $fileUrl,
            'goods_id' => $goodsId,
            'sku' => $goods->sku
        ];
    }

    /**
     * 解压ZIP文件
     * @param string $zipPath ZIP文件路径
     * @return string 解压后的文件夹路径
     * @throws Exception
     */
    protected function extractZip(string $zipPath): string
    {
        $zip = new ZipArchive;
        $extractPath = sys_get_temp_dir() . '/' . uniqid('import_');


        if ($zip->open($zipPath) === true) {
            $zip->extractTo($extractPath);
            $zip->close();
            return $extractPath;
        } else {
            throw new Exception("无法解压ZIP文件");
        }
    }

    /**
     * 扫描文件夹内容
     * @param string $path 文件夹路径
     * @return array
     */
    /**
     * 扫描文件夹
     */
    protected function scanFolder(string $path): array
    {
        $files = [];

        if (!is_dir($path)) {
            error_log("扫描失败，路径不是目录: {$path}");
            return $files;
        }

        $items = scandir($path);
        if ($items === false) {
            error_log("无法扫描目录: {$path}");
            return $files;
        }

        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;

            $filePath = $path . '/' . $item;
            if (is_file($filePath)) {
                $files[] = [
                    'path' => $filePath,
                    'filename' => $item,
                    'extension' => strtolower(pathinfo($item, PATHINFO_EXTENSION))
                ];
            }
        }

        return $files;
    }

    /**
     * 根据文件名确定字段
     * @param string $filename 文件名
     * @return string|null
     */
    protected function determineField(string $filename): ?string
    {
        $filename = strtolower($filename);

        // 先检查是否为压缩包，如果是则返回null（由process3dZipFiles处理）
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($extension, ['zip', 'rar', '7z'])) {
            // 如果是3d压缩包，返回null，由专门的方法处理
            if (strpos($filename, '3d') !== false) {
                return null;
            }
        }

        // 3D文件
        if (preg_match('/三维|igs|stp|max|fbx|obj|x3d|stl|step/', $filename)) {
            return 'img3d';
        }

        // 2D文件
        if (preg_match('/二维|dwg|dxf|drw|svg/', $filename)) {
            return 'img2d';
        }

        // PDF文件
        if (pathinfo($filename, PATHINFO_EXTENSION) === 'pdf') {
            if (strpos($filename, '产品图') !== false) {
                return 'ppdf';
            }
            if (strpos($filename, 'sgs') !== false) {
                return 'sgsimg';
            }
            if (strpos($filename, '承认书') !== false) {
                return 'comimg';
            }
            return 'ppdf';
        }

        // 图片文件
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'PNG', 'GIF', 'JPG', 'JPEG'];
        if (in_array(pathinfo($filename, PATHINFO_EXTENSION), $imageExts)) {
            return 'slider_image';
        }

        return null;
    }

    /**
     * 判断是否需要加水印
     * @param string $field 字段名
     * @param string $filename 文件名
     * @return bool
     */
    protected function needsWatermark(string $field, string $filename): bool
    {
        // 这些字段需要加水印
        $watermarkFields = ['logoimg', 'epdf'];

        // 文件名包含"产品图"的PDF需要加水印
        if ($field === 'ppdf' && strpos(strtolower($filename), '产品图') !== false) {
            return true;
        }

        return in_array($field, $watermarkFields);
    }


    /**
     * 添加水印
     * @param string $filePath 文件路径
     * @param string $field 字段名
     */
    protected function addWatermark(string $filePath, string $field)
    {
        try {
            $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                // 图片水印处理
//                $image = \think\Image::open($filePath);
//                $image->text('Watermark',  'D:\phpstudy_pro\WWW\nshop\api\public\statics/font/simhei.ttf'  , 20, '#000000', 9)
//                    ->save($filePath);

                add_watermark($filePath, [
                    'watermark_text' => '电子元件之家',
                    'text_color' => '#FF0000',
                    'position' => 'bottom-right',
                    'text_size' => 40
                ]);

                add_watermark($filePath, [
                    'watermark_text' => '电子元件之家',
                    'text_color' => '#FF0000',
                    'position' => 'bottom-left',
                    'text_size' => 40
                ]);

            } elseif ($extension === 'pdf') {
                // PDF水印处理 - 使用TCPDF
                $this->addPdfWatermark($filePath);
            }
        } catch (\Exception $e) {
            Log::error('添加水印失败: ' . $e->getMessage());
        }
    }

    /**
     * 使用TCPDF添加PDF水印
     * @param string $pdfPath PDF文件路径
     */
    protected function addPdfWatermark(string $sourcePath, string $outputPath = null)
    {
        $outputPath = $outputPath ?: tempnam(sys_get_temp_dir(), 'watermark_');

        try {
            $pdf = new Fpdi();

            // 设置PDF基础配置
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);

            $pageCount = $pdf->setSourceFile($sourcePath);

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);

                // 根据原页面方向添加新页面
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);

                $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height'], true);

                // 设置水印
                $pdf->SetFont('stsongstdlight', 'B', 60);
                $pdf->SetTextColor(200, 200, 200);
                $pdf->SetAlpha(0.3);

                // 计算居中位置
                $x = $size['width'] / 2;
                $y = $size['height'] / 2;

                $pdf->Rotate(45, $x, $y);
                $pdf->Text(0, $y, 'CONNECTOR-SHOPPING  CONNECTOR-SHOPPING');
                $pdf->Rotate(0);


//                $x = $size['width'] / 3;
//                $y = $size['height'] / 3;
//
//                $pdf->Rotate(45, $x, $y);
//                $pdf->Text($x, $y, 'CONNECTOR-SHOPPING CONNECTOR-SHOPPING');
//                $pdf->Rotate(0);
//                $pdf->SetAlpha(1);
            }

            $pdf->Output($outputPath, 'F');
            return $outputPath;
        } catch (\Exception $e) {
            //  throw new Exception("PDF水印处理失败: " . $e->getMessage());
            // 如果加水印失败，直接返回原文件
            if (file_exists($outputPath)) {
                unlink($outputPath);
            }
            return $sourcePath;
        }
    }

    /**
     * 递归删除目录
     * @param string $dir 目录路径
     */
    protected function removeDirectory(string $dir)
    {
        if (!is_dir($dir)) return;

        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;

            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }

    /**
     * 生成文件名 - 使用SKU作为文件名（仅PDF和2D/3D文件）
     * @param string $sku 商品SKU
     * @param string $field 字段名
     * @param string $extension 文件扩展名
     * @return string
     */
    protected function generateFileName(string $sku, string $field, string $extension): string
    {
        // 只对PDF和2D/3D文件使用SKU命名
        $specialFields = ['epdf', 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg'];

        if (in_array($field, $specialFields)) {
            // 字段映射为中文描述
            $fieldNames = [
                'epdf' => '_水印图',
                'ppdf' => '',
                'img2d' => '',
                'img3d' => '',
                'sgsimg' => '_SGS证书',
                'comimg' => '_质量承诺书'
            ];

            $fieldDesc = $fieldNames[$field] ?? $field;
            return $sku . $fieldDesc . '.' . $extension;
        }

        // 其他文件（图片）保持原来的命名方式
        return md5(uniqid()) . '.' . $extension;
    }


    /**
     * 获取文件夹导入进度
     * @param string $importId 导入ID
     * @return array
     */
    public function getFolderImportProgress(string $importId): array
    {
        $task = ImportTask::where('import_id', $importId)->find();
        if (!$task) {
            return [
                'status' => 'error',
                'message' => '任务不存在',
                'progress' => 0,
                'processed' => 0,
                'total' => 0,
                'success_count' => 0,
                'failed_count' => 0
            ];
        }

        $processed = $task->success_count + $task->failed_count;
        $total = $task->total_count;
        $progress = $total > 0 ? round(($processed / $total) * 100) : 0;

        // 根据任务状态返回相应的消息
        $message = $this->getProgressMessage($task);

        return [
            'status' => $task->status,
            'message' => $message,
            'progress' => $progress,
            'processed' => $processed,
            'total' => $total,
            'success_count' => $task->success_count,
            'failed_count' => $task->failed_count,
            'pending_files' => $task->pending_files ?: [],
            'current_batch' => 0,
            'total_batches' => 0
        ];
    }

    /**
     * 生成进度消息
     */
    protected function getProgressMessage(ImportTask $task): string
    {
        $processed = $task->success_count + $task->failed_count;
        $total = $task->total_count;

        switch ($task->status) {
            case ImportTask::STATUS_COMPLETED:
                return "处理完成！成功：{$task->success_count}，失败：{$task->failed_count}";
            case ImportTask::STATUS_PROCESSING:
                $progress = $total > 0 ? round(($processed / $total) * 100) : 0;
                return "正在处理... ({$processed}/{$total}) - 进度: {$progress}% - 成功: {$task->success_count}, 失败: {$task->failed_count}";
            case ImportTask::STATUS_FAILED:
                return "处理失败！成功：{$task->success_count}，失败：{$task->failed_count}";
            case ImportTask::STATUS_PENDING:
            default:
                return "等待开始...";
        }
    }


}
