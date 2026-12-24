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
namespace addons\coupon\model;

use app\common\model\BaseModel;
use app\common\model\seller\Seller;

class CouponReceiveLog extends BaseModel
{
    public function coupon()
    {
        return $this->hasOne(Coupon::class, 'id', 'coupon_id');
    }

    public function sellerInfo()
    {
        return $this->hasOne(Seller::class, 'id', 'seller_id')->visible(['id', 'name']);
    }
}