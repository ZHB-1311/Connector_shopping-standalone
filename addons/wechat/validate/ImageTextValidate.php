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
namespace addons\wechat\validate;

use think\Validate;

class ImageTextValidate extends Validate
{
    protected $rule = [
        'title|标题' => 'require|max:55',
        'pic|封面' => 'require',
        'content|内容' => 'require'
    ];
}