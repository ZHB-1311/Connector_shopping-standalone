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

use app\common\model\goods\SellerGoodsAttrTpl;
use app\common\model\seller\Seller;
use app\common\service\GoodsAttrTplService;
use think\db\exception\DbException;

class GoodsAttrService
{
    /**
     * 获取商品属性列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        // 属性模板已从 sp_goods_attr_tpl 迁到 sp_sys_setting（配置 KV）
        $page = (int) ($param['page'] ?? 1);
        $name = (string) ($param['name'] ?? '');

        return GoodsAttrTplService::page($page, (int) $param['limit'], $name);
    }

    /**
     * 添加商品属性
     * @param array $param
     * @return array
     */
    public function addGoodsAttr(array $param): array
    {
        $name = $param['name'];
        unset($param['name']);

        if (GoodsAttrTplService::nameExists($name)) {
            return dataReturn(-2, '该模板名称已经存在');
        }

        return GoodsAttrTplService::add($name, $param);
    }

    /**
     * 编辑商品属性
     * @param array $param
     * @return array
     */
    public function editGoodsAttr(array $param): array
    {
        $name = $param['name'];
        $id = (int) $param['id'];
        unset($param['name'], $param['id']);

        if (GoodsAttrTplService::nameExists($name, $id)) {
            return dataReturn(-2, '属性名已经存在');
        }

        return GoodsAttrTplService::update($id, $name, $param);
    }

    /**
     * 获取商品参数列表
     * @param array $param
     * @return array
     */
    public function getSellerGoodsAttrList(array $param): array
    {
        $limit = $param['limit'];
        $name = $param['name'];

        $where = [];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        $sellerGoodsAttrModel = new SellerGoodsAttrTpl();
        $list = $sellerGoodsAttrModel->with(['sellerInfo'])->where($where)->order('id desc')->paginate($limit)->each(function ($item, $key) {
            $item->attr = json_decode($item->value, true);
        });

        return dataReturn(0, 'success', [
            'list' => $list,
            'seller' => (new Seller())->getAllList([
                'status' => 1
            ], 'id,name')['data']
        ]);
    }
}