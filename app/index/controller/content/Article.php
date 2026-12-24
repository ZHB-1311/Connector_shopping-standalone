<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
use app\index\controller\Base;
namespace app\index\controller\content;

use think\facade\View;
use \app\common\service\ArticleService;
use app\common\model\system\Article as am;

class Article extends Base
{


    public function index(ArticleService $articleService){
        $param = input('param.');
        $cid = $param['cid']??0;

        $res = $articleService->getList($param);
        View::assign([
            'clist'=>$res['data']['clist'],
            'list'=>$res['data']['list'],
            'cid'=>$cid,
            'page'=>$res['data']['page'],
            'hlist'=>$res['data']['hlist'],
            'nlist'=>$res['data']['nlist'],
            'adv'=>$res['data']['adv'],
        ]);
        return View::fetch();
    }
    // 文章内容
    public function detail(ArticleService $articleService)
    {
        $id = input('param.id');

        $info = $articleService->getArticleInfo($id)['data'];



        View::assign([
            'info' => $info['info'],
            'hotnews'=> $info['hotnews'],
            'newnews'=> $info['newnews'],
            'cateinfo'=> $info['cateinfo'],
            'prev'=>$info['prev'],
            'next'=>$info['next'],
        ]);

        return View::fetch();
    }
    public function help(ArticleService $articleService)
    {
        $id = input('param.id');

        $info = $articleService->getArticleInfo($id)['data'];



        View::assign([
            'info' => $info['info'],
            'hotnews'=> $info['hotnews'],
            'newnews'=> $info['newnews'],
            'cateinfo'=> $info['cateinfo'],
            'prev'=>$info['prev'],
            'next'=>$info['next'],
        ]);

        return View::fetch();
    }

    public function note(ArticleService $articleService)
    {
        $id = input('param.id');
        $am = new am();
        $list =  $am->where('cate_id',1)->order('id desc')->paginate(15);
        $page = $list->render();

        View::assign([
            'list' => $list,
            'page'=>$page,

        ]);

        return View::fetch();
    }
}