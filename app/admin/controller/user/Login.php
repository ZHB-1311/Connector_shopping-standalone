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

namespace app\admin\controller\user;

use app\admin\service\LoginService;
use app\BaseController;
use utils\Captcha;

class Login extends BaseController
{
    /**
     * 登录页信息
     */
    public function index()
    {
        $config = config('shop');

        return jsonReturn(0, 'success', [
            'version' => config('version.version'),
            'title' => $config['title']
        ]);
    }

    /**
     * 登录
     */
    public function doLogin(LoginService $loginService)
    {
        return json($loginService->doLogin(input('post.')));
    }

    /**
     * 验证码
     */
    public function captcha()
    {
        $captcha = new Captcha();
        return jsonReturn(0, 'success', $captcha->create());
    }

    /**
     * 退出登录（JWT 无状态，前端清除本地 token 即可）
     */
    public function logout()
    {
        cookie('admin_token', null, [
            'expire' => -1,
            'path' => '/',
            'httponly' => false,
            'samesite' => 'lax'
        ]);

        return jsonReturn(0, '退出成功');
    }
}