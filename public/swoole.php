<?php

if (php_sapi_name() !== 'cli') {
    die("This script must be run in CLI mode\n");
}

// 禁用OPcache（避免缓存导致问题）
if (function_exists('opcache_reset')) {
    opcache_reset();
}
// 定义应用目录
define('APP_PATH', __DIR__ . '/../app/');
define('ROOT_PATH', __DIR__ . '/../');

// 加载Composer自动加载
require __DIR__ . '/../vendor/autoload.php';

// 检查ThinkPHP核心文件是否存在
$thinkAppPath = __DIR__ . '/../vendor/topthink/framework/src/think/App.php';
if (!file_exists($thinkAppPath)) {
    die('ThinkPHP核心文件未找到，请运行: composer install');
}

// 加载助手函数（可选）
if (file_exists(__DIR__ . '/../vendor/topthink/framework/src/helper.php')) {
    require __DIR__ . '/../vendor/topthink/framework/src/helper.php';
}




// 初始化应用
$app = new think\App();
$app->initialize();

// 获取服务器实例（关键修改）
$server = \app\admin\service\SwooleServer::getInstance();

// 将实例绑定到容器（重要！）
$app->bind('swoole.server', $server->getServer());

 
 

// 启动服务
$server->start();
 