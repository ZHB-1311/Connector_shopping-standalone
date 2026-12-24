<?php
/**
 * 企查查「连接器」名录 Excel → sp_hot_brand 增量导入（source=11）
 *
 * 口径：
 *  - 全量导入 Excel 数据行（含没有网址的行），source 固定写 11；
 *  - 同名去重：按「折叠空白 + 转小写」后的公司名，保留第一条；库里已有的同名品牌不重复插入，
 *    只把 16 个工商字段回填到原行（link/logo/sort/status 保持原值）；
 *  - code 用 app/common.php 的 hotBrandCode() 推导，与后台新增/编辑完全一致；
 *  - logo 默认留空（本批数据没有 logo 目录），需要时在后台补；
 *  - status 默认 2（隐藏）：64k 条全部放到 status=1 会把前台 /store/type 的首屏接口撑成几 MB；
 *    确认要公开时用 --status=1 重跑，或后期在后台按需放开；
 *  - 幂等：同一份 Excel 重跑不会重复插入（同名跳过），跑完再 dry 一遍「将插入」应为 0。
 *
 * 用法（服务器项目根目录，以 www 身份跑，避免 runtime/ 出现 root 属主文件）：
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=2048M database/etl/hot_brand_qcc_import.php dry --file=/tmp/hot_brand/qcc_connector_all.xlsx'
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=2048M database/etl/hot_brand_qcc_import.php run --file=/tmp/hot_brand/qcc_connector_all.xlsx'
 *
 * 回滚：run 前会整表备份到 BACKUP_DIR/hot_brand_before_<ts>.sql.gz，并写一份
 *       hot_brand_qcc_rollback_<ts>.sql（DELETE ... WHERE source=11 AND id > 导入前最大 id）；
 *       先执行回滚 SQL，再按需用整表备份还原。
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);
// 读 19MB xlsx 需要较大内存，PhpSpreadsheet 会把整本工作簿读进内存
ini_set('memory_limit', '2048M');

use think\facade\Db;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

// 引导项目：加载 config/database.php 与 app/common.php（里面有 hotBrandCode）
require __DIR__ . '/../../vendor/autoload.php';
// 新建 ThinkPHP 应用实例
$app = new \think\App();
// 初始化应用容器与公共助手函数
$app->initialize();

// 备份目录：与项目统一口径一致，必须 root 可写或 chmod 过
const BACKUP_DIR = '/www/wwwroot/backups/connector_shopping/database';
// 本批数据的来源标记：企查查连接器名录
const SOURCE_ID = 11;
// 每批 INSERT 的行数：500 行一条 SQL，兼顾速度与单条包体积
const BATCH = 500;

// 解析命令行：第一个参数是 dry/run，其余是 --key=value
$mode = $argv[1] ?? '';
// 文件路径默认指向服务器暂存目录
$file = '/tmp/hot_brand/qcc_connector_all.xlsx';
// 导入后的状态：默认 2 隐藏，避免 64k 条冲垮前台品牌目录
$status = 2;
// 限制导入条数：0 表示不限制，调试时可用 --limit=10
$limit = 0;
// 遍历剩余参数
foreach (array_slice($argv, 2) as $a) {
    // 指定 Excel 路径
    if (strpos($a, '--file=') === 0) {
        $file = substr($a, 7);
    // 指定状态：只接受 1 显示 / 2 隐藏
    } elseif (strpos($a, '--status=') === 0) {
        $status = (int) substr($a, 9);
    // 限制条数，便于先用 10 条验证
    } elseif (strpos($a, '--limit=') === 0) {
        $limit = (int) substr($a, 8);
    // 未知参数直接报错，避免拼写错误导致跑错口径
    } elseif (strpos($a, '--') === 0) {
        fwrite(STDERR, "未知参数：{$a}\n");
        exit(1);
    }
}
// 模式和文件基本校验
if (!in_array($mode, ['dry', 'run'], true) || !is_file($file)) {
    fwrite(STDERR, "用法：php database/etl/hot_brand_qcc_import.php dry|run [--file=/path.xlsx] [--status=1|2] [--limit=N]\n");
    exit(1);
}
// 状态只允许 1/2，其它值会让前台筛选逻辑出错
if (!in_array($status, [1, 2], true)) {
    fwrite(STDERR, "--status 只能是 1（显示）或 2（隐藏）\n");
    exit(1);
}

// EXCEL_COLS：Excel 表头 → 数据库字段；按表头名取列，避免文件列顺序变动时导错
const EXCEL_COLS = [
    // 公司名是行的主键，空名跳过
    '企业名称'         => 'name',
    // 经营状态：注销/存续/吊销等
    '经营状态'         => 'business_performance',
    // 法定代表人姓名
    '法定代表人'       => 'legal_representative',
    // 注册资本原文（如 5205万港元），不转数字
    '注册资本'         => 'registered_capital',
    // 成立日期，保留字符串口径（可能是 Excel 日期序列号，读取时统一格式化成 Y-m-d）
    '成立日期'         => 'establishment_date',
    // 省/市/县拆三列，与 sp_user_address 口径一致
    '所属省份'         => 'province',
    '所属城市'         => 'city',
    '所属区县'         => 'county',
    // 更多电话，单元格内可能多值
    '更多电话'         => 'phone',
    // 更多邮箱，实际用「;」分隔，按要求原样保留分隔符
    '更多邮箱'         => 'email',
    // 三码：统一社会信用代码 / 纳税人识别号 / 工商注册号
    '统一社会信用代码' => 'unified_social_credit_code',
    '纳税人识别号'     => 'taxpayer_identification_number',
    '工商注册号'       => 'business_registration_number',
    // 企业类型、所属行业
    '企业类型'         => 'type_of_business',
    '所属行业'         => 'industry',
    // 注册地址与经营范围（本文件经营范围整列为空，仍保留映射）
    '注册地址'         => 'registered_address',
    '经营范围'         => 'business_scope',
    // 网址对应现有的外链字段；简介对应 summary
    '网址'             => 'link',
    '简介'             => 'summary',
];

// NEW_FIELDS：本次新增的 16 个工商字段，校验/回填/回滚都按这一份清单操作
const NEW_FIELDS = [
    'business_performance', 'legal_representative', 'registered_capital', 'establishment_date',
    'province', 'city', 'county', 'phone', 'email', 'unified_social_credit_code',
    'taxpayer_identification_number', 'business_registration_number', 'type_of_business',
    'industry', 'registered_address', 'business_scope',
];

// quoteSql：拼原生 INSERT 时的字符串转义，处理反斜杠、单引号与控制字符
function quoteSql($v): string
{
    // 空值统一写空串，避免 NULL 进入 NOT NULL 列
    $s = (string) ($v ?? '');
    // 先转义反斜杠，再转义单引号，最后处理换行/回车/制表等控制字符
    $s = str_replace(
        ['\\', "'", "\0", "\n", "\r", "\x1a"],
        ['\\\\', "''", '\\0', '\\n', '\\r', '\\Z'],
        $s
    );
    // 用单引号包起来
    return "'" . $s . "'";
}

// cellText：把 Excel 单元格值转成字符串并去掉首尾空白；数字/布尔走字符串化
function cellText($v): string
{
    // null 视为空串
    if ($v === null) {
        return '';
    }
    // 布尔值转 1/0，避免出现 "1"/"" 之外的类型
    if (is_bool($v)) {
        return $v ? '1' : '0';
    }
    // 其余统一转字符串并 trim
    return trim((string) $v);
}

// cellDate：成立日期列专用——Excel 里可能是日期序列号，也可能是已经格式化好的字符串
function cellDate($v): string
{
    // 空值直接返回空串
    if ($v === null || $v === '') {
        return '';
    }
    // 纯数字（Excel 日期序列号）转 Y-m-d；超出合理范围就不当日期处理
    if (is_numeric($v) && (float) $v > 0) {
        try {
            // Excel 的 1900 基准与 Unix 不同，必须用 PhpSpreadsheet 的转换
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        } catch (\Throwable $e) {
            // 转换失败就退回原文
            return trim((string) $v);
        }
    }
    // 字符串日期（如 1988-08-02）原样保留
    return trim((string) $v);
}

// tableColumns：读当前表的所有列名，用于启动前确认新增字段已经建好
function tableColumns(): array
{
    // SHOW COLUMNS 不经过 TP 的表结构缓存，DDL 后立刻可见
    $rows = Db::query('SHOW COLUMNS FROM `sp_hot_brand`');
    // 只留列名
    return array_map(fn ($r) => $r['Field'], $rows);
}

// existingRows：读库里现有品牌（归一化名 → id + 16 个新字段旧值），用于跳过重复插入并回填工商字段
function existingRows(): array
{
    // 结果集：归一化名 → ['id'=>主键, 'old'=>新字段旧值]
    $map = [];
    // 只取需要的列：1466 行，16 个新字段当前都为空串
    $rows = Db::name('hot_brand')
        ->field('id,name,business_performance,legal_representative,registered_capital,establishment_date,'
            . 'province,city,county,phone,email,unified_social_credit_code,'
            . 'taxpayer_identification_number,business_registration_number,type_of_business,'
            . 'industry,registered_address,business_scope')
        ->select()
        ->toArray();
    // 逐行建立归一化名索引
    foreach ($rows as $r) {
        // 旧值只保留 16 个新字段，回滚时逐行写回
        $old = [];
        // 列出新字段名，避免手写两遍
        foreach (NEW_FIELDS as $f) {
            // NULL 统一成空串，回滚时按空串写回（新字段默认值就是空串）
            $old[$f] = (string) ($r[$f] ?? '');
        }
        // 与 Excel 同一套归一化规则
        $map[nameKey((string) $r['name'])] = ['id' => (int) $r['id'], 'old' => $old];
    }
    // 返回查重表
    return $map;
}

// flushUpdates：把一批已存在品牌的工商字段回填写库；只更新 16 个新字段，不动 link/summary/logo/status
function flushUpdates(array $updates): void
{
    // 逐行 update：852 条量级，按主键更新足够快
    foreach ($updates as $u) {
        // 用原生 SQL：TP 的 update() 会按表结构缓存校验字段，刚加的新列不在缓存里会报 fields not exists
        $sets = [];
        // 只写白名单字段
        foreach ($u['fields'] as $f => $v) {
            // 字段名来自 NEW_FIELDS 常量，不会是外部输入
            $sets[] = "`{$f}`=" . quoteSql($v);
        }
        // 按主键更新这一行
        Db::execute('UPDATE `sp_hot_brand` SET ' . implode(',', $sets) . ' WHERE `id`=' . (int) $u['id']);
    }
}

// nameKey：公司名归一化（折叠连续空白、转小写），用于同名去重与幂等判断
function nameKey(string $s): string
{
    // 先折叠所有空白为一个空格，再转小写
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)), 'UTF-8');
}

// flushRows：把一批行拼成一条 INSERT 写库；用原生 SQL 绕开 TP 表结构字段缓存
function flushRows(array $rows): void
{
    // 空批直接返回
    if (!$rows) {
        return;
    }
    // 收集每行的 VALUES 片段
    $vals = [];
    // 逐行拼接
    foreach ($rows as $r) {
        // 字段顺序必须与下面 INSERT 的列顺序严格一致
        $vals[] = '(' . implode(',', [
            quoteSql($r['name']),
            quoteSql($r['code']),
            quoteSql($r['summary']),
            quoteSql($r['link']),
            quoteSql($r['logo']),
            SOURCE_ID,
            (int) $r['sort'],
            (int) $r['status'],
            quoteSql($r['business_performance']),
            quoteSql($r['legal_representative']),
            quoteSql($r['registered_capital']),
            quoteSql($r['establishment_date']),
            quoteSql($r['province']),
            quoteSql($r['city']),
            quoteSql($r['county']),
            quoteSql($r['phone']),
            quoteSql($r['email']),
            quoteSql($r['unified_social_credit_code']),
            quoteSql($r['taxpayer_identification_number']),
            quoteSql($r['business_registration_number']),
            quoteSql($r['type_of_business']),
            quoteSql($r['industry']),
            quoteSql($r['registered_address']),
            quoteSql($r['business_scope']),
            quoteSql($r['create_time']),
            quoteSql($r['update_time']),
        ]) . ')';
    }
    // 一条多值 INSERT，比逐行插入快一个数量级
    Db::execute(
        'INSERT INTO `sp_hot_brand` (`name`,`code`,`summary`,`link`,`logo`,`source`,`sort`,`status`,'
        . '`business_performance`,`legal_representative`,`registered_capital`,`establishment_date`,'
        . '`province`,`city`,`county`,`phone`,`email`,`unified_social_credit_code`,'
        . '`taxpayer_identification_number`,`business_registration_number`,`type_of_business`,'
        . '`industry`,`registered_address`,`business_scope`,`create_time`,`update_time`) VALUES '
        . implode(',', $vals)
    );
}

// 启动前确认 16 个新字段是否存在：缺列时 INSERT 会整批失败，先给出可执行的提示
$needCols = [
    // 工商信息 16 列
    'business_performance', 'legal_representative', 'registered_capital', 'establishment_date',
    'province', 'city', 'county', 'phone', 'email', 'unified_social_credit_code',
    'taxpayer_identification_number', 'business_registration_number', 'type_of_business',
    'industry', 'registered_address', 'business_scope',
];
// 实际存在的列
$haveCols = tableColumns();
// 差集就是缺失列
$missing = array_diff($needCols, $haveCols);
// 缺列时停止，并提示先执行建字段 SQL
if ($missing) {
    fwrite(STDERR, '缺少字段：' . implode(',', $missing) . "\n请先执行 database/hot_brand_qcc_fields_20261212.sql\n");
    exit(1);
}

// 已有的公司名（归一化）集合：key => ['id'=>, 'old'=>16 个新字段旧值]
$existing = existingRows();
// 本次已见过的公司名，用于文件内去重
$seen = [];
// 统计：数据行（非空公司名）
$nRows = 0;
// 统计：文件内重复被跳过
$nDup = 0;
// 统计：库里已有、本次只回填工商字段的条数
$nExists = 0;
// 统计：库里已有且工商字段已回填过、直接跳过的条数
$nSkipFilled = 0;
// 统计：网址为空但仍导入
$nNoLink = 0;
// 统计：本次将插入/已插入
$nInserted = 0;
// 待回填的已存在品牌批次
$updates = [];
// 统计：已回填的条数
$nUpdated = 0;
// 首字母分布
$dist = [];
// 待插入批次
$buffer = [];
// 统一时间戳，保证整批 create_time/update_time 一致
$now = date('Y-m-d H:i:s');
// 导入前最大 id：回滚 SQL 用它区分老数据
$maxIdBefore = 0;
// 回滚 SQL 文件句柄：run 模式打开，边跑边写
$rbh = null;

// run 模式才做备份与回滚文件；dry 全程只读
if ($mode === 'run') {
    // 取当前最大 id，作为回滚边界
    $maxIdBefore = (int) Db::name('hot_brand')->max('id');
    // 整表备份文件（gz），与既有 ETL 脚本命名口径一致
    $bak = BACKUP_DIR . '/hot_brand_before_' . date('Ymd_His') . '.sql.gz';
    // 打开 gz 句柄，任何失败都直接退出，绝不“先跑再补备份”
    $fh = @gzopen($bak, 'wb');
    // 备份目录不可写时终止
    if (!$fh) {
        fwrite(STDERR, "备份目录不可写：{$bak}（请改用 root 跑本脚本）\n");
        exit(1);
    }
    // 写入字符集声明；表结构已由 database/hot_brand_qcc_fields_20261212.sql 维护，这里只备份数据
    gzwrite($fh, "SET NAMES utf8mb4;\n");
    // 分批导出所有行，注意显式列出全部列，避免列顺序变化导错
    Db::name('hot_brand')->order('id asc')->chunk(300, function ($rows) use ($fh) {
        // 本条 INSERT 的值列表
        $vals = [];
        // 逐行转 SQL 字面量
        foreach ($rows as $r) {
            // 老数据没有新字段，统一补空串
            $vals[] = '(' . implode(',', [
                (int) $r['id'], quoteSql($r['name']), quoteSql($r['code']), quoteSql($r['summary']),
                quoteSql($r['link']), quoteSql($r['logo']), (int) $r['source'], (int) $r['sort'], (int) $r['status'],
                quoteSql($r['business_performance'] ?? ''), quoteSql($r['legal_representative'] ?? ''),
                quoteSql($r['registered_capital'] ?? ''), quoteSql($r['establishment_date'] ?? ''),
                quoteSql($r['province'] ?? ''), quoteSql($r['city'] ?? ''), quoteSql($r['county'] ?? ''),
                quoteSql($r['phone'] ?? ''), quoteSql($r['email'] ?? ''),
                quoteSql($r['unified_social_credit_code'] ?? ''), quoteSql($r['taxpayer_identification_number'] ?? ''),
                quoteSql($r['business_registration_number'] ?? ''), quoteSql($r['type_of_business'] ?? ''),
                quoteSql($r['industry'] ?? ''), quoteSql($r['registered_address'] ?? ''),
                quoteSql($r['business_scope'] ?? ''),
                $r['create_time'] ? quoteSql($r['create_time']) : 'NULL',
                $r['update_time'] ? quoteSql($r['update_time']) : 'NULL',
            ]) . ')';
        }
        // 追加到备份文件
        gzwrite(
            $fh,
            "INSERT INTO `sp_hot_brand` (`id`,`name`,`code`,`summary`,`link`,`logo`,`source`,`sort`,`status`,"
            . "`business_performance`,`legal_representative`,`registered_capital`,`establishment_date`,"
            . "`province`,`city`,`county`,`phone`,`email`,`unified_social_credit_code`,"
            . "`taxpayer_identification_number`,`business_registration_number`,`type_of_business`,"
            . "`industry`,`registered_address`,`business_scope`,`create_time`,`update_time`) VALUES\n"
            . implode(",\n", $vals) . ";\n"
        );
    });
    // 关闭备份文件
    gzclose($fh);
    // 告诉操作者备份位置
    echo "导入前整表已备份：{$bak}\n";

    // 行级回滚 SQL：删除本次新增（source=11 且 id 大于导入前最大 id）
    $rb = BACKUP_DIR . '/hot_brand_qcc_rollback_' . date('Ymd_His') . '.sql';
    // 打开回滚文件，后续每回填一行就在这里追加一条还原 UPDATE
    $rbh = @fopen($rb, 'w');
    // 打不开就终止，没回滚不许改库
    if (!$rbh) {
        fwrite(STDERR, "回滚 SQL 写入失败：{$rb}\n");
        exit(1);
    }
    // 先写新增行的删除语句，再写备注
    fwrite($rbh, "DELETE FROM `sp_hot_brand` WHERE `source` = " . SOURCE_ID . " AND `id` > {$maxIdBefore};\n");
    // 备注导入前最大 id 与整表备份位置
    fwrite($rbh, "-- 导入前最大 id = {$maxIdBefore}，删除后可用整表备份 {$bak} 还原\n");
    // 告诉操作者回滚文件位置
    echo "行级回滚 SQL：{$rb}\n";

    // 单事务包裹全部插入/回填：中途异常整体回滚，不留半批数据
    Db::startTrans();
}

// 打开 Excel：只读数据、不读样式，省内存
$reader = IOFactory::createReaderForFile($file);
// 只读单元格值，跳过样式/公式计算
$reader->setReadDataOnly(true);
// 载入工作簿（19MB 文件，内存占用较高，已在文件头调到 2G）
$sheet = $reader->load($file)->getActiveSheet();
// 最右列字母，用于逐行读取完整列范围
$lastCol = $sheet->getHighestColumn();
// 表头列名 → 列下标（0 基）
$colIdx = [];
// 是否已经找到表头行
$headerFound = false;

// 逐行迭代，避免 toArray 再复制一份 64k×19 的大数组
foreach ($sheet->getRowIterator() as $rowObj) {
    // 取本行单元格值（A..lastCol）
    $cells = $rowObj->getCellIterator('A', $lastCol);
    // 表头行之前的空白列也要占位，否则下标会错位
    $cells->setIterateOnlyExistingCells(false);
    // 收集本行值
    $vals = [];
    // 逐个单元格取值
    foreach ($cells as $cell) {
        // 追加到本行数组，下标与 Excel 列顺序一致
        $vals[] = $cell->getValue();
    }
    // 还没找到表头：找到含「企业名称」的行就建立列映射
    if (!$headerFound) {
        // 「企业名称」出现的位置就是表头行（文件前两行是说明文字）
        $pos = array_search('企业名称', array_map('cellText', $vals), true);
        // 命中表头
        if ($pos !== false) {
            // 记录每个目标字段在行数组中的下标
            foreach (EXCEL_COLS as $title => $field) {
                // 找表头名对应的列位置
                $idx = array_search($title, array_map('cellText', $vals), true);
                // 找到才记录；找不到的字段保持缺失，读取时用空串兜底
                if ($idx !== false) {
                    $colIdx[$field] = $idx;
                }
            }
            // 标记表头已解析，后续行按数据行处理
            $headerFound = true;
            // 校验必需列：没有企业名称/网址/简介就无法导入
            if (!isset($colIdx['name'])) {
                fwrite(STDERR, "表头缺少「企业名称」列\n");
                exit(1);
            }
            // 打印识别到的列数，便于核对
            echo '表头识别：' . count($colIdx) . ' 列（' . $rowObj->getRowIndex() . " 行）\n";
        }
        // 表头行本身不导入
        continue;
    }

    // take：按字段取本行值，缺列时返回 ''，避免未定义下标
    $take = function (string $field) use ($vals, $colIdx) {
        // 字段没有映射到列就返回空串
        return isset($colIdx[$field]) ? ($vals[$colIdx[$field]] ?? null) : null;
    };
    // 公司名：折叠空白并去首尾空格
    $name = preg_replace('/\s+/u', ' ', cellText($take('name')));
    // 空公司名不是有效数据行，跳过（不计入统计）
    if ($name === '') {
        continue;
    }
    // 有效数据行 +1
    $nRows++;
    // 归一化键
    $key = nameKey($name);
    // 文件内重复：保留第一条，后面的跳过
    if (isset($seen[$key])) {
        $nDup++;
        continue;
    }
    // 标记已见过
    $seen[$key] = true;
    // 网址为空也要导入（全量口径），只做统计
    $link = cellText($take('link'));
    // 无网址计数
    if ($link === '') {
        $nNoLink++;
    }
    // 首字母：与后台同一套推导规则（英文别名/剥省名等）
    $code = function_exists('hotBrandCode') ? hotBrandCode($name) : '#';
    // 首字母分布统计
    $dist[$code] = ($dist[$code] ?? 0) + 1;
    // 组装一行：字段名与 flushRows 的 INSERT 列顺序一一对应
    $row = [
        'name'                       => $name,
        'code'                       => $code,
        'summary'                    => cellText($take('summary')),
        'link'                       => $link,
        'logo'                       => '',
        'sort'                       => 0,
        'status'                     => $status,
        'business_performance'       => cellText($take('business_performance')),
        'legal_representative'       => cellText($take('legal_representative')),
        'registered_capital'         => cellText($take('registered_capital')),
        'establishment_date'         => cellDate($take('establishment_date')),
        'province'                   => cellText($take('province')),
        'city'                       => cellText($take('city')),
        'county'                     => cellText($take('county')),
        'phone'                      => cellText($take('phone')),
        // 邮箱按要求保留「;」分隔，只清理首尾空白与 CRLF
        'email'                      => str_replace("\r\n", "\n", cellText($take('email'))),
        'unified_social_credit_code' => cellText($take('unified_social_credit_code')),
        'taxpayer_identification_number' => cellText($take('taxpayer_identification_number')),
        'business_registration_number'   => cellText($take('business_registration_number')),
        'type_of_business'           => cellText($take('type_of_business')),
        'industry'                   => cellText($take('industry')),
        'registered_address'         => cellText($take('registered_address')),
        // 本文件经营范围整列为空，统一写空串（列是 text，可空）
        'business_scope'             => cellText($take('business_scope')),
        // 同一批数据共用同一个时间戳
        'create_time'                => $now,
        'update_time'                => $now,
    ];
    // 库里已有同名品牌：不重复插入；已回填过工商字段的直接跳过，全空的才回填
    if (isset($existing[$key])) {
        // 已有品牌计数
        $nExists++;
        // 检查 16 个工商字段里是否已有任意一个非空值（说明之前导入/回填过）
        $filled = false;
        // 逐字段检查旧值
        foreach (NEW_FIELDS as $f) {
            // 任意一个非空就认定该行已回填
            if ($existing[$key]['old'][$f] !== '') {
                $filled = true;
                break;
            }
        }
        // 已回填过：跳过，避免 6 万行无意义的 UPDATE 与回滚文件膨胀
        if ($filled) {
            $nSkipFilled++;
            continue;
        }
        // dry 只统计，不写库
        if ($mode === 'run') {
            // 原行主键
            $eid = $existing[$key]['id'];
            // 只挑 16 个新字段
            $fields = [];
            // 按清单取行里的新值
            foreach (NEW_FIELDS as $f) {
                $fields[$f] = $row[$f];
            }
            // 回滚用原值拼 SET 片段：逐字段写回，空串就是空串
            $sets = [];
            // 遍历旧值清单
            foreach ($existing[$key]['old'] as $f => $oldVal) {
                $sets[] = "`{$f}`=" . quoteSql($oldVal);
            }
            // 先写回滚再改库，中途崩了已改的行也能还原
            fwrite($rbh, "UPDATE `sp_hot_brand` SET " . implode(',', $sets) . " WHERE `id`={$eid};\n");
            // 每 50 行刷一次盘，防止进程异常退出丢回滚内容
            if ($nExists % 50 === 0) {
                fflush($rbh);
            }
            // 加入回填批次
            $updates[] = ['id' => $eid, 'fields' => $fields];
            // 每 200 行执行一批
            if (count($updates) >= 200) {
                flushUpdates($updates);
                $nUpdated += count($updates);
                $updates = [];
            }
        }
        // 已有品牌不进入 INSERT
        continue;
    }
    // 加入待插入批次
    $buffer[] = $row;
    // 达到批次大小就落库
    if (count($buffer) >= BATCH) {
        // dry 只统计不写库
        if ($mode === 'run') {
            // 写这一批
            flushRows($buffer);
        }
        // 累计插入/将插入条数
        $nInserted += count($buffer);
        // 清空批次
        $buffer = [];
        // 每 5000 条打印一次进度，64k 行大约 13 次
        if ($nInserted % 5000 === 0) {
            echo "已处理 {$nRows} 行，插入 {$nInserted} 条…\n";
        }
        // --limit 生效：达到上限就停止读取
        if ($limit > 0 && $nInserted >= $limit) {
            break;
        }
    }
}

// 收尾：处理不足一批的剩余行
if ($buffer) {
    // 受 --limit 限制时截断，避免多导
    if ($limit > 0) {
        $buffer = array_slice($buffer, 0, max(0, $limit - $nInserted));
    }
    // dry 只统计不写库
    if ($mode === 'run' && $buffer) {
        // 写最后一批
        flushRows($buffer);
    }
    // 累计条数
    $nInserted += count($buffer);
}

// 收尾：执行最后一批回填
if ($updates) {
    // dry 模式不会进这里；run 模式补齐不足 200 条的剩余行
    flushUpdates($updates);
    // 累计回填条数
    $nUpdated += count($updates);
    // 清空
    $updates = [];
}
// 关闭回滚文件：此时新增删除语句与 852 条回填还原语句都已写盘
if ($rbh) {
    // 刷盘
    fflush($rbh);
    // 关闭句柄
    fclose($rbh);
    // 置空，避免后续误用
    $rbh = null;
}

// 打印汇总
ksort($dist);
echo "\n数据行 {$nRows}，文件内重复跳过 {$nDup}，库里已存在 {$nExists}（已回填跳过 {$nSkipFilled}，本次回填 {$nUpdated}），无网址 {$nNoLink}，"
    . "本次" . ($mode === 'run' ? '插入' : '将插入') . " {$nInserted} 条（status={$status}）\n";
echo '首字母分布：' . json_encode($dist, JSON_UNESCAPED_UNICODE) . "\n";

// dry 到此结束，不写库
if ($mode === 'dry') {
    echo "（dry：只统计，未写库）\n";
    exit(0);
}

// 提交事务；异常则整体回滚
try {
    // 提交全部插入
    Db::commit();
} catch (\Throwable $e) {
    // 回滚已写入的部分
    Db::rollback();
    fwrite(STDERR, "导入失败，已回滚：{$e->getMessage()}\n");
    exit(1);
}

// 跑完再统计一次，确认库里 source=11 的条数与预期一致
$final = (int) Db::name('hot_brand')->where('source', SOURCE_ID)->count();
// 打印最终结果
echo "完成：库中 source=" . SOURCE_ID . " 共 {$final} 条；总行数 " . Db::name('hot_brand')->count() . "\n";
