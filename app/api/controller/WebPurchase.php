<?php
// +----------------------------------------------------------------------
// | 求购 / 询价（供应求购）
// | 契约见 docs/prd/二手市场-PRD.md 4.9
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\PurchaseService;
use app\common\service\QuotationService;
use app\common\service\MarketService;
use app\common\model\system\Purchase as PurchaseModel;

class WebPurchase extends WebBase
{
    /**
     * 公开列表（游客可浏览，强制 status=1）
     */
    public function index(PurchaseService $purchaseService)
    {
        return json($purchaseService->publicList(input('param.'), $this->uid));
    }

    /**
     * 公开详情（游客可浏览；发布者额外返回全部联系方式）
     */
    public function info(PurchaseService $purchaseService)
    {
        return json($purchaseService->publicInfo(intval($this->param('id', 0)), $this->uid));
    }

    /**
     * 分类下拉（兼容旧页面）
     */
    public function cates(PurchaseService $purchaseService)
    {
        return json($purchaseService->publicList(input('param.'), $this->uid));
    }

    /**
     * 发布表单配置：单位、发票类型、采购类型、性别与默认截止时间
     */
    public function formConfig()
    {
        return json(dataReturn(0, 'success', [
            'units' => MarketService::UNITS,
            'invoice_types' => [0 => '不需要发票', 1 => '增值税专用发票', 2 => '增值税普通发票'],
            'purchase_types' => [0 => '全新', 1 => '二手或回收'],
            'gender' => [0 => '未选择', 1 => '先生', 2 => '女士'],
            'max_items' => 20,
            'max_pics' => 6,
            'deadline_default' => date('Y-m-d\TH:i', time() + 30 * 86400),
        ]));
    }

    /**
     * 新建/编辑（统一入口）
     */
    public function save(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        $param = input('post.');
        if (!is_array($param) || !$param) {
            $param = input('param.');
        }
        return json($purchaseService->save($param, $this->uid));
    }

    /** 旧前端入口（保留别名，行为等同 save） */
    public function mySave(PurchaseService $purchaseService)
    {
        return $this->save($purchaseService);
    }

    /** 已废弃（PRD 4.9） */
    public function fasesave()
    {
        return json(dataReturn(410, '该接口已废弃，请使用 /api/webPurchase/save'));
    }

    public function myList(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->myList($this->uid, input('param.')));
    }

    public function myEdit(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->myEdit(intval($this->param('id', 0)), $this->uid));
    }

    /** 旧前端删除 → 移入回收站 */
    public function myDel(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->recycle(intval($this->param('id', 0)), $this->uid));
    }

    public function close(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->close(intval($this->param('id', 0)), $this->uid));
    }

    public function reopen(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->reopen(intval($this->param('id', 0)), $this->uid));
    }

    public function recycle(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->recycle(intval($this->param('id', 0)), $this->uid));
    }

    public function restore(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->restore(intval($this->param('id', 0)), $this->uid));
    }

    public function forceDelete(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->forceDelete(intval($this->param('id', 0)), $this->uid));
    }

    /** 发布者标记成交 */
    public function markDone(PurchaseService $purchaseService)
    {
        $this->needLogin401();
        return json($purchaseService->markDone(intval($this->param('id', 0)), $this->uid));
    }

    /** 列表卡片字段配置（公开） */
    public function cardConfig(PurchaseService $purchaseService)
    {
        return json(dataReturn(0, 'success', ['fields' => $purchaseService->cardFields()]));
    }

    /**
     * 报价入口已下线（C-03：请直接联系发布者）
     */
    public function buyquotation()
    {
        return json(dataReturn(410, '在线报价已下线，请直接联系发布者'));
    }

    /**
     * 提交报价单已下线（C-03）
     */
    public function quotationSave()
    {
        return json(dataReturn(410, '在线报价已下线，请直接联系发布者'));
    }

    /**
     * 报价单列表已下线（C-03；历史数据保留在后台只读）
     */
    public function quotationList()
    {
        return json(dataReturn(410, '在线报价已下线，请直接联系发布者'));
    }

    /**
     * 需求收到的报价记录已下线（C-03）
     */
    public function receivedQuotations()
    {
        return json(dataReturn(410, '在线报价已下线，请直接联系发布者'));
    }
}
