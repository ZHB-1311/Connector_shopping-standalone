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

namespace app\index\service;

use app\index\validate\LoginValidate;
use app\common\model\user\User;
use think\exception\ValidateException;
use think\captcha\facade\Captcha;

class LoginService
{
    /**
     * 处理登陆
     * @param array $param
     * @return array
     */
    public function doLogin(array $param): array
    {
        try {
            validate(LoginValidate::class)->scene('login_' . $param['loginType'])->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }


        try {

            $userModel = new User();
            if ($param['loginType'] == 1) {

                $userInfo = $userModel->where('phone', $param['phone'])->find();

                if (empty($userInfo)) {
                    $userInfo = $userModel->where('username', $param['phone'])->find();

                    if (empty($userInfo)) {
                        $userInfo = $userModel->where('email', $param['phone'])->find();
                    }

                    if (empty($userInfo)) {
                        return dataReturn(-2, "用户名密码错误");
                    }



                }


                if (makePassword($param['password']) != $userInfo['password']) {
                    return dataReturn(-3, "用户名密码错误");
                }
            } else if ($param['loginType'] == 2) {

                // 检测验证码
                $code = cache($param['phone'] . '_' . $param['type']);
                if ($param['code'] != $code) {
                    return dataReturn(-3, "验证码错误");
                }
                cache($param['phone'] . '_' . $param['type'], null);

                $userInfo = $userModel->where('phone', $param['phone'])->find();
                if (empty($userInfo)) {
                    return dataReturn(-4, "该用户尚未注册");
                }
            }



            session('home_user_id', $userInfo['id']);
            session('home_user_name', $userInfo['nickname']);
            session('home_user_avatar', $userInfo['avatar']);


            $userModel->updateById([
                'last_visit_time' => now()
            ], $userInfo['id']);


            return dataReturn(0, "登陆成功");

        } catch (\Exception $e) {

            return dataReturn(-5, $e->getMessage());
        }
    }

    /**
     * 处理注册
     * @param array $param
     * @return array
     */
    public function doReg(array $param): array
    {
        if( $param['type'] == 'reg_type') {

            try {
                validate(LoginValidate::class)->scene('reg2')->check($param);
            } catch (ValidateException $e) {
                return dataReturn(-1, $e->getError());
            }

            try {

                // 检测验证码
                if (!Captcha::check($param['vcode'])) {
                    return dataReturn(-2, "验证码错误");
                }

                $userModel = new User();
                $has = $userModel->field('id')->where('username', $param['username'])->find();
                if (!empty($has)) {
                    return dataReturn(-2, "该手机号已经注册，请直接登录。");
                }

                $has2 = $userModel->field('id')->where('email', $param['email'])->find();
                if (!empty($has2)) {
                    return dataReturn(-2, "该邮箱已经注册，请直接登录。");
                }


                $regParam = [
                    'code' => uniqid(),
                    'source_id' => 3,
                    'nickname' =>  $param['username'],
                    'username'=>$param['username'],
                    'email' => $param['email'],
                    'avatar' => '/statics/home/default/image/avatar.jpeg',
                    'password' => makePassword($param['password']),
                    'register_time' => now(),
                    'create_time' => now(),
                    'group_id'=>4
                ];

                $res = $userModel->insertOne($regParam);




                if ($res['code'] == 0) {
                    $res['msg'] = '注册成功';
                }

                return $res;
            } catch (\Exception $e) {

                return dataReturn(-5, $e->getMessage());
            }


        }else{ //注册方式

            try {
                validate(LoginValidate::class)->scene('reg')->check($param);
            } catch (ValidateException $e) {
                return dataReturn(-1, $e->getError());
            }

            try {

                // 检测验证码
                $code = cache($param['phone'] . '_' . $param['type']);

                if ($param['code'] != $code) {
                    return dataReturn(-3, "验证码错误");
                }
                cache($param['phone'] . '_' . $param['type'], null);

                $userModel = new User();
                $has = $userModel->field('id')->where('phone', $param['phone'])->find();
                if (!empty($has)) {
                    return dataReturn(-2, "该用手机号已经注册，请直接登录。");
                }

                if(isset($param['email'])){
                    $has2 = $userModel->field('id')->where('email', $param['email'])->find();
                    if (!empty($has2)) {
                        return dataReturn(-2, "该邮箱已经注册，请直接登录。");
                    }

                }


                $regParam = [
                    'code' => uniqid(),
                    'source_id' => 3,
                    'username'=>$param['phone'],
                    'nickname' =>  '用户' . substr($param['phone'], -4),
                    'phone' => $param['phone'],
                    'avatar' => '/statics/home/default/image/avatar.jpeg',
                    'password' => makePassword($param['password']),
                    'register_time' => now(),
                    'create_time' => now(),
                    'group_id'=>4
                ];

                $res = $userModel->insertOne($regParam);
                if ($res['code'] == 0) {
                    $res['msg'] = '注册成功';
                }

                return $res;
            } catch (\Exception $e) {

                return dataReturn(-5, $e->getMessage());
            }

        }



    }

    /**
     * 忘记密码
     * @param array $param
     * @return array
     */
    public function forgetPassword(array $param): array
    {
        // try {
        //     validate(LoginValidate::class)->check($param);
        // } catch (ValidateException $e) {
        //     return dataReturn(-1, $e->getError());
        // }

        try {

            // 检测验证码
            $code = cache($param['phone'] . '_' . $param['type']);
            if ($param['code'] != $code) {
                return dataReturn(-3, "验证码错误");
            }
            cache($param['phone'] . '_' . $param['type'], null);

            $userModel = new User();
            $has = $userModel->field('id')->where('phone', $param['phone'])->find();
            if (empty($has)) {
                return dataReturn(-2, "该用手机号未注册");
            }

            $updateParam = [
                'password' => makePassword($param['password']),
                'update_time' => now()
            ];

            $res = $userModel->updateById($updateParam, $has['id']);
            if ($res['code'] == 0) {
                $res['msg'] = '重置成功';
            }

            return $res;
        } catch (\Exception $e) {

            return dataReturn(-5, $e->getMessage());
        }
    }
}