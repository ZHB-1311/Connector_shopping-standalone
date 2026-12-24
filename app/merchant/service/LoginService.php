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
namespace app\merchant\service;

use app\merchant\validate\LoginValidate;
use app\common\model\seller\Seller;
use app\common\model\system\SellerNode;
use think\exception\ValidateException;
use think\facade\Db;
use utils\Captcha;
use utils\SparkTools;

class LoginService
{
    /**
     * merchantRowByAccount：按登录账号或手机号取商户登录行（含 password/salt）。
     * 登录身份已统一由 sp_seller 派生（login_account = 简码，password = makePassword(简码+123)），
     * 不再读写 sp_seller_user。
     * @param string $account 用户输入的账号或手机号
     * @return array|null
     */
    public function merchantRowByAccount(string $account): ?array
    {
        // 先按登录账号精确匹配（账号区分大小写，库是 utf8mb4_0900_ai_ci 不区分大小写，
        // 所以命中的行还要在 PHP 里再比一次，避免 ac1 能登进 AC1）
        $rows = Db::query(
            'SELECT id, code, name, phone, status, login_account, password, salt
               FROM sp_seller WHERE login_account = ? OR phone = ? LIMIT 5',
            [$account, $account]
        );
        $hit = null;
        foreach ($rows as $r) {
            // 账号精确命中（区分大小写）优先
            if ((string) $r['login_account'] === $account) {
                return $r;
            }
            // 手机号命中作为兜底
            if ((string) $r['phone'] === $account) {
                if ($hit === null) {
                    $hit = $r;
                }
            }
        }
        return $hit;
    }

    /**
     * applyMerchantPassword：把当前入参里的明文密码转成待落库的 password + salt。
     * 盐留空，实际哈希走 config('shop.salt')，与历史口径一致。
     * @param string $plain 明文密码
     * @return array{password:string,salt:string}
     */
    public static function hashMerchantPassword(string $plain): array
    {
        // salt 留空 => makePassword 内部取 config('shop.salt')
        return ['password' => makePassword($plain, ''), 'salt' => ''];
    }

    /**
     * buildSellerAuth：根据商户行组装接口统一返回体（购物车/商户后台共用）。
     * @param array  $sellerInfo sp_seller 行
     * @param string $plainPwd   明文密码（用于校验）
     * @return array
     */
    private function buildSellerAuth(array $sellerInfo, string $plainPwd): array
    {
        // 检测商户状态：status=2 表示禁用
        if ((int) $sellerInfo['status'] === 2) {
            return dataReturn(-8, '该商户已被禁用');
        }
        // 密码校验：只用 sp_seller.password（salt 空则取 config('shop.salt')）
        if ((string) $sellerInfo['password'] !== makePassword($plainPwd, $sellerInfo['salt'] ?? '')) {
            return dataReturn(-3, '账号密码错误');
        }
        return dataReturn(0, 'success', $sellerInfo);
    }

