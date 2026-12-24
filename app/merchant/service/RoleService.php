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

use app\merchant\validate\SellerRoleValidate;
use app\common\model\system\SellerRole;
use think\db\exception\DbException;
use think\exception\ValidateException;

class RoleService
{
    protected $sellerRoleModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->sellerRoleModel = new SellerRole();
    }

    /**
     * 获取角色列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $name = $param['name'];

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        $list = $this->sellerRoleModel->where($where)->order('id desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加角色
     * @param array $param
     * @return array
     */
    public function addRole(array $param): array
    {
        // 检验完整性
        try {
            validate(SellerRoleValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $has = $this->sellerRoleModel->checkUnique([
            'seller_id' => $this->sellerBase['seller_id'],
            'name' => $param['name']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该角色已经存在');
        }

        if (strpos($param['role_node'], '122,123') == false) {
            $param['role_node'] .= ',122,123';
        }

        $param['seller_id'] = $this->sellerBase['seller_id'];
        $param['create_time'] = now();
        return $this->sellerRoleModel->insertOne($param);
    }

    /**
     * 编辑角色
     * @param array $param
     * @return array
     */
    public function editRole(array $param): array
    {
        // 检验完整性
        try {
            validate(SellerRoleValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $this->sellerRoleModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该角色已经存在');
        }

        if (strpos($param['role_node'], '122,123') == false) {
            $param['role_node'] .= ',122,123';
        }

        return $this->sellerRoleModel->updateByWhere($param, [
            'seller_id' => $this->sellerBase['seller_id'],
            'id' => $param['id']
        ]);
    }

    /**
     * 删除角色
     * @param int $id
     * @return array
     */
    public function delRole(int $id): array
    {
        // 子账号功能已下线（sp_seller_user 停用），没有账号会引用角色，直接允许删除
        return $this->sellerRoleModel->delByWhere([
            'seller_id' => $this->sellerBase['seller_id'],
            'id' => $id
        ]);
    }
}