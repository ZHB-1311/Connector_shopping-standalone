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
namespace addons\vip\subscribe;

use addons\vip\model\VipCardUser;
use addons\vip\model\VipGoods;
use addons\vip\model\VipSaveLog;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\AddShortUrlResponseBody\data;

class VipSubscribe
{
    /**
     * 会员价详情
     * @param array $param
     * @return array
     */
    public function onVipGoodsDetail(array $param) : array
    {
        $hasVip = $this->getUserVipInfo($param['user_id'])['hasVip'];

        $where[] = ['goods_id', '=', $param['goods_id']];
        if (!empty($param['rule_id'])) {
            $where[] = ['rule_id', '=', $param['rule_id']];
        }

        // 是否设置了vip价格
        $vipGoodsModel = new VipGoods();
        $vipPriceInfo = $vipGoodsModel->findOne($where, 'price')['data'];
        $hasVipPrice = empty($vipPriceInfo) ? 2 : 1;
        $vipPrice = empty($vipPriceInfo) ? 0 : $vipPriceInfo['price'];

        // 规格和价格映射
        $sku2Price = [];
        if (!empty($param['rule_id'])) {
            $skuInfo = $vipGoodsModel->getAllList(['goods_id' => $param['goods_id']])['data']->toArray();
            $sku2Price = array_column($skuInfo, 'price', 'sku');
        }

        return dataReturn(0, 'success', compact('hasVip', 'hasVipPrice', 'vipPrice', 'sku2Price'));
    }

    /**
     * 付费会员配置
     * @param array $param
     * @return array
     */
    public function onVipConfig(array $param) : array
    {
        // 查询该用户的付费会员信息
        $vipInfo = $this->getUserVipInfo($param['user_id']);
        return dataReturn(0, 'success', $vipInfo);
    }

    /**
     * 会员折扣
     * @param array $param
     * @return array
     */
    public function onVipDiscount(array $param) : array
    {
        // 查询该用户的付费会员信息
        $vipInfo = $this->getUserVipInfo($param['user_id']);
        if ($vipInfo['hasVip'] == 2) {
            return dataReturn(0, 'success', ['hasVip' => 2, 'vipDiscountAmount' => 0]);
        }

        $vipDiscountAmount = 0;
        // 有付费会员价，走付费会员价，没有的话，走折扣
        $vipGoodsModel = new VipGoods();
        foreach($param['goods'] as $vo) {

            $where = [];
            if ($vo['spec'] == 1) {
                $where[] = ['goods_id', '=', $vo['goods_id']];
            } else {
                $where[] = ['goods_id', '=', $vo['goods_id']];
                $where[] = ['rule_id', '=', $vo['rule_id']];
            }

            $vipGoodsInfo = $vipGoodsModel->findOne($where, 'price')['data'];
            if (!empty($vipGoodsInfo)) {
                $vipDiscountAmount += ($vo['num'] * $vo['price']) - ($vo['num'] * $vipGoodsInfo['price']);
            } else {
                $vipDiscountAmount += ($vo['num'] * $vo['price']) * ((100 - $vipInfo['discount']) / 100);
            }
        }

        return dataReturn(0, 'success', ['hasVip' => 1, 'vipDiscountAmount' => round($vipDiscountAmount, 2)]);
    }

    /**
     * 付费会员累计节省
     * @param $param
     * @return array
     */
    public function onVipSave($param) : array
    {
        // 查询该用户的付费会员信息
        $vipInfo = $this->getUserVipInfo($param['user_id']);
        if ($vipInfo['hasVip'] == 2) {
            return dataReturn(0);
        }

        return (new VipSaveLog())->insertOne([
            'order_id' => $param['id'],
            'user_id' => $param['user_id'],
            'amount' => $param['vip_discount'],
            'create_time' => now()
        ]);
    }

    /**
     * 用户是否购买了vip
     * @param $userId
     * @return array
     */
    private function getUserVipInfo($userId) : array
    {
        // 是否开通了超级会员
        $vipCardUserModel = new VipCardUser();
        $vipUserInfo = $vipCardUserModel->where([
            'user_id' => $userId,
            'status' => 1
        ])->cache(true, 3)->find();

        $freePostage = 2;
        $discount = 100;
        $integral = 0;

        if (!empty($vipUserInfo)) {
            if ($vipUserInfo['end_time'] < now()) {
                $vipCardUserModel->updateById(['status' => 2], $vipUserInfo['id']);
                $hasVip = 2;
            } else {
                $hasVip = 1;
            }

            $freePostage = $vipUserInfo['free_postage'];
            $discount = $vipUserInfo['discount'];
            $integral = $vipUserInfo['integral'];
        } else {
            $hasVip = 2;
        }

        return compact('hasVip', 'freePostage', 'discount', 'integral');
    }
}