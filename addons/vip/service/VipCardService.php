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
namespace addons\vip\service;

use addons\vip\model\VipCard;
use addons\vip\validate\VipCardValidate;
use think\exception\ValidateException;

class VipCardService
{
    protected $vipCardModel;

    public function __construct()
    {
        $this->vipCardModel = new VipCard();
    }

    /**
     * 获取会员卡列表
     * @param array $param
     * @return array
     */
    public function getCardList(array $param) : array
    {
        $where = [];
        if (!empty($param['title'])) {
            $where[] = ['title', 'like', '%' . $param['title'] . '%'];
        }

        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        return $this->vipCardModel->getPageList($param['limit'], $where);
    }

    /**
     * 创建会员卡
     * @param array $param
     * @return array
     */
    public function addCard(array $param) : array
    {
        try {
            validate(VipCardValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }

        $has = $this->vipCardModel->findOne(['title' => $param['title']])['data'];
        if (!empty($has)) {
            return dataReturn(-3, '该会员卡已经存在');
        }

        $param['create_time'] = now();
        return $this->vipCardModel->insertOne($param);
    }

    /**
     * 编辑会员卡
     * @param array $param
     * @return array
     */
    public function editCard(array $param) : array
    {
        try {
            validate(VipCardValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }

        $has = $this->vipCardModel->findOne([
            ['title', '=', $param['title']],
            ['id', '<>', $param['id']]
        ])['data'];
        if (!empty($has)) {
            return dataReturn(-3, '该会员卡已经存在');
        }

        $param['update_time'] = now();
        return $this->vipCardModel->updateById($param, $param['id']);
    }

    /**
     * 删除会员卡
     * @param int $id
     * @return array
     */
    public function delCard(int $id) : array
    {
        return $this->vipCardModel->delById($id);
    }
}