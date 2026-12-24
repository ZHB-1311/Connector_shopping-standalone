<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------

return [

    // 端口（new 站独立实例，与 test 站的 9172 隔离）
    'ws_port' => 9173,

    // 是否开启ssl
    'open_ssl' => true,

    // 是否开启自签名 自签名证书需要开启此处
    'is_self_ssl' => true,

    // ssl配置文件（证书路径按本地/新部署环境覆盖）
    'context' => [
        'ssl' => [
            'local_cert'  => (getenv('CHAT_SSL_CERT') ?: '/www/server/panel/vhost/cert/connector_shopping/fullchain.pem'),
            'local_pk'    => (getenv('CHAT_SSL_KEY') ?: '/www/server/panel/vhost/cert/connector_shopping/privkey.pem'),
            'verify_peer' => false,
        ]
    ]
];