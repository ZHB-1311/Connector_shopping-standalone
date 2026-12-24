<?php
namespace app\common\listener;

use app\admin\service\ExportService;
use think\facade\Log;

class TaskHandler
{
    /**
     * 处理任务
     */
   public function handle($server, $taskId, $data)
{
    try {
        Log::info("开始处理异步任务", ['task' => $data]);
        
        if ($data['type'] === 'goods_export') {
            $service = new ExportService();
            
            // 在协程环境中执行
            if ($server->setting['task_enable_coroutine'] ?? false) {
                \Swoole\Coroutine::create(function() use ($service, $data) {
                    $service->doExecuteTask($data['taskId'], $data['goodsIds']);
                });
            } else {
                $service->doExecuteTask($data['taskId'], $data['goodsIds']);
            }
        }
        
        return true;
    } catch (\Throwable $e) {
        Log::error("任务处理失败", [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return false;
    }
}

    /**
     * 任务完成回调
     */
    public function finish($server, $taskId, $result)
    {
        Log::info("任务完成", [
            'taskId' => $taskId,
            'result' => $result
        ]);
    }
}