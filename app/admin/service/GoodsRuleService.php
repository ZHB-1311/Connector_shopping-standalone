<?php

namespace app\admin\service;

use app\common\model\goods\GoodsRuleTpl;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleValues;
use app\common\model\goods\GoodsCate;
use think\facade\Db;

class GoodsRuleService
{
    /**
     * 获取规格列表
     * @param array $param
     * @return array
     */
    public function getList(array $param): array
    {
//        $limit = $param['limit'] ?? 15;
//        $name = $param['name'] ?? '';
//        $cid = $param['cid'] ?? 0;
//        $where = [];
//
//        if (!empty($name)) {
//            $where[] = ['name', 'like', '%' . $name . '%'];
//        }
//
//        if ($cid > 0) {
//            $where[] = ['cid', '=',  $cid  ];
//        }
//
//        $goodsRuleModel = new GoodsRuleTpl();
//        $goodsCateModel = new GoodsCate();
//
//        $list = $goodsRuleModel->where($where)
//            ->order('cid asc,id desc')
//            ->paginate($limit)
//            ->each(function ($item) use ($goodsCateModel) {
//                // 获取规格项和规格值
//                $items = GoodsRuleItem::with('values')
//                    ->where('rule_tpl_id', $item->id)
//                    ->order('sort_order asc, id asc')
//                    ->select();
//
//                $item->items = $items;
//
//                // 处理分类信息
//
//             $cateInfo = $goodsCateModel->where('id', $item->cid )->value('name');
//
//             $item->cate =  $cateInfo ;
//
//
//                return $item;
//            });
//
//        return dataReturn(0, 'success', $list);

        $list =  $this->getTreeList( $param);
        return dataReturn(0, 'success', $list);
    }


    public function getTreeList(array $param): array
    {
        $name = $param['name'] ?? '';
        $cid = $param['cid'] ?? 0;
        $where = [];

        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if ($cid > 0) {
            $where[] = ['cid', '=', $cid];
        }

        $goodsRuleModel = new GoodsRuleTpl();

        $rows = $goodsRuleModel->where($where)
            ->order('cid asc, id asc')
            ->select()
            ->toArray();

        // 列表只回「规格项名称 + 项数/值数」，不再带规格值明细：
        // 全量规格值曾有 12.8MB（单条规格的封装/规格一项就两千多个值），
        // 明细改由前端展开某一行时再走 /admin/goodsRule/edit 按需取。
        $ruleIds = array_column($rows, 'id');
        $cateIds = array_values(array_unique(array_filter(array_column($rows, 'cid'))));

        // 分类名一次取齐（原实现每行一次 value 查询，208 行就是 208 次）
        $cateMap = $cateIds
            ? (new GoodsCate())->whereIn('id', $cateIds)->column('name', 'id')
            : [];

        // 规格项一次取齐（原实现每行一次 with('values') 查询，同样是 208 次）
        $items = $ruleIds
            ? GoodsRuleItem::whereIn('rule_tpl_id', $ruleIds)
                ->order('sort_order asc, id asc')
                ->field('id,rule_tpl_id,title')
                ->select()
                ->toArray()
            : [];

        // tplValueCounts：按规格模板统计规格值数量，只绑定模板 id，避免上千个 whereIn 参数拖慢 SQL 拼装
        $tplValueCounts = [];
        if ($ruleIds) {
            $countRows = GoodsRuleValues::whereIn('rule_tpl_id', $ruleIds)
                ->field('rule_tpl_id, COUNT(*) AS cnt')
                ->group('rule_tpl_id')
                ->select()
                ->toArray();
            foreach ($countRows as $cr) {
                $tplValueCounts[(int) $cr['rule_tpl_id']] = (int) $cr['cnt'];
            }
        }

        // 按规格模板归拢项名与项数；值数改吃上面的模板级预聚合结果
        $bundle = [];
        foreach ($items as $it) {
            $rid = (int) $it['rule_tpl_id'];
            if (!isset($bundle[$rid])) {
                $bundle[$rid] = ['titles' => [], 'items_count' => 0];
            }
            $bundle[$rid]['titles'][] = $it['title'];
            $bundle[$rid]['items_count']++;
        }

        foreach ($rows as &$row) {
            $rid = (int) $row['id'];
            $row['cate'] = $cateMap[$row['cid']] ?? null;
            $row['item_titles'] = $bundle[$rid]['titles'] ?? [];
            $row['items_count'] = $bundle[$rid]['items_count'] ?? 0;
            // values_count 直接使用模板级统计，避免按规格项逐条累加
            $row['values_count'] = $tplValueCounts[$rid] ?? 0;
        }
        unset($row);

        // 构建树形结构
        $tree = $this->makeTree($rows);

        return dataReturn(0, 'success', $tree);
    }

