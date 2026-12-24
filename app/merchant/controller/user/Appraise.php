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

use app\merchant\service\AppraiseService;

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
    public function del(AppraiseService $appraiseService)
    {
        return json($appraiseService->delAppraise(input('param.id')));
    }
}