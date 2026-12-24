<?php
// +----------------------------------------------------------------------
// | 应用设置
// +----------------------------------------------------------------------

return [
    // 应用地址
    'app_host'         => env('app.host', ''),
    // 应用的命名空间
    'app_namespace'    => '',
    // 是否启用路由
    'with_route'       => true,
    // 默认应用
    'default_app'      => 'index',
    // 默认时区
    'default_timezone' => 'Asia/Shanghai',

    // 应用映射（自动多应用模式有效）
    'app_map'          => [],
    // 域名绑定（自动多应用模式有效）
    'domain_bind'      => [],
    // 禁止URL访问的应用列表（自动多应用模式有效）
    'deny_app_list'    => [],

    // 异常页面的模板文件
    'exception_tmpl'   => app()->getThinkPath() . 'tpl/think_exception.tpl',

    // 错误显示信息,非调试模式有效
    'error_message'    => '页面错误！请稍后再试～',
    // 显示错误信息
    'show_error_msg'   =>true,
   
    
    // 开启应用快速访问
    'app_express'      => true,
    
    // 设置默认应用为 index
    'default_app'      => 'index',
    
    // URL伪静态后缀
    'url_html_suffix'  => 'html',
    
    // 是否开启路由
    'with_route'       => true,
    
    // 默认的空控制器名
    'empty_controller' => 'Error',
    
    // 默认的空操作名
    'empty_action'     => '_empty',

    // 错误级别：排除 E_WARNING / E_NOTICE，避免 PHP 8 下未定义数组键等导致 500
    'error_reporting'  => E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED,

    // 默认返回类型：后台纯 API，控制器返回数组时自动转 JSON
    'default_return_type' => 'json',
  
    
];
