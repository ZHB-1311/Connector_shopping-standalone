<?php
namespace app\common\model\info;

use think\Model;

class CompanyLicense extends Model
{
    // 设置当前模型对应的完整数据表名称
    protected $table = 'sp_user_company_license';

    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    // 字段自动完成规则
    protected $schema = [
        'id'           => 'int',
        'user_id'      => 'int',
        'type'      => 'int',
        'corpname'     => 'string',
        'regcode'      => 'string',
        'license_image'=> 'string',
        'license_image1'=> 'string',
         'note'=>'text',
        'status'       => 'int',
        'create_time'  => 'datetime',
        'update_time'  => 'datetime',
        'seller_id'       => 'int',
    ];

    // 状态枚举
    const STATUS_PENDING = 0;
    const STATUS_APPROVED = 1;
    const STATUS_REJECTED = 2;

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? 0;
        $text = [
            self::STATUS_PENDING => '待审核',
            self::STATUS_APPROVED => '已通过',
            self::STATUS_REJECTED => '已拒绝'
        ];
        return $text[$status] ?? '未知状态';
    }
}