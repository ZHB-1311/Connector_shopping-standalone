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

        // 注意：doReceived() 会触发 AfterReceiptOrder，由 EventSubscribe 写入待结算；
        // 这里不再重复 insertAll，避免同一订单冻结金额被记两次。
        for ($i = 0; $i < $pageSize; $i++) {
            $offset = ($page - 1) * $limit;

            $orderList = $orderModel->field('id,user_id,delivery_time,seller_id,settle_amount,pay_price,pay_postage')
                ->where('status', 4)->limit($offset, $limit)->select()->toArray();
            foreach ($orderList as $vo) {

                $overTime = date('Y-m-d H:i:s', strtotime($vo['delivery_time']) + $autoReceiveDay * 86400);
                if ($overTime < now()) {
                    $userInfo = $userModel->findOne(['id' => $vo['user_id']], 'nickname')['data'];
                    // doReceived() 内部触发 AfterReceiptOrder，待结算由 EventSubscribe 写入
                    $userOrderService->doReceived($vo['id'], $vo['user_id'], $userInfo['nickname']);
                }
            }

            $page += 1;
        }
    }
}
