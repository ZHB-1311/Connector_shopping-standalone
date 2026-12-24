<?php
namespace app\common\model\info;

use think\Model;

class QuotationProduct extends Model
{
    // 设置表名
    // protected $table = 'quotation_product';

    // 自动时间戳
    protected $autoWriteTimestamp = false;

    // 定义字段类型
    protected $type = [
        'quantity' => 'integer',
        'unit_price' => 'float',
        'amount' => 'float',
        'sort_order' => 'integer'
    ];

    // 关联报价单
    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }
}
