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

namespace app\common\model\order;

/**
 * 订单商品明细对象
 * 订单商品明细已合并进 sp_order.details JSON 列（不再使用 sp_order_detail 表），
 * 本类作为 JSON 条目的轻量载体，同时兼容对象属性访问与数组访问两种写法，
 * 便于旧代码（$vo->goods_id / $vo['goods_id']）平滑过渡。
 * 字段：id, goods_id, seller_id, goods_name, logo, price, rule_id, rule, cart_num,
 *       coupon_amount, platform_coupon_amount, vip_discount, integral_discount,
 *       settle_amount, refunded_num, refunded_flag, refunded_price, user_comments, create_time
 */
class OrderItem implements \ArrayAccess, \JsonSerializable
{
    private array $data;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * 把任意来源（数组/对象/JSON 串/OrderItem）整理成 OrderItem 列表
     */
    public static function hydrate($value): array
    {
        if ($value instanceof OrderItem) {
            return [$value];
        }

        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (empty($value) || !is_iterable($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $vo) {
            if ($vo instanceof OrderItem) {
                $items[] = $vo;
                continue;
            }

            if (is_object($vo)) {
                $vo = json_decode(json_encode($vo), true);
            }

            if (!is_array($vo)) {
                continue;
            }

            $items[] = new OrderItem($vo);
        }

        return $items;
    }

    /**
     * 兜底补全退款/评价相关字段，历史 JSON 缺字段时按默认值处理
     */
    public static function fillDefaults(array $item): array
    {
        $item['refunded_num'] = $item['refunded_num'] ?? 0;
        $item['refunded_flag'] = $item['refunded_flag'] ?? 1;
        $item['refunded_price'] = $item['refunded_price'] ?? 0;
        $item['settle_amount'] = $item['settle_amount'] ?? 0;
        $item['user_comments'] = $item['user_comments'] ?? 1;
        $item['coupon_amount'] = $item['coupon_amount'] ?? 0;
        $item['platform_coupon_amount'] = $item['platform_coupon_amount'] ?? 0;
        $item['vip_discount'] = $item['vip_discount'] ?? 0;
        $item['integral_discount'] = $item['integral_discount'] ?? 0;
        return $item;
    }

    public function __get($name)
    {
        return $this->data[$name] ?? null;
    }

    public function __set($name, $value)
    {
        $this->data[$name] = $value;
    }

    public function __isset($name)
    {
        return isset($this->data[$name]);
    }

    public function __unset($name)
    {
        unset($this->data[$name]);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_null($offset)) {
            $this->data[] = $value;
        } else {
            $this->data[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function jsonSerialize(): mixed
    {
        return $this->data;
    }
}
