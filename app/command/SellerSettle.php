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
use app\common\model\seller\Seller;
use app\common\model\seller\SellerPreSettle;
use app\common\model\seller\SellerSettleDetail;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class SellerSettle extends Command
{
    protected function configure()
    {
        $this->setName('SellerSettle')
            ->setDescription('SparkShop商城商户结算');
    }

    protected function execute(Input $input, Output $output)
    {
        $sellerPreSettleModel = new SellerPreSettle();
        $list = $sellerPreSettleModel->where('settle_time', '<', now())->select()->toArray();

        $orderIds = array_column($list, 'order_id');
        // 校验是否可以结算
        $validIds = (new Order())->whereIn('id', $orderIds)->where('pay_status', 2)->column('id');
        $sellerIds = array_column($list, 'seller_id');

        $sellerModel = new Seller();
        $seller2Rate = $sellerModel->where('id', 'in', $sellerIds)->column('rate', 'id');

        $settleData = [];
        $seller2Amount = [];
        $ids = [];
        foreach ($list as $k => $v) {
            $ids[] = $v['id'];

            // 发生退款等操作的订单不参与结算
            if (!in_array($v['order_id'], $validIds)) {
                continue;
            }

            $realAmount = round(((100 - $seller2Rate[$v['seller_id']]) / 100) * $v['amount'], 2);
            $settleData[] = [
                'seller_id' => $v['seller_id'],
                'amount'  => $v['amount'],
                'real_amount' => $realAmount,
                'order_id' => $v['order_id'],
                'status' => 1,
                'create_time' => now()
            ];

            if (isset($seller2Amount[$v['seller_id']])) {
                $seller2Amount[$v['seller_id']] += $v['amount'];
            } else {
                $seller2Amount[$v['seller_id']] = $v['amount'];
            }
        }

        (new SellerSettleDetail())->insertAll($settleData);

        // 开始结算
        if (!empty($seller2Amount)) {

            Db::startTrans();
            try {

                foreach ($seller2Amount as $sellerId => $amount) {

                    $info = $sellerModel->where('id', $sellerId)->lock(true)->find();
                    $amount = round(((100 - $info['rate']) / 100) * $amount, 2); // 扣除费率
                    $sellerModel->where('id', $sellerId)->inc('left_amount', $amount)->update();
                }
                Db::commit();
            } catch (\Exception $e) {
                print_r(formatError($e));
                Db::rollback();
            }
        }

        if (!empty($orderIds)) {
            $sellerPreSettleModel->whereIn('id', $ids)->delete();
        }
    }
}