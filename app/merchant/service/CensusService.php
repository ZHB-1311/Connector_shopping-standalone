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

use addons\census\model\CensusGoods;
use addons\census\model\CensusGoodsDetail;
use DateTime;

class CensusService
{
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
    }

    /**
     * 商品统计详情
     * @param array $param
     * @return array
     */
    public function goodsInfo(array $param) : array
    {
        try {

            $time = $param['time'] ?? [];
            if (empty($time)) {
                $time = [date('Y-m-d', strtotime('-1 month')), date('Y-m-d')];
            }

            $selectData = $this->getDataBetweenData($time);
            if ($selectData['code'] != 0) {
                throw new \Exception($selectData['msg']);
            }
            $selectData = $selectData['data'];

            // 环比数据
            $diffDay = (strtotime($time[1]) - strtotime($time[0])) / 86400;
            $startDate = date("Y-m-d", strtotime("-" . ($diffDay + 1) . " days", strtotime($time[0])));
            $endDate = date("Y-m-d", strtotime("+" . $diffDay . " days", strtotime($startDate)));
            $timePer = [$startDate, $endDate];
            $perData = $this->getDataBetweenData($timePer);
            if ($perData['code'] != 0) {
                throw new \Exception($perData['msg']);
            }
            $perData = $perData['data']['returnData'];
            $newData = $selectData['returnData'];
            $growData['add_cart_num_per'] = ($perData['add_cart_num'] == 0) ? 0 : round((($newData['add_cart_num'] - $perData['add_cart_num']) / $perData['add_cart_num']), 2) * 100;
            $growData['cost_amount_per'] = ($perData['cost_amount'] == 0) ? 0 : round((($newData['cost_amount'] - $perData['cost_amount']) / $perData['cost_amount']), 2) * 100;
            $growData['goods_views_per'] = ($perData['goods_views'] == 0) ? 0 : round((($newData['goods_views'] - $perData['goods_views']) / $perData['goods_views']), 2) * 100;
            $growData['order_num_per'] = ($perData['order_num'] == 0) ? 0 : round((($newData['order_num'] - $perData['order_num']) / $perData['order_num']), 2) * 100;
            $growData['pay_amount_per'] = ($perData['pay_amount'] == 0) ? 0 : round((($newData['pay_amount'] - $perData['pay_amount']) / $perData['pay_amount']), 2) * 100;
            $growData['pay_num_per'] = ($perData['pay_num'] == 0) ? 0 : round((($newData['pay_num'] - $perData['pay_num']) / $perData['pay_num']), 2) * 100;
            $growData['refund_amount_per'] = ($perData['refund_amount'] == 0) ? 0 : round((($newData['refund_amount'] - $perData['refund_amount']) / $perData['refund_amount']), 2) * 100;
            $growData['refund_num_per'] = ($perData['refund_num'] == 0) ? 0 : round((($newData['refund_num'] - $perData['refund_num']) / $perData['refund_num']), 2) * 100;
            $growData['visitor_num_per'] = ($perData['visitor_num'] == 0) ? 0 : round((($newData['visitor_num'] - $perData['visitor_num']) / $perData['visitor_num']), 2) * 100;
            $growData['visitor_pay_ratio_per'] = ($perData['visitor_pay_ratio'] == 0) ? 0 : round((($newData['visitor_pay_ratio'] - $perData['visitor_pay_ratio']) / $perData['visitor_pay_ratio']), 2) * 100;
        } catch (\Exception $e) {
            return dataReturn(-2, $e->getMessage());
        }

        return dataReturn(0, 'success', compact('selectData', 'growData'));
    }

    /**
     * 商品排行榜
     * @param array $param
     * @return array
     */
    public function getRankList(array $param) : array
    {
        try {

            $time = $param['time'] ?? [];
            $order = $param['type'];
            if (empty($time)) {
                $time = [date('Y-m-d', strtotime('-1 month')), date('Y-m-d')];
            }

            $where[] = ['census_date', '>=', $time[0]];
            $where[] = ['census_date', '<=', $time[1]];
            $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];

            $field = 'goods_id,min(goods_name),sum(views) as views,sum(visitor_num) as visitor_num,sum(add_cart_num) as add_cart_num,';
            $field .= 'sum(order_num) as order_num,sum(pay_num) as pay_num,sum(pay_amount) as pay_amount,sum(cost_amount) as cost_amount,sum(collection_num) as collection_num';

            $query = (new CensusGoodsDetail())->field($field)->with(['goodsInfo'])
                ->where($where)->group('goods_id');
            if (!empty($order)) {
                $query = $query->order($order . ' desc');
            }
            $list = $query->limit(20)->select();

            foreach ($list as $key => $vo) {
                $list[$key]['img'] = json_decode($vo['goodsInfo']['slider_image'], true)[0];
                $list[$key]['gross_margin'] = ($vo['pay_amount'] == 0) ? 0 : round(($vo['pay_amount'] - $vo['cost_amount']) / $vo['pay_amount'], 2) * 100 . '%';
                $list[$key]['visitor_pay_ratio'] = ($vo['visitor_num'] == 0) ? 0 : round($vo['pay_num'] / $vo['visitor_num'], 2) * 100 . '%';
            }

        } catch (\Exception $e) {
            return dataReturn(-2, $e->getMessage());
        }

        return dataReturn(0, 'success', compact('list', 'time'));
    }

    /**
     * 获取统计数据
     * @param array $time
     * @return array
     */
    protected function getDataBetweenData(array $time) : array
    {
        try {

            $where[] = ['census_date', '>=', $time[0]];
            $where[] = ['census_date', '<=', $time[1]];
            $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
            $goodsList = (new CensusGoods())->where($where)->select();
            $returnData = [
                'goods_views' => 0,
                'visitor_num' => 0,
                'add_cart_num' => 0,
                'order_num' => 0,
                'pay_num' => 0,
                'pay_amount' => 0,
                'cost_amount' => 0,
                'refund_amount' => 0,
                'refund_num' => 0
            ];

            $timeLine = generateDateRange(new DateTime($time[0]), new DateTime($time[1]));
            $lineData = [
                'timeLine' => $timeLine,
                'goodsViews' => [],
                'goodsVisit' => [],
                'payAmount' => [],
                'refundAmount' => []
            ];

            foreach ($timeLine as $vo) {
                $lineData['goodsViews'][] = 0;
                $lineData['goodsVisit'][] = 0;
                $lineData['payAmount'][] = 0;
                $lineData['refundAmount'][] = 0;
            }

            foreach ($goodsList as $vo) {
                $returnData['goods_views'] += $vo['goods_views'];
                $returnData['visitor_num'] += $vo['visitor_num'];
                $returnData['add_cart_num'] += $vo['add_cart_num'];
                $returnData['order_num'] += $vo['order_num'];
                $returnData['pay_num'] += $vo['pay_num'];
                $returnData['pay_amount'] += $vo['pay_amount'];
                $returnData['cost_amount'] += $vo['cost_amount'];
                $returnData['refund_amount'] += $vo['refund_amount'];
                $returnData['refund_num'] += $vo['refund_num'];

                $index = array_search($vo['census_date'], $timeLine);
                $lineData['goodsViews'][$index] = $vo['goods_views'];
                $lineData['goodsVisit'][$index] = $vo['visitor_num'];
                $lineData['payAmount'][$index] = $vo['pay_amount'];
                $lineData['refundAmount'][$index] = $vo['refund_amount'];
            }

            $returnData['pay_amount'] = round($returnData['pay_amount'], 2);
            $returnData['cost_amount'] = round($returnData['cost_amount'], 2);
            $returnData['refund_amount'] = round($returnData['refund_amount'], 2);
            $returnData['visitor_pay_ratio'] = ($returnData['visitor_num'] == 0) ? 0 : round($returnData['pay_num'] / $returnData['visitor_num'], 2) * 100;

            return dataReturn(0, 'success', compact('returnData', 'time', 'lineData'));
        } catch (\Exception $e) {
            return dataReturn(-5, $e->getMessage());
        }
    }
}