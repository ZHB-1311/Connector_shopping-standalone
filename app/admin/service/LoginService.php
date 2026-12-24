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
namespace app\admin\service;

use app\admin\validate\LoginValidate;
use app\common\model\system\AdminNode;
use app\common\model\user\User;
use think\exception\ValidateException;
use utils\Captcha;

class LoginService
{
    /**
     * 处理登陆
     *
     * 后台管理员已统一为 sp_user 中 group_id = 1（管理员分组）的账号，
     * 支持用 用户名 / 手机号 / 邮箱 登录，拥有全部菜单权限。
     *
     * @param array $param
     * @return array
     */
    public function doLogin(array $param) : array
    {
        // 跳过验证码时填充占位值，使 LoginValidate 的 require 校验通过
        if (!empty($param['_skip_cap'])) {
            $param['captcha'] = $param['captcha'] ?? '0';
            $param['key'] = $param['key'] ?? 'skip';
        }

        try {
            validate(LoginValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        // 验证码
        $captcha = new Captcha();
        if (!empty($param['_skip_cap'])) {
            // skip
        } else if (!$captcha->check($param['captcha'], $param['key'])) {
            return dataReturn(-5, '验证码错误');
        }

        $account = trim($param['username']);

        // 管理员 = sp_user 中 group_id=1 的账号
        $userModel = new User();
        $userInfo = $userModel->where('group_id', 1)
            ->where(function ($query) use ($account) {
                $query->where('username', $account)
                    ->whereOr('phone', $account)
                    ->whereOr('email', $account);
            })->find();

        if (empty($userInfo)) {
            return dataReturn(-2, '用户名密码错误');
        }
        $userInfo = $userInfo->toArray();

        if ($userInfo['password'] != makePassword($param['password'])) {
            return dataReturn(-3, '用户名密码错误');
        }

        if ($userInfo['status'] == 2) {
            return dataReturn(-4, '您已被禁用');
        }

        // 管理员拥有全部可见菜单
        $authMenu = $this->menuTree();

        $userModel->updateById([
            'last_visit_time' => now()
        ], $userInfo['id']);

        $token = setJWT([
            'id' => $userInfo['id'],
            'role_id' => 1,
            'nickname' => $userInfo['nickname'],
            'avatar' => $userInfo['avatar'],
            'code' => $userInfo['code']
        ]);

        cookie('admin_token', $token, [
            'expire' => 604800,
            'path' => '/',
            'httponly' => false,
            'samesite' => 'lax'
        ]);

        return dataReturn(0, '登录成功', [
            'userInfo' => [
                'id' => $userInfo['id'],
                'role_id' => 1,
                'userName' => $userInfo['nickname'],
                'avatar' => $userInfo['avatar'],
                'code' => $userInfo['code']
            ],
            'token' => $token,
            'menu' => $authMenu
        ]);
    }

    /**
     * 当前后台可见菜单树（登录与前台刷新菜单共用）。
     */
    public function menuTree(): array
    {
        $field = 'id,pid,name,auth,path,icon,component,hidden,is_menu';
        $authMenu = (new AdminNode())->field($field)
            ->where('status', 1)->where('is_menu', 2)->order('sort desc')->select()->toArray();

        foreach ($authMenu as $key => $vo) {
            $authMenu[$key]['meta'] = [
                'icon' => $vo['icon'],
                'title' => $vo['name'],
                'type' => strpos($vo['path'], 'http') === 0 ? 'iframe' : 'menu',
                'hidden' => $vo['hidden'] == 1
            ];
            // 确保名称唯一
            $authMenu[$key]['name'] = strpos($vo['path'], 'http') === 0 ? $vo['name'] . '_' . $vo['id'] : $vo['name'] . $vo['path'];

            if ($vo['pid'] == 0) {
                unset($authMenu[$key]['component']);
            }
        }

        return makeTree($authMenu);
    }
}
