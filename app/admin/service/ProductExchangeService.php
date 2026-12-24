<?php
namespace app\admin\service;

use think\facade\Db;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
// DataValidation：Excel 单元格「数据验证」（下拉列表）对象，写包装单位下拉要用它
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * 产品导入 / 导出（后台商品管理「产品导入 / 导出」）
 *
 * 口径（与需求约定一致）：
 *  - Excel 固定 12 列：SKU(商品料号) / 商品名称 / 供应商ID(code) / 商品分类 /
 *    盖楼码(glm) / 单价 / 交期 / 库存(stock) / 最小起订量 / 最小包装数量(bzs) / 包装单位(bzdw) / 规格。
 *  - 「规格」列选填：一行一对「规格项:规格值」（全角/半角冒号都认），换行分隔、可多行。
 *    导入时按三步校验（只认「商品分类」填的末级分类，不向一级分类兜底）：
 *    ① 该分类挂有规格模板 → ② 规格项存在于该分类的模板 → ③ 规格值存在于该项下；
 *    任一步不满足整行上传失败。落库写 sp_goods_rule_selected + attrs 写穿 + 包装/品牌镜像（与编辑器保存同口径）。
 *  - 「PIN位」从 M 列开始，每个 PIN 占一列（M、N、O…），一格写「料号|名称|今日价格」；
 *    价格填今日价格，10+/100+/1000+/10000+ 由 buildTodayLadder() 按站点倍率 ×2.5/×2.4/×2.3/×2.2 反推，
 *    落 sp_goods.pin（JSON，含 price/highest_price 字段）。空列跳过；全空 = 不设 PIN 位。更新时不填则保留原 PIN 位。
 *  - 「供应商ID」列填 sp_seller.code（商户简码），导入时按简码反查 sp_seller.id；
 *    查不到就记 0 并在日志里明示，**不做 id 兜底**（导出侧同理：商户没有简码就留空并记入日志）。
 *  - 「商品分类」列格式为「一级分类id|二级分类id」，如 `18|55`（FPC插座 → 0.3PH FPC插座）；
 *    只填一级分类id 也可（如 `18`）。导入时按 sp_goods_cate 还原 cate_id/cate_pid/cate_ids。
 *  - 导入按 SKU 去重：库内已存在、或本文件内重复的，一律跳过并记日志。
 *  - 导入可指定 Product_Source（人工操作=1，或自定义值）。
 *  - **图片/资料资源**：放在 Excel 同一个文件夹里，文件名 = `<SKU>_<关键字><序号?>.<扩展名>`
 *    （见 RESOURCE_RULES）。导入后按 SKU 归档到 `public/storage/product/<SKU>/`，
 *    再按命名规则回填商品的图片/资料字段（轮播图 / 3D图集 / 2D图 / 3D图 / SGS图 / 承诺书 / PDF）。
 *  - 导出：一张「商品信息.xlsx」+ 每个 SKU 一个同名子目录，内含
 *    public/storage/product/<SKU>/ 下的全部资源文件（前端直写本地文件夹）。
 */
class ProductExchangeService
{
    /**
     * 商户端复用开关（后台恒为 0，行为不变）：
     * - $forceSellerId > 0：导入的商品一律归属该商户，忽略 Excel「供应商ID」列
     * - $scopeSellerId > 0：去重/查找/导出都只在该商户的商品范围内
     */
    protected $forceSellerId = 0;
    protected $scopeSellerId = 0;

    const EXCEL_NAME = '商品信息.xlsx';

    // 导入模板文件名
    const TEMPLATE_NAME = '商品信息模板.xlsx';

    // PIN 位最多认几列：每列一个 PIN，写几个非空列就认几个；起始列由 pinStartCol() 按列数推导
    const PIN_MAX_COLS = 12;

    // 资源文件允许的扩展名
    const EXT_IMAGE = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    const EXT_MEDIA = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf', 'dwg', 'dxf', 'igs', 'iges', 'stp', 'step'];

    // EXT_3D：3D 工程图允许的扩展名（.stp/.step、.igs/.iges 两套写法都收，另含常见 CAD 格式）
    const EXT_3D = ['step', 'stp', 'iges', 'igs', 'dwg', 'dxf', 'stl', 'obj', '3mf', 'x_t', 'sldprt', 'sldasm'];

    // EXT_CAROUSEL：轮播图只认这三种后缀（gif/webp/bmp 不再收）
    const EXT_CAROUSEL = ['png', 'jpg', 'jpeg'];

    // PACK_UNITS：包装单位下拉候选值，**必须与后台编辑器 GoodsEditor.vue 的 PACK_UNITS 完全一致**
    const PACK_UNITS = ['编带', '吸塑盘', '袋装', '管装', '盒装', '箱装', '捆', '卷', '本', '--'];

    /**
     * 第一轮：按**文件名关键字**认字段（长关键字在前，顺序即优先级）。
     *   SKU_完整SGS图.pdf / SKU_SGS.pdf / SKU_sgs2.pdf → 完整SGS图（单张，SGS 不分大小写）
     *   SKU_完整承诺书.pdf / SKU_承认书.pdf          → 完整承诺书（单张）
     *   SKU_3D图.stp / SKU_3D图1.stp           → 3D图（多张，统一存 img3dlist；原 img3d 字段已停用）
     *   SKU_备注图1.jpg                        → 备注图 imglist（多张，前台「报价图表上传」）
     * 2D 图没有关键字规则，只按后缀识别（见 EXT_RULES 的 .dwg/.dxf，优先于 3D）。
     * 关键字命中后还要后缀属于该字段允许范围，否则不认。
     */
    const RESOURCE_RULES = [
        ['keyword' => '完整SGS图', 'field' => 'sgsimg',       'multi' => false, 'ext' => self::EXT_MEDIA],
        ['keyword' => 'SGS图',     'field' => 'sgsimg',       'multi' => false, 'ext' => self::EXT_MEDIA],
        ['keyword' => 'SGS',       'field' => 'sgsimg',       'multi' => false, 'ext' => self::EXT_MEDIA],
        ['keyword' => '完整承诺书', 'field' => 'comimg',       'multi' => false, 'ext' => self::EXT_MEDIA],
        ['keyword' => '承认书',     'field' => 'comimg',       'multi' => false, 'ext' => self::EXT_MEDIA],
        ['keyword' => '3D图集',   'field' => 'img3dlist',    'multi' => true,  'ext' => self::EXT_MEDIA],
        ['keyword' => '3D图',     'field' => 'img3dlist',    'multi' => true,  'ext' => self::EXT_MEDIA],
        ['keyword' => '备注图',    'field' => 'imglist',      'multi' => true,  'ext' => self::EXT_IMAGE],
    ];

    /**
     * 第二轮：文件名没命中关键字时，按**后缀**归类（顺序即优先级）。
     *   .pdf                        → PDF产品图（单张）
     *   .step/.stp/.iges/.igs/...   → 3D图（多张，img3dlist）
     *   .png/.jpg/.jpeg             → 轮播图（多张）
     * 两组规则之外的文件一律忽略。
     */
    const EXT_RULES = [
        ['field' => 'ppdf',         'multi' => false, 'ext' => ['pdf']],
        // 2D 图按后缀优先识别：.dwg/.dxf 归 img2d，且必须排在 EXT_3D 之前（dwg/dxf 也在 3D 白名单里）
        ['field' => 'img2d',        'multi' => false, 'ext' => ['dwg', 'dxf']],
        ['field' => 'img3dlist',    'multi' => true,  'ext' => self::EXT_3D],
        ['field' => 'slider_image', 'multi' => true,  'ext' => self::EXT_CAROUSEL],
    ];

    // 列定义（导入/导出同序）；match 为该列的识别关键字；width 为导出/模板列宽
    // 「商品分类」一列，值形如 18|55（一级id|二级id）；模板里这一列是**按分类树现生成**的下拉
    const COLUMNS = [
        ['key' => 'sku',            'label' => 'SKU(商品料号)', 'match' => ['sku', '料号'],       'width' => 28],
        ['key' => 'name',           'label' => '商品名称',       'match' => ['名称'],              'width' => 34],
        ['key' => 'seller_code',    'label' => '供应商简码',     'match' => ['供应商'],            'width' => 16],
        ['key' => 'cate',           'label' => '商品分类',       'match' => ['分类'],              'width' => 18],
        ['key' => 'glm',            'label' => '盖楼码',         'match' => ['盖楼'],              'width' => 16],
        ['key' => 'price',          'label' => '单价',           'match' => ['单价', '价格'],       'width' => 14],
        ['key' => 'original_price', 'label' => '交期',           'match' => ['交期'],              'width' => 14],
        ['key' => 'stock',          'label' => '库存',           'match' => ['库存'],              'width' => 14],
        ['key' => 'moq',            'label' => '最小起订量',     'match' => ['起订量'],            'width' => 14],
        ['key' => 'bzs',            'label' => '最小包装数量',   'match' => ['包装数', '最小包装'], 'width' => 16],
        ['key' => 'bzdw',           'label' => '包装单位',       'match' => ['包装单位'],          'width' => 14],
        ['key' => 'spec',           'label' => '规格',           'match' => ['规格'],              'width' => 30],
        // PIN 位从「列定义之后的第一列」开始，每个 PIN 一列，不在这里登记：
        // 列数由 Excel 实际内容决定，交给 resolvePinCols() 按表头动态识别
    ];

