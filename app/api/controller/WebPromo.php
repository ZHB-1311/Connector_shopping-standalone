<?php
// +----------------------------------------------------------------------
// | 宣传栏（前台接口）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\PromoService;

class WebPromo extends WebBase
{
    /**
     * 宣传栏首屏：新款商品
     */
    public function index()
    {
        return json(PromoService::newGoods(input('param.')));
    }

    /**
     * 新款商品列表（分页，供加载更多复用）
     */
    public function newGoods()
    {
        return json(PromoService::newGoods(input('param.')));
    }

    /**
     * 热卖商品列表（分页）
     */
    public function hotGoods()
    {
        return json(PromoService::hotGoods(input('param.')));
    }
}
