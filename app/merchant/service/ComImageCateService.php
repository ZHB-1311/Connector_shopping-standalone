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

use app\merchant\validate\ComImagesCateValidate;
use app\common\model\system\ComImages;
use app\common\model\system\ComImagesCate;
use think\exception\ValidateException;

class ComImageCateService
{
    protected $sellerBase = [];
    protected $goodsCateModel;
    /**
     * @var ComImagesCate
     */
    private $comImagesCateModel;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->comImagesCateModel = new ComImagesCate();
    }

    /**
     * 图片分类列表
     * @return array
     */
    public function imageCateList(): array
    {
        $list = $this->comImagesCateModel->getAllList([
            'seller_id' => $this->sellerBase['seller_id']
        ])['data'];

        return dataReturn(0, 'success', makeTree($list->toArray()));
    }

    /**
     * 添加分类
     * @param $param
     * @return array
     */
    public function addComImageCate(array $param): array
    {
        // 检验完整性
        try {
            validate(ComImagesCateValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $has = $this->comImagesCateModel->checkUnique([
            'seller_id' => $this->sellerBase['seller_id'],
            'name' => $param['name']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '分类名已经存在');
        }

        $param['seller_id'] = $this->sellerBase['seller_id'];
        $param['create_time'] = now();
        return $this->comImagesCateModel->insertOne($param);
    }

    /**
     * 编辑图片分类
     * @param $param
     * @return array
     */
    public function editComImageCate(array $param): array
    {
        // 检验完整性
        try {
            validate(ComImagesCateValidate::class)->scene('edit')->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $this->comImagesCateModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '分类名已经存在');
        }

        return $this->comImagesCateModel->updateByWhere($param, [
            'id' => $param['id'],
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 获取编辑信息
     * @return array
     */
    public function getEditInfo(): array
    {
        $id = input('param.id');
        return dataReturn(0, 'success', [
            'info' => $this->comImagesCateModel->findOne([
                'seller_id' => $this->sellerBase['seller_id'],
                'id' => $id
            ])['data']
        ]);
    }

    /**
     * 删除图片分类
     * @param $id
     * @return array
     */
    public function delComImageCate($id)
    {
        if ($id == 0) {
            return dataReturn(-3, '不可删除');
        }

        $hasSub = $this->comImagesCateModel->findOne([
            'seller_id' => $this->sellerBase['seller_id'],
            'pid' => $id
        ], 'id')['data'];
        if (!empty($hasSub)) {
            return dataReturn(-1, '该分类下有子分类不可删除');
        }

        $comImagesModel = new ComImages();
        $hasUsed = $comImagesModel->findOne([
            'seller_id' => $this->sellerBase['seller_id'],
            'cate_id' => $id
        ], 'id')['data'];
        if (!empty($hasUsed)) {
            return dataReturn(-2, '该分类已经被使用无法删除');
        }

        return $this->comImagesCateModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}