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

namespace app\common\model\goods;

use app\common\model\BaseModel;
use app\common\model\seller\Seller;

class Goods extends BaseModel
{
    public function cate()
    {
        return $this->hasOne(GoodsCate::class, 'id', 'cate_id');
    }

    public function seller()
    {
        return $this->hasOne(Seller::class, 'id', 'seller_id')->visible(['id', 'name', 'shop_logo']);
    }
    
    
    
}

