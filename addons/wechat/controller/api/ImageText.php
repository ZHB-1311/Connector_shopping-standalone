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
namespace addons\wechat\controller\api;

use addons\wechat\model\WechatImageText;

class ImageText
{
    /**
     * 获取图文信息
     */
    public function index()
    {
        return json((new WechatImageText())->findOne(['id' => input('param.id')]));
    }
}