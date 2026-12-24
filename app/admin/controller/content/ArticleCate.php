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

use app\admin\controller\Base;
namespace app\admin\controller\content;

use app\admin\service\ArticleCateService;
use app\common\model\system\ArticleCate as ArticleCateModel;

class ArticleCate extends Base
{
    /**
     * 获取列表
     */
    public function index(ArticleCateService $articleCateService)
    {
        return json($articleCateService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(ArticleCateService $articleCateService)
    {
        if (request()->isPost()) {

            return json($articleCateService->addArticleCate(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(ArticleCateService $articleCateService, ArticleCateModel $articleCateModel)
    {
        if (request()->isPost()) {

            return json($articleCateService->editArticle(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(\app\common\model\system\Article $articleModel, ArticleCateModel $articleCateModel)
    {
        $id = input('param.id');

        $has = $articleModel->field('id')->where('cate_id', $id)->find();
        if (!empty($has)) {
            return jsonReturn(-1, "该分类下有文章不可删除");
        }

        return json($articleCateModel->delById($id));
    }
}

