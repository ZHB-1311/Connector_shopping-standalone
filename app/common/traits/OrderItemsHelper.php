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

namespace app\common\traits;

use app\common\model\order\Order;
use app\common\model\order\OrderItem;

/**
 * 订单商品明细 / 收货地址 JSON 读写助手
 * 明细与地址已合并进 sp_order 的 details / address JSON 列，
 * 原 sp_order_detail / sp_order_address 表废弃，统一从这里读写。
 */
trait OrderItemsHelper
{
    /**
     * 读取订单商品明细
     * @param int $orderId
     * @param int $sellerId 大于0时按商户过滤
     * @return OrderItem[]
     */
    protected function getOrderItems(int $orderId, int $sellerId = 0): array
    {
        $orderRow = (new Order())->where('id', $orderId)->find();
        if (empty($orderRow)) {
            return [];
        }

        $items = $orderRow->detail;
        if ($sellerId > 0) {
            $items = array_values(array_filter($items, function ($vo) use ($sellerId) {
                return intval($vo['seller_id']) == $sellerId;
            }));
        }

        return $items;
    }

    /**
     * 按明细条目id读取订单商品明细
     * @param int $orderId
     * @param array $itemIds
     * @return OrderItem[]
     */
    protected function getOrderItemsByIds(int $orderId, array $itemIds): array
    {
        $items = $this->getOrderItems($orderId);
        return array_values(array_filter($items, function ($vo) use ($itemIds) {
            return in_array(intval($vo['id']), array_map('intval', $itemIds));
        }));
    }

    /**
     * 覆盖保存订单商品明细
     * @param int $orderId
     * @param array $items OrderItem[] 或原始数组
     */
    protected function saveOrderItems(int $orderId, array $items): void
    {
        $data = [];
        foreach ($items as $vo) {
            $data[] = $vo instanceof OrderItem ? $vo->toArray() : (array)$vo;
        }

        (new Order())->where('id', $orderId)->update([
            'details' => json_encode($data, JSON_UNESCAPED_UNICODE)
        ]);
    }

    /**
     * 覆盖保存订单收货地址
     * @param int $orderId
     * @param array $address
     */
    protected function saveOrderAddress(int $orderId, array $address): void
    {
        (new Order())->where('id', $orderId)->update([
            'address' => json_encode($address, JSON_UNESCAPED_UNICODE)
        ]);
    }

    /**
     * 复制订单收货地址到另一个订单（拆单/退款重建时使用）
     * @param int $fromOrderId
     * @param int $toOrderId
     */
    protected function copyOrderAddress(int $fromOrderId, int $toOrderId): void
    {
        $fromOrder = (new Order())->where('id', $fromOrderId)->find();
        if (empty($fromOrder)) {
            return;
        }

        (new Order())->where('id', $toOrderId)->update([
            'address' => $fromOrder->getData('address')
        ]);
    }

    /**
     * 从订单明细 JSON 中取指定条目的快照（列表展示用）
     * @param int $orderId
     * @param array $itemIds
     * @return array
     */
    protected function itemsSnapshot(int $orderId, array $itemIds): array
    {
        if (empty($orderId) || empty($itemIds)) {
            return [];
        }

        $items = $this->getOrderItemsByIds($orderId, $itemIds);
        $snapshot = [];
        foreach ($items as $vo) {
            $snapshot[] = [
                'id' => $vo['id'],
                'logo' => $vo['logo'],
                'goods_name' => $vo['goods_name'],
                'price' => $vo['price'],
                'rule' => $vo['rule'],
                'cart_num' => $vo['cart_num'],
            ];
        }
        return $snapshot;
    }
}
