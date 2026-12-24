<?php
// +----------------------------------------------------------------------
// | 报价单管理（后台）
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\finance;

use app\admin\service\QuotationService;

class Quotation extends Base
{
    /**
     * 报价单列表
     */
    public function index(QuotationService $quotationService)
    {
        return json($quotationService->getList(input('param.')));
    }

    /**
     * 报价单详情
     */
    public function detail(QuotationService $quotationService)
    {
        return json($quotationService->detail(input('param.id')));
    }

    /**
     * 审核报价单
     */
    public function check(QuotationService $quotationService)
    {
        return json($quotationService->check(input('param.id'), input('param.status')));
    }

    /**
     * 删除报价单
     */
    public function del(QuotationService $quotationService)
    {
        return json($quotationService->del(input('param.id')));
    }
}
