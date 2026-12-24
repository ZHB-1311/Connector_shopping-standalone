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

namespace app\admin\service;

use app\common\model\seller\SellerWithdrawLog;
use app\common\model\user\UserBalanceRecharge;

class FinanceService
{
    /**
     * 充值记录
     * @param array $param
     * @return array
     */
    public function rechargeLog(array $param) : array
    {
        $where = [];
        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['user_id'])) {
            $where[] = ['user_id', '=', $param['user_id']];
        }

        if (!empty($param['date'])) {
            $where[] = ['create_time', '>=', $param['date'] . ' 00:00:00'];
            $where[] = ['create_time', '<=', $param['date'] . ' 23:59:59'];
        }

        $list = (new UserBalanceRecharge())->getPageList(intval($param['limit'] ?? 20), $where)['data'];

        return dataReturn(0, 'success', $list);
    }

    /**
     * 提现记录
     * @param array $param
     * @return array
     */
    public function getWithdrawLog(array $param) : array
    {
        $where = [];
        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        if (!empty($param['order_no'])) {
            $where[] = ['order_no', '=', $param['order_no']];
        }

        if (!empty($param['date'])) {
            $where[] = ['create_time', '>=', $param['date'] . ' 00:00:00'];
            $where[] = ['create_time', '<=', $param['date'] . ' 23:59:59'];
        }

        $list = (new SellerWithdrawLog())->with(['sellerInfo'])->where($where)->paginate(intval($param['limit'] ?? 20));
        return dataReturn(0, 'success', $list);
    }

    /**
     * 打款审核
     * @param array $param
     * @return array
     */
    public function check(array $param) : array
    {
        return (new SellerWithdrawLog())->updateByWhere([
            'status' => $param['status'],
            'remark' => $param['remark'],
            'update_time' => now()
        ] , [
            ['id', 'in', $param['ids']]
        ]);
    }
}