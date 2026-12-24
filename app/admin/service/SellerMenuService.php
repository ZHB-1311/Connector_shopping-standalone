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

use app\common\model\system\SellerNode;

class SellerMenuService
{
    protected $sellerNodeModel;

    public function __construct()
    {
        $this->sellerNodeModel = new SellerNode();
    }

    /**
     * 获取菜单树
     * @return array
     */
    public function getMenuTree(): array
    {
        $list = $this->sellerNodeModel->getAllList(['status' => 1], '*', 'sort desc')['data'];

        return dataReturn(0, 'success', makeTree($list->toArray()));
    }

    /**
     * 添加菜单
     * @param array $param
     * @return array
     */
    public function addMenu(array $param): array
    {
        $param['create_time'] = now();
        return $this->sellerNodeModel->insertOne($param);
    }

    /**
     * 编辑菜单
     * @param array $param
     * @return array
     */
    public function editMenu(array $param): array
    {
        $param['update_time'] = now();
        return $this->sellerNodeModel->updateById($param, $param['id']);
    }

    /**
     * 删除带单
     * @param int $id
     * @return array
     */
    public function delMenu(int $id): array
    {
        $has = $this->sellerNodeModel->findOne(['pid' => $id])['data'];
        if (!empty($has)) {
            return dataReturn(-1, '该菜单下有子菜单，不可删除');
        }

        return $this->sellerNodeModel->delById($id);
    }

    /**
     * 获取菜单节点树
     * @return array
     */
    public function getNodeTree(): array
    {
        $adminNodeModel = new SellerNode();
        $nodeList = $adminNodeModel->getAllList([
            'status' => 1
        ], 'id,name,pid', 'sort desc')['data'];
        return makeTree($nodeList->toArray());
    }
}