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
namespace app\api\service;

use app\admin\validate\LoginValidate;
use app\api\validate\UserValidate;
use app\common\model\user\User;
use think\Exception;
use think\exception\ValidateException;
use think\facade\Db;

class LoginService
{
    /**
     * 根据短信登录
     * @param array $param
     * @return array
     */
    public function doLoginBySms(array $param): array
    {
        if (empty($param['phone']) || empty($param['code'])) {
            return dataReturn(-1, '手机号或验证码不能为空');
        }

        // 检测验证码
        $code = cache($param['phone'] . '_' . $param['type']);
        if ($param['code'] != $code) {
            return dataReturn(-4, "验证码错误");
        }
        cache($param['phone'] . '_' . $param['type'], null);

        $userModel = new User();
        $userInfo = $userModel->findOne([
            'phone' => $param['phone']
        ])['data'];

        // 执行用户注册
        if (empty($userInfo)) {

            $domain = getConfByType('base');
            $userInfo = $regParam = [
                'code' => uniqid(),
                'source_id' => 4,
                'group_id' => 4,
                'nickname' => $param['phone'],
                'phone' => $param['phone'],
                'avatar' => $domain['website_url'] . '/statics/admin/default/image/avatar.png',
                'password' => makePassword(123456),
                'register_time' => now(),
                'create_time' => now()
            ];

            $res = $userModel->insertOne($regParam);
            // 触发注册后事件
            $userInfo['id'] = $regParam['id'] = $res['data'];
            event('AfterReg', ['reg_param' => $param, 'user_param' => $regParam]);

        } else if ($userInfo['status'] == 2) {
            return dataReturn(-3, '该账号已经禁用');
        }

        return $this->finalLoginReturn($userInfo);
    }

    /**
     * 根据账号密码登录
     * @param array $param
     * @return array
     */
    public function doLoginByAccount(array $param): array
    {
        $account = trim((string)($param['phone'] ?? ''));
        if ($account === '' || empty($param['password'])) {
            return dataReturn(-1, '手机号或密码不能为空');
        }

        // 支持 手机号 / 用户名 / 邮箱 登录（后台管理员账号 group_id=1 也可登录前台）
        $userModel = new User();
        $userInfo = $userModel->where(function ($query) use ($account) {
            $query->where('phone', $account)
                ->whereOr('username', $account)
                ->whereOr('email', $account);
        })->find();
        if (empty($userInfo)) {
            return dataReturn(-2, '用户名密码错误');
        }
        $userInfo = $userInfo->toArray();

        if ($userInfo['status'] == 2) {
            return dataReturn(-3, '该账号已经禁用');
        }

        // 比较密码
        if (makePassword($param['password']) != $userInfo['password']) {
            return dataReturn(-4, "用户名密码错误");
        }

        return $this->finalLoginReturn($userInfo);
    }

    /**
     * 用户注册
     * @param array $param
     * @return array
     */
    public function userReg(array $param): array
    {
        Db::startTrans();
        try {

            if (empty($param['phone']) || empty($param['password'])) {
                throw new Exception('手机号或密码不能为空', -1);
            }

            if (empty($param['code'])) {
                throw new Exception('验证码不能为空', -2);
            }

            // 检测验证码
            $code = cache($param['phone'] . '_' . $param['type']);
            if ($param['code'] != $code) {
                throw new Exception('验证码错误', -3);
            }
            cache($param['phone'] . '_' . $param['type'], null);

            $userModel = new User();
            $has = $userModel->field('id')->where('phone', $param['phone'])->find();
            if (!empty($has)) {
                throw new Exception('该用手机号已经注册，请直接登录。', -4);
            }

            $domain = getConfByType('base');
            $regParam = [
                'code' => uniqid(),
                'source_id' => 4,
                'group_id' => 4,
                'nickname' => $param['phone'],
                'phone' => $param['phone'],
                'avatar' => $domain['website_url'] . '/statics/admin/default/image/avatar.png',
                'password' => makePassword($param['password']),
                'register_time' => now(),
                'create_time' => now()
            ];

            $res = $userModel->insertOne($regParam);
            if ($res['code'] == 0) {
                $res['msg'] = '注册成功';
            }

            // 触发注册后事件
            $regParam['id'] = $res['data'];
            event('AfterReg', ['reg_param' => $param, 'user_param' => $regParam]);

            Db::commit();
            return $res;
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn($e->getCode(), $e->getMessage());
        }
    }

    /**
     * 统一登陆返回
     * @param $userInfo
     * @return array
     */
    protected function finalLoginReturn($userInfo)
    {
        $token = setJWT([
            'id' => $userInfo['id'],
            'name' => $userInfo['nickname'],
            'avatar' => $userInfo['avatar'],
        ]);

        return dataReturn(0, '登录成功', [
            'token' => (string)$token,
            'userInfo' => [
                'id' => $userInfo['id'],
                'name' => $userInfo['nickname'],
                'avatar' => $userInfo['avatar'],
            ]
        ]);
    }
}
