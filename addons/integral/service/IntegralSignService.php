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

use addons\integral\model\IntegralSign;
use addons\integral\model\IntegralSignLog;
use app\common\model\user\User;
use app\common\model\user\UserIntegralLog;
use think\facade\Db;

class IntegralSignService
{
    /**
     * 获取签到信息
     * @param int $type
     * @return array
     */
    public function getSignInfo(int $type = 1) : array
    {
        // 签到奖励数据
        $signReward = getConfByType('integral');
        $isOpen = $signReward['sign_open'];
        $signData = [
            'sign_day_table' => json_decode($signReward['sign_day_table'], true),
            'continuous_reward' => json_decode($signReward['continuous_reward'], true),
        ];
        // 关闭直接通知
        if ($isOpen == 2) {
            return dataReturn(401, '暂未开启签到');
        }

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        // 我的积分数据
        $userInfo = (new User())->findOne(['id' => $userInfo['id']], 'id,integral')['data'];

        // 签到的数据
        $integralSignModel = new IntegralSign();
        $signInfo = $integralSignModel->findOne(['user_id' => $userInfo['id']])['data'];
        $todayHasSigned = false;
        $signLog = [];
        $today = date('Y-m-d');

        if (!empty($signInfo)) {
            ($signInfo['last_sign_date'] == $today) && $todayHasSigned = true;

            // 判断是否需要重置连续签到时间
            if ($today > $signInfo['sign_end_date']) {
                $integralSignModel->updateById([
                    'days' => 0,
                    'has_sign_days' => json_encode([])
                ], $signInfo['id']);
                $signInfo['days'] = 0;
                $signInfo['has_sign_days'] = [];
            }

            $signLog = (new IntegralSignLog())->getAllList([
                ['user_id', '=', $userInfo['id']],
                ['create_time', '>', $signInfo['sign_start_date'] . ' 00:00:00']
            ])['data'];
        } else {
            $signInfo['days'] = 0;
            $signInfo['has_sign_days'] = [];
        }

        $rule = [
            'day' => $signReward['sign_day'],
            'continuous_reward' => json_decode($signReward['continuous_reward'], true)
        ];

        return dataReturn(0, 'success', compact('signData', 'todayHasSigned', 'signLog', 'userInfo', 'signInfo', 'rule'));
    }

    /**
     * 处理签到
     * @return array
     */
    public function sign(int $type = 1) : array
    {
        // 签到奖励数据
        $signReward = getConfByType('integral');
        // 关闭直接通知
        if ($signReward['sign_open'] == 2) {
            return dataReturn(-3, '暂未开启签到');
        }

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        $today = date('Y-m-d');
        $days = 0;
        // 签到的数据
        $integralSignModel = new IntegralSign();
        $signInfo = $integralSignModel->findOne(['user_id' => $userInfo['id']])['data'];

        $noSignInfo = false;
        if (empty($signInfo)) {
            $signInfo['sign_start_date'] = '';
            $signInfo['sign_end_date'] = '';
            $noSignInfo = true;
        } else if ($signInfo['last_sign_date'] == $today) {
            return dataReturn(-4, '今日已签到');
        }

        // 开始签到
        Db::startTrans();
        try {

            // 到了重置周期
            if ($today > $signInfo['sign_end_date']) {

                if ($noSignInfo) {
                    $integralSignModel->insert([
                        'user_id' => $userInfo['id'],
                        'days' => 1,
                        'sign_start_date' => $today,
                        'sign_end_date' => date('Y-m-d', strtotime('+' . ($signReward['sign_day'] - 1) . ' days')),
                        'last_sign_date' => $today,
                        'has_sign_days' => json_encode([0]),
                        'create_time' => now()
                    ]);
                } else {
                    $integralSignModel->where('user_id', $userInfo['id'])
                        ->update([
                            'days' => 1,
                            'sign_start_date' => $today,
                            'sign_end_date' => date('Y-m-d', strtotime('+' . ($signReward['sign_day'] - 1) . ' days')),
                            'last_sign_date' => $today,
                            'has_sign_days' => json_encode([0]),
                            'update_time' => now()
                        ]);
                }

                $signInfo['sign_start_date'] = $today;
                $days = 1;
            } else {
                // 判断是否连续
                $yesterday = date('Y-m-d', strtotime('-1 day'));
                if ($signInfo['last_sign_date'] == $yesterday) {
                    $days = $signInfo['days'] + 1;
                }

                $hasSignDays = json_decode($signInfo['has_sign_days'], true);
                // 计算天数index
                $hasSignDays[] = (strtotime($today) - strtotime($signInfo['sign_start_date'])) / 86400;

                $integralSignModel->where('user_id', $userInfo['id'])
                    ->update([
                        'days' => $days,
                        'last_sign_date' => $today,
                        'has_sign_days' => json_encode($hasSignDays),
                        'update_time' => now()
                    ]);

            }

            $userModel = new User();
            $userInfo = $userModel->where('id', $userInfo['id'])->lock(true)->find();

            // 计算奖励
            $index = ceil((strtotime($today) - strtotime($signInfo['sign_start_date'])) / (60 * 60 * 24));
            $index = intval($index);
            $signDataTable = json_decode($signReward['sign_day_table'], true);
            $integral = isset($signDataTable[$index]) ? $signDataTable[$index]['value'] : 0;

            $integralSignLogModel = new IntegralSignLog();
            $integralSignLogModel->insert([
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => $integral,
                'type' => 1,
                'create_time' => now()
            ]);

            $continueIntegral = 0;
            // 计算连续签到的奖励
            $continuousReward = json_decode($signReward['continuous_reward'], true);
            foreach ($continuousReward as $vo) {
                if ($vo['day'] == $days) {
                    $continueIntegral = $vo['value'];
                }
            }

            if (!empty($continueIntegral)) {
                $integralSignLogModel->insert([
                    'user_id' => $userInfo['id'],
                    'username' => $userInfo['nickname'],
                    'integral' => $continueIntegral,
                    'type' => 2,
                    'create_time' => now()
                ]);
            }

            (new UserIntegralLog())->insert([
                'type' => 1,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => $integral + $continueIntegral,
                'remark' => '签到获取',
                'create_time' => now()
            ]);

            // 增加积分
            $userModel->where('id', $userInfo['id'])->inc('integral', $integral + $continueIntegral)->update();

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, '签到失败', $e->getMessage() . '|' . $e->getLine() . '|' . $e->getFile());
        }

        return dataReturn(0, '签到成功', [
            'integral' => $integral + $continueIntegral,
            'days' => $days
        ]);
    }
}