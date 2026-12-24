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

namespace addons\seckill\controller\admin;

use addons\seckill\service\SeckillService;
use app\PluginBaseController;

class Seckill extends PluginBaseController
{
    /**
     * 秒杀列表
     */
    public function index()
    {
        $seckillService = new SeckillService();
        return json($seckillService->getList(input('param.')));
    }

    /**
     * 审核
     */
    public function check()
    {
        $seckillService = new SeckillService();
        return json($seckillService->doCheck(input('post.')));
    }

    /**
     * 下架
     */
    public function unshelf()
    {
        $seckillService = new SeckillService();
        return json($seckillService->unshelf(input('post.')));
    }

    /**
     * 强制关闭
     */
    public function close()
    {
        $seckillService = new SeckillService();
        return json($seckillService->doClose(input('post.')));
    }

    /**
     * 打开商品
     */
    public function open()
    {
        $seckillService = new SeckillService();
        return json($seckillService->doOpen(input('post.')));
    }
    /**
     * 添加秒杀商品
     */
    public function add()
    {
        $seckillService = new SeckillService();
        if (request()->isPost()) {

            return json($seckillService->addSeckillGoods(input('post.')));
        }

        return json($seckillService->getSeckillTime());
    }

    /**
     * 编辑秒杀商品
     */
    public function edit( )
    {
        $seckillService = new SeckillService();
        if (request()->isPost()) {

            return json($seckillService->editSeckillGoods(input('post.')));
        }

        return json($seckillService->buildEditParam(input('param.activity_id')));
    }

    /**
     * 删除秒杀商品
     */
    public function del( )
    {   $seckillService = new SeckillService();
        return json($seckillService->delSeckill(input('param.id')));
    }
}