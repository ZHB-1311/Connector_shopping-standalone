<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------

namespace app\index\controller\user;

use app\BaseController;
use app\index\service\LoginService;
use think\facade\View;
use think\captcha\facade\Captcha;

class Login extends BaseController
{
    /**
     * 登录
     */
    public function index(LoginService $loginService)
    {
        if (request()->isPost()) {

            return json($loginService->doLogin(input('post.')));
        }

        $base = getConfByType('base');
        $referer = request()->server('HTTP_REFERER');
        if (strpos($referer, 'login/index') ) {
            $referer ='';
        }
        View::assign([
            'title' => $base['website_title'],
            'ref'=>$referer
        ]);

        return View::fetch();
    }

    /**
     * 注册
     */
    public function reg(LoginService $loginService)
    {
        if (request()->isPost()) {

            return json($loginService->doReg(input('post.')));
        }

        $base = getConfByType('base');
        View::assign([
            'title' => $base['website_title']
        ]);

        return View::fetch();
    }

    /**
     * 退出登录
     */
    public function loginOut()
    {
        // 获取来源页面（上一页）
        $referer = request()->server('HTTP_REFERER');

        // 如果没有来源页面或来源页面是登录页，则跳转到首页
        if (empty($referer) || strpos($referer, 'login') !== false) {
            $referer = '/';
        }

        // 清除用户会话
        session('home_user_id', null);
        session('home_user_name', null);
        session('home_user_avatar', null);

        return redirect($referer);
    }

    /**
     * 验证码
     */
    public function captcha()
    {
        View::assign([
            'phone' => input('param.phone'),
            'type' => input('param.type')
        ]);

        return View::fetch();
    }

    public function verify()
    {
        return Captcha::create();
    }

    /**
     * 忘记密码
     */
    public function forget(LoginService $loginService)
    {
        if (request()->isPost()) {

            return json($loginService->forgetPassword(input('post.')));
        }

        $base = getConfByType('base');
        View::assign([
            'title' => $base['website_title']
        ]);

        return View::fetch();
    }
}