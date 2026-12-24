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
namespace addons\vip\validate;

use think\Validate;

class VipCardValidate extends Validate
{
    protected $rule = [
        'title|会员卡名' => 'require|max:155',
        'valid_day|有效期' => 'require|number',
        'price|价格' => 'require',
        'free_postage|是否包邮' => 'require',
        'discount|折扣' => 'require',
        'integral|积分赠送倍数' => 'require',
        'status|状态' => 'require'
    ];
}