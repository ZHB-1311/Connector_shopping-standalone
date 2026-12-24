<?php
use app\admin\controller\Base;
namespace app\admin\controller\system;

use think\facade\Db;

class Census extends Base
{
    /**
     * 解析时间范围参数：支持 [start,end] 数组或 "start,end" 字符串，默认近7天。
     */
    private function parseTime($raw): array
    {
        if (is_array($raw) && count($raw) >= 2 && !empty($raw[0]) && !empty($raw[1])) {
            return [$raw[0], $raw[1]];
        }
        if (is_string($raw) && strpos($raw, ',') !== false) {
            $p = explode(',', $raw);
            if (!empty($p[0]) && !empty($p[1])) return [trim($p[0]), trim($p[1])];
        }
        return [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')];
    }

    /**
     * 商品统计：概览指标 + 环比 + 走势图
     */
    public function goods()
    {
        try {
            [$start, $end] = $this->parseTime(input('param.time'));
            $days = (int)((strtotime($end) - strtotime($start)) / 86400) + 1;
            $prevEnd = date('Y-m-d', strtotime($start) - 86400);
            $prevStart = date('Y-m-d', strtotime($prevEnd) - ($days - 1) * 86400);

            $sumFields = 'SUM(goods_views) goods_views, SUM(visitor_num) visitor_num, SUM(add_cart_num) add_cart_num, '
                . 'SUM(order_num) order_num, SUM(pay_num) pay_num, SUM(pay_amount) pay_amount, '
                . 'SUM(cost_amount) cost_amount, SUM(refund_amount) refund_amount, SUM(refund_num) refund_num';

            $cur = Db::name('census_goods')->whereBetween('census_date', [$start, $end])->field($sumFields)->find();
            $prev = Db::name('census_goods')->whereBetween('census_date', [$prevStart, $prevEnd])->field($sumFields)->find();

            $fields = ['goods_views', 'visitor_num', 'add_cart_num', 'order_num', 'pay_num', 'pay_amount', 'cost_amount', 'refund_amount', 'refund_num'];
            $returnData = [];
            foreach ($fields as $f) {
                $returnData[$f] = is_numeric($cur[$f] ?? null) ? (strpos($f, 'amount') !== false ? round((float)$cur[$f], 2) : (int)$cur[$f]) : 0;
            }
            $returnData['visitor_pay_ratio'] = $returnData['visitor_num'] > 0
                ? round($returnData['pay_num'] / $returnData['visitor_num'] * 100, 2) : 0;

            // 环比增长率
            $growData = [];
            foreach ($fields as $f) {
                $c = (float)($cur[$f] ?? 0);
                $p = (float)($prev[$f] ?? 0);
                $growData[$f . '_per'] = $p > 0 ? round(($c - $p) / $p * 100, 2) : 0;
            }
            $curRatio = $returnData['visitor_pay_ratio'];
            $prevRatio = ((float)($prev['visitor_num'] ?? 0)) > 0
                ? round((float)$prev['pay_num'] / (float)$prev['visitor_num'] * 100, 2) : 0;
            $growData['visitor_pay_ratio_per'] = $prevRatio > 0 ? round(($curRatio - $prevRatio) / $prevRatio * 100, 2) : 0;

            // 走势（按日）
            $rows = Db::name('census_goods')->whereBetween('census_date', [$start, $end])
                ->field('census_date, SUM(goods_views) goods_views, SUM(visitor_num) visitor_num, SUM(pay_amount) pay_amount, SUM(refund_amount) refund_amount')
                ->group('census_date')->order('census_date asc')->select()->toArray();
            $byDate = [];
            foreach ($rows as $r) $byDate[$r['census_date']] = $r;
            $timeLine = $goodsViews = $goodsVisit = $payAmount = $refundAmount = [];
            for ($t = strtotime($start); $t <= strtotime($end); $t += 86400) {
                $d = date('Y-m-d', $t);
                $timeLine[] = $d;
                $goodsViews[] = (int)($byDate[$d]['goods_views'] ?? 0);
                $goodsVisit[] = (int)($byDate[$d]['visitor_num'] ?? 0);
                $payAmount[] = round((float)($byDate[$d]['pay_amount'] ?? 0), 2);
                $refundAmount[] = round((float)($byDate[$d]['refund_amount'] ?? 0), 2);
            }

            return jsonReturn(0, 'success', [
                'selectData' => [
                    'time' => [$start, $end],
                    'returnData' => $returnData,
                    'lineData' => compact('timeLine', 'goodsViews', 'goodsVisit', 'payAmount', 'refundAmount'),
                ],
                'growData' => $growData,
            ]);
        } catch (\Exception $e) {
            return jsonReturn(-1, $e->getMessage());
        }
    }

    /**
     * 商品排行
     */
    public function rank()
    {
        try {
            [$start, $end] = $this->parseTime(input('param.time'));
            $type = input('param.type', 'views');
            $allow = ['views', 'visitor_num', 'add_cart_num', 'order_num', 'pay_num', 'pay_amount', 'gross_margin', 'collection_num'];
            if (!in_array($type, $allow, true)) $type = 'views';

            $list = Db::name('census_goods_detail')->whereBetween('census_date', [$start, $end])
                ->field('goods_id, MAX(goods_name) goods_name, SUM(views) views, SUM(visitor_num) visitor_num, '
                    . 'SUM(add_cart_num) add_cart_num, SUM(order_num) order_num, SUM(pay_num) pay_num, '
                    . 'SUM(pay_amount) pay_amount, SUM(gross_margin) gross_margin, SUM(collection_num) collection_num')
                ->group('goods_id')->order($type . ' desc')->limit(20)->select()->toArray();

            $ids = array_column($list, 'goods_id');
            $imgMap = [];
            if ($ids) {
                $goods = Db::name('goods')->whereIn('id', $ids)->field('id, slider_image')->select()->toArray();
                foreach ($goods as $g) {
                    $arr = json_decode($g['slider_image'] ?? '', true);
                    $imgMap[$g['id']] = is_array($arr) && !empty($arr[0]) ? $arr[0] : '';
                }
            }
            foreach ($list as &$row) {
                $row['img'] = $imgMap[$row['goods_id']] ?? '';
                $row['visitor_pay_ratio'] = $row['visitor_num'] > 0 ? round($row['pay_num'] / $row['visitor_num'] * 100, 2) : 0;
                $row['pay_amount'] = round((float)$row['pay_amount'], 2);
                $row['gross_margin'] = round((float)$row['gross_margin'], 2);
            }
            unset($row);

            return jsonReturn(0, 'success', ['time' => [$start, $end], 'list' => $list]);
        } catch (\Exception $e) {
            return jsonReturn(-1, $e->getMessage());
        }
    }

    public function index()
    {
        try {
            $data = [
                'user_count' => (int)Db::name('user')->count(),
                'seller_count' => (int)Db::name('seller')->count(),
                'goods_count' => (int)Db::name('goods')->where('is_del', 2)->count(),
                'order_count' => (int)Db::name('order')->count(),
                'order_amount' => (float)Db::name('order')->where('pay_status', '>=', 2)->sum('pay_price'),
                'today_orders' => (int)Db::name('order')->whereTime('create_time', 'today')->count(),
                'today_amount' => (float)Db::name('order')->whereTime('create_time', 'today')->where('pay_status', '>=', 2)->sum('pay_price'),
            ];
            return jsonReturn(0, 'success', $data);
        } catch (\Exception $e) {
            return jsonReturn(-1, $e->getMessage());
        }
    }

    public function search()
    {
        $keyword = trim(input('param.keyword', ''));
        if (empty($keyword)) {
            return jsonReturn(0, 'success', ['users' => [], 'orders' => [], 'goods' => []]);
        }
        try {
            $data = [
                'users' => Db::name('user')->where('nickname|phone', 'like', '%' . $keyword . '%')->limit(10)->select()->toArray(),
                'orders' => Db::name('order')->where('order_no|pay_order_no', 'like', '%' . $keyword . '%')->limit(10)->select()->toArray(),
                'goods' => Db::name('goods')->where('name|sku', 'like', '%' . $keyword . '%')->where('is_del', 2)->limit(10)->select()->toArray(),
            ];
            return jsonReturn(0, 'success', $data);
        } catch (\Exception $e) {
            return jsonReturn(-1, $e->getMessage());
        }
    }
}
