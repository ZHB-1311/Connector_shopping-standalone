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
namespace app\merchant\controller\common;

use app\merchant\service\CensusService;

class Census extends Base
{
    /**
     * 商品概况
     */
    public function goods(CensusService $service)
    {
        return json($service->goodsInfo(input('param.')));
    }

    /**
     * 商品排行
     */
    public function goodsRank(CensusService $service)
    {
        return json($service->getRankList(input('param.')));
    }
}