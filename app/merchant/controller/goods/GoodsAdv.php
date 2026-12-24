<?php


use app\merchant\controller\Base;
namespace app\merchant\controller\goods;
use app\merchant\service\GoodsAdvService;
use app\common\model\goods\GoodsCate;

class goodsAdv extends Base
{


    public function list(GoodsAdvService $goodsService )
    {

      return jsonReturn(0,'success',$goodsService->getList(input('param.')));
    }

    function  categoryList(GoodsAdvService $adv, GoodsCate $goodsCateModel){
        $cate = $goodsCateModel->getAllList([
            'status' => 1,'pid'=>0
        ], 'id,pid,name','sort asc')['data']->toArray();

        return jsonReturn(0, 'success', $cate);

    }
    /**
     * 添加
     */
    public function add(GoodsAdvService $goodsCateService)
    {
        if (request()->isPost()) {

            return json($goodsCateService->addGoodsCate(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsAdvService $goodsCateService)
    {
        if (request()->isPost()) {

            return json($goodsCateService->editGoodsCate(input('post.')));
        }

        return json($goodsCateService->getEditInfo());
    }

    /**
     * 删除
     */
    public function del(GoodsAdvService $goodsCateService)
    {
        return json($goodsCateService->delGoodsCate(input('param.id')));
    }
}