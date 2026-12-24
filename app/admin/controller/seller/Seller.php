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
namespace app\admin\controller\seller;//商户管理

use app\admin\service\SellerJoinApplyService;//入驻申请
use app\admin\service\SellerExchangeService;//商户兑换服务
use app\admin\service\SellerService;//商户服务
use think\facade\Filesystem;//文件系统
use think\facade\Request;//请求


class Seller extends Base
{
    /**
     * 商户列表
     */
    public function index(SellerService $sellerService)//
    {
        return json($sellerService->getSellerList(input('param.')));
    }

    /**
     * 商户入驻申请
     */
    public function apply(SellerJoinApplyService $applyService)
    {
        return json($applyService->getApplyList(input('param.')));
    }

    /**
     * 商户审核
     */
    public function pass(SellerJoinApplyService $applyService)
    {
        return json($applyService->pass(input('post.')));
    }

    /**
     * 删除申请
     */
    public function delApply(SellerJoinApplyService $applyService)
    {
        return json($applyService->delApply(input('param.id')));
    }

    public function add(SellerService $sellerService)
    {
        return json($sellerService->addQSeller(input('post.')));
    }

    /**
     * 编辑商户
     */
    public function edit(SellerService $sellerService)
    {
        return json($sellerService->editSeller(input('post.')));
    }

    /**
     * 商户详情
     */
    public function detail(SellerService $sellerService)
    {
        return json($sellerService->getSellerDetail(input('param.')));
    }

    /**
     * 获取所有的商户
     */
    public function list(SellerService $sellerService)
    {
        return json($sellerService->getAllSeller());
    }

    /**
     * 商户下拉全量选项（含虚拟商户）：规格值绑定供应商等场景需要能选到任意一家
     */
    public function options(SellerService $sellerService)
    {
        return json($sellerService->sellerOptions());
    }

    /**
     * 登录商户账号
     */
    public function login(SellerService $sellerService)
    {
        return json($sellerService->sellerLogin(input('post.')));
    }
    public function pageReg(SellerService $sellerService){
        return json($sellerService->sellerPageRegList(input('param.')));
    }

    public function markAsRead(SellerService $sellerService){
        $sellerService->sortUpdate(input('post.')) ;
        return jsonReturn(0, 'success', []);
    }

    /**
     * 删除商品
     */
    public function pagedel(SellerService $sellerService)
    {
        return json( $sellerService->delPage(input('post.id')));
    }

    /**
     * 删除商户（带依赖保护）
     */
    public function del(SellerService $sellerService)
    {
        return json($sellerService->delSeller(input('param.id')));
    }

    /**
     * 下载商户导入模板（首行表头 + 「填写说明」工作表）
     */
    public function importTemplate(SellerExchangeService $service)
    {
        return download($service->buildTemplateContent(), SellerExchangeService::TEMPLATE_NAME, true);
    }

    /**
     * 批量导入商户
     * Excel 列：商户名称 / 展示简称 / 网址 / 联系人1 / 联系人2 / 手机1 / 手机2 /
     *          联系地址 / 电话 / 传真 / 简码 / QQ / 邮箱
     */
    public function importSellers(SellerExchangeService $service)
    {
        $file = Request::file('file');
        if (!$file) {
            return json(dataReturn(-1, '请选择要导入的 Excel 文件'));
        }

        $saveName = Filesystem::putFile('temp', $file);
        $filePath = Filesystem::path($saveName);

        try {
            $result = $service->importExcel($filePath, [
                'dup_action' => (string) input('post.dup_action', 'skip'),
                 'product_source' => input('post.product_source', 1),
            ]);
            return json(dataReturn(0, '导入完成', $result));
        } catch (\Throwable $e) {
            return json(dataReturn(-1, '导入失败：' . $e->getMessage()));
        } finally {
            @unlink($filePath);
        }
    }

    /**
     * 导出商户（勾选的 id，逗号分隔）
     */
    public function export(SellerExchangeService $service)
    {
        $ids = trim((string) input('param.ids', ''));
        if ($ids === '') {
            return json(dataReturn(-1, '请选择要导出的商户'));
        }

        $content = $service->buildExcelContent($ids);
        if ($content === '') {
            return json(dataReturn(-1, '没有可导出的商户'));
        }

        return download($content, '商户信息_' . date('Ymd_His') . '.xlsx', true);
    }

}