<?php

// 无 swoole 扩展的环境（如 Windows 本地、php-fpm）返回空配置，避免未定义常量报错；仅 swoole 常驻进程实际使用本文件
if (!extension_loaded('swoole')) {
    return [];
}

return [
    'server' => [
        'host' => '0.0.0.0',
        'port' => 9501,
        'mode' => SWOOLE_PROCESS,
        'sock_type' => SWOOLE_SOCK_TCP,
        'options' => [
            'pid_file' => runtime_path() . 'swoole.pid',
            'log_file' => runtime_path() . 'swoole.log',
            'daemonize' => false,
            'worker_num' => swoole_cpu_num()/2,
            'task_worker_num' => 0,
            'enable_coroutine' => true,
            'task_enable_coroutine' => true,
            'max_request' => 1000,
            'heartbeat_check_interval' => 60,
            'heartbeat_idle_time' => 600,
            'open_http_protocol' => true,
            'open_websocket_protocol' => false,
            'package_max_length' => 20 * 1024 * 1024,
            'buffer_output_size' => 10 * 1024 * 1024,
        ],
    ],
    
    'events' => [
   
        'start' => [app\admin\service\TaskHandler::class, 'onStart'],
        'worker_start' => [app\admin\service\TaskHandler::class, 'onWorkerStart'],
        'task' => [app\admin\service\TaskHandler::class, 'onTask'],
        'finish' => [app\admin\service\TaskHandler::class, 'onFinish'],
        'worker_error' => [app\admin\service\TaskHandler::class, 'onWorkerError'],
         'Request'     => [app\admin\service\SwooleServer::class, 'onRequest'], // 添加这行
    ],
];