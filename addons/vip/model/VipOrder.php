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
namespace addons\vip\model;

use app\common\model\BaseModel;

class VipOrder extends BaseModel
{
    public function card()
    {
        // bind:把卡表的卡名/有效天数映射为 card_name/duration,后台「会员记录」列表直接读这两个列
        return $this->hasOne(VipCard::class, 'id', 'card_id')->bind(['card_name' => 'title', 'duration' => 'valid_day']);
    }
}