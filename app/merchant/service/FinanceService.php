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
namespace app\merchant\service;

use app\common\model\order\Order;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerPreSettle;
use app\common\model\seller\SellerSettleDetail;
use app\common\model\seller\SellerWithdrawLog;
use think\facade\Db;
use think\facade\Log;

class FinanceService
{
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
    }

    /**
     * 获取结算明细
     * @param array $param
     * @return array
     */
    public function getSettleList(array $param): array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($param['date'])) {
            $where[] = ['create_time', '>=', $param['date'][0] . ' 00:00:00'];
            $where[] = ['create_time', '<=', $param['date'][1] . ' 00:00:00'];
        }

        if (!empty($param['order_no'])) {
            $orderId = (new Order())->where('order_no', '=', $param['order_no'])->value('id');
            $where[] = ['order_id', '=', $orderId];
        }

        $sellerSettleDetailModel = new SellerSettleDetail();
        $list = $sellerSettleDetailModel->with(['orderInfo'])->where($where)->order('id desc')
            ->paginate($param['limit']);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 统计信息
     * @return array
     */
    public function census(): array
    {
        $sellerInfo = (new Seller())->field('settle_amount,left_amount')
            ->where('id', $this->sellerBase['seller_id'])->find();

        $frozen = (new SellerPreSettle())->where('seller_id', $this->sellerBase['seller_id'])->sum('amount');

        return dataReturn(0, 'success', [
            'settle_amount' => number_format($sellerInfo['settle_amount']),
            'left_amount' => number_format($sellerInfo['left_amount']),
            'frozen_amount' => number_format($frozen)
        ]);
    }

    /**
     * 获取提现记录
     * @param array $param
     * @return array
     */
    public function getWithdrawLog(array $param): array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($param['date'])) {
            $where[] = ['create_time', '>=', $param['date'][0] . ' 00:00:00'];
            $where[] = ['create_time', '<=', $param['date'][1] . ' 00:00:00'];
        }

        if (!empty($param['order_no'])) {
            $where[] = ['order_no', '=', $param['order_no']];
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        $list = (new SellerWithdrawLog())->where($where)->order('id desc')->paginate($param['limit']);
        return dataReturn(0, 'success', $list);
    }

    /**
     * 提现
     * @param array $param
     * @return array
     */
    public function withdraw(array $param): array
    {
        if (empty($param['amount']) || !is_numeric($param['amount']) || $param['amount'] <= 0) {
            return dataReturn(-10, '提现金额有误');
        }

        Db::startTrans();
        try {

            $sellerModel = new Seller();
            $info = $sellerModel->where('id', '=', $this->sellerBase['seller_id'])->lock(true)->find();
            if ($info['left_amount'] < $param['amount']) {
                throw new \Exception('您无法提取' . $param['amount'] . ',余额不足');
            }

            // 减余额 ，加累计
            $sellerModel->where('id', '=', $this->sellerBase['seller_id'])->inc('settle_amount', $param['amount'])
                ->dec('left_amount', $param['amount'])
                ->update();

            // 写入体现记录
            (new SellerWithdrawLog())->insert([
                'order_no' => makeOrderNo('TX'),
                'seller_id' => $this->sellerBase['seller_id'],
                'amount' => $param['amount'],
                'bank_name' => $info['bank_name'],
                'bank_no' => $info['bank_no'],
                'bank_sub_name' => $info['bank_sub_name'],
                'status' => 1, // 待审核
                'create_time' => now(),
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('商户提现失败：' . formatError($e));
            return dataReturn(-12, $e->getMessage());
        }

        return dataReturn(0, '提现成功，请耐心等待平台审核');
    }
}