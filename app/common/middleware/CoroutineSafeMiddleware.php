<?php
namespace app\common\middleware;

use think\facade\Log;

class CoroutineSafeMiddleware
{
    public function handle($request, \Closure $next)
    {
        // 如果是导出任务API
        if (strpos($request->pathinfo(), 'export/task') !== false) {
            return $this->handleExportRequest($request, $next);
        }
        
        return $next($request);
    }

    private function handleExportRequest($request, \Closure $next)
    {
        try {
            // 在中间件中确保不会直接创建协程
            return $next($request);
        } catch (\Throwable $e) {
            Log::error("导出请求处理失败", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return json([
                'code' => 500,
                'msg' => '导出处理失败',
                'error' => $e->getMessage()
            ]);
        }
    }
}