<?php
// +----------------------------------------------------------------------
// | 商城运费统一计算服务
// | 口径：固定运费按包裹一次；模板运费按全局「配送区 → 价格」表（城市 id 精确 > 省份 id）；
// |       配送区取 sp_set_city.id 逗号分隔，按包裹只计一次，匹配不到直接报错。
// +----------------------------------------------------------------------

namespace app\common\service;

use app\common\model\system\SetCity;
use app\common\model\system\ShippingTemplates;
use app\common\model\user\UserAddress;

class FreightService
{
    /**
     * calcByAddress：按用户收货地址直接查 sp_shipping_templates 对应配送区价格（城市 id 精确 > 省份 id）
     */
    public function calcByAddress(int $addressId): float
    {
        if ($addressId <= 0) {
            return 0.0;
        }
        $address = (new UserAddress())->where('id', $addressId)->find();
        if (empty($address)) {
            return 0.0;
        }
        $cityIds = $this->resolveRegionIds((string)$address['province'], (string)$address['city']);
        if ($cityIds === null) {
            return 0.0;
        }
        $zones = (new ShippingTemplates())->order('id asc')->select()->toArray();
        $zone = $this->pickZone($zones, $cityIds['province_id'], $cityIds['city_id']);
        return $zone === null ? 0.0 : round((float)($zone['price'] ?? 0), 2);
    }

    /**
     * calc：按商户/包裹计算运费，返回可直接落库的明细与快照。
     * @param array $sellerId2Parcel [seller_id => [
     *     'goods_type' => 1,
     *     'items' => [
     *         ['freight' => 1|2, 'postage' => 5, 'shipping_tpl_id' => 0,
     *          'num' => 2, 'weight' => 1.2, 'volume' => 0.3],
     *     ],
     *     'goods_base_amount' => 100.00,   // 商品折后应付（满额包邮判断）
     *     'vip_free' => false,             // 付费会员包邮
     * ]]
     * @param int $addressId
     * @return array ['code'=>0,'msg'=>'','data'=>[seller_id => parcelResult]]
     */
    public function calcAll(array $sellerId2Parcel, int $addressId): array
    {
        $address = null;
        if ($addressId > 0) {
            // 地址查询：只用于诊断，不信任前端传的省/市名称
            $address = (new UserAddress())->where('id', $addressId)->find();
            if ($address) {
                $address = $address->toArray();
            }
        }

        $results = [];
        foreach ($sellerId2Parcel as $sellerId => $parcel) {
            try {
                $res = $this->calcOne($parcel, $address);
            } catch (\Throwable $e) {
                return dataReturn(-3, $e->getMessage());
            }
            if ($res['code'] != 0) {
                return $res;
            }
            $results[$sellerId] = $res['data'];
        }
        return dataReturn(0, 'success', $results);
    }

