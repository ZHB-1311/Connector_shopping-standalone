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

use app\admin\validate\AdminNodeValidate;
use app\common\model\system\AdminNode;
use think\exception\ValidateException;

class MenuService
{
    /**
     * 获取菜单树
     * @return array
     */
    // getMenuTree：取菜单树；mode=disabled 时只取 status=2（禁用）节点并补齐其祖先链，
    // 避免 makeTree 把找不到父级的禁用项当孤儿丢弃（之前勾选后无数据就是这原因）；
    // 其余情况只取 status=1（正常），禁用项不与正常项混在同一列表
    public function getMenuTree(string $mode = 'normal'): array
    {
        $adminNodeModel = new AdminNode();

        if ($mode === 'disabled') {
            // 先把全部禁用项取出来
            $disabled = $adminNodeModel->getAllList(['status' => 2], '*', 'sort desc')['data']->toArray();
            if (empty($disabled)) {
                return dataReturn(0, 'success', []);
            }
            // 逐级向上补齐祖先：禁用项的父级本身是正常菜单（不在结果里），不取出来 makeTree 会丢孤儿节点
            $ids = array_column($disabled, 'id');
            $need = array_values(array_unique(array_filter(array_column($disabled, 'pid'), function ($p) use ($ids) {
                return $p != 0 && !in_array($p, $ids, true);
            })));
            while (!empty($need)) {
                $parents = $adminNodeModel->getAllList([['id', 'in', $need]], '*', 'sort desc')['data']->toArray();
                if (empty($parents)) {
                    break;
                }
                $next = [];
                foreach ($parents as $p) {
                    // 该父节点若还没收录，就加进结果；同时继续向上找它的父级
                    if (!in_array($p['id'], $ids, true)) {
                        $ids[] = $p['id'];
                        $disabled[] = $p;
                    }
                    if ($p['pid'] != 0 && !in_array($p['pid'], $ids, true)) {
                        $next[] = $p['pid'];
                    }
                }
                $need = array_values(array_unique($next));
            }
            return dataReturn(0, 'success', makeTree($disabled));
        }

        $list = $adminNodeModel->getAllList(['status' => 1], '*', 'sort desc')['data'];
        return dataReturn(0, 'success', makeTree($list->toArray()));
    }

    /**
     * 添加菜单
     * @param array $param
     * @return array
     */
    public function addMenu(array $param): array
    {
        try {
            validate(AdminNodeValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $adminNodeModel = new AdminNode();
        $param['create_time'] = now();
        return $adminNodeModel->insertOne($param);
    }

    /**
     * 编辑菜单
     * @param array $param
     * @return array
     */
    public function editMenu(array $param): array
    {
        try {
            validate(AdminNodeValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $adminNodeModel = new AdminNode();
        $param['update_time'] = now();
        return $adminNodeModel->updateById($param, $param['id']);
    }

    /**
     * 删除带单
     * @param int $id
     * @return array
     */
    public function delMenu(int $id): array
    {
        $adminNodeModel = new AdminNode();

        $has = $adminNodeModel->findOne(['pid' => $id])['data'];
        if (!empty($has)) {
            return dataReturn(-1, '该菜单下有子菜单，不可删除');
        }

        return $adminNodeModel->delById($id);
    }

    /**
     * 获取菜单节点树
     * @return array
     */
    public function getNodeTree(): array
    {
        $adminNodeModel = new AdminNode();
        $nodeList = $adminNodeModel->getAllList(['status' => 1], 'id,name,pid', 'sort desc')['data'];
        return makeTree($nodeList->toArray());
    }

    /**
     * 获取超管的节点
     * @return array
     */
    public function getSuperAdminNode(): array
    {
        $adminNodeModel = new AdminNode();
        return $adminNodeModel->getAllList([
            'status' => 1,
            'is_menu' => 2
        ], 'id,name,path,pid,icon', 'sort desc')['data']->toArray();
    }
}