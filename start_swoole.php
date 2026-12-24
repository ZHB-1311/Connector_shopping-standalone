<?php
$http = new Swoole\Http\Server("0.0.0.0", 9501);

$http->on("request", function ($request, $response) {
    $taskId = $request->get['task_id'] ?? '';
    $goodsIds = $request->get['goods_ids'] ?? '';
    
    \Swoole\Coroutine\run(function() use ($taskId, $goodsIds, $response) {
        $exportService = new \app\admin\service\ExportService();
        $exportService->executeTask($taskId, $goodsIds);
        $response->end(json_encode(['status' => 'success']));
    });
});

$http->start();