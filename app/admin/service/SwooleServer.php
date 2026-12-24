<?php

namespace app\admin\service;

use Swoole\Http\Server;
use think\facade\Config;
use think\facade\Log;
use think\facade\Filesystem; // 添加这行
use app\admin\service\ImportService; // 添加这行
use think\facade\Db; // 添加这行
use app\common\model\ImportTask; // 添加这行



class SwooleServer
{
    protected static $instance;
    protected $server;
    protected $config;

    public static function getInstance(array $config = [])
    {
        if (!self::$instance) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    private function __construct(array $config = [])
    {
        // 加载配置
        $this->loadConfig($config);
        
        // 创建服务器实例
        $this->createServer();
        
        // 注册事件回调
        $this->registerEvents();
    }

    protected function loadConfig(array $config)
    {
        // 合并默认配置、文件配置和传入配置
        $defaultConfig = [
            'host' => '0.0.0.0',
            'port' => 9501,
            'mode' => SWOOLE_PROCESS,
            'sock_type' => SWOOLE_SOCK_TCP,
            'options' => [
                'worker_num' => swoole_cpu_num(),
                'task_worker_num' => 4,
                'daemonize' => false,
                'log_file' => runtime_path() . 'swoole.log',
            ]
        ];

        $fileConfig = Config::get('swoole.server', []);
        
        $this->config = array_replace_recursive(
            $defaultConfig,
            $fileConfig,
            $config
        );
    }

public function getServer()
{
    if (!$this->server) {
        $this->createServer();
    }
    return $this->server;
}

protected function createServer()
{
    $this->server = new \Swoole\Http\Server(
        $this->config['host'],
        $this->config['port']
    );
    
    $this->server->set([
        'task_worker_num' => 4,
        'daemonize' => false,
        'log_file' => $this->config['options']['log_file'],
        
        // === 关键修改：添加进程管理配置 ===
        'max_request' => 100,           // 每个worker处理100个请求后重启
        'task_max_request' => 10,       // 每个task worker处理10个任务后重启
        'max_wait_time' => 60,          // 进程退出最大等待时间
        'reload_async' => true,         // 异步安全重启
        
        'upload_max_filesize' => 100 * 1024 * 1024,
        'package_max_length' => 100 * 1024 * 1024,
        'upload_tmp_dir' => runtime_path() . 'temp/',
        'document_root' => public_path(),
        'enable_static_handler' => true,
        
        // === 新增：防止内存泄漏 ===
        'task_enable_coroutine' => false, // 关闭任务协程，避免协程上下文污染
    ]);
}
 protected function registerEvents()
{
    // 使用标准事件名（注意大小写）
    $events = [
        'Start' => [$this, 'onStart'],
        'WorkerStart' => [$this, 'onWorkerStart'],
        'Request' => [$this, 'onRequest'], // 关键修改：首字母大写
        'Task' => [$this, 'onTask'],
        'Finish' => [$this, 'onFinish'],
        'WorkerError' => [$this, 'onWorkerError']
    ];

    foreach ($events as $event => $callback) {
        $this->server->on($event, $callback);
    }
}

    
    
     private function createThinkRequest($swooleRequest)
    {
        $_SERVER = array_change_key_case($swooleRequest->server, CASE_UPPER);
        $_GET = $swooleRequest->get ?? [];
        $_POST = $swooleRequest->post ?? [];
        $_COOKIE = $swooleRequest->cookie ?? [];
        $_FILES = $swooleRequest->files ?? [];
        
        return \think\Request::create(
            $swooleRequest->server['request_uri'],
            $swooleRequest->server['request_method'],
            array_merge($_GET, $_POST)
        );
    }

    private function handleHttpRequest($request)
    {
        $app = new \think\App();
        $app->initialize();
        
        // 手动绑定Swoole实例
        $app->bind('swoole.server', $this->server);
        
        return $app->http->run($request);
    }

    private function sendResponse($swooleResponse, $thinkResponse)
    {
        // 设置HTTP状态码
        $swooleResponse->status($thinkResponse->getCode());
        
        // 设置响应头
        foreach ($thinkResponse->getHeader() as $name => $value) {
            $swooleResponse->header($name, $value);
        }
        
        // 发送响应内容
        $swooleResponse->end($thinkResponse->getContent());
    }
    
    
 public function onRequest($request, $response)
{
    try {
        $path = $request->server['request_uri'];
        $method = $request->server['request_method'];
        
        
         
        
        // 调试日志（重要）
        file_put_contents(
            runtime_path() . 'swoole_r.log',
            date('Y-m-d H:i:s')." {$method} {$path}\n",
            FILE_APPEND
        );

        // 处理导出请求
        if (strpos($path, '/admin/goods/exportExcel') !== false) {
            return $this->handleExport($request, $response);
        }

        // 处理进度查询
        if (strpos($path, '/admin/goods/getExportProgress') !== false) {
            return $this->handleProgress($request, $response);
        }
 
   // 处理文件夹导入请求
     if (strpos($path, '/admin/import/uploadFolder') !== false) {
            return $this->handleFolderUpload($request, $response);
        }
        
        // 处理文件夹进度查询
        if (strpos($path, '/admin/import/getFolderProgress') !== false) {
            return $this->handleFolderProgress($request, $response);
        }
    

        // 默认响应
        $response->header('Content-Type', 'text/plain');
        $response->end('Swoole HTTP Server');

    } catch (\Throwable $e) {
        $response->status(500);
        $response->end('Server Error: '.$e->getMessage());
          file_put_contents(
             runtime_path() . 'swoole_r.log',
            date('Y-m-d H:i:s')."666",
            FILE_APPEND
        );
    }
}

private function handleExport($request, $response)
{
    // 解析查询参数
   // 根据请求方法获取参数
    $params = strtoupper($request->server['request_method']) === 'POST' 
        ? $request->post 
        : $request->get;
    
    // 兼容JSON请求
    if (empty($params) && 
        strpos($request->header['content-type'] ?? '', 'application/json') !== false) {
        $params = json_decode($request->rawContent(), true) ?? [];
    }

    // 终极调试（生产环境应移除）
    error_log(print_r([
        'headers' => $request->header,
        'params' => $params,
        'raw' => $request->rawContent()
    ], true));

    if (empty($params['id'])) {
        $response->header('Content-Type', 'application/json');
        $response->status(400);
        $response->end(json_encode([
            'code' => 400,
            'msg' => '参数错误',
            'required' => 'id',
            'received' => $params
        ]));
        return;
    }

    // 执行导出
    $exportService = new ExportService();
    $taskId = $exportService->createTask($params['id']);
    
    // 投递异步任务（关键修改）
    if ($this->server->task([
        'type' => 'goods_export',
        'taskId' => $taskId,
        'goodsIds' => $params['id']
    ]) === false) {
        $response->status(500);
        $response->end(json_encode(['code'=>500, 'msg'=>'任务投递失败']));
        return;
    }

    // 返回响应
    $response->header('Content-Type', 'application/json');
    $response->end(json_encode([
        'code' => 200,
        'msg' => '导出任务已开始',
        'data' => ['task_id' => $taskId]
    ]));
}


private function handleProgress($request, $response)
{
    try {
        // 获取任务ID参数
      
        
        
         $params = strtoupper($request->server['request_method']) === 'POST' 
        ? $request->post 
        : $request->get;
    
    // 兼容JSON请求
    if (empty($params) && 
        strpos($request->header['content-type'] ?? '', 'application/json') !== false) {
        $params = json_decode($request->rawContent(), true) ?? [];
    }
  $taskId = $params['task_id'] ?? null;
        
        
        if (empty($taskId)) {
            $response->status(400);
            $response->end(json_encode([
                'code' => 400,
                'msg' => '缺少任务ID参数'
            ]));
            return;
        }

        // 获取导出服务实例
        $exportService = new ExportService();
        $status = $exportService->getTaskStatus($taskId);

        // 返回进度信息
        $response->header('Content-Type', 'application/json');
        $response->end(json_encode([
            'code' => 200,
            'data' => $status
        ]));
        
    } catch (\Throwable $e) {
        $response->status(500);
        $response->end(json_encode([
            'code' => 500,
            'msg' => '获取进度失败',
            'error' => $e->getMessage()
        ]));
    }
}


// === 新增方法：处理文件夹上传 ===
private function handleFolderUpload($request, $response)
{
    try {
        // 解析参数
        $userId = $request->post['user_id'] ?? 1;
        $batchSize = $request->post['batch_size'] ?? 10;
        
        // 获取上传的文件
        $file = $request->files['file'] ?? null;
        if (!$file) {
            $response->status(400);
            $response->end(json_encode(['code' => 400, 'msg' => '请上传文件']));
            return;
        }
        
        // === 关键修改：只在这里生成 import_id 和创建任务 ===
        $importId = uniqid();
        
        // 创建临时目录
        $tempDir = runtime_path() . 'temp/';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // 保存文件到临时目录
        $filename = $importId . '_' . ($file['name'] ?? 'file.zip');
        $filePath = $tempDir . $filename;
        
        // 移动上传的文件
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new \Exception('文件保存失败');
        }
        
        // === 关键修改：只在这里创建任务 ===
        $task = ImportTask::createTask([
            'user_id' => $userId,
            'task_name' => '文件夹导入-' . date('YmdHis'),
            'import_id' => $importId,
            'pending_files' => [], // 初始为空数组
            'total_count' => 0,
            'success_count' => 0,
            'failed_count' => 0,
            'created_count' => 0,
            'updated_count' => 0,
            'status' => ImportTask::STATUS_PROCESSING // 立即设置为处理中
        ]);
        
        // 投递异步任务
        $taskData = [
            'type' => 'folder_import',
            'file_path' => $filePath,
            'user_id' => $userId,
            'batch_size' => $batchSize,
            'import_id' => $importId,
            'task_id' => $task->id // 传递任务ID，确保后续更新的是同一个任务
        ];
        
        $taskId = $this->server->task($taskData);
        
        if ($taskId === false) {
            @unlink($filePath); // 清理临时文件
            $response->status(500);
            $response->end(json_encode(['code' => 500, 'msg' => '任务投递失败']));
            return;
        }
        
        // 返回格式和你原有流程保持一致
        $response->header('Content-Type', 'application/json');
        $response->end(json_encode([
            'code' => 0,
            'msg' => '文件夹处理任务已开始',
            'data' => [
                'import_id' => $importId,
                'task_id' => $task->id, // 返回任务ID
                'status' => 'processing',
                'progress' => 0,
                'processed' => 0,
                'total' => 0,
                'success_count' => 0,
                'failed_count' => 0
            ]
        ]));
        
    } catch (\Throwable $e) {
        $response->status(500);
        $response->end(json_encode([
            'code' => -1,
            'msg' => $e->getMessage(),
            'data' => null
        ]));
    }
}
// 修改进度查询方法，直接调用原有的 ImportService
private function handleFolderProgress($request, $response)
{
    try {
        $importId = $request->get['import_id'] ?? null;
        
        if (empty($importId)) {
            $response->status(400);
            $response->end(json_encode(['code' => -1, 'msg' => '导入ID不能为空']));
            return;
        }
        
        // 直接查询数据库获取实时进度
        $task = \app\common\model\ImportTask::where('import_id', $importId)->find();
        
        if (!$task) {
            $response->header('Content-Type', 'application/json');
            $response->end(json_encode([
                'code' => -1,
                'msg' => '任务不存在',
                'data' => null
            ]));
            return;
        }
        
        // 构建进度数据
        $processed = $task->success_count + $task->failed_count;
        $total = $task->total_count;
        $progress = $total > 0 ? round(($processed / $total) * 100) : 0;
        
        $statusMap = [
            \app\common\model\ImportTask::STATUS_PENDING => 'pending',
            \app\common\model\ImportTask::STATUS_PROCESSING => 'processing',
            \app\common\model\ImportTask::STATUS_COMPLETED => 'completed',
            \app\common\model\ImportTask::STATUS_FAILED => 'failed'
        ];
        
        $status = $statusMap[$task->status] ?? 'unknown';
        
        // 生成实时进度消息
        $message = "等待开始...";
        if ($task->status == \app\common\model\ImportTask::STATUS_COMPLETED) {
            $message = "处理完成！成功：{$task->success_count}，失败：{$task->failed_count}";
        } elseif ($task->status == \app\common\model\ImportTask::STATUS_PROCESSING) {
            $message = "正在处理... ({$processed}/{$total}) - 成功: {$task->success_count}, 失败: {$task->failed_count}";
        }
        
        $progressData = [
            'status' => $status,
            'message' => $message,
            'progress' => $progress,
            'processed' => $processed,
            'total' => $total,
            'success_count' => $task->success_count,
            'failed_count' => $task->failed_count,
            'pending_files' => $task->pending_files ?: []
        ];
        
        $response->header('Content-Type', 'application/json');
        $response->end(json_encode([
            'code' => 0,
            'msg' => '获取进度成功',
            'data' => $progressData
        ]));
        
    } catch (\Throwable $e) {
        $response->status(500);
        $response->end(json_encode([
            'code' => -1,
            'msg' => $e->getMessage(),
            'data' => null
        ]));
    }
}
// 新增方法：构建进度数据
private function buildProgressData(ImportTask $task): array
{
    $processed = $task->success_count + $task->failed_count;
    $total = $task->total_count;
    $progress = $total > 0 ? round(($processed / $total) * 100) : 0;
    
    $statusMap = [
        ImportTask::STATUS_PENDING => 'pending',
        ImportTask::STATUS_PROCESSING => 'processing', 
        ImportTask::STATUS_COMPLETED => 'completed',
        ImportTask::STATUS_FAILED => 'failed'
    ];
    
    $status = $statusMap[$task->status] ?? 'unknown';
    
    $message = $this->getProgressMessage($task);
    
    return [
        'status' => $status,
        'message' => $message,
        'progress' => $progress,
        'processed' => $processed,
        'total' => $total,
        'success_count' => $task->success_count,
        'failed_count' => $task->failed_count,
        'pending_files' => $task->pending_files ?: []
    ];
}

// 新增方法：生成进度消息
private function getProgressMessage(ImportTask $task): string
{
    $processed = $task->success_count + $task->failed_count;
    $total = $task->total_count;
    
    switch ($task->status) {
        case ImportTask::STATUS_COMPLETED:
            return "处理完成！成功：{$task->success_count}，失败：{$task->failed_count}";
        case ImportTask::STATUS_PROCESSING:
            $progress = $total > 0 ? round(($processed / $total) * 100) : 0;
            return "正在处理... ({$processed}/{$total}) - 进度: {$progress}% - 成功: {$task->success_count}, 失败: {$task->failed_count}";
        case ImportTask::STATUS_FAILED:
            return "处理失败！成功：{$task->success_count}，失败：{$task->failed_count}";
        case ImportTask::STATUS_PENDING:
        default:
            return "等待开始...";
    }
}
protected function processFolderImportInTask($data)
{
    $filePath = $data['file_path'] ?? '';
    $userId = $data['user_id'] ?? 1;
    $batchSize = $data['batch_size'] ?? 10;
    
    if (!file_exists($filePath)) {
        throw new \Exception("文件不存在: {$filePath}");
    }
    
    try {
        // 这里可以直接调用 ImportService 的方法，但跳过构造函数问题
        // 或者在这里实现文件夹导入的核心逻辑
        
        Log::info("开始处理文件夹导入", [
            'file_path' => $filePath,
            'user_id' => $userId,
            'batch_size' => $batchSize
        ]);
        
        // 模拟处理过程
        sleep(2); // 模拟处理时间
        
        Log::info("文件夹导入处理完成", [
            'file_path' => $filePath
        ]);
        
    } finally {
        // 清理临时文件
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }
}
    
