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

namespace addons\integral\controller\admin;

use addons\integral\service\IntegralGoodsService;
use app\PluginBaseController;

class Goods extends PluginBaseController
{
    /**
     * 积分商品列表
     */
    public function index()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->getGoodsList(input('param.')));
    }

    /**
     * 下架商品
     */
    public function unshelf()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->unshelf(input('post.')));
    }

    public function shelf()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->shelf(input('post.')));
    }

    /**
     * 审核
     */
    public function check()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->doCheck(input('post.')));
    }
    /**
     * 添加积分商品
     */
    public function add()
    {  $integralGoodsService = new IntegralGoodsService();
        if (request()->isPost()) {

            return json($integralGoodsService->addIntegralGoods(input('post.')));
        }
        return jsonReturn(0, 'success',[]);
    }

    /**
     * 编辑积分商品
     */
    public function edit()
    {
        $integralGoodsService = new IntegralGoodsService();
        if (request()->isPost()) {

            return json($integralGoodsService->editIntegralGoods(input('post.')));
        }

        return json($integralGoodsService->buildEditParam(input('param.id')));
    }

    /**
     * 删除积分商品
     */
    public function del()
    {
        $integralGoodsService = new IntegralGoodsService();
        return json($integralGoodsService->delGoods(input('param.id')));
    }

    public function getCate(){
        $integralGoodsService = new IntegralGoodsService();
        return  json($integralGoodsService->getCate());
    }



}