    /**
     * 解析 Excel 并导入商品
     *
     * @param string $filePath      已落盘的 Excel 路径
     * @param int    $productSource 写入 sp_goods.Product_Source 的值
     * @param array  $uploaded      导入前上传的资源清单（storeImportResource 的返回项），用于清理没入库的那些
     * @param string $dupAction     库内已有同一 SKU 时怎么办（前端导入弹窗的可选项，**默认 skip**）：
     *                              skip=跳过（数据不动，资源只填空）/ update=更新（数据覆盖 + 资源合并）
     * @return array{log:array,summary:array}
     */
    public function importExcel(string $filePath, int $productSource, array $uploaded = [], string $dupAction = 'skip'): array
    {
        // IOFactory 读不出格式时（选了 Excel 的 ~$ 临时文件、或文件被占用/损坏）原文很晦涩，
        // 这里换成运营看得懂的话，直接告诉怎么处理
        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'Excel 打不开（' . $e->getMessage() . '）：请确认选中的是真正的 .xlsx/.xls 文件，'
                . '不要选 Excel 打开时生成的「~$开头」临时文件；文件正被 Excel 打开时先关闭再导入'
            );
        }
        $sheet = $spreadsheet->getSheetByName('商品信息');
        if ($sheet === null) {
            // 兼容自建/改名模板：找第一个「A1 像料号表头」的工作表
            foreach ($spreadsheet->getAllSheets() as $ws) {
                $a1 = mb_strtolower(trim((string) $ws->getCell('A1')->getValue()));
                if (mb_strpos($a1, 'sku') !== false || mb_strpos($a1, '料号') !== false) {
                    $sheet = $ws;
                    break;
                }
            }
        }
        if ($sheet === null) {
            $sheet = $spreadsheet->getSheet(0);
        }
        // ⚠ 不能直接用 getActiveSheet()：运营在 Excel 里点了「填写说明」再保存，
        // 文件记录的活动工作表就是说明页，按活动页读会把 A/B/C 当成数据行
        // （实测所有行都报「供应商简码「必填」不存在」）。
        $highestRow = (int) $sheet->getHighestDataRow();
        $colMap = $this->resolveColumns($sheet);
        // PIN 位：M 列起的连续列，每列一个 PIN（必须在读行前解析，下面读行要用）
        $pinCols = $this->resolvePinCols($sheet);

        $rows = $sheet->rangeToArray('A1:' . $sheet->getHighestDataColumn() . $highestRow, null, true, false, true);

        $log = [];
        $summary = ['total' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];

        // 第一遍：读行、校验 SKU、文件内去重
        $pending = [];
        $seen = [];
        for ($r = 2; $r <= $highestRow; $r++) {
            $row = $rows[$r] ?? [];
            $get = function (string $key) use ($row, $colMap) {
                $letter = $colMap[$key] ?? null;
                if (!$letter) {
                    return '';
                }
                $v = $row[$letter] ?? '';
                return is_string($v) ? trim($v) : (string) $v;
            };

            $sku = $get('sku');
            $name = $get('name');
            // 整行空则跳过（不计入日志）
            if ($sku === '' && $name === '' && ($this->forceSellerId > 0 || $get('seller_code') === '') && $get('price') === '') {
                continue;
            }

            $summary['total']++;

            if ($sku === '') {
                $log[] = $this->line($r, '', $name, 'failed', 'SKU 为空，无法导入');
                $summary['failed']++;
                continue;
            }
            if (isset($seen[$sku])) {
                $log[] = $this->line($r, $sku, $name, 'skipped', '本文件内 SKU 重复（第 ' . $seen[$sku] . ' 行已处理）');
                $summary['skipped']++;
                continue;
            }
            $seen[$sku] = $r;

            $pending[] = [
                'row' => $r,
                'sku' => $sku,
                'name' => $name,
                'seller_raw' => $get('seller_code'),
                'cate_raw' => $get('cate'),
                'glm' => $get('glm'),
                'price' => $get('price'),
                'original_price' => $get('original_price'),
                'stock' => $get('stock'),
                'moq' => $get('moq'),
                'bzs' => $get('bzs'),
                'bzdw' => $get('bzdw'),
                'spec_raw' => $get('spec'),
                'pin_raws' => array_map(fn ($c) => trim((string) ($row[$c] ?? '')), $pinCols),
            ];
        }

        // 库内已存在的 SKU：分块查询
        $existing = [];
        $skuList = array_column($pending, 'sku');
        foreach (array_chunk($skuList, 500) as $chunk) {
            $q = Db::name('goods')->whereIn('sku', $chunk);
            if ($this->scopeSellerId > 0) {
                $q->where('seller_id', $this->scopeSellerId);
            }
            foreach ($q->column('sku') as $hit) {
                $existing[$hit] = true;
            }
        }

        // 供应商候选（按简码 code 解析，无 id 兜底）
        $sellerCodes = Db::name('seller')->column('id', 'code');

        // 分类：id => 父级 id（用于把「一级|二级」还原成 cate_id/cate_pid/cate_ids）
        $catePids = Db::name('goods_cate')->column('pid', 'id');
        // 规格字典：整批只查一次库（模板全量 + 这批 Excel 提到的规格项/规格值），逐行校验复用
        $specDict = $this->buildSpecDict(array_column($pending, 'spec_raw'));

        // 第二遍：写库
        foreach ($pending as $p) {
            // 供应商ID / 商品分类 都是必填：留空或查不到 → 整行记为「上传失败」，并写明原因
            // （新增和更新都要过这一关：更新同样会把这些列写回商品）
            // 商户端：忽略该列，一律归属当前商户
            if ($this->forceSellerId > 0) {
                $sellerId = $this->forceSellerId;
            } else {
                $sellerRaw = trim((string) $p['seller_raw']);
                if ($sellerRaw === '') {
                    $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '上传失败：供应商ID 为空（应填商户简码 sp_seller.code，如 HYC02）');
                    $summary['failed']++;
                    continue;
                }
                $sellerId = $this->resolveSellerId($sellerRaw, $sellerCodes);
                if ($sellerId === 0) {
                    $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '上传失败：供应商简码「' . $sellerRaw . '」不存在（这里要填商户简码，如 HYC02，不是商户 id；简码见后台「商户管理」列表）');
                    $summary['failed']++;
                    continue;
                }
            }
            $cate = $this->resolveCate($p['cate_raw'], $catePids);
            if (!empty($cate['error'])) {
                $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '上传失败：' . $cate['error']);
                $summary['failed']++;
                continue;
            }

            // 「规格」列：填了才校验，按 分类→规格项→规格值 三步；任一步不满足整行上传失败（不写库）
            $spec = ['rows' => [], 'gid' => 0];
            if (trim((string) $p['spec_raw']) !== '') {
                $spec = $this->resolveSpecRow((string) $p['spec_raw'], $cate, $specDict);
                if (!empty($spec['error'])) {
                    $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '上传失败：' . $spec['error']);
                    $summary['failed']++;
                    continue;
                }
            }

            // 「PIN位」列（M 起每列一个）：格式不对整行上传失败；空列跳过
            $pinJson = '[]';
            $pinCount = 0;
            $pinParsed = $this->parsePins($p['pin_raws'] ?? []);
            if (!empty($pinParsed['error'])) {
                $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '上传失败：' . $pinParsed['error']);
                $summary['failed']++;
                continue;
            }
            if ($pinParsed['pins']) {
                $pinJson = $this->buildPinJson($pinParsed['pins']);
                $pinCount = count($pinParsed['pins']);
            }

            // SKU 已存在 → 按导入时的选择处理：skip=跳过（数据和资源都不动）/ update=更新（数据覆盖 + 资源合并）
            $oldQ = Db::name('goods')->where('sku', $p['sku']);
            if ($this->scopeSellerId > 0) {
                $oldQ->where('seller_id', $this->scopeSellerId);
            }
            $old = $oldQ->order('id asc')->find();
            if ($old && $dupAction === 'skip') {
                // 跳过 = 什么都不动：不写商品数据，也不回填/合并资源字段
                // （商品目录里那几张刚上传的图仍留着，等哪天选「更新」时才会并进去）
                // 跳过也带上库内商品 id，运营点日志里的「查看」就能核对这件商品
                $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'skipped', 'SKU 已存在，按选择跳过：不改已有数据和资源', (int) $old['id']);
                $summary['skipped']++;
                continue;
            }
            if ($old) {
                try {
                    $updates = $this->buildGoodsUpdateRow($p, $sellerId, $cate, $old);
                    // PIN 位：填了才覆盖，不填保留原值（白名单里本来就没有 pin 列）
                    if ($pinCount > 0) {
                        $updates['pin'] = $pinJson;
                    }
                    if ($updates) {
                        Db::name('goods')->where('id', $old['id'])->update($updates);
                    }
                    // 本次导入为这个 SKU 上传了哪些文件（前端回传的清单）→ 更新时以此为准
                    $onlyNames = [];
                    foreach ($uploaded as $it) {
                        if ((string) ($it['sku'] ?? '') === $p['sku'] && !empty($it['name'])) {
                            $onlyNames[] = (string) $it['name'];
                        }
                    }
                    $res = $onlyNames ? $this->applySkuResources((int) $old['id'], $p['sku'], 'merge', $onlyNames) : [];

                    $notes = [];
                    $diff = $this->describeRowDiff($p, $updates, $old);
                    if ($diff) {
                        $notes[] = '已更新 ' . $diff;
                    } else {
                        $notes[] = '数值无变化';
                    }
                    if ($cate['note'] !== '') {
                        $notes[] = $cate['note'];
                    }
                    if (!empty($res['updates'])) {
                        $fields = array_values(array_diff(array_keys($res['updates']), ['update_time']));
                        $notes[] = '已按本次上传的 ' . count($onlyNames) . ' 个文件更新资源：' . implode('/', $fields);
                    } elseif (!$onlyNames) {
                        $notes[] = '本次没上传图片，资源未动';
                    }
                    foreach ($res['single_warn'] ?? [] as $field => $urls) {
                        $notes[] = '「' . $field . '」有 ' . count($urls) . ' 个文件，只取序号最小的一个';
                    }
                    if ((string) $old['is_del'] === '1') {
                        $notes[] = '该商品在回收站（is_del=1），只更新数据、未恢复上架';
                    }
                    if ((string) $old['is_show'] !== '1') {
                        $notes[] = '该商品当前未上架（is_show=' . $old['is_show'] . '），数据已更新但前台看不到';
                    }
                    // 更新模式且填了规格：整组替换（先清后插，Excel 该列就是该商品的全量规格）
                    if (!empty($spec['rows'])) {
                        Db::name('goods_rule_selected')->where('goods_id', $old['id'])->delete();
                        $this->writeSpecRows((int) $old['id'], $spec['rows'], (int) $spec['gid'],
                            json_decode((string) ($old['attrs'] ?? ''), true) ?: []);
                        $notes[] = '规格已按 Excel 整组替换为 ' . count($spec['rows']) . ' 条';
                    }
                    if ($pinCount > 0) {
                        $notes[] = 'PIN 位已整组替换为 ' . $pinCount . ' 个';
                    }
                    // 更新成功的行带上商品 id，前端日志里可点「查看」
                    $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'updated', 'SKU 已存在，' . implode('；', $notes), (int) $old['id']);
                    $summary['updated']++;
                } catch (\Throwable $e) {
                    $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '更新失败：' . $e->getMessage());
                    $summary['failed']++;
                }
                continue;
            }

            try {
                $data = $this->buildGoodsRow($p, $sellerId, $cate, $productSource);
                $data['pin'] = $pinJson;                     // M 起每列一个 PIN；没填则是 []
                $goodsId = (int) Db::name('goods')->insertGetId($data);
                $existing[$p['sku']] = true;

                // 同一文件夹里按 SKU 命名的图片/资料：归档目录里已有的直接回填字段
                $res = $goodsId > 0 ? $this->applySkuResources($goodsId, $p['sku']) : [];

                $note = '导入成功';
                $notes = [];
                // 规格落库（商品行已插入）：勾选表 + attrs 写穿 + 包装/品牌镜像
                if (!empty($spec['rows'])) {
                    $this->writeSpecRows($goodsId, $spec['rows'], (int) $spec['gid'], []);
                    $notes[] = '已写入规格 ' . count($spec['rows']) . ' 条';
                }
                if ($pinCount > 0) {
                    $notes[] = '已写入 PIN 位 ' . $pinCount . ' 个（价格按 10000+ 反推 4 档）';
                }
                if ($cate['note'] !== '') {
                    $notes[] = $cate['note'];
                }
                if (!empty($res['updates'])) {
                    $fields = array_values(array_diff(array_keys($res['updates']), ['update_time']));
                    $notes[] = '已回填资源：' . implode('/', $fields);
                }
                foreach ($res['single_warn'] ?? [] as $field => $urls) {
                    $notes[] = '「' . $field . '」有 ' . count($urls) . ' 个文件，只取序号最小的一个';
                }
                if ($notes) {
                    $note .= '（' . implode('；', $notes) . '）';
                }
                // 新增成功的行带上新商品 id，前端日志里可点「查看」
                $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'inserted', $note, $goodsId);
                $summary['inserted']++;
            } catch (\Throwable $e) {
                $log[] = $this->line($p['row'], $p['sku'], $p['name'], 'failed', '写入失败：' . $e->getMessage());
                $summary['failed']++;
            }
        }

        // 资源是**导入前**上传的（前端预知不了哪行会失败），失败行会在 product/<SKU>/ 留下没人认领的文件；
        // 这里按前端回报的上传清单，把「没有入库商品」的那些清掉（成功行 / SKU 已存在的行一律不动）。
        foreach ($this->cleanupOrphanResources($uploaded) as $c) {
            $log[] = $this->line(0, $c['sku'], '资源清理', 'skipped',
                '「' . $c['sku'] . '」不是本次导入的商品料号，已清理它名下的 ' . $c['count'] . ' 个资源文件'
                . '（把图片放进以商品料号命名的子文件夹里即可）');
        }

        // 日志按行号排序（首轮记录文件内重复、次轮记录库内重复）
        usort($log, fn ($a, $b) => $a['row'] <=> $b['row']);

        // 价格/分类/在售数量都动过 → 让分类页缓存失效，否则前台还显示旧价
        if (($summary['inserted'] + $summary['updated']) > 0 && function_exists('bumpCateCache')) {
            bumpCateCache();
        }

        return ['log' => $log, 'summary' => $summary];
    }
    /**
     * 组装一行 sp_goods 数据
     *
     * @param array $cate resolveCate() 的结果：cate_id / cate_pid / cate_ids
     */
    private function buildGoodsRow(array $p, int $sellerId, array $cate, int $productSource): array
    {
        $price = (float) $p['price'];
        $stock = (int) $p['stock'];
        if ($stock < 0) {
            $stock = 0;   // stock 为 int unsigned
        }
        $now = now();

        return [
            'sku' => $p['sku'],
            'name' => $p['name'],
            'seller_id' => $sellerId,
            'price' => $price,
            'original_price' => $p['original_price'],   // varchar：交期（如「7天」）
            'stock' => $stock,
            'glm' => $p['glm'],                          // 盖楼码
            'moq' => (int) $p['moq'],
            'bzs' => (int) $p['bzs'],
            'bzdw' => $p['bzdw'],
            'Product_Source' => $productSource,
            'code' => function_exists('getEnFirstChars') ? getEnFirstChars($p['sku']) : '',
            'cate_id' => $cate['cate_id'],
            'cate_pid' => $cate['cate_pid'],
            'cate_ids' => $cate['cate_ids'],
            'type' => 1,
            'unit' => 'PCS',
            'status' => 2,
            'is_show' => 1,
            'is_del' => 2,
            'is_new' => 2,
            'is_recommend' => 2,
            'isxian' => 0,
            'isbrand' => 0,
            'gid' => 0,
            'brand_id' => 0,
            'sales' => 0,
            'views' => 0,
            'collects' => 0,
            'highest_price' => 0,
            'slider_image' => json_encode([], JSON_UNESCAPED_SLASHES),   // 全库口径：没有轮播图时是 []，不是空串
            'listprice' => json_encode(dataPrice(['price' => $price, 'highest_price' => 0]), JSON_UNESCAPED_UNICODE),
            'create_time' => $now,
            'update_time' => $now,
        ];
    }

    /**
     * 组装「SKU 已存在」时要写回的更新数据。
     *
     * 只写**这次 Excel 明确提供的列**（名称/供应商/单价/交期/库存/起订量/包装/盖楼码/分类），
     * 其余列（Product_Source、status、is_show、is_del、brand_id、gid、销量浏览收藏、create_time…）一律不动，
     * 避免「重导一次把上架状态/排序/统计冲掉」。
     * listprice（价格梯度）按后台编辑器的口径重算：`dataPrice(price, 商品现有 highest_price)`。
     *
     * @param array $old 该商品当前行（至少含 id/highest_price）
     */
    private function buildGoodsUpdateRow(array $p, int $sellerId, array $cate, array $old): array
    {
        $price = (float) $p['price'];
        $stock = (int) $p['stock'];
        if ($stock < 0) {
            $stock = 0;   // stock 为 int unsigned
        }

        return [
            'name' => $p['name'],
            'seller_id' => $sellerId,
            'price' => $price,
            'original_price' => $p['original_price'],
            'stock' => $stock,
            'glm' => $p['glm'],
            'moq' => (int) $p['moq'],
            'bzs' => (int) $p['bzs'],
            'bzdw' => $p['bzdw'],
            'cate_id' => $cate['cate_id'],
            'cate_pid' => $cate['cate_pid'],
            'cate_ids' => $cate['cate_ids'],
            'listprice' => json_encode(
                dataPrice(['price' => $price, 'highest_price' => (float) ($old['highest_price'] ?? 0)]),
                JSON_UNESCAPED_UNICODE
            ),
            'update_time' => now(),
        ];
    }

    /**
     * 描述这次更新改了什么（只报值真的变了的列），给日志用
     */
    private function describeRowDiff(array $p, array $updates, array $old): string
    {
        $labels = [
            'name' => '商品名称',
            'seller_id' => '供应商',
            'price' => '单价',
            'original_price' => '交期',
            'stock' => '库存',
            'glm' => '盖楼码',
            'moq' => '最小起订量',
            'bzs' => '最小包装数量',
            'bzdw' => '包装单位',
            'cate_id' => '商品分类',
            'listprice' => '价格梯度',
        ];
        $parts = [];
        foreach ($labels as $key => $label) {
            if (!array_key_exists($key, $updates)) {
                continue;
            }
            $newV = $updates[$key];
            $oldV = $old[$key] ?? '';
            // 数字列按数值比，避免 '1.000' 与 '1' 被当成变化
            $changed = in_array($key, ['price', 'stock', 'moq', 'bzs', 'seller_id', 'cate_id'], true)
                ? (string) (float) $newV !== (string) (float) $oldV
                : (string) $newV !== (string) $oldV;
            if (!$changed) {
                continue;
            }
            if ($key === 'listprice') {
                $parts[] = $label . '已重算';
                continue;
            }
            $parts[] = $label . '：' . ($oldV === '' ? '（空）' : $oldV) . ' → ' . ($newV === '' ? '（空）' : $newV);
        }
        return implode('；', $parts);
    }

    /**
     * 供应商：只按商户简码 code 精确命中；查不到归 0（由调用侧在日志里明示），不做 id 兜底
     */
    private function resolveSellerId(string $raw, array $sellerCodes): int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0;
        }
        // 兼容「简码|公司名」写法（模板旧版下拉留下的值）：取竖线前那段；纯简码原样用
        if (strpos($raw, '|') !== false) {
            $raw = trim(explode('|', $raw)[0]);
        }
        return isset($sellerCodes[$raw]) ? (int) $sellerCodes[$raw] : 0;
    }

    /**
     * 解析「商品分类」列 → cate_id(主末级) / cate_pid(主一级) / cate_ids(JSON 全量分类)
     *
     * 支持两种写法：
     *   18|55  一级分类 18（FPC插座）→ 二级分类 55（0.3PH FPC插座）
     *   18     只有一级分类
     * 落到库里的口径与全库一致：cate_pid 恒为一级分类 id（分类本身就是一级时取它自己），
     * cate_ids = {cate_pid, cate_id}（同一值时去重），这样分类页 cate_pid / cate_id 索引筛选才命中。
     *
     * @param array $catePids sp_goods_cate：id => pid
     * @return array{error?:string,cate_id?:int,cate_pid?:int,cate_ids?:string,note?:string}
     *               error 非空表示这一行分类不合格（留空 / 格式不对 / 分类不存在），调用方据此记「上传失败」
     */
    private function resolveCate(string $raw, array $catePids): array
    {
        $raw = trim($raw);
        $top = 0;
        $leaf = 0;
        if ($raw !== '') {
            if (preg_match('/[|｜]/u', $raw)) {
                // 竖线分段。模板下拉值是「id|名称」成对出现：
                //   18|连接器              → 只有一级
                //   18|连接器|55|0.3PH FPC插座 → 一级 18 + 二级 55
                //   18|55（老格式）         → 两段都是数字的简写
                // 只认**整段都是数字**的段，名称里带数字（如 0.3PH、0402）不会被误当 id。
                $segs = array_values(array_filter(
                    array_map('trim', preg_split('/[|｜]+/u', $raw)),
                    fn ($v) => $v !== ''
                ));
                $isNum = fn ($v) => $v !== '' && preg_match('/^\d+$/u', $v);
                if (count($segs) === 2 && $isNum($segs[0]) && $isNum($segs[1])) {
                    $top = (int) $segs[0];
                    $leaf = (int) $segs[1];
                } elseif (count($segs) >= 3 && $isNum($segs[0]) && $isNum($segs[2])) {
                    $top = (int) $segs[0];
                    $leaf = (int) $segs[2];
                } elseif ($segs && $isNum($segs[0])) {
                    $leaf = (int) $segs[0];
                } elseif (count($segs) >= 3 && $isNum($segs[2])) {
                    // 一级没填（空着）只填了二级：按末级处理，父级从库里的 pid 取
                    $leaf = (int) $segs[2];
                }
            } else {
                // 老格式兜底：空格/逗号分隔的纯 id（如「18 55」）
                $ids = [];
                foreach (preg_split('/[\s,，、\/]+/u', $raw) as $seg) {
                    if (preg_match('/^\s*(\d+)/u', $seg, $mm)) {
                        $ids[] = (int) $mm[1];
                    }
                }
                if ($ids) {
                    $top = count($ids) >= 2 ? $ids[0] : 0;
                    $leaf = (int) end($ids);
                }
            }
        }

        // 商品分类是必填项：留空 / 格式不对 / 查不到 → 本行失败（不再兜底到默认分类）
        if ($raw === '') {
            return ['error' => '商品分类 为空'];
        }
        if ($leaf <= 0) {
            return ['error' => '商品分类「' . $raw . '」格式不对（应为「一级分类id|二级分类id」，如 18|55）'];
        }
        if (!isset($catePids[$leaf])) {
            return ['error' => '商品分类「' . $leaf . '」不存在（sp_goods_cate 无此 id）'];
        }

        $pid = (int) $catePids[$leaf];
        $note = '';
        if ($pid > 0) {
            // 二级分类：cate_pid 取该分类真实的父级（一级分类 id）
            if ($top > 0 && $top !== $pid) {
                $note = '分类父子关系与库内不一致（填 ' . $top . '，库内父级 ' . $pid . '），已按库内父级处理';
            }
            return [
                'cate_id' => $leaf,
                'cate_pid' => $pid,
                'cate_ids' => json_encode(array_values(array_unique([$pid, $leaf])), JSON_UNESCAPED_SLASHES),
                'note' => $note,
            ];
        }

        // 一级分类：cate_pid 取它自己（与全库 3134 行一级分类商品一致）
        return [
            'cate_id' => $leaf,
            'cate_pid' => $leaf,
            'cate_ids' => json_encode([$leaf], JSON_UNESCAPED_SLASHES),
            'note' => $note,
        ];
    }

    /**
     * parseSpecPairs：解析「规格」列文本 → [['item'=>规格项,'value'=>规格值], ...]
     *
     * 一行一对「规格项:规格值」；换行分隔（Alt+Enter 的真实换行、字符 \n 都认），
     * 冒号全角/半角都认（正则里 (.+)$ 贪婪到行尾，所以规格值里再带冒号也能正确切开）。
     * 空行跳过；某行缺冒号或冒号两侧为空 → 返回 error，调用方据此把该行记「上传失败」。
     */
    private function parseSpecPairs(string $raw): array
    {
        $pairs = [];
        // 字符 \n（两个字符）也当换行，防止从别处粘过来的文本换行丢失
        $text = str_replace('\\n', "\n", $raw);
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;   // 单元格首尾多敲的回车不算错
            }
            if (!preg_match('/^([^:：]+)[:：](.+)$/u', $line, $m)) {
                return ['pairs' => [], 'error' => '规格「' . $line . '」缺少冒号（应为「规格项:规格值」，一行一对）'];
            }
            $item = trim($m[1]);
            $value = trim($m[2]);
            if ($item === '' || $value === '') {
                return ['pairs' => [], 'error' => '规格「' . $line . '」格式不对（冒号两侧都不能空）'];
            }
            $pairs[] = ['item' => $item, 'value' => $value];
        }
        return ['pairs' => $pairs, 'error' => ''];
    }

    /**
     * parsePins：解析 M 列起的多个 PIN 单元格 → [['name'=>名称,'no'=>料号,'price'=>今日价格], ...]
     *
     * 每列一个 PIN，格子格式「料号|名称|今日价格」，竖线分隔；空列跳过（= 没有这个 PIN）。
     * 名称可省略（写「料号||今日价格」）。价格填今日价格，四档梯度由 buildPinJson() 反推。
     * 料号为空跳过该列；缺竖线/价格不是正数 → 返回 error，调用方把该行记「上传失败」。
     *
     * @param array $raws 按下标排列的各 PIN 列原始文本（M、N、O…）
     */
    private function parsePins(array $raws): array
    {
        $pins = [];
        foreach ($raws as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') {
                continue;   // 空列 = 没有这个 PIN
            }
            $parts = array_map('trim', explode('|', $raw));
            if (count($parts) < 2) {
                return ['pins' => [], 'error' => 'PIN位「' . $raw . '」格式不对（应为「料号|名称|价格」）'];
            }
            $no = $parts[0];
            $name = $parts[1];
            $price = $parts[2] ?? '';
            if ($no === '') {
                return ['pins' => [], 'error' => 'PIN位「' . $raw . '」料号为空'];
            }
            if ($price === '' || !is_numeric($price) || (float) $price <= 0) {
                return ['pins' => [], 'error' => 'PIN位「' . $no . '」价格「' . $price . '」不是正数（价格填今日价格，如 3.33）'];
            }
            $pins[] = ['name' => $name, 'no' => $no, 'price' => (float) $price];
        }
        return ['pins' => $pins, 'error' => ''];
    }

    /**
     * buildPinJson：把 parsePins 的结果组装成 sp_goods.pin 的 JSON。
     *
     * 价格口径：Excel 里填的 PIN 价格是「今日价格」，四档梯度用 buildTodayLadder() 按站点倍率反推
     * （今日价 × price1/price100/price1000/price10000），末档 = 今日价 × price10000（默认 2.2）。
     * 字段结构与编辑器、前台一致：[{name,no,price,highest_price,attr:[{num,price} × 4]}]；无 PIN 返回 `[]`。
     */
    private function buildPinJson(array $pins): string
    {
        if (!$pins) {
            return '[]';
        }
        $out = [];
        // buildTodayLadder 需要 base 里的四档倍率配置，与后台编辑器 ladder() 同口径
        $base = function_exists('getConfByType') ? getConfByType('base') : [];
        foreach ($pins as $p) {
            $attr = [];
            foreach (buildTodayLadder($p['price'], $base) as $t) {
                $attr[] = ['num' => $t['num'], 'price' => (string) $t['price']];
            }
            $out[] = [
                'name' => (string) $p['name'],
                'no' => (string) $p['no'],
                'price' => (string) $p['price'],   // 今日价格 = Excel 里填的 PIN 价格
                'highest_price' => '',             // 历史最高价留空，运营在编辑器里补
                'attr' => $attr,
            ];
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * resolvePinCols：找出 Excel 里从 M 列起、表头含「pin」的连续列，返回列字母列表，如 ['M','N','O']。
     *
     * 表头识别：含 pin（大小写不敏感），「PIN位」「PIN1」「多PIN」都认；
     * 只认从 M 列起连续的那几列，遇到第一个表头不含 pin 的列就停，避免把右边无关的备注列当成 PIN。
     * 表头为空的列也按位置认（运营可能只删了表头没删数据），最多认 PIN_MAX_COLS 列。
     */
    private function resolvePinCols($sheet): array
    {
        // 按**表头**找 PIN 列，不依赖固定起始列：老模板 PIN 在 M，新模板多了一列二级分类后在 N，都能认
        $maxCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $cols = [];
        for ($i = 1; $i <= $maxCol; $i++) {
            $letter = Coordinate::stringFromColumnIndex($i);
            $head = mb_strtolower(trim((string) $sheet->getCell($letter . '1')->getValue()));
            if ($head !== '' && mb_strpos($head, 'pin') !== false) {
                $cols[] = $letter;
                if (count($cols) >= self::PIN_MAX_COLS) {
                    break;
                }
            }
        }
        return $cols;
    }

    /**
     * buildSpecDict：把整批 Excel 涉及的规格数据一次查出来，返回四张检索表（逐行校验共用，避免每行查库）：
     *   tpls    [分类id => [模板id, ...]]                分类检查用（该分类有没有挂规格模板）
     *   items   [模板id => [规格项小写名 => ['id'=>规格项id,'title'=>规格项名]]]
     *   opts    [规格项id => [规格值小写文本 => ['id'=>规格值id,'value'=>规格值原文]]]
     *   tpl_cid [模板id => 分类id]                       落库时写 category_id 用
     * 键统一按 mb_strtolower 折叠：MySQL utf8mb4_unicode_ci 比较不区分大小写，PHP 数组键区分，
     * 不折叠会出现「库里能查到、PHP 查不到」的假阴性。
     */
    private function buildSpecDict(array $rawList): array
    {
        // 先收集这批 Excel 提到的全部规格项名与规格值文本（去重）
        $titles = [];
        $values = [];
        foreach ($rawList as $raw) {
            if (trim((string) $raw) === '') {
                continue;
            }
            foreach ($this->parseSpecPairs((string) $raw)['pairs'] as $pair) {
                $titles[mb_strtolower($pair['item'])] = true;
                $values[mb_strtolower($pair['value'])] = true;
            }
        }
        if (!$titles) {
            return ['tpls' => [], 'items' => [], 'opts' => [], 'tpl_cid' => []];
        }

        // 模板全量（227 行，量小）：分类 → 模板 id 列表
        $tpls = [];
        $tplCid = [];
        foreach (Db::name('goods_rule_tpl')->field('id,cid')->select() as $t) {
            $tpls[(int) $t['cid']][] = (int) $t['id'];
            $tplCid[(int) $t['id']] = (int) $t['cid'];
        }

        // 规格项：只查这批提到的标题，按模板分组
        $items = [];
        $itemIds = [];
        foreach (Db::name('goods_rule_item')->whereIn('title', array_keys($titles))
            ->field('id,rule_tpl_id,title')->select() as $i) {
            $items[(int) $i['rule_tpl_id']][mb_strtolower((string) $i['title'])] =
                ['id' => (int) $i['id'], 'title' => (string) $i['title']];
            $itemIds[] = (int) $i['id'];
        }

        // 规格值：只查涉及的规格项 + 这批提到的值文本
        $opts = [];
        if ($itemIds && $values) {
            foreach (Db::name('goods_rule_option')->whereIn('rule_item_id', $itemIds)
                ->whereIn('value', array_keys($values))->field('id,rule_item_id,value')->select() as $o) {
                $opts[(int) $o['rule_item_id']][mb_strtolower((string) $o['value'])] =
                    ['id' => (int) $o['id'], 'value' => (string) $o['value']];
            }
        }

        return ['tpls' => $tpls, 'items' => $items, 'opts' => $opts, 'tpl_cid' => $tplCid];
    }

    /**
     * resolveSpecRow：按用户要求的「分类 → 规格项 → 规格值」三步校验一行规格，产出勾选表待插行
     *
     * ① 分类：只认 Excel「商品分类」列填的**末级分类**（cate_id）自己挂的规格模板——
     *    该分类没挂模板就直接失败，**不向一级分类（cate_pid）兜底**；
     *    只填一级分类 id 的行，cate_id 就是那个一级分类，查它自己的模板，同样不兜底；
     * ② 规格项：项名必须出现在该分类的模板里；
     * ③ 规格值：该规格项下必须有这个值。
     * 任一步不满足返回 error（调用方整行记「上传失败」）；同一对重复写只落一条。
     *
     * @return array{rows?:array,gid?:int,error?:string} rows 为 sp_goods_rule_selected 待插行（不含 goods_id）；
     *               gid = 该末级分类的规格模板 id（编辑器打开时本就会按分类派生规格路径，gid 只是对齐）
     */
    private function resolveSpecRow(string $raw, array $cate, array $dict): array
    {
        $parsed = $this->parseSpecPairs($raw);
        if (!empty($parsed['error'])) {
            return ['error' => $parsed['error']];
        }

        // ① 分类：只看末级分类（cate_id）自己挂的模板，不向一级分类兜底
        $cid = (int) $cate['cate_id'];
        $orderedTpls = $dict['tpls'][$cid] ?? [];
        if (!$orderedTpls) {
            return ['error' => '商品分类 ' . $cid . ' 没有挂规格模板，无法导入规格'
                . '（先在后台「商品规格」页给该分类建模板）'];
        }

        // ②③ 逐对校验并定位：只在这个分类自己的模板里找项和值，找不到就失败
        $rows = [];
        $seen = [];
        foreach ($parsed['pairs'] as $pair) {
            $titleKey = mb_strtolower($pair['item']);
            $valueKey = mb_strtolower($pair['value']);
            $hit = null;
            $titleFound = false;
            foreach ($orderedTpls as $tplId) {
                $item = $dict['items'][$tplId][$titleKey] ?? null;
                if (!$item) {
                    continue;
                }
                $titleFound = true;
                $opt = $dict['opts'][$item['id']][$valueKey] ?? null;
                if ($opt) {
                    $hit = ['tpl_id' => $tplId, 'item_id' => $item['id'], 'opt' => $opt];
                    break;
                }
            }
            if (!$titleFound) {
                return ['error' => '规格项「' . $pair['item'] . '」不存在于分类 ' . $cid . ' 的规格模板'];
            }
            if (!$hit) {
                return ['error' => '规格值「' . $pair['value'] . '」不存在于规格项「' . $pair['item'] . '」下'
                    . '（可到后台「商品规格」页核对）'];
            }
            // 同一对规格去重（单元格里重复粘贴同一行不会产生重复勾选）
            $key = $hit['item_id'] . "\0" . $hit['opt']['id'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $rows[] = [
                'category_id' => $dict['tpl_cid'][$hit['tpl_id']],
                'tpl_id' => $hit['tpl_id'],
                'item_id' => $hit['item_id'],
                'val_id' => $hit['opt']['id'],
                'val_name' => $hit['opt']['value'],   // 落库用库里原文，不沿用 Excel 的大小写
            ];
        }

        // gid = 该末级分类的规格模板 id
        $gid = (int) ($orderedTpls[0] ?? 0);

        return ['rows' => $rows, 'gid' => (int) $gid];
    }

    /**
     * writeSpecRows：把校验通过的规格写库 —— 勾选表插入 + attrs 写穿 + 包装/品牌镜像。
     * 与后台编辑器保存（dealRule + dealOther）同一套口径：规格勾选是筛选真源，
     * attrs 是它的投影（goodsAttrRows 派生 + 保留附加参数），「包装/方式」「品牌归属地」镜像行
     * 由 common.php 的 sync 函数按商品字段补齐，保证分类页筛选/计数一致。
     * 必须在商品行已存在之后调用（更新场景传 $preservedAttrs = 旧 attrs，附加参数不丢）。
     */
    private function writeSpecRows(int $goodsId, array $rows, int $gid, array $preservedAttrs = []): void
    {
        $insert = [];
        foreach ($rows as $r) {
            $r['goods_id'] = $goodsId;
            $insert[] = $r;
        }
        Db::name('goods_rule_selected')->insertAll($insert);

        // attrs 写穿：规格派生行 + 附加参数（与 dealOther 相同：传旧 attrs 则额外行保留）
        $attrs = goodsAttrRows([$goodsId], $preservedAttrs ? [$goodsId => $preservedAttrs] : [], true, true)[$goodsId] ?? [];
        Db::name('goods')->where('id', $goodsId)->update([
            'gid' => $gid,
            'attrs' => $attrs ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : null,
        ]);

        // 与 dealOther 相同的两行镜像：包装/方式（真源 bzdw）、品牌归属地（真源 shudi）
        if (function_exists('syncGoodsPackRule')) {
            syncGoodsPackRule($goodsId);
        }
        if (function_exists('syncGoodsBrandOriginRule')) {
            syncGoodsBrandOriginRule($goodsId);
        }
    }

    /**
     * specTextByGoods：导出用 —— 商品 id => 「规格项:规格值」多行文本。
     * 按规格项 sort_order 排序（与前台参数信息展示同序），导出的文件可直接再导回来。
     */
    private function specTextByGoods(array $goodsIds): array
    {
        $goodsIds = array_values(array_unique(array_filter(array_map('intval', $goodsIds))));
        if (!$goodsIds) {
            return [];
        }
        $rows = Db::name('goods_rule_selected')->alias('s')
            ->leftJoin('goods_rule_item i', 'i.id = s.item_id')
            ->leftJoin('goods_rule_option o', 'o.id = s.val_id')
            ->whereIn('s.goods_id', $goodsIds)
            ->field('s.goods_id, i.title, i.sort_order, IF(s.val_name <> "", s.val_name, o.value) AS val_name')
            ->order('i.sort_order asc, i.id asc, s.val_id asc')
            ->select()->toArray();
        $out = [];
        $seen = [];
        foreach ($rows as $r) {
            $title = trim((string) $r['title']);
            $val = trim((string) $r['val_name']);
            if ($title === '' || $val === '') {
                continue;
            }
            $gid = (int) $r['goods_id'];
            // 按「规格项 + 规格值」去重：库里有历史脏数据（同一值挂了多条不同 val_id，
            // 如商品 2947 的「安装方式:全贴」有两条），不去重会让导出的 Excel 出现重复行
            $key = $gid . "\0" . $title . "\0" . $val;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $prefix = isset($out[$gid]) ? $out[$gid] . "\n" : '';
            $out[$gid] = $prefix . $title . ':' . $val;
        }
        return $out;
    }

    /**
     * line：导入日志的一行；带上 goods_id 后前端可直接跳到前台商品详情
     * @param int $goodsId 本次动作对应的商品 id（新增/更新/跳过时为已有 id），0 表示没有
     */
    private function line(int $row, string $sku, string $name, string $status, string $msg, int $goodsId = 0): array
    {
        // 基础字段与历史一致，前端日志窗原样兼容
        $item = ['row' => $row, 'sku' => $sku, 'name' => $name, 'status' => $status, 'msg' => $msg];
        // 只有拿到真实商品 id 才加这个字段，避免老调用方看到的日志多一个 0
        if ($goodsId > 0) {
            $item['goods_id'] = $goodsId;
        }
        return $item;
    }

    /* ------------------------------------------------------------------ 图片/资料资源 ---- */

    /**
     * 按命名规则识别一个资源文件名。
     *
     * 只认**用途关键字 + 可选序号**，前面那截「料号」可有可无：
     *   `img1.jpg` / `SGS图.pdf` / `承认书.pdf`       → 料号为空（归属看所在子目录）
     *   `ABC_img1.jpg` / `ABA-HDM-013-K09_A_img.jpg` → 料号取前缀（前缀里可以带下划线，从结尾锚定）
     *
     * @return array{sku:string,field:string,multi:bool,keyword:string,index:int,ext:string,rule:array}|null
     */
    private function parseResourceName(string $filename): ?array
    {
        $name = basename(str_replace('\\', '/', $filename));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $stem = pathinfo($name, PATHINFO_FILENAME);
        if ($stem === '' || $ext === '') {
            return null;
        }

        // 第一轮：文件名关键字
        foreach (self::RESOURCE_RULES as $rule) {
            $kw = preg_quote($rule['keyword'], '/');
            // 料号前缀**可以省略**：`img1` / `SGS图` / `完整SGS图` 这种只写用途也认
            // （这时归属完全靠文件所在的子目录名）；写了前缀就在「与 Excel 平铺」时当料号用。
            // 前缀和关键字之间**不强制下划线**：`FPC承认书.pdf` 这种真实文件名也要认；
            // 有下划线时前缀会带着尾部 `_`，下面取 SKU 时统一去掉。
            // i：关键字大小写不敏感（IMG / 3D / SGS / PDF），中文不受影响。
            if (!preg_match('/^(.*?)' . $kw . '(\d*)$/iu', $stem, $m)) {
                continue;
            }
            // 关键字命中了但后缀不属于该字段（如 2D图.txt）→ 不认这个文件
            if (!in_array($ext, $rule['ext'], true)) {
                continue;
            }
            // 前缀末尾可能带 _（HYC45D-100_承认书），去掉后再当 SKU 用
            $sku = rtrim(trim($m[1] ?? ''), '_');
            return [
                'sku' => $sku,
                'field' => $rule['field'],
                'multi' => $rule['multi'],
                'keyword' => $rule['keyword'],
                'index' => $m[2] === '' ? 0 : (int) $m[2],
                'ext' => $ext,
                'rule' => $rule,
            ];
        }

        // 第二轮：按后缀归类（abc.jpg → 轮播图；任意 pdf → PDF产品图；任意 .step → 3D图）
        foreach (self::EXT_RULES as $rule) {
            if (!in_array($ext, $rule['ext'], true)) {
                continue;
            }
            // 序号取文件名末尾数字（IMG_6001 → 6001），保证多张图顺序稳定
            preg_match('/(\d+)$/', $stem, $num);
            return [
                'sku' => '',
                'field' => $rule['field'],
                'multi' => $rule['multi'],
                'keyword' => '.' . $ext,
                'index' => ($num[1] ?? '') === '' ? 0 : (int) $num[1],
                'ext' => $ext,
                'rule' => $rule,
            ];
        }

        return null;
    }

    /**
     * 资源文件归属哪个商品：
     *   ① 文件在子目录里 → 用**子目录名**（相对所选文件夹的第一段），文件名前缀不参与；
     *   ② 与 Excel 平铺 → 用文件名 `_关键字` 前面的前缀。
     */
    private function resourceOwner(string $relPath): string
    {
        $rel = str_replace('\\', '/', trim($relPath));
        $parts = array_values(array_filter(explode('/', ltrim($rel, '/')), fn ($v) => $v !== '' && $v !== '.'));
        return count($parts) > 1 ? trim($parts[0]) : '';
    }

    /**
     * checkImportResources：批量检查资源是否「服务器上已有且大小一致」
     *
     * 用途：前端在真正上传前先问一次，已存在的文件直接跳过，不再把几十 MB 重传一遍。
     * 判断口径只比大小（够用且便宜）；大小不同（文件被改过/重导出）仍会照常上传。
     *
     * @param array $items [['path' => 'SKU/a.jpg', 'size' => 12345], ...]
     * @return array 每项返回 path/exists/sku/name/url
     */
    public function checkImportResources(array $items): array
    {
        $out = [];
        foreach ($items as $it) {
            // 相对路径（料号目录/文件名）
            $rel = (string) ($it['path'] ?? '');
            // 前端给的字节数，0 表示不知道 → 不做跳过
            $size = (int) ($it['size'] ?? 0);
            // SKU 仍按「第一段目录名」取，与落盘口径一致
            $sku = $this->resourceOwner($rel);
            // 文件名去掉路径
            $name = basename(str_replace('\\', '/', $rel));
            // 默认不存在
            $exists = false;
            // 命中时返回的访问地址
            $url = '';
            if ($sku !== '' && $name !== '' && $size > 0) {
                // 目标文件就是 storeImportResource 会写入的那个位置
                $file = $this->resourceDir($sku) . DIRECTORY_SEPARATOR . $name;
                // 存在且大小一致 → 可以跳过重传
                if (is_file($file) && filesize($file) === $size) {
                    $exists = true;
                    // 与 storeImportResource 返回的 url 完全同口径
                    $url = '/storage/product/' . goods_safe_name($sku) . '/' . $name;
                }
            }
            $out[] = ['path' => $rel, 'exists' => $exists, 'sku' => $sku, 'name' => $name, 'url' => $url];
        }
        return $out;
    }

    /**
     * 导入资源的上传落盘：按文件名识别出 SKU 与字段，存进 public/storage/product/<SKU>/。
     *
     * @param array $file ThinkPHP 的 UploadedFile（或兼容数组）
     * @return array{sku:string,field:string,name:string,url:string}
     * @throws \RuntimeException 文件名不合规 / 扩展名不被该字段接受 / 落盘失败
     */
    public function storeImportResource($file, string $relPath = ''): array
    {
        $origin = is_array($file) ? (string) ($file['name'] ?? '') : (string) $file->getOriginalName();
        $name = basename(str_replace('\\', '/', $origin));
        $parsed = $this->parseResourceName($name);
        if (!$parsed) {
            throw new \RuntimeException('文件名不可识别：要么以 完整SGS图 / SGS图 / SGS / 完整承诺书 / 承认书 / 3D图 / 备注图 结尾，要么后缀是 .dwg / .dxf / .pdf / .step / .stp / .iges / .igs / .png / .jpg / .jpeg');
        }
        // parseResourceName 已按字段过滤过后缀，这里保留一次兜底校验（防规则表被误改）
        $accepted = in_array($parsed['ext'], $parsed['rule']['ext'], true);
        if (!$accepted) {
            throw new \RuntimeException('扩展名 .' . $parsed['ext'] . ' 不被「' . $parsed['keyword'] . '」接受');
        }

        // 归属哪个商品：**优先看文件所在的子目录**（子目录名 = 商品料号），文件名前缀不参与判断；
        // 平铺在所选文件夹根下的图片不算（返回空串 → 调用方拒绝）。
        $sku = $this->resourceOwner($relPath);
        if ($sku === '') {
            // 平铺在所选文件夹根下的图片一律**不导入**（归属只看子目录名）
            throw new \RuntimeException('平铺在文件夹里的图片不导入：请新建一个以商品料号命名的子文件夹（如 批量上传测试123/），把图片放进去再导');
        }
        if (strpos($sku, '..') !== false || strpos($sku, "\0") !== false) {
            throw new \RuntimeException('SKU 非法');
        }

        $dir = $this->resourceDir($sku);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('目录创建失败：' . $dir);
        }
        $dest = $dir . DIRECTORY_SEPARATOR . $name;

        if (is_array($file)) {
            if (!@move_uploaded_file((string) $file['tmp_name'], $dest)) {
                throw new \RuntimeException('文件落盘失败');
            }
        } else {
            $file->move($dir, $name);
        }
        @chmod($dest, 0644);

        return [
            'sku' => $sku,
            'field' => $parsed['field'],
            'name' => $name,
            'url' => '/storage/product/' . goods_safe_name($sku) . '/' . $name,
        ];
    }

    /**
     * storeImportZip：把上传的压缩包解到 public/storage/product/<压缩包名>/ 下
     *
     * 用途：3D 的 .igs/.step 是文本，压缩后能小 5 倍左右（实测 126MB→24MB），
     * 让运营把料号目录压成「料号.zip」再传，比逐个文件传快得多。
     * 压缩包名 = 商品料号（如 HYC45D-05FPCXX-100.zip）；包内可以有子目录，只取文件名。
     *
     * @param array $file ThinkPHP 的 UploadedFile（或兼容数组）
     * @return array 每个解出来的文件一条 {sku,field,name,url}
     * @throws \RuntimeException 包名不合法 / 打不开 / 里面没有可识别的资源
     */
    public function storeImportZip($file, string $relPath = ''): array
    {
        // 原始文件名（含 .zip）
        $origin = is_array($file) ? (string) ($file['name'] ?? '') : (string) $file->getOriginalName();
        $base = basename(str_replace('\\', '/', $origin));
        // 料号 = 去掉 .zip 的文件名；没有就用所在子目录名
        $sku = trim((string) preg_replace('/\.zip$/i', '', $base));
        if ($sku === '') {
            $sku = $this->resourceOwner($relPath);
        }
        if ($sku === '') {
            throw new \RuntimeException('压缩包名不可识别：请用商品料号命名，如 HYC45D-05FPCXX-100.zip');
        }
        if (strpos($sku, '..') !== false || strpos($sku, "\0") !== false) {
            throw new \RuntimeException('压缩包名非法');
        }

        // 本地临时文件路径（ThinkPHP 上传对象已把临时文件放好）
        $tmp = is_array($file) ? (string) ($file['tmp_name'] ?? '') : $file->getPathname();
        if ($tmp === '' || !is_file($tmp)) {
            throw new \RuntimeException('压缩包落盘失败');
        }

        // 打开 zip
        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            throw new \RuntimeException('压缩包打不开（不是有效的 zip）');
        }

        // 目标目录
        $dir = $this->resourceDir($sku);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $zip->close();
            throw new \RuntimeException('目录创建失败：' . $dir);
        }

        // 允许解出来的后缀：图片 + PDF + CAD/3D 工程图
        $allowed = array_unique(array_merge(self::EXT_MEDIA, self::EXT_3D, self::EXT_IMAGE));
        $out = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            // 包内原始路径
            $entry = (string) $zip->getNameIndex($i);
            // 目录项跳过
            if ($entry === '' || substr($entry, -1) === '/') {
                continue;
            }
            // macOS 打包产生的垃圾目录与隐藏文件跳过
            if (strpos($entry, '__MACOSX') !== false) {
                continue;
            }
            $name = basename(str_replace('\\', '/', $entry));
            if ($name === '' || $name[0] === '.') {
                continue;
            }
            // 后缀不在白名单里的忽略（如包里的 xlsx / txt）
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }
            // 直接写文件，不用 extractTo，避免包内路径穿越写到目录外
            $data = $zip->getFromIndex($i);
            if ($data === false) {
                continue;
            }
            $dest = $dir . DIRECTORY_SEPARATOR . $name;
            if (@file_put_contents($dest, $data) === false) {
                continue;
            }
            @chmod($dest, 0644);
            // 按文件名识别它属于哪个字段（识别不了也保留文件，字段留空）
            $parsed = $this->parseResourceName($name);
            $out[] = [
                'sku' => $sku,
                'field' => $parsed['field'] ?? '',
                'name' => $name,
                'url' => '/storage/product/' . goods_safe_name($sku) . '/' . $name,
            ];
        }
        $zip->close();

        // 一个能认的文件都没有 → 当作失败，方便前端提示
        if (!$out) {
            throw new \RuntimeException('压缩包里没有可识别的图片/资料文件');
        }
        return $out;
    }

    /**
     * storeImportGzip：接收浏览器压好的 `<原名>.gz`，在服务器解压后按原名归档
     *
     * 前端对 .igs/.step 这类文本工程图先 gzip（实测 37MB → 7MB），上传时间按体积缩短；
     * 这里解开后走与 storeImportResource 完全相同的落盘/识别规则，导入逻辑不用改。
     *
     * @param array $file ThinkPHP 的 UploadedFile（或兼容数组）
     * @return array{sku:string,field:string,name:string,url:string}
     * @throws \RuntimeException 文件名不可识别 / 解压失败 / 落盘失败
     */
    public function storeImportGzip($file, string $relPath = ''): array
    {
        // 上传时的文件名（形如 HYC45D-05FPC04-100.igs.gz）
        $origin = is_array($file) ? (string) ($file['name'] ?? '') : (string) $file->getOriginalName();
        $base = basename(str_replace('\\', '/', $origin));
        // 去掉末尾 .gz 才是真实文件名
        $name = basename(substr($base, 0, -3));
        // 按真实文件名识别字段（与未压缩时同一套规则）
        $parsed = $this->parseResourceName($name);
        if (!$parsed) {
            throw new \RuntimeException('压缩文件名不可识别：' . $name);
        }
        // 归属仍看相对路径的第一段目录（路径也带着 .gz，去掉后再取）
        $rel = (string) preg_replace('/\.gz$/i', '', $relPath);
        $sku = $this->resourceOwner($rel);
        if ($sku === '') {
            throw new \RuntimeException('平铺在文件夹里的文件不导入：请放进以商品料号命名的子文件夹');
        }
        if (strpos($sku, '..') !== false || strpos($sku, "\0") !== false) {
            throw new \RuntimeException('SKU 非法');
        }

        // 读上传的临时文件
        $tmp = is_array($file) ? (string) ($file['tmp_name'] ?? '') : $file->getPathname();
        $raw = ($tmp !== '' && is_file($tmp)) ? @file_get_contents($tmp) : false;
        if ($raw === false) {
            throw new \RuntimeException('压缩文件落盘失败');
        }
        // 解压（失败说明客户端压坏了/不是 gzip）
        $data = @gzdecode($raw);
        if ($data === false) {
            throw new \RuntimeException('gz 文件解压失败');
        }

        // 写到与普通上传相同的位置
        $dir = $this->resourceDir($sku);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('目录创建失败：' . $dir);
        }
        $dest = $dir . DIRECTORY_SEPARATOR . $name;
        if (@file_put_contents($dest, $data) === false) {
            throw new \RuntimeException('解压后写盘失败');
        }
        @chmod($dest, 0644);

        return [
            'sku' => $sku,
            'field' => $parsed['field'],
            'name' => $name,
            'url' => '/storage/product/' . goods_safe_name($sku) . '/' . $name,
        ];
    }

    /**
     * 把商品目录里的资源文件回填到字段。
     *
     * @param string $mode full  = 新插入的商品：按目录全量写（目录里没有轮播图就写 `[]`，与全库口径一致）
     *                     merge = 重复 SKU 选「更新」：**用本次上传的图片**重写对应字段
     *                             （配合 $onlyNames 只认这一批文件；多值按序号排序，单值取序号最小的），
     *                             本次没上传图片的字段一律不动（免得把编辑器里单独维护的图冲掉）
     */
    public function applySkuResources(int $goodsId, string $sku, string $mode = 'full', array $onlyNames = []): array
    {
        $dir = $this->resourceDir($sku);
        if ($sku === '' || !is_dir($dir)) {
            return [];
        }
        // $onlyNames 非空时只认这几个文件（= 本次导入上传的那批）：运营把文件改名/删名后重新导入，
        // 字段就跟着文件夹走，不会再把上一批残留的老图并进来
        $names = $onlyNames
            ? array_values(array_unique(array_filter(array_map(fn ($v) => basename((string) $v), $onlyNames))))
            : (scandir($dir) ?: []);

        $current = [];
        if ($mode !== 'full') {
            $current = Db::name('goods')->where('id', $goodsId)
                ->field('slider_image,img3dlist,img2d,img3d,sgsimg,comimg,ppdf,epdf,logoimg')
                ->find() ?: [];
        }

        $grouped = [];
        $singleWarn = [];
        foreach ($names as $fn) {
            if ($fn === '.' || $fn === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $fn;
            if (!is_file($path)) {
                continue;
            }
            $parsed = $this->parseResourceName($fn);
            // 归属已由**目录**决定（这个目录就是本商品的），所以只看文件名里有没有用途关键字：
            // 前缀写的是商品料号、别的料号、甚至不写，都算本商品的资源
            if (!$parsed) {
                continue;
            }
            $grouped[$parsed['field']][] = [
                'index' => $parsed['index'],
                'url' => '/storage/product/' . goods_safe_name($sku) . '/' . $fn,
            ];
        }
        if (!$grouped) {
            return [];
        }

        $updates = [];
        $skipped = [];
        foreach ($grouped as $field => $items) {
            usort($items, fn ($a, $b) => $a['index'] <=> $b['index']);
            $urls = array_values(array_unique(array_column($items, 'url')));
            $multi = (bool) $this->ruleByField($field)['multi'];
            if ($multi) {
                $updates[$field] = json_encode($urls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } else {
                if (count($urls) > 1) {
                    $singleWarn[$field] = $urls;
                }
                $updates[$field] = $urls[0];
            }
        }

        // 用户端展示图：轮播图第一张 → 水印缓存地址（读时由 WatermarkService 补版本令牌）
        if (!empty($grouped['slider_image']) && !in_array('slider_image', $skipped, true)) {
            $first = json_decode($updates['slider_image'], true)[0] ?? '';
            if ($first !== '') {
                $updates['logoimg'] = \app\common\service\WatermarkService::cacheUrlFor($first) ?: $first;
            }
        } elseif ($mode === 'full') {
            // 全库口径：没有轮播图时 slider_image 是 []，不是空串（存量 13.2 万行无空串）
            $updates['slider_image'] = json_encode([], JSON_UNESCAPED_SLASHES);
        }
        if (!empty($updates['ppdf'])) {
            $updates['epdf'] = $updates['ppdf'];
        }

        if (!$updates) {
            return ['updates' => [], 'skipped' => $skipped, 'single_warn' => []];
        }
        $updates['update_time'] = now();

        Db::name('goods')->where('id', $goodsId)->update($updates);

        // 轮播图文件名命中 PIN 料号 → 自动写 pin[].img；前台点 PIN 切图就靠这个键
        if (!empty($grouped['slider_image'])) {
            $this->bindPinImages($goodsId, $grouped['slider_image']);
        }

        return ['updates' => $updates, 'skipped' => $skipped, 'single_warn' => $singleWarn];
    }

    /**
     * bindPinImages：把「文件名 == PIN 料号，或以『料号_』开头」的轮播图写进 pin[].img。
     * 命中规则与后台编辑器 autoBindByNo 一致（前缀只认下划线，避免 ABC 误配 ABC-3D）；
     * 多个料号都能命中时取最长的那个；没命中的 PIN 保留原绑定不动。
     *
     * @param int   $goodsId 商品 id
     * @param array $items   $grouped['slider_image']（每项含 index / url）
     */
    private function bindPinImages(int $goodsId, array $items): void
    {
        $row = Db::name('goods')->where('id', $goodsId)->field('pin')->find();
        $pins = json_decode((string) ($row['pin'] ?? ''), true);
        if (!is_array($pins) || !$pins) {
            return;   // 没有 PIN 位就没有可绑的目标
        }

        // 按序号排好，跟轮播图落库顺序一致
        usort($items, fn ($a, $b) => $a['index'] <=> $b['index']);

        $bound = 0;
        foreach ($items as $it) {
            // 取文件名去掉扩展名后的主体（URL 里可能带 %xx，先解码再比）
            $base = basename((string) parse_url($it['url'], PHP_URL_PATH));
            $stem = rawurldecode(pathinfo($base, PATHINFO_FILENAME));

            $hitIdx = -1;
            $hitLen = -1;
            foreach ($pins as $i => $p) {
                $no = trim((string) ($p['no'] ?? ''));
                if ($no === '' || strlen($no) <= $hitLen) {
                    continue;
                }
                // 命中条件：文件名 == 料号，或文件名以「料号_」开头
                if ($stem === $no || (strpos($stem, $no) === 0 && substr($stem, strlen($no), 1) === '_')) {
                    $hitIdx = $i;
                    $hitLen = strlen($no);
                }
            }
            if ($hitIdx >= 0) {
                $pins[$hitIdx]['img'] = $it['url'];
                $bound++;
            }
        }

        if ($bound > 0) {
            Db::name('goods')->where('id', $goodsId)->update([
                'pin' => json_encode($pins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }

    /**
     * 目录空了就删掉（只删空目录，不会碰别人还有文件的情况）
     */
    private function pruneEmptyDir(string $sku): void
    {
        $dir = $this->resourceDir($sku);
        if ($sku !== '' && is_dir($dir)) {
            @rmdir($dir);
        }
    }

    /**
     * 清理「导入前上传了、但没有入库商品」的资源文件。
     *
     * 只删前端本次上传清单里、且**库内不存在该 SKU 商品**的文件（失败行、前缀对不上任何 SKU 的），
     * 并收掉因此变空的目录；SKU 已存在的行可能要靠这些文件「只填空」补图，绝不误删。
     *
     * @param array $uploaded storeImportResource() 的返回项列表：[{sku,name,url}, ...]
     * @return array [{sku:int|string, count:int}, ...]
     */
    private function cleanupOrphanResources(array $uploaded): array
    {
        if (!$uploaded) {
            return [];
        }
        $bySku = [];
        foreach ($uploaded as $it) {
            $sku = trim((string) ($it['sku'] ?? ''));
            $name = basename((string) ($it['name'] ?? ''));
            if ($sku !== '' && $name !== '') {
                $bySku[$sku][] = $name;
            }
        }

        $out = [];
        foreach ($bySku as $sku => $names) {
            if (Db::name('goods')->where('sku', $sku)->value('id')) {
                continue;   // 有商品 → 保留
            }
            $dir = $this->resourceDir($sku);
            $n = 0;
            foreach (array_unique($names) as $name) {
                $f = $dir . DIRECTORY_SEPARATOR . $name;
                if (is_file($f) && @unlink($f)) {
                    $n++;
                }
            }
            if ($n > 0) {
                @rmdir($dir);   // 目录还非空时 rmdir 会自然失败，不会误删别人的文件
                $out[] = ['sku' => $sku, 'count' => $n];
            }
        }

        return $out;
    }

    /**
     * 按字段名取规则定义
     */
    private function ruleByField(string $field): array
    {
        // 先查关键字规则，再查后缀规则（ppdf 现在只存在于 EXT_RULES 里）
        foreach ([self::RESOURCE_RULES, self::EXT_RULES] as $rules) {
            foreach ($rules as $rule) {
                if ($rule['field'] === $field) {
                    return $rule;
                }
            }
        }
        return ['keyword' => '', 'field' => $field, 'multi' => false, 'ext' => []];
    }

    /**
     * 商品资源的归档目录：public/storage/product/<SKU>
     */
    private function resourceDir(string $sku): string
    {
        $root = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'product';
        $sku = trim(str_replace(['/', '\\'], '-', $sku));
        if ($sku === '') {
            return rtrim($root, DIRECTORY_SEPARATOR);
        }
        return $root . DIRECTORY_SEPARATOR . goods_safe_name($sku);
    }

    /**
     * 按表头关键字解析列 → ['sku' => 'A', ...]；识别不到的关键字回退为定义顺序
     */
    private function resolveColumns($sheet): array
    {
        $colCount = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $letters = [];
        $headers = [];
        for ($i = 1; $i <= $colCount; $i++) {
            $letter = Coordinate::stringFromColumnIndex($i);
            $letters[$i - 1] = $letter;
            $headers[$letter] = mb_strtolower(trim((string) $sheet->getCell($letter . '1')->getValue()));
        }

        $used = [];
        $map = [];
        foreach (static::COLUMNS as $idx => $def) {
            $found = null;
            foreach ($letters as $letter) {
                if (isset($used[$letter])) {
                    continue;
                }
                $h = $headers[$letter] ?? '';
                foreach ($def['match'] as $kw) {
                    if ($kw !== '' && mb_strpos($h, mb_strtolower($kw)) !== false) {
                        $found = $letter;
                        break 2;
                    }
                }
            }
            if ($found) {
                $map[$def['key']] = $found;
                $used[$found] = true;
            } else {
                // no_fallback 的列（二级分类）找不到表头就当没有：老模板只有一列「商品分类」，
                // 按下标兜底会把邻列（盖楼码）误当二级分类
                $map[$def['key']] = !empty($def['no_fallback']) ? null : ($letters[$idx] ?? null);
            }
        }

        return $map;
    }

    /**
     * 导出清单：Excel 文件名 + 每个 SKU 的资源文件
     */
    public function exportManifest(string $ids): array
    {
        $goodsList = $this->fetchGoods($ids);

        $skus = [];
        foreach ($goodsList as $g) {
            $sku = (string) $g['sku'];
            $skus[] = [
                'sku' => $sku,
                'files' => $this->scanSkuResources($sku),
            ];
        }

        return [
            'excel_name' => self::EXCEL_NAME,
            'goods_count' => count($goodsList),
            'file_count' => array_sum(array_map(fn ($s) => count($s['files']), $skus)),
            'skus' => $skus,
            // 「供应商ID」列写不出来的行：商户没有简码 / 根本没有商户，导出日志里直接报出来
            'warnings' => $this->sellerCodeWarnings($goodsList),
        ];
    }

    /**
     * 找出「供应商ID」列为空的商品（商户没有简码，或商品没有商户），供导出日志提示
     */
    private function sellerCodeWarnings(array $goodsList): array
    {
        $warnings = [];
        foreach ($goodsList as $g) {
            $code = isset($g['seller_code']) ? (string) $g['seller_code'] : '';
            if ($code !== '') {
                continue;
            }
            $sellerId = (int) $g['seller_id'];
            $warnings[] = $sellerId > 0
                ? 'SKU ' . $g['sku'] . '：商户（seller_id=' . $sellerId . '）没有简码，供应商ID 列留空'
                : 'SKU ' . $g['sku'] . '：未匹配到商户（seller_id=0），供应商ID 列留空';
        }
        return $warnings;
    }

    /**
     * 生成导出用 Excel（列顺序同 COLUMNS）并返回二进制内容
     */
    public function buildExcelContent(string $ids): string
    {
        $goodsList = $this->fetchGoods($ids);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $this->writeHeaderRow($sheet);
        $this->writeColumnWidths($sheet);

        $row = 2;
        foreach ($goodsList as $g) {
            $col = 1;
            foreach (static::COLUMNS as $def) {
                $letter = Coordinate::stringFromColumnIndex($col);
                $sheet->setCellValueExplicit($letter . $row, $this->exportCellValue($def['key'], $g), DataType::TYPE_STRING);
                $col++;
            }
            // PIN 位：每个 PIN 占一列，写「料号|名称|今日价格」，与导入格式一致可原样导回
            $pinCol = $this->pinStartCol();
            foreach ((array) ($g['pin'] ?? []) as $p) {
                $last = '';
                foreach ((array) ($p['attr'] ?? []) as $t) {
                    $last = (string) $t['price'];   // 末档价，老数据没有 price 键时用它兜底
                }
                // 优先导出新字段「今日价格」；老 PIN 没有该键时退回末档价，避免导出后价格口径突变
                $todayPrice = ($p['price'] ?? '') !== '' ? (string) $p['price'] : $last;
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($pinCol) . $row,
                    ($p['no'] ?? '') . '|' . ($p['name'] ?? '') . '|' . $todayPrice,
                    DataType::TYPE_STRING
                );
                $pinCol++;
            }
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return (string) $content;
    }

    /**
     * 生成导入模板（列头 + 「填写说明」工作表）
     *
     * 模板只含表头、不放示例数据行，避免用户忘了删示例行而误导入一条假商品；
     * 每个字段的含义与填写要求写在第 2 张「填写说明」表里。
     */
    public function buildTemplateContent(): string
    {
        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('商品信息');

        $this->writeHeaderRow($sheet);
        $this->writeColumnWidths($sheet);

        $help = $spreadsheet->createSheet();
        $help->setTitle('填写说明');
        $help->fromArray(['列', '字段', '是否必填', '说明'], null, 'A1');
        $help->getStyle('A1:D1')->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
        ]);
        $helpRows = [
            ['A', 'SKU(商品料号)', '必填', '商品唯一料号；库内已存在或本文件内重复的行会被跳过。'],
            ['B', '商品名称', '必填', '商品标题。'],
            ['C', '供应商简码', '必填', '填商户简码 sp_seller.code（如 HYC02，不是商户 id）。简码可在后台「商户管理」列表里看到。留空、或库内没有该简码 → 这一行**上传失败**并在导入日志里说明原因（不做 id 兜底、不落 0）。'],
            ['D', '商品分类', '必填', '格式「一级分类id|二级分类id」，如 18|55（FPC插座 → 0.3PH FPC插座）；只填一级分类id 也可（如 18）。留空、格式不对、或该分类 id 不存在 → 这一行**上传失败**并在导入日志里说明原因（不归入默认分类）。'],
            ['E', '盖楼码', '选填', 'sp_goods.glm，盖楼分组码，如 HYC-001107。'],
            ['F', '单价', '选填', '数字，如 0.075。'],
            ['G', '交期', '选填', '文本，如「7天」。'],
            ['H', '库存', '选填', '整数，写入 sp_goods.stock；留空记 0。'],
            ['I', '最小起订量', '选填', '整数。'],
            ['J', '最小包装数量', '选填', '整数。'],
            ['K', '包装单位', '选填', '从下拉里选：编带 / 吸塑盘 / 袋装 / 管装 / 盒装 / 箱装 / 捆 / 卷 / 本 / --。'],
            ['L', '规格', '选填', '格式「规格项:规格值」，一行一对、可多行（单元格内 Alt+Enter 换行，或写字符 \n）。如第一行「排数:4」第二行「间距:1.0mm」。导入时依次校验：① 「商品分类」填的末级分类挂有规格模板（不用一级分类的模板）→ ② 规格项存在于该分类模板 → ③ 该项下有此规格值；任一步不满足该行上传失败并在日志说明。规格项/规格值以后台「商品规格」页该分类模板为准。'],
            ['M/N/O…', 'PIN位1/2/3…', '选填', '每个 PIN 占一列（M、N、O…），一格写「料号|名称|价格」，如 HYC-PJ342B-140|B|3.33。价格只填数量最多那一档（10000+）的价，10+/100+/1000+ 由系统按 ×2.5/×2.4/×2.3 自动算出。名称可留空（写「料号||价格」）。空列表示没有这个 PIN；全部留空 = 该商品不设 PIN 位。'],
        ];
        $help->fromArray($helpRows, null, 'A2');

        // ---- 图片 / 资料文件怎么命名（运营最关心的部分：给能照抄的文件名） ----
        $row = 2 + count($helpRows) + 1;
        $help->setCellValue('A' . $row, '图片 / 资料文件怎么命名：在 Excel 旁边建一个「以商品料号命名的子文件夹」，把图片放进去（平铺在 Excel 旁边的图片不导入）');
        $help->mergeCells('A' . $row . ':C' . $row);
        $help->getStyle('A' . $row)->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
        ]);
        $row++;
        $help->fromArray(['文件名叫成这样', '这是什么图', '不止一张时怎么写'], null, 'A' . $row);
        $help->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
        $row++;
        $resRows = [
            ['任意名字.jpg / IMG_6001.png', '轮播图（商品主图）', '所有 .png/.jpg/.jpeg 都进轮播图；名字等于 PIN 料号会自动绑该 PIN；可多张'],
            ['任意名字.dwg / 任意名字.dxf', '2D图', '按后缀识别，.dwg/.dxf 优先归 2D 图（不再看名字），只能一张'],
            ['任意名字.step', '3D图', '名字带「3D图」或直接用 .step/.stp/.iges/.igs 后缀；可多张（.dwg/.dxf 已归 2D 图）'],
            ['料号_SGS.pdf / 料号_完整SGS图.pdf', '完整SGS图', '名字带「SGS」（不分大小写）或「完整SGS图」，只能一张'],
            ['料号_承认书.pdf / 料号_完整承诺书.pdf', '完整承诺书', '名字带「承认书」或「完整承诺书」，只能一张'],
            ['任意名字.pdf', 'PDF产品图', '其它 .pdf 都归这里，只取一张'],
        ];
        $help->fromArray($resRows, null, 'A' . $row);
        $row += count($resRows) + 1;

        $help->setCellValue('A' . $row,
            '要点：① 子文件夹名必须写商品料号（例如 批量上传测试123/），系统按文件夹认商品；'
            . '② 图片必须放进这样的子文件夹里，平铺在 Excel 旁边的图片不会导入；'
            . '③ 文件名里只写用途就够了，前面的料号想加就加、写错也不影响（归属只看文件夹）；'
            . '④ 识别顺序：先看文件名关键字（SGS图 / SGS / 完整承诺书 / 承认书 / 3D图 / 备注图），'
            . '再看后缀（.dwg/.dxf→2D图优先、.pdf→PDF产品图、.step/.stp/.iges/.igs→3D图、.png/.jpg/.jpeg→轮播图）；都不满足的文件会被忽略；'
            . '⑤ 序号小的排前面（img.jpg 是第一张、img2.jpg 是第二张）；⑥ 没有的文件不用做。');
        $help->mergeCells('A' . $row . ':C' . $row);
        $help->getStyle('A' . $row)->getAlignment()->setWrapText(true);
        $help->getStyle('A' . $row)->applyFromArray(['font' => ['color' => ['rgb' => '606266']]]);
        $help->getRowDimension($row)->setRowHeight(78);

        foreach (['A' => 30, 'B' => 20, 'C' => 66, 'D' => 4] as $letter => $w) {
            $help->getColumnDimension($letter)->setWidth($w);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return (string) $content;
    }

    /**
     * 写表头行（按 COLUMNS 顺序）
     */
    private function writeHeaderRow($sheet): void
    {
        $col = 1;
        foreach (static::COLUMNS as $def) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . '1', $def['label']);
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setWidth($def['width'] ?? 14);
            $col++;
        }
        // PIN 位表头：从列定义之后的第一列起写「PIN位1」「PIN位2」…
        $pinStart = $this->pinStartCol();
        for ($i = 0; $i < self::PIN_MAX_COLS; $i++) {
            $letter = Coordinate::stringFromColumnIndex($pinStart + $i);
            $sheet->setCellValue($letter . '1', 'PIN位' . ($i + 1));
            $sheet->getColumnDimension($letter)->setWidth(30);
        }
        $last = Coordinate::stringFromColumnIndex($pinStart + self::PIN_MAX_COLS - 1);
        $sheet->getStyle('A1:' . $last . '1')->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'size' => 12, 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // 表头写完立刻给「包装单位」列铺下拉：模板与导出共用这里，所以两处都会带下拉
        $this->writePackUnitValidation($sheet->getParent(), $sheet);
    }

    /**
     * columnLetterByKey：在 COLUMNS 里按 key 找列字母；没有这一列返回空串（商户模板没有供应商列）。
     */
    private function columnLetterByKey(string $key): string
    {
        $i = 1;
        foreach (static::COLUMNS as $def) {
            if ($def['key'] === $key) {
                return Coordinate::stringFromColumnIndex($i);
            }
            $i++;
        }
        return '';
    }

    /**
     * ensureOptionSheet：取/建选项工作表。
     * $hidden=true（默认）时隐藏——纯数据源，运营看不到但下拉能读；
     * $hidden=false 时保持可见（目前只用于包装单位选项，实际都传默认 true）。
     */
    private function ensureOptionSheet($spreadsheet, string $title, bool $hidden = true)
    {
        $s = $spreadsheet->getSheetByName($title);
        if ($s === null) {
            $s = $spreadsheet->createSheet();
            $s->setTitle($title);
            if ($hidden) {
                $s->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);
            }
        }
        return $s;
    }

    /**
     * newListValidation：造一个「列表」型数据验证。
     * errorStyle 用 WARNING：历史值（老分类、停用商户）不会被 Excel 硬拦，只提示一次。
     */
    private function newListValidation(string $title, string $formula1, string $error): DataValidation
    {
        $dv = new DataValidation();
        $dv->setType(DataValidation::TYPE_LIST);
        $dv->setErrorStyle(DataValidation::STYLE_WARNING);
        $dv->setAllowBlank(true);
        $dv->setShowErrorMessage(true);
        // PhpSpreadsheet 的写法和 OOXML 语义是反的：setShowDropDown(true) 才写成 showDropDown="0"（显示箭头）
        $dv->setShowDropDown(true);
        $dv->setErrorTitle($title);
        $dv->setError($error);
        $dv->setFormula1($formula1);
        return $dv;
    }

    /**
     * pinStartCol：PIN 位从第几列开始 = 列定义数 + 1。
     * 后台 13 列 → 第 14 列（N）；商户 12 列 → 第 13 列（M）。商户 COLUMNS 覆盖了父类常量，所以按 static 取。
     */
    private function pinStartCol(): int
    {
        return count(static::COLUMNS) + 1;
    }

    /**
     * packUnitColumnLetter：在 COLUMNS 里按 key=bzdw 找「包装单位」是第几列。
     * 后台模板 bzdw 在 K 列、商户模板在 J 列（商户少「供应商ID」列），所以不能写死字母。
     */
    private function packUnitColumnLetter(): string
    {
        return $this->columnLetterByKey('bzdw');
    }

    /**
     * writePackUnitValidation：给「包装单位」列写 Excel 数据验证下拉。
     * 选项放在隐藏的「包装单位选项」工作表里（单元格内联列表有 255 字符上限，中文很容易超）。
     * 用 WARNING 而不是 STOP：历史值（托盘/装盘等）不会被 Excel 拦下来，只是提示一次。
     *
     * @param \PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet 工作簿（用来创建隐藏选项表）
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet 商品信息表
     * @param int $maxRow 下拉覆盖到第几行（导出的数据行、模板留白行都靠它）
     */
    protected function writePackUnitValidation($spreadsheet, $sheet, int $maxRow = 5000): void
    {
        $letter = $this->packUnitColumnLetter();
        if ($letter === '' || $spreadsheet === null) {
            return;
        }
        // 同一工作簿只建一次选项表（导出/模板各调一次，避免重名异常）
        $opt = $spreadsheet->getSheetByName('包装单位选项');
        if ($opt === null) {
            $opt = $spreadsheet->createSheet();
            $opt->setTitle('包装单位选项');
            foreach (self::PACK_UNITS as $k => $v) {
                $opt->setCellValue('A' . ($k + 1), $v);
            }
            // 隐藏：运营看不到这张表，但下拉能读到
            $opt->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);
        }

        // 直接 new 一个：用 $sheet->getCell('K2')->getDataValidation() 会顺带把校验挂到 K2 单元格上，
        // 再 setDataValidation('K2:K5000') 就出现两条重复规则
        $dv = new DataValidation();
        $dv->setType(DataValidation::TYPE_LIST);              // 类型 = 下拉列表
        $dv->setErrorStyle(DataValidation::STYLE_WARNING);    // 不拦人，只提示
        $dv->setAllowBlank(true);                             // 选填，空着不报错
        $dv->setShowErrorMessage(true);
        // PhpSpreadsheet 写 XML 时是反着写的：属性 showDropDown=1 表示「隐藏下拉箭头」，
        // 而 setShowDropDown(true) 会被写成 0（= 显示箭头）。要箭头就传 true。
        $dv->setShowDropDown(true);
        $dv->setErrorTitle('包装单位');
        $dv->setError('请从下拉里选：' . implode(' / ', self::PACK_UNITS));
        $dv->setFormula1("'包装单位选项'!\$A\$1:\$A\$" . count(self::PACK_UNITS));
        $sheet->setDataValidation($letter . '2:' . $letter . $maxRow, $dv);
    }

    private function writeColumnWidths($sheet): void
    {
        $col = 1;
        foreach (static::COLUMNS as $def) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setWidth($def['width'] ?? 14);
            $col++;
        }
        // PIN 位列宽（列定义之后起），与表头一起写
        $pinStart = $this->pinStartCol();
        for ($i = 0; $i < self::PIN_MAX_COLS; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($pinStart + $i))->setWidth(30);
        }
    }

    /**
     * 导出时某一列取什么值
     */
    private function exportCellValue(string $key, array $g): string
    {
        switch ($key) {
            case 'seller_code':
                // 商户没有简码就留空，由 exportManifest() 的 warnings 在导出日志里报错，不退回写 id
                return isset($g['seller_code']) ? (string) $g['seller_code'] : '';
            case 'cate':
                return $this->formatCate($g);
            case 'price':
                return $this->formatPrice($g['price']);
            case 'glm':
            case 'bzdw':
            case 'original_price':
            case 'spec':
            case 'sku':
            case 'name':
                return (string) ($g[$key] ?? '');
            default:
                return (string) (int) ($g[$key] ?? 0);
        }
    }

    /**
     * 导出「商品分类」列：「一级id|二级id」；一级分类商品（cate_pid == cate_id）只写一个 id
     */
    private function formatCate(array $g): string
    {
        $cid = (int) $g['cate_id'];
        $pid = (int) $g['cate_pid'];
        if ($cid <= 0) {
            return '';
        }
        return ($pid > 0 && $pid !== $cid) ? $pid . '|' . $cid : (string) $cid;
    }

    private function fetchGoods(string $ids): array
    {
        $idArr = array_values(array_filter(array_map('intval', explode(',', $ids)), fn ($v) => $v > 0));
        if (empty($idArr)) {
            return [];
        }
        $list = Db::name('goods')->alias('g')
            ->leftJoin('seller s', 's.id = g.seller_id')
            ->field('g.id,g.sku,g.name,g.seller_id,g.cate_id,g.cate_pid,g.glm,g.stock,g.price,g.original_price,g.moq,g.bzs,g.bzdw,g.pin,s.code as seller_code')
            ->whereIn('g.id', $idArr)
            ->when($this->scopeSellerId > 0, fn ($q) => $q->where('g.seller_id', $this->scopeSellerId))
            ->order('g.id', 'desc')
            ->select()
            ->toArray();
        // 「规格」列：按规格勾选表导出（一项一行「规格项:规格值」）
        $specMap = $this->specTextByGoods(array_column($list, 'id'));
        foreach ($list as $k => $g) {
            $list[$k]['spec'] = $specMap[(int) $g['id']] ?? '';
            // PIN 位：解析成数组，由 buildExcelContent 从 M 列起每列写一个
            $list[$k]['pin'] = json_decode((string) ($g['pin'] ?? ''), true) ?: [];
        }
        return $list;
    }

    private function formatPrice($value): string
    {
        $n = (float) $value;
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * 扫描 public/storage/product/<sku>/ 下的全部资源文件
     */
    private function scanSkuResources(string $sku): array
    {
        if ($sku === '') {
            return [];
        }
        $root = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'product';
        $dir = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sku);

        $realRoot = realpath($root);
        $realDir = realpath($dir);
        if (!$realRoot || !$realDir || !is_dir($realDir) || strpos($realDir, $realRoot) !== 0) {
            return [];
        }

        $files = [];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $path = str_replace('\\', '/', $file->getPathname());
            $rel = ltrim(substr($path, strlen(str_replace('\\', '/', $realDir))), '/');
            $files[] = [
                // 相对 /storage 的路径，前端按 /storage/<path> 取文件
                'path' => 'product/' . str_replace('\\', '/', $sku) . '/' . $rel,
                // 相对 SKU 目录的路径，前端据此还原子目录结构
                'rel' => $rel,
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
            ];
        }
        usort($files, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $files;
    }
}
