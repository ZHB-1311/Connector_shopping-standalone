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

namespace app\common\model\system;

use app\common\model\BaseModel;

class WebsiteSlider extends BaseModel
{
    protected $name = 'website_block';

    protected $globalScope = ['blockType'];

    public function scopeBlockType($query)
    {
        $query->where('block_type', 'slider');
    }
}
