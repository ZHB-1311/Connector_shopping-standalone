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

use app\merchant\validate\ArticleValidate;
use app\common\model\system\Article;
use think\db\exception\DbException;
use think\exception\ValidateException;
use think\response\Json;

class ArticleService
{

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));

    }


    /**
     * 获取文章列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {

        $seller_id =$this->sellerBase['seller_id'];

        $limit = $param['limit'];
        $title = $param['title'];

        $where = ['seller_id'=>$seller_id];
        if (!empty($title)) {
            $where[] = ['title', 'like', '%' . $title . '%'];
        }

        $articleModel = new Article();
        $list = $articleModel->with('cateInfo')->where($where)->order('id desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加文章
     * @param array $param
     * @return array
     */
    public function addArticle(array $param): array
    {     $seller_id =$this->sellerBase['seller_id'];



        $articleModel = new Article();
        $has = $articleModel->checkUnique([
            'title' => $param['title']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '文章标题已经存在');
        }

        $param['create_time'] = now();
        $param['seller_id'] =  $seller_id;

        return $articleModel->insertOne($param);
    }

    /**
     * 编辑文章
     * @param array $param
     * @return array
     */
    public function editArticle(array $param): array
    {  $seller_id =$this->sellerBase['seller_id'];
        // 检验完整性

        $param['seller_id'] =  $seller_id;
        $articleModel = new Article();

        $where[] = ['id', '<>', $param['id']];
        $where[] = ['title', '=', $param['title']];
        $where[] = ['seller_id', '=', $seller_id];
        $has = $articleModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '文章标题已经存在');
        }


        return $articleModel->updateById($param, $param['id']);
    }
}