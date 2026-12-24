<?php
declare(strict_types=1);

namespace app\common\middleware;

use think\facade\Env;
use think\Request;
use Zipkin\Endpoint;
use Zipkin\Propagation\Map;
use Zipkin\Propagation\TraceContext;
use Zipkin\Reporters\Http;
use Zipkin\Samplers\BinarySampler;
use Zipkin\Samplers\PercentageSampler;
use Zipkin\Tracing;
use Zipkin\TracingBuilder;
use const Zipkin\Kind\SERVER;

/**
 * Zipkin 全链路追踪（全局中间件）
 *
 * 1. 每个动态请求生成一个 SERVER 根 span，记录 method/path/状态码/耗时；
 * 2. 从入站请求头（B3：X-B3-TraceId / b3）提取上游上下文，有则接续、无则新建 trace；
 * 3. 出站调用用 injectHeaders()/injectHeaderLines() 注入 B3 头实现透传；
 * 4. 业务结束后 finish，在请求收尾（register_shutdown_function）统一 flush 上报，
 *    不阻塞响应返回。
 *
 * 开关：.env 的 [ZIPKIN] ENDPOINT（或环境变量 ZIPKIN_ENDPOINT），留空即完全关闭。
 *   ENDPOINT      收集器地址，可只写 http://host:9411（自动补 /api/v2/spans）
 *   SERVICE_NAME  本服务名，默认 mall-app
 *   SAMPLE_RATE   采样率 0~1，默认 1（全采样）
 *
 * 业务埋点子 span：
 *   $span = ZipkinTraceMiddleware::childSpan('es search', ['db.system' => 'elasticsearch']);
 *   try { ... } finally { $span->finish(); }
 */
class ZipkinTraceMiddleware
{
    /** @var Tracing|null 进程内单例 */
    private static $tracing;

    /** @var array{0: \Zipkin\Span, 1: \Zipkin\Tracer}|null 当前请求上下文 */
    private static $current;

    /** @var \Zipkin\Tracer[] 已 finish、待请求收尾时 flush 的 tracer */
    private static $pendingTracers = [];

    /** @var bool 本请求是否已注册 shutdown 回调 */
    private static $shutdownRegistered = false;

    /** @var bool 本进程是否已注册 SQL 监听 */
    private static $sqlListenerRegistered = false;

    /** @var bool 是否自动为每次 SQL 生成子 span（ZIPKIN_SQL=0 关闭） */
    private static $sqlTracing = true;

    public function handle(Request $request, \Closure $next)
    {
        $endpoint = self::endpoint();
        if ($endpoint === '') {
            return $next($request);
        }

        // 先挂 SQL 监听：config/database.php 开启 trigger_sql 后，若没有监听器，框架会把每条 SQL 写进日志
        self::registerSqlListener();

        $span = null;
        try {
            $tracing = self::tracing($endpoint);
            $tracer  = $tracing->getTracer();

            $carrier = array_change_key_case((array) $request->header(), CASE_LOWER);
            $extractor = $tracing->getPropagation()->getExtractor(new Map());
            $contextOrFlags = $extractor($carrier);

            // 带完整上下文（traceId + spanId）才 join；只有采样标记时按标记新建 trace
            $span = $contextOrFlags instanceof TraceContext
                ? $tracer->joinSpan($contextOrFlags)
                : $tracer->newTrace($contextOrFlags);

            $path = self::normalizePath((string) $request->pathinfo());
            $method = strtoupper((string) $request->method());
            $span->setKind(SERVER);
            $span->setName($method . ' ' . $path);
            $span->tag('http.method', $method);
            $span->tag('http.path', $path);
            try {
                $span->tag('http.host', (string) $request->host());
                $span->tag('http.client_ip', (string) $request->ip());
            } catch (\Throwable $e) {
                // 代理/CLI 场景可能取不到 host、ip，忽略
            }
            $span->start();

            self::$current = [$span, $tracer];
        } catch (\Throwable $e) {
            // 追踪失败绝不影响业务
            $span = null;
            self::$current = null;
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            self::finishSpan($span, 500, $e);
            throw $e;
        }

        $code = 0;
        try {
            $code = (int) $response->getCode();
        } catch (\Throwable $e) {
        }
        // 路由已解析，补一个便于检索的 route 标签
        try {
            if ($span !== null) {
                $span->tag('http.route', $request->controller() . '/' . $request->action());
            }
        } catch (\Throwable $e) {
        }
        self::finishSpan($span, $code, null);

        // 便于日志关联 / 上游排查
        try {
            if ($span !== null) {
                $response->header(['X-Trace-Id' => $span->getContext()->getTraceId()]);
            }
        } catch (\Throwable $e) {
        }

        return $response;
    }

