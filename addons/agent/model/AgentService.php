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

namespace addons\agent\service;

use addons\agent\model\AgentOrder;
use addons\agent\model\AgentUser;
use addons\agent\validate\AgentSettingValidate;
use app\common\model\system\SysSetting;
use app\common\model\user\User;
use think\db\exception\DbException;
use think\exception\ValidateException;
use utils\SparkTools;

class AgentService
{
    /**
     * 保存设置
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function saveSetting(array $param) : array
    {
        $type = $param['type'];
        unset($param['type']);

        // 分销模式校验
        if ($type == 1) {

            if (($param['agent_type'] == 3) && !is_numeric($param['agent_low_amount'])) {
                return dataReturn(-1, '满额分销最低金额必须是大于0的数字');
            }

            if (($param['agent_type'] == 4)) {

                if (empty($param['buy_designated_goods'])) {
                    return dataReturn(-2, '指定商品不能为空');
                }

                $param['buy_designated_goods'] = json_encode($param['buy_designated_goods']);
            }
        } else {

            try {

                validate(AgentSettingValidate::class)->scene('form' . $type)->check($param);
            } catch (ValidateException $e) {
                return dataReturn(-5, $e->getError());
            }

            if ($type == 3) {
                $param['apply_way'] = json_encode($param['apply_way']);
            }

            if ($type == 2) {
                // 开启自否返佣，则必须设置自购返佣比例
                if ($param['agent_self_buy'] == 1 && empty($param['self_buy_percent'])) {
                    return dataReturn(-10, '请设置自购返佣比例');
                }
            }
        }

        $sysSettingModel = new SysSetting();
        foreach ($param as $key => $vo) {
            $sysSettingModel->where('key', $key)->update([
                'value' => $vo
            ]);
        }

        return dataReturn(0, '保存成功');
    }

    /**
     * 获取代理员信息
     * @param int $type
     * @return array
     */
    public function getAgentInfo(int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $agentUserModel = new AgentUser();

        $info = $agentUserModel->field('id,user_id,residue_amount,draw_amount,level_id')
            ->with(['user', 'level'])->where('user_id', $userInfo['id'])->find();

    // 开启了人人分销，还不是分销员的时候，这里会报错
        if (empty($info)) {
            $userData = (new User())->findOne(['id' => $userInfo['id']])['data'];
            $info = [
                'id' => 0,
                'user_id' => $userInfo['id'],
                'residue_amount' => 0,
                'draw_amount' => 0,
                'level_id' => 0
            ];
            $info['user'] = [
                'nickname' => $userData['nickname'],
                'avatar' => $userData['avatar'],
                'phone' => $userData['phone'],
            ];
            $info['level']['name'] = '默认等级';
        }
        // 提现渠道
        $config = getConfByType('agent');
        $info['way'] = json_decode($config['apply_way'], true);
   $info['title'] = '邀请您加入' . getConfByType('base')['website_title'];

        return dataReturn(0, 'success', $info);
    }

    /**
     * 获取我推广的信息
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getAgentUsers(array $param, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $userModel = new User();
        $list = $userModel->field('avatar,id,nickname,phone,agent_bind_time')->where('parent_spread_id', $userInfo['id'])
            ->paginate($param['limit'])->each(function ($item) use($userModel) {
            return $item->agent_user_num = $userModel->where('parent_spread_id', $item->id)->count('id');
        });

        return dataReturn(0, 'success', $list);
    }
    /**
     * 获取分销订单
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getAgentOrder(array $param, int $type = 1) : array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $list = (new AgentOrder())->field('id,buy_user_id,order_no,buy_user_id,pay_amount,spread_amount,status,create_time')
            ->with(['nickname'])->where('agent_user_id', $userInfo['id'])->order('id desc')->paginate($param['limit']);
        return dataReturn(0, 'success', $list);
    }
}