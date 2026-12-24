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

use app\common\model\BaseModel;
use app\common\model\seller\Seller;
use app\common\model\user\User;

/**
 * Class app\common\model\order\Order
 *
 * 订单商品明细与收货地址已合并进本表的 details / address JSON 列
 * （原 sp_order_detail / sp_order_address 表已废弃）。
 * 读取时通过 getDetailAttr / getAddressAttr 访问器透明解码：
 *   - $order->detail  => OrderItem[]（订单商品明细）
 *   - $order->address => array|null（收货地址）
 * 写入时直接给 details / address 列赋 JSON 串。
 *
 * @property string $details 订单商品明细 JSON
 * @property string $address 收货地址 JSON
 * @property float $coupon_amount 店铺券券累计抵扣金额
 * @property float $platform_coupon_amount 平台券券累计抵扣金额
 * @property float $settle_amount 结算金额
 * @property float $integral_discount 积分抵扣金额
 * @property float $order_price 订单总金额
 * @property float $pay_postage 实际支付邮费
 * @property float $pay_price 实际支付金额
 * @property float $postage 邮费
 * @property float $refunded_price 已退款金额
 * @property float $vip_discount 会员优惠
 * @property int $experience 赠送的经验值
 * @property int $groupon_status 拼团状态 1:拼团中 2:成团 3:取消 4:超时关闭
 * @property int $id 订单id
 * @property int $seller_id 所属商户id
 * @property int $integral 赠送的积分
 * @property int $is_del 后台是否删除 1:正常 2:删除
 * @property int $pay_status 支付状态 1:待支付 2:已支付 3:已退款 4:部分退款 5:部分支付 6:支付异常
 * @property int $pay_way 支付方式 1:微信 2:支付宝 3:余额
 * @property int $pid 父订单id
 * @property int $refund_status 退款状态 1:未退款 2:审批中 3:不可退款
 * @property int $refunded_num 已退款数量
 * @property int $status 订单状态 1:待确认 2:待支付 3:待发货 4:待收货 5:部分发货 6:交易完成 7:已取消 8:已关闭 9:库存不足
 * @property int $total_num 订单商品数量
 * @property int $type 订单类型 1:普通订单 2:拼团订单 3:秒杀订单 4:砍价订单
 * @property int $user_comments 用户是否评价 1:未评价 2:已评价
 * @property int $user_del 用户是否删除 1:正常 2:删除
 * @property int $user_id 下单用户
 * @property string $cancel_time 取消时间
 * @property string $close_time 关闭时间
 * @property string $create_time 创建时间
 * @property string $delivery_code 快递编号
 * @property string $delivery_name 快递名称
 * @property string $delivery_no 快递单号
 * @property string $delivery_time 发货时间
 * @property string $order_no 订单号
 * @property string $pay_order_no 支付订单号
 * @property string $pay_time 支付时间
 * @property string $received_time 收货时间
 * @property string $remark 用户备注
 * @property string $return_msg 第三方返回信息
 * @property string $source 订单来源
 * @property string $third_code 第三方支付订单号
 * @property string $update_time 更新时间
 * @property-read \app\common\model\order\OrderItem[] $detail
 * @property-read \app\common\model\order\OrderRefund $refund
 * @property-read \app\common\model\user\User $user
 */
class Order extends BaseModel
{
    /**
     * 订单商品明细（来自 details JSON 列）
     */
    public function getDetailAttr($value)
    {
        if (!empty($value)) {
            return $this->hydrateItems($value);
        }

        $data = $this->getData();
        $details = $data['details'] ?? null;
        if (empty($details)) {
            return [];
        }

        return $this->hydrateItems($details);
    }

    /**
     * 收货地址（来自 address JSON 列）
     */
    public function getAddressAttr($value)
    {
        if (empty($value)) {
            $data = $this->getData();
            $value = $data['address'] ?? null;
        }

        if (empty($value)) {
            return null;
        }

        $arr = is_array($value) ? $value : json_decode($value, true);
        return $arr ?: null;
    }

    private function hydrateItems($value): array
    {
        $items = OrderItem::hydrate($value);
        foreach ($items as $key => $item) {
            $items[$key] = new OrderItem(OrderItem::fillDefaults($item->toArray()));
        }
        return $items;
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function refund()
    {
        return $this->hasOne(OrderRefund::class, 'order_id', 'id')->whereIn('status', [1, 2])->visible(['status']);
    }

    public function sellerInfo()
    {
        return $this->hasOne(Seller::class, 'id', 'seller_id')->visible(['id', 'name']);
    }
}
