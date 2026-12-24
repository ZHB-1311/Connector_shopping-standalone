<?php
// +----------------------------------------------------------------------
// | BOM 配单管理（后台）
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\goods;

use app\admin\service\BomService;

class Bom extends Base
{
    /**
     * BOM 上传记录列表
     */
    public function index(BomService $bomService)
    {
        return json($bomService->getList(input('param.')));
    }

    /**
     * BOM 详情
     */
    public function detail(BomService $bomService)
    {
        return json($bomService->detail(input('param.id')));
    }

    /**
     * 删除 BOM 记录
     */
    public function del(BomService $bomService)
    {
        return json($bomService->del(input('param.id')));
    }
}
