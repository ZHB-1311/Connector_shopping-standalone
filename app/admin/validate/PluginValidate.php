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

namespace app\admin\validate;

use think\Validate;

class PluginValidate extends Validate
{
    protected $rule = [
        // 插件标识只允许「小写字母开头 + 小写字母/数字/下划线」，防止名字被拼进 PHP 模板造成代码注入
        'name|插件标识' => 'require|max:30|alphaDash|regex:/^[a-z][a-z0-9_]{1,29}$/',
        'title|插件名称' => 'require|max:155',
        'author|作者名称' => 'require',
        'home_page|插件首页' => 'require',
        'version|版本' => 'require'
    ];
}