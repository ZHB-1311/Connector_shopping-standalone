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
namespace addons\integral\service;

use addons\integral\model\IntegralActivity;
use app\common\model\system\WebsiteSlider;
use app\common\model\user\User;
use app\common\model\user\UserIntegralLog;

class IntegralService
{
    /**
     * 获取积分商城数据
     * @param array $param
     * @return array
     */
    public function getHomeData(array $param) : array
    {
        // 幻灯数据
        $sliderList = (new WebsiteSlider())->getAllList(['position' => 1])['data'];

        // 积分商品
        $goodsList = (new IntegralActivity())->getPageList($param['limit'], [
            'is_show' => 1,
            'check_status' => 2
        ])['data'];

        return dataReturn(0, 'success', compact('sliderList', 'goodsList'));
    }

    /**
     * 获取积分明细
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getIntegralDetail(array $param, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        $list = (new UserIntegralLog())->getPageList($param['limit'], ['user_id' => $userInfo['id']])['data'];

        $userInfo = (new User())->findOne(['id' => $userInfo['id']])['data'];
        $integral = $userInfo['integral'];

        return dataReturn(0, 'success', compact('list', 'integral'));
    }
}