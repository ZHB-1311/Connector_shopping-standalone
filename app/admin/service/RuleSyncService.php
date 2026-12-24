<?php

namespace app\admin\service;

use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsRuleTpl;
use think\facade\Db;

/**
 * 规格模板父子同步（单向：子分类模板 → 一级分类模板）
 *
 * 口径（2026-11-05 业务确认）：
 *   · 一级分类模板 = 自己的规格项 + 所有直接子分类模板的规格项/值（物化复制一份）
 *   · 二级分类增改规格项后，保存时增量补到一级模板（只增不减，幂等）
 *   · 一级模板的编辑只作用于一级自己，不下发到二级
 */
class RuleSyncService
{
    /**
     * syncUp：把某个子模板的规格项/值增量补进它的一级模板。
     * 父分类没有模板、或它本身就是一级模板时直接跳过（返回 0 条，不报错）。
     * @return array dataReturn
     */
    public function syncUp(int $tplId): array
    {
        $tpl = GoodsRuleTpl::find($tplId);
        if (!$tpl) {
            return dataReturn(-1, '规格模板不存在');
        }

        // 父模板的查找口径：sp_goods_rule_tpl.pid 存的是「父类目 id」；
        // 历史上也有 pid=0 的子模板，这时按分类表的 pid 兜底查一次
        $parentCid = (int) $tpl['pid'];
        if ($parentCid <= 0) {
            $parentCid = (int) GoodsCate::where('id', (int) $tpl['cid'])->value('pid');
        }
        if ($parentCid <= 0) {
            return dataReturn(0, '一级模板无需向上同步', ['items' => 0, 'values' => 0]);
        }

        $parentTplId = (int) GoodsRuleTpl::where('cid', $parentCid)->value('id');
        if (!$parentTplId || $parentTplId === $tplId) {
            return dataReturn(0, '父分类没有规格模板，跳过', ['items' => 0, 'values' => 0]);
        }

        $added = [];
        $stat  = $this->copyInto($tplId, $parentTplId, false, $added);
        return dataReturn(0, '同步完成', $stat);
    }

    /**
     * valKey：规格值去重用的归一化 key。
     * sp_goods_rule_option.uk_rule_item_value 用 utf8mb4_unicode_ci（大小写不敏感）+ PAD SPACE（忽略尾部空格），
     * PHP 端必须用同一口径比较，否则「CviLux」和「Cvilux」会被当成两个值 → 撞唯一索引报 1062。
     */
    private function valKey(string $text): string
    {
        return mb_strtolower(trim($text), 'UTF-8');
    }

