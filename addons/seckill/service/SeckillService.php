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
use app\merchant\validate\SeckillValidate;
use app\common\model\goods\Goods;
use app\common\model\marketing\SeckillTime;
use app\common\service\GoodsSkuService;
use think\db\exception\DbException;
use think\exception\ValidateException;
use think\facade\Db;
use think\Model;

class SeckillService
{
    protected $seckillActivityModel;

    public function __construct()
    {
        $this->seckillActivityModel = new SeckillActivity();
    }

    // 活动状态
    protected $activityStatus = [
        1 => '未开启',
        2 => '进行中',
        3 => '已结束'
    ];
    protected $seckillKey = 'seckill:%u:%s';
    protected $seckillLimitKey = 'seckill_limit:%u';

    /**
     * 秒杀商品列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $name = input('param.name');

        $where = [];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        if (!empty($param['is_show'])) {
            $where[] = ['is_show', '=', $param['is_show']];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        if (!empty($param['type'])) {
            if ($param['type'] == 2) {
                $where[] = ['status', '=', 2]; // 进行中
                $where[] = ['check_status', '=', 2]; // 审合通过
                $where[] = ['is_show', '=', 1]; // 上架
            } else if ($param['type'] == 3) {
                $where[] = ['status', '=', 3]; // 已结束
                $where[] = ['check_status', '=', 2]; // 审合通过
                $where[] = ['is_show', '=', 2]; // 下架
            } else if ($param['type'] == 4) {
                $where[] = ['check_status', '=', 1]; // 待审核
            } else if ($param['type'] == 5) {
                $where[] = ['check_status', '=', 3]; // 待审核
            } else if ($param['type'] == 6) {
                $where[] = ['is_show', '=', 2]; // 下架
            }
        }

        $activityStatus = $this->activityStatus;
        $list = $this->seckillActivityModel->where($where)->with(['sellerInfo'])
            ->order('id desc')->paginate($limit)->each(function ($item) use ($activityStatus) {
                $item->status_txt = $activityStatus[$item->status];
            });

        return dataReturn(0, $this->censusNum(), $list);
    }

    /**
     * 审核秒杀
     * @param array $param
     * @return array
     */
    public function doCheck(array $param): array
    {
        // 审核拒绝
        if ($param['status'] == 2 && empty($param['reason'])) {
            return dataReturn(-10, '请输入拒绝原因');
        }

        try {

            $list = $this->seckillActivityModel->whereIn('id', $param['id'])->select()->toArray();
            foreach ($list as $info) {
                if ($param['status'] == 1) {
                    $progressStatus = 1; // 未开始

                    $now = now();
                    if ($info['start_time'] <= $now && $info['end_time'] > $now) {
                        $progressStatus = 2; // 进行中
                    } else if ($info['end_time'] < $now) {
                        $progressStatus = 3; // 已经结束
                    }

                    $data = [
                        'status' => $progressStatus,
                        'check_status' => 2,
                        'is_show' => 1, // 自动上架
                        'update_time' => now()
                    ];
                } else {
                    $data = [
                        'check_status' => 3, // 审核拒绝
                        'reason' => $param['reason'],
                        'update_time' => now()
                    ];
                }

                $this->seckillActivityModel->where('id', $info['id'])->update($data);
            }
        } catch (\Exception $e) {
            return dataReturn(-11, '审核失败');
        }

        return dataReturn(0, '审核成功');
    }

    /**
     * 强制下架
     * @param array $param
     * @return array
     */
    public function unshelf(array $param): array
    {
        try {
            $this->seckillActivityModel->whereIn('id', $param['id'])->update([
                'is_show' => 2,
                'update_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-10, '下架失败');
        }

        return dataReturn(0, '下架成功');
    }

    /**
     * 强制关闭
     * @param array $param
     * @return array
     */
    public function doClose(array $param): array
    {
        try {
            $this->seckillActivityModel->whereIn('id', $param['id'])->update([
                'is_show' => 3,
                'update_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-10, '关闭失败');
        }

        return dataReturn(0, '关闭成功');
    }

    /**
     * 打开
     * @param array $param
     * @return array
     */
    public function doOpen(array $param): array
    {
        try {
            $this->seckillActivityModel->whereIn('id', $param['id'])->update([
                'check_status' => 1,
                'status' => 1,
                'is_show' => 2,
                'update_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-10, '打开失败');
        }

        return dataReturn(0, '打开成功');
    }

    private function censusNum()
    {
        return [
            'selling' => $this->seckillActivityModel->where([
                ['status', '=', 2],
                ['check_status', '=', 2],
                ['is_show', '=', 1],
            ])->count('id'),
            'store' => $this->seckillActivityModel->where([
                ['status', '=', 3],
                ['check_status', '=', 2],
                ['is_show', '=', 2]
            ])->count('id'),
            'check' => $this->seckillActivityModel->where([
                ['check_status', '=', 1]
            ])->count('id'),
            'refuse' => $this->seckillActivityModel->where([
                ['check_status', '=', 3]
            ])->count('id'),
            'offShelf' => $this->seckillActivityModel->where([
                ['is_show', '=', 2]
            ])->count('id'),
            'close' => $this->seckillActivityModel->where([
                ['is_show', '=', 3]
            ])->count('id'),
        ];
    }

    /**
     * 秒杀信息列表
     * @param array $param
     * @return array
     * @throws DbException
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
     * 秒杀商品详情
     * @param int $id
     * @return array
     */
    public function seckillDetail(int $id): array
    {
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

        $pdf = (new Goods())->where(['id' => $seckillInfo['goods_id']])->value('epdf');


        $extf = str_replace('/storage/Product/', '',$pdf);

        $ext     = pathinfo($extf, PATHINFO_EXTENSION);

        return dataReturn(0, 'success', [
            'content' => $content['content'],
            'goodsRuleMap' => $ruleInfo,
            'pdf'=>$pdf,
            'ext'=>$ext,
            'activity' => [
                // 活动 id：前端下单时要带上它，不再从路由拼
                'id' => $seckillInfo['id'],
                'goods_id' => $seckillInfo['goods_id'],
                'stock' => $seckillInfo['stock'],
                'sales' => $seckillInfo['sales'],
                'spec' => $seckillInfo['goods_rule'],
                'name' => $seckillInfo['name'],
                'pic' => $seckillInfo['pic'],
                // 起止时间：前端用它算「距结束」倒计时与场次文案
                'start_time' => $seckillInfo['start_time'],
                'end_time' => $seckillInfo['end_time'],
                'once_buy_num' => $seckillInfo['once_buy_num'],
                // 累计限购：展示「每人限购 N 件」，下单侧仍由 redis 校验
                'total_buy_num' => $seckillInfo['total_buy_num']
            ],
            'goodsRule' => [
                'rule' => json_decode($seckillInfo['seckill_goods_rule'], true)
            ]
        ]);
    }


    /**
     * 添加秒杀商品
     * @param array $param
     * @return array
     */
    public function addSeckillGoods(array $param): array
    {

        $checkParam = $this->checkParam($param);
        if ($checkParam['code'] != 0) {
            return $checkParam;
        }

        $timeMap = $param['activity_time'];



        Db::startTrans();
        try {

            $ttl = strtotime($timeMap[1]) - time() + 60 * 5; // 有效期
            // 获取活动商品主图
            $picList = (new Goods())->field('slider_image,seller_id')->where('id', $param['goods_id'])->find();


            $activity = [
                'seller_id' => $picList['seller_id']??0,
                'goods_id' => $param['goods_id'],
                'goods_rule' => $param['goods_rule'],
                'pic' => $picList['slider_image']? json_decode($picList['slider_image'], true)[0]:[],
                'name' => $param['name'],
                'desc' => $param['desc'],
                'start_time' => $timeMap[0],
                'end_time' => $timeMap[1],
                'seckill_time_id' => $param['seckill_time_id'],
                'total_buy_num' => $param['total_buy_num'],
                'once_buy_num' => $param['once_buy_num'],
                'seckill_goods_rule' => '[]', // 选择的商品规格(JSON列须为合法JSON)
                'status' => 2, // 开始中
                'check_status' => 2, // 审核通过
                'is_show' => 1, // 上架
                'create_time' => now()
            ];

            $activityRes = $this->seckillActivityModel->insertOne($activity);


            if ($activityRes['code'] != 0) {
                throw new \Exception($activityRes['msg']);
            }

            $redis = getRedisHandler();
            $activityGoods = [];
            $originalPrice = 0;
            $stock = 0;
            $seckillPrice = 0;


            $activityGoods[] = [
                'seller_id' => $picList['seller_id']??0,
                'activity_id' => $activityRes['data'],
                'goods_id' => $param['goods_id'],
                'sku' => '',
                'image' => $param['pic']??'',
                'goods_price' => $param['goods_price'],
                'seckill_price' => $param['seckill_price'],
                'stock' => $param['stock'],
                'create_time' => now()
            ];

            $originalPrice = $param['goods_price'];
            $stock += $param['stock'];
            $seckillPrice = $param['seckill_price'];
            $key = sprintf($this->seckillKey, $activityRes['data'], '');
            $redis->del($key);
            $redis->set($key, $param['stock']);
            $redis->expire($key, $ttl);


            // 设置单次购买数量限制
            $limitKey = sprintf($this->seckillLimitKey, $activityRes['data'], $param['goods_id']);
            $seckillTimeModel = new SeckillTime();
            $startHourInfo = $seckillTimeModel->findOne([
                'id' => $param['seckill_time_id']
            ])['data'];

            $startHour = [];
            $start = $startHourInfo['start_hour'];
            for ($i = 0; $i < $startHourInfo['continue_hour']; $i++) {
                $startHour[] = $start + $i;
            }

            $redis->del($limitKey);
            $redis->setex($limitKey, $ttl, json_encode([
                'once_buy_num' => $param['once_buy_num'],
                'total_buy_num' => $param['total_buy_num'],
                'start_time' => $timeMap[0],
                'end_time' => $timeMap[1],
                'start_hour' => $startHour
            ]));

            // 写入活动商品
            $seckillActivityGoodsModel = new \app\common\model\marketing\SeckillActivityGoods();
            $res = $seckillActivityGoodsModel->insertBatch($activityGoods);
            if ($res['code'] != 0) {
                throw new \Exception($res['msg']);
            }

            $this->seckillActivityModel->updateById([
                'original_price' => $originalPrice,
                'seckill_price' => $seckillPrice,
                'stock' => $stock
            ], $activityRes['data']);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '添加成功');
    }

    /**
     * 编辑秒杀商品
     * @param array $param
     * @return array
     */
    public function editSeckillGoods(array $param): array
    {
        $checkParam = $this->checkParam($param);
        if ($checkParam['code'] != 0) {
            return $checkParam;
        }

        $timeMap = $param['activity_time'];

        Db::startTrans();
        try {

            $ttl = strtotime($timeMap[1]) - time() + 60 * 5; // 有效期

            $info = $this->seckillActivityModel->with('activityGoods')->where('id', $param['id'])->find();

            $seckillTimeModel = new SeckillTime();
            $startHourInfo = $seckillTimeModel->findOne([
                'id' => $param['seckill_time_id']
            ])['data'];

            $startHour = [];
            $start = $startHourInfo['start_hour'];
            for ($i = 0; $i < $startHourInfo['continue_hour']; $i++) {
                $startHour[] = $start + $i;
            }

            // 限制进行中的活动不得更改，防止数据错乱
            if ($info['check_status'] == 2 && $info['is_show'] == 1 &&
                $info['start_time'] < now() && $info['end_time'] > now() && in_array(date('H'), $startHour) &&
                ($info['seckill_time_id'] == $param['seckill_time_id'])) {
                return dataReturn(-1, '该活动时间正在进行中，不可修改');
            }

            // 获取活动商品主图
            $picList = (new Goods())->field('slider_image,seller_id')->where('id', $param['goods_id'])->find();

            $activity = [
                'seller_id' => $picList['seller_id']??0,
                'goods_id' => $param['goods_id'],
                'goods_rule' => $param['goods_rule'],
                'pic' => json_decode($picList['slider_image'], true)[0],
                'name' => $param['name'],
                'desc' => $param['desc'],
                'start_time' => $timeMap[0],
                'end_time' => $timeMap[1],
                'seckill_time_id' => $param['seckill_time_id'],
                'total_buy_num' => $param['total_buy_num'],
                'once_buy_num' => $param['once_buy_num'],
                'status' => ($param['is_show'] == 1) ? 2 : 1,
                'is_show' => $param['is_show'],
                'update_time' => now()
            ];

            $activityRes = $this->seckillActivityModel->updateByWhere($activity, [
                'seller_id' => $picList['seller_id']??0,
                'id' => $param['id']
            ]);
            if ($activityRes['code'] != 0) {
                throw new \Exception($activityRes['msg']);
            }

            $redis = getRedisHandler();
            $activityGoods = [];
            $originalPrice = 0;
            $stock = 0;
            $seckillPrice = 0;
            // 单规格
            if ($param['goods_rule'] == 1) {

                $activityGoods[] = [
                    'seller_id' =>$picList['seller_id']??0,
                    'activity_id' => $param['id'],
                    'goods_id' => $param['goods_id'],
                    'image' => $param['pic'],
                    'seckill_price' => $param['seckill_price'],
                    'goods_price' => $param['goods_price'],
                    'stock' => $param['stock'],
                    'create_time' => now()
                ];

                $originalPrice = $param['goods_price'];
                $stock += $param['stock'];
                $seckillPrice = $param['seckill_price'];
                $key = sprintf($this->seckillKey, $param['id'], '');
                $redis->del($key);
                $redis->set($key, $param['stock']);
                $redis->expire($key, $ttl);
            } else { // 多规格
                // 移除旧的key
                foreach ($info['activityGoods'] as $vo) {
                    $key = sprintf($this->seckillKey, $param['id'], $vo['sku']);
                    $redis->del($key);
                }

                $selectedRules = [];
                foreach ($param['final'] as $k => $vo) {

                    $sku = implode('※', $vo['sku']);
                    $activityGoods[] = [
                        'seller_id' =>$picList['seller_id']??0,
                        'activity_id' => $param['id'],
                        'sku' => $sku,
                        'goods_id' => $vo['goods_id'],
                        'image' => $vo['image'],
                        'goods_price' => $vo['goods_price'],
                        'seckill_price' => $vo['seckill_price'],
                        'stock' => $vo['stock'],
                        'create_time' => now()
                    ];

                    foreach ($vo['sku'] as $key => $v) {
                        $selectedRules[$key][] = $v;
                    }

                    if ($k == 0) {
                        $originalPrice = $vo['goods_price'];
                        $seckillPrice = $vo['seckill_price'];
                    }
                    $stock += $vo['stock'];

                    $key = sprintf($this->seckillKey, $param['id'], $sku);
                    $redis->set($key, $vo['stock']);
                    $redis->expire($key, $ttl);
                }

                // 选中的规格
                foreach ($param['rule'] as $key => $vo) {
                    $param['rule'][$key]['item'] = array_values(array_intersect($vo['item'], $selectedRules[$key]));
                }

                $this->seckillActivityModel->updateById([
                    'seckill_goods_rule' => json_encode($param['rule'])
                ], $param['id']);
            }

            // 设置单次购买数量限制
            $limitKey = sprintf($this->seckillLimitKey, $param['id'], $param['goods_id']);
            $redis->del($limitKey);
            $redis->setex($limitKey, $ttl, json_encode([
                'once_buy_num' => $param['once_buy_num'],
                'total_buy_num' => $param['total_buy_num'],
                'start_time' => $timeMap[0],
                'end_time' => $timeMap[1],
                'start_hour' => $startHour
            ]));

            $seckillActivityGoodsModel = new SeckillActivityGoods();
            // 删除旧的数据
            $seckillActivityGoodsModel->delByWhere([
                'activity_id' => $param['id']
            ]);
            // 写入活动商品
            $res = $seckillActivityGoodsModel->insertBatch($activityGoods);
            if ($res['code'] != 0) {
                throw new \Exception($res['msg']);
            }

            $this->seckillActivityModel->updateById([
                'original_price' => $originalPrice,
                'seckill_price' => $seckillPrice,
                'stock' => $stock,
                'is_show' => 2,
                'check_status' => 1, // 重新审核
            ], $param['id']);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage());
        }

        return dataReturn(0, '编辑成功');
    }

    /**
     * 删除秒杀数据
     * @param int $id
     * @return array
     */
    public function delSeckill(int $id): array
    {
        $info = $this->seckillActivityModel->with('activityGoods')->where('id', $id)->find();

        $seckillTimeModel = new SeckillTime();
        $startHourInfo = $seckillTimeModel->findOne([
            'id' => $info['seckill_time_id']
        ])['data'];

        $startHour = [];
        $start = $startHourInfo['start_hour'];
        for ($i = 0; $i < $startHourInfo['continue_hour']; $i++) {
            $startHour[] = $start + $i;
        }

        // 限制进行中的活动不得更改，防止数据错乱
//        if ($info['start_time'] < now() && $info['end_time'] > now() && in_array(date('H'), $startHour)) {
//            return dataReturn(-1, '该活动正在进行中，不可删除');
//        }

        $redis = getRedisHandler();
        // 移除旧的key
        foreach ($info['activityGoods'] as $vo) {
            $key = sprintf($this->seckillKey,  $info['id'], $vo['sku']);
            $redis->del($key);
        }

        $limitKey = sprintf($this->seckillLimitKey, $info['id'], $info['goods_id']);
        $redis->del($limitKey);

        $this->seckillActivityModel->delById($id);
        $seckillActivityModel = new SeckillActivityGoods();
        $seckillActivityModel->delByWhere([
            'activity_id' => $id
        ]);

        return dataReturn(0, '删除成功');
    }

    /**
     * 获取秒杀的时间
     * @return array
     */
    public function getSeckillTime()
    {
        $seckillTimeModel = new SeckillTime();
        $list = $seckillTimeModel->getAllList([
            'status' => 1
        ], '*', 'sort desc')['data'];

        return dataReturn(0, 'success', [
            'seckill_time' => $list
        ]);
    }


    /**
     * 检测参数
     * @param array $param
     * @return array
     */
    protected function checkParam(array $param): array
    {
        try {

            validate(SeckillValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        if ($param['total_buy_num'] < $param['once_buy_num']) {
            return dataReturn(-9, '购买总是限制不得小于单次购买限制');
        }

        // 单规格
        if ($param['goods_rule'] == 1) {

            if (!isset($param['seckill_price']) || empty($param['seckill_price'])) {
                return dataReturn(-2, '选择的规格，秒杀价应大于等于0');
            }

            if (!is_numeric($param['stock']) || $param['stock'] < 0) {
                return dataReturn(-3, '选择的规格，限量应该大于等于0');
            }

            if ($param['stock'] > $param['goods_stock']) {
                return dataReturn(-4, '限量库存不得大于商品库存');
            }
        } else { // 多规格

            foreach ($param['final'] as $vo) {
                if (!is_numeric($vo['seckill_price']) || $vo['seckill_price'] < 0) {
                    return dataReturn(-6, '选择的规格，秒杀价应大于等于0');
                }

                if (!is_numeric($vo['stock']) || $vo['stock'] < 0) {
                    return dataReturn(-7, '选择的规格，限量应该大于等于0');
                }

                if ($vo['stock'] > $vo['goods_stock']) {
                    return dataReturn(-8, '限量库存不得大于商品库存');
                }
            }
        }

        return dataReturn(0);
    }

    /**
     * 构建编辑参数
     * @param int $activityId
     * @return array
     */
    public function buildEditParam(int $activityId): array
    {
        $seckillTimeModel = new SeckillTime();
        $list = $seckillTimeModel->getAllList([
            'status' => 1
        ], '*', 'sort desc')['data'];

        $activityModel = new SeckillActivity();
        $activityInfo = $activityModel->with(['activityGoods'])->where('id', $activityId)->find();

        // 多规格商品
        if ($activityInfo['goods_rule'] == 2) {
            $ruleList = GoodsSkuService::listByGoods((int) $activityInfo['goods_id']);
            $sku2Stock = [];
            foreach ($ruleList as $vo) {
                $sku2Stock[$vo['sku']] = $vo['stock'];
            }

            foreach ($activityInfo['activityGoods'] as $key => $vo) {
                $activityInfo['activityGoods'][$key]['goods_stock'] = $sku2Stock[$vo['sku']] ?? 0;
            }
        } else { // 单规格商品

            $goodsModel = new Goods();
            $info = $goodsModel->findOne(['id' => $activityInfo['goods_id']])['data'];

            foreach ($activityInfo['activityGoods'] as $key => $vo) {
                $activityInfo['activityGoods'][$key]['goods_stock'] = $info->stock;
            }
        }

        return dataReturn(0, 'success', [
            'seckill_time' => $list,
            'jsonInfo' => $activityInfo['activityGoods']
        ]);
    }


    /**
     * 获取所有秒杀场次
     */
    public function getAllSeckillTimes(): array
    {
        $seckillTimeModel = new SeckillTime();
        $timeList = $seckillTimeModel->where('status', 1)
            ->order('start_hour asc')
            ->select()
            ->toArray();

        return dataReturn(0, 'success', $timeList);
    }

    /**
     * 根据场次ID获取秒杀商品
     */
    public function getSeckillListByTimeId(array $param): array
    {
        $limit = $param['limit'] ?? 8;
        $page = $param['page'] ?? 1;
        $seckillTimeId = $param['seckill_time_id'];

        $seckillModel = new SeckillActivity();

        // 获取当前时间
        $now = now();

        // 获取指定场次的秒杀商品
        $list = $seckillModel->field('id,goods_id,goods_rule,pic,name,original_price,seckill_price,stock,sales,status')
            ->where('check_status', 2)
            ->where('status', 2)
            ->where('is_show', 1)
            ->where('seckill_time_id', $seckillTimeId)
            ->where('start_time', '<', $now)
            ->where('end_time', '>', $now)
            ->paginate([
                'list_rows' => $limit,
                'page' => $page
            ]);

        return dataReturn(0, 'success', [
            'list' => $list->items(),
            'total' => $list->total()
        ]);
    }


}