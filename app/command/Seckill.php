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
namespace app\command;

use addons\seckill\model\SeckillActivity;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class Seckill extends Command
{
    protected function configure()
    {
        $this->setName('seckillActivity')
            ->setDescription('SparkShop商城秒杀活动开启关闭检测');
    }

    protected function execute(Input $input, Output $output)
    {
        $seckillTimeModel = new SeckillActivity();

        // 一键关闭过期的
        $seckillTimeModel->updateByWhere([
            'status' => 3, // 已结束
            'update_time' => now()
        ], [
            ['end_time', '<', now()],
            ['status', '=', 2], // 进行中
            ['check_status', '=', 2], // 审核通过
            ['is_open', '=', 1] // 下架
        ]);

        // 一键开启即将开始的
        $seckillTimeModel->updateByWhere([
            'status' => 2, // 进行中
            'update_time' => now()
        ], [
            ['start_time', '>=', now()],
            ['end_time', '<', now()],
            ['status', '=', 2], // 进行中
            ['check_status', '=', 2], // 审核通过
            ['is_open', '=', 1] // 上架
        ]);
    }
}