    /**
     * 业务手动埋点：创建子 span。追踪未开启时返回空操作对象，调用方无需判空。
     *
     * @param array<string,scalar> $tags
     * @param string $kind 可选 Zipkin Kind：CLIENT/SERVER/PRODUCER/CONSUMER
     */
    public static function childSpan(string $name, array $tags = [], string $kind = '')
    {
        if (self::$current === null) {
            return self::noopSpan();
        }

        try {
            [$parent, $tracer] = self::$current;
            $span = $tracer->newChild($parent->getContext());
            $span->setName($name);
            if ($kind !== '') {
                $span->setKind($kind);
            }
            foreach ($tags as $key => $value) {
                $span->tag((string) $key, (string) $value);
            }
            $span->start();
            return $span;
        } catch (\Throwable $e) {
            return self::noopSpan();
        }
    }

    /**
     * 出站 HTTP 调用的 CLIENT span。URL 只保留 scheme+host+path，避免把 access_token 等查询参数写进追踪数据。
     */
    public static function clientSpan(string $method, string $url)
    {
        $method = strtoupper($method);
        $host = (string) parse_url($url, PHP_URL_HOST);
        $path = (string) parse_url($url, PHP_URL_PATH);
        $tags = [
            'http.method' => $method,
            'http.host'   => $host,
            'http.path'   => $path,
        ];
        $span = self::childSpan($method . ' ' . ($host !== '' ? $host : $url), $tags, 'CLIENT');
        // 兼容空操作对象的 finish（子 span 由调用方 finally 结束）
        return $span;
    }

    /**
     * 注册 think-orm 查询监听：每条 SQL 一个子 span，start 时间按实际耗时回推。
     * 只注册一次（php-fpm 每请求重载静态属性，Swoole 下也只注册一次）。
     */
    private static function registerSqlListener(): void
    {
        if (self::$sqlListenerRegistered) {
            return;
        }
        self::$sqlListenerRegistered = true;

        if (!self::$sqlTracing) {
            return;
        }

        try {
            // 注意：本项目未注册 think\facade\Db，容器里绑定的是 think\Db
            $db = function_exists('app') ? app('db') : null;
            if (!is_object($db) || !method_exists($db, 'listen')) {
                return;
            }

            $db->listen(static function ($sql, $time, $master): void {
                if (self::$current === null) {
                    return;
                }
                $sql = (string) $sql;
                if ($sql === '' || strpos($sql, 'CONNECT:') === 0) {
                    return;
                }

                try {
                    [$parent, $tracer] = self::$current;
                    $end = (int) round(microtime(true) * 1000000);
                    $elapsed = (int) round(((float) $time) * 1000000);
                    $start = $end - max(0, $elapsed);

                    $span = $tracer->newChild($parent->getContext());
                    $span->setKind('CLIENT');
                    $span->setName('sql ' . self::sqlVerb($sql));
                    $span->tag('db.system', 'mysql');
                    $span->tag('db.statement', mb_substr($sql, 0, 500));
                    $span->start($start);
                    $span->finish($end);
                } catch (\Throwable $e) {
                    // 埋点失败不影响 SQL
                }
            });
        } catch (\Throwable $e) {
            // Db 尚未就绪时忽略
        }
    }

    private static function sqlVerb(string $sql): string
    {
        if (preg_match('/^\s*([a-z]+)/i', $sql, $m)) {
            $verb = strtoupper($m[1]);
            // 取一句里的表名，便于在瀑布图上区分
            if (preg_match('/\b(?:from|into|update|join)\s+[`"]?([a-z0-9_]+)/i', $sql, $t)) {
                return $verb . ' ' . $t[1];
            }
            return $verb;
        }
        return 'query';
    }

    /**
     * 需要透传给下游的 B3 头（键小写）。无活跃 trace 时返回传入的 $headers。
     *
     * @param array<string,string> $headers 已有头，同名不覆盖
     * @param \Zipkin\Span|null $span 指定用哪个 span 的上下文（出站调用传 CLIENT span，链路才连得上）
     * @return array<string,string>
     */
    public static function injectHeaders(array $headers = [], $span = null): array
    {
        if (self::$tracing === null || self::$current === null) {
            return $headers;
        }
        try {
            $injector = self::$tracing->getPropagation()->getInjector(new Map());
            $injector(($span ?: self::$current[0])->getContext(), $headers);
        } catch (\Throwable $e) {
            // 透传失败不阻断调用
        }
        return $headers;
    }

    /**
     * 生成 curl 用的 "Name: value" 头数组；同名（不区分大小写）以调用方传入的为准。
     *
     * @param string[] $lines
     * @param \Zipkin\Span|null $span
     * @return string[]
     */
    public static function injectHeaderLines(array $lines = [], $span = null): array
    {
        $injected = self::injectHeaders([], $span);
        if (!$injected) {
            return $lines;
        }

        $existing = [];
        foreach ($lines as $line) {
            $name = strtolower(trim((string) strtok((string) $line, ':')));
            if ($name !== '') {
                $existing[$name] = true;
            }
        }
        foreach ($injected as $name => $value) {
            if (isset($existing[strtolower((string) $name)])) {
                continue;
            }
            $lines[] = $name . ': ' . $value;
        }
        return $lines;
    }

