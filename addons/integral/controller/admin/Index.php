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

namespace addons\integral\controller\admin;

use app\admin\service\SystemService;
use app\PluginBaseController;

class Index extends PluginBaseController
{
    /**
     * 保存设置
     */
    public function set()
    {
        if (request()->isPost()) {

            $param = input('post.');

            $systemService = new SystemService();
            $systemService->saveSystem($param);
            return jsonReturn(0, '设置成功');
        }

        if (request()->isGet()) {
            $conf = getConfByType('integral');
            return jsonReturn(0, 'success', $conf);
        }
    }

    /**
     * 签到奖励
     */
    public function sign()
    {
        if (request()->isPost()) {

            $param = input('post.');
            $param['sign_day_table'] = json_encode($param['sign_day_table']);
            $param['continuous_reward'] = json_encode($param['continuous_reward']);

            $systemService = new SystemService();
            $systemService->saveSystem($param);
            return jsonReturn(0, '设置成功');
        }

        if (request()->isGet()) {
            $conf = getConfByType('integral');
            $conf['sign_day_table'] = json_decode($conf['sign_day_table'], true);
            $conf['continuous_reward'] = json_decode($conf['continuous_reward'], true);

            return jsonReturn(0, 'success', $conf);
        }
    }
}