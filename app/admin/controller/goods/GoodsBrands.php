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

use app\admin\service\GoodsBrandsService;
use app\common\model\goods\GoodsBrands as GoodsBrandsModel;

class GoodsBrands extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsBrandsModel $goodsBrands)
    {
        $list = $goodsBrands->getAllList([], "*", "isz desc , id asc",'1000');

        return jsonReturn(0, 'success',  $list['data']->toArray() );
    }

    /**
     * 添加
     */
    public function add(GoodsBrandsService $goodsBrandsService)
    {
        if (request()->isPost()) {

            return json($goodsBrandsService->addgoodsBrands(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsBrandsService $goodsBrandsService, GoodsBrandsModel $goodsBrandsModel)
    {
        if (request()->isPost()) {

            return json($goodsBrandsService->editgoodsBrands(input('post.')));
        }


        $id = input('param.id');



        return jsonReturn(0, 'success', [
            'info' => $goodsBrandsModel->findOne([
                'id' => $id
            ])['data'],
            'pName' => '',
        ]);
    }

    /**
     * 删除
     */
    public function del(GoodsBrandsService $goodsBrandsService)
    {
        return json($goodsBrandsService->delgoodsBrands(input('param.id')));
    }
    public function updateNum(GoodsBrandsService $goodsBrandsService){
        return json($goodsBrandsService->updateNum());
    }
}
