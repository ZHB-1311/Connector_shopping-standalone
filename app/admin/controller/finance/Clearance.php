<?php
// +----------------------------------------------------------------------
// | 后台清仓管理
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\finance;

use app\admin\service\ClearanceService;

class Clearance extends Base
{
    public function index(ClearanceService $service)
    {
        return json(dataReturn(0, 'success', $service->getList(input('param.'))));
    }

    public function save(ClearanceService $service)
    {
        return json($service->save(input('post.')));
    }

    public function toggle(ClearanceService $service)
    {
        return json($service->toggle(input('post.')));
    }

    public function delete(ClearanceService $service)
    {
        return json($service->delete(intval(input('param.id'))));
    }

    /** 选商品：按名称/料号搜索，过滤删除/下架/未审核 */
    public function goodsSearch(ClearanceService $service)
    {
        return json(dataReturn(0, 'success', $service->goodsSearch(input('param.'))));
    }
}
