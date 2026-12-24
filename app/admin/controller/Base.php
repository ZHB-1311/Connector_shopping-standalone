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
namespace app\admin\controller;

use app\BaseController;

class Base extends BaseController
{
    public function initialize()
    {
        crossDomain();
        $this->checkAuth();
        // 分页设置：鉴权后、动作执行前，把当前接口配置的每页条数写回请求参数
        applyConfiguredPageLimit('admin');
    }

    /**
     * 权限检测
     */
    protected function checkAuth()
    {

        // 校验用户的权限
        $userInfo = getJWT(getHeaderToken());


        if (empty($userInfo)) {
            exit(json_encode(dataReturn(401, '登录过期')));
        }

        // 后台没有 PHP 会话（鉴权全靠 JWT），但很多 service 仍用 session('admin_id')
        // 写操作人，导致状态记录里操作人恒为空。这里把 JWT 身份落到 request 上下文，
        // service 侧统一用 admin_operator() 取，兼容旧 session 写法且不需要登录时改签名。
        $request = request();
        $request->adminUserId = intval($userInfo['id'] ?? 0);
        $request->adminUserName = (string)($userInfo['nickname'] ?? $userInfo['code'] ?? '');

        $controller = lcfirst(request()->controller());
        $action = request()->action();
        $routePath = $controller . '/' . $action;

        $skipAuth = config('auth.skip_auth');

        if (!isset($skipAuth[$controller . '/*']) && !isset($skipAuth[$routePath]) && $userInfo['role_id'] != 1) {
            // 读取权限节点对比
            $authMap = cache('admin_' . $userInfo['id'] . '_auth_node');
            if (!isset($authMap[$routePath])) {
                if (!config('auth.node_enforce')) {
                    \think\facade\Log::record('[auth-shadow] deny ' . $routePath . ' uid=' . $userInfo['id'], 'info');
                    return;
                }
                exit(json_encode(dataReturn(403, '您无权限')));
            }
        }
    }
}