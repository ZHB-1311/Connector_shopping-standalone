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
namespace addons\wechat\service;

use app\admin\service\SystemService;
use EasyWeChat\Factory;

class WechatService
{
    /**
     * 发布菜单
     * @param array $param
     * @return array
     */
    public function publishMenu(array $param) : array
    {
        // 写入菜单
        $systemService = new SystemService();
        $systemService->saveSystem([
            'wechat_menu' => json_encode($param['menu'])
        ]);

        $dbConfig = getConfByType('wechat');
        // 发布到微信
        $config = [
            'app_id' => $dbConfig['wechat_appid'],
            'secret' => $dbConfig['wechat_app_secret']
        ];

        $app = Factory::officialAccount($config);
        $res = $app->menu->create($param['menu']);
        if (isset($res['errcode']) && $res['errcode'] != 0) {
            return dataReturn(-10, $res['errmsg']);
        }

        return dataReturn(0, '发布成功');
    }
}