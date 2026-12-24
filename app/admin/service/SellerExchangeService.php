<?php
namespace app\admin\service;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\facade\Db;

/**
 * 商户批量导入 / 导出
 *
 * 口径：
 *  - Excel 首行是表头，第 2 行起是数据；列顺序随意，按表头关键字识别。
 *  - 表头必须包含「商户名称」「简码」两列，识别不到直接报错（不猜列位，避免错位导入）。
 *  - 简码同时是登录账号（sp_seller.login_account），全站唯一；初始密码为「简码+123」。
 *  - 登录身份直接存在 sp_seller 行上，不再写 sp_seller_user。
 *  - 更新模式（dup_action=update）按 code 定位商户，只覆盖 Excel 里**非空**的列，不碰登录账号与密码。
 */
class SellerExchangeService
{
    const TEMPLATE_NAME = '商户信息模板.xlsx';
    const EXCEL_PREFIX  = '商户信息';

    /**
     * 列定义（导入 / 导出 / 模板同序）。match 是该列的表头识别关键字（子串、忽略大小写）。
     * 「联系人1/联系人2、手机1/手机2」刻意用不重复的写法，避免表头歧义。
     */
    const COLUMNS = [
        ['key' => 'name',      'label' => '商户名称', 'match' => ['商户名称', '公司名称', '名称'], 'width' => 36],
        ['key' => 'fname',     'label' => '完整公司名称', 'match' => ['完整公司名称','展示简称', '简称', '副标题'],   'width' => 22],
        ['key' => 'code',      'label' => '简码',     'match' => ['简码'],                         'width' => 14],
        ['key' => 'web',       'label' => '网址',     'match' => ['网址', '网站'],                 'width' => 30],
        ['key' => 'contacts',  'label' => '联系人1',  'match' => ['联系人1'],                      'width' => 14],
        ['key' => 'phone',     'label' => '手机1',    'match' => ['手机1'],                        'width' => 18],
        ['key' => 'contacts1', 'label' => '联系人2',  'match' => ['联系人2'],                      'width' => 14],
        ['key' => 'phone1',    'label' => '手机2',    'match' => ['手机2'],                        'width' => 18],
        ['key' => 'address',   'label' => '联系地址', 'match' => ['联系地址', '地址'],             'width' => 40],
        ['key' => 'tel',       'label' => '电话',     'match' => ['电话'],                         'width' => 20],
        ['key' => 'fax',       'label' => '传真',     'match' => ['传真'],                         'width' => 20],
        ['key' => 'qq',        'label' => 'QQ',       'match' => ['qq', '扣扣'],                   'width' => 16],
        ['key' => 'email',     'label' => '邮箱',     'match' => ['邮箱', 'email', '邮件'],         'width' => 26],
    ];

    /**
     * 各字段在库里的长度上限（varchar 长度）。严格模式下超长会 1366 报错，
     * 提前校验可以把「900 行里莫名失败 3 行」变成一条明确的日志原因。
     */
    const LENGTHS = [
        'name' => 200, 'fname' => 100, 'web' => 255, 'contacts' => 55, 'contacts1' => 50,
        'phone' => 30, 'phone1' => 30, 'address' => 255, 'tel' => 60, 'fax' => 60,
        'code' => 20, 'qq' => 20, 'email' => 100,
    ];