    /**
     * copyInto：把 $srcTplId 的规格项/值「增量」复制到 $dstTplId。
     * 匹配口径：项按 title 精确匹配、值按 value 文本精确匹配，已有的跳过；只补缺，不改不删。
     *
     * @param bool  $dry   true 只统计不写库（回填脚本的 dry 用）
     * @param array $added 出参：本次新增的 item/option 行 id（供回填脚本写回滚 SQL）
     * @return array{items:int,values:int}
     */
    private function copyInto(int $srcTplId, int $dstTplId, bool $dry = false, array &$added = []): array
    {
        // 目标模板现有的「项名 → 项 id」「项 id → 已有值文本」
        $dstTitles = [];
        $rows = Db::name('goods_rule_item')->where('rule_tpl_id', $dstTplId)->column('id', 'title');
        foreach ($rows as $title => $id) {
            $dstTitles[trim((string) $title)] = (int) $id;
        }
        $dstVals = [];
        if ($dstTitles) {
            $opts = Db::name('goods_rule_option')
                ->whereIn('rule_item_id', array_values($dstTitles))
                ->field('rule_item_id,value')
                ->select()
                ->toArray();
            foreach ($opts as $o) {
                $dstVals[(int) $o['rule_item_id']][$this->valKey((string) $o['value'])] = true;
            }
        }

        $maxSort = (int) Db::name('goods_rule_item')->where('rule_tpl_id', $dstTplId)->max('sort_order');
        $srcItems = Db::name('goods_rule_item')
            ->where('rule_tpl_id', $srcTplId)
            ->order('sort_order asc, id asc')
            ->select()
            ->toArray();
        $srcVals = [];
        if ($srcItems) {
            $vs = Db::name('goods_rule_option')
                ->whereIn('rule_item_id', array_column($srcItems, 'id'))
                ->order('sort_order asc, id asc')
                ->select()
                ->toArray();
            foreach ($vs as $v) {
                $srcVals[(int) $v['rule_item_id']][] = $v;
            }
        }

        $addItems  = 0;
        $addValues = 0;
        $now       = date('Y-m-d H:i:s');
        $added['items']  = $added['items'] ?? [];
        $added['values'] = $added['values'] ?? [];

        foreach ($srcItems as $it) {
            $title = trim((string) ($it['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            if (!isset($dstTitles[$title])) {
                $addItems++;
                if ($dry) {
                    // dry：给每个新项一个独立的负数占位 id（不能用同一个 0，否则多个新项共用一个值桶、统计会失真）
                    $placeholder = -$addItems;
                    $dstTitles[$title] = $placeholder;
                    $dstVals[$placeholder] = [];
                    $dstItemId = $placeholder;
                } else {
                    $dstItemId = (int) Db::name('goods_rule_item')->insertGetId([
                        'rule_tpl_id' => $dstTplId,
                        'title'       => $title,
                        'sort_order'  => ++$maxSort,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $dstTitles[$title] = $dstItemId;
                    $dstVals[$dstItemId] = [];
                    $added['items'][] = $dstItemId;
                }
            } else {
                $dstItemId = $dstTitles[$title];
            }

            $valSort = count($dstVals[$dstItemId] ?? []);
            foreach (($srcVals[(int) $it['id']] ?? []) as $v) {
                $text = trim((string) ($v['value'] ?? ''));
                $key  = $this->valKey($text);
                if ($text === '' || isset($dstVals[$dstItemId][$key])) {
                    continue;
                }
                $addValues++;
                $dstVals[$dstItemId][$key] = true;
                if ($dry) {
                    continue;
                }
                try {
                    $newId = (int) Db::name('goods_rule_option')->insertGetId([
                        'rule_item_id' => $dstItemId,
                        'rule_tpl_id'  => $dstTplId,
                        'value'        => $text,
                        'seller_id'    => (int) ($v['seller_id'] ?? 0),
                        'sort_order'   => $valSort,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                } catch (\Throwable $e) {
                    // 唯一索引 uk_rule_item_value 是 _ci + PAD SPACE 排序规则：大小写/尾空格在库里算同一个值，
                    // PHP 端已按 valKey 归一，这里兜底跳过（并发或其它排序规则差异）
                    continue;
                }
                $valSort++;
                $added['values'][] = $newId;
            }
        }

        return ['items' => $addItems, 'values' => $addValues];
    }

    /**
     * syncAll：把所有子模板的项/值补到各自的一级模板（回填用，只增不减、幂等）。
     * @return array{detail:array,orphan:array}
     */
    public function syncAll(bool $dry = false, array &$added = []): array
    {
        $tpls = Db::name('goods_rule_tpl')->field('id,cid,pid,name')->order('id asc')->select()->toArray();
        $parentTplOf = [];
        foreach ($tpls as $t) {
            if ((int) $t['cid'] > 0) {
                $parentTplOf[(int) $t['cid']] = (int) $t['id'];
            }
        }

        $stat   = [];
        $orphan = [];
        foreach ($tpls as $t) {
            $parentCid = (int) $t['pid'];
            if ($parentCid <= 0) {
                $parentCid = (int) (Db::name('goods_cate')->where('id', (int) $t['cid'])->value('pid') ?? 0);
            }
            if ($parentCid <= 0) {
                continue;   // 一级模板，没有上级
            }
            $parentTplId = $parentTplOf[$parentCid] ?? 0;
            if (!$parentTplId || $parentTplId === (int) $t['id']) {
                $orphan[] = $t['name'] . '(cid=' . $t['cid'] . ')';
                continue;
            }
            $stat[$parentTplId . ' ← ' . $t['name']] = $this->copyInto((int) $t['id'], $parentTplId, $dry, $added);
        }

        return ['detail' => $stat, 'orphan' => $orphan];
    }
}
