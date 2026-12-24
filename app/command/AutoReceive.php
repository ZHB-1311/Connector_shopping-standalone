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

use app\common\model\order\Order;
use app\common\model\seller\SellerPreSettle;
use app\common\model\user\User;
use app\common\service\UserOrderService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class AutoReceive extends Command
{
    protected function configure()
    {
        $this->setName('autoReceive')
            ->setDescription('SparkShop商城自动收货');
    }

    protected function execute(Input $input, Output $output)
    {
        $orderModel =  new Order();
        $orderNum = $orderModel->where('status', 4)->count('id');

        $systemConfig = getConfByType('shop_base');
        $autoReceiveDay = $systemConfig['auto_receive_time'] ?: 7;

        $limit = 1000;
        $page = 1;
        $pageSize = ceil($orderNum / $limit);

        $userModel = new User();
        $userOrderService = new UserOrderService();

        $settleData = [];
        for ($i = 0; $i < $pageSize; $i++) {
            $offset = ($page - 1) * $limit;

            $orderList = $orderModel->field('id,user_id,delivery_time,seller_id,settle_amount,pay_price')
                ->where('status', 4)->limit($offset, $limit)->select()->toArray();
            foreach ($orderList as $vo) {

                $overTime = date('Y-m-d H:i:s', strtotime($vo['delivery_time']) + $autoReceiveDay * 86400);
                if ($overTime < now()) {
                    $userInfo = $userModel->findOne(['id' => $vo['user_id']], 'nickname')['data'];
                    $userOrderService->doReceived($vo['id'], $vo['user_id'], $userInfo['nickname']);
                }

                $settleData = [
                    'seller_id' => $vo['seller_id'],
                    'order_id' => $vo['id'],
                    'amount' => round($vo['settle_amount'] + $vo['pay_price'], 2),
                    'settle_time' => date('Y-m-d H:i:s', time() + 7 * 86400),
                    'create_time' => now(),
                ];
            }

            $page += 1;
        }

        // 写入待计算记录
        if (!empty($settleData)) {
            (new SellerPreSettle())->insertAll($settleData);
        }
    }
}