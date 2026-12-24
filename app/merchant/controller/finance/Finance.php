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
use app\merchant\controller\Base;
namespace app\merchant\controller\finance;

use app\merchant\service\FinanceService;

class Finance extends Base
{
    /**
     * 结算明细
     */
    public function index(FinanceService $service)
    {
        return json($service->getSettleList(input('param.')));
    }

    /**
     * 结算汇总
     */
    public function census(FinanceService $service)
    {
        return json($service->census());
    }

    /**
     * 提现日志
     */
    public function withdrawLog(FinanceService $service)
    {
        return json($service->getWithdrawLog(input('param.')));
    }

    /**
     * 提现
     */
    public function withdraw(FinanceService $service)
    {
        return json($service->withdraw(input('post.')));
    }
}