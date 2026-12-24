<?php
// 全局中间件定义文件
return [
    // 全局请求缓存
    // \think\middleware\CheckRequestCache::class,
    // 多语言加载
    // \think\middleware\LoadLangPack::class,
    // Session初始化
    // \think\middleware\SessionInit::class,
    // 允许跨域
    \think\middleware\AllowCrossDomain::class,
    \think\middleware\LoadLangPack::class,
      \app\common\middleware\CoroutineSafeMiddleware::class,
    // Zipkin 全链路追踪（设置 ZIPKIN_ENDPOINT 环境变量后生效）
    \app\common\middleware\ZipkinTraceMiddleware::class,
];
