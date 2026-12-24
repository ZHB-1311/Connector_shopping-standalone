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
namespace app\api\controller;

use app\common\service\FootprintService;
use app\common\service\StoreService;
use app\common\service\UserService;
use think\facade\Log;

class User extends Base
{
    /**
     * 获取用户中心首页数据
     */
    public function index(UserService $userService)
    {
        return json($userService->getMyBaseInfo($this->user['id']));
    }

    /**
     * 获取用户基础数据
     */
    public function info(UserService $userService)
    {
        return json($userService->getUserInfo($this->user['id']));
    }

    /**
     * 修改用户信息
     */
    public function update(UserService $userService)
    {
        return json($userService->updateInfo(input('post.')));
    }

    /**
     * 修改绑定手机号
     */
    public function changePhone(UserService $userService)
    {
        $param = input('post.');
        $param['user_id'] = $this->user['id'];

        return json($userService->changePhone($param));
    }

    /**
     * 修改密码
     */
    public function changePassword(UserService $userService)
    {
        $param = input('post.');
        $param['user_id'] = $this->user['id'];

        return json($userService->changePassword($param));
    }

    /**
     * 获取等级信息
     */
    public function level(UserService $userService)
    {
        return json($userService->getLevelInfo());
    }

    /**
     * 申请入驻
     */
    public function apply(StoreService $service)
    {
        $param = input('post.');
        $res = $service->doApply($param);
        // applyQualityHook：入驻申请成功后同步写资质表 sp_user_company_license（status=0 待审核），
        // 对齐老站 /index/user/qualityupload 的行为——报价接口（QuotationService）要求该表 status=1 才放行；
        // 写资质失败不回滚申请本身，只记日志（资质可由后台审核执照侧补录）
        if ($res['code'] == 0) {
            try {
                if (($param['apply_type'] ?? 2) == 2 && empty($param['corpname'])) {
                    $param['corpname'] = $param['seller_name'] ?? '';
                }
                (new UserService())->setQuality($param, $this->user['id']);
            } catch (\Throwable $e) {
                Log::error('入驻申请写资质表失败: ' . $e->getMessage());
            }
        }
        return json($res);
    }

    /**
     * 获取商户入驻基础信息
     */
    public function sellerData(StoreService $service)
    {
        return json($service->getSellerData());
    }

    /**
     * 申请记录
     */
    public function applyLog(UserService $service)
    {
        return json($service->applyInfo());
    }

    /**
     * 查看初始密码
     */
    public function showPwd(UserService $service)
    {
        return json($service->showPwd((string) input('post.pwd', '')));
    }
  /**
     * 我的足迹
     */
    public function footprint(FootprintService $service)
    {
        return json($service->getFootprintList(input('param.')));
    }

    /**
     * 清理我的足迹
     */
    public function clearFootprint(FootprintService $service)
    {
        return json($service->delFootprint());
    }

    /**
     * 绑定手机号
     */
    public function bindPhoneNumber(UserService $service)
    {
        return json($service->bindPhoneNumber(input('post.')));
    }
}