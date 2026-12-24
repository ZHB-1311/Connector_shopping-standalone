<?php

namespace app;

// 应用请求对象类
class Request extends \think\Request
{
    // 信任反代机：Apache 与 PHP 同机（REMOTE_ADDR 恒为 127.0.0.1）。
    // 不设的话 request()->ip() 只能拿到 127.0.0.1，而前台反爬 token 绑定的是
    // 真实浏览器 IP，IP 对不上会导致所有「客户端跳转」发起的 API 请求 403
    // （SSR 走 'ssr' 标记不验 IP，所以刷新页面正常、点链接进去却空列表）。
    // TP8 没有 setProxyServerIp() 方法，只能在 Request 子类里覆盖该属性；
    // ip() 会从 X-Forwarded-For 解出真实浏览器 IP。
    protected $proxyServerIp = ['127.0.0.1'];
}
