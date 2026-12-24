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
use think\facade\Db;

class HomeService
{
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));

    }

    /**
     * 销售金额数据
     * @return array
     */
    public function sellAmountData(): array
    {
        try {

            // 今日销售额
            $orderModel = new Order();
            $day = date('Y-m-d');
            $yesterdayData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $day, $day . ' 23:59:59'
            ])->sum('pay_price');
            $yesterdayData = round($yesterdayData, 2);

            // 日销售环比
            $beforeYesterday = date('Y-m-d', strtotime('-1 day'));
            $beforeYesterdayData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $beforeYesterday, $beforeYesterday . ' 23:59:59'
            ])->sum('pay_price'); // 前天销售额
            if ($yesterdayData == 0) {
                $dayRatio = '--';
            } else {
                $dayRatio = round((($yesterdayData - $beforeYesterdayData) / $yesterdayData) * 100, 2);
            }

            // 周环比销售
            $weekDate = date('Y-m-d', strtotime('-7 day'));
            $weekData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $weekDate, $day . ' 23:59:59'
            ])->sum('pay_price'); // 上周销售额

            $preWeekDateStart = date('Y-m-d', strtotime('-14 day'));
            $preWeekDateEnd = date('Y-m-d', strtotime('-8 day'));
            $preWeekData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $preWeekDateStart, $preWeekDateEnd . ' 23:59:59'
            ])->sum('pay_price'); // 上上周销售额
            if ($weekData == 0) {
                $weekRatio = '--';
            } else {
                $weekRatio = round((($weekData - $preWeekData) / $weekData) * 100, 2);
            }

            // 本月销售额
            $monthData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->where('create_time', '>', date('Y-m-01') . ' 00:00:00')->sum('pay_price');
            $monthData = round($monthData, 2);
            $yesterdayData = round($yesterdayData, 2);
            $data = compact('yesterdayData', 'dayRatio', 'weekRatio', 'monthData');

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, 'success', $data);
    }

    /**
     * 订单数据
     * @return array
     */
    public function orderData(): array
    {
        try {

            // 今日订单量
            $orderModel = new Order();
            $day = date('Y-m-d');
            $yesterdayData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $day, $day . ' 23:59:59'
            ])->count('id');
            $yesterdayData = round($yesterdayData, 2);

            // 日订单量
            $beforeYesterday = date('Y-m-d', strtotime('-1 day'));
            $beforeYesterdayData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $beforeYesterday, $beforeYesterday . ' 23:59:59'
            ])->count('id'); // 前天订单量
            if ($yesterdayData == 0) {
                $dayRatio = '--';
            } else {
                $dayRatio = round((($yesterdayData - $beforeYesterdayData) / $yesterdayData) * 100, 2);
            }

            // 周环比订单量
            $weekDate = date('Y-m-d', strtotime('-7 day'));
            $weekData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $weekDate, $day . ' 23:59:59'
            ])->count('id'); // 上周订单量

            $preWeekDateStart = date('Y-m-d', strtotime('-14 day'));
            $preWeekDateEnd = date('Y-m-d', strtotime('-8 day'));
            $preWeekData = $orderModel->where('pay_status', 2)
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->whereBetween('create_time', [
                $preWeekDateStart, $preWeekDateEnd . ' 23:59:59'
            ])->count('id'); // 上上周订单量
            if ($weekData == 0) {
                $weekRatio = '--';
            } else {
                $weekRatio = round((($weekData - $preWeekData) / $weekData) * 100, 2);
            }

            // 本月订单量
            $monthData = $orderModel->where('pay_status', 2)->where('seller_id', $this->sellerBase['seller_id'])
                ->where('create_time', '>', date('Y-m-01') . ' 00:00:00')->count('id');
            $monthData = round($monthData, 2);
            $data = compact('yesterdayData', 'dayRatio', 'weekRatio', 'monthData');

        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, 'success', $data);
    }

    /**
     * 最近15日订单数据
     * @return array
     */
    public function fifteenDayOrderData(): array
    {
        $start = date('Y-m-d', strtotime('-15 days'));
        $orderNumData = [];
        $orderAmountData = [];
        $timeLine = [];

        for ($i = 15; $i > 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $orderNumData[$day] = 0;
            $orderAmountData[$day] = 0;
            $timeLine[] = $day;
        }

        $orderModel = new Order();
        $res = $orderModel->field('DATE_FORMAT(create_time, "%Y-%m-%d") as `day`,count(*) as t_total,sum(pay_price) as amount')
            ->where('seller_id', $this->sellerBase['seller_id'])
            ->where('pay_status', 2)
            ->where('create_time', '>', $start)
            ->where('create_time', '<', date('Y-m-d') . ' 23:59:59')
            ->group('DATE_FORMAT(create_time, "%Y-%m-%d")')
            ->select();

        if (!empty($res)) {
            foreach ($res as $vo) {
                if (isset($orderNumData[$vo['day']])) {
                    $orderNumData[$vo['day']] = $vo['t_total'];
                    $orderAmountData[$vo['day']] = $vo['amount'];
                }
            }
        }

        return dataReturn(0, 'success', [
            'timeLine' =>  $timeLine,
            'numData' => array_values($orderNumData),
            'amountData' => array_values($orderAmountData),
        ]);
    }

    /**
     * 修改密码
     * @param array $param
     * @return array
     */
    public function editPassword(array $param) : array
    {
        if (empty($param['old_pwd']) || empty($param['new_pwd'])) {
            return dataReturn(-3, '旧密码或新密码不能为空');
        }

        // 当前登录商户的 id 来自 JWT（商户端 JWT 的 id 就是 sp_seller.id）
        $adminInfo = getUserInfo(config('shop.jwt_mer_key'));
        // 用原生 SQL 读，避免模型字段缓存里没有 password/salt
        $rows = Db::query('SELECT id, password, salt FROM sp_seller WHERE id = ? LIMIT 1', [(int) $adminInfo['id']]);
        $info = $rows[0] ?? null;
        if (empty($info)) {
            return dataReturn(-1, '商户信息不存在');
        }

        // 校验旧密码：salt 为空时 makePassword 内部取 config('shop.salt')
        if ((string) $info['password'] !== makePassword($param['old_pwd'], $info['salt'] ?? '')) {
            return dataReturn(-2, '旧密码错误');
        }

        // 新密码：重新生成独立 salt 后写回 sp_seller
        $salt = uniqid();
        Db::execute(
            'UPDATE sp_seller SET password = ?, salt = ? WHERE id = ?',
            [makePassword($param['new_pwd'], $salt), $salt, (int) $info['id']]
        );

        return dataReturn(0, '修改成功');
    }
}