    /**
     * 构建规格模板树形结构
     * @param array $data 规格模板数据
     * @return array
     */
    private function makeTree(array $data): array
    {
        $res = [];
        $tree = [];

        // 整理数组，以ID为键
        foreach ($data as $vo) {
            $res[$vo['cid']] = $vo;
            //  $res[$vo['id']]['children'] = []; // 初始化children数组
        }

        unset($data);

        foreach ($res as $key => $vo) {

            if ($vo['pid'] != 0) {

                $res[$vo['pid']]['children'][] = &$res[$key];
            }
        }
        foreach ($res as $key => $vo) {

            if (isset($vo['pid'])) {
                if ($vo['pid'] == 0) {
                    $tree[] = $vo;
                }

            }

        }

        unset($res);


        return $tree;
    }





    /**
     * 处理分类ID数据
     * @param mixed $cid
     * @return array
     */
    private function processCid($cid): array
    {
        if (is_string($cid)) {
            // 尝试解析JSON字符串
            $decoded = json_decode($cid, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            // 如果是逗号分隔的字符串
            if (strpos($cid, ',') !== false) {
                return array_filter(array_map('intval', explode(',', $cid)));
            }

            // 如果是单个数字
            if (is_numeric($cid)) {
                return [(int)$cid];
            }

            return [];
        }

        if (is_array($cid)) {
            return $cid;
        }

        if (is_numeric($cid)) {
            return [(int)$cid];
        }

        return [];
    }



    /**
     * 删除商品规格
     * @param int $id
     * @return array
     */
    public function deleteGoodsRule(int $id): array
    {
        Db::startTrans();
        try {
            // 删除规格模板
            $result = GoodsRuleTpl::where('id', $id)->delete();
            if (!$result) {
                Db::rollback();
                return dataReturn(-1, '删除规格模板失败');
            }

            // 删除规格项
            GoodsRuleItem::where('rule_tpl_id', $id)->delete();

            // 删除规格值
            GoodsRuleValues::where('rule_tpl_id', $id)->delete();

            Db::commit();
            return dataReturn(0, '删除成功');

        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, '删除失败：' . $e->getMessage());
        }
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


    /**
     * 添加商品规格
     * @param array $param
     * @return array
     */
    public function addGoodsRule(array $param): array
    {
        Db::startTrans();
        try {
            $name = $param['name'] ?? '';
            $cid = $param['cid'];
            $items = $param['items'] ?? [];

            if (empty($name)) {
                Db::rollback();
                return dataReturn(-1, '模板名称不能为空');
            }

            $goodsRuleModel = new GoodsRuleTpl();

            // 检查分类是否已存在
            $isv = $goodsRuleModel->where('cid', $cid)->value('id');
            if ($isv) {
                $cateName = GoodsCate::where('id', $cid)->value('name') ?? '未知分类';
                Db::rollback();
                return dataReturn(-2, $cateName . '分类已经存在');
            }

            // 检查模板名称是否已存在
            $has = $goodsRuleModel->where('name', $name)->find();
            if (!empty($has)) {
                Db::rollback();
                return dataReturn(-2, '该模板名称已经存在');
            }

            // 验证规格项数据
            if (empty($items) || !is_array($items)) {
                Db::rollback();
                return dataReturn(-3, '请添加至少一个规格项');
            }

            $uniqueItemName = [];
            foreach ($items as $item) {
                if (empty($item['title'])) {
                    Db::rollback();
                    return dataReturn(-3, '规格名称不能为空');
                }

                if (isset($uniqueItemName[$item['title']])) {
                    Db::rollback();
                    return dataReturn(-3, '规格名"' . $item['title'] . '"已经存在');
                }

                $uniqueItemName[$item['title']] = true;

                if (empty($item['values']) || !is_array($item['values'])) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值不能为空');
                }

                // 修改这里：处理对象格式的规格值
                $valueTexts = [];
                foreach ($item['values'] as $valueItem) {
                    if (is_array($valueItem) && isset($valueItem['value'])) {
                        $valueText = trim($valueItem['value']);
                        if (!empty($valueText)) {
                            $valueTexts[] = $valueText;
                        }
                    } elseif (is_string($valueItem)) {
                        $valueText = trim($valueItem);
                        if (!empty($valueText)) {
                            $valueTexts[] = $valueText;
                        }
                    }
                }

                if (empty($valueTexts)) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值不能为空');
                }

                if (count($valueTexts) !== count(array_unique($valueTexts))) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值重复，请认真检查');
                }
            }

            // 添加规格模板
            $cate = new GoodsCate();
            $pid = $cate->where('id', $cid)->value('pid');

            $ruleTplData = [
                'name' => $name,
                'cid' => $cid,
                'pid' => $pid,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $ruleTplId = $goodsRuleModel->insertGetId($ruleTplData);
            if (!$ruleTplId) {
                Db::rollback();
                return dataReturn(-5, '添加规格模板失败');
            }

            // 添加规格项和规格值
            foreach ($items as $index => $item) {
                $itemData = [
                    'rule_tpl_id' => $ruleTplId,
                    'title' => $item['title'],
                    'sort_order' => $index,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                $itemId = GoodsRuleItem::insertGetId($itemData);

                if (!$itemId) {
                    Db::rollback();
                    return dataReturn(-6, '添加规格项失败');
                }

                // 修改这里：处理对象格式的规格值
                $valueData = [];
                foreach ($item['values'] as $valueIndex => $valueItem) {
                    // 处理对象格式或字符串格式的值
                    $valueText = '';

                    if (is_array($valueItem) && isset($valueItem['value'])) {
                        $valueText = trim($valueItem['value']);
                    } elseif (is_string($valueItem)) {
                        $valueText = trim($valueItem);
                    }

                    if (!empty($valueText)) {
                        $valueData[] = [
                            'rule_item_id' => $itemId,
                            'rule_tpl_id' => $ruleTplId,
                            'value' => $valueText,
                            // 「品牌」等规格值可绑定供应商：分类页按它判定商品（seller_id → 商品）
                            'seller_id' => is_array($valueItem) ? intval($valueItem['seller_id'] ?? 0) : 0,
                            'sort_order' => $valueIndex,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ];
                    }
                }

                if (!empty($valueData)) {
                    $result = (new GoodsRuleValues())->saveAll($valueData);
                    if (!$result) {
                        Db::rollback();
                        return dataReturn(-7, '添加规格值失败');
                    }
                }
            }

            Db::commit();
            // 一级模板 = 子类模板的聚合：子模板新增后把新项/新值增量补到父模板（只增不减，幂等）
            // 必须排在 bumpCateCache 之前，否则新补的项会被版本号没变的旧面板缓存挡住
            try {
                (new RuleSyncService())->syncUp((int) $ruleTplId);
            } catch (\Throwable $e) {
                \think\facade\Log::error('rule sync up failed(tpl=' . $ruleTplId . '): ' . $e->getMessage());
            }
            bumpCateCache();   // 规格值绑定的供应商变了 → 分类页「品牌」面板计数要重算
            return dataReturn(0, '添加成功');

        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, '添加失败：' . $e->getMessage());
        }
    }

    /**
     * 编辑商品规则
     * @param array $param
     * @return array
     */
    public function editGoodsRule(array $param): array
    {
        Db::startTrans();
        try {
            $id = $param['id'] ?? 0;
            $name = $param['name'] ?? '';
            $cid = $param['cid'];
            $items = $param['items'] ?? [];

            if (empty($id)) {
                Db::rollback();
                return dataReturn(-1, 'ID不能为空');
            }

            if (empty($name)) {
                Db::rollback();
                return dataReturn(-1, '模板名称不能为空');
            }

            $goodsRuleModel = new GoodsRuleTpl();

            // 检查分类是否已存在（排除当前记录）
            $isv = $goodsRuleModel->where('cid', $cid)
                ->where('id', '<>', $id)
                ->count();

            if ($isv > 0) {
                $cateName = GoodsCate::where('id', $cid)->value('name') ?? '未知分类';
                Db::rollback();
                return dataReturn(-2, $cateName . '分类已经存在');
            }

            // 检查模板名称是否已存在（排除当前记录）
            $has = $goodsRuleModel->where('name', $name)
                ->where('id', '<>', $id)
                ->find();

            if (!empty($has)) {
                Db::rollback();
                return dataReturn(-2, '规则名已经存在');
            }

            // 验证规格项数据
            if (empty($items) || !is_array($items)) {
                Db::rollback();
                return dataReturn(-3, '请添加至少一个规格项');
            }

            $uniqueItemName = [];
            foreach ($items as $item) {
                if (empty($item['title'])) {
                    Db::rollback();
                    return dataReturn(-3, '规格名称不能为空');
                }

                if (isset($uniqueItemName[$item['title']])) {
                    Db::rollback();
                    return dataReturn(-3, '规格名"' . $item['title'] . '"已经存在');
                }

                $uniqueItemName[$item['title']] = true;

                if (empty($item['values']) || !is_array($item['values'])) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值不能为空');
                }

                // 修改这里：处理对象格式的规格值
                $valueTexts = [];
                foreach ($item['values'] as $valueItem) {
                    if (is_array($valueItem) && isset($valueItem['value'])) {
                        $valueText = trim($valueItem['value']);
                        if (!empty($valueText)) {
                            $valueTexts[] = $valueText;
                        }
                    } elseif (is_string($valueItem)) {
                        $valueText = trim($valueItem);
                        if (!empty($valueText)) {
                            $valueTexts[] = $valueText;
                        }
                    }
                }

                if (empty($valueTexts)) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值不能为空');
                }

                if (count($valueTexts) !== count(array_unique($valueTexts))) {
                    Db::rollback();
                    return dataReturn(-4, '规格"' . $item['title'] . '"的值重复，请认真检查');
                }
            }

            // 更新规格模板
            $cate = new GoodsCate();
            $pid = $cate->where('id', $cid)->value('pid');

            $updateData = [
                'name' => $name,
                'cid' => $cid,
                'pid' => $pid,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $result = $goodsRuleModel->where('id', $id)->update($updateData);
            if ($result === false) {
                Db::rollback();
                return dataReturn(-5, '更新规格模板失败');
            }

            // 获取现有的规格项和规格值
            $existingItems = GoodsRuleItem::where('rule_tpl_id', $id)->select()->toArray();
            $existingValues = GoodsRuleValues::where('rule_tpl_id', $id)->select()->toArray();

            $existingItemIds = array_column($existingItems, 'id');
            $existingValueIds = array_column($existingValues, 'id');

            $submittedItemIds = [];
            $submittedValueIds = [];

            // 处理规格项
            foreach ($items as $index => $item) {
                $itemData = [
                    'rule_tpl_id' => $id,
                    'title' => $item['title'],
                    'sort_order' => $index,
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                if (!empty($item['id']) && in_array($item['id'], $existingItemIds)) {
                    // 更新现有规格项
                    $itemData['id'] = $item['id'];
                    $result = GoodsRuleItem::update($itemData, ['id' => $item['id']]);
                    if (!$result) {
                        Db::rollback();
                        return dataReturn(-6, '更新规格项失败');
                    }
                    $submittedItemIds[] = $item['id'];
                } else {
                    // 新增规格项
                    $itemData['created_at'] = date('Y-m-d H:i:s');
                    $itemId = GoodsRuleItem::insertGetId($itemData);
                    if (!$itemId) {
                        Db::rollback();
                        return dataReturn(-6, '添加规格项失败');
                    }
                    $item['id'] = $itemId; // 用于后续规格值关联
                }

                // 处理规格值
                $valueSortOrder = 0;
                foreach ($item['values'] as $valueItem) {
                    // 解析值ID和内容
                    $valueId = 0;
                    $valueText = '';

                    if (is_array($valueItem) && isset($valueItem['value'])) {
                        $valueId = isset($valueItem['id']) ? intval($valueItem['id']) : 0;
                        $valueText = trim($valueItem['value']);
                    } elseif (is_string($valueItem)) {
                        $valueText = trim($valueItem);
                        $valueId = 0;
                    }

                    // 跳过空值
                    if (empty($valueText)) {
                        continue;
                    }

                    $valueData = [
                        'rule_item_id' => $item['id'],
                        'rule_tpl_id' => $id,
                        'value' => $valueText,
                        // 「品牌」等规格值可绑定供应商：分类页按它判定商品（seller_id → 商品）
                        'seller_id' => is_array($valueItem) ? intval($valueItem['seller_id'] ?? 0) : 0,
                        'sort_order' => $valueSortOrder++,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];

                    if ($valueId > 0 && in_array($valueId, $existingValueIds)) {
                        // 更新现有记录
                        $valueData['id'] = $valueId;
                        $result = GoodsRuleValues::update($valueData, ['id' => $valueId]);
                        if (!$result) {
                            Db::rollback();
                            return dataReturn(-7, '更新规格值失败');
                        }
                        $submittedValueIds[] = $valueId;
                    } else {
                        // 新增记录
                        $valueData['created_at'] = date('Y-m-d H:i:s');
                        $result = GoodsRuleValues::create($valueData);
                        if (!$result) {
                            Db::rollback();
                            return dataReturn(-7, '添加规格值失败');
                        }
                    }
                }
            }

            // 删除未提交的规格项（前端删除的）
            $itemsToDelete = array_diff($existingItemIds, $submittedItemIds);
            if (!empty($itemsToDelete)) {
                GoodsRuleItem::whereIn('id', $itemsToDelete)->delete();
                GoodsRuleValues::whereIn('rule_item_id', $itemsToDelete)->delete();
            }

            // 删除未提交的规格值（前端删除的）
            $valuesToDelete = array_diff($existingValueIds, $submittedValueIds);
            if (!empty($valuesToDelete)) {
                GoodsRuleValues::whereIn('id', $valuesToDelete)->delete();
            }

            Db::commit();
            // 一级模板 = 子类模板的聚合：子模板保存后把新项/新值增量补到父模板（只增不减，幂等）
            // 必须排在 bumpCateCache 之前，否则新补的项会被版本号没变的旧面板缓存挡住
            try {
                (new RuleSyncService())->syncUp($id);
            } catch (\Throwable $e) {
                \think\facade\Log::error('rule sync up failed(tpl=' . $id . '): ' . $e->getMessage());
            }
            bumpCateCache();   // 规格值绑定的供应商变了 → 分类页「品牌」面板计数要重算
            return dataReturn(0, '更新成功');

        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, '更新失败：' . $e->getMessage());
        }
    }


}