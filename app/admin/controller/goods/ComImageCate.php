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

use app\admin\service\ComImageCateService;
use app\common\model\system\ComImagesCate;

class ComImageCate extends Base
{
    /**
     * 获取列表
     */
    public function index(ComImagesCate $comImagesCateModel)
    {
        $list = $comImagesCateModel->getAllList()['data'];
        return jsonReturn(0, 'success', makeTree($list->toArray()));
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
    public function edit(ComImageCateService $comImagesCateService, ComImagesCate $comImagesCateModel)
    {
        if (request()->isPost()) {

            return json($comImagesCateService->editComImageCate(input('post.')));
        }

        $id = input('param.id');
        return jsonReturn(0, 'success', [
            'info' => $comImagesCateModel->findOne([
                'id' => $id
            ])['data']
        ]);
    }

    /**
     * 删除
     */
    public function del(ComImageCateService $comImagesCateService)
    {
        $id = input('param.id');
        if ($id == 0) {
            return jsonReturn(-3, '不可删除');
        }

        return json($comImagesCateService->delComImageCate($id));
    }
}