    /** 当前 traceId，未追踪时返回空串（用于日志关联） */
    public static function traceId(): string
    {
        try {
            return self::$current !== null ? (string) self::$current[0]->getContext()->getTraceId() : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function finishSpan($span, int $statusCode, ?\Throwable $error): void
    {
        $tracer = self::$current[1] ?? null;
        self::$current = null;
        if ($span === null) {
            return;
        }

        try {
            $span->tag('http.status_code', (string) $statusCode);
            if ($error !== null) {
                $span->setError($error);
            }
            $span->finish();
            if ($tracer !== null) {
                self::flushAtRequestEnd($tracer);
            }
        } catch (\Throwable $e) {
            // 上报失败不影响业务
        }
    }

    /**
     * flush 推迟到请求收尾：此时响应已输出，收集器慢/不可用也不会拖慢用户。
     */
    private static function flushAtRequestEnd($tracer): void
    {
        // 常驻进程（Swoole/CLI）没有「请求结束」的 shutdown 时机，直接上报
        if (PHP_SAPI === 'cli') {
            try {
                $tracer->flush();
            } catch (\Throwable $e) {
            }
            return;
        }

        self::$pendingTracers[] = $tracer;
        if (self::$shutdownRegistered) {
            return;
        }
        self::$shutdownRegistered = true;

        register_shutdown_function(static function (): void {
            self::$shutdownRegistered = false;
            $tracers = self::$pendingTracers;
            self::$pendingTracers = [];
            foreach ($tracers as $pending) {
                try {
                    $pending->flush();
                } catch (\Throwable $e) {
                    // 忽略
                }
            }
        });
    }

    private static function endpoint(): string
    {
        $endpoint = self::env('zipkin.endpoint', 'ZIPKIN_ENDPOINT');
        if ($endpoint === '') {
            return '';
        }
        // 允许只配基地址，自动补上报路径
        if (!preg_match('~/api/v\d+/spans$~', $endpoint)) {
            $endpoint = rtrim($endpoint, '/') . '/api/v2/spans';
        }
        return $endpoint;
    }

    private static function tracing(string $endpoint): Tracing
    {
        if (self::$tracing !== null) {
            return self::$tracing;
        }

        $serviceName = self::env('zipkin.service_name', 'ZIPKIN_SERVICE_NAME') ?: 'mall-app';

        $rate = self::env('zipkin.sample_rate', 'ZIPKIN_SAMPLE_RATE');
        if ($rate === '') {
            $sampler = BinarySampler::createAsAlwaysSample();
        } else {
            $rate = max(0.0, min(1.0, (float) $rate));
            $sampler = $rate >= 1.0 ? BinarySampler::createAsAlwaysSample() : PercentageSampler::create($rate);
        }

        $ipv4 = null;
        if (isset($_SERVER['SERVER_ADDR']) && filter_var($_SERVER['SERVER_ADDR'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipv4 = (string) $_SERVER['SERVER_ADDR'];
        }

        $sqlSwitch = self::env('zipkin.sql', 'ZIPKIN_SQL');
        if ($sqlSwitch !== '') {
            self::$sqlTracing = !in_array(strtolower($sqlSwitch), ['0', 'false', 'off', 'no'], true);
        }

        self::$tracing = TracingBuilder::create()
            ->havingLocalEndpoint(Endpoint::create($serviceName, $ipv4))
            ->havingReporter(new Http([
                'endpoint_url' => $endpoint,
                // 收集器不可用时最多占住 worker 1 秒，且发生在响应输出之后
                'timeout' => 1,
            ]))
            ->havingSampler($sampler)
            ->build();

        return self::$tracing;
    }

    private static function env(string $key, string $fallback): string
    {
        try {
            $value = Env::get($key);
            if ($value !== null && $value !== '') {
                return trim((string) $value);
            }
        } catch (\Throwable $e) {
            // Env 未初始化时走系统环境变量
        }
        $value = getenv($fallback);
        return $value === false ? '' : trim((string) $value);
    }

    private static function normalizePath(string $pathinfo): string
    {
        $path = '/' . ltrim($pathinfo, '/');
        return $path === '/' ? $path : rtrim($path, '/');
    }

    private static function noopSpan()
    {
        return new class {
            public function tag($key, $value)
            {
                return $this;
            }

            public function annotate($value, $timestamp = null)
            {
                return $this;
            }

            public function setError(\Throwable $e)
            {
                return $this;
            }

            public function finish(?int $timestamp = null): void
            {
            }

            public function abandon(): void
            {
            }
        };
    }
}
