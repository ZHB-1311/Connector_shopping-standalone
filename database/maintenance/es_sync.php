<?php
/**
 * 商品索引同步到 Elasticsearch（复用现成的 elasticsearch:7.9.1，容器名 es）。
 *
 * 用法：
 *   php database/etl/es_sync.php --create    # 建索引（幂等，已存在则跳过）
 *   php database/etl/es_sync.php --full      # 全量重建（先删索引再建再灌）
 *   php database/etl/es_sync.php             # 增量（按 update_time 水位）
 *   php database/etl/es_sync.php --query "SIM 6PIN"   # 检索自测
 *
 * crontab（每 10 分钟增量）：
 *   *&#47;10 * * * * cd /www/wwwroot/connector_shopping && php database/etl/es_sync.php >> runtime/es_sync.log 2>&1
 *
 * 不引入 elasticsearch-php 依赖，直接用 curl 打 HTTP。
 * 设计见 docs/db/README.md §ES
 */

/* ------------------------------------------------------------------ 配置 */
$esHost  = getenv('ES_HOST')  ?: '127.0.0.1';
$esPort  = getenv('ES_PORT')  ?: '9200';
$index   = getenv('ES_INDEX') ?: 'nshop_goods';

$dbHost  = getenv('DB_HOST')  ?: '127.0.0.1';
$dbPort  = getenv('DB_PORT')  ?: '3307';
$dbName  = getenv('DB_NAME')  ?: 'nshop_tp8_v2';
$dbUser  = getenv('DB_USER')  ?: 'root';
$dbPass  = getenv('DB_PASS')  ?: 'huayu2024';

$batchSize = 1000;

/* ------------------------------------------------------- ES HTTP 封装 */
function es_request(string $method, string $path, $body = null, bool $raw = false)
{
    global $esHost, $esPort;
    $ch = curl_init("http://$esHost:$esPort$path");
    $headers = ['Content-Type: application/json'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw ? $body : json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        throw new RuntimeException("ES 连接失败: $err");
    }
    $json = json_decode($resp, true);
    if ($code >= 400) {
        throw new RuntimeException("ES $method $path -> HTTP $code: " . substr($resp, 0, 500));
    }
    return $json;
}

/* ------------------------------------------------------------ 索引定义 */
function index_definition(): array
{
    return [
        'settings' => [
            'number_of_shards'   => 1,
            'number_of_replicas' => 0,      // 单节点，副本无意义（会一直 yellow）
            'max_ngram_diff'     => 8,
            'analysis' => [
                'tokenizer' => [
                    // 中英文统一按 2~10 字切 n-gram，实现「子串可搜」
                    'ngram_tokenizer' => [
                        'type'        => 'ngram',
                        'min_gram'    => 2,
                        'max_gram'    => 10,
                        'token_chars' => ['letter', 'digit'],
                    ],
                ],
                'analyzer' => [
                    'ngram_analyzer' => [
                        'type'      => 'custom',
                        'tokenizer' => 'ngram_tokenizer',
                        'filter'    => ['lowercase'],
                    ],
                ],
            ],
        ],
        'mappings' => [
            'properties' => [
                'id'             => ['type' => 'long'],
                'name'           => ['type' => 'text', 'analyzer' => 'ngram_analyzer', 'search_analyzer' => 'ngram_analyzer'],
                'sub_name'       => ['type' => 'text', 'analyzer' => 'ngram_analyzer', 'search_analyzer' => 'ngram_analyzer'],
                'sku'            => ['type' => 'text', 'analyzer' => 'ngram_analyzer', 'search_analyzer' => 'ngram_analyzer'],
                'aliases'        => ['type' => 'text', 'analyzer' => 'ngram_analyzer', 'search_analyzer' => 'ngram_analyzer'],
                'brand_id'       => ['type' => 'integer'],
                'cate_id'        => ['type' => 'integer'],
                'seller_id'      => ['type' => 'integer'],
                'price'          => ['type' => 'double'],
                'original_price' => ['type' => 'double'],
                'sales'          => ['type' => 'integer'],
                'stock'          => ['type' => 'integer'],
                'unit'           => ['type' => 'keyword'],
                'spec'           => ['type' => 'byte'],
                'is_show'        => ['type' => 'byte'],
                'is_del'         => ['type' => 'byte'],
                'is_open'        => ['type' => 'byte'],
                'status'         => ['type' => 'byte'],
                'main_image'     => ['type' => 'keyword', 'index' => false],
                'create_time'    => ['type' => 'date', 'format' => 'yyyy-MM-dd HH:mm:ss', 'ignore_malformed' => true],
                'update_time'    => ['type' => 'date', 'format' => 'yyyy-MM-dd HH:mm:ss', 'ignore_malformed' => true],
            ],
        ],
    ];
}

