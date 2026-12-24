<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------

use app\admin\controller\Base;
namespace app\admin\controller\goods;

use app\admin\service\GoodsService;
use app\admin\service\ExportService;
use app\admin\service\ProductExchangeService;
use app\common\model\goods\Goods as GoodsModel;
use think\facade\Db;
use think\facade\Filesystem;
use think\facade\Request;

class Goods extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsService $goodsService, \app\common\model\goods\GoodsCate $goodsCateModel)
    {

        $isxian = input('param.isxian')?input('param.isxian'):0;

        $res = $goodsService->getList(input('param.'))['data'];


        if($isxian == 1){

            $wh = [
                'status' => 1,
                'id'=>144
            ];

            $un =[
                'pid'=>144
            ];

            $cate = $goodsCateModel
                ->field('id,pid,name')
                ->where($wh)
                ->whereOr($un)
                ->select()
                ->toArray();

        }else{
            $cate = $goodsCateModel->getAllList([
                'status' => 1
            ], 'id,pid,name','sort asc,id asc')['data']->toArray();
        }

       $goods = new GoodsModel();
       // 最新盖楼码只从 Product_Source=1 的商品里取，其它来源不参与
       $glm =  $goods->where('Product_Source', 1)->order('glm', 'desc')->value('glm');



        $list['list'] = $res['list'];
        $list['goodsNum'] = $res['goodsNum'];
        $list['cate'] = makeTree($cate);
        $list['vip'] = hasInstalled('vip');
        $list['glm'] = $glm;

        return jsonReturn(0, 'success', $list);
    }

    /**
     * 添加
     */
    public function add(GoodsService $goodsService)
    {
        $isxian = input('param.isxian',0);
        $isbrand = input('param.isbrand',0);
        if (request()->isPost()) {

            return json($goodsService->addGoods(input('post.'), 'add',$isxian,$isbrand));
        }

        return jsonReturn(0, 'success', $goodsService->getBaseParam($isxian));
    }

    /**
     * 编辑
     */
    public function edit(GoodsService $goodsService)
    {
        $isxian = input('param.isxian', 0);
        $isbrand = input('param.isbrand', 0);
        if (request()->isPost()) {

            return json($goodsService->editGoods(input('post.'), 'edit', $isxian, $isbrand));
        }

        return json($goodsService->getEditParam(input('param.id')));
    }

    /**
     * 审核
     */
    public function examine(GoodsService $goodsService)
    {
        if (request()->isPost()) {
            return json($goodsService->examine(input('post.')));
        }

        return json($goodsService->getEditParam(input('param.id')));
    }

    /**
     * 上下架
     */
    public function shelf(GoodsModel $goodsModel)
    {
        $param = input('post.');
        $res = $goodsModel->updateByIds([
            'is_show' => $param['is_show']
        ], $param['ids']);

        // 上/下架会影响分类页在售数量
        bumpCateCache();
        add_goods_log($param['ids'] ?? '', $param['is_show'] == 1 ? 15 : 14);

        $res['msg'] = '操作成功';
        return json($res);
    }

    /**
     * 恢复商品
     */
    public function recover(GoodsService $goodsService)
    {
        return json($goodsService->recover(input('post.id')));
    }

    /**
     * 删除商品
     */
    public function del(GoodsService $goodsService)
    {
        return json($goodsService->delGoods(input('post.id')));
    }

    public function poster(GoodsService $goodsService){

        $id = input('param.id');

        return json($goodsService->getPoster($id));


    }

    /**
     *  导出商品
     */

//    public function exportExcel(GoodsService $goodsService){
//        return json(  $goodsService->exportExcel(input('param.')) );
//
//    }


    public function exportExcel(GoodsService $goodsService, ExportService $exportService)
    {
        $param = input('param.');

        if (empty($param['id'])) {
            return json(['code' => 400, 'msg' => '请选择要导出的商品']);
        }


        $taskId = $exportService->createTask($param['id']);

        // 直接调用（内部已通过 Swoole 协程异步处理）
        $exportService->executeTask($taskId, $param['id']);

        return json([
            'code' => 200,
            'msg' => '导出任务已开始',
            'data' => ['task_id' => $taskId]
        ]);
    }