    /**
     * issueMerchantToken：商户登录成功后统一发 JWT + 组装权限菜单。
     * doLogin（账号密码）与 smsLogin（短信验证码）共用，避免两份逻辑漂移。
     * @param array $sellerInfo sp_seller 行（含 id/code/name）
     * @return array dataReturn 结构
     */
    private function issueMerchantToken(array $sellerInfo): array
    {
        // 商户即超级管理员：不再有子账号，权限直接取全部商户端菜单
        $sellerNodeModel = new SellerNode();
        $field = 'id,pid,name,auth,path,icon,component,hidden,is_menu';
        // 取全部可见菜单节点（is_menu=2 才进侧边栏）
        $authMenu = @$sellerNodeModel->field($field)
            ->where('status', 1)->where('is_menu', 2)->order('sort desc')->select()->toArray();

        // 逐条补 meta，前端菜单组件需要 title/icon 等字段
        foreach ($authMenu as $key => $vo) {
            $authMenu[$key]['meta'] = [
                'icon' => $vo['icon'],
                'title' => $vo['name'],
                'type' => 'menu',
                'hidden' => $vo['hidden'] == 1
            ];
            // 菜单 name 必须唯一，用「名称+路径」拼
            $authMenu[$key]['name'] = $vo['name'] . $vo['path'];
            // 一级菜单不需要 component
            if ($vo['pid'] == 0) {
                unset($authMenu[$key]['component']);
            }
        }
        // 树化
        $authMenu = makeTree($authMenu);

        // 记一个登录标记（原 last_login_time 存在 sp_seller_user，现已不再读写该表）
        cache('merchant_' . $sellerInfo['id'] . '_last_login', now(), 7 * 86400);

        // JWT：id 用商户 id（权限缓存 key、聊天 kefu_id 都靠它），code 用简码
        $token = setJWT([
            'id' => $sellerInfo['id'],
            'seller_id' => $sellerInfo['id'],
            'role_id' => 1,
            'nickname' => $sellerInfo['login_account'],
            'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
            'code' => $sellerInfo['code'],
            'seller_name' => $sellerInfo['name'],
            'isSuper' => 1
        ], config('shop.jwt_mer_key'));

        // 返回体字段名保持与前端的约定一致
        return dataReturn(0, '登录成功', [
            'userInfo' => [
                'id' => $sellerInfo['id'],
                'role_id' => 1,
                'userName' => $sellerInfo['login_account'],
                'avatar' => request()->domain() . '/statics/admin/default/image/avatar.png',
                'code' => $sellerInfo['code'],
                'seller_id' => $sellerInfo['id'],
                'seller_name' => $sellerInfo['name']
            ],
            'token' => $token,
            'menu' => $authMenu
        ]);
    }

    /**
     * 执行登录
     * @param array $param
     * @return array
     */
    public function doLogin(array $param): array
    {
        try {
            validate(LoginValidate::class)->scene('password')->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        // 校验验证码
        $captcha = new Captcha();
        if (!$captcha->check($param['captcha'], $param['key'])) {
            return dataReturn(-5, '验证码错误');
        }


        $userInfo = $this->merchantRowByAccount((string) $param['username']);

        if (empty($userInfo)) {
            return dataReturn(-2, '账号密码错误');
        }

        // 检测商户状态并校验密码（统一走 sp_seller 的 password/salt）
        $check = $this->buildSellerAuth($userInfo, (string) $param['password']);
        if ($check['code'] !== 0) {
            return $check;
        }

        // 商户是登录身份本身：不再区分子账号，直接发 token
        return $this->issueMerchantToken($userInfo);
    }


    public function smsCode($param){
        $phone = $param['phone'];
        // 校验验证码
        $captcha = new Captcha();
        if (!$captcha->check($param['captcha'], $param['key'])) {
            return dataReturn(-5, '验证码错误');
        }
        $type = 'mer_sms_code';

        $user = new Seller();
    $sellerInfo = $user->findOne([[
            'phone', '=' ,$phone],
            ['is_con','<>',1  ]
        ])['data'];
      
        if (empty($sellerInfo)) {
            return dataReturn(-2, '手机号码不存在');
        }

        $verifyData = session('captcha');

        $res = SparkTools::sendSms(['phone' => $phone, 'type' => $type]);



        $msg = '短信发送成功';
        if ($res['code'] != 0) {
            $msg = $res['msg'];
        }

        return json(['code' => 0, 'data' => [], 'msg' => $msg]);
    }


    public function smsLogin(array $param): array
    {
        $phone = $param['phone'];
        $type = 'mer_sms_code';

        try {
            validate(LoginValidate::class)->scene('sendSms')->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        // 校验验证码
        $captcha = new Captcha();
        if (!$captcha->check($param['captcha'], $param['key'])) {
            return dataReturn(-5, '验证码错误');
        }


        // 按手机号找商户：只取控制属性非「完全控制」的商户（沿用原口径）
        $sellerInfo = Db::query(
            'SELECT id, code, name, phone, status, login_account, password, salt
               FROM sp_seller WHERE phone = ? AND IFNULL(is_con, 0) <> 1 LIMIT 1',
            [$phone]
        );
        $sellerInfo = $sellerInfo[0] ?? null;

        if (empty($sellerInfo)) {
            return dataReturn(-2, '手机号码不存在');
        }

        // 检测商户状态：status=2 表示禁用
        if ((int) $sellerInfo['status'] === 2) {
            return dataReturn(-8, '该商户已被禁用');
        }

        // 发 token：与账号密码登录走同一套逻辑
        return $this->issueMerchantToken($sellerInfo);
    }








}