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

use app\BaseController;
use app\common\service\GoodsCateService;
use think\App;

class GoodsCate extends BaseController
{
    /**
     * 商品分类列表
     */
    public function index(GoodsCateService $goodsCateService)
    {
        return json($goodsCateService->getCateList());
    }

    /**
     * 获取分类商品
     */
    public function getGoods(GoodsCateService $goodsCateService)
    {
        return json($goodsCateService->getGoodsByCate(input('param.id')));
    }
}