/* ---------------------------------------------------------- 文档组装 */
function goods_to_doc(array $g): array
{
    $aliases = json_decode((string) ($g['aliases'] ?? '[]'), true) ?: [];
    $media   = json_decode((string) ($g['media'] ?? '[]'), true) ?: [];

    $mainImage = '';
    foreach ($media as $m) {
        if (!empty($m['main']) && ($m['type'] ?? '') === 'image') {
            $mainImage = (string) ($m['path'] ?? '');
            break;
        }
    }
    if ($mainImage === '') {
        foreach ($media as $m) {
            if (($m['type'] ?? '') === 'image') {
                $mainImage = (string) ($m['path'] ?? '');
                break;
            }
        }
    }

    return [
        'id'             => (int) $g['id'],
        'name'           => (string) $g['name'],
        'sub_name'       => (string) ($g['sub_name'] ?? ''),
        'sku'            => (string) ($g['sku'] ?? ''),
        'aliases'        => $aliases,
        'brand_id'       => (int) $g['brand_id'],
        'cate_id'        => (int) $g['cate_id'],
        'seller_id'      => (int) $g['seller_id'],
        'price'          => (float) $g['price'],
        'original_price' => (float) $g['original_price'],
        'sales'          => (int) $g['sales'],
        'stock'          => (int) $g['stock'],
        'unit'           => (string) ($g['unit'] ?? ''),
        'spec'           => (int) $g['spec'],
        'is_show'        => (int) $g['is_show'],
        'is_del'         => (int) $g['is_del'],
        'is_open'        => (int) ($g['is_open'] ?? 0),
        'status'         => (int) $g['status'],
        'main_image'     => $mainImage,
        'create_time'    => $g['create_time'],
        'update_time'    => $g['update_time'],
    ];
}

function select_sql(): string
{
    return "SELECT id, name, sub_name, sku, aliases, brand_id, cate_id, seller_id,
                   price, original_price, sales, stock, unit, spec,
                   is_show, is_del, is_open, status, media, create_time, update_time
            FROM sp_goods";
}

/* ---------------------------------------------------------------- 主流程 */
$argvList = $argv ?? [];
$mode = 'incr';
foreach (['--create', '--full', '--query'] as $flag) {
    if (in_array($flag, $argvList, true)) {
        $mode = ltrim($flag, '-');
    }
}
$queryText = '';
if ($mode === 'query') {
    $i = array_search('--query', $argvList, true);
    $queryText = $argvList[$i + 1] ?? '';
}

$pdo = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

echo "[" . date('Y-m-d H:i:s') . "] es_sync 模式=$mode 索引=$index\n";

/* --- 检索自测 --- */
if ($mode === 'query') {
    $res = es_request('GET', "/$index/_search", [
        'size'  => 10,
        'query' => [
            'multi_match' => [
                'query'    => $queryText,
                'fields'   => ['name^3', 'sku^3', 'aliases^2', 'sub_name'],
                'operator' => 'and',
            ],
        ],
        '_source' => ['id', 'name', 'sku'],
    ]);
    echo "命中 " . $res['hits']['total']['value'] . " 条\n";
    foreach ($res['hits']['hits'] as $h) {
        echo "  id={$h['_source']['id']} score=" . round($h['_score'], 2)
            . " name={$h['_source']['name']} sku={$h['_source']['sku']}\n";
    }
    exit(0);
}

