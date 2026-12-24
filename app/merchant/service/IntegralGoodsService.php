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

use app\common\model\marketing\IntegralActivity;
use app\common\model\marketing\IntegralActivityGoods;
use addons\integral\validate\IntegralGoodsValidate;
use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use think\exception\ValidateException;
use think\facade\Db;

class IntegralGoodsService
{
    protected $sellerBase;
    protected $activityModel;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->activityModel = new IntegralActivity();
    }

    /**
     * 获取商品列表
     * @param array $param
     * @return array
     */
    public function getGoodsList(array $param) : array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        if (!empty($param['type'])) {
            if ($param['type'] == 2) {
                $where[] = ['check_status', '=', 2]; // 审核成功
                $where[] = ['is_show', '=', 1]; // 上架
            } else if ($param['type'] == 3) {
                $where[] = ['check_status', '=', 1]; // 待审核
                $where[] = ['is_show', '=', 2]; // 上架
            } else if ($param['type'] == 4) {
                $where[] = ['check_status', '=', 3]; // 未通过
                $where[] = ['is_show', '=', 2]; // 上架
            } else if ($param['type'] == 5) {
                $where[] = ['is_show', '=', 2]; // 下架
            }
        }

        $list = $this->activityModel->where($where)->paginate($param['limit']);
        return dataReturn(0, $this->censusNum(), $list);
    }

    /**
     * 添加积分商品
     * @param array $param
     * @return array
     */
    public function addIntegralGoods(array $param) : array
    {
        $checkParam = $this->checkParam($param);
        if ($checkParam['code'] != 0) {
            return $checkParam;
        }

        Db::startTrans();
        try {

            // 获取活动商品主图
            $picList = (new Goods())->field('slider_image')->where('seller_id', $this->sellerBase['seller_id'])
                ->where('id', $param['goods_id'])->find();

            $activity = [
                'seller_id' => $this->sellerBase['seller_id'],
                'goods_id' => $param['goods_id'],
                'goods_rule' => $param['goods_rule'],
                'image' => json_decode($picList['slider_image'], true)[0],
                'name' => $param['name'],
                'once_buy_limit' => $param['once_buy_limit'],
                'check_status' => 1, // 待审核
                'is_show' => 2, // 下架
                'create_time' => now()
            ];

            $activityId = $this->activityModel->insertGetId($activity);

            $activityGoods = [];
            $integral = 0;
            $stock = 0;
            $price = 0;
            // 单规格商品
            if ($param['goods_rule'] == 1) {

                $activityGoods[] = [
                    'seller_id' => $this->sellerBase['seller_id'],
                    'activity_id' => $activityId,
                    'goods_id' => $param['goods_id'],
                    'sku' => '',
                    'image' => json_decode($picList['slider_image'], true)[0],
                    'goods_price' => $param['goods_price'],
                    'integral' => $param['integral'],
                    'price' => $param['price'],
                    'stock' => $param['stock'],
                    'create_time' => now()
                ];

                $integral = $param['integral'];
                $stock += $param['stock'];
                $price = $param['price'];
            } else {
                // 多规格商品
                $selectedRules = [];
                foreach ($param['final'] as $k => $vo) {

                    $sku = implode('※', $vo['sku']);
                    $activityGoods[] = [
                        'seller_id' => $this->sellerBase['seller_id'],
                        'activity_id' => $activityId,
                        'sku' => $sku,
                        'goods_id' => $vo['goods_id'],
                        'image' => $vo['image'],
                        'goods_price' => $vo['goods_price'],
                        'integral' => $vo['integral'],
                        'price' => $vo['price'],
                        'stock' => $vo['stock'],
                        'create_time' => now()
                    ];

                    foreach ($vo['sku'] as $key => $v) {
                        $selectedRules[$key][] = $v;
                    }

                    if ($k == 0) {
                        $integral = $vo['integral'];
                        $price = $vo['price'];
                    }

                    $stock += $vo['stock'];
                }

                // 选中的规格
                foreach ($param['rule'] as $key => $vo) {
                    $param['rule'][$key]['item'] = array_values(array_intersect($vo['item'], $selectedRules[$key]));
                }

                $this->activityModel->where('id', $activityId)->update([
                    'integral_goods_rule' => json_encode($param['rule'])
                ]);
            }

            // 写入活动商品
            $integralActivityGoodsModel = new IntegralActivityGoods();
            $integralActivityGoodsModel->insertAll($activityGoods);

            $this->activityModel->where('id', $activityId)->update([
                'integral' => $integral,
                'price' => $price,
                'stock' => $stock
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, '添加失败', $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '添加成功');
    }

    /**
     * 编辑积分商品
     * @param array $param
     * @return array
     */
    public function editIntegralGoods(array $param) : array
    {
        $checkParam = $this->checkParam($param);
        if ($checkParam['code'] != 0) {
            return $checkParam;
        }

        Db::startTrans();
        try {

            // 获取活动商品主图
            $picList = (new Goods())->field('slider_image')->where('seller_id', $this->sellerBase['seller_id'])
                ->where('id', $param['goods_id'])->find();

            $activity = [
                'seller_id' => $this->sellerBase['seller_id'],
                'goods_id' => $param['goods_id'],
                'goods_rule' => $param['goods_rule'],
                'image' => json_decode($picList['slider_image'], true)[0],
                'name' => $param['name'],
                'once_buy_limit' => $param['once_buy_limit'],
                'check_status' => 1, // 待审核
                'is_show' => 2, // 下架
                'update_time' => now()
            ];

            $this->activityModel->where('id', $param['id'])->where('seller_id', $this->sellerBase['seller_id'])
                ->update($activity);

            $activityId = $param['id'];
            $activityGoods = [];
            $integral = 0;
            $stock = 0;
            $price = 0;
            // 单规格商品
            if ($param['goods_rule'] == 1) {

                $activityGoods[] = [
                    'seller_id' => $this->sellerBase['seller_id'],
                    'activity_id' => $activityId,
                    'goods_id' => $param['goods_id'],
                    'sku' => '',
                    'image' => $param['image'],
                    'goods_price' => $param['goods_price'],
                    'integral' => $param['integral'],
                    'price' => $param['price'],
                    'stock' => $param['stock'],
                    'create_time' => now()
                ];

                $integral = $param['integral'];
                $stock += $param['stock'];
                $price = $param['price'];
            } else {
                // 多规格商品
                $selectedRules = [];
                foreach ($param['final'] as $k => $vo) {

                    $sku = implode('※', $vo['sku']);
                    $activityGoods[] = [
                        'seller_id' => $this->sellerBase['seller_id'],
                        'activity_id' => $activityId,
                        'sku' => $sku,
                        'goods_id' => $vo['goods_id'],
                        'image' => $vo['image'],
                        'goods_price' => $vo['goods_price'],
                        'integral' => $vo['integral'],
                        'price' => $vo['price'],
                        'stock' => $vo['stock'],
                        'create_time' => now()
                    ];

                    foreach ($vo['sku'] as $key => $v) {
                        $selectedRules[$key][] = $v;
                    }

                    if ($k == 0) {
                        $integral = $vo['integral'];
                        $price = $vo['price'];
                    }

                    $stock += $vo['stock'];
                }

                // 选中的规格
                foreach ($param['rule'] as $key => $vo) {
                    $param['rule'][$key]['item'] = array_values(array_intersect($vo['item'], $selectedRules[$key]));
                }

                $this->activityModel->where('id', $activityId)->where('seller_id', $this->sellerBase['seller_id'])
                    ->update([
                    'integral_goods_rule' => json_encode($param['rule'])
                ]);
            }

            $integralActivityGoodsModel = new IntegralActivityGoods();
            // 删除旧数据
            $integralActivityGoodsModel->where('activity_id', $activityId)->where('seller_id', $this->sellerBase['seller_id'])->delete();

            // 写入活动商品
            $integralActivityGoodsModel->insertAll($activityGoods);

            $this->activityModel->where('id', $activityId)->where('seller_id', $this->sellerBase['seller_id'])->update([
                'integral' => $integral,
                'price' => $price,
                'stock' => $stock,
                'is_show' => 2,
                'check_status' => 1, // 重新审核
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage(), $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '编辑成功');
    }

    /**
     * 删除积分商品
     * @param int $id
     * @return array
     */
    public function delGoods(int $id) : array
    {
        $integralActivityGoodsModel = new IntegralActivityGoods();

        Db::startTrans();
        try {

            $this->activityModel->where('id', $id)->where('seller_id', $this->sellerBase['seller_id'])->delete();
            $integralActivityGoodsModel->where('activity_id', $id)->where('seller_id', $this->sellerBase['seller_id'])->delete();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(0, '删除失败', $e->getMessage());
        }

        return dataReturn(0, '删除成功');
    }

    /**
     * 检测参数
     * @param array $param
     * @return array
     */
    protected function checkParam(array $param): array
    {
        try {

            validate(IntegralGoodsValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        // 单规格
        if ($param['goods_rule'] == 2) {

            foreach ($param['final'] as $vo) {
                if (!is_numeric($vo['integral']) || $vo['integral'] < 0) {
                    return dataReturn(-6, '选择的规格，兑换积分应大于等于0');
                }

                if (!is_numeric($vo['stock']) || $vo['stock'] < 0) {
                    return dataReturn(-7, '选择的规格，限量应该大于等于0');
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
        $activityInfo = $this->activityModel->with(['activityGoods'])->where('seller_id', $this->sellerBase['seller_id'])
            ->where('id', $activityId)->find();

        // 多规格商品
        if ($activityInfo['goods_rule'] == 2) {
            $ruleList = GoodsSkuService::listByGoods((int)$activityInfo['goods_id']);
            $sku2Stock = [];
            foreach ($ruleList as $vo) {
                $sku2Stock[$vo['sku']] = $vo['stock'];
            }

            foreach ($activityInfo['activityGoods'] as $key => $vo) {
                $activityInfo['activityGoods'][$key]['goods_stock'] = $sku2Stock[$vo['sku']] ?? 0;
            }
        } else { // 单规格商品

            $goodsModel = new Goods();
            $info = $goodsModel->findOne([
                'id' => $activityInfo['goods_id'],
                'seller_id' => $this->sellerBase['seller_id']
            ])['data'];

            foreach ($activityInfo['activityGoods'] as $key => $vo) {
                $activityInfo['activityGoods'][$key]['goods_stock'] = $info->stock;
            }
        }

        return dataReturn(0, 'success', [
            'jsonInfo' => $activityInfo['activityGoods']
        ]);
    }

    /**
     * 获取商品详情
     * @param int $activityId
     * @return array
     */
    public function getGoodsDetail(int $activityId) : array
    {
        try {

            // 积分活动信息
            $integralActivityInfo = (new IntegralActivity())->with('activityGoods')
                ->where('seller_id', $this->sellerBase['seller_id'])->where(['id' => $activityId])->find();
            $goodsId = $integralActivityInfo['goods_id'];
            // 商品属性（attrs 已并入 sp_goods）
            $goodsAttr = json_decode(Db::name('goods')->where('id', $goodsId)->value('attrs') ?? '[]', true) ?: [];
            // 商品详情（content 已并入 sp_goods）
            $goodsContent = ['content' => Db::name('goods')->where('id', $goodsId)->value('content') ?? ''];
            // 商品详情
            $goodsModel = new Goods();
            $goodsDetail = $goodsModel->findOne([
                'id' => $goodsId,
                'seller_id' => $this->sellerBase['seller_id'],
                'is_show' => 1,
                'is_del' => 2
            ], 'name,spec,price,sales,slider_image,stock,unit,views,original_price')['data'];
            $goodsDetail['slider_image'] = json_decode($goodsDetail['slider_image'], true);
            // 商品规格
            $goodsRule['rule'] = json_decode($integralActivityInfo['integral_goods_rule'], true);
            // 规格的具体数据
            $goodsRuleMap = $integralActivityInfo['activityGoods'];
            // 积分详情
            unset($integralActivityInfo['activityGoods'], $integralActivityInfo['integral_goods_rule']);

        } catch (\Exception $e) {
            return dataReturn(-3, $e->getMessage());
        }

        return dataReturn(0, 'success', compact('goodsDetail', 'goodsAttr', 'goodsContent', 'goodsRule', 'goodsRuleMap', 'integralActivityInfo'));
    }

    /**
     * 山下架
     * @param array $param
     * @return array
     */
    public function shelf(array $param): array
    {
        $activityModel = new IntegralActivity();
        $where[] = ['id', '=', $param['id']];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];

        $info = $activityModel->where($where)->find();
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

            $activityModel->where($where)->update([
                'is_show' => 1,
                'update_time' => now()
            ]);
        } else { // 下架

            if ($info['check_status'] != 2) {
                return dataReturn(-11, '该活动尚未审核通过，无需操作');
            }

            $activityModel->where($where)->update([
                'is_show' => 2,
                'update_time' => now()
            ]);
        }

        return dataReturn(0, '操作成功');
    }

    private function censusNum()
    {
        return [
            'selling' => $this->activityModel->where([
                ['seller_id', '=', $this->sellerBase['seller_id']],
                ['check_status', '=', 2],
                ['is_show', '=', 1],
            ])->count('id'),
            'check' => $this->activityModel->where([
                ['seller_id', '=', $this->sellerBase['seller_id']],
                ['check_status', '=', 1],
                ['is_show', '=', 2]
            ])->count('id'),
            'refuse' => $this->activityModel->where([
                ['seller_id', '=', $this->sellerBase['seller_id']],
                ['check_status', '=', 3],
                ['is_show', '=', 2]
            ])->count('id'),
            'offShelf' => $this->activityModel->where([
                ['seller_id', '=', $this->sellerBase['seller_id']],
                ['is_show', '=', 2]
            ])->count('id')
        ];
    }
}