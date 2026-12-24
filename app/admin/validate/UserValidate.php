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

class UserValidate extends Validate
{
    // 后台新增用户仅「昵称 / 用户名 / 密码 / 手机号」为必填，其余选填
    protected $rule = [
        'nickname|昵称' => 'require',
        'username|用户名' => 'require',
        'password|用户密码' => 'require',
        'phone|手机号' => 'require',
        'status|状态' => 'require',
    ];

    // 编辑时不校验密码；register_time 由后端兜底，不强制
    protected $scene = [
        'edit' => ['nickname', 'phone', 'status']
    ];
}