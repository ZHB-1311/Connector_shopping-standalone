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
namespace app\merchant\controller\finance;

use app\merchant\service\IntegralGoodsService;

class IntegralGoods extends Base
{
    /**
     * 积分商品列表
     */
    public function index(IntegralGoodsService $integralGoodsService)
    {
        return json($integralGoodsService->getGoodsList(input('param.')));
    }

    /**
     * 添加积分商品
     */
    public function add(IntegralGoodsService $integralGoodsService)
    {
        if (request()->isPost()) {

            return json($integralGoodsService->addIntegralGoods(input('post.')));
        }
    }

    /**
     * 编辑积分商品
     */
    public function edit(IntegralGoodsService $integralGoodsService)
    {
        if (request()->isPost()) {

            return json($integralGoodsService->editIntegralGoods(input('post.')));
        }

        return json($integralGoodsService->buildEditParam(input('param.activity_id')));
    }

    /**
     * 删除积分商品
     */
    public function del(IntegralGoodsService $integralGoodsService)
    {
        return json($integralGoodsService->delGoods(input('param.id')));
    }

    /**
     * 上下架
     */
    public function shelf(IntegralGoodsService $integralGoodsService)
    {
        return json($integralGoodsService->shelf(input('post.')));
    }
}
