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
namespace addons\integral\validate;

use think\Validate;

class IntegralGoodsValidate extends Validate
{
    protected $rule = [
        'name|商品标题' => 'require|max:150',
        'once_buy_limit|单次购买限制' => 'require|number',
        'is_show|是否上架' => 'require|number|in:1,2'
    ];
}