    /**
     * 导入 Excel
     *
     * @param string $filePath 已落盘的 Excel 绝对路径
     * @param array  $opts     dup_action: skip|update（库内已有同一简码时怎么办）
     *                          product_source: 新建商户写入 sp_seller.product_source（1=人工操作）
     * @return array{log:array,summary:array}
     */
    public function importExcel(string $filePath, array $opts = []): array
    {
        @set_time_limit(300); // 上千行时默认 30s 不够

        $dupAction = ($opts['dup_action'] ?? 'skip') === 'update' ? 'update' : 'skip';
        $productSource = (int) ($opts['product_source'] ?? 1);

        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();
        $highestRow  = (int) $sheet->getHighestDataRow();
        $parsed      = $this->resolveColumns($sheet);
        $colMap      = $parsed['map'];
        $matched     = $parsed['matched'];

        if (!in_array('name', $matched, true) || !in_array('code', $matched, true)) {
            throw new \RuntimeException('表头缺少「商户名称」或「简码」列；请点「下载导入模板」按模板填写');
        }

        // 库内唯一键一次装载（商户表在 2000 行量级，比逐行查快两个数量级）
        $existName = [];
        foreach (Db::name('seller')->field('id,name')->select()->toArray() as $r) {
            $n = trim((string) $r['name']);
            if ($n !== '') {
                $existName[$n] = (int) $r['id'];
            }
        }
        $existCode = [];
        foreach (Db::name('seller')->field('id,code')->select()->toArray() as $r) {
            $c = trim((string) $r['code']);
            if ($c !== '') {
                $existCode[$c] = (int) $r['id'];
            }
        }
        // 登录账号 = 简码，所以「账号占用」就等于「简码占用」，用 $existCode 判断即可
        $existAccount = [];

        $log     = [];
        $summary = ['total' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $seen    = [];

        for ($r = 2; $r <= $highestRow; $r++) {
            // —— 读一行（表头在第 1 行）——
            $row   = [];
            $empty = true;
            foreach (static::COLUMNS as $def) {
                $letter = $colMap[$def['key']] ?? null;
                $v      = $letter ? $this->cellText($sheet, $letter, $r) : '';
                $row[$def['key']] = $v;
                if ($v !== '') {
                    $empty = false;
                }
            }
            if ($empty) {
                continue; // 整行空：静默跳过
            }

            $summary['total']++;
            $name = $row['name'];
            $code = $row['code'];

            // —— 基本校验 ——
            if ($name === '') {
                $log[] = $this->line($r, $name, $code, 'failed', '商户名称为空');
                $summary['failed']++;
                continue;
            }
            if ($code === '') {
                $log[] = $this->line($r, $name, $code, 'failed', '简码为空（简码同时是登录账号）');
                $summary['failed']++;
                continue;
            }
            $tooLong = $this->tooLong($row);
            if ($tooLong !== '') {
                $log[] = $this->line($r, $name, $code, 'failed', $tooLong);
                $summary['failed']++;
                continue;
            }

            // —— 文件内重复：先到先得，后来者跳过（去看第一条的日志原因）——
            if (isset($seen[$name]) || isset($seen[$code])) {
                $first = $seen[$name] ?? $seen[$code];
                $log[] = $this->line($r, $name, $code, 'skipped', '本文件内与第 ' . $first . ' 行重复，只处理第一条');
                $summary['skipped']++;
                continue;
            }
            $seen[$name] = $r;
            $seen[$code] = $r;

            // —— 库内判断 ——
            $dupId     = $existCode[$code] ?? 0;
            $nameOwner = $existName[$name] ?? 0;

            if ($dupId > 0) {
                if ($dupAction === 'skip') {
                    $log[] = $this->line($r, $name, $code, 'skipped', '库内已有同一简码（商户 id=' . $dupId . '），按「跳过」处理');
                    $summary['skipped']++;
                    continue;
                }
                if ($nameOwner > 0 && $nameOwner !== $dupId) {
                    $log[] = $this->line($r, $name, $code, 'failed', '商户名称「' . $name . '」已被另一家商户（id=' . $nameOwner . '）占用');
                    $summary['failed']++;
                    continue;
                }
            } else {
                if ($nameOwner > 0) {
                    $log[] = $this->line($r, $name, $code, 'failed', '商户名称已存在（商户 id=' . $nameOwner . '）');
                    $summary['failed']++;
                    continue;
                }
            }

            // —— 写库：一行一个事务 ——
            try {
                Db::startTrans();
                if ($dupId > 0) {
                    $upd = [];
                    foreach (static::COLUMNS as $def) {
                        $k = $def['key'];
                        if ($row[$k] !== '') {
                            $upd[$k] = $row[$k]; // 留空 = 不修改这一列
                        }
                    }
                    if (empty($upd)) {
                        throw new \RuntimeException('Excel 这一行没有任何可更新的值');
                    }
                    $upd['update_time'] = now();
                    Db::name('seller')->where('id', $dupId)->update($upd);
                    $sellerId = $dupId;
                    $isUpdate = true;
                } else {
                                      $sellerId = (int) Db::name('seller')->insertGetId($this->buildInsertRow($row, $productSource));
                    if ($sellerId <= 0) {
                        throw new \RuntimeException('商户写入失败');
                    }
                    // 登录身份：账号=简码、初始密码=简码+123，写在 sp_seller 行上（原生 SQL 避开字段缓存）
                    $ok = Db::execute(
                        'UPDATE sp_seller SET login_account = ?, password = ?, salt = ? WHERE id = ?',
                        [$code, makePassword($code . '123', ''), '', $sellerId]
                    );
                    if ((int) $ok !== 1) {
                        throw new \RuntimeException('商户登录账号创建失败');
                    }
                    $isUpdate = false;
                }
                Db::commit();
            } catch (\Throwable $e) {
                Db::rollback();
                $log[] = $this->line($r, $name, $code, 'failed', '写入失败：' . $e->getMessage());
                $summary['failed']++;
                continue;
            }

            // 同步内存索引，供本文件后续行判重
            $existName[$name] = $sellerId;
            $existCode[$code] = $sellerId;
            if (!$isUpdate) {
                $existAccount[$code] = $sellerId; // 新账号=新简码，本文件内去重用
            }

            if ($isUpdate) {
                $summary['updated']++;
                $log[] = $this->line($r, $name, $code, 'updated', '已更新（商户 id=' . $sellerId . '）');
            } else {
                $summary['inserted']++;
                $log[] = $this->line($r, $name, $code, 'inserted', '已新增（商户 id=' . $sellerId . '，账号 ' . $code . ' / 123456）');
            }
        }

        $spreadsheet->disconnectWorksheets();

        return ['log' => $log, 'summary' => $summary];
    }

    /**
     * 生成导出 Excel（列顺序同 COLUMNS），返回二进制内容
     */
    public function buildExcelContent(string $ids): string
    {
        $idArr = array_values(array_filter(array_map('intval', explode(',', $ids)), fn ($v) => $v > 0));
        if (empty($idArr)) {
            return '';
        }
        $rows = Db::name('seller')->whereIn('id', $idArr)->order('id', 'asc')->select()->toArray();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('商户信息');
        $this->writeHeaderRow($sheet);
        $this->writeColumnWidths($sheet);

        $r = 2;
        foreach ($rows as $row) {
            $c = 1;
            foreach (static::COLUMNS as $def) {
                // 全部按文本写入：手机号/QQ/纯数字简码不会被 Excel 变成 1.38E+10，前导零也不会丢
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($c) . $r,
                    (string) ($row[$def['key']] ?? ''),
                    DataType::TYPE_STRING
                );
                $c++;
            }
            $r++;
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return $content;
    }

    /**
     * 生成导入模板（表头 + 「填写说明」工作表）
     */
    public function buildTemplateContent(): string
    {
        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('商户信息');
        $this->writeHeaderRow($sheet);
        $this->writeColumnWidths($sheet);

        $help = $spreadsheet->createSheet();
        $help->setTitle('填写说明');
        $help->fromArray(['列', '字段', '是否必填', '说明'], null, 'A1');
        $help->getStyle('A1:D1')->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
        ]);
        // 从 COLUMNS 派生，列的字母 / 表头名 / 必填标记永远与 Sheet1 一致，
        // 以后改 COLUMNS 的 label 或顺序，这里不用再手改（原来写死 A/B/C…，简码列一挪就错位）。
        $helpRows = [];
        $col      = 1;
        foreach (static::COLUMNS as $def) {
            $helpRows[] = [
                Coordinate::stringFromColumnIndex($col),
                $def['label'],
                in_array($def['key'], ['name', 'code'], true) ? '必填' : '选填',
                $this->helpTextFor($def['key']),
            ];
            $col++;
        }
        $help->fromArray($helpRows, null, 'A2');