     // 添加以下事件处理方法
    public function onStart(Server $server)
    {
        Log::info("Swoole server started", [
            'master_pid' => $server->master_pid,
            'manager_pid' => $server->manager_pid
        ]);
    }

    public function onWorkerStart(Server $server, int $workerId)
    {
        // 初始化ThinkPHP应用
        (new \think\App())->initialize();
        
        Log::info("Worker started", [
            'worker_id' => $workerId,
            'pid' => posix_getpid()
        ]);
    }

    public function onTask(Server $server, $taskId, $workerId, $data)
    
    {
        // 任务处理逻辑
   try {
        if ($data['type'] === 'goods_export') {
            $exportService = new ExportService();
            $exportService->doExecuteTask($data['taskId'], $data['goodsIds']);
        }
        
          // === 新增代码开始：处理文件夹导入 ===
         // === 修改文件夹导入处理 ===
      elseif ($data['type'] === 'folder_import') {
    $importId = $data['import_id'];
    $taskId = $data['task_id'] ?? null;
    
    try {
        // === 关键修改：确保任务状态正确 ===
        if ($taskId) {
            $task = ImportTask::find($taskId);
            if ($task && $task->import_id === $importId) {
                $task->updateStatus(ImportTask::STATUS_PROCESSING);
                $task->save();
                error_log("🗂️ 开始处理文件夹导入，任务ID: {$taskId}, ImportID: {$importId}");
            }
        }
        
        // 调用修复后的 ImportService
        $importService = new ImportService();
        
        // === 关键修改：设置 import_id ===
        $importService->setImportId($importId);
        
        $result = $importService->processFolderImport(
            $data['file_path'],
            $data['user_id'],
            $data['batch_size']
        );
        
        error_log("✅ 文件夹导入处理完成: " . json_encode($result));
        
        return ['status' => 'success', 'data' => $result];
        
    } catch (\Exception $e) {
        // 更新任务失败状态
        if ($taskId) {
            $task = ImportTask::find($taskId);
            if ($task) {
                $task->updateStatus(ImportTask::STATUS_FAILED);
                $task->save();
            }
        }
        error_log("❌ 文件夹导入任务失败: " . $e->getMessage());
        return ['status' => 'failed', 'error' => $e->getMessage()];
    } finally {
        // 清理临时文件
        if (isset($data['file_path']) && file_exists($data['file_path'])) {
            @unlink($data['file_path']);
        }
    }
}
        // === 新增代码结束 ===
        
        return ['status' => 'success'];
    } catch (\Throwable $e) {
        Log::error("Task failed: " . $e->getMessage());
        return ['status' => 'failed', 'error' => $e->getMessage()];
    }
    }

    public function onFinish(Server $server, $taskId, $data)
    {
        // 任务完成处理
    }

    public function onWorkerError(Server $server, $workerId, $workerPid, $exitCode)
    {
        Log::error("Worker error occurred", [
            'worker_id' => $workerId,
            'exit_code' => $exitCode
        ]);
    }
    
 

  
    
   public function start()
{
    Log::info('Swoole server starting...', [
        'host' => $this->config['host'],
        'port' => $this->config['port']
    ]);
    
    $this->server->start(); // 仅启动服务
}
 

    public function getConfig()
    {
        return $this->config;
    }

    // 防止克隆
    private function __clone() {}
}