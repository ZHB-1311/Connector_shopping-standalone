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

use app\admin\service\GoodsRuleService;
use app\common\model\goods\GoodsRuleTpl as GoodsRuleTplModel;

class GoodsRule extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsRuleService $goodsRuleService, \app\common\model\goods\GoodsCate $goodsCateModel)

    {

        $cate = $goodsCateModel->getAllList([
        'status' => 1
    ], 'id,pid,name','sort asc')['data']->toArray();
        $list['cate'] = makeTree($cate);
        $list['list']=$goodsRuleService->getList(input('param.'));
        return json($list);
    }

    /**
     * 添加
     */
    public function add(GoodsRuleService $goodsRuleService)
    {
        if (request()->isPost()) {

            return json($goodsRuleService->addGoodsRule(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsRuleService $goodsRuleService)
    {
        if (request()->isPost()) {

            return json($goodsRuleService->editGoodsRule(input('post.')));
        }

        return json($goodsRuleService->getRuleDetail(input('param.id')));
    }

    /**
     * 删除
     */
    public function del(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->deleteGoodsRule((int)input('param.id')));
    }

    /**
     * 获取规格信息
     */
    public function getRuleByGoodsId(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->getRuleByGoodsId(input('param.goods_id')));
    }
}
