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
namespace app\admin\controller\order;

use app\admin\service\ExpressService;
use app\common\model\system\SetExpress;

class Express extends Base
{
    /**
     * 获取列表
     */
    public function index(ExpressService $expressService)
    {
        return json($expressService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(ExpressService $expressService)
    {
        if (request()->isPost()) {

            return json($expressService->addExpress(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(ExpressService $expressService)
    {
        if (request()->isPost()) {

            return json($expressService->editExpress(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(SetExpress $setExpressModel)
    {
        return json($setExpressModel->delById(input('param.id')));
    }
}
