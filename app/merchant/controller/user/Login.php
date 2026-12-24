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
namespace app\merchant\controller\user;

use app\BaseController;
use app\merchant\service\LoginService;
use utils\Captcha;

class Login extends BaseController
{
    /**
     * 后端登录
     */
    public function index(LoginService $loginService)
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

    public function smsCode(LoginService $loginService){
        return  $loginService->smsCode(input('post.') );


    }

    public function smsLogin(LoginService $loginService)
    {
        return json($loginService->smsLogin(input('post.')));
    }
}