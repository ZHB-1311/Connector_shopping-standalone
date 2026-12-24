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
namespace app\admin\controller\user;

use app\admin\service\AppraiseService;
use app\common\model\order\OrderComment;

class Appraise extends Base
{
    /**
     * 评价列表
     */
    public function index(AppraiseService $appraiseService)
    {
        return json($appraiseService->getList(input('param.')));
    }

    /**
     * 删除评价
     */
    public function del(OrderComment $commentModel)
    {
        return json($commentModel->delById(input('param.id')));
    }
}