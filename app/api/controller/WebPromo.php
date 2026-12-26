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

    /**
     * 宣传栏卡片列表（后台 sp_promo 维护），前台宣传栏页面展示
     */
    public function promo()
    {
        return json(PromoService::promoList(input('param.')));
    }

    /**
     * 宣传栏详情：单条，图片为原图，供 /promo/:id 详情页使用
     */
    public function detail()
    {
        return json(PromoService::promoDetail(input('param.')));
    }
}
