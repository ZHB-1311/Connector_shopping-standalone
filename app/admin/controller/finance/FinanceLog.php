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

use app\admin\controller\Base;
namespace app\admin\controller\finance;

use app\admin\service\FinanceService;

class FinanceLog extends Base
{
    /**
     * 余额充值记录
     */
    public function index(FinanceService $service)
    {
        return json($service->rechargeLog(input('param.')));
    }

    /**
     * 提现记录
     */
    public function withdraw(FinanceService $service)
    {
        return json($service->getWithdrawLog(input('param.')));
    }

    /**
     * 提现审核
     */
    public function check(FinanceService $service)
    {
        return json($service->check(input('post.')));
    }
}