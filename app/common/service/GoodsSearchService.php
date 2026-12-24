<?php
// +----------------------------------------------------------------------
// | 商品检索（Elasticsearch）
// |
// | 复用现成的 elasticsearch:7.9.1（容器 es，9200），索引 nshop_goods。
// | 不引入 elasticsearch-php 依赖，直接用 curl 打 HTTP。
// |
// | ES 不可用时所有方法返回 null，调用方走 MySQL 兜底（ngram 全文索引 +
// | aliases 多值索引），保证检索功能不会因为 ES 挂掉而失效。
// |
// | 索引定义与同步见 database/maintenance/es_sync.php
// +----------------------------------------------------------------------
namespace app\common\service;

class GoodsSearchService
{
    protected string $host;
    protected int $port;
    protected string $index;

    public function __construct()
    {
        $this->host  = (string) env('ES.HOST', '127.0.0.1');
        $this->port  = (int) env('ES.PORT', 9200);
        $this->index = (string) env('ES.INDEX', 'nshop_goods');
    }

    /**
     * 关键词检索商品 id（按相关度排序）
     *
     * @param string $keyword 关键词
     * @param int    $limit   最多返回条数
     * @param array  $fields  参与检索的字段（默认名称/型号/别名/副标题）
     * @return array|null  命中 id 数组；ES 不可用返回 null
     */
    public function searchIds(string $keyword, int $limit = 20, array $fields = []): ?array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return [];
        }
        if (empty($fields)) {
            $fields = ['aliases^4', 'sku^3', 'name^2', 'sub_name'];
        }

        $body = [
            'size'  => max(1, $limit),
            'query' => [
                'bool' => [
                    'must' => [
                        'multi_match' => [
                            'query'    => $keyword,
                            'fields'   => $fields,
                            'operator' => 'and',
                        ],
                    ],
                    'filter' => [
                        ['term' => ['is_del' => 2]],
                        ['term' => ['is_show' => 1]],
                    ],
                ],
            ],
            '_source' => ['id'],
        ];

        $res = $this->request('POST', "/{$this->index}/_search", $body);
        if ($res === null) {
            return null;
        }

        $ids = [];
        foreach ($res['hits']['hits'] ?? [] as $hit) {
            $ids[] = (int) $hit['_source']['id'];
        }
        return $ids;
    }

    /** ES 是否可用 */
    public function isAvailable(): bool
    {
        return $this->request('GET', '/_cluster/health') !== null;
    }

    /** 索引文档数；ES 不可用返回 null */
    public function count(): ?int
    {
        $res = $this->request('GET', "/{$this->index}/_count");
        return $res === null ? null : (int) ($res['count'] ?? 0);
    }

    /**
     * 底层 HTTP 调用。失败（网络/超时/4xx/5xx）一律返回 null。
     */
    protected function request(string $method, string $path, ?array $body = null): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $url = "http://{$this->host}:{$this->port}{$path}";
        $ch = curl_init($url);
        $httpSpan = \app\common\middleware\ZipkinTraceMiddleware::clientSpan($method, $url);
        $httpSpan->tag('db.system', 'elasticsearch');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => \app\common\middleware\ZipkinTraceMiddleware::injectHeaderLines(['Content-Type: application/json'], $httpSpan),
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $code = 0;
        try {
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        } finally {
            $httpSpan->finish();
            curl_close($ch);
        }

        if ($resp === false || $code >= 400) {
            return null;
        }
        $json = json_decode((string) $resp, true);
        return is_array($json) ? $json : null;
    }
}
