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

use app\merchant\validate\GoodsCateValidate;
use app\common\model\goods\SellerGoodsCate;
use app\common\model\goods\SellerGoodsCateRelation;
use think\exception\ValidateException;

class GoodsCateService
{
    protected $sellerBase = [];
    protected $goodsCateModel;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->goodsCateModel = new SellerGoodsCate();
    }

    /**
     * 获取分类列表
     * @return array
     */
    public function getCateList(): array
    {
        $list = $this->goodsCateModel->getAllList([
            'seller_id' => $this->sellerBase['seller_id'],
        ], "*", "id asc");
        return dataReturn(0, 'success', makeTree($list['data']->toArray()));
    }

    /**
     * 添加商品分类
     * @param array $param
     * @return array
     */
    public function addGoodsCate(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }

        // 检验完整性
        try {
            validate(GoodsCateValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $has = $this->goodsCateModel->checkUnique([
            'seller_id' => $this->sellerBase['seller_id'],
            'name' => $param['name']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '分类名已经存在');
        }

        if ($param['pid'] == 0) {
            $param['level'] = 1;
        } else {
            $parentInfo = $this->goodsCateModel->findOne([
                'id' => $param['pid']
            ], 'pid')['data'];

            if ($parentInfo['pid'] == 0) {
                $param['level'] = 2;
            } else {
                $param['level'] = 3;
            }
        }

        $param['seller_id'] = $this->sellerBase['seller_id'];
        $param['create_time'] = now();
        return $this->goodsCateModel->insertOne($param);
    }

    /**
     * 编辑商品分类
     * @param array $param
     * @return array
     */
    public function editGoodsCate(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }

        // 检验完整性
        try {
            validate(GoodsCateValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $this->goodsCateModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '分类名已经存在');
        }

        // 处理子分类隐藏
        $this->goodsCateModel->updateByWhere([
            'status' => $param['status'],
            'update_time' => now()
        ], [
            'pid' => $param['id']
        ]);

        return $this->goodsCateModel->updateById($param, $param['id']);
    }

    /**
     * 获取编辑信息
     * @return array
     */
    public function getEditInfo(): array
    {
        $pid = input('param.pid');
        $id = input('param.id');

        if (0 == $pid) {
            $pName = '顶级分类';
        } else {
            $pName = $this->goodsCateModel->getInfoById($pid)['data']['name'];
        }

        return dataReturn(0, 'success', [
            'info' => $this->goodsCateModel->findOne([
                'seller_id' => $this->sellerBase['seller_id'],
                'id' => $id
            ])['data'],
            'pName' => $pName,
        ]);
    }

    /**
     * 删除商品分类
     * @param int $id
     * @return array
     */
    public function delGoodsCate(int $id): array
    {
        // 查询是否有商品使用否则不让删
        $relationModel = new SellerGoodsCateRelation();
        $relationInfo = $relationModel->findOne([
            'cate_id' => $id
        ], 'id')['data'];
        if (!empty($relationInfo)) {
            return dataReturn(-1, '有商品在使用该分类，不可删除');
        }

        $has = $this->goodsCateModel->findOne([
            'seller_id' => $this->sellerBase['seller_id'],
            'pid' => $id
        ], 'id')['data'];
        if (!empty($has)) {
            return dataReturn(-2, '该分类下有子分类，不可删除');
        }

        return $this->goodsCateModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}