    /**
     * calcOne：单个商户/包裹计算。
     */
    private function calcOne(array $parcel, $address): array
    {
        $goodsType = intval($parcel['goods_type'] ?? 0);
        $items = $parcel['items'] ?? [];
        $goodsBase = round((float)($parcel['goods_base_amount'] ?? 0), 2);

        $empty = $this->result(0, 0, 0, 0, 'virtual', [], $items, $goodsBase);

        // 虚拟/卡密/没有商品：运费为 0
        if ($goodsType != 1 || empty($items)) {
            return dataReturn(0, 'success', $empty);
        }

        // 1) 校验是否需要地址：全部是 0 包邮或固定运费则不需要
        $needTemplate = false;
        $postageTotal = 0.0;
        $freeReason = null;
        $cityIds = [];

        foreach ($items as $it) {
            $freight = intval($it['freight'] ?? 2);

            if ($freight == 0) {
                $freeReason = $freeReason ?? 'goods';
                continue; // 商品显式包邮
            }
            if ($freight == 1) {
                // 固定运费：按包裹一次，而不是每件 × 数量
                $postageTotal += round((float)($it['postage'] ?? 0), 2);
                continue;
            }

            $needTemplate = true;
        }

        if ($needTemplate) {
            if (empty($address)) {
                return dataReturn(-2, '请选择收货地址');
            }
            $cityIds = $this->resolveRegionIds((string)$address['province'], (string)$address['city']);
            if ($cityIds === null) {
                return dataReturn(-3, '收货地区无法识别，请重新选择地址');
            }

            // 新版运费模板是一张全局「配送区 → 价格」表，与商品绑定的模板 id 无关，按包裹只计一次
            $tplList = (new ShippingTemplates())->order('id asc')->select()->toArray();
            $zone = $this->pickZone($tplList, $cityIds['province_id'], $cityIds['city_id']);
            if ($zone === null) {
                return dataReturn(-3, '当前收货地区暂不支持配送');
            }
            $postageTotal += round((float)($zone['price'] ?? 0), 2);
        }
        $postageTotal = round($postageTotal, 2);
        // 原始运费要在固定运费+模板运费累加完、包邮减免之前记录，避免包邮后丢失原价
        $postageOriginal = $postageTotal;

        // 2) 包邮优先级：商品包邮 > 会员包邮 > 正常运费
        // 会员包邮只在有模板运费时生效；固定运费/商品包邮由商品配置决定，不被会员改动
        if (!empty($parcel['vip_free']) && $postageTotal > 0) {
            $postageTotal = 0;
            $freeReason = 'vip';
        }

        $snapshot = [
            'v' => 1,
            'address' => [
                'province' => is_array($address) ? ($address['province'] ?? '') : '',
                'city' => is_array($address) ? ($address['city'] ?? '') : '',
                'province_id' => $cityIds['province_id'] ?? 0,
                'city_id' => $cityIds['city_id'] ?? 0,
            ],
            'goods_base_amount' => $goodsBase,
            'free' => ['hit' => $freeReason !== null, 'reason' => $freeReason],
            'postage_original' => $postageOriginal,
            'postage_pay' => round($postageTotal, 2),
        ];

        return dataReturn(0, 'success', $this->result($postageOriginal, round($postageTotal, 2), 0, 0, $freeReason, $snapshot, $items, $goodsBase));
    }

    /**
     * resolveRegionIds：按省/市名称解析 sp_set_city ID；优先按层级匹配，避免同名串省。
     */
    private function resolveRegionIds(string $province, string $city): ?array
    {
        $province = trim($province);
        $city = trim($city);
        if ($province === '' || $city === '') {
            return null;
        }
        $setCity = new SetCity();
        $provinces = $setCity->where('name', $province)->where('level', 1)->select()->toArray();
        if (count($provinces) !== 1) {
            $provinces = $setCity->where('name', $province)->select()->toArray();
            if (count($provinces) !== 1) {
                return null;
            }
        }
        $provinceId = intval($provinces[0]['id']);
        $cities = $setCity->where('name', $city)->where('pid', $provinceId)->select()->toArray();
        if (count($cities) !== 1) {
            // 兼容“市辖区/县”等名称差异：按前缀再找一次
            $cities = $setCity->where('pid', $provinceId)->whereLike('name', $city . '%')->select()->toArray();
            if (count($cities) !== 1) {
                return null;
            }
        }
        return ['province_id' => $provinceId, 'city_id' => intval($cities[0]['id'])];
    }

    /**
     * pickZone：按地址 city_id 精确命中配送区，未命中再按 province_id 命中；找不到返回 null。
     */
    private function pickZone(array $zones, int $provinceId, int $cityId): ?array
    {
        $provinceZone = null;
        foreach ($zones as $z) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string)($z['regions'] ?? '')))));
            if (in_array($cityId, $ids, true)) {
                return $z;
            }
            if ($provinceZone === null && in_array($provinceId, $ids, true)) {
                $provinceZone = $z;
            }
        }
        return $provinceZone;
    }

    /**
     * result：统一返回结构。
     */
    private function result(float $original, float $pay, float $discount, float $platformSubsidy, ?string $freeReason, array $snapshot, array $items, float $goodsBase): array
    {
        return [
            'postage_original' => round($original, 2),
            'postage_fee' => round($pay, 2),
            'freight_discount' => round($discount, 2),
            'platform_freight_subsidy' => round($platformSubsidy, 2),
            'free_reason' => $freeReason,
            'freight_snapshot' => $snapshot,
            'goods_base_amount' => round($goodsBase, 2),
            'item_count' => count($items),
        ];
    }
}
