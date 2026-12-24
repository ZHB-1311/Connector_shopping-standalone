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

use app\common\service\GoodsService;
use think\facade\View;

class Replace extends Base
{
    /**
     * 替代料号
     */
    public function index(GoodsService  $goodsService)
    {
       return View::fetch();
    }

    /**
     * 替代料号
     */
    public function find(GoodsService  $goodsService)
    {
        if (request()->isPost()) {

            return json($goodsService->findReplace(input('post.') ));
        }
    }

}