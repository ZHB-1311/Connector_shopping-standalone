<?php
namespace app\common\model\info;

use think\Model;

class QuotationAttachment extends Model
{
    // 设置表名
  //  protected $table = 'quotation_attachment';

    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'upload_time';
    protected $updateTime = false;

    // 关联报价单
    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }
}
