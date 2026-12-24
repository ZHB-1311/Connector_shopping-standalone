<?php
namespace app\common\model\info;

use think\Model;


class Quotation extends Model
{
    // 设置表名
    // protected $table = 'quotation';

    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    // 定义字段类型
    protected $type = [
        'tax_included' => 'boolean',
        'freight_included' => 'boolean',
        'status' => 'integer',
        'delivery_days' => 'integer',
        'total_amount' => 'float'
    ];

    // 关联产品明细
    public function products()
    {
        return $this->hasMany(QuotationProduct::class, 'quotation_id');
    }

    // 关联附件
    public function attachments()
    {
        return $this->hasMany(QuotationAttachment::class, 'quotation_id');
    }

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? 0;
        return $status === 1 ? '已提交' : '草稿';
    }
}