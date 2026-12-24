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

use app\admin\validate\LabelValidate;
use app\common\model\system\HotSearch;
use app\common\model\user\UserLabel;
use think\db\exception\DbException;
use think\exception\ValidateException;

class HotSearchService
{
    protected $hotSearchModel;

    public function __construct()
    {
        $this->hotSearchModel = new HotSearch();
    }

    /**
     * 获取热搜列表
     * @param array $param
     * @return array
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];

        $where = [];
        if (!empty($param['word'])) {
            $where[] = ['word', 'like', '%' . $param['word'] . '%'];
        }

        $list = $this->hotSearchModel->where($where)->order('sort desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加热搜
     * @param array $param
     * @return array
     */
    public function addHotSearch(array $param): array
    {
        $has = $this->hotSearchModel->checkUnique([
            'word' => $param['word']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该热搜词已经存在');
        }

        $param['create_time'] = now();
        return $this->hotSearchModel->insertOne($param);
    }

    /**
     * 编辑热搜
     * @param array $param
     * @return array
     */
    public function editHotSearch(array $param): array
    {
        $where[] = ['id', '<>', $param['id']];
        $where[] = ['word', '=', $param['word']];
        $has = $this->hotSearchModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该热搜词已经存在');
        }

        return $this->hotSearchModel->updateById($param, $param['id']);
    }

    /**
     * 删除热搜词
     * @param int $id
     * @return array
     */
    public function delHotSearch(int $id): array
    {
        return $this->hotSearchModel->delById($id);
    }
}