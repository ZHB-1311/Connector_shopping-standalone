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

use app\admin\validate\SellerCateValidate;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerCate;
use think\exception\ValidateException;

class SellerCateService
{
    protected $sellerCateModel;

    public function __construct()
    {
        $this->sellerCateModel = new SellerCate();
    }

    /**
     * 获取商户经营类目列表
     * @param array $param
     * @return array
     */
    public function getCateList(array $param): array
    {
        $where = [];
        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        return $this->sellerCateModel->getPageList($param['limit'], $where);
    }

    /**
     * 添加商户经营类目
     * @param array $param
     * @return array
     */
    public function addCate(array $param): array
    {
        try {
            validate(SellerCateValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        $has = $this->sellerCateModel->findOne(['name' => $param['name']])['data'];
        if (!empty($has)) {
            return dataReturn(-4, '该类目已经存在');
        }

        $param['create_time'] = now();

        return $this->sellerCateModel->insertOne($param);
    }

    /**
     * 编辑商户经营类目
     * @param array $param
     * @return array
     */
    public function editCate(array $param): array
    {
        try {
            validate(SellerCateValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-3, $e->getError());
        }

        $has = $this->sellerCateModel->findOne([
            ['name', '=', $param['name']],
            ['id', '<>', $param['id']],
        ])['data'];
        if (!empty($has)) {
            return dataReturn(-4, '该类目已经存在');
        }

        $param['update_time'] = now();

        return $this->sellerCateModel->updateById($param, $param['id']);
    }

    /**
     * 删除商户经营类目
     * @param int $id
     * @return array
     */
    public function delCate(int $id): array
    {
        $hasUsed = (new Seller())->findOne(['cate_id' => $id])['data'];
        if (!empty($hasUsed)) {
            return dataReturn(-4, '该类目下有商户，不可以删除');
        }

        return $this->sellerCateModel->delById($id);
    }
}