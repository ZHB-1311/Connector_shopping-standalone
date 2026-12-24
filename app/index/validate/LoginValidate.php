<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
namespace app\index\validate;

use think\Validate;

class LoginValidate extends Validate
{
    protected $rule = [
        'phone|手机号' => 'require|mobile',
        'password|密码' => 'require|min:6|max:16',
        'code|验证码' => 'require|number',
        'username|用户名' => 'require|min:4|max:15',
        'email|邮箱' => 'require|email',
        'vcode|验证码' => 'require|number',
    ];

    protected $scene = [
        'sendSms' => ['phone'],
        'reg' => ['phone', 'password', 'code'],
        'login_1' => [ 'password'],
        'login_2' => ['phone', 'code'],
        'reg2'=>['username','email','password','vcode']
    ];




}