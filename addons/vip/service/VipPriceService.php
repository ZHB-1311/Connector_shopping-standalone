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
namespace addons\vip\service;

use addons\vip\model\VipGoods;
use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use think\facade\Db;

class VipPriceService
{
    /**
     * 获取svip价格
     * @param array $param
     * @return array
     */
    public function getPrice(array $param) : array
    {
        // 商品信息
        $goodsInfo = (new Goods())->findOne(['id' => $param['goods_id']], 'id,price')['data'];

        // 规格信息
        $ruleList = [];
        if ($param['spec'] == 2) {
            $ruleList = GoodsSkuService::listByGoods((int) $param['goods_id']);
        }

        // 设置的vip价格信息
        $vipPriceList = (new VipGoods())->getAllList(['goods_id' => $param['goods_id']], 'id,rule_id,sku,price')['data']->toArray();

        $isJoin = 2;
        if (!empty($vipPriceList)) {
            $isJoin = 1;

            $rule2VipPrice = array_column($vipPriceList, 'price', 'sku');
            foreach ($ruleList as $key => $vo) {
                $ruleList[$key]['vipPrice'] = $rule2VipPrice[$vo['sku']] ?? $vo['price'];
            }
        } else {
            foreach ($ruleList as $key => $vo) {
                $ruleList[$key]['vipPrice'] = $vo['price'];
            }
        }

        return dataReturn(0, 'success', compact('goodsInfo', 'ruleList', 'vipPriceList', 'isJoin'));
    }

    /**
     * 设置svip价格
     * @param array $param
     * @return array
     */
    public function setPrice(array $param) : array
    {
        Db::startTrans();
        try {

            $vipGoodsModel = new VipGoods();
            $vipGoodsModel->where('goods_id', $param['goods_id'])->delete();

            // 不参与了，删除以前的参与数据就可以结束了
            if ($param['join'] == 2) {
                Db::commit();
                return dataReturn(0, '设置成功');
            }

            // 单规格商品
            if ($param['type'] == 1) {
                $vipGoodsModel->insert([
                    'goods_id' => $param['goods_id'],
                    'rule_id' => 0,
                    'sku' => '',
                    'price' => $param['rulePrice'][0]['vipPrice'],
                    'create_time' => now()
                ]);
            }

            // 多规格商品
            if ($param['type'] == 2) {

                $priceMap = [];
                foreach ($param['rulePrice'] as $vo) {
                    $priceMap[] = [
                        'goods_id' => $param['goods_id'],
                        'rule_id' => $vo['rule_id'],
                        'sku' => str_replace(' ', '※', $vo['sku']),
                        'price' => $vo['vipPrice'],
                        'create_time' => now()
                    ];
                }

                $vipGoodsModel->insertAll($priceMap);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-5, '设置vip价格错误', formatError($e));
        }

        return dataReturn(0);
    }
}