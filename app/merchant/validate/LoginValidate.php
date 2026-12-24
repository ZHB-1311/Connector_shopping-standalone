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
namespace app\merchant\validate;

use think\Validate;

class LoginValidate extends Validate
{
    protected $rule = [
        'username|登录名' => 'require',
        'password|密码' => 'require|max:32',
        'captcha|验证码' => 'require|number',
        'key|token' => 'require'
    ];


    // 短信登录验证规则
    protected $smsRule = [
        'phone|手机号' => 'require|mobile',
        'smsCode|短信验证码' => 'require|number|length:6',
        'captcha|图形验证码' => 'require|number',
        'key|token' => 'require'
    ];
    // 场景定义
    protected $scene = [
        'password' => ['username', 'password', 'captcha', 'key'],  // 密码登录
        'sms' => ['phone', 'smsCode', 'captcha', 'key'],           // 短信登录
        'sendSms' => ['phone', 'captcha', 'key']                  // 发送短信验证码
    ];

    /**
     * 手机号验证规则
     * @param $value
     * @return bool|string
     */
    protected function mobile($value)
    {
        $pattern = '/^1[3-9]\d{9}$/';
        if (!preg_match($pattern, $value)) {
            return '手机号格式不正确';
        }
        return true;
    }
}