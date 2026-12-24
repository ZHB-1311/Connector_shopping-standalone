<?php
/**
 * 一次性：热销品牌 Excel（公司名 / 简介 / 公司链接）+ logo 目录 → sp_hot_brand
 *
 * 口径：
 *  - 同名（忽略大小写与多余空格）只留一条；优先官网链接（非 hqchip.com），其次保留有简介的那条；
 *  - code = 公司名首字符，A-Z 之外（数字/中文）记为 #；
 *  - 空链接的行直接丢弃（点了没地方去）；
 *  - logo：`--logo=<目录>` 里的文件名（去扩展名）与公司名同名即视为该品牌的 logo，
 *    落到 /storage/hot_brands_logo/<文件名>（文件名做 URL 编码，中文/空格都能正常访问）；
 *    不传 --logo 时保留库里已有的 logo，不会被清空；
 *  - 幂等：run 先 DELETE 整表再分批插入（同一事务），重复跑结果一致；表/列不存在会自动补齐。
 *
 * 用法（服务器项目根目录，以 www 身份跑，避免 runtime/ 出现 root 属主文件）：
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=512M database/etl/hot_brand_import.php dry /tmp/hot_brand/digikey.xlsx /tmp/hot_brand/huaqiu.xlsx --logo=/www/wwwroot/connector_shopping/public/storage/hot_brands_logo'
 *   su -s /bin/bash www -c '/www/server/php/82/bin/php -d memory_limit=512M database/etl/hot_brand_import.php run /tmp/hot_brand/digikey.xlsx /tmp/hot_brand/huaqiu.xlsx --logo=/www/wwwroot/connector_shopping/public/storage/hot_brands_logo'
 *
 * 回滚：run 前若表里已有数据，会先整表 dump 到 BACKUP_DIR/hot_brand_before_<ts>.sql.gz；
 *      回滚：zcat 该文件 | docker exec -i mysql8-new mysql -uroot -p"$P" nshop_tp8_v2
 *      空表首次导入无需备份；彻底撤销就 DROP TABLE sp_hot_brand。
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);

use think\facade\Db;
use PhpOffice\PhpSpreadsheet\IOFactory;

require __DIR__ . '/../../vendor/autoload.php';

$app = new \think\App();
$app->initialize();

const BACKUP_DIR  = '/www/wwwroot/backups/connector_shopping/database';
const LOGO_URLDIR = '/storage/hot_brands_logo/';
const BATCH       = 300;
const DDL_FILE    = __DIR__ . '/hot_brand_20261030.sql';

$mode  = $argv[1] ?? '';
$args  = array_slice($argv, 2);
$files = [];
$logoDir = '';
$keepDist = false;
$mergeExisting = false; // 保留库里「公司名或简介含『连接器』」的现有品牌，与 Excel 合并
$codeOnly = false; // 只按现有表里的 name 重算 code（不删不插，id 不变），不需要 Excel
foreach ($args as $a) {
    if (strpos($a, '--logo=') === 0) {
        $logoDir = substr($a, 7);
    } elseif ($a === '--keep-dist') {
        $keepDist = true; // 保留分销商品牌页链接（默认剔除，只收品牌官网）
    } elseif ($a === '--merge-existing') {
        $mergeExisting = true;
    } elseif ($a === '--code-only') {
        $codeOnly = true;
    } elseif (strpos($a, '--') === 0) {
        fwrite(STDERR, "未知参数：{$a}\n");
        exit(1);
    } else {
        $files[] = $a;
    }
}
if (!in_array($mode, ['dry', 'run'], true) || (!$files && !$codeOnly)) {
    fwrite(STDERR, "用法：php database/etl/hot_brand_import.php dry|run <excel1> [excel2 ...] [--logo=<目录>] [--keep-dist] [--merge-existing]\n"
        . "      php database/etl/hot_brand_import.php dry|run --code-only\n");
    exit(1);
}
if ($logoDir !== '' && !is_dir($logoDir)) {
    fwrite(STDERR, "logo 目录不存在：{$logoDir}\n");
    exit(1);
}

// nameKey：公司名归一化键（折叠空白、转小写），Excel 名与 logo 文件名都用它对齐
function nameKey(string $s): string
{
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)), 'UTF-8');
}

// linkTier：链接质量分级——1=品牌官网，0=分销商品牌页（e络盟/贸泽/立创/华秋/DigiKey）；同名时保留档次高的
function linkTier(string $link): int
{
    foreach (['element14', 'mouser', 'szlcsc', 'hqchip', 'digikey.com'] as $d) {
        if (stripos($link, $d) !== false) {
            return 0;
        }
    }
    return 1;
}

// readSheet：读一个 xlsx 的首个工作表，按列位置取「公司名 / 简介 / 分销页 / 官网」，跳过表头与空名行
// 第 4 列（官网链接）只有部分文件有；有就用官网，没有退回分销商品牌页
function readSheet(string $file, int $sourceId): array
{
    $reader = IOFactory::createReaderForFile($file);
    $reader->setReadDataOnly(true);
    $sheet = $reader->load($file)->getActiveSheet();
    $out   = [];
    foreach ($sheet->toArray(null, true, false, false) as $i => $row) {
        if ($i === 0) {
            continue; // 表头
        }
        $name = preg_replace('/\s+/u', ' ', trim((string) ($row[0] ?? '')));
        if ($name === '') {
            continue;
        }
        // 前两列是「公司名 + 网址」就是企业名录格式（第 3 列是命中方式，只是筛选条件，绝不能当链接用）：
        // 只要命中方式含「名称」或「经营范围」的行，链接取第 2 列网址，简介留空
        $isDirectory = preg_match('/^https?:\/\//i', trim((string) ($row[1] ?? ''))) === 1;
        if ($isDirectory) {
            $hit = trim((string) ($row[2] ?? ''));
            if (strpos($hit, '名称') === false && strpos($hit, '经营范围') === false) {
                continue;
            }
            $out[] = [
                'name'    => $name,
                'summary' => '',
                'link'    => trim((string) $row[1]),
                'tier'    => linkTier(trim((string) $row[1])),
                'source'  => 100 + $sourceId, // 100+ 表示企业名录（第几份 Excel 就 101/102…），与 digikey/华秋等旧来源区分
            ];
            continue;
        }
        $dist     = trim((string) ($row[2] ?? '')); // 分销商品牌页
        $official = trim((string) ($row[3] ?? '')); // 品牌官网（可能为空）
        $link     = $official !== '' ? $official : $dist;
        if ($link === '') {
            continue;
        }
        $out[] = [
            'name'    => $name,
            'summary' => trim((string) ($row[1] ?? '')),
            'link'    => $link,
            'tier'    => linkTier($link),
            'source'  => $sourceId,
        ];
    }
    return $out;
}

// mergeRows：同名去重——官网优先于分销商页，同档保留先出现的，其次用非空简介补齐空简介
function mergeRows(array $rows): array
{
    $best = [];
    foreach ($rows as $r) {
        $key = nameKey($r['name']);
        if (!isset($best[$key])) {
            $best[$key] = $r;
            continue;
        }
        $cur = $best[$key];
        if ($r['tier'] > $cur['tier']) {
            $best[$key] = $r;
        } elseif ($r['tier'] === $cur['tier'] && $cur['summary'] === '' && $r['summary'] !== '') {
            $cur['summary'] = $r['summary'];
            $best[$key]     = $cur;
        }
    }
    foreach ($best as $k => $v) {
        $best[$k]['code'] = letterOf($v['name']);
    }
    uasort($best, function ($a, $b) {
        return [letterOf($a['name']) === '#' ? 1 : 0, letterOf($a['name']), $a['name']]
            <=> [letterOf($b['name']) === '#' ? 1 : 0, letterOf($b['name']), $b['name']];
    });
    return array_values($best);
}

// PINYIN_FIRST：常见汉字 → 拼音首字母（只收公司名高频开头字，如上→S、东→D、万→W、深→S）；
// 服务器未必装 pinyin 扩展，所以不依赖扩展，查不到的字落到 #。要补字就往对应字母里追加
const PINYIN_FIRST = [
    'A' => '安阿爱奥艾埃敖澳鞍昂案按暗凹',
    'B' => '北百宝博波白贝碧边标滨邦板保本比必斌冰步布宾斑彬玻柏拜办班',
    'C' => '长成创超川重常晨纯磁从翠慈彩灿仓沧草册查察昌畅潮承城充赤冲崇春存策次赐粗村崔',
    'D' => '东大第电迪达德鼎丹敦道登帝点店定冬动洞都斗独度端对多朵',
    'E' => '二尔鄂俄恩额',
    'F' => '飞丰富方福凤佛风复帆凡范房菲汾枫封峰奉伏孚芙阜',
    'G' => '广东高国光赣甘公工冠港管规贵桂果钢',
    'H' => '华海宏航和合恒汇惠禾豪翰鸿浩哈汉杭好昊皇慧辉虹沪湖淮环晖',
    'J' => '江捷精嘉金建吉劲京晶景九玖巨骏杰进津锦靖聚均君军',
    'K' => '科凯康可控昆开创柯肯孔库快宽坤',
    'L' => '联立龙林力利蓝来乐雷良亮辽灵六隆鲁路铝绿仑罗洛落凌领朗',
    'M' => '名美明民贸敏木目马麦满茂梅蒙米密铭模牧姆迈',
    'N' => '宁波南能农内耐诺暖纽',
    'O' => '欧鸥偶',
    'P' => '品平普朋派鹏珀磐沛',
    'Q' => '全前青庆乾千企清晴区泉群启奇琦',
    'R' => '日瑞润荣人仁软如',
    'S' => '三上深生世市思晟森盛硕胜双水电舍苏速穗山海商邵申沈升十石视仕数顺四泗隋孙所圣诗',
    'T' => '天通太同特泰台田铁听拓腾体图途团唐涛',
    'W' => '五万威维网唯王文伟无吴午物武务薇蔚卫稳沃微玮',
    'X' => '新西鑫信星翔协兴先旭讯炫希熙玺夏贤县线香祥向象芯雄秀轩迅欣',
    'Y' => '一宇易远源亿优云亚永阳越元业英移友有育原院约韵岳益意毅杨燕宜昱煜瑜于',
    'Z' => '中智正众卓展子志兆振镇之知直洲株珠住建庄自总邹尊仲忠铸壮',
];
// PINYIN_FIX：单字表没覆盖到、或容易被归错公司的开头字，直接指定首字母（查字时先查这里，再查 PINYIN_FIRST）；新导入/跑 --code-only 都会用它
const PINYIN_FIX = [
    '浙' => 'Z', '温' => 'W', '郑' => 'Z', '张' => 'Z', '汕' => 'S', '上' => 'S',
    '陕' => 'S', '鹤' => 'H', '扬' => 'Y', '谷' => 'G', '格' => 'G', '胡' => 'H',
    '连' => 'L', '河' => 'H', '灏' => 'H', '芜' => 'W', '莫' => 'M', '莱' => 'L',
    '漫' => 'M', '赫' => 'H', '隽' => 'J', '韩' => 'H', '骅' => 'H', '鹰' => 'Y',
    '徐' => 'X', '挺' => 'T', '曼' => 'M', '桑' => 'S', '瀛' => 'Y', '强' => 'Q',
    '勤' => 'Q', '包' => 'B', '卡' => 'K', '屿' => 'Y', '神' => 'S', '亘' => 'G',
    '任' => 'R', '加' => 'J', '为' => 'W', '藤' => 'T', '脉' => 'M',
];

// letterOf：给公司名算首字母——英文/拼音开头的取首字母；中文名按拼音首字母（上→S、东→D）；查不到归 #
function letterOf(string $name): string
{
    // 转大写并去空白，英文名直接取字母
    $s = strtoupper(trim($name));
    // 空名称没有首字母
    if ($s === '') {
        return '#';
    }
    // 取第一个字符（多字节安全，中文按「一个字」取）
    $c = mb_substr($s, 0, 1, 'UTF-8');
    // 英文/拼音开头：A-Z 直接返回
    if ($c >= 'A' && $c <= 'Z') {
        return $c;
    }
    // 先查修正表：单字表里没有或归错公司的字在这里直接给定
    if (isset(PINYIN_FIX[$c])) {
        return PINYIN_FIX[$c];
    }
    // 中文名：再在单字对照表里找这个字属于哪个字母
    foreach (PINYIN_FIRST as $letter => $chars) {
        // 表中含这个字就返回该字母
        if (mb_strpos($chars, $c, 0, 'UTF-8') !== false) {
            return $letter;
        }
    }
    // 数字、表外汉字、标点统一归 #
    return '#';
}

// scanLogoDir：扫描 logo 目录，返回「归一化公司名 → /storage/hot_brands_logo/已编码文件名」
function scanLogoDir(string $dir): array
{
    $map = [];
    foreach ((array) scandir($dir) as $f) {
        if ($f === '.' || $f === '..' || is_dir($dir . '/' . $f)) {
            continue;
        }
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
            continue;
        }
        $map[nameKey(pathinfo($f, PATHINFO_FILENAME))] = LOGO_URLDIR . rawurlencode($f);
    }
    return $map;
}

// existingLogoMap：从库里读现有 logo（name → url），用于不带 --logo 重跑时不被清空
function existingLogoMap(): array
{
    $map = [];
    try {
        if (!Db::query("SHOW COLUMNS FROM `sp_hot_brand` LIKE 'logo'")) {
            return $map;
        }
        foreach (Db::name('hot_brand')->field('name,logo')->select()->toArray() as $r) {
            if (!empty($r['logo'])) {
                $map[nameKey($r['name'])] = $r['logo'];
            }
        }
    } catch (\Throwable $e) {
        return [];
    }
    return $map;
}

// existingConnectorRows：读库里「公司名或简介含『连接器』」的现有品牌，转成与 Excel 行同构的数组（source 沿用原值），供 --merge-existing 合并
// 上一版把 Excel 名录行导进来时 link 被错写成命中方式（名称/经营范围…），这类行也一并读出，由外层剔除、按 Excel 重做
function existingConnectorRows(string $keyword): array
{
    $rows = [];
    $GLOBALS['hbEmptyLink'] = 0; // 链接为空被丢弃的行数，外层只用于日志
    try {
        // 先用标量三参的条件组把四条 OR 包起来，再 AND status：否则 whereOr 会跟后面的条件串成 AND，只命中「名称和简介都含」等窄口径
        $list = Db::name('hot_brand')->where(function ($q) use ($keyword) {
            $q->where('name', 'like', '%' . $keyword . '%')
                ->whereOr('summary', 'like', '%' . $keyword . '%')
                ->whereOr('link', 'like', '%名称%')
                ->whereOr('link', 'like', '%经营范围%');
        })->field('name,summary,link,source')->select()
            ->toArray();
        foreach ($list as $r) {
            // 链接为空的老数据点了没地方去，与新导入口径一致直接丢弃
            if (trim((string) $r['link']) === '') {
                $GLOBALS['hbEmptyLink']++;
                continue;
            }
            $rows[] = [
                'name'    => $r['name'],
                'summary' => (string) ($r['summary'] ?? ''),
                'link'    => $r['link'],
                'tier'    => linkTier($r['link']),
                'source'  => (int) $r['source'],
            ];
        }
    } catch (\Throwable $e) {
        fwrite(STDERR, "读取现有品牌失败：{$e->getMessage()}\n");
        exit(1);
    }
    return $rows;
}

// codeOnlyMode：--code-only 模式——只按表里现有 name 重算 code（不删不插、id 不变），先把旧值写进回滚 SQL 再更新；dry 只打印将变化的行
function codeOnlyMode(bool $dry): void
{
    // 读出全表的 id/name/code（只这三列，量小）
    $list = Db::name('hot_brand')->field('id,name,code')->select()->toArray();
    // 收集将要变化的行：{id, name, 旧code, 新code}
    $changes = [];
    foreach ($list as $r) {
        // 按新规则算首字母
        $new = letterOf((string) $r['name']);
        // 只处理真正变化的行，已正确的是幂等的
        if ($new !== strtoupper((string) $r['code'])) {
            $changes[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'old' => $r['code'], 'new' => $new];
        }
    }
    // 打印分布便于核对
    $dist = [];
    foreach ($list as $r) {
        // 新的首字母统计
        $c = letterOf((string) $r['name']);
        $dist[$c] = ($dist[$c] ?? 0) + 1;
    }
    ksort($dist);
    echo "共 " . count($list) . " 行，将修正 " . count($changes) . " 行；新分布：" . json_encode($dist, JSON_UNESCAPED_UNICODE) . "\n";
    foreach (array_slice($changes, 0, 15) as $c) {
        // 抽样展示 名称 旧→新
        echo "  #{$c['id']} {$c['name']}：{$c['old']} → {$c['new']}\n";
    }
    // dry 到此为止
    if ($dry) {
        echo "（dry：只统计，未写库）\n";
        return;
    }
    // 回滚 SQL 落到备份目录，逐行把旧值写回去，边写边用
    $bak = BACKUP_DIR . '/hot_brand_code_rollback_' . date('Ymd_His') . '.sql';
    $fh = @fopen($bak, 'w');
    if (!$fh) {
        fwrite(STDERR, "备份目录不可写：{$bak}（先 chmod 777 该目录或改用 root 跑）\n");
        exit(1);
    }
    foreach ($changes as $c) {
        // 每行一条 UPDATE 还原旧 code
        fwrite($fh, "UPDATE `sp_hot_brand` SET `code`=" . quoteSql($c['old']) . " WHERE `id`=" . $c['id'] . ";\n");
    }
    fclose($fh);
    echo "回滚 SQL：{$bak}\n";
    // 事务内逐行更新，出异常整体回滚
    Db::startTrans();
    try {
        foreach ($changes as $c) {
            // 只改这一行的 code
            Db::name('hot_brand')->where('id', $c['id'])->update(['code' => $c['new']]);
        }
        Db::commit();
    } catch (\Throwable $e) {
        Db::rollback();
        fwrite(STDERR, "更新失败，已回滚：{$e->getMessage()}\n");
        exit(1);
    }
    echo "完成：已更新 " . count($changes) . " 行 code\n";
}

// 先单独处理 --code-only：不读 Excel，直接改完退出
if ($codeOnly) {
    // dry 只打印不写库
    codeOnlyMode($mode === 'dry');
    exit(0);
}

// quoteSql：备份 dump 用的字符串转义（反斜杠 + 单引号）
function quoteSql($v): string
{
    return "'" . str_replace(['\\', "'"], ['\\\\', "''"], (string) $v) . "'";
}

$all = [];
foreach ($files as $idx => $f) {
    if (!is_file($f)) {
        fwrite(STDERR, "文件不存在：{$f}\n");
        exit(1);
    }
    // source 按命令行顺序编号：1=DigiKey 2=华秋 3=e络盟 4=贸泽 5=立创 …
    $rows = readSheet($f, $idx + 1);
    $all  = array_merge($all, $rows);
    echo basename($f) . "：读到 " . count($rows) . " 行\n";
}

$brands = mergeRows($all);

// 与库里现有品牌合并（--merge-existing）：只看上一版真正导入的 Excel 名录行（source=1 且 link 全是网址），
// 这些行按新口径重做（原先错把命中方式写进 link、网址塞进 summary），不能当作「现有品牌」参与合并
if ($mergeExisting) {
    try {
        Db::query('SELECT 1 FROM `sp_hot_brand` LIMIT 1');
    } catch (\Throwable $e) {
        echo "sp_hot_brand 不存在或不可读，跳过 --merge-existing：{$e->getMessage()}
";
        $mergeExisting = false;
    }
}
if ($mergeExisting) {
    $existing   = existingConnectorRows('连接器');
    $excelKeys  = [];
    foreach ($brands as $b) {
        $excelKeys[nameKey($b['name'])] = true;
    }
    $dupSkipped = 0;
    $added      = 0;
    $fromExcel  = 0;
    foreach ($existing as $e) {
        // 链接被写成命中方式（名称/经营范围…）的行，就是上一版从 Excel 导入的名录行：跳过，按本次 Excel 新口径重新导入
        if (strpos($e['link'], '名称') !== false || strpos($e['link'], '经营范围') !== false) {
            $fromExcel++;
            continue;
        }
        if (isset($excelKeys[nameKey($e['name'])])) {
            $dupSkipped++;
            continue;
        }
        $excelKeys[nameKey($e['name'])] = true;
        $all[]    = $e;
        $added++;
    }
    $hit = count($existing) + $GLOBALS['hbEmptyLink'];
    echo "现有品牌「名称或简介含连接器」：{$hit} 条命中，链接为空丢弃 {$GLOBALS['hbEmptyLink']} 条，"
        . "上一版 Excel 名录行 {$fromExcel} 条按新口径重做，与本次 Excel 同名 {$dupSkipped} 条，"
        . "保留并入 {$added} 条
";
    $brands = mergeRows($all);
}

// 默认只保留品牌官网；分销商品牌页（element14/mouser/立创/华秋/DigiKey）点过去不是官网，整条剔除。
// 需要把这类品牌也收进来时加 --keep-dist。
$beforeFilter = count($brands);
if (!$keepDist) {
    $brands = array_values(array_filter($brands, fn ($b) => $b['tier'] === 1));
    echo "已剔除分销商品牌页链接 " . ($beforeFilter - count($brands)) . " 条（要保留请加 --keep-dist）\n";
}

$logoMap  = $logoDir !== '' ? scanLogoDir($logoDir) : existingLogoMap();
$logoHit  = 0;
foreach ($brands as &$b) {
    $b['logo'] = $logoMap[nameKey($b['name'])] ?? '';
    if ($b['logo'] !== '') {
        $logoHit++;
    }
}
unset($b);

$dist  = [];
$distr = 0;
foreach ($brands as $b) {
    $dist[$b['code']] = ($dist[$b['code']] ?? 0) + 1;
    if ($b['tier'] === 0) {
        $distr++;
    }
}
ksort($dist);

echo "\n读取 " . count($all) . " 行 → 去重后 " . count($brands) . " 条（官网 "
    . (count($brands) - $distr) . " / 分销商品牌页 " . $distr . "）\n";
echo "logo：" . ($logoDir !== '' ? '目录 ' . basename($logoDir) . ' 内 ' . count($logoMap) . ' 个' : '沿用库里已有')
    . "，匹配到品牌 " . $logoHit . " 条\n";
if ($logoDir !== '' && count($logoMap) > $logoHit) {
    echo "（有 " . (count($logoMap) - $logoHit) . " 个 logo 文件名对不上任何品牌——多半是该品牌没有公司链接、已在导入时被丢弃）\n";
}
echo "字母分布：" . json_encode($dist, JSON_UNESCAPED_UNICODE) . "\n";
echo "样例：\n";
foreach (array_slice($brands, 0, 3) as $b) {
    echo "  [{$b['code']}] {$b['name']} → {$b['link']}"
        . ($b['logo'] !== '' ? "（logo " . basename(rawurldecode($b['logo'])) . "）" : '') . "\n";
}

if ($mode === 'dry') {
    echo "\n（dry：只统计，未写库）\n";
    exit(0);
}

// 建表（幂等）：执行 hot_brand_20261030.sql 里的语句
$ddl = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents(DDL_FILE));
foreach (array_filter(array_map('trim', explode(';', $ddl))) as $stmt) {
    Db::execute($stmt);
}
// 老表补 logo 列（只加列，不动数据）
if (!Db::query("SHOW COLUMNS FROM `sp_hot_brand` LIKE 'logo'")) {
    Db::execute("ALTER TABLE `sp_hot_brand` ADD COLUMN `logo` varchar(512) NOT NULL DEFAULT '' COMMENT '品牌 logo（/storage/hot_brands_logo/xxx，URL 编码）' AFTER `link`");
    echo "已补 logo 列\n";
}
echo "\n表已就绪\n";

$before = Db::name('hot_brand')->count();
if ($before > 0) {
    $bak = BACKUP_DIR . '/hot_brand_before_' . date('Ymd_His') . '.sql.gz';
    $fh  = @gzopen($bak, 'wb');
    if (!$fh) {
        fwrite(STDERR, "备份目录不可写：{$bak}（请改用 root 跑本脚本）\n");
        exit(1);
    }
    gzwrite($fh, "SET NAMES utf8mb4;\nDELETE FROM `sp_hot_brand`;\n");
    Db::name('hot_brand')->order('id asc')->chunk(300, function ($rows) use ($fh) {
        $vals = [];
        foreach ($rows as $r) {
            $vals[] = '(' . implode(',', [
                (int) $r['id'], quoteSql($r['name']), quoteSql($r['code']), quoteSql($r['summary']),
                quoteSql($r['link']), quoteSql($r['logo'] ?? ''), (int) $r['source'], (int) $r['sort'], (int) $r['status'],
                $r['create_time'] ? quoteSql($r['create_time']) : 'NULL',
                $r['update_time'] ? quoteSql($r['update_time']) : 'NULL',
            ]) . ')';
        }
        gzwrite($fh, "INSERT INTO `sp_hot_brand` (`id`,`name`,`code`,`summary`,`link`,`logo`,`source`,`sort`,`status`,`create_time`,`update_time`) VALUES\n"
            . implode(",\n", $vals) . ";\n");
    });
    gzclose($fh);
    echo "导入前整表已备份：{$bak}\n";
} else {
    echo "表为空（{$before} 行），无需备份\n";
}

$now = date('Y-m-d H:i:s');
Db::startTrans();
try {
    Db::execute('DELETE FROM `sp_hot_brand`');
    // 用原生 INSERT 而不是 insertAll：TP 会按表结构缓存校验字段，表结构刚加列时缓存里没有 logo 列，
    // insertAll 会抛 "fields not exists:[logo]"；原生 SQL 不受该缓存影响。
    foreach (array_chunk($brands, BATCH) as $chunk) {
        $vals = [];
        foreach ($chunk as $b) {
            $vals[] = '(' . implode(',', [
                quoteSql($b['name']), quoteSql($b['code']), quoteSql($b['summary']),
                quoteSql($b['link']), quoteSql($b['logo']), (int) $b['source'], 0, 1,
                quoteSql($now), quoteSql($now),
            ]) . ')';
        }
        Db::execute("INSERT INTO `sp_hot_brand` (`name`,`code`,`summary`,`link`,`logo`,`source`,`sort`,`status`,`create_time`,`update_time`) VALUES "
            . implode(',', $vals));
    }
    Db::commit();
} catch (\Throwable $e) {
    Db::rollback();
    fwrite(STDERR, "导入失败，已回滚：{$e->getMessage()}\n");
    exit(1);
}

echo "\n完成：sp_hot_brand 现有 " . Db::name('hot_brand')->count() . " 行，"
    . Db::query("SELECT COUNT(*) AS n FROM `sp_hot_brand` WHERE `logo` <> ''")[0]['n'] . " 行带 logo\n";
