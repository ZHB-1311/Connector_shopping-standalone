<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
use app\index\controller\Base;
namespace app\index\controller\goods;

use addons\seckill\service\OrderService;
use addons\seckill\service\SeckillService;
use app\common\model\goods\Goods;
use think\facade\View;

class Seckill extends Base
{
    /**
     * 秒杀首页
     */
    public function index()
    {
        return View::fetch();
    }

    /**
     * 秒杀商品详情
     */
    public function goods(Goods $goodsModel)
    {
        $seckillId = input('param.seckill_id');
        $seckillInfo = (new SeckillService())->seckillDetail($seckillId)['data'];

        // 热卖
        $hotSale = $goodsModel->getLimitList(['is_del' => 2], 4, 'id,name,slider_image,logoimg,price,sales', 'sales desc')['data'];
        foreach ($hotSale as $key => $vo) {
            $hotSale[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
        }

        View::assign($seckillInfo);
        View::assign([
            'seckill_id' => $seckillId,
            'hotSale' => $hotSale
        ]);

        return View::fetch();
    }

    /**
     * 秒杀收银台
     */
    public function goodsInfo(OrderService $orderService)
    {
        $param = input('post.');

        $orderInfo = $orderService->seckillGoodsInfo($param);

        View::assign($orderInfo['data']);
        View::assign([
            'goods' => $param['order_data']
        ]);

        return View::fetch();
    }
}