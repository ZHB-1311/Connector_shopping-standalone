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
namespace app\api\controller;

use app\common\service\CartService;

class Cart extends Base
{
    /**
     * 我的购车列表
     */
    public function list(CartService $cartService)
    {
        $type = intval(input('param.type', 1));
        if (!in_array($type, [1, 2, 3, 4])) {
            $type = 1;
        }
        return json($cartService->detail(intval(input('param.limit', 10)), $this->user['id'], $type));
    }

    /**
     * 添加购物车 / 信息单 / 样品单 / 采购单
     * type: 1 购物车(默认) 2 信息单 3 样品单 4 采购单
     */
    public function add(CartService $cartService)
    {   $post = input('post.');
        $type = intval($post['type'] ?? 1);
        if (!in_array($type, [1, 2, 3, 4], true)) {
            $type = 1;
        }
        $post['type'] = $type;
        return json($cartService->addCart($post, $this->user['id']));
    }

    /**
     * 移除购物车
     */
    public function remove(CartService $cartService)
    {
        return json($cartService->removeCartGoods(intval(input('param.id')), $this->user['id']));
    }

    /**
     * 清空购物车
     */
    public function clearCart(CartService $cartService)
    {
        return json($cartService->clearCart($this->user['id']));
    }

    /**
     * 改变购物车内商品数量
     */
    public function changeNum(CartService $cartService)
    {
        $param = input('post.');
        $param['user_id'] = $this->user['id'];

        return json($cartService->changeNum($param));
    }

    /**
     * 更新信息单（type=2）商品单价与数量
     */
    public function updateInfoSheet(CartService $cartService)
    {
        // 读取 POST 参数
        $param = input('post.');
        // 只接受 2/3/4 三类单据，非法值按信息单处理
        $type = intval($param['type'] ?? 2);
        // 写回参数交给 service 校验
        $param['type'] = in_array($type, [2, 3, 4], true) ? $type : 2;
        // 交给 service 校验并保存
        return json($cartService->updateInfoSheetItem($param, $this->user['id']));
    }
}