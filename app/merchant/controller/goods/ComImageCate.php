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

use app\merchant\service\ComImageCateService;

class ComImageCate extends Base
{
    /**
     * 获取列表
     */
    public function index(ComImageCateService $comImagesCateService)
    {
        return json($comImagesCateService->imageCateList());
    }

    /**
     * 添加
     */
    public function add(ComImageCateService $comImagesCateService)
    {
        if (request()->isPost()) {

            return json($comImagesCateService->addComImageCate(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(ComImageCateService $comImagesCateService)
    {
        if (request()->isPost()) {

            return json($comImagesCateService->editComImageCate(input('post.')));
        }

        return json($comImagesCateService->getEditInfo());
    }

    /**
     * 删除
     */
    public function del(ComImageCateService $comImagesCateService)
    {
        return json($comImagesCateService->delComImageCate(input('param.id')));
    }
}
