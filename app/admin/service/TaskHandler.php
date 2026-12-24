<?php

namespace app\admin\service;

use think\facade\App;
use think\facade\Log;

class TaskHandler
{
    public function onStart(Server $server)
    {
        Log::info('Swoole server started', [
            'master_pid' => $server->master_pid,
            'manager_pid' => $server->manager_pid
        ]);
        
        // 设置进程名称
        if (function_exists('swoole_set_process_name')) {
            swoole_set_process_name('swoole_master');
        }
    }

    public function onWorkerStart(Server $server, int $workerId)
    {
        try {
            // 设置进程名称
            if (function_exists('swoole_set_process_name')) {
                $processName = $workerId < $server->setting['worker_num'] 
                    ? "swoole_worker_{$workerId}" 
                    : "swoole_task_{$workerId}";
                swoole_set_process_name($processName);
            }
            
            // 清理OPCache
            if (function_exists('opcache_reset')) {
                opcache_reset();
            }
            
            // 只有非Task Worker才需要初始化框架
            if ($workerId < $server->setting['worker_num']) {
                // 初始化ThinkPHP应用
                App::initialize();
                
                Log::info("Worker #{$workerId} started", [
                    'type' => 'worker',
                    'pid' => posix_getpid()
                ]);
            } else {
                Log::info("Task Worker #{$workerId} started", [
                    'type' => 'task_worker',
                    'pid' => posix_getpid()
                ]);
            }
        } catch (\Throwable $e) {
            Log::error("Worker start failed: " . $e->getMessage(), [
                'worker_id' => $workerId,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function onTask(Server $server, $taskId, $workerId, $data)
    {
        $startTime = microtime(true);
        
        try {
            Log::info("Task received", [
                'task_id' => $taskId,
                'worker_id' => $workerId,
                'data' => $data
            ]);
            
            if (!isset($data['type'])) {
                throw new \InvalidArgumentException('Task type is required');
            }
            
            $result = null;
            
            switch ($data['type']) {
                case 'goods_export':
                    $exportService = new ExportService();
                    $result = $exportService->doExecuteTask($data['taskId'], $data['goodsIds']);
                    break;
                    
                // 可以添加其他任务类型处理
                default:
                    throw new \InvalidArgumentException("Unknown task type: {$data['type']}");
            }
            
            $duration = round(microtime(true) - $startTime, 3);
            
            Log::info("Task completed", [
                'task_id' => $taskId,
                'type' => $data['type'],
                'duration' => $duration,
                'result' => $result
            ]);
            
            return [
                'status' => 'completed',
                'task_id' => $taskId,
                'type' => $data['type'],
                'duration' => $duration,
                'result' => $result
            ];
            
        } catch (\Throwable $e) {
            $duration = round(microtime(true) - $startTime, 3);
            
            Log::error("Task failed", [
                'task_id' => $taskId,
                'type' => $data['type'] ?? 'unknown',
                'duration' => $duration,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'status' => 'failed',
                'task_id' => $taskId,
                'error' => $e->getMessage()
            ];
        }
    }

    public function onFinish(Server $server, $taskId, $data)
    {
        Log::info("Task finished callback", [
            'task_id' => $taskId,
            'data' => $data
        ]);
    }

    public function onWorkerError(Server $server, $workerId, $workerPid, $exitCode)
    {
        Log::error("Worker error occurred", [
            'worker_id' => $workerId,
            'worker_pid' => $workerPid,
            'exit_code' => $exitCode
        ]);
    }
}