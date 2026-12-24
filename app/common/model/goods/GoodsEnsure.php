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

class GoodsEnsure extends BaseModel
{
    // 注：原 used() 关联（sp_goods_ensure_relation）已并入 sp_goods.ensure_ids，
    // 需要统计使用量时请用 Db::name('goods')->whereRaw("? MEMBER OF (ensure_ids->'$[*]')", [$id])->count()

    public function sellerInfo()
    {
        return $this->hasOne(Seller::class, 'id', 'seller_id')->visible(['id', 'name']);
    }
}