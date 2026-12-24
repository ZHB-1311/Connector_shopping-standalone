<?php

return [
    // 默认使用的数据库连接配置
    'default'         => env('database.driver', 'mysql'),

    // 自定义时间查询规则
    'time_query_rule' => [],

    // 自动写入时间戳字段
    // true为自动识别类型 false关闭
    // 字符串则明确指定时间字段类型 支持 int timestamp datetime date
    'auto_timestamp'  => true,

    // 时间字段取出后的默认时间格式
    'datetime_format' => 'Y-m-d H:i:s',

    // 时间字段配置 配置格式：create_time,update_time
    'datetime_field'  => '',

    // 数据库连接配置信息
    'connections'     => [
        'mysql' => [
            // 数据库类型
            'type'            => env('database.type', 'mysql'),
            // 服务器地址
            'hostname'        => env('database.hostname', '127.0.0.1'),
            // 数据库名
            'database'        => env('database.database', ''),
            // 用户名
            'username'        => env('database.username', 'root'),
            // 密码
            'password'        => env('database.password', ''),
            // 端口
            'hostport'        => env('database.hostport', '3306'),
            // 数据库连接参数
            // new 库是 MySQL 8，默认 sql_mode 含 STRICT_TRANS_TABLES，而遗留代码里有大量
            // 「只插部分列」的 INSERT（例：SellerService::addQSeller / importSellerConfirm 往
            // sp_seller 插数据时缺 web/tel/fax/qq/email/ys/cdate/shop_pic/brand_id/brand_id_name/
            // cate_id_name 共 11 个「NOT NULL 且无默认值」的列），在严格模式下会直接
            // ERROR 1364（Field 'xxx' doesn't have a default value）；test 老库（nshop）是非严格模式，
            // 缺列用隐式默认值，所以同一功能在老站正常、在新站报错。
            // 这里把连接的 sql_mode 对齐老库，一次覆盖全部同类问题（不动表结构、不改 MySQL 服务配置）。
            'params'          => [
                \PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='NO_ENGINE_SUBSTITUTION'",
            ],
            // 数据库编码默认采用utf8
            'charset'         => env('database.charset', 'utf8'),
            // 数据库表前缀
            'prefix'          => env('database.prefix', ''),

            // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
            'deploy'          => 0,
            // 数据库读写是否分离 主从式有效
            'rw_separate'     => false,
            // 读写分离后 主服务器数量
            'master_num'      => 1,
            // 指定从服务器序号
            'slave_no'        => '',
            // 是否严格检查字段是否存在
            'fields_strict'   => true,
            // 是否需要断线重连
            'break_reconnect' => false,
            // 监听SQL：Zipkin 开启时强制打开（生产 APP_DEBUG=false 会关掉它，SQL 子 span 就收不到）。
            // CLI（命令行脚本/控制台）不打开，避免批量任务把每条 SQL 写进日志。
            'trigger_sql'     => (PHP_SAPI !== 'cli' && env('zipkin.endpoint')) ? true : env('app_debug', true),
            // 开启字段缓存
            'fields_cache'    => true,
             'break_reconnect' => true, // 开启断线重连
        ],
        
 

        // 更多的数据库配置信息
    ],
];
