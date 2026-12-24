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

class GoodsRuleValues extends BaseModel
{
    protected $table = 'sp_goods_rule_option';
    protected $autoWriteTimestamp = false;

    // 定义关联
    public function ruleItem()
    {
        return $this->belongsTo(GoodsRuleItem::class, 'rule_item_id', 'id');
    }

    public function ruleTpl()
    {
        return $this->belongsTo(GoodsRuleTpl::class, 'rule_tpl_id', 'id');
    }
}
