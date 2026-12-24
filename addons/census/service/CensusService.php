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
namespace addons\census\service;

use addons\census\model\CensusGoods;
use addons\census\model\CensusGoodsDetail;
use DateTime;
use think\facade\Db;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class CensusService
{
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

    // buildRecordWhere：按时间区间和搜索词构造查询条件，明细列表与 Excel 导出共用
    private function buildRecordWhere(array $param): array
    {
        $rawTime = $param['time'] ?? [];
        $time = is_array($rawTime)
            ? array_values(array_filter($rawTime, fn($v) => is_scalar($v) && (string)$v !== ''))
            : [];

        $where = [];
        if (count($time) >= 2) {
            $start = strlen((string)$time[0]) > 10 ? (string)$time[0] : $time[0] . ' 00:00:00';
            $end   = strlen((string)$time[1]) > 10 ? (string)$time[1] : $time[1] . ' 23:59:59';
            $where[] = ['create_time', '>=', $start];
            $where[] = ['create_time', '<=', $end];
        }
        $word = trim((string)($param['word'] ?? ''));
        if ($word !== '') {
            $where[] = ['word', 'like', '%' . $word . '%'];
        }
        // has_result：导出弹窗的「有/无结果」；'0' 是有效值，不能用 empty 判断，否则「无结果」会被丢掉
        $hasResult = isset($param['has_result']) ? (string)$param['has_result'] : '';
        if ($hasResult === '0' || $hasResult === '1') {
            $where[] = ['has_result', '=', (int)$hasResult];
        }
        // num_min / num_max：导出弹窗的「搜索次数」区间；非数字直接忽略，空串不等于 0
        if (isset($param['num_min']) && $param['num_min'] !== '' && is_numeric($param['num_min'])) {
            $where[] = ['num', '>=', max(0, (int)$param['num_min'])];
        }
        if (isset($param['num_max']) && $param['num_max'] !== '' && is_numeric($param['num_max'])) {
            $where[] = ['num', '<=', max(0, (int)$param['num_max'])];
        }
        $userId = trim((string)($param['user_id'] ?? ''));
        if ($userId !== '') {
            $where[] = ['user_id', '=', (int)$userId];
        }
        // data_type：1=商品数据 2=商户数据；0 或空串表示全部，不筛选
        $dataType = isset($param['data_type']) ? (int)$param['data_type'] : 0;
        if (in_array($dataType, [1, 2], true)) {
            $where[] = ['data_type', '=', $dataType];
        }
        return $where;
    }

    // getRecordList：按时间区间和搜索词分页查询 sp_user_search 明细，返回 { list, total, time }
    public function getRecordList(array $param): array
    {
        $page  = max(1, (int)($param['page'] ?? 1));
        $limit = min(100, max(1, (int)($param['limit'] ?? 20)));
        $where = $this->buildRecordWhere($param);

        $total = Db::name('user_search')->where($where)->count();
        // num_order 只接受 asc/desc 两个白名单值，避免把前端参数直接拼进 SQL
        $numOrder = strtolower(trim((string)($param['num_order'] ?? '')));
        // 同词合并后 create_time 会被刷新成最近一次搜索时间，按它倒序才让刚搜过的词排前面（id 只反映词首次出现顺序）
        $orderBy = 'create_time desc, id desc';
        if ($numOrder === 'asc' || $numOrder === 'desc') {
            $orderBy = 'num ' . $numOrder . ', create_time desc, id desc';
        }
        $list = Db::name('user_search')
            ->where($where)
            ->field('id,word,user_id,create_time,has_result,num,data_type')
            ->order($orderBy)
            ->page($page, $limit)
            ->select()
            ->toArray();

        $rawTime = $param['time'] ?? [];
        $time = is_array($rawTime)
            ? array_values(array_filter($rawTime, fn($v) => is_scalar($v) && (string)$v !== ''))
            : [];

        return dataReturn(0, 'success', [
            'list'  => $list,
            'total' => $total,
            'time'  => count($time) >= 2 ? [$time[0], $time[1]] : []
        ]);
    }

    // removeRecords：按传入 id 删除搜索记录，单次最多 200 条；不提供全表清空能力
    public function removeRecords(array $param): array
    {
        $raw = $param['ids'] ?? [];
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        if (!is_array($raw)) {
            return dataReturn(-1, '参数错误');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($v) => $v > 0)));
        if (empty($ids)) {
            return dataReturn(-1, '请选择要删除的记录');
        }
        if (count($ids) > 200) {
            return dataReturn(-1, '单次最多删除 200 条');
        }
        $deleted = Db::name('user_search')->whereIn('id', $ids)->delete();
        return dataReturn(0, 'success', ['deleted' => $deleted]);
    }

    // buildExportContent：按当前筛选条件把搜索记录生成 xlsx 内容，供后台导出 Excel
    public function buildExportContent(array $param): string
    {
        $rows = Db::name('user_search')
            ->where($this->buildRecordWhere($param))
            ->field('id,word,user_id,create_time,has_result,num,data_type')
            ->order('create_time desc, id desc')
            ->limit(20000)
            ->select()
            ->toArray();
        if (empty($rows)) {
            return '';
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('搜索记录');
        $headers = ['ID', '搜索词', '搜索次数', '用户ID', '创建时间', '数据类型', '搜索结果'];
        foreach ($headers as $i => $title) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($i + 1) . '1',
                $title,
                DataType::TYPE_STRING
            );
        }
        foreach (['A' => 10, 'B' => 40, 'C' => 10, 'D' => 12, 'E' => 22, 'F' => 12, 'G' => 12] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $r = 2;
        foreach ($rows as $row) {
            $values = [
                (string)$row['id'],
                (string)($row['word'] ?? ''),
                (string)(int)($row['num'] ?? 1),
                (string)$row['user_id'],
                (string)$row['create_time'],
                ((int)($row['data_type'] ?? 1) === 2 ? '商户数据' : '商品数据'),
                ((int)($row['has_result'] ?? 0) === 1 ? '有' : '无')
            ];
            foreach ($values as $i => $value) {
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($i + 1) . $r,
                    $value,
                    DataType::TYPE_STRING
                );
            }
            $r++;
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string)ob_get_clean();
        $spreadsheet->disconnectWorksheets();
        return $content;
    }
}
