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

use app\common\model\goods\SellerGoodsAttrTpl;
use think\db\exception\DbException;

class GoodsAttrService
{
    protected $goodsAttrTplModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->goodsAttrTplModel = new SellerGoodsAttrTpl();
    }

    /**
     * 获取商品属性列表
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

        $list = $this->goodsAttrTplModel->where($where)->order('id desc')->paginate($limit)->each(function ($item, $key) {
            $item->attr = json_decode($item->value, true);
        });

        return dataReturn(0, 'success', $list);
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

        $has = $this->goodsAttrTplModel->checkUnique([
            'seller_id' => $this->sellerBase['seller_id'],
            'name' => $name
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该模板名称已经存在');
        }

        $addParam['seller_id'] = $this->sellerBase['seller_id'];
        $addParam['name'] = $name;
        $addParam['value'] = json_encode($param);

        return $this->goodsAttrTplModel->insertOne($addParam);
    }

    /**
     * 编辑商品属性
     * @param array $param
     * @return array
     */
    public function editGoodsAttr(array $param): array
    {
        $name = $param['name'];
        $id = $param['id'];
        unset($param['name'], $param['id']);

        $where[] = ['id', '<>', $id];
        $where[] = ['name', '=', $name];
        $has = $this->goodsAttrTplModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '属性名已经存在');
        }

        $editParam['name'] = $name;
        $editParam['value'] = json_encode($param);

        return $this->goodsAttrTplModel->updateByWhere($editParam, [
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 获取编辑信息
     * @param int $id
     * @return array
     */
    public function getEditInfo(int $id): array
    {
        $info = $this->goodsAttrTplModel->findOne([
            'seller_id' => $this->sellerBase['seller_id'],
            'id' => $id
        ])['data'];

        return dataReturn(0, 'success', [
            'info' => $info,
            'attr' => json_decode($info['value'], true)
        ]);
    }

    /**
     * 删除属性
     * @param int $id
     * @return array
     */
    public function delAttr(int $id): array
    {
        return $this->goodsAttrTplModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}