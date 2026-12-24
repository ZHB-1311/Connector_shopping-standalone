<?php
namespace app\admin\controller\goods;

use think\facade\Request;
use think\Response;
use app\admin\service\ImportService;
use think\facade\Filesystem;
use app\common\model\goods\Goods;
use app\common\model\ImportTask;


class Import
{
    protected $service;
    protected $validate;

    public function __construct(ImportService $service)
    {
        $this->service = $service;

    }

    /**
     * 上传Excel文件
     * @return Response
     */
    public function uploadExcel()
    {
        try {
            // 验证参数


            $file = Request::file('file');
            $userId = Request::middleware('user_id', 0);
            $type = trim((string)Request::post('type', 'product'));

            // 保存临时文件
            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);

            // 按用户选择模板类型分派：type=szlcsc 走模板二，否则(默认 product)走模板一
            $result = $this->service->processExcelImportAuto($filePath, $userId, $type);

            return json([
                'code' => 0,
                'msg' => 'Excel解析成功',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return json([
                'code' => 500,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 上传关联文件
     * @return Response
     */

    public function uploadFiles()
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                throw new Exception('请选择上传文件');
            }

            $importId = Request::post('import_id');
            $field = Request::post('field');
            $goodsId = Request::post('goods_id', 0);
            $originalUrl = Request::post('original_url', '');

            // 简单参数验证
            if (empty($field) || $goodsId <= 0) {
                throw new Exception('参数不完整');
            }

            // 处理非HTTP路径（如直接上传本地文件）
            if (!str_starts_with($originalUrl, 'http')) {
                $savePath = 'goods/' . date('Ym');
                $filename = Filesystem::disk('public')->putFile($savePath, $file);
                $fileUrl = '/storage/' . $filename;

                // 手动构建结果数组，模拟uploadFile的返回结构
                $result = [
                    'field_name' => $field,
                    'file_url' => $fileUrl,
                    'goods_id' => $goodsId
                ];

//                add_watermark($filename, [
//                    'watermark_text' => '版权所有 © 2023',
//                    'text_color' => '#FF0000',
//                    'position' => 'bottom-right',
//                    'text_size' => 40
//                ]);


                add_watermark($filename, [
                    'watermark_type' => 'image',
                    'watermark_image' =>  app()->getRootPath().'/public/statics/home/default/image/logo.png',
                    'position' => 'center',
                    'opacity' => 50
                ]);

                // 更新商品信息
                $goods = Goods::find($goodsId);
                if (!$goods) {
                    throw new Exception('商品不存在');
                }

                if ($field === 'slider_image') {
                    // 处理轮播图
                    $currentImages = json_decode($goods->slider_image, true) ?: [];
                    $currentImages[] = $fileUrl;
                    $goods->slider_image = json_encode(array_unique($currentImages));
                } else {
                    $goods->$field = $fileUrl;
                }

                if (!$goods->save()) {
                    throw new Exception('商品信息更新失败');
                }

                return json([
                    'code' => 0,
                    'msg' => '文件上传成功',
                    'data' => $result
                ]);
            }

            // HTTP文件走正常流程
            if (empty($importId)) {
                throw new Exception('导入ID不能为空');
            }

            $result = $this->service->uploadFile(
                $file,
                $importId,
                $field,
                $goodsId,
                $originalUrl
            );

            return json([
                'code' => 0,
                'msg' => '文件上传成功',
                'data' => $result
            ]);

        } catch (\Exception $e) {



            return json([
                'code' => -1,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }
    /**
     * 完成导入
     * @return Response
     */
    public function confirmImport()
    {
        try {
            $importId = Request::post('import_id');
            $userId = Request::middleware('user_id', 0);

            $result = $this->service->completeImport($importId);

            return json([
                'code' => 0,
                'msg' => '导入完成',
                'data' => [
                    'import_id' => $result['import_id'],
                    'success_count' => $result['success_count'],
                    'created_count' => $result['created_count'],
                    'updated_count' => $result['updated_count'],
                    'pending_files' => $result['pending_files'],
                    'task_id' => $result['task_id']
                ]
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 500,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }



    /**
     * 上传文件夹
     * @return Response
     */

    /**
     * 上传文件夹 - 修复版本
     */
    public function uploadFolder()
    {
        $file = request()->file('file');
        if (!$file) {
            return json(['code' => -17, 'msg' => '请上传文件']);
        }

        try {
            $userId = Request::middleware('user_id', 0);
            $batchSize = Request::post('batch_size', 20);

            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);

            // 调用服务处理文件夹导入
            $result = $this->service->processFolderImport($filePath, $userId, $batchSize);

            return json([
                'code' => 0,
                'msg' => '文件夹处理任务已开始',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            error_log("上传文件夹失败: " . $e->getMessage());
            return json([
                'code' => -12,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }
    /**
     * 异步处理文件夹
     */
    protected function processFolderAsync(string $filePath, int $userId, string $importId, int $batchSize)
    {
        // 使用 register_shutdown_function 在请求结束后执行
        register_shutdown_function(function() use ($filePath, $userId, $importId, $batchSize) {
            try {
                // 重新设置执行时间和内存限制
                set_time_limit(0);
                ini_set('memory_limit', '512M');

                // 处理导入
                $importService = new ImportService();
                $result = $importService->processFolderImport($filePath, $userId, $batchSize);

                // 更新任务状态
                $task = ImportTask::where('import_id', $importId)->find();
                if ($task) {
                    $task->updateStatus(ImportTask::STATUS_COMPLETED);
                    $task->success_count = $result['success_count'];
                    $task->failed_count = $result['failed_count'];
                    $task->pending_files = $result['pending_files'];
                    $task->save();
                }

            } catch (\Exception $e) {
                error_log("异步处理失败: " . $e->getMessage());
                // 更新任务状态为失败
                $task = ImportTask::where('import_id', $importId)->find();
                if ($task) {
                    $task->updateStatus(ImportTask::STATUS_FAILED);
                    $task->save();
                }
            } finally {
                // 清理临时文件
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
        });
    }

    /**
     * 获取导入进度
     * @param string $importId 导入ID
     * @return array
     */
    public function getImportProgress(string $importId): array
    {
        $task = ImportTask::where('import_id', $importId)->find();
        if (!$task) {
            return ['status' => 'error', 'message' => '任务不存在'];
        }

        return [
            'status' => $task->status,
            'progress' => $task->getProgressPercentage(),
            'processed' => $task->success_count,
            'total' => $task->total_count,
            'details' => $task->pending_files
        ];
    }
    /**
     * 获取文件夹导入进度
     * @return Response
     */
    public function getFolderProgress()
    {
        try {
            $importId = Request::get('import_id');
            if (empty($importId)) {
                return json([
                    'code' => -1,
                    'msg' => '导入ID不能为空',
                    'data' => null
                ]);
            }

            error_log("收到进度查询请求，importId: {$importId}");

            // 直接从服务层获取进度信息
            $progressData = $this->service->getFolderImportProgress($importId);

            if ($progressData['status'] === 'error') {
                return json([
                    'code' => -1,
                    'msg' => $progressData['message'],
                    'data' => null
                ]);
            }

            error_log("返回进度数据 - 状态: {$progressData['status']}, 进度: {$progressData['progress']}%");

            return json([
                'code' => 0,
                'msg' => '获取进度成功',
                'data' => $progressData
            ]);

        } catch (\Exception $e) {
            error_log("进度查询异常: " . $e->getMessage());
            return json([
                'code' => -1,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }

    /**
     * 生成进度消息
     */
    protected function getProgressMessage(ImportTask $task): string
    {
        $processed = $task->success_count + $task->failed_count;
        $total = $task->total_count;

        if ($task->status == ImportTask::STATUS_COMPLETED) {
            return "处理完成！成功：{$task->success_count}，失败：{$task->failed_count}";
        } elseif ($task->status == ImportTask::STATUS_PROCESSING) {
            return "正在处理... ({$processed}/{$total}) - 成功: {$task->success_count}, 失败: {$task->failed_count}";
        } else {
            return "等待开始...";
        }
    }



}