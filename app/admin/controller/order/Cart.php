<?php
// +----------------------------------------------------------------------
// | 信息单管理（后台）
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\order;

use app\admin\service\CartService;

class Cart extends Base
{
    /**
     * 信息单列表
     */
    public function index(CartService $cartService)
    {
        return json($cartService->getList(input('param.')));
    }

    /**
     * 删除信息单
     */
    public function del(CartService $cartService)
    {
        return json($cartService->del(input('param.id')));
    }
}