// 新增获取进度接口

    public function getExportProgress(ExportService $exportService)
    {
        $taskId = input('param.task_id');
        if (empty($taskId)) {
            return json(['code' => 400, 'msg' => '任务ID不能为空']);
        }

        $status = $exportService->getTaskStatus($taskId);
        return json([
            'code' => 200,
            'data' => $status
        ]);
    }

    /**
     * 上传导入用的图片/资料资源文件（与 Excel 同文件夹、文件名 = <SKU>_<关键字><序号?>.扩展名）
     *
     * 前端在导入前把这些文件先传上来，按文件名识别 SKU 与字段，落到
     * public/storage/product/<SKU>/；随后 importProducts 回填商品字段。
     * 支持一次多文件（files[]），逐个返回结果，单个失败不影响其它文件。
     */
    public function uploadImportResource(ProductExchangeService $service)
    {
        $files = Request::file('files');
        if (!$files) {
            $files = Request::file('file');
        }
        if (!$files) {
            return json(['code' => 400, 'msg' => '没有收到文件']);
        }
        if (!is_array($files)) {
            $files = [$files];
        }

        // manifest = 与 files 同序的相对路径（如 批量上传测试123/xxx_img1.jpg），用于按**所在子目录**判断归属
        $manifest = json_decode((string) input('post.manifest', ''), true);
        $relPaths = is_array($manifest) ? array_values($manifest) : [];

        $ok = [];
        $failed = [];
        foreach (array_values($files) as $i => $file) {
            $origin = is_array($file) ? (string) ($file['name'] ?? '') : (string) $file->getOriginalName();
            try {
                // 压缩包：解到「压缩包名」对应的料号目录，返回包里每个文件
                if (strtolower(pathinfo($origin, PATHINFO_EXTENSION)) === 'zip') {
                    foreach ($service->storeImportZip($file, (string) ($relPaths[$i] ?? '')) as $item) {
                        $ok[] = $item;
                    }
                } elseif (strtolower(pathinfo($origin, PATHINFO_EXTENSION)) === 'gz') {
                    // 浏览器压好的单文件：服务器解压后按原名归档
                    $ok[] = $service->storeImportGzip($file, (string) ($relPaths[$i] ?? ''));
                } else {
                    $ok[] = $service->storeImportResource($file, (string) ($relPaths[$i] ?? ''));
                }
            } catch (\Throwable $e) {
                $failed[] = ['name' => $origin, 'msg' => $e->getMessage()];
            }
        }

        // 临时诊断（2026-11-24）：每批上传的 manifest 与结果落一份到 /tmp，
        // 用于排查「界面显示上传成功、导入却没图」——确认前端传的相对路径与后端解析出的 SKU 是否一致。
        // 排查结束后连同这行一起删掉。
        @file_put_contents('/tmp/import_upload_diag.log', json_encode([
            'time' => date('Y-m-d H:i:s'),
            'manifest' => $relPaths,
            'stored_sku' => array_map(fn ($x) => $x['sku'] ?? '', $ok),
            'stored_name' => array_map(fn ($x) => $x['name'] ?? '', $ok),
            'failed' => $failed,
        ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);

        // ⚠ 前端响应拦截器只把 data 交给页面（见 frontend/admin/src/utils/request.js），
        // 明细必须放进 data 里；data.failed 是**数组**，不是计数。
        return json([
            'code' => 200,
            'msg' => 'ok',
            'data' => [
                'stored' => $ok,
                'failed' => $failed,
                'stored_count' => count($ok),
                'failed_count' => count($failed),
            ],
        ]);
    }

    /**
     * 导入前预检资源：判断哪些文件服务器上已经有了（同名且大小一致）
     *
     * 前端据此跳过重复上传——130MB 的目录第二次导入能直接省掉传输时间。
     * 只读接口，不写任何文件。
     */
    public function importResourceCheck(ProductExchangeService $service)
    {
        // manifest 是 JSON：每项 { path: 'SKU/文件名', size: 字节数 }
        $manifest = json_decode((string) input('post.manifest', ''), true);
        if (!is_array($manifest)) {
            return json(['code' => 400, 'msg' => 'manifest 不合法']);
        }
        return json([
            'code' => 200,
            'msg' => 'ok',
            'data' => ['items' => $service->checkImportResources($manifest)],
        ]);
    }

    /**
     * 产品导入（Excel：SKU/商品名称/供应商ID(code)/商品分类/盖楼码/单价/交期/库存/最小起订量/最小包装数量/包装单位）
     * 按 SKU 去重，返回逐行日志
     */
    public function importProducts(ProductExchangeService $service)
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                return json(['code' => 400, 'msg' => '请选择要导入的 Excel 文件']);
            }

            // 人工操作=1；否则前端提交自定义值
            $productSource = (int) input('post.product_source', 1);

            // 导入前上传的资源清单（用于清理没入库商品的那些文件）
            $uploaded = json_decode((string) input('post.uploaded', ''), true);
            if (!is_array($uploaded)) {
                $uploaded = [];
            }

            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);

            // 库内已有同一 SKU 时：update=更新（数据覆盖 + 资源合并）/ skip=跳过（数据不动，资源只填空）
            // 不给参数时按「跳过」（与弹窗默认一致）
            $dupAction = input('post.dup_action', 'skip') === 'update' ? 'update' : 'skip';

            $result = $service->importExcel($filePath, $productSource, $uploaded, $dupAction);

            @unlink($filePath);

            return json([
                'code' => 200,
                'msg' => '导入完成',
                'data' => $result
            ]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'msg' => '导入失败：' . $e->getMessage()]);
        }
    }

    /**
     * 下载产品导入模板（列头 + 「填写说明」工作表）
     */
    public function importTemplate(ProductExchangeService $service)
    {
        $content = $service->buildTemplateContent();

        return excel_download($content, ProductExchangeService::TEMPLATE_NAME);
    }

    /**
     * 爬虫数据预检（只读）：解析 Excel，返回 商户/分类/参数规格 三张缺失清单
     * 前端三步向导据此让运营决定要不要自动新建，不影响任何数据
     */
    public function crawlerPrecheck(\app\admin\service\CrawlerImportService $service)
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                return json(['code' => 400, 'msg' => '请选择要预检的 Excel 文件']);
            }
            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);
            $result = $service->precheck($filePath);
            @unlink($filePath);

            return json(['code' => 200, 'msg' => 'ok', 'data' => $result]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'msg' => '预检失败：' . $e->getMessage()]);
        }
    }

    /**
     * 爬虫数据导入（后台作业模式）：请求只负责收文件 + 建批次作业，立即返回批次号；
     * 实际导入由 cron worker（crawler_resource_worker.php）消化，进度走 crawlerProgress 轮询。
     * 原因：php-fpm 的 request_terminate_timeout(~102s) 会强杀长请求（AH01075/503），
     * 1 万行同步导入在这台服务器不可行，必须后台跑。
     */
    public function crawlerImport(\app\admin\service\CrawlerImportService $service)
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                return json(['code' => 400, 'msg' => '请选择要导入的 Excel 文件']);
            }
            $opt = [
                'product_source' => (int) input('post.product_source', 1),
                // 新建商户的 product_source：前端步骤①单独填；没填就跟随商品来源
                'seller_product_source' => (int) (input('post.seller_product_source') !== '' && is_numeric(input('post.seller_product_source'))
                    ? input('post.seller_product_source') : input('post.product_source', 1)),
                'dup_action'     => input('post.dup_action', 'skip') === 'update' ? 'update' : 'skip',
                'download_pdf'   => input('post.download_pdf', '1') === '1',
                'add_glm'        => input('post.add_glm', '0') === '1',
                'sellers'        => json_decode((string) input('post.sellers', ''), true) ?: [],
                'cates'          => json_decode((string) input('post.cates', ''), true) ?: [],
                'spec_items'     => json_decode((string) input('post.spec_items', ''), true) ?: [],
                'spec_values'    => json_decode((string) input('post.spec_values', ''), true) ?: [],
            ];

            // 批次目录：Excel 原件 + job.json + progress.json / log.jsonl
            $batchId = date('Ymd_His') . '_' . mt_rand(100, 999);
            $dir = \app\admin\service\CrawlerImportService::batchDir($batchId);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                return json(['code' => 500, 'msg' => '批次目录创建失败：' . $dir]);
            }
            $file->move($dir, 'source.xlsx');

            @file_put_contents($dir . 'job.json', json_encode(['opt' => $opt, 'created_at' => now()], JSON_UNESCAPED_UNICODE), LOCK_EX);
            \app\admin\service\CrawlerImportService::writeProgress($dir, ['stage' => 'queued', 'batch' => $batchId, 'updated_at' => now()]);

            return json(['code' => 200, 'msg' => '已提交后台导入', 'data' => ['batch' => $batchId]]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'msg' => '提交导入失败：' . $e->getMessage()]);
        }
    }

    /**
     * 爬虫数据批次进度：图片/PDF 后台队列的下载进度（弹窗「刷新进度」用）
     */
    public function crawlerProgress(\app\admin\service\CrawlerImportService $service)
    {
        $batch = trim((string) input('param.batch', ''));
        // 批次号只允许日期_数字格式，防目录穿越
        if ($batch === '' || !preg_match('/^\d{8}_\d{6}_\d{3}$/', $batch)) {
            return json(['code' => 400, 'msg' => '批次号不合法']);
        }
        $progress = $service->readProgress($batch);

        return json(['code' => 200, 'data' => $progress]);
    }

    /** crawlerStopResources：运营点「停止下载」时给批次写停止标记，worker 立即中断剩余资源任务 */
    public function crawlerStopResources(\app\admin\service\CrawlerImportService $service)
    {
        $batch = trim((string) input('post.batch', ''));
        if ($batch === '' || !preg_match('/^\d{8}_\d{6}_\d{3}$/', $batch)) {
            return json(['code' => 400, 'msg' => '批次号不合法']);
        }
        $dir = $service::batchDir($batch);
        if (!is_dir($dir)) {
            return json(['code' => 404, 'msg' => '批次不存在']);
        }
        @file_put_contents($dir . 'stop.json', json_encode(['requested_at' => now()], JSON_UNESCAPED_UNICODE), LOCK_EX);
        $service::writeProgress($dir, ['stop_requested' => 1, 'updated_at' => now()]);
        return json(['code' => 200, 'msg' => '已提交停止请求']);
    }

    /**
     * 下载爬虫数据导入模板（20 列表头 + 「填写说明」工作表，列名与爬虫导出一致可回导）
     */
    public function crawlerTemplate(\app\admin\service\CrawlerImportService $service)
    {
        $content = $service->buildCrawlerTemplateContent();

        return excel_download($content, '爬虫数据模板.xlsx');
    }

    /**
     * 导出清单：Excel 文件名 + 每个 SKU 的资源文件（供前端直写本地文件夹）
     */
    public function exportManifest(ProductExchangeService $service)
    {
        try {
            $ids = (string) input('param.id', '');
            if ($ids === '') {
                return json(['code' => 400, 'msg' => '请选择要导出的商品']);
            }

            return json(['code' => 200, 'data' => $service->exportManifest($ids)]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'msg' => '获取导出清单失败：' . $e->getMessage()]);
        }
    }

    /**
     * 导出 Excel（列同导入模板）
     */
    public function exportProductExcel(ProductExchangeService $service)
    {
        $ids = (string) input('param.id', '');
        if ($ids === '') {
            return json(['code' => 400, 'msg' => '请选择要导出的商品']);
        }

        $content = $service->buildExcelContent($ids);

        return excel_download($content, ProductExchangeService::EXCEL_NAME);
    }


    /**
     * clearall：清空回收站 / 彻底删除指定商品（id='all' 或不传 = 整个回收站）
     * 按 limit 分批删除，一次只删一批并返回 remaining，前端循环调用直到删完
     */
    public function clearall(GoodsService $goodsService)
    {
        // 每批条数，缺省 200；上限在 service 里收口到 500
        $limit = (int) input('post.limit', 200);
        // 交给 service 执行本批删除并返回 ids/deleted/remaining
        return json($goodsService->clearGoods(input('post.id'), $limit));
    }

    /**
     * 删除商品
     */
    public function delgoods(GoodsService $goodsService)
    {
        return json($goodsService->delRealGoods(input('post.id')));
    }


    public function cateSortUpdate(GoodsService $goodsService){
        $goodsService->sortUpdate(input('post.')) ;
        return jsonReturn(0, 'success', []);
    }
    
      public function cateSordUpdate(GoodsService $goodsService){
        $goodsService->sordUpdate(input('post.')) ;
        return jsonReturn(0, 'success', []);
    }

    public function baoguang(GoodsService $goodsService){
        $goodsService->baoguangUpdate(input('post.')) ;
        return jsonReturn(0, 'success', []);
    }

    public function listlog(GoodsService $goodsService){
        $res =   $goodsService->listlog(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }
    public function unreadCount(GoodsService $goodsService){
        $res =   $goodsService->unreadCount(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }
    public function markAsRead(GoodsService $goodsService){
        $res =   $goodsService->markAsRead(input('post.')) ;
        return jsonReturn(0, 'success',$res );
    }
    public function markAllAsRead(GoodsService $goodsService){
        $res =   $goodsService->markAllAsRead(input('post.')) ;
        return jsonReturn(0, 'success', $res );
    }


    public function getBySku(GoodsService $goodsService){
        $res =   $goodsService->getBySku(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }
    public function setExposure(GoodsService $goodsService){
        $res =   $goodsService->setExposure(input('post.')) ;
        return jsonReturn(0, 'success',$res );
    }

    public function batchDeleteMessages(GoodsService $goodsService){
        $res =   $goodsService->batchDeleteMessages(input('post.')) ;
        return jsonReturn(0, 'success',$res );
    }

    public function deleteMessagesByTime(GoodsService $goodsService){
        $res =   $goodsService->deleteMessagesByTimeSimple(input('post.')) ;
        return jsonReturn(0, 'success',$res );
    }

    public function getWholesaleInfo(GoodsService $goodsService){
        $res =   $goodsService->getWholesaleInfo(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }

    public function setWholesalePrice(GoodsService $goodsService){
        $res =   $goodsService->setWholesalePrice(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }


    public function batchSetPrivilege(GoodsService $goodsService){
        $res =   $goodsService->batchSetPrivilege(input('param.')) ;
        return jsonReturn(0, 'success', $res );
    }







}
