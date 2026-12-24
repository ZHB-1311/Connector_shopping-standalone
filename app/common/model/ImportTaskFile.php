<?php


namespace app\common\model;


use think\Model;

class ImportTaskFile extends Model
{
    // 设置表名
    protected $name = 'import_task_file';

    // 自动时间戳
    protected $autoWriteTimestamp = 'timestamp';
    protected $createTime = 'created_time';
    protected $updateTime = 'updated_time';

    // 关联主任务
    public function task()
    {
        return $this->belongsTo(ImportTask::class, 'task_id', 'id');
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr(): string
    {
        $map = [
            ImportTask::FILE_STATUS_PENDING => '待上传',
            ImportTask::FILE_STATUS_UPLOADING => '上传中',
            ImportTask::FILE_STATUS_COMPLETED => '已完成',
            ImportTask::FILE_STATUS_FAILED => '已失败'
        ];
        return $map[$this->status] ?? '未知';
    }

    /**
     * 获取字段显示名称
     */
    public function getFieldNameTextAttr(): string
    {
        $map = [
            'logoimg' => '产品LOGO',
            'slider_image' => '轮播图',
            'epdf' => '工程PDF',
            'ppdf' => '产品PDF',
            'img2d' => '2D图纸',
            'img3d' => '3D模型',
            'sgsimg' => 'SGS证书',
            'comimg' => '质量承诺书'
        ];
        return $map[$this->field_name] ?? $this->field_name;
    }
}