        $row = 2 + count($helpRows) + 1;
        $help->setCellValue('A' . $row, '要点');
        $help->getStyle('A' . $row)->applyFromArray([
            'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
        ]);
        $row++;
        $points = [
            '① 第 1 行是表头，第 2 行起是数据；列顺序随意，但表头必须有「商户名称」和「简码」。',
            '② 简码 = 登录账号，全站唯一（也包含未被商户占用的其它账号）。导入后初始密码统一 123456。',
            '③ 弹窗里选「跳过」：库内已有同一简码的行不改动；选「更新」：用 Excel 覆盖，留空的单元格不会清空库里已有的值。',
            '④ 导入后默认「显示」；「是否人工操作」选「是」时写入 product_source = 1。',
            '⑤ 手机号、QQ、纯数字简码请保持文本格式（模板已设为文本），避免变成 1.38E+10 或丢掉前导零。',
        ];
        foreach ($points as $p) {
            $help->setCellValue('A' . $row, $p);
            $help->mergeCells('A' . $row . ':D' . $row);
            $row++;
        }
        $help->getColumnDimension('A')->setWidth(90);
        $help->getColumnDimension('B')->setWidth(14);
        $help->getColumnDimension('C')->setWidth(10);
        $help->getColumnDimension('D')->setWidth(60);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return $content;
    }

    // ==================== 内部方法 ====================

    /**
     * 解析表头 → 列字母映射
     * @return array{map:array,matched:array} matched 是「按表头识别命中」的 key 列表，用于判断必需列
     */
    private function resolveColumns($sheet): array
    {
        $colCount = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $letters  = [];
        $headers  = [];
        for ($i = 1; $i <= $colCount; $i++) {
            $letter           = Coordinate::stringFromColumnIndex($i);
            $letters[$i - 1]  = $letter;
            $headers[$letter] = mb_strtolower(trim((string) $sheet->getCell($letter . '1')->getValue()));
        }

        $used    = [];
        $done    = [];
        $map     = [];
        $matched = [];

        // 两轮：先「表头 == 关键字」精确匹配，再「表头包含关键字」子串匹配。
        // 否则「完整公司名称」会先被 name 的子串关键字「公司名称」抢走，导致名字与全称互换。
        foreach ([true, false] as $exactOnly) {
            foreach (static::COLUMNS as $def) {
                if (isset($done[$def['key']])) {
                    continue;
                }
                $found = null;
                foreach ($letters as $letter) {
                    if (isset($used[$letter])) {
                        continue;
                    }
                    $h = $headers[$letter] ?? '';
                    foreach ($def['match'] as $kw) {
                        $kw = mb_strtolower((string) $kw);
                        if ($kw === '') {
                            continue;
                        }
                        if ($exactOnly ? $h === $kw : mb_strpos($h, $kw) !== false) {
                            $found = $letter;
                            break 2;
                        }
                    }
                }
                if ($found) {
                    $used[$found]         = true;
                    $map[$def['key']]     = $found;
                    $matched[]            = $def['key'];
                    $done[$def['key']]    = true;
                }
            }
        }

        // 没识别到的列：按列序回退（与原来一致）
        foreach (static::COLUMNS as $idx => $def) {
            if (!isset($map[$def['key']])) {
                $map[$def['key']] = $letters[$idx] ?? null;
            }
        }

        return ['map' => $map, 'matched' => $matched];
    }
    /**
     * 取单元格文本：数字单元格直接转字符串会得到科学计数法，这里按整数格式化
     */
    private function cellText($sheet, string $letter, int $row): string
    {
        $v = $sheet->getCell($letter . $row)->getValue();
        if (is_int($v) || is_float($v)) {
            return trim(sprintf('%.0f', (float) $v));
        }
        return trim((string) $v);
    }

    /**
     * 新建商户的完整插入行
     *
     * 注意：sp_seller 有 11 个 NOT NULL 且无默认值的列，这里全部显式给值。
     * 连接级 sql_mode 虽已在 config/database.php 放宽，但显式给值可以保证以后收紧也不炸（历史上这里踩过 1364）。
     */
    private function buildInsertRow(array $row, int $productSource): array
    {
        return [
            'name'      => $row['name'],
            'fname'     => $row['fname'],
            'web'       => $row['web'],
            'contacts'  => $row['contacts'],
            'contacts1' => $row['contacts1'],
            'phone'     => $row['phone'],
            'phone1'    => $row['phone1'],
            'address'   => $row['address'],
            'tel'       => $row['tel'],
            'fax'       => $row['fax'],
            'code'      => $row['code'],
            'qq'        => $row['qq'],
            'email'     => $row['email'],
            // NOT NULL 且无默认值，补齐
            'brand_id'      => '',
            'brand_id_name' => '',
            'cate_id_name'  => '',
            'cdate'         => '',
            'ys'            => '',
            'shop_pic'      => '',
            // 与「添加商户」一致的默认口径
            'status'      => 1,
            'type_id'     => 1,
            'apply_type'  => 2,
            'open'        => 0,// 导入后默认显示（注意：0=显示，1=不显示）
            'product_source' => $productSource, // 1=人工操作，与商品导入口径一致
            'is_con'      => 0,
            'is_xn'       => 0,
            'isT'         => 0,
            'create_time' => now(),
        ];
    }

    private function tooLong(array $row): string
    {
        foreach (static::LENGTHS as $field => $max) {
            if (mb_strlen((string) ($row[$field] ?? '')) > $max) {
                return static::labelOf($field) . ' 超过 ' . $max . ' 个字符，请在 Excel 里缩短';
            }
        }
        return '';
    }

    private static function labelOf(string $key): string
    {
        foreach (static::COLUMNS as $def) {
            if ($def['key'] === $key) {
                return $def['label'];
            }
        }
        return $key;
    }
        private function helpTextFor(string $key): string
    {
        $map = [
            'name'      => '每家唯一。库内已有同名商户 → 这一行失败；同一文件内重复 → 只导第一条。',
            'fname'     => 'sp_seller.fname，最长 100 字符。',
            'code'      => 'sp_seller.code，最长 20 字符，全站唯一；同时作为登录账号，初始密码 123456。',
            'web'       => '如 https://www.example.com。',
            'contacts'  => 'sp_seller.contacts。',
            'contacts1' => 'sp_seller.contacts1。',
            'phone'     => 'sp_seller.phone。',
            'phone1'    => 'sp_seller.phone1。',
            'address'   => 'sp_seller.address。',
            'tel'       => 'sp_seller.tel。',
            'fax'       => 'sp_seller.fax。',
            'qq'        => 'sp_seller.qq。',
            'email'     => 'sp_seller.email。',
        ];
        return $map[$key] ?? '';
    }

    private function line(int $row, string $name, string $code, string $status, string $msg): array
    {
        return ['row' => $row, 'name' => $name, 'code' => $code, 'status' => $status, 'msg' => $msg];
    }

    private function writeHeaderRow($sheet): void
    {
        $col = 1;
        foreach (static::COLUMNS as $def) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col) . '1', $def['label']);
            $col++;
        }
        $last = Coordinate::stringFromColumnIndex(count(static::COLUMNS));
        $sheet->getStyle('A1:' . $last . '1')->applyFromArray([
            'font'      => ['color' => ['rgb' => 'FFFFFF'], 'size' => 12, 'bold' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F497D']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);
        // 整张表设为文本格式：防止手机号/QQ/纯数字简码被 Excel 转成数字
        $colCount = count(static::COLUMNS);
        for ($i = 1; $i <= $colCount; $i++) {
            $sheet->getStyle(Coordinate::stringFromColumnIndex($i) . '1:' . Coordinate::stringFromColumnIndex($i) . '2000')
                ->getNumberFormat()->setFormatCode('@');
        }
    }

    private function writeColumnWidths($sheet): void
    {
        $col = 1;
        foreach (static::COLUMNS as $def) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setWidth($def['width'] ?? 14);
            $col++;
        }
    }
}