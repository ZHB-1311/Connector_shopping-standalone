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
namespace strategy\pay;

use strategy\pay\impl\AlipayImpl;
use strategy\pay\impl\BalanceImpl;
use strategy\pay\impl\WechatPayImpl;

class PayProvider
{
    protected $strategy;

    public function __construct($type)
    {
        if ($type == 'alipay') {
            $this->strategy = new AlipayImpl();
        } else if ($type == 'wechat_pay') {
            $this->strategy = new WechatPayImpl();
        } else if ($type == 'balance') {
            $this->strategy = new BalanceImpl();
        }
    }

    public function getStrategy()
    {
        return $this->strategy;
    }

    public function payByPlatform($platform, $payWay, $payParam,$ty=0)
    {

        // pc端支付
        if (empty($platform)) {
             return $this->getStrategy()->pay($payParam,$ty);
        }

        // 移动端支付
        if ($platform == 'h5') {
            return $this->getStrategy()->web($payParam);
        }

        // APP支付
        if ($platform == 'app') {
            return $this->getStrategy()->app($payParam);
        }


        // 余额支付
        return $this->getStrategy()->pay($payParam);
    }
}