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
use app\merchant\controller\Base;
namespace app\merchant\controller\goods;
use app\merchant\service\GoodsService;
use app\merchant\service\ImportService;
use app\merchant\service\ExportService;
use app\merchant\service\ProductExchangeService;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCate;
use think\facade\Filesystem;
use think\facade\Request;


class Goods extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsService $goodsService, GoodsCate $goodsCateModel)
    {


        $res = $goodsService->getList(input('param.'))['data'];
        $cate = $goodsCateModel->getAllList([
            'status' => 1
        ], 'id,pid,name')['data']->toArray();

        $list['list'] = $res['list'];
        $list['goodsNum'] = $res['goodsNum'];
        $list['cate'] = makeTree($cate);
        $list['vip'] = hasInstalled('vip');
        $list['seller_id'] = $res['seller_id'];
        return jsonReturn(0, 'success', $list);
    }

    /**
     * 添加
     */
    public function add(GoodsService $goodsService)
    {
        if (request()->isPost()) {

            return json($goodsService->addGoods(input('post.'), 'add'));
        }

        return jsonReturn(0, 'success', $goodsService->getBaseParam());
    }

    /**
     * 编辑
     */
    public function edit(GoodsService $goodsService)
    {
        if (request()->isPost()) {

            return json($goodsService->editGoods(input('post.'), 'edit'));
        }

        return json($goodsService->getEditParam(input('param.id')));
    }

    /**
     * 上下架（只能操作本商户的商品）
     */
    public function shelf(GoodsModel $goodsModel)
    {
        $param = input('post.');
        $ids = trim((string) ($param['ids'] ?? ''));
        $isShow = (int) ($param['is_show'] ?? 0);

        if ($ids === '' || !in_array($isShow, [1, 2], true)) {
            return jsonReturn(-1, '参数错误');
        }

        $userInfo = getUserInfo(config('shop.jwt_mer_key'));
        $sellerId = (int) ($userInfo['seller_id'] ?? 0);

        $res = $goodsModel->updateByWhere([
            'is_show' => $isShow
        ], [
            ['seller_id', '=', $sellerId],
            ['id', 'in', $ids]
        ]);

        add_seller_log($sellerId, $ids, $isShow === 1 ? 15 : 14);

        $res['msg'] = '操作成功';
        return json($res);
    }

    /**
     * 删除商品
     */
    public function del(GoodsService $goodsService)
    {
        return json($goodsService->delGoods(input('post.id')));
    }

    /**
     * 恢复商品
     */
    public function recover(GoodsService $goodsService)
    {
        return json($goodsService->recover(input('post.id')));
    }

    public function excel(ImportService $importService){

    }

    /**
     * 卡密详情
     */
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
    public function card(GoodsService $goodsService)
    {
        return json($goodsService->getCardList(input('param.')));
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
     * 提审商品
     */
    public function submitGoods(GoodsService $goodsService)
    {
        return json($goodsService->submitGoods(input('param.id')));
    }

    /**
     * @param GoodsService $goodsService
     * @return \think\response\Json
     */
    public function poster(GoodsService $goodsService){

        $id = input('param.id');
        return json($goodsService->getPoster($id));
   }

    /**
     * 下载产品导入模板（商户版：不含「供应商ID」列）
     */
    public function importTemplate(ProductExchangeService $service)
    {
        return excel_download($service->buildTemplateContent(), ProductExchangeService::TEMPLATE_NAME);
    }

    /**
     * 产品导入：上传资源文件（按所在 SKU 子目录归档到 storage/product/<SKU>/）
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

        $manifest = json_decode((string) input('post.manifest', ''), true);
        $relPaths = is_array($manifest) ? array_values($manifest) : [];

        $ok = [];
        $failed = [];
        foreach (array_values($files) as $i => $file) {
            $origin = is_array($file) ? (string) ($file['name'] ?? '') : (string) $file->getOriginalName();
            try {
                // 压缩包：解到「压缩包名」对应的料号目录，返回包里每个文件（与后台同口径）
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
     * 产品导入：解析 Excel 并写库（强制归属当前商户）
     */
    public function importProducts(ProductExchangeService $service)
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                return json(['code' => 400, 'msg' => '请选择要导入的 Excel 文件']);
            }

            $uploaded = json_decode((string) input('post.uploaded', ''), true);
            if (!is_array($uploaded)) {
                $uploaded = [];
            }

            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);

            $dupAction = input('post.dup_action', 'skip') === 'update' ? 'update' : 'skip';
            $res = $service->importExcel($filePath, 0, $uploaded, $dupAction);

            return json(['code' => 200, 'msg' => 'ok', 'data' => $res]);
        } catch (\Throwable $e) {
            return json(['code' => 500, 'msg' => '导入失败：' . $e->getMessage()]);
        }
    }

    /**
     * 导出清单：Excel 文件名 + 每个 SKU 的资源文件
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
     * 删除商品
     */
    public function clearall(GoodsService $goodsService)
    {
        return json($goodsService->clearGoods(input('post.id')));
    }

    /**
     * 删除商品
     */
    public function delgoods(GoodsService $goodsService)
    {
        return json($goodsService->delRealGoods(input('post.id')));
    }

}
