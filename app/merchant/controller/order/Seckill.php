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
namespace app\merchant\controller\order;

use app\merchant\service\SeckillService;

class Seckill extends Base
{
    /**
     * 秒杀列表
     */
    public function index(SeckillService $seckillService)
    {
        return json($seckillService->getList(input('param.')));
    }

    /**
     * 添加秒杀商品
     */
    public function add(SeckillService $seckillService)
    {
        if (request()->isPost()) {

            return json($seckillService->addSeckillGoods(input('post.')));
        }

        return json($seckillService->getSeckillTime());
    }

    /**
     * 编辑秒杀商品
     */
    public function edit(SeckillService $seckillService)
    {
        if (request()->isPost()) {

            return json($seckillService->editSeckillGoods(input('post.')));
        }

        return json($seckillService->buildEditParam(input('param.activity_id')));
    }

    /**
     * 删除秒杀商品
     */
    public function del(SeckillService $seckillService)
    {
        return json($seckillService->delSeckill(input('param.id')));
    }

    /**
     * 上下架
     */
    public function shelf(SeckillService $seckillService)
    {
        return json($seckillService->shelf(input('post.')));
    }
}