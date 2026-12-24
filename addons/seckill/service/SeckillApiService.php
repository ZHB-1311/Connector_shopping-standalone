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

namespace addons\seckill\service;

use addons\seckill\model\SeckillActivity;
use addons\seckill\model\SeckillActivityGoods;
use think\facade\Db;

class SeckillApiService
{
    /**
     * 秒杀列表
     * @param array $param
     * @return array
     */
    public function getSeckillList(array $param): array
    {
        $limit = $param['limit'];
        $checkTime = $param['time'];

        $seckillTimeModel = new SeckillTimeService();
        $timeList = $seckillTimeModel->getTimeList()['data']->toArray();

        $nowHour = empty($checkTime) ? date('H') : intval(date('H', strtotime($checkTime)));
        $seckillHour = 0;
        $seckillTimeId = 0;
        $active = 0;
        $endHour = 0;
        $timeLine = [];
        // 限制显示4条
        $offsetLimit = 4;
        $realHour = date('H');

        // 按限制条数整理数据
        $finalTimeLine = [];
        $slices = ceil(count($timeList) / $offsetLimit);
        for ($i = 0; $i < $slices; $i++) {
            $finalTimeLine[] = array_slice($timeList, $i * $offsetLimit, $offsetLimit);
        }

        $hasMatch = false;
        foreach ($finalTimeLine as $v) {

            foreach ($v as $key => $vo) {

                if ($nowHour >= $vo['start_hour'] && $nowHour < ($vo['start_hour'] + $vo['continue_hour'])) {
                    $seckillTimeId = $vo['id'];
                    $seckillHour = $vo['start_hour'];

                    $active = $key;
                    $endHour = $vo['start_hour'] + $vo['continue_hour'];

                    foreach ($v as $time => $val) {
                        $realHour = intval($realHour);
                        $runTime = $val['start_hour'] + $val['continue_hour'];
                        $hour = $val['start_hour'] < 10 ? '0' . $val['start_hour'] : $val['start_hour'];
                        $hour .= ':00';
                        $timeLine[$time]['start_hour'] = $hour;

                        if ($realHour >= $val['start_hour'] && $realHour < $runTime) {
                            $timeLine[$time]['status'] = 2; // 进行中
                        } else if ($realHour >= $runTime) {
                            $timeLine[$time]['status'] = 3; // 已结束
                        } else {
                            $timeLine[$time]['status'] = 1; // 未开始
                        }
                    }
                    $hasMatch = true;
                    break;
                }
            }

            if ($hasMatch) {
                break;
            }
        }

        $seckillModel = new SeckillActivity();
        $list = $seckillModel->field('id,goods_id,goods_rule,pic,name,original_price,seckill_price,stock,sales,status')
            ->where('check_status', 2)
            ->where('status', 2)->where('is_show', 1)
            ->where('seckill_time_id', $seckillTimeId)
            ->where('start_time', '<', now())
            ->where('end_time', '>', now())
            ->paginate($limit);

        return dataReturn(0, 'success', [
            'start_hour' => $seckillHour,
            'active' => $active,
            'endHour' => date('Y-m-d ') . $endHour . ':00:00',
            'list' => $list,
            'time_line' => $timeLine
        ]);
    }

    /**
     * 秒杀详情
     * @param int $id
     * @return array
     */
    public function seckillDetail(int $id = 0): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '参数错误');
        }
        // 检测秒杀参数的合法性
        $res = (new OrderService())->checkSeckill($id);
        if ($res['code'] != 0) {
            return $res;
        }

        $seckillInfo = $res['data']['info'];
        // 规格信息
        $ruleInfo = (new SeckillActivityGoods())->getAllList([
            ['goods_id', '=', $seckillInfo['goods_id']],
            ['activity_id', '=', $id],
            ['stock', '>=', 0]
        ], 'goods_price,image,sales,seckill_price,sku,stock', 'id asc')['data'];
        // 商品详情
        $content = ['content' => Db::name('goods')->where('id', $seckillInfo['goods_id'])->value('content') ?? ''];

        return dataReturn(0, 'success', [
            'content' => $content['content'],
            'goodsRuleMap' => $ruleInfo,
            'activity' => [
                'goods_id' => $seckillInfo['goods_id'],
                'stock' => $seckillInfo['stock'],
                'sales' => $seckillInfo['sales'],
                'spec' => $seckillInfo['goods_rule'],
                'name' => $seckillInfo['name'],
                'once_buy_num' => $seckillInfo['once_buy_num']
            ],
            'goodsRule' => [
                'rule' => json_decode($seckillInfo['seckill_goods_rule'], true)
            ]
        ]);
    }
}