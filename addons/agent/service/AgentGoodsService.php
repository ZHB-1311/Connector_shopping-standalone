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

namespace addons\agent\service;

use addons\agent\model\AgentGoods;

class AgentGoodsService
{
    /**
     * 获取等级列表
     * @param array $param
     * @return array
     */
    public function getAgentGoodsList(array $param) : array
    {
        $limit = intval($param['limit'] ?? 20);
        $where = [];
        if (!empty($param['goods_id'])) {
            $where[] = ['goods_id', '=', $param['goods_id']];
        }

        $agentGoodsModel = new AgentGoods();
        $list = $agentGoodsModel->with(['goods'])->where($where)->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 增加分销商品
     * @param array $param
     * @return array
     */
    public function addAgentGoods(array $param) : array
    {
        $agentGoodsModel = new AgentGoods();

        // 兼容单个商品ID 或 逗号分隔的ID串
        $goodsIds = $param['goods_id'] ?? [];
        if (!is_array($goodsIds)) {
            $goodsIds = array_filter(array_map('intval', explode(',', (string) $goodsIds)));
        }
        $goodsIds = array_values(array_unique(array_filter($goodsIds)));
        if (empty($goodsIds)) {
            return dataReturn(-1, '请选择商品');
        }

        $has = $agentGoodsModel->getAllList([
            ['goods_id', 'in', $goodsIds]
        ], 'goods_id')['data'];

        $alreadyAddGoods = [];
        foreach ($has as $vo) {
            $alreadyAddGoods[] = $vo['goods_id'];
        }

        $needAddGoods = array_diff($goodsIds, $alreadyAddGoods);
        $goodsMap = [];
        if (!empty($needAddGoods)) {

            foreach ($needAddGoods as $vo) {
                $goodsMap[] = [
                    'goods_id' => $vo,
                    'create_time' => now()
                ];
            }

            $agentGoodsModel->insertBatch($goodsMap);
        }

        return dataReturn(0, '添加成功');
    }

    /**
     * 删除分销商品
     * @param int $id
     * @return array
     */
    public function delAgentGoods(int $id) : array
    {
        $agentGoodsModel = new AgentGoods();
        return $agentGoodsModel->delById($id);
    }
}