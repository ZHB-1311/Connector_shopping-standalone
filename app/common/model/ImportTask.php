<?php


namespace app\common\model;


use think\Model;
use think\model\concern\SoftDelete;

class ImportTask extends Model
{
    use SoftDelete;

    // 设置表名
    protected $name = 'import_task';

    // 自动时间戳
    protected $autoWriteTimestamp = 'timestamp';
    protected $createTime = 'created_time';
    protected $updateTime = 'updated_time';


    // JSON字段自动转换
    protected $json = ['pending_files', 'failed_files'];
    protected $jsonAssoc = true;

    // 任务状态常量
    const STATUS_PENDING = 0;
    const STATUS_PROCESSING = 1;
    const STATUS_COMPLETED = 2;
    const STATUS_FAILED = 3;

    // 文件状态常量
    const FILE_STATUS_PENDING = 0;
    const FILE_STATUS_UPLOADING = 1;
    const FILE_STATUS_COMPLETED = 2;
    const FILE_STATUS_FAILED = 3;

    /**
     * 关联文件列表
     */
    public function files()
    {
        return $this->hasMany(ImportTaskFile::class, 'task_id', 'id');
    }

    /**
     * 创建导入任务
     */
    public static function createTask(array $data): self
    {

        return self::create([
            'import_id'    => $data['import_id'] ?? uniqid(),
            'user_id'      => $data['user_id'] ?? 0,
            'task_name'    => $data['task_name'] ?? '商品导入-' . date('YmdHis'),
            'total_count'  => $data['total_count'] ?? 0,
            'created_count' => $data['created_count'] ?? 0,
            'updated_count' => $data['updated_count'] ?? 0,
            'status'       => self::STATUS_PENDING,
            'pending_files' => $data['pending_files'] ?? []
        ]);
    }

    /**
     * 更新任务进度
     */
    public function updateProgress(int $success, int $failed = 0): bool
    {
        $this->success_count += $success;
        $this->failed_count += $failed;
        return $this->save();
    }

    /**
     * 更新任务状态
     */
    public function updateStatus(int $status): bool
    {
        $this->status = $status;

        // 如果是完成状态，同步文件状态
        if ($status === self::STATUS_COMPLETED) {
            $this->files()->update(['status' => self::FILE_STATUS_COMPLETED]);
        }

        return $this->save();
    }

    /**
     * 添加待上传文件记录
     */
    public function addPendingFile(array $fileData): bool
    {
        $pendingFiles = $this->pending_files ?: [];
        $pendingFiles[] = $fileData;

        // 同时写入关联表
        ImportTaskFile::create([
            'task_id'      => $this->id,
            'import_id'    => $this->import_id,
            'goods_id'     => $fileData['goods_id'],
            'sku'          => $fileData['sku'],
            'field_name'   => $fileData['field_name'],
            'original_url' => $fileData['original_url'],
            'is_required' => $fileData['required'] ? 1 : 0,
            'status'      => self::FILE_STATUS_PENDING
        ]);

        return $this->save(['pending_files' => $pendingFiles]);
    }

    /**
     * 更新文件状态
     */
    public function updateFileStatus(string $field, int $status, string $fileUrl = ''): bool
    {
        // 更新主任务JSON字段
        $pendingFiles = $this->pending_files;
        foreach ($pendingFiles as &$file) {
            if ($file['field_name'] === $field) {
                $file['status'] = $status;
                if ($fileUrl) {
                    $file['file_url'] = $fileUrl;
                }
                break;
            }
        }

        // 更新关联表记录
        $this->files()
            ->where('field_name', $field)
            ->update([
                'status' => $status,
                'file_path' => $fileUrl ? ltrim(parse_url($fileUrl, PHP_URL_PATH), '/') : '',
                'file_url' => $fileUrl
            ]);

        return $this->save(['pending_files' => $pendingFiles]);
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr(): string
    {
        $map = [
            self::STATUS_PENDING => '待处理',
            self::STATUS_PROCESSING => '处理中',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_FAILED => '已失败'
        ];
        return $map[$this->status] ?? '未知';
    }
}