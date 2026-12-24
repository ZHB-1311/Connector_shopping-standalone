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
namespace strategy\notify;

use strategy\notify\impl\BalanceNotifyImpl;
use strategy\notify\impl\IntegralNotifyImpl;
use strategy\notify\impl\OrderNotifyImpl;
use strategy\notify\impl\VipNotifyImpl;

class NotifyProvider
{
    protected $strategy;

    public function __construct($orderNo)
    {
        $business = substr($orderNo, 0, 1);
        if ($business == 'P') {
            $this->strategy = new OrderNotifyImpl(); // 普通订单支付
        } else if ($business == 'B') {
            $this->strategy = new BalanceNotifyImpl(); // 余额充值
        } else if ($business == 'I') {
            $this->strategy = new IntegralNotifyImpl(); // 积分商城支付
        } else if ($business == 'C') {
            $this->strategy = new VipNotifyImpl(); // 会员卡购买
        }
    }

    public function getStrategy()
    {
        return $this->strategy;
    }
}