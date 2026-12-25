<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2019 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
// $Id$

// 后台入口：/admin 直接访问会落到 app\admin 控制器而返回 401 JSON，
// 这里统一 302 到管理后台 SPA（/backend/），API 仍在 /admin/<controller>/<action> 下不受影响。
$adminPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($adminPath === '/admin' || $adminPath === '/admin/') {
    header('Location: /backend/', true, 302);
    exit;
}

// 旧 PC 前台模板（app\index\view）已由 Nuxt 前台取代，本地 php think run 直接打开根路径会
// 因找不到视图模板报 500；开发环境把根路径转到 Nuxt dev server。
// 该路由脚本只被 PHP 内置服务器（php think run）使用，不影响生产环境 Apache/Nginx。
if (in_array($adminPath, ['', '/', '/index', '/index/', '/index/index', '/index/index/'], true)) {
    $devUrl = getenv('WEB_DEV_URL') ?: 'http://localhost:3000/';
    header('Location: ' . $devUrl, true, 302);
    exit;
}

if (is_file($_SERVER["DOCUMENT_ROOT"] . $_SERVER["SCRIPT_NAME"])) {
    return false;
} else {
    $_SERVER["SCRIPT_FILENAME"] = __DIR__ . '/index.php';

    require __DIR__ . "/index.php";
}
