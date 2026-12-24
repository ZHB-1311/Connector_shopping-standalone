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

use app\merchant\service\GoodsRuleService;
use app\common\model\goods\GoodsRuleTpl as GoodsRuleTplModel;

class GoodsRule extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->getList(input('param.')));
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

        return $goodsRuleService->getRuleDetail(input('param.id'));
    }
    /**
     * 删除
     */
    public function del(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->delRule(input('param.id')));
    }

    /**
     * 平台规格模板详情（只读）：商品编辑器按商品分类装载「大类/子类」规格矩阵用
     */
    public function tpl(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->getPlatformRuleDetail((int) input('param.id')));
    }

    /**
     * 获取规格信息
     */
    public function getRuleByGoodsId(GoodsRuleService $goodsRuleService)
    {
        return json($goodsRuleService->getRuleByGoodsId(input('param.goods_id')));
    }
}
