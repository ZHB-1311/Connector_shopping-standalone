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

use app\admin\validate\SellerTypeValidate;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerType;
use think\exception\ValidateException;

class SellerTypeService
{
    protected $sellerTypeModel;

    public function __construct()
    {
        $this->sellerTypeModel = new SellerType();
    }

    /**
     * 获取商户类型列表
     * @param array $param
     * @return array
     */
    public function getTypeList(array $param): array
    {
        $where = [];
        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        return $this->sellerTypeModel->getPageList(intval($param['limit'] ?? 20), $where);
    }

    /**
     * 添加商户类型
     * @param array $param
     * @return array
     */
    public function addType(array $param): array
    {
        try {
            validate(SellerTypeValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        if (($param['is_ensure'] == 1) && $param['ensure_amount'] < 0) {
                return dataReturn(-5, '保证金需大于0');
        }

        $has = $this->sellerTypeModel->findOne(['name' => $param['name']])['data'];
        if (!empty($has)) {
            return dataReturn(-4, '该类型已经存在');
        }

        $param['create_time'] = now();

        return $this->sellerTypeModel->insertOne($param);
    }

    /**
     * 编辑商户类型
     * @param array $param
     * @return array
     */
    public function editType(array $param): array
    {
        try {
            validate(SellerTypeValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        if (($param['is_ensure'] == 1) && $param['ensure_amount'] < 0) {
            return dataReturn(-5, '保证金需大于0');
        }

        $has = $this->sellerTypeModel->findOne([
            ['name', '=', $param['name']],
            ['id', '<>', $param['id']],
        ])['data'];
        if (!empty($has)) {
            return dataReturn(-4, '该类型已经存在');
        }

        $param['update_time'] = now();

        return $this->sellerTypeModel->updateById($param, $param['id']);
    }

    /**
     * 删除商户类型
     * @param int $id
     * @return array
     */
    public function delType(int $id): array
    {
        $hasUsed = (new Seller())->findOne(['type_id' => $id])['data'];
        if (!empty($hasUsed)) {
            return dataReturn(-4, '该类型下有商户，不可以删除');
        }

        return $this->sellerTypeModel->delById($id);
    }
}