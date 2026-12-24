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
namespace app\merchant\controller\goods;

use app\merchant\service\LabelService;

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
    public function edit(LabelService $labelService)
    {
        if (request()->isPost()) {

            return json($labelService->editLabel(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(LabelService $labelService)
    {
        return json($labelService->delLabel(input('param.id')));
    }
}
