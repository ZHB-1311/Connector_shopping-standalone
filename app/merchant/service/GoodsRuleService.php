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
namespace app\merchant\service;

use app\common\model\goods\Goods;
use app\common\service\GoodsSkuService;
use app\common\model\goods\GoodsRuleTpl;
use think\db\exception\DbException;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleValues;

class GoodsRuleService
{
    protected $goodsRuleModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->goodsRuleModel = new GoodsRuleTpl();
    }

    /**
     * 平台规格模板详情（只读）——商品编辑器用，结构与后台 /admin/goodsRule/edit 一致：
     * 模板字段 + items[]（每个规格项带 values[]），供「大类/子类」复选框矩阵渲染。
     */
    public function getPlatformRuleDetail(int $id): array
    {
        try {
            $ruleTpl = GoodsRuleTpl::find($id);
            if (!$ruleTpl) {
                return dataReturn(-1, '规格模板不存在');
            }

            $items = GoodsRuleItem::with(['values' => function ($query) {
                $query->order('sort_order asc, id asc');
            }])
                ->where('rule_tpl_id', $id)
                ->order('sort_order asc, id asc')
                ->select();

            $ruleData = $ruleTpl->toArray();
            $ruleData['items'] = $items->toArray();
            $ruleData['cid_arr'] = json_decode($ruleData['cid'] ?? '[]', true) ?: [];

            return dataReturn(0, 'success', $ruleData);
        } catch (\Exception $e) {
            return dataReturn(-1, '获取详情失败：' . $e->getMessage());
        }
    }

    /**
     * 获取商品列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $name = $param['name'];

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        $list = $this->goodsRuleModel->where($where)->order('id desc')->paginate($limit)->each(function ($item, $key) {
            $data = json_decode($item['value'], true);
            $title = '';
            $items = '';
            foreach ($data as $vo) {
                $title .= $vo['title'] . ',';
                $items .= implode(',', $vo['item']) . ' | ';
            }

            $item->title = rtrim($title, ',');
            $item->item = rtrim($items, ' | ');
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加商品规格
     * @param array $param
     * @return array
     */
    public function addGoodsRule(array $param): array
    {
        $name = $param['name'];
        unset($param['name'], $param['id']);

        $has = $this->goodsRuleModel->checkUnique([
            'seller_id' => $this->sellerBase['seller_id'],
            'name' => $name
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '该模板名称已经存在');
        }

        // 检测数据的合法性
        $value = [];
        $uniqueItemName = [];
        foreach ($param as $vo) {
            if (isset($uniqueItemName[$vo['title']])) {
                return dataReturn(-3, '规则名' . $vo['title'] . '已经存在');
            }

            if (!isset($vo['item'])) {
                return dataReturn(-4, '规则名' . $vo['title'] . '的规则值缺失，请补充');
            }

            $uniqueItemName[$vo['title']] = 1;
            $itemsLen = count($vo['item']);
            if ($itemsLen > array_unique($vo['item'])) {
                return dataReturn(-4, '规则名' . $vo['title'] . '的规则值重复，请认真检查');
            }

            $value[] = $vo;
        }

        $addParam['seller_id'] = $this->sellerBase['seller_id'];
        $addParam['name'] = $name;
        $addParam['value'] = json_encode($value);
        return $this->goodsRuleModel->insertOne($addParam);
    }

    /**
     * 编辑商品规则
     * @param array $param
     * @return array
     */
    public function editGoodsRule(array $param): array
    {
        $id = $param['id'];
        $name = $param['name'];
        unset($param['name'], $param['id']);

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['id', '<>', $id];
        $where[] = ['name', '=', $name];
        $has = $this->goodsRuleModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '规则名已经存在');
        }

        // 检测数据的合法性
        $value = [];
        $uniqueItemName = [];
        foreach ($param as $vo) {

            if (isset($uniqueItemName[$vo['title']])) {
                return dataReturn(-3, '规则名' . $vo['title'] . '已经存在');
            }

            if (!isset($vo['item'])) {
                return dataReturn(-4, '规则名' . $vo['title'] . '的规则值缺失，请补充');
            }

            $uniqueItemName[$vo['title']] = 1;
            $itemsLen = count($vo['item']);
            if ($itemsLen > array_unique($vo['item'])) {
                return dataReturn(-4, '规则名' . $vo['title'] . '的规则值重复，请认真检查');
            }

            $value[] = $vo;
        }

        $editParam['name'] = $name;
        $editParam['value'] = json_encode($value);

        return $this->goodsRuleModel->updateByWhere($editParam, [
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 删除规格
     * @param int $id
     * @return array
     */
    public function delRule(int $id): array
    {
        return $this->goodsRuleModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 获取编辑规格参数
     * @param int $id
     * @return array
     */
    public function getRuleParam(int $id): array
    {
        $info = $this->goodsRuleModel->findOne([
            'seller_id' => $this->sellerBase['seller_id'],
            'id' => $id
        ])['data'];

        $first = [];
        $left = [];
        $itemNum = 0;

        if (!empty($info['value'])) {
            $value = json_decode($info['value'], true);
            $first = $value[0];
            unset($value[0]);
            $left = $value;
            $itemNum = count($value);
        }

        return dataReturn(0, 'success', [
            'first' => $first,
            'left' => $left,
            'info' => $info,
            'itemNum' => $itemNum
        ]);
    }

    /**
     * 根据商品id获取规格
     * @param int $goodsId
     * @return array
     */
    public function getRuleByGoodsId(int $goodsId): array
    {
        $goodsModel = new Goods();

        return dataReturn(0, 'success', [
            // sp_goods_rule 已删除（原表为空壳），规则数据恒为空
            'ruleData' => [],
            'goods_info' => $goodsModel->findOne([
                'id' => $goodsId
            ], 'stock')['data'],
            // 规格已并入 sp_goods.skus
            'extend' => GoodsSkuService::listByGoods((int)$goodsId)
        ]);
    }

    /**
     * 获取规格详情
     * @param int $id
     * @return array
     */
    public function getRuleDetail(int $id): array
    {
        try {
            // 获取规格模板信息
            $ruleTpl = GoodsRuleTpl::find($id);
            if (!$ruleTpl) {
                return dataReturn(-1, '规格模板不存在');
            }

            // 获取规格项和规格值
            $items = GoodsRuleItem::with(['values' => function($query) {
                $query->order('sort_order asc, id asc');
            }])
                ->where('rule_tpl_id', $id)
                ->order('sort_order asc, id asc')
                ->select();

            // 格式化数据
            $ruleData = $ruleTpl->toArray();
            $ruleData['items'] = $items->toArray();
            $ruleData['cid_arr'] = json_decode($ruleData['cid'], true) ?? [];

            return dataReturn(0, 'success', $ruleData);

        } catch (\Exception $e) {
            return dataReturn(-1, '获取详情失败：' . $e->getMessage());
        }
    }
}