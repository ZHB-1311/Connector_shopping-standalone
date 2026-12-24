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

use app\merchant\controller\Base;
namespace app\merchant\controller\user;

use app\merchant\service\ArticleService;
use app\common\model\system\Article as ArticleModel;

class Article extends Base
{
    /**
     * 获取列表
     */
    public function index(ArticleService $articleService)
    {
        return json($articleService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(ArticleService $articleService )
    {

        if (request()->isPost()) {

            return json($articleService->addArticle(input('post.')));
        }

        return json($articleCateModel->getAllList([
            'status' => 1
        ], 'id,name'));
    }

    /**
     * 编辑
     */
    public function edit(ArticleService $articleService,   ArticleModel $articleModel)
    {
        if (request()->isPost()) {

            return json($articleService->editArticle(input('post.')));
        }

        $id = input('param.id');
        return jsonReturn(0, 'SUCCESS', [

            'info' => $articleModel->findOne([
                'id' => $id
            ])['data'],

        ]);
    }

    /**
     * 删除
     */
    public function del(ArticleModel $articleModel)
    {
        return json($articleModel->delById(input('param.id')));
    }
}

