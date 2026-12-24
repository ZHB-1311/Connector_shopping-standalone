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
namespace app\admin\controller\goods;

use app\admin\service\LabelService;
use app\common\model\user\UserLabel;

class Label extends Base
{
    /**
     * 获取列表
     */
    public function index(LabelService $labelService)
    {
        return json($labelService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(LabelService $labelService)
    {
        if (request()->isPost()) {

            return json($labelService->addLabel(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(LabelService $labelService, UserLabel $labelModel)
    {
        if (request()->isPost()) {

            return json($labelService->editLabel(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(UserLabel $labelModel)
    {
        return json($labelModel->delById(input('param.id')));
    }
}