/* --- 建索引 --- */
if ($mode === 'create' || $mode === 'full') {
    if ($mode === 'full') {
        try {
            es_request('DELETE', "/$index");
            echo "  已删除旧索引\n";
        } catch (\Throwable $e) {
            // 不存在则忽略
        }
    }
    $exists = false;
    try {
        es_request('HEAD', "/$index");
        $exists = true;
    } catch (\Throwable $e) {
        $exists = false;
    }
    if ($exists) {
        echo "  索引已存在，跳过创建\n";
    } else {
        es_request('PUT', "/$index", index_definition());
        echo "  索引创建成功\n";
    }
    if ($mode === 'create') {
        exit(0);
    }
}

/* --- 取数 --- */
if ($mode === 'full') {
    $sql  = select_sql() . " ORDER BY id";
    $stmt = $pdo->query($sql);
    $watermark = null;
} else {
    // 增量：水位来自 sp_sys_setting
    $wm = $pdo->query("SELECT `value` FROM sp_sys_setting WHERE `key`='es_sync_watermark'")->fetchColumn();
    $watermark = $wm ?: '1970-01-01 00:00:00';

    $sql  = select_sql() . " WHERE update_time > ? ORDER BY update_time, id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$watermark]);
}

/* --- 批量灌入 --- */
$total = 0;
$buffer = [];
$maxUpdate = $watermark;

$flush = function (array $docs) use (&$total, $index) {
    if (empty($docs)) {
        return;
    }
    $lines = '';
    foreach ($docs as $d) {
        $lines .= json_encode(['index' => ['_index' => $index, '_id' => $d['id']]], JSON_UNESCAPED_UNICODE) . "\n";
        $lines .= json_encode($d, JSON_UNESCAPED_UNICODE) . "\n";
    }
    $res = es_request('POST', '/_bulk', $lines, true);
    if (!empty($res['errors'])) {
        $errs = 0;
        foreach ($res['items'] as $it) {
            if (!empty($it['index']['error'])) {
                $errs++;
                if ($errs <= 3) {
                    echo "    bulk 错误: " . json_encode($it['index']['error'], JSON_UNESCAPED_UNICODE) . "\n";
                }
            }
        }
        echo "    bulk 有 $errs 条失败\n";
    }
    $total += count($docs);
};

while ($row = $stmt->fetch()) {
    $buffer[] = goods_to_doc($row);
    if ($maxUpdate === null || ($row['update_time'] ?? '') > $maxUpdate) {
        $maxUpdate = $row['update_time'];
    }
    if (count($buffer) >= $batchSize) {
        $flush($buffer);
        echo "  已同步 $total\n";
        $buffer = [];
    }
}
$flush($buffer);

/* --- 刷新 + 记录水位 --- */
es_request('POST', "/$index/_refresh");

if ($mode !== 'full' && $maxUpdate) {
    $exists = $pdo->query("SELECT COUNT(*) FROM sp_sys_setting WHERE `key`='es_sync_watermark'")->fetchColumn();
    if ($exists) {
        $st = $pdo->prepare("UPDATE sp_sys_setting SET `value`=? WHERE `key`='es_sync_watermark'");
    } else {
        $st = $pdo->prepare("INSERT INTO sp_sys_setting (`type`,`text`,`key`,`value`) VALUES ('goods','ES同步水位','es_sync_watermark',?)");
    }
    $st->execute([$maxUpdate]);
    echo "  水位 -> $maxUpdate\n";
}

$cnt = es_request('GET', "/$index/_count");
echo "  本次同步 $total 条；索引现有 " . $cnt['count'] . " 条\n";
echo "[" . date('Y-m-d H:i:s') . "] 完成\n";
