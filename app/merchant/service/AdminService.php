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

use app\common\model\system\SellerRole;

/**
 * 商户端「管理员（子账号）」管理
 *
 * 2026-11-06 起子账号功能下线：商户登录身份已统一到 sp_seller 一行（账号=简码、密码=简码+123），
 * 不再有 sp_seller_user 子账号。这里所有写接口统一返回下线提示，菜单节点已在 sp_seller_node 隐藏。
 */
class AdminService
{
    // 下线提示文案：所有接口共用，前端直接展示
    const DISABLED_MSG = '子账号（管理员）功能已下线，商户统一使用简码账号登录';

    protected $sellerBase;

    public function __construct()
    {
        // JWT 里已有 seller_id / id，读出来给下面的方法用
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
    }

    /**
     * 获取管理员列表
     * @param array $param
     * @return array
     */
    public function getList(array $param): array
    {
        // 已下线：返回空列表而不是报错，老页面打开不会崩
        return dataReturn(0, self::DISABLED_MSG, [
            'data' => [], 'total' => 0, 'per_page' => 20, 'current_page' => 1, 'last_page' => 1
        ]);
    }

    /**
     * 添加管理员
     * @param array $param
     * @return array
     */
    public function addAdmin(array $param): array
    {
        // 已下线：拒绝写入，避免再产生 sp_seller_user 子账号
        return dataReturn(-1, self::DISABLED_MSG);
    }

    /**
     * 编辑管理员
     * @param array $param
     * @return array
     */
    public function editAdmin(array $param): array
    {
        // 已下线：拒绝写入
        return dataReturn(-1, self::DISABLED_MSG);
    }

    /**
     * 获取可选角色
     * @return array
     */
    public function getAdminInfo()
    {
        // 角色表仍保留供其它模块下拉；这里不再读 sp_seller_user
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['status', '=', 1];
        $where[] = ['role_node', '<>', '*'];

        return (new SellerRole())->getAllList($where);
    }

    /**
     * 删除管理员
     * @param int $id
     * @return array
     */
    public function delAdmin(int $id): array
    {
        // 已下线：没有子账号可删
        return dataReturn(-1, self::DISABLED_MSG);
    }
}
