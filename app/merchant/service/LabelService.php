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

use app\admin\validate\LabelValidate;
use app\common\model\user\UserLabel;
use app\common\model\user\UserLabelRelation;
use think\db\exception\DbException;
use think\exception\ValidateException;

class LabelService
{
    protected $labelModel;
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->labelModel = new UserLabel();
    }

    /**
     * 获取标签列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($param['name'])) {
            $where[] = ['name', '=', $param['name']];
        }

        $list = $this->labelModel->withCount(['used' => function ($query) {
            $query->where('seller_id', $this->sellerBase['seller_id']);
        }])->where($where)->order('id desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加标签
     * @param array $param
     * @return array
     */
    public function addLabel(array $param): array
    {
        // 检验完整性
        try {
            validate(LabelValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $has = $this->labelModel->checkUnique([
            'name' => $param['name']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该标签已经存在');
        }

        $param['seller_id'] = $this->sellerBase['seller_id'];
        $param['create_time'] = now();

        return $this->labelModel->insertOne($param);
    }

    /**
     * 编辑标签
     * @param array $param
     * @return array
     */
    public function editLabel(array $param): array
    {
        // 检验完整性
        try {
            validate(LabelValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $this->labelModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该标签已经存在');
        }

        return $this->labelModel->updateByWhere($param, [
            'id' => $param['id'],
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 删除标签
     * @param int $id
     * @return array
     */
    public function delLabel(int $id): array
    {
        $has = (new UserLabelRelation())->where([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ])->find();
        if (!empty($has)) {
            return dataReturn(-10, '该标签已经被使用无法删除');
        }

        return $this->labelModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}