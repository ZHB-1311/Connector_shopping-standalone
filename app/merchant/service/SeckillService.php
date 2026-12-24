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

use app\common\model\marketing\SeckillActivity;
use app\common\model\marketing\SeckillActivityGoods;
use app\common\model\marketing\SeckillTime;
use app\merchant\validate\SeckillValidate;
use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use think\exception\ValidateException;
use think\facade\Db;

class SeckillService
{
    protected $sellerBase;
    protected $seckillActivityModel;

    // 活动状态
    protected $activityStatus = [
        1 => '未开启',
        2 => '进行中',
        3 => '已结束'
    ];

    // 秒杀的商品规格key %u: activity_id, %u: sku
    protected $seckillKey = 'seckill:%u:%s';

    // 秒杀限制信息key %u: activity_id
    protected $seckillLimitKey = 'seckill_limit:%u';

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->seckillActivityModel = new SeckillActivity();
    }

    /**
     * 秒杀商品列表
     * @param array $param
     * @return array
     */
    public function getList(array $param): array
    {
        // 一键关闭过期的
        $this->seckillActivityModel->updateByWhere([
            'status' => 3, // 已结束
            'update_time' => now()
        ], [
            ['end_time', '<', date('Y-m-d H:i:s')],
            ['status', '=', 1],
            ['is_show', '=', 1]
        ]);

        $limit = $param['limit'];
        $name = input('param.name');

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if (!empty($param['type'])) {
            if ($param['type'] == 2) {
                $where[] = ['status', '=', 2]; // 进行中
                $where[] = ['check_status', '=', 2]; // 审合通过
                $where[] = ['is_show', '=', 1]; // 上架
            } else if ($param['type'] == 3) {
                $where[] = ['status', '=', 3]; // 已结束
                $where[] = ['check_status', '=', 2]; // 审合通过
                $where[] = ['is_show', '=', 1]; // 上架
            } else if ($param['type'] == 4) {
                $where[] = ['check_status', '=', 1]; // 待审核
            } else if ($param['type'] == 5) {
                $where[] = ['check_status', '=', 3]; // 待审核
            } else if ($param['type'] == 6) {
                $where[] = ['is_show', '=', 2]; // 下架
            }
        }

        $activityStatus = $this->activityStatus;
        $list = $this->seckillActivityModel->where($where)->order('id desc')->paginate($limit)->each(function ($item) use ($activityStatus) {
            $item->status_txt = $activityStatus[$item->status];
        });
        return dataReturn(0, $this->censusNum(), $list);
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
            $picList = (new Goods())->field('slider_image')->where('seller_id', $this->sellerBase['seller_id'])
                ->where('id', $param['goods_id'])->find();

            $activity = [
                'seller_id' => $this->sellerBase['seller_id'],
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
                'seckill_goods_rule' => '', // 选择的商品规格
                'status' => 1, // 未开始
                'check_status' => 1, // 待审核
                'is_show' => 2, // 下架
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
            // 单规格商品
            if ($param['goods_rule'] == 1) {

                $activityGoods[] = [
                    'seller_id' => $this->sellerBase['seller_id'],
                    'activity_id' => $activityRes['data'],
                    'goods_id' => $param['goods_id'],
                    'sku' => '',
                    'image' => $param['pic'],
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
            } else {
                // 多规格商品
                $selectedRules = [];
                foreach ($param['final'] as $k => $vo) {

                    $sku = implode('※', $vo['sku']);
                    $activityGoods[] = [
                        'seller_id' => $this->sellerBase['seller_id'],
                        'activity_id' => $activityRes['data'],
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

                    $key = sprintf($this->seckillKey, $activityRes['data'], $sku);
                    $redis->del($key);
                    $redis->set($key, $vo['stock']);
                    $redis->expire($key, $ttl);
                }

                // 选中的规格
                foreach ($param['rule'] as $key => $vo) {
                    $param['rule'][$key]['item'] = array_values(array_intersect($vo['item'], $selectedRules[$key]));
                }

                $this->seckillActivityModel->updateById([
                    'seckill_goods_rule' => json_encode($param['rule'])
                ], $activityRes['data']);
            }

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
            $seckillActivityGoodsModel = new SeckillActivityGoods();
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
            $picList = (new Goods())->field('slider_image')->where('id', $param['goods_id'])
                ->where('seller_id', $this->sellerBase['seller_id'])->find();

            $activity = [
                'seller_id' => $this->sellerBase['seller_id'],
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
                'seller_id' => $this->sellerBase['seller_id'],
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
                    'seller_id' => $this->sellerBase['seller_id'],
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
                        'seller_id' => $this->sellerBase['seller_id'],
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
        $info = $this->seckillActivityModel->with('activityGoods')->where('id', $id)->where('seller_id', $this->sellerBase['seller_id'])->find();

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
        if ($info['start_time'] < now() && $info['end_time'] > now() && in_array(date('H'), $startHour)) {
            return dataReturn(-1, '该活动正在进行中，不可删除');
        }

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
     *
     * @param array $param
     * @return array
     */
    public function shelf(array $param): array
    {
        $where[] = ['id', '=', $param['id']];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];

        $info = $this->seckillActivityModel->where($where)->find();
        if (empty($info)) {
            return dataReturn(-10, '信息错误');
        }

        // 上架
        if ($param['is_show'] == 1) {
            if ($info['check_status'] != 2) {
                return dataReturn(-11, '该活动尚未审核通过，不可上架');
            }

            if ($info['status'] == 3) {
                return dataReturn(-12, '该活动已经结束了，不可上架');
            }

            $this->seckillActivityModel->where($where)->update([
                'is_show' => 1,
                'update_time' => now()
            ]);
        } else { // 下架

            if ($info['check_status'] != 2) {
                return dataReturn(-11, '该活动尚未审核通过，无需操作');
            }

            $this->seckillActivityModel->where($where)->update([
                'is_show' => 2,
                'update_time' => now()
            ]);
        }

        return dataReturn(0, '操作成功');
    }

    private function censusNum()
    {
        return [
            'selling' => $this->seckillActivityModel->where([
                ['status', '=', 2],
                ['check_status', '=', 2],
                ['is_show', '=', 1],
                ['seller_id', '=', $this->sellerBase['seller_id']]
            ])->count('id'),
            'store' => $this->seckillActivityModel->where([
                ['status', '=', 3],
                ['check_status', '=', 2],
                ['is_show', '=', 1],
                ['seller_id', '=', $this->sellerBase['seller_id']]
            ])->count('id'),
            'check' => $this->seckillActivityModel->where([
                ['check_status', '=', 1],
                ['seller_id', '=', $this->sellerBase['seller_id']]
            ])->count('id'),
            'refuse' => $this->seckillActivityModel->where([
                ['check_status', '=', 3],
                ['seller_id', '=', $this->sellerBase['seller_id']]
            ])->count('id'),
            'offShelf' => $this->seckillActivityModel->where([
                ['is_show', '=', 2],
                ['seller_id', '=', $this->sellerBase['seller_id']]
            ])->count('id'),
        ];
    }
}