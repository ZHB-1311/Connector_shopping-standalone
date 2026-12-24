<?php

namespace app\common\model\system;

use app\common\model\BaseModel;
use app\common\model\seller\Seller;

class Supply extends BaseModel
{
    public function seller()
    {
        return $this->hasOne(Seller::class, 'id', 'seller_id')->visible(['id', 'name', 'shop_logo']);
    }

}


?>