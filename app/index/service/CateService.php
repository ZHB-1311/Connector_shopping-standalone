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

namespace app\index\service;

use addons\coupon\service\CouponService;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsBrands;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleTpl;
use app\common\model\goods\GoodsRuleValue;
use app\common\model\seller\Seller;
use app\common\model\system\Purchase;
use app\common\model\system\Supply;
use app\common\service\UserService;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\db\Query;
use think\facade\Db;
use think\Model;
use think\model\Collection;
use app\common\model\system\WebsiteHot;

class CateService
{

    public $shudi = [['id' => 1, 'name' => '国际'], ['id' => 2, 'name' => '中国大陆'], ['id' => 3, 'name' => '中国台湾']];

    /** 供应商名索引缓存（brandSellerIndex 用，单请求内只装载一次） */
    private $brandSellerIdx = null;

    /**
     * 分类列表
     * @param int $cateId
     * @param int $level
     * @param int $limit
     * @param string $sortPrice
     * @return array|string
     */
    public function getCateList(int $cateId, int $level, int $limit, string $sortPrice, bool $withGoods = true)
    {

        // 该分类信息
        $cateModel = new GoodsCate();
        $goodsModel = new Goods();

        $firstLevelCateList = $cateModel->getAllList([
            'status' => 1,
            'pid' => 0
        ], 'id,name,level')['data'];


        $cateInfo = $cateModel->findOne(['id' => $cateId], 'id,name,pid,level,seo_title,seo_desc,seo_keywords,amount')['data'];
        $pid = $cateInfo['pid'] == 0 ? $cateInfo['id'] : $cateInfo['pid'];

        // 一级分类商品数：复用一次性聚合结果（带缓存），避免 count(*) 全表 JSON_CONTAINS
        $oneNum = $this->cateLiveCounts()[(int) $pid] ?? 0;

        // 面板基础数据（品牌/供应商/产地/规格项）只与分类有关、与筛选无关，按分类缓存
        $panel = $this->panelBase($cateId, $goodsModel, null);
        $gslist = $panel['gslist'];
        $gblist = $panel['gblist'];
        $shudi = $panel['shudi'];
        $arrlist = $panel['arrlist'];

        //全部供应商无产品
        $allseller =   $this->allSeller($cateId);


        if ($level == 2) {
            $goodsCateId = $cateId;
            $cateInfo = $cateModel->findOne(['id' => $cateInfo['pid']], 'id,name,pid,seo_title,seo_desc,seo_keywords')['data'];
            $seo = $cateModel->findOne(['id' => $cateId], 'id,name,pid,seo_title,seo_desc,seo_keywords')['data'];


        } else {


            if ($cateInfo['pid'] === 0 && $cateInfo['level'] == 1) {     //产品位于顶级分类下
                $goodsCateId = $cateInfo['id'];

            } else {
                $goodsCateId = $cateModel->field('id')->where([
                    'pid' => $cateId,
                    'status' => 1
                ])->order('sort asc')->findOrEmpty()->id;
            }

        }


        $secondLevelCateList = $cateModel->getAllList([
            'status' => 1,
            'pid' => $cateInfo['id'],

        ], 'id,name', 'sort asc')['data'];

        if (!empty($secondLevelCateList)) {
            // 子分类商品数：复用一次性聚合结果（cateLiveCounts，带缓存），避免逐个 count 扫描
            $liveCounts = $this->cateLiveCounts();
            foreach ($secondLevelCateList as $ks => $vo) {
                $secondLevelCateList[$ks]['num'] = $liveCounts[(int) $vo['id']] ?? 0;
            }

        }


        // 关联的商品信息
        $goodsModel = new Goods();

        if ($withGoods) {
            if (!empty($goodsCateId)) {
                $where[] = function ($q) use ($goodsCateId) {
                    $q->whereRaw(cateMemberWhere($goodsCateId));
                };
            }
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];
            $where[] = ['is_open', '=', 0];

            $order = 'id desc';

            $goodsList = $goodsModel->field('id,name,slider_image,logoimg,sales,collects,price,sku,sub_name,moq,bzs,bzdw')->where($where)->whereRaw(hiddenCateWhereSql())->order($order)
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'p_s' => $sortPrice
                    ],
                ])->each(function ($item) {
                    $item->slider_image = goods_display_img($item->logoimg ?? '', $item->slider_image);
                    $item->logoimg = goods_logoimg($item->logoimg ?? '', $item->slider_image);
                });

            $count = $goodsList->total();
            $goodsList = $this->forDate($goodsList);
        } else {
            // 调用方（WebCate::index）自行请求商品列表，跳过分页查询
            $goodsList = [];
            $count = $oneNum;
        }


        return dataReturn(0, 'success', [
            'cate_id' => $goodsCateId,
            'cid' => $cateId,
            'first_cate_list' => $firstLevelCateList,
            'second_level_cate_list' => $secondLevelCateList,
            'goods_list' => is_object($goodsList) ? $goodsList->toArray() : [],
            'pages' => is_object($goodsList) ? $goodsList->render() : '',
            'level' => $level,
            'price_type' => $sortPrice,
            'search' => '',
            'cateInfo' => $cateInfo,
            'arrlist' => $arrlist,
            'count' => $count,
            'oneNum' => $oneNum,
            'gblist' => $gblist,
            'gslist' => $gslist,
            'shudi' => $shudi,
            'seo' => $seo ?? [],
            'allseller'=>$allseller

        ]);
    }





    /**
     * 分类页过滤
     * @param int $cateId
     * @param string $string
     * @return array
     */
    public function proFilter(int $cateId, string $string): array

    {
        // 获取规格模板信息
        $ruleTpl = GoodsRuleTpl::where('cid', $cateId)->find();

        if (!$ruleTpl) {
            $pid = GoodsCate::where('id', $cateId)->value('pid');
            $ruleTpl = $pid != 0 ? GoodsRuleTpl::where('cid', $pid)->find() : null;
            if (!$ruleTpl) {
                return [];
            }
        }

        // 获取规格项和规格值
        $items = GoodsRuleItem::with(['values' => function ($query) {
            $query->order('sort_order asc, id asc');
        }])
            ->where('rule_tpl_id', $ruleTpl['id'])
            ->order('sort_order asc, id asc')
            ->select();

        // 面板展示模板的「全部规格项 + 全部选项值」（对齐立创等参考站的参数栏）：
        // 不按「是否被商品使用过」整组隐藏，缺商品的选项由前端标灰、不可点。
        //
        // 「品牌」项：**值取自模板**（= 后台「商品规格」页该分类的品牌规格值，也就是立创/华秋那份名单，
        // 后台填什么这里就展示什么，与立创类目页的品牌面一致，2026-10-15 改回）；
        // 每个值筛的是它**绑定的供应商**（sp_goods_rule_option.seller_id，名称对不上时按归一化兜底），
        // 商品按自己的 seller_id 归属 —— 与写进 sp_goods_rule_selected 的品牌勾选同一套口径，一一对应。
        // ⚠ 此前一版把「品牌」直接按在售商品的供应商聚合、不走模板，结果与后台/立创对不上，已废止
        //   （仅在该分类模板**没有**品牌规格项时，仍退回按供应商列，见 brandPanelItem()）。
        //
        // 另：同一规格项在「本分类模板」和「父分类模板」里往往各存一份、选项行 id 不同，
        // 商品的规格值可能挂在另一份上（如 543 的「包装/方式=编带」值挂在父模板 269 的
        // item_id=1397 上）。这里按「规格项标题 + 选项文本」把分类链上的等价选项归为一类，
        // 前端筛选时把整类的 id 一起发出去，避免"有商品却筛出 0 条"。
        $cls = $this->ruleOptionClasses($cateId, (int) $ruleTpl['id']);
        $counts = $this->ruleOptionCounts($cateId, $cls['itemIds']);
        $sellerCounts = $this->cateSellerCounts($cateId);

        $itemRows = $items->toArray();

        $outItems = [];
        $brandRow = null;   // 模板里的「品牌」项（只借用它的 id/位置，值由 brandPanelItem 生成）
        foreach ($itemRows as $it) {
            if (($it['title'] ?? '') === '品牌') {
                $brandRow = $it;
                continue;
            }
            $vals = [];
            foreach (($it['values'] ?? []) as $v) {
                $ids = $cls['class'][$this->ruleClassKey((string) $it['title'], (string) $v['value'])] ?? [(int) $v['id']];
                $total = 0;
                $live = [];
                foreach ($ids as $cid) {
                    $n = (int) ($counts[$cid] ?? 0);
                    $total += $n;
                    if ($n > 0) {
                        $live[] = (string) $cid;
                    }
                }
                if (!$live) {
                    $live = [(string) $v['id']];
                }
                $v['count'] = $total;   // 该分类下命中此值的商品数（0 = 前端标灰、不可点）
                $v['ids'] = $live;      // 等价选项 id（含父模板同项），前端筛选时一起提交
                $vals[] = $v;
            }
            if ($vals) {
                $it['values'] = $vals;
                $outItems[] = $it;
            }
        }

        $brandItem = $this->brandPanelFromTemplate($brandRow, $sellerCounts);
        if (!$brandItem) {
            // 兜底：该分类模板里没有「品牌」规格项（如 530/570-577 这些立创没对应类目的）→ 仍按供应商列
            $brandItem = $this->brandPanelItem($sellerCounts, $brandRow);
        }
        if ($brandItem) {
            array_unshift($outItems, $brandItem);   // 品牌排在最前
        }

        $ruleData = $ruleTpl->toArray();

        $ruleData['items'] = $outItems;

        return $ruleData;


    }

    /**
     * 分类链（本分类 + 各级父分类）的规格模板里，把「规格项标题 + 选项文本」相同的选项归为一类。
     * 父子模板会为同一规格项各存一份（选项行 id 不同），商品的规格值只挂在其中一份上，
     * 面板若发另一份的 id 就必然 0 结果。
     *
     * @return array{class:array<string,array<int,int>>,itemIds:array<int,int>,titleOf:array<int,string>}
     */
    private function ruleOptionClasses(int $cateId, int $leafTplId): array
    {
        $tplIds = [$leafTplId];
        $pid = (int) GoodsCate::where('id', $cateId)->value('pid');
        for ($i = 0; $pid > 0 && $i < 6; $i++) {
            $t = GoodsRuleTpl::where('cid', $pid)->value('id');
            if ($t && !in_array((int) $t, $tplIds, true)) {
                $tplIds[] = (int) $t;
            }
            $pid = (int) GoodsCate::where('id', $pid)->value('pid');
        }
        // 向下：父类目页（连接器/端子/按键开关）要把子类模板一并纳入，
        // 否则商品的规格值挂在子类模板上，父页面按父模板的选项 id 统计恒为 0（筛不出、全灰）。
        $childCids = GoodsCate::where('pid', $cateId)->column('id');
        if ($childCids) {
            $childTpls = GoodsRuleTpl::whereIn('cid', $childCids)->column('id');
            foreach ($childTpls as $t) {
                if (!in_array((int) $t, $tplIds, true)) {
                    $tplIds[] = (int) $t;
                }
            }
        }
        // 分流根（连接器2~7）：模板是从源分类（409 等）复制来的，name 带 [fork:源模板id] 标记；
        // 商品已选值仍挂在源模板的 item/val 上，而源模板不在本分类的父链里。
        // ⚠ 必须放在「向下纳入子类模板」之后：根自身与子类副本都带 fork 标记，两层的源模板都要收进来，
        // 否则面板全灰、筛选 0 结果。逐个迭代直到不再新增（源模板还可能再带 fork）。
        for ($round = 0; $round < 3; $round++) {
            $forkTplIds = [];
            foreach ($tplIds as $tid) {
                $tname = (string) GoodsRuleTpl::where('id', $tid)->value('name');
                if (preg_match('/\[fork:(\d+)\]/', $tname, $m)) {
                    $forkTplIds[] = (int) $m[1];                       // 源模板 id
                }
            }
            if (!$forkTplIds) break;
            $before = count($tplIds);
            $srcCids = GoodsRuleTpl::whereIn('id', $forkTplIds)->column('cid');   // 源模板所属分类
            if ($srcCids) {
                // 源分类自身的模板 + 源分类的父类目模板 + 源分类下所有子类模板
                $srcParents = GoodsCate::whereIn('id', $srcCids)->column('pid');
                $srcGrand = GoodsCate::whereIn('pid', $srcCids)->column('id');
                $tplCids = array_values(array_unique(array_filter(array_merge($srcCids, $srcGrand, $srcParents))));
                foreach (GoodsRuleTpl::whereIn('cid', $tplCids)->column('id') as $t) {
                    if (!in_array((int) $t, $tplIds, true)) {
                        $tplIds[] = (int) $t;
                    }
                }
            }
            if (count($tplIds) === $before) break;                      // 本轮没有新增
        }

        $items = Db::name('goods_rule_item')->whereIn('rule_tpl_id', $tplIds)->field('id,title')->select();
        $titleOf = [];
        foreach ($items as $it) {
            $titleOf[(int) $it['id']] = (string) $it['title'];
        }
        $itemIds = array_keys($titleOf);

        $class = [];
        if ($itemIds) {
            $opts = Db::name('goods_rule_option')->whereIn('rule_item_id', $itemIds)
                ->field('id,rule_item_id,value')->order('id asc')->select();
            foreach ($opts as $o) {
                $title = $titleOf[(int) $o['rule_item_id']] ?? '';
                if ($title === '') {
                    continue;
                }
                $class[$this->ruleClassKey($title, (string) $o['value'])][] = (int) $o['id'];
            }
        }

        return ['class' => $class, 'itemIds' => $itemIds, 'titleOf' => $titleOf];
    }

    /**
     * 归「同一类规格值」用的 key = 规格项标题 + 归一化后的选项文本。
     *
     * 除了父子模板的「同名项同值」（原本就归一类），还要把**同义写法**归一类，否则面板显示、
     * 计数与筛选会在两份数据上各说各话：
     *   · 立创「19P」 ⇄ 华秋「19Pin」：同一个总PIN数，两边写法不同（去尾 `Pin` 后比大小写不敏感）；
     *   · 华秋项名「总PIN位数」 ⇄ 立创项名「总PIN数」：同一件事的两种叫法（华秋并入时新建的重复项）。
     * 归一**只用于分组**，面板展示的仍是各选项自己的原文。
     */
    private function ruleClassKey(string $title, string $value): string
    {
        $title = trim($title);
        $val = trim($value);
        if ($title === '总PIN位数') {
            $title = '总PIN数';
        }
        if ($title === '总PIN数') {
            $val = strtolower((string) preg_replace('/pin$/i', 'p', (string) preg_replace('/\s+/', '', $val)));
        }
        return $title . "\x00" . $val;
    }

    /**
     * 把传入的规格值 id 展开为「同规格项标题 + 同选项文本」的等价 id 集合（分类链范围内）。
     * 用于筛选：面板/历史链接里带的可能是本模板的选项 id，而商品的规格值挂在父模板那份上。
     *
     * @param int   $cateId
     * @param array $ids
     * @return array<int>
     */
    public function expandAttrIds(int $cateId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids), function ($x) {
            return $x > 0;
        })));
        if (!$ids) {
            return [];
        }
        $ruleTpl = GoodsRuleTpl::where('cid', $cateId)->find();
        if (!$ruleTpl) {
            $pid = GoodsCate::where('id', $cateId)->value('pid');
            $ruleTpl = $pid != 0 ? GoodsRuleTpl::where('cid', $pid)->find() : null;
        }
        if (!$ruleTpl) {
            return $ids;
        }
        $cls = $this->ruleOptionClasses($cateId, (int) $ruleTpl['id']);
        $classOfId = [];
        foreach ($cls['class'] as $key => $members) {
            foreach ($members as $m) {
                $classOfId[$m] = $key;
            }
        }
        $out = [];
        foreach ($ids as $id) {
            $key = $classOfId[$id] ?? null;
            if ($key === null) {
                $out[] = $id;
                continue;
            }
            foreach ($cls['class'][$key] as $m) {
                $out[] = $m;
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * 分类内每个规格值（option id）命中的商品数（用于面板标灰不可点的选项）
     * @return array<int,int> optionId => goodsCount
     */
    private function ruleOptionCounts(int $cateId, array $itemIds): array
    {
        if (!$itemIds) {
            return [];
        }
        $goodsTable = Db::name('goods')->getTable();
        $selTable = Db::name('goods_rule_selected')->getTable();
        $ids = implode(',', array_map('intval', $itemIds));
        $rows = Db::query(
            "SELECT s.val_id AS vid, COUNT(DISTINCT s.goods_id) AS c
             FROM {$selTable} s
             JOIN {$goodsTable} g ON g.id = s.goods_id
             WHERE " . cateMemberWhere($cateId, 'g') . " AND g.is_open = 0 AND s.item_id IN ({$ids})
             GROUP BY s.val_id"
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['vid']] = (int) $r['c'];
        }
        return $out;
    }

    /**
     * 分类页「品牌」筛选组 —— **值取自模板**（后台「商品规格」页该分类的品牌规格值 = 立创/华秋那份名单）。
     *
     * 每个值筛的是它绑定的供应商（`sp_goods_rule_option.seller_id`）；商户名与值写法不一致时
     * （立创值带中文后缀、商户名不带，或商户名带 `/` 分支）按归一化兜底匹配，多命中取全部。
     * 计数 = 这些供应商在本分类的在售商品数（cateSellerCounts 求和），0 = 前端标灰/隐藏。
     * 与写进 `sp_goods_rule_selected` 的品牌勾选同一套口径，故「面板能筛出的 = 商品参数显示的」。
     *
     * @param array|null     $tplRow       模板里的「品牌」规格项行（含 values）
     * @param array<int,int> $sellerCounts seller_id => 本分类在售商品数
     */
    private function brandPanelFromTemplate(?array $tplRow, array $sellerCounts): ?array
    {
        if (!$tplRow || empty($tplRow['values'])) {
            return null;
        }
        $idx = $this->brandSellerIndex();
        $vals = [];
        foreach ($tplRow['values'] as $v) {
            $sids = [];
            if (!empty($v['seller_id'])) {
                $sids[] = (int) $v['seller_id'];
            }
            foreach ($this->brandSellerIds((string) $v['value'], $idx) as $sid) {
                $sids[] = $sid;
            }
            $sids = array_values(array_unique(array_filter($sids)));
            $cnt = 0;
            foreach ($sids as $sid) {
                $cnt += (int) ($sellerCounts[$sid] ?? 0);
            }
            $vals[] = [
                'id'         => (int) $v['id'],
                'value'      => $v['value'],
                'seller_id'  => $sids ? min($sids) : 0,          // 主供应商（回显/移除用）
                'seller_ids' => array_map('strval', $sids),      // 该值对应的全部供应商：筛选时一起提交
                'count'      => $cnt,
                'sort_order' => (int) ($v['sort_order'] ?? 0),
                'ids'        => [],
            ];
        }
        if (!$vals) {
            return null;
        }
        return [
            'id'          => (int) $tplRow['id'],
            'rule_tpl_id' => (int) ($tplRow['rule_tpl_id'] ?? 0),
            'title'       => '品牌',
            'sort_order'  => (int) ($tplRow['sort_order'] ?? 0),
            'is_brand'    => 1,
            'values'      => $vals,
        ];
    }

    /** 品牌值/商户名归一口径（与 database/etl/filter_rebuild/bind_brand_seller.py 一致）：
     *  去中英文括号及其内容、去空白与 - _ /，忽略大小写 */
    private function brandNameNorm(string $s): string
    {
        $s = (string) preg_replace('/[（(].*?[)）]/u', '', $s);
        $s = (string) preg_replace('/[\s\-_\/]+/u', '', $s);
        return mb_strtolower($s, 'UTF-8');
    }

    /** 供应商名索引（一次装载）：exact=全名，norm=归一化名（去括号/空白/横线、忽略大小写），
     *  prefix=名称「/」前一段的归一化（如 `TE Connectivity/DEUTSCH` → `teconnectivity`，可对上立创值的 `TE Connectivity(泰科电子)`） */
    private function brandSellerIndex(): array
    {
        if ($this->brandSellerIdx !== null) {
            return $this->brandSellerIdx;
        }
        $idx = ['exact' => [], 'norm' => [], 'prefix' => []];
        $rows = Db::name('seller')->field('id,name')->select()->toArray();
        foreach ($rows as $r) {
            $name = trim((string) $r['name']);
            if ($name === '') {
                continue;
            }
            $idx['exact'][$name][] = (int) $r['id'];
            $n = $this->brandNameNorm($name);
            if ($n !== '') {
                $idx['norm'][$n][] = (int) $r['id'];
                $ph = $this->brandNameNorm(explode('/', $name)[0]);
                if ($ph !== '' && $ph !== $n) {
                    $idx['prefix'][$ph][] = (int) $r['id'];
                }
            }
        }
        return $this->brandSellerIdx = $idx;
    }

    /** 某个品牌值对应哪些供应商（全名精确 ∪ 归一化同名 ∪ 商户名「/」前缀），返回 seller_id 列表 */
    private function brandSellerIds(string $value, array $idx): array
    {
        $out = $idx['exact'][$value] ?? [];
        $n = $this->brandNameNorm($value);
        if ($n !== '') {
            $out = array_merge($out, $idx['norm'][$n] ?? [], $idx['prefix'][$n] ?? []);
        }
        return $out;
    }

    /**
     * 【兜底】分类页「品牌」筛选组 —— 由**本分类在售商品实际所属的供应商**生成（品牌 = 供应商）。
     * 只在模板里没有「品牌」规格项时用（2026-10-15 起，正常路径见 brandPanelFromTemplate()）。
     *
     * 一个供应商一条（同名供应商合并成一条，筛选时把它们的 id 一起提交），
     * 计数 = 该供应商在本分类的在售商品数，按商品数从多到少排，故「各行计数之和 = 该分类在售商品数」。
     *
     * @param array<int,int> $sellerCounts seller_id => 商品数（cateSellerCounts）
     * @param array|null     $tplRow       模板里的「品牌」规格项行（可能没有）
     */
    private function brandPanelItem(array $sellerCounts, ?array $tplRow): ?array
    {
        if (!$sellerCounts) {
            return null;
        }
        $names = Db::name('seller')->whereIn('id', array_keys($sellerCounts))->column('name', 'id');

        $groups = [];   // 归一化名称 => ['name'=>显示名,'ids'=>[seller_id...],'count'=>n]
        foreach ($sellerCounts as $sid => $cnt) {
            $name = trim((string) ($names[$sid] ?? ''));
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower(preg_replace('/\s+/u', '', $name), 'UTF-8');
            if (!isset($groups[$key])) {
                $groups[$key] = ['name' => $name, 'ids' => [], 'count' => 0];
            }
            $groups[$key]['ids'][] = (int) $sid;
            $groups[$key]['count'] += (int) $cnt;
        }
        if (!$groups) {
            return null;
        }
        uasort($groups, function ($a, $b) {
            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }
            return strcasecmp($a['name'], $b['name']);
        });

        $vals = [];
        foreach ($groups as $g) {
            sort($g['ids']);
            $vals[] = [
                'id'          => 'b' . $g['ids'][0],
                'value'       => $g['name'],
                'seller_id'   => (int) $g['ids'][0],                 // 主供应商（回显/移除用）
                'seller_ids'  => array_map('strval', $g['ids']),     // 同名供应商：筛选时一起提交
                'count'       => (int) $g['count'],
                'sort_order'  => 0,
                'ids'         => [],
            ];
        }

        $itemId = (int) ($tplRow['id'] ?? 0);
        return [
            'id'          => $itemId > 0 ? $itemId : -1,
            'rule_tpl_id' => (int) ($tplRow['rule_tpl_id'] ?? 0),
            'title'       => '品牌',
            'sort_order'  => (int) ($tplRow['sort_order'] ?? 0),
            'is_brand'    => 1,
            'values'      => $vals,
        ];
    }

    /**
     * 分类内每个供应商（seller_id）的在售商品数 —— 「品牌」筛选维度的计数真源。
     *
     * 品牌不是规格勾选：模板里的「品牌」规格项是品牌名录，商品属于哪个品牌由
     * sp_goods_rule_option.seller_id 与 sp_goods.seller_id 的对应关系决定（见 proFilter）。
     *
     * @return array<int,int> seller_id => goodsCount
     */
    private function cateSellerCounts(int $cateId): array
    {
        $goodsTable = Db::name('goods')->getTable();
        $rows = Db::query(
            "SELECT g.seller_id AS sid, COUNT(DISTINCT g.id) AS c
             FROM {$goodsTable} g
             WHERE " . cateMemberWhere($cateId, 'g') . "
               AND g.is_del = 2 AND g.is_show = 1 AND g.is_open = 0 AND g.seller_id > 0
             GROUP BY g.seller_id"
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['sid']] = (int) $r['c'];
        }
        return $out;
    }

    /**
     * 动态筛选计数（立创式）：返回模板内每个规格项、每个规格值「满足当前其余全部筛选条件」的商品数。
     * - 已选的规格项按「除自身外」统计（同项多值 OR）；未选的项按「满足全部已选条件」统计。
     * - 前端据此隐藏计数为 0 的死选项（与立创一致）。
     *
     * @param int   $cateId    当前分类
     * @param array $whe       基础条件（品牌/供应商/产地/库存/价格等，字段带 goods. 前缀）
     * @param array $groupsMap itemId => [valId,...]（当前已选规格分组）
     * @return array|\stdClass 成功时返回 stdClass(itemId => {valId:count})；未计算时返回 []
     */
    public function attrFacets(int $cateId, array $whe, array $groupsMap)
    {
        $groupsMap = array_filter($groupsMap, function ($v) {
            return is_array($v) && $v;
        });
        if (!$groupsMap) {
            return [];
        }

        // 解析规格模板（与 proFilter 相同的回退规则）
        $ruleTpl = GoodsRuleTpl::where('cid', $cateId)->find();
        if (!$ruleTpl) {
            $pid = GoodsCate::where('id', $cateId)->value('pid');
            $ruleTpl = $pid != 0 ? GoodsRuleTpl::where('cid', $pid)->find() : null;
            if (!$ruleTpl) {
                return [];
            }
        }
        $itemIds = GoodsRuleItem::where('rule_tpl_id', $ruleTpl['id'])->column('id');
        if (!$itemIds) {
            return [];
        }

        // 已选规格分组 → 位掩码
        $bits = [];
        $satExpr = [];
        $allVals = [];
        $bit = 1;
        foreach ($groupsMap as $itemId => $vals) {
            $vals = array_values(array_unique(array_filter(array_map('intval', (array) $vals), function ($x) {
                return $x > 0;
            })));
            if (!$vals) {
                continue;
            }
            $bits[(int) $itemId] = $bit;
            $satExpr[] = '(' . $bit . ' * MAX(CASE WHEN s.val_id IN (' . implode(',', $vals) . ') THEN 1 ELSE 0 END))';
            $allVals = array_merge($allVals, $vals);
            $bit <<= 1;
        }
        $allVals = array_values(array_unique($allVals));
        if (!$allVals || !$satExpr) {
            return [];
        }
        $full = $bit - 1;

        // 候选商品临时表：goods_id + miss（漏掉的规格组位掩码）
        $bind = [];
        $whereSql = $this->attrFacetWhere($whe, $bind);
        Db::execute('DROP TEMPORARY TABLE IF EXISTS facet_cand');
        Db::execute('CREATE TEMPORARY TABLE facet_cand (goods_id INT PRIMARY KEY, miss TINYINT, KEY(miss))');
        $satSql = implode(' + ', $satExpr);
        Db::execute(
            "INSERT INTO facet_cand
             SELECT s.goods_id, {$full} - ({$satSql})
             FROM sp_goods_rule_selected s
             JOIN sp_goods g ON g.id = s.goods_id AND g.is_open = 0 AND JSON_CONTAINS(g.cate_ids, '{$cateId}')
             WHERE s.val_id IN (" . implode(',', $allVals) . "){$whereSql}
             GROUP BY s.goods_id",
            $bind
        );

        // 面板项的选项 id 与商品落库的 val_id 可能分属「本模板 / 父模板」两份同项，
        // 这里按「规格项标题 + 选项文本」把等价选项归一类：统计时按整类统计，
        // 结果写回类里每个 id，保证前端按面板自己的 id 取得到计数。
        $cls = $this->ruleOptionClasses($cateId, (int) $ruleTpl['id']);
        $classOfId = [];
        foreach ($cls['class'] as $key => $ids) {
            foreach ($ids as $id) {
                $classOfId[$id] = $key;
            }
        }
        $sameTitleItemIds = [];
        foreach ($cls['titleOf'] as $iid => $title) {
            $sameTitleItemIds[$title][] = $iid;
        }

        $out = new \stdClass();
        foreach ($itemIds as $itemId) {
            $itemId = (int) $itemId;
            $title = $cls['titleOf'][$itemId] ?? '';
            $titleIds = $sameTitleItemIds[$title] ?? [$itemId];
            $missCond = 'cd.miss = 0';
            if (isset($bits[$itemId])) {
                $missCond = '(cd.miss = 0 OR cd.miss = ' . $bits[$itemId] . ')';
            }
            $rows = Db::query(
                "SELECT s.val_id, COUNT(*) AS cnt
                 FROM sp_goods_rule_selected s
                 JOIN facet_cand cd ON cd.goods_id = s.goods_id
                 WHERE s.item_id IN (" . implode(',', array_map('intval', $titleIds)) . ") AND {$missCond}
                 GROUP BY s.val_id"
            );
            $m = new \stdClass();
            foreach ($rows as $r) {
                $vid = (int) $r['val_id'];
                $key = $classOfId[$vid] ?? null;
                $targets = $key !== null ? $cls['class'][$key] : [$vid];
                foreach ($targets as $tid) {
                    $cur = isset($m->{(string) $tid}) ? $m->{(string) $tid} : 0;
                    $m->{(string) $tid} = $cur + (int) $r['cnt'];
                }
            }
            $out->{(string) $itemId} = $m;
        }

        Db::execute('DROP TEMPORARY TABLE IF EXISTS facet_cand');
        return $out;
    }

    /**
     * 分类面板基础数据（品牌/供应商/产地/规格项）——只与分类有关、与筛选无关，
     * 按分类缓存（随 cateCacheVer 失效），避免每次切换筛选都重扫整个分类。
     *
     * @return array{gslist:array,gblist:array,shudi:array,arrlist:array}
     */
    private function panelBase($cateId, $goodsModel = null, $unusedRelModel = null): array
    {
        $uid = (int) session('home_user_id');
        $ck = 'wcate_panel_' . cateCacheVer() . '_' . (int) $cateId . '_' . ($uid > 0 ? 1 : 0);
        $cached = cache($ck);
        if (is_array($cached)) {
            return $cached;
        }
        if (!$goodsModel) {
            $goodsModel = new Goods();
        }
        $plist = $this->proFilter((int) $cateId, '');
        $out = [
            'gslist' => $this->sellerGet($cateId, $goodsModel, $unusedRelModel),
            'gblist' => $this->brandGet($cateId, $goodsModel, $unusedRelModel)->toArray(),
            'shudi' => $this->shudiGet($cateId, $goodsModel, $unusedRelModel),
            'arrlist' => (is_array($plist) && isset($plist['items'])) ? $plist['items'] : [],
        ];
        cache($ck, $out, 3600);
        return $out;
    }

    /**
     * 把 WebCate::goods 传入的 $whe（含 goods. 前缀、支持 a|b 管道 like）转成原生 SQL 条件
     */
    private function attrFacetWhere(array $whe, array &$bind): string
    {
        $out = '';
        foreach ($whe as $k => $c) {
            if (!is_int($k)) {
                $f = str_replace('goods.', 'g.', $k);
                $out .= " AND {$f} = ?";
                $bind[] = $c;
                continue;
            }
            if ($c instanceof \think\db\Raw) {
                // 关键词条件（MATCH ... AGAINST）在面板计数里也要生效，否则勾规格后计数与列表不一致
                $out .= ' AND (' . str_replace('goods.', 'g.', $c->getValue()) . ')';
                foreach ((array) $c->getBind() as $b) {
                    $bind[] = $b;
                }
                continue;
            }
            if (!is_array($c) || count($c) !== 3) {
                continue;
            }
            list($field, $op, $val) = $c;
            $fields = explode('|', str_replace('goods.', 'g.', $field));
            if (strtolower((string) $op) === 'in') {
                // 多值筛选（如「品牌」多选 → goods.seller_id IN (...)）
                $vals = array_values(array_filter(is_array($val) ? $val : [$val], function ($x) {
                    return $x !== '' && $x !== null;
                }));
                if (!$vals) {
                    continue;
                }
                $out .= ' AND ' . implode('|', $fields) . ' IN (' . implode(',', array_fill(0, count($vals), '?')) . ')';
                foreach ($vals as $v) {
                    $bind[] = $v;
                }
            } elseif ($op === 'like' && count($fields) > 1) {
                $or = [];
                foreach ($fields as $f) {
                    $or[] = "{$f} like ?";
                    $bind[] = $val;
                }
                $out .= ' AND (' . implode(' OR ', $or) . ')';
            } else {
                $out .= ' AND ' . implode('|', $fields) . " {$op} ?";
                $bind[] = $val;
            }
        }
        return $out;
    }

    /** 获取商家列表
     * @param $cateId
     * @param $goodsModel
     * @param $unusedRel
     * @return Seller[]|array|\think\Collection|Query[]|Collection
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    function sellerGet($cateId, $goodsModel, $unusedRel)
    {
        $sellerModel = new Seller();

        $uid = session('home_user_id');

        if($uid > 0 ) {
            $gslist = $sellerModel->alias('brand')
                ->field('brand.id,brand.name ')
                ->join([$goodsModel->getTable() => 'goods'], 'brand.id=goods.seller_id')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where(['brand.status' => 1])
                ->group('brand.id')
                ->select()->each(function ($item) {
                    //  $item->name = mb_substr($item->name, 0, 1, 'UTF-8') . '**' . mb_substr($item->name, -1, 1, 'UTF-8');
                })->toArray();
        }else{
            $gslist =[];
        }


        return $gslist;
    }


    public function allSeller($cate_id)
    {
        $seller = new Seller();
        $list = [];

        // 先尝试解析是否为JSON格式
        $decoded = json_decode($cate_id, true);

        if (is_array($decoded)) {
            // 处理 [[1],[7]] 这样的格式，提取所有数字
            $cateIds = [];
            array_walk_recursive($decoded, function($value) use (&$cateIds) {
                if (is_numeric($value)) {
                    $cateIds[] = $value;
                }
            });

            if (!empty($cateIds)) {
                // 使用IN查询
                $list = $seller->where('cate_id', 'in', $cateIds)->select();
            }
        } elseif (is_numeric($cate_id)) {
            // 处理单个数字
            $list = $seller->where('cate_id', $cate_id)->select();
        }

        // 如果没有匹配到任何商户，返回空数组
        if (empty($list)) {
            return [];
        }

        // 筛选出没有产品的商家：一次查询取出「有产品」的卖家 id，避免逐个 find 的 N+1
        $ids = [];
        foreach ($list as $v) {
            $ids[] = (int) $v['id'];
        }
        $hasIds = $ids ? Db::name('goods')->where('seller_id', 'IN', $ids)->group('seller_id')->column('seller_id') : [];
        $hasMap = array_flip(array_map('intval', $hasIds));

        $result = [];
        foreach ($list as $v) {
            if (!isset($hasMap[(int) $v['id']])) {
                $result[] = $v;
            }
        }

        return $result;
    }


    /** 获取品牌
     * @param $cateId
     * @param $goodsModel
     * @param $unusedRel
     * @return GoodsBrands[]|array|\think\Collection|Query[]|Collection
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    function brandGet($cateId, $goodsModel, $unusedRel)
    {
        $goodsBrandsModel = new GoodsBrands();

        $gblist = $goodsBrandsModel->alias('brand')
            ->field('brand.id,brand.name,brand.enname')
            ->join([$goodsModel->getTable() => 'goods'], 'brand.id=goods.brand_id')
            ->where(function ($q) use ($cateId) {
                $q->whereRaw(cateMemberWhere($cateId, 'goods'));
            })
            ->where(['brand.status' => 1])
            ->group('brand.id')
            ->select();
        return $gblist;

    }

    function shudiGet($cateId, $goodsModel, $unusedRel)
    {
        $shudiData = $this->shudi;

        // 直接按分类关联聚合 shudi，避免先把整分类 goods_id 全捞出来再 IN 查询
        $shudiIds = $goodsModel->alias('g')
            ->where(function ($q) use ($cateId) {
                $q->whereRaw(cateMemberWhere($cateId, 'g'));
            })
            ->where('g.shudi', '>', 0)
            ->group('g.shudi')
            ->column('g.shudi');

        if (empty($shudiIds)) {
            return [];
        }

        // Filter shudi data to only include IDs found in goods
        $result = [];
        foreach ($shudiData as $item) {
            if (in_array($item['id'], $shudiIds)) {
                $result[] = [
                    'id' => $item['id'],
                    'name' => $item['name'],

                ];
            }
        }


        return $result;
    }

    function forDate($goodslist)
    {
        $base =  getConfByType('base');
        $goods = new Goods();
        $seller = new Seller();

        // 先把老板块循环的 logoimg 归一：库里存的是水印缓存地址，裸返回会绕过「水印设置」开关。
        // 结果还会进缓存（getSinfo / getAllRealProductsByCate），所以要在循环之前改，不能放到 return 前。
        foreach ($goodslist as $gk => $gv) {
            // logoimg 为空时回退轮播首图，统一转成列表缩略图
            $goodslist[$gk]['logoimg'] = goods_logoimg($gv['logoimg'] ?? '', $gv['slider_image'] ?? '');
        }

        // 批量预取，避免逐条查询导致的 N+1（商品属性 / 商家名 / 同 glm 数量）
          // 批量预取，避免逐条查询导致的 N+1（商品属性 / 商家名+简码 / 类目名 / 同 glm 数量）
        $ids = [];
        $glms = [];
        $sellerIds = [];
        $cateIds = [];
        foreach ($goodslist as $v) {
            $gid = !empty($v['goods_id']) ? $v['goods_id'] : ($v['id'] ?? 0);
            if ($gid) {
                $ids[] = $gid;
            }
            if (!empty($v['glm'])) {
                $glms[] = $v['glm'];
            }
            if (!empty($v['seller_id'])) {
                $sellerIds[] = $v['seller_id'];
            }
            foreach (['cate_id', 'cate_pid'] as $cf) {
                $cid = intval($v[$cf] ?? 0);
                if ($cid > 0) {
                    $cateIds[] = $cid;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        $glms = array_values(array_unique($glms));
        $sellerIds = array_values(array_unique($sellerIds));
        $cateIds = array_values(array_unique($cateIds));

        // 清仓配置批量预取：forDate 下面逐条调用 ClearanceService::config() 时默认一条 SQL 一次，
        // 一页 72 条就是 72 次单查；preload 一次 IN 取回，之后 config() 直接命中类内静态缓存。
        \app\common\service\ClearanceService::preload($ids);

        // 商品参数小标签：规格勾选为准，attrs 补额外参数（一次批量查，勿按商品逐条）
        $attrsMap = $ids ? goodsAttrRows($ids) : [];
        $sellerCodeMap = $sellerIds ? Db::name('seller')->whereIn('id', $sellerIds)->column('code', 'id') : [];
        $cateNameMap = $cateIds ? Db::name('goods_cate')->whereIn('id', $cateIds)->column('name', 'id') : [];
        $glmMap = $glms
            ? Db::name('goods')->whereIn('glm', $glms)->where('glm', '<>', '')->group('glm')->column('COUNT(*) as c', 'glm')
            : [];

        foreach ($goodslist as $k => $v) {
            $gid = !empty($v['goods_id']) ? $v['goods_id'] : ($v['id'] ?? 0);

            // 商品属性（attrs 已并入 sp_goods）
            $goodslist[$k]['arrs'] = $attrsMap[$gid] ?? [];

                        $sellerId = intval($v['seller_id'] ?? 0);
            // 供应商简码（列表「简码 xxx」；部分商户的 code 是 uniqid 串，前端已做省略）
            $goodslist[$k]['seller_code'] = (string) ($sellerCodeMap[$sellerId] ?? '');
            // 类目：cate_id = 商品自身分类（二级），cate_pid = 一级分类（0 表示商品就挂在一级下）
            $l2Id = intval($v['cate_id'] ?? 0);
            $l1Id = intval($v['cate_pid'] ?? 0);
            $goodslist[$k]['cate_name'] = (string) ($cateNameMap[$l2Id] ?? '');
            $goodslist[$k]['cate_pname'] = $l1Id > 0 ? (string) ($cateNameMap[$l1Id] ?? '') : '';
            // 数据手册：普通用户给水印缓存地址，员工保持原文件（与详情页 epdf 同口径）
            if (!empty($v['epdf']) && !goods_viewer_is_staff()) {
                $goodslist[$k]['epdf'] = \app\common\service\WatermarkService::mapUrlFor((string) $v['epdf'], 'pdf');
            }


            $goodslist[$k]['shudiv'] = shudi($v['shudi']);

            if (!empty($v['logoimg'])) {
                $goodslist[$k]['slider_image'] = goods_viewer_image((string) $v['logoimg']);
            } elseif (isset(json_decode($v['slider_image'], true)[0])) {
                $goodslist[$k]['slider_image'] = goods_viewer_image((string) json_decode($v['slider_image'], true)['0']);
            }
            if (!empty($v['glm'])) {
                $goodslist[$k]['low'] = isset($glmMap[$v['glm']]) ? (int) $glmMap[$v['glm']] : 0;
            } else {
                $goodslist[$k]['low'] = 1;
            }
            $goodslist[$k]['pcode'] = procode($gid);

            //   $listprice =  json_decode($v['listprice'], true) ;

            if (is_string($v['listprice'])) {
                $listprice = json_decode($v['listprice'], true);
            } else {
                $listprice = $v['listprice']; // It's already an array
            }


            $listp = [];
            $xprice = 0;
            if (isset($listprice)) {
                foreach ($listprice as $ks => $vs) {

                    if ($vs['price'] > 0) {
                        $listp[$ks] = $vs;
                        $xprice =    $vs['price'];
                    }

                }


            }

            $nplist =   $goodslist[$k]['listprice'] =$listp?$listp: dataPrice($v);






            if( $xprice>0 ){
                $goodslist[$k]['pricex'] =  $xprice ?? '面议';
            }else{
                $goodslist[$k]['pricex'] = rtrim(sprintf("%.3f", $v['price'] * $base['price10000']),'0.') ?? '面议';
            }

            // 自营清仓：列表卡片价格与详情口径一致（D-10），并带清仓标识
            $clearanceCfg = \app\common\service\ClearanceService::config($gid);
            if (\app\common\service\ClearanceService::isPresent($clearanceCfg)) {
                $rate = (float) $clearanceCfg['discount_rate'];
                $px = (float) $goodslist[$k]['pricex'];
                if ($px > 0) {
                    $goodslist[$k]['pricex_original'] = $goodslist[$k]['pricex'];
                    $goodslist[$k]['pricex'] = \app\common\service\ClearanceService::trimPrice(
                        \app\common\service\ClearanceService::calc($px, $rate)
                    );
                }
                $goodslist[$k]['clearance'] = [
                    'rate' => number_format($rate, 4, '.', ''),
                    'discount_text' => \app\common\service\ClearanceService::discountText($rate),
                    'is_featured' => intval($clearanceCfg['is_featured'] ?? 0),
                    'allow_purchase' => intval($clearanceCfg['allow_purchase'] ?? 0),
                    'original_price' => $goodslist[$k]['pricex_original'] ?? '',
                    'clearance_price' => $goodslist[$k]['pricex'],
                ];
                if (!empty($goodslist[$k]['listprice']) && is_array($goodslist[$k]['listprice'])) {
                    $goodslist[$k]['listprice'] = \app\common\service\ClearanceService::applyLadder($goodslist[$k]['listprice'], $clearanceCfg);
                }
            }

        }


        return $goodslist;
    }

    /**
     * ONLY_FULL_GROUP_BY 兼容：按 glm 归并时，非分组列统一 ANY_VALUE() 取任意一行，
     * 等价 MySQL 5.7 宽松模式下的 GROUP BY glm 行为。
     */
    private function anyGoodsFields()
    {
        static $field = null;
        if ($field !== null) {
            return $field;
        }
        $table = (new Goods())->getTable();
        $cols = Db::query("SHOW COLUMNS FROM `{$table}`");
        $parts = [];
        foreach ($cols as $c) {
            $n = $c['Field'];
            // composite_score 是 sp_goods 的 STORED 生成列（见 database/20261011_cate_index_optimize.sql）。
            // 这里跳过它：调用处若需要会自行 AS composite_score，避免出现重名列让 ORDER BY 变歧义。
            if ($n === 'composite_score') {
                continue;
            }
            $parts[] = "ANY_VALUE(goods.`{$n}`) AS `{$n}`";
        }
        $parts[] = "ANY_VALUE(goods.`id`) AS `goods_id`";
        $parts[] = "ANY_VALUE(goods.`cate_id`) AS `cate_id`";
        $parts[] = "ANY_VALUE(goods.`cate_pid`) AS `cate_pid`";
        $field = implode(',', $parts);
        return $field;
    }

    /**
     * ONLY_FULL_GROUP_BY 兼容：按 glm 分组时，排序改用 select 中的 ANY_VALUE 别名
     * （去掉 goods. 前缀，直接引用 anyGoodsFields() 生成的同名列）。
     */
    private function anyValueOrder($orderBy)
    {
        return preg_replace('/\bgoods\.([A-Za-z0-9_]+)/', '$1', (string) $orderBy);
    }

    /**
     * glmGroupKey：替代品合并态（zhedie/merge）按盖楼码分组的 group 条件。
     * 空 glm 用商品 id 兜底单独成组，否则所有无盖楼码商品会被并成一行；
     * 用数组是因为 TP 的 parseGroup 会把字符串按逗号盲切，NULLIF 里的逗号会被切坏。
     */
    private function glmGroupKey()
    {
        return ["CASE WHEN goods.glm IS NULL OR goods.glm = '' THEN goods.id ELSE 0 END", "NULLIF(TRIM(goods.glm), '')"];
    }

    public function getSinfo($cateId)
    {
        // 分类页推荐/热卖/求购/供应：只与分类有关，按分类缓存
        $ck = 'wcate_sinfo_' . cateCacheVer() . '_' . (int) $cateId . '_' . goods_viewer_cache_tag();
        $cached = cache($ck);
        if (is_array($cached)) {
            return $cached;
        }

        //推荐
        $goodsModel = new Goods();

        $rec = $goodsModel->alias('goods')
            ->where(function ($q) use ($cateId) {
                $q->whereRaw(cateMemberWhere($cateId, 'goods'));
            })
            ->where(['goods.is_recommend' => 1])
            ->limit(10)
            ->select();
        foreach ($rec as $key => $vo) {
            $rec[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            // 前台侧栏「推荐」直接用 slider_image 渲染，这里同步成缩略图地址（否则仍拉原图）
            $rec[$key]['slider_image'] = $rec[$key]['img'];
        }


        $hotSale = $goodsModel->getLimitList(['is_del' => 2], 10, 'id,name,slider_image,logoimg,price,sales,sku,stock', 'sales desc')['data'];
        foreach ($hotSale as $key => $vo) {
            $hotSale[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            $hotSale[$key]['slider_image'] = $hotSale[$key]['img'];
        }
        //采购
        $purchase = new Purchase();
        $pwhere[] = ['cate_id', 'like', "%|" . $cateId . "|%"];
        $purchaselist = $purchase->field('id,title')->where($pwhere)->limit(10)->select();

        //供应
        $supply = new Supply();
        $swhere[] = ['cate_id', '=', $cateId];
        $supplylist = $supply->field('id,title')->where($swhere)->limit(10)->select();


        $out = [
            'rec' => $rec,
            'hotSale' => $hotSale,
            'purchaselist' => $purchaselist,
            'supplylist' => $supplylist
        ];
        cache($ck, $out, 3600);
        return $out;


    }

    /**
     * 分类列表
     * @param int $cateId
     * @param int $level
     * @param int $limit
     * @param string $sortPrice
     * @return array|string
     */
    public function getOneCateList(int $cateId)
    {
        // 分类总览响应缓存（只与分类有关，随商品增删改失效）
        $ck = 'wcate_cates_' . cateCacheVer() . '_' . (int) $cateId;
        $cached = cache($ck);
        if (is_array($cached)) {
            return $cached;
        }
        $out = $this->buildOneCateList($cateId);
        if (is_array($out)) {
            cache($ck, $out, 3600);
        }
        return $out;
    }

    private function buildOneCateList(int $cateId)
    {

        // 该分类信息
        $cateModel = new GoodsCate();

        // 实时分类商品数（按 sp_goods 分类字段统计可见商品，避免依赖静态 amount 字段导致不更新）
        $liveCounts = $this->cateLiveCounts();

        if ($cateId == 0) {

            // limit 必须显式给足：getAllList 默认只取 500 条，而分类总数已达 1,727
            //（新增 连接器2~7 各带 237 个二级），默认值会把 id 较大的新一级/二级截断，
            // 表现为「新分类不显示、子分类只挂出 39 个」。
            $alllist = $cateModel->getAllList([
                'status' => 1,
            ], 'id,name,pid,amount', 'sort asc, id asc', 5000)['data'];

            $cclist = $alllist->toArray();
            foreach ($cclist as &$row) {
                $row['amount'] = $liveCounts[$row['id']] ?? 0;
            }
            unset($row);

            $blist = $this->buildCategoryTree($cclist, 0);

            $amount = 0;
            foreach ($cclist as $row) {
                if ($row['pid'] == 0) {
                    $amount += $row['amount'];
                }
            }


            return dataReturn(0, 'success', [
                'list' => $blist,
                'amount' => $amount,
                'cid' => 0,
                'level' => 1,
            ]);

        } else {

            $cateInfo = $cateModel->findOne(['id' => $cateId], 'id,name,pid,level,seo_title,seo_desc,seo_keywords')['data']->toArray();

            $alllist = $cateModel->getAllList([
                'status' => 1,
                'pid' => $cateId
            ], 'id,name,pid,amount', 'sort asc, id asc')['data'];

            $cclist = $alllist->toArray();
            foreach ($cclist as &$row) {
                $row['amount'] = $liveCounts[$row['id']] ?? 0;
            }
            unset($row);


            $array = [];
            $array[0] = $cateInfo;

            $array[0]['children'] = $cclist;


            //   $blist =   $this->buildCategoryTree($cclist, 0);


            return dataReturn(0, 'success', [
                'list' => $array,
                'cid' => $cateId,
                'level' => 1,
            ]);


        }


    }

    /**
     * 实时统计各分类下可见商品数：[cate_id => count]
     * 供分类页与首页（HomeService）共用：父类目的数字已包含其子类商品，调用方不要再自行累加
     */
    public function cateLiveCounts(): array
    {
        $ck = 'wcate_live_counts_' . cateCacheVer();
        $cached = cache($ck);
        if (is_array($cached) && $cached) {
            return $cached;
        }
        try {
            $map = [];
            // 分类已并入 sp_goods.cate_ids（JSON 数组），按全部成员分类一次性聚合
            $rows = \think\facade\Db::query(
                "SELECT jt.cid AS cate_id, COUNT(DISTINCT g.id) AS cnt
                 FROM sp_goods g, JSON_TABLE(g.cate_ids, '\$[*]' COLUMNS(cid INT PATH '\$')) jt
                 WHERE g.is_show = 1 AND g.is_del = 2
                 GROUP BY jt.cid"
            );
            foreach ($rows as $r) {
                $map[(int) $r['cate_id']] = (int) $r['cnt'];
            }
        } catch (\Throwable $e) {
            return [];
        }

        if ($map) {
            cache($ck, $map, 3600);
        }
        return $map;
    }

    /**
     * @param $categories //分类数组
     * @param $parentId //父id
     * @return array
     *
     */

    private function buildCategoryTree($categories, $parentId)
    {
        $branch = [];

        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                $children = $this->buildCategoryTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }

    /**
     * 搜索
     * @param array $search
     * @param int $limit
     * @return array
     */
    public function searchGoods($search1, int $limit,$ty=0)
    {
        $search = strtoupper(trim((string) ($search1['search'] ?? '')));

        $cid = $search1['cid'] ?? 0;
        // 排序 / 标记筛选 / 库存 / 结果内搜索（与分类页 /api/webCate/goods 同口径；空值 = 保持综合排序）
        $sortname = (string) ($search1['sortname'] ?? 'comprehensive');
        $sorttype = (string) ($search1['sorttype'] ?? 'desc');
        $stock    = (int) ($search1['stock'] ?? 0);
        // 结果内搜索与主关键词同口径：先转大写（search_norm 存的是大写），再交给 applyInnerKeyword 拆词
        $inner    = strtoupper(trim((string) ($search1['inner'] ?? '')));
        // 替代品合并：merge=1 时按盖楼码 glm 分组，同一盖楼码只出一行（与分类页 zhedie 同口径，total/页数按组数算）
        $merge    = (int) ($search1['merge'] ?? 0) === 1 ? 1 : 0;



        // 关联的商品信息
        $goodsModel = new Goods();
        $seller = new Seller();
        $goodsCateModel = new GoodsCate();
        
        
     if (preg_match('/^HYC\d{6}$/', $search)) {
        // 提取数字部分转整数
        $idd = (int) substr($search, 3);
        // 隐藏分类下的商品不能靠快捷码直达详情，校验不过就落到下面的正常搜索
        if (goodsVisibleInCate($idd)) {
            $url = '/index/goods/detail?id=' . $idd;
            echo '<script>window.location.href = "' . $url . '";</script>';
            exit;
        }
    }
         
             
     

        // 先尝试不拆词搜索
        $firstSearchResult = $this->searchWithoutSplit($search, $limit, $goodsModel, $seller,$ty,$cid, $sortname, $sorttype, $stock, $inner, $merge);

        if ($firstSearchResult && isset($firstSearchResult['data']['seller_id'])) {
            return $firstSearchResult['data']['seller_id'];
        }

        if(is_int($firstSearchResult)){
            return $firstSearchResult;
        }

        // 唯一精确命中（sku/rsku/pin）：结构为 {goods_id, pin?}，直接交给调用方跳详情
        if ($firstSearchResult && isset($firstSearchResult['data']['goods_id'])) {
            return $firstSearchResult;
        }

        // 如果不拆词搜索有结果，直接返回
        if ($firstSearchResult && isset($firstSearchResult['data']['goods_list']) && $firstSearchResult['data']['goods_list']['total'] > 0) {
            return $firstSearchResult;
        }

        // 如果不拆词搜索没有结果，进行拆词搜索
        return $this->searchWithSplit($search, $limit, $goodsModel, $seller, $goodsCateModel, $cid, $sortname, $sorttype, $stock, $inner, $ty, $merge);
    }

    /**
     * sortField：把前台排序键映射成「商品表列 + 方向」，白名单防注入。
     * 综合排序（comprehensive）返回 null，调用方保持原有顺序。
     */
    private function sortField(string $sortname, string $sorttype): ?array
    {
        $dir = strtolower($sorttype) === 'asc' ? 'asc' : 'desc';
        if (in_array($sortname, ['price', 'views', 'sales', 'id'], true)) {
            return ['goods.' . $sortname, $dir];
        }
        return null;
    }

    /**
     * keepKwFirst：该排序键下是否仍要保留「文本命中优先」。
     * 综合排序与标记筛选（推荐/新品/免费赠送/促销打折）都保留——标记筛选本身不排序，
     * 若这里返回 false 会让整条 query 没有 ORDER BY，paginate 的 LIMIT/OFFSET 顺序不定，翻页会重复/漏行；
     * 显式排序（价格/销量/浏览量/时间）不保留，否则价格不单调。
     */
    private function keepKwFirst(string $sortname): bool
    {
        return !in_array($sortname, ['price', 'views', 'sales', 'id'], true);
    }

    /**
     * applyInnerKeyword：结果内搜索（工具栏小搜索框）的 WHERE 条件。
     * 与分类页 WebCate::buildKeywordWheres 同口径：按空格/逗号拆词，每个词都必须命中（AND）。
     * 不能整串丢给 applyKeywordWhere——"TYPE C" 会被归一化成 MATCH("TYPEC") 短语，恒 0 条。
     */
    private function applyInnerKeyword($q, string $inner, string $alias = ''): void
    {
        $words = array_values(array_filter(array_map('trim', preg_split('/[\s,，]+/u', $inner) ?: [])));
        if (empty($words)) {
            $words = [$inner];
        }
        foreach ($words as $w) {
            $this->applyKeywordWhere($q, $w, $alias);
        }
    }

    /**
     * 搜索关键词归一化：去掉标点/分隔符，只留字母、数字与汉字。
     * 与 sp_goods.search_norm 生成列的口径保持一致（列侧用 REGEXP_REPLACE 同样的字符集合），
     * 这样「1.8H」「TF10-179」这类带分隔符的关键词也能被 ngram 全文索引命中。
     */
    private function normalizeSearchKeyword(string $kw): string
    {
        return (string) preg_replace('/[^0-9A-Za-z\p{L}]+/u', '', $kw);
    }

    /**
     * MATCH(search_norm) 的原生 SQL（归一化后的关键词只含字母数字和汉字，可安全内联）。
     */
    private function normMatchSql(string $norm, string $alias = ''): string
    {
        $prefix = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        return 'MATCH(' . $prefix . 'search_norm) AGAINST (\'"' . $norm . '"\' IN BOOLEAN MODE)';
    }

    /**
     * 按关键词找「商品分类名」命中的分类（分类名 / 英文名 / 去分隔符后的分类名，包含匹配）。
     *
     * @return array{ids:int[],top_ids:int[]} 空数组表示没有分类命中
     */
    private function matchCatesByKeyword(string $search): array
    {
        $norm = $this->normalizeSearchKeyword($search);
        if ($norm === '' || mb_strlen($norm, 'UTF-8') < 2) {
            // 单字符词（电/连/a）会把几乎所有分类都筛进来，不参与分类匹配
            return [];
        }

        $like = str_replace(['%', '_', '\\'], '', $search);
        if ($like === '') {
            return [];
        }

        $rows = Db::name('goods_cate')
            ->where('status', 1)
            ->whereRaw(
                "(name LIKE ? OR IFNULL(enname,'') LIKE ? OR "
                . "REGEXP_REPLACE(CONCAT(name,' ',IFNULL(enname,'')), '[^0-9A-Za-z[:alpha:]]+', '') LIKE ?)",
                ['%' . $like . '%', '%' . $like . '%', '%' . $norm . '%']
            )
            ->field('id,pid')
            ->order('id', 'asc')
            ->limit(60)
            ->select()->toArray();

        if (empty($rows)) {
            return [];
        }

        $ids = [];
        $topIds = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $ids[] = $id;
            if ((int) $row['pid'] === 0) {
                $topIds[] = $id;
            }
        }

        return ['ids' => array_values(array_unique($ids)), 'top_ids' => array_values(array_unique($topIds))];
    }

    /**
     * 文本命中（全文索引）的商品 id，最多取 $max 条；超过上限返回 null（表示不再做分类扩展）。
     * 只返回 id，避免把整行商品捞出来。
     */
    private function searchTextIds(string $search, int $max): ?array
    {
        $norm = $this->normalizeSearchKeyword($search);
        if ($norm === '' || mb_strlen($norm, 'UTF-8') < 2) {
            return [];
        }

        $ids = (new Goods())->alias('goods')
            ->where('goods.is_del', 2)
            ->where('goods.is_show', 1)
            ->where('goods.is_open', 0)
            ->whereRaw($this->normMatchSql($norm, 'goods'))
            ->order('goods.id', 'desc')
            ->limit($max + 1)
            ->column('goods.id');

        if (count($ids) > $max) {
            return null;
        }

        $ids = array_map('intval', $ids);
        sort($ids);
        return $ids;
    }

    /**
     * 分类命中条件：命中分类自身的商品（cate_id）+ 命中一级分类下所有子分类的商品（cate_pid）。
     */
    private function cateMatchSql(array $cateMatch, string $alias = ''): string
    {
        $prefix = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        $parts = [];
        if (!empty($cateMatch['ids'])) {
            $parts[] = $prefix . 'cate_id IN (' . implode(',', $cateMatch['ids']) . ')';
        }
        if (!empty($cateMatch['top_ids'])) {
            $parts[] = $prefix . 'cate_pid IN (' . implode(',', $cateMatch['top_ids']) . ')';
        }
        return $parts ? '(' . implode(' OR ', $parts) . ')' : '0';
    }

    /**
     * 追加「关键词命中」条件：优先走 search_norm 的 ngram 全文索引（子串语义），
     * 归一化后不足 2 字符时退化为 LIKE（ngram 最小分词为 2 字符）。
     */
    private function applyKeywordWhere($q, string $search, string $alias = ''): void
    {
        $norm = $this->normalizeSearchKeyword($search);
        $prefix = $alias !== '' ? $alias . '.' : '';
        if ($norm !== '' && mb_strlen($norm, 'UTF-8') >= 2) {
            $q->whereRaw(
                'MATCH(' . $prefix . 'search_norm) AGAINST (? IN BOOLEAN MODE)',
                ['"' . $norm . '"']
            );
            return;
        }
        $q->where(
            $prefix . 'name|' . $prefix . 'sku|' . $prefix . 'rsku|' . $prefix . 'osku',
            'like',
            '%' . $search . '%'
        );
    }

    /**
     * 关键词是否像料号（ASCII 编号）：决定要不要做 rsku/pin 这一类无索引匹配。
     * 中文/常见词走 name LIKE 即可，不必每行解析 JSON。
     */
    private function isCodeKeyword(string $search): bool
    {
        return (bool) preg_match('/^[A-Z0-9][A-Z0-9._\-\/]{2,63}$/', $search);
    }

    /**
     * 从 sp_goods.pin（JSON 数组）里找出被关键词命中的 pin，返回其名称（无命中返回空串）。
     * 与 SQL 的 JSON_SEARCH 口径一致（不区分大小写、包含匹配）。
     */
    private function pinNameByKeyword($pinJson, string $search): string
    {
        $search = trim($search);
        if ($search === '' || empty($pinJson)) {
            return '';
        }
        $list = is_array($pinJson) ? $pinJson : json_decode((string) $pinJson, true);
        if (!is_array($list)) {
            return '';
        }
        $needle = mb_strtolower($search, 'UTF-8');
        foreach ($list as $pin) {
            if (!is_array($pin)) {
                continue;
            }
            foreach (['no', 'rsku'] as $key) {
                $val = isset($pin[$key]) ? (string) $pin[$key] : '';
                if ($val !== '' && mb_strpos(mb_strtolower($val, 'UTF-8'), $needle, 0, 'UTF-8') !== false) {
                    $name = isset($pin['name']) ? trim((string) $pin['name']) : '';
                    return $name !== '' ? $name : $val;
                }
            }
        }
        return '';
    }

    /**
     * 唯一命中的统一出口：接口（ty=1）返回 {goods_id, pin?}，旧 PC 入口仍用 JS 跳转。
     */
    private function quickHitResult(int $goodsId, string $pinName = '', int $ty = 0)
    {
        if ($ty == 1) {
            $data = ['goods_id' => $goodsId];
            if ($pinName !== '') {
                $data['pin'] = $pinName;
            }
            return dataReturn(0, 'success', $data);
        }

        $url = '/index/goods/detail?id=' . $goodsId;
        if ($pinName !== '') {
            $url .= '&pin=' . rawurlencode($pinName);
        }
        echo '<script>window.location.href = "' . $url . '";</script>';
        exit;
    }

    /**
     * 不拆词搜索
     */
    private function searchWithoutSplit($search, $limit, $goodsModel, $seller,$ty,$cid, $sortname = 'comprehensive', $sorttype = 'desc', $stock = 0, $inner = '', $merge = 0)
    {
        $where = [];
        $where[] = ['goods.is_del', '=', 2];
        $where[] = ['goods.is_show', '=', 1];
        $where[] = ['goods.is_open', '=', 0];
        // 仅显示有货：只保留 stock > 0
        if ($stock === 1) {
            $where[] = ['goods.stock', '>', 0];
        }
        // 标记筛选（推荐/新品/免费赠送/促销打折）：与分类页一致，先过滤再排
        if (in_array($sortname, ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'], true)) {
            $where[] = ['goods.' . $sortname, '=', 1];
        }
        $where1 =[];

        // 关键词命中：sp_goods.search_norm 是「名称/料号/替代料号/原厂料号/pin 料号」的归一化物化列
        // （生成列，去标点、转小写），配 ngram 全文索引做子串匹配——与原先的多列 LIKE +
        // JSON_SEARCH 口径一致（结果是无遗漏的超集），单次查询从 ~700ms 降到 ~10ms。
        $keywordWhere = function ($q) use ($search) {
            $this->applyKeywordWhere($q, $search, 'goods');
        };

        // 结果内搜索（工具栏小搜索框）：在主关键词命中的范围内再叠加一层 AND 关键词（拆词后每个词都要命中）
        $innerWhere = null;
        if ($inner !== '') {
            $innerWhere = function ($q) use ($inner) {
                $this->applyInnerKeyword($q, $inner, 'goods');
            };
        }

        // 分类内容并入：关键词命中「商品分类名」时，把该分类（含其子分类）下的商品一并作为命中。
        //
        // 不能直接写成 MATCH(search_norm) OR 分类条件——优化器会放弃全文索引，退化成
        // 13.2 万行全表扫描（实测 0.6~1.5s）。这里先用全文索引取出文本命中的 id（上限 2 万），
        // 再拼 `id IN (...) OR 分类条件`，MySQL 就能走 PK + idx_cate/idx_cate_pid 的 index_merge
        // （窄分类实测 3ms；只有「连接器」这类覆盖 10 万商品的大类才会 ~1s）。
        // 文本命中超过 20000 条时不再扩分类：结果已经足够多，没必要再灌进整个大类
        // （同时把 `id IN (...)` 的列表长度控制在可接受的范围内）。
        $cateMatch = $this->matchCatesByKeyword($search);
        $textIds = $cateMatch ? $this->searchTextIds($search, 20000) : null;
        $kwHitField = '';
        if ($cateMatch) {
            $cateSql = $this->cateMatchSql($cateMatch, 'goods');
            if ($textIds === null) {
                // 文本命中过多，保持原有全文检索口径
            } elseif (empty($textIds)) {
                $keywordWhere = function ($q) use ($cateSql) {
                    $q->whereRaw($cateSql);
                };
                $kwHitField = '0 AS kw_hit';
            } else {
                $inList = implode(',', $textIds);
                $keywordWhere = function ($q) use ($inList, $cateSql) {
                    $q->whereRaw('(goods.id IN (' . $inList . ') OR ' . $cateSql . ')');
                };
                // 文本命中排在分类命中之前（1 在前），分页时优先展示真正按词命中的商品
                $kwHitField = 'goods.id IN (' . $inList . ') AS kw_hit';
            }
        }

        // stock / epdf：搜索页横排要用（库存数与数据手册下载），前者原来没选、后者走 forDate 的水印映射
        $fieldList = [
            'goods.id', 'goods.name', 'goods.name as title', 'goods.slider_image', 'goods.logoimg',
            'goods.sales', 'goods.collects', 'goods.price', 'goods.sku', 'goods.sub_name', 'goods.moq',
            'goods.seller_id', 'bzs', 'bzdw', 'goods.glm', 'goods.stock', 'goods.epdf',
        ];
        if ($kwHitField !== '') {
            $fieldList[] = Db::raw($kwHitField);
        }

        // 快速命中：型号（sku）精确匹配，走索引。
        // 命中唯一时直接跳详情（贴型号找料是搜索最常见的用法）。
        // 但用户勾了筛选（仅显示有货/标记筛选/结果内搜索）时必须走列表，否则跳过去的商品可能根本不符合筛选。
        $hasFilter = $stock === 1
            || $inner !== ''
            || $merge === 1
            || in_array($sortname, ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'], true);
        if ($search !== '' && !$hasFilter) {
            $quick = $goodsModel->field('id')
                ->where('sku', '=', $search)
                ->where('is_del', '=', 2)
                ->where('is_show', '=', 1)
                ->where('is_open', '=', 0)
                ->whereRaw(hiddenCateWhereSql())
                ->limit(2)
                ->select()
                ->toArray();
            if (count($quick) === 1) {
                return $this->quickHitResult((int) $quick[0]['id'], '', $ty);
            }
        }

        // 商品搜索只认商品字段（名称/料号/替代料号/原厂料号/pin）。
        // 历史上登录用户会额外 OR 上「商户名 like 关键词」，把该商户全部商品混进结果，
        // 同一关键词登录/未登录条数不同，且那段条件绕过了 is_del/is_show/is_open。
        $fname = '';



        if($cid > 0){

            $goodsQuery = $goodsModel->field($fieldList)
                ->alias('goods')
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->where($keywordWhere)
                ->where(function ($q) use ($cid) {
                    $q->whereRaw(cateMemberWhere($cid, 'goods'));
                });  // 将分类条件移到WHERE中
            if (!empty($where1)) {
                $goodsQuery->whereOr(function($query) use ($where1, $cid) {
                    foreach ($where1 as $c) {
                        $query->whereOr($c[0], $c[1], $c[2]);
                    }
                    $query->where(function ($q) use ($cid) {
                        $q->whereRaw(cateMemberWhere($cid, 'goods'));
                    });
                });
            }
            // 结果内搜索：叠加在关键词命中之上（AND）
            if ($innerWhere) {
                $goodsQuery->where($innerWhere);
            }
            // 文本命中优先：综合排序与标记筛选下都保留（否则过滤后整条 query 无 ORDER BY，翻页会重复/漏行）
            if ($kwHitField !== '' && $this->keepKwFirst($sortname)) {
                $goodsQuery->order('kw_hit', 'desc');
            }
            $sf = $this->sortField($sortname, $sorttype);
            if ($sf) {
                $goodsQuery->order($sf[0], $sf[1]);
            }
            // 兜底二级排序：价格/销量大量同值时保证分页稳定
            $goodsQuery->order('goods.id', 'desc');
            // 替代品合并：按盖楼码分组（GLM 为空用 id 兜底单独成组），total 与页数由 TP 按组数统计
            if ($merge === 1) {
                $goodsQuery->group($this->glmGroupKey());
            }
            $goodsList = $goodsQuery
                ->paginate([
                    'list_rows' => $limit,
                    'var_page' => 'page',
                    'query' => request()->param()
                ])->each(function ($item) {
                    if (isset($item->slider_image)) {
                        $item->slider_image = goods_display_img($item->logoimg ?? '', $item->slider_image);
                    }
                    // logoimg 同样归一，避免裸返回库里的水印缓存地址（绕过水印开关）
                    if (isset($item->logoimg)) {
                        $item->logoimg = goods_logoimg($item->logoimg ?? '', $item->slider_image);
                    }
                    unset($item->kw_hit);
                });


        }else{
            $goodsQuery = $goodsModel->field($fieldList)
                ->alias('goods')
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->where($keywordWhere);
            if (!empty($where1)) {
                $goodsQuery->whereOr(function($query) use ($where1) {
                    foreach ($where1 as $c) {
                        $query->whereOr($c[0], $c[1], $c[2]);
                    }
                });
            }
            // 结果内搜索：叠加在关键词命中之上（AND）
            if ($innerWhere) {
                $goodsQuery->where($innerWhere);
            }
            // 文本命中优先：综合排序与标记筛选下都保留（否则过滤后整条 query 无 ORDER BY，翻页会重复/漏行）
            if ($kwHitField !== '' && $this->keepKwFirst($sortname)) {
                $goodsQuery->order('kw_hit', 'desc');
            }
            $sf = $this->sortField($sortname, $sorttype);
            if ($sf) {
                $goodsQuery->order($sf[0], $sf[1]);
            }
            // 兜底二级排序：价格/销量大量同值时保证分页稳定
            $goodsQuery->order('goods.id', 'desc');
            // 替代品合并：按盖楼码分组（GLM 为空用 id 兜底单独成组），total 与页数由 TP 按组数统计
            if ($merge === 1) {
                $goodsQuery->group($this->glmGroupKey());
            }
            $goodsList = $goodsQuery
                ->paginate([
                    'list_rows' => $limit,
                    'var_page' => 'page',
                    'query' => request()->param()
                ])->each(function ($item) {
                    if (isset($item->slider_image)) {
                        $item->slider_image = goods_display_img($item->logoimg ?? '', $item->slider_image);
                    }
                    // logoimg 同样归一，避免裸返回库里的水印缓存地址（绕过水印开关）
                    if (isset($item->logoimg)) {
                        $item->logoimg = goods_logoimg($item->logoimg ?? '', $item->slider_image);
                    }
                    unset($item->kw_hit);
                });

        }


        foreach ($goodsList as $k => $v) {
            // 对名称中的关键字进行标红处理
            if (!empty($search) && !empty($v['name'])) {
                $goodsList[$k]['name'] = preg_replace(
                    "/(" . preg_quote($search, '/') . ")/i",
                    '<span class="fbg-s" >$1</span>',
                    $v['name']
                );
            } else {
                $goodsList[$k]['name'] = $v['name'];
            }

            // 对SKU中的关键字进行标红处理
            if (!empty($search) && !empty($v['sku'])) {
                $goodsList[$k]['sku'] = preg_replace(
                    "/(" . preg_quote($search, '/') . ")/i",
                    '<span  class="fbg-s">$1</span>',
                    $v['sku']
                );
            } else {
                $goodsList[$k]['sku'] = $v['sku'];
            }
        }

        $goodsList = $this->forDate($goodsList);

        $count = count($goodsList);


        // 只有 1 条时直接跳产品页；但用户勾了筛选时要留在列表里（否则筛选结果只剩 1 条就"看不见列表"了）
        if ($count == 1 && !$hasFilter) {
            $onlyId = (int) $goodsList[0]['id'];
            $onlyPin = $this->pinNameByKeyword($goodsModel->where('id', $onlyId)->value('pin'), $search);
            return $this->quickHitResult($onlyId, $onlyPin, $ty);
        }

        $goodsCateModel = new GoodsCate();

        if ($kwHitField !== '') {
            // 分类并入生效时，结果集主体就是命中的分类本身，直接拿这些分类建「类目」筛选条。
            // 不要再按文本命中的 id 集合去聚合一次——那是一条几万个值的 IN 查询，实测要 3~7s。
            $allGoodsCateIds = $cateMatch['ids'];
        } else {
            // 其他分类树逻辑保持不变...
            $allGoodsCateQuery = $goodsModel->alias('goods')
                ->leftJoin([$seller->getTable() => 'seller'], 'goods.seller_id=seller.id')
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->where($keywordWhere);

            if (!empty($where1)) {
                $allGoodsCateQuery->whereOr(function($query) use ($where1) {
                    foreach ($where1 as $c) {
                        $query->whereOr($c[0], $c[1], $c[2]);
                    }
                });
            }

            // 分类树只需「命中商品的分类集合」，限制行数避免为常见词再扫全表（命中多时提前结束）
            $allGoodsCateRows = $allGoodsCateQuery->field('goods.cate_id,goods.cate_pid')
                ->group('goods.id')
                ->limit(2000)
                ->select()->toArray();

            $allGoodsCateIds = [];
            foreach ($allGoodsCateRows as $__r) {
                if (!empty($__r['cate_id'])) {
                    $allGoodsCateIds[] = (int) $__r['cate_id'];
                }
                if (!empty($__r['cate_pid'])) {
                    $allGoodsCateIds[] = (int) $__r['cate_pid'];
                }
            }
            $allGoodsCateIds = array_values(array_unique($allGoodsCateIds));
        }

        // 获取完整分类树所需的所有分类（包含父级）
        $fullCateIds = [];
        if (!empty($allGoodsCateIds)) {
            foreach ($allGoodsCateIds as $cateId) {
                // 获取当前分类的所有父级ID
                $parentIds = $this->getParentIds($cateId, $goodsCateModel);
                $fullCateIds = array_merge($fullCateIds, $parentIds, [$cateId]);
            }
            $fullCateIds = array_unique($fullCateIds);
        }

        // 查询完整分类数据
        $fullCates = [];
        if (!empty($fullCateIds)) {
            $fullCates = $goodsCateModel
                ->where('id', 'in', $fullCateIds)
                ->field('id,name,pid')
                ->order('id desc')
                ->select()
                ->toArray();
        }

        // ================ 构建分类树 ================
        $param = request()->param();
        $currentCateId = $param['cid'] ?? 0;
        $cates = $this->buildTree($fullCates, 0, $currentCateId, $goodsCateModel);

 
        return dataReturn(0, 'success', [
            'cate_id' => 0,
            'first_cate_list' => [],
            'second_level_cate_list' => [],
            'goods_list' => $goodsList->toArray(),
            'pages' => $goodsList->render(),
            'level' => 0,
            'price_type' => '',
            'count' => $goodsList->total(),
            'search' => $search,
            'fname' => $fname??'',
            'cateInfo' => [
                'id' => 0,
                'name' => $search
            ],
            'cate_list' => $cates ,
            'search_type' => 'exact' // 标记为精确搜索
        ]);
    }

    /**
     * 拆词搜索
     */
    private function searchWithSplit($search, $limit, $goodsModel, $seller, $goodsCateModel, $cid, $sortname = 'comprehensive', $sorttype = 'desc', $stock = 0, $inner = '', $ty = 0, $merge = 0)
    {

        // 拆词处理：支持空格、逗号、短横线作为分隔符
        $keywords = $this->splitKeywords($search);

        // 构建搜索条件
        $where = [];
        $where[] = ['goods.is_del', '=', 2];
        $where[] = ['goods.is_show', '=', 1];
        $where[] = ['goods.is_open', '=', 0];
        // 仅显示有货：只保留 stock > 0
        if ($stock === 1) {
            $where[] = ['goods.stock', '>', 0];
        }
        // 标记筛选（推荐/新品/免费赠送/促销打折）：与分类页一致，先过滤再排
        if (in_array($sortname, ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'], true)) {
            $where[] = ['goods.' . $sortname, '=', 1];
        }
        // 是否有用户筛选：有则不做「唯一命中直接跳详情」，把列表留给用户
        $hasFilter = $stock === 1
            || $inner !== ''
            || $merge === 1
            || in_array($sortname, ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'], true);

        $where1 = [];

        // 构建相关性评分字段
        $relevanceField = $this->buildRelevanceField($keywords);

        // 拆词后每个关键词都要命中（AND）；命中范围 = 名称/料号/替代料号/原厂料号/pin 料号
        // （search_norm 一列覆盖，走 ngram 全文索引，见 applyKeywordWhere）。
        $keywordWords = [];
        foreach ($keywords as $keyword) {
            $keyword = trim((string) $keyword);
            if ($keyword !== '') {
                $keywordWords[] = $keyword;
            }
        }
        if (empty($keywordWords)) {
            $keywordWords = [$search];
        }
        $keywordAll = function ($q) use ($keywordWords) {
            foreach ($keywordWords as $kw) {
                $this->applyKeywordWhere($q, $kw, 'goods');
            }
        };

        // 商品搜索只认商品字段，不混入商户名匹配（与 searchWithoutSplit 同口径）。
        $fname = '';

        if($cid > 0){

            // 构建查询 - 添加相关性评分和排序
            $query = $goodsModel->field('goods.id,goods.name,goods.slider_image,goods.logoimg,goods.sales,goods.collects,goods.price,goods.sku,goods.sub_name,goods.moq,goods.seller_id,bzs,bzdw,goods.glm,goods.stock,goods.epdf,' . $relevanceField)
                ->alias('goods')
                ->leftJoin([$seller->getTable() => 'seller'], 'goods.seller_id=seller.id')
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->where($keywordAll)
                ->where(function ($q) use ($cid) {
                    $q->whereRaw(cateMemberWhere($cid, 'goods'));
                });  // 将分类条件移到WHERE中

        }else{

            // 构建查询 - 添加相关性评分和排序
            $query = $goodsModel->field('goods.id,goods.name,goods.slider_image,goods.logoimg,goods.sales,goods.collects,goods.price,goods.sku,goods.sub_name,goods.moq,goods.seller_id,bzs,bzdw,goods.glm,goods.stock,goods.epdf,' . $relevanceField)
                ->alias('goods')
                ->leftJoin([$seller->getTable() => 'seller'], 'goods.seller_id=seller.id')
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->where($keywordAll);

        }



        // 添加 OR 条件
        if (!empty($where1)) {
            $query->whereOr(function($q) use ($where1) {
                foreach ($where1 as $c) {
                    $q->whereOr($c[0], $c[1], $c[2]);
                }
            });
        }

        // 结果内搜索：叠加在关键词命中之上（AND，拆词后每个词都要命中）
        if ($inner !== '') {
            $query->where(function ($q) use ($inner) {
                $this->applyInnerKeyword($q, $inner, 'goods');
            });
        }

        // 显式排序优先；否则保持原「相关性 → 销量 → id」口径
        $sf = $this->sortField($sortname, $sorttype);
        if ($sf) {
            $query->order($sf[0], $sf[1])->order('goods.id', 'desc');
        } else {
            $query->order('relevance_score', 'desc')
                ->order('goods.sales', 'desc') // 相关性相同按销量排序
                ->order('goods.id', 'desc');   // 最后按ID排序
        }

        // 替代品合并：按盖楼码分组（GLM 为空用 id 兜底单独成组），total 与页数由 TP 按组数统计
        if ($merge === 1) {
            $query->group($this->glmGroupKey());
        }

        $goodsList = $query->paginate([
            'list_rows' => $limit,
            'var_page' => 'page',
            'query' => request()->param()
        ])->each(function ($item) {
            if (isset($item->slider_image)) {
                $item->slider_image = goods_display_img($item->logoimg ?? '', $item->slider_image);
            }
            // 移除临时字段，避免影响前端显示
            if (isset($item->relevance_score)) {
                unset($item->relevance_score);
            }
        });

        // 关键词高亮处理
        foreach ($goodsList as $k => $v) {
            // 对名称中的关键字进行标红处理
            $goodsList[$k]['name'] = $this->highlightKeywords($v['name'], $keywords);

            // 对SKU中的关键字进行标红处理
            $goodsList[$k]['sku'] = $this->highlightKeywords($v['sku'], $keywords);
        }

        $goodsList = $this->forDate($goodsList);

        $count = count($goodsList);

        // 只有 1 条且用户没勾筛选时直接跳产品页；合并态/筛选态留在列表（否则筛选结果只剩 1 条就"看不见列表"了）
        if ($count == 1 && !$hasFilter) {
            // ty=1 是接口调用方（新版 PC 搜索页），必须返回 JSON；不能 echo JS，否则前端 JSON 解析失败显示空列表
            return $this->quickHitResult((int) $goodsList[0]['id'], '', $ty);
        }

        // 其他分类树逻辑保持不变...
        $allGoodsCateQuery = $goodsModel->alias('goods')
            ->leftJoin([$seller->getTable() => 'seller'], 'goods.seller_id=seller.id')
            ->where($where)
            ->whereRaw(hiddenCateWhereSql('goods'))
            ->where($keywordAll);

        if (!empty($where1)) {
            $allGoodsCateQuery->whereOr(function($query) use ($where1) {
                foreach ($where1 as $c) {
                    $query->whereOr($c[0], $c[1], $c[2]);
                }
            });
        }

        // 分类树只需「命中商品的分类集合」，限制行数避免为常见词再扫全表（命中多时提前结束）
        $allGoodsCateRows = $allGoodsCateQuery->field('goods.cate_id,goods.cate_pid')
            ->group('goods.id')
            ->limit(2000)
            ->select()->toArray();

        $allGoodsCateIds = [];
        foreach ($allGoodsCateRows as $__r) {
            if (!empty($__r['cate_id'])) {
                $allGoodsCateIds[] = (int) $__r['cate_id'];
            }
            if (!empty($__r['cate_pid'])) {
                $allGoodsCateIds[] = (int) $__r['cate_pid'];
            }
        }
        $allGoodsCateIds = array_values(array_unique($allGoodsCateIds));

        // 获取完整分类树所需的所有分类（包含父级）
        $fullCateIds = [];
        if (!empty($allGoodsCateIds)) {
            foreach ($allGoodsCateIds as $cateId) {
                // 获取当前分类的所有父级ID
                $parentIds = $this->getParentIds($cateId, $goodsCateModel);
                $fullCateIds = array_merge($fullCateIds, $parentIds, [$cateId]);
            }
            $fullCateIds = array_unique($fullCateIds);
        }

        // 查询完整分类数据
        $fullCates = [];
        if (!empty($fullCateIds)) {
            $fullCates = $goodsCateModel
                ->where('id', 'in', $fullCateIds)
                ->field('id,name,pid')
                ->order('id desc')
                ->select()
                ->toArray();
        }

        // ================ 构建分类树 ================
        $param = request()->param();
        $currentCateId = $param['cid'] ?? 0;
        $cates = $this->buildTree($fullCates, 0, $currentCateId, $goodsCateModel);

        return dataReturn(0, 'success', [
            'cate_id' => 0,
            'first_cate_list' => [],
            'second_level_cate_list' => [],
            'goods_list' => $goodsList->toArray(),
            'pages' => $goodsList->render(),
            'level' => 0,
            'price_type' => '',
            'count' => $goodsList->total(),
            'search' => $search,
            'keywords' => $keywords, // 返回拆分的关键词数组，便于前端显示
            'fname' => $fname,
            'cateInfo' => [
                'id' => 0,
                'name' => $search
            ],
            'cate_list' => $cates,
            'search_type' => 'split' // 标记为拆词搜索
        ]);
    }

    /**
     * 拆词函数
     * @param string $search
     * @return array
     */
    // private function splitKeywords($search)
    // {
    //     // 支持空格、逗号、短横线作为分隔符
    //     $keywords = preg_split('/[\s,\-]+/', $search);

    //     // 过滤空值和去除两边空格
    //     $keywords = array_map('trim', $keywords);
    //     $keywords = array_filter($keywords);

    //     return array_values($keywords);
    // }
    
    
    
    private function splitKeywords($search)
{
    $search = trim($search);
    if (empty($search)) {
        return [];
    }

    // 第一步：先用空格和逗号拆分
    $parts = preg_split('/[\s,，]+/u', $search);
    
    $keywords = [];
    
    foreach ($parts as $part) {
        $part = trim($part);
        if (empty($part)) continue;
        
        // 第二步：处理短横线，保留第一个横杠，只拆后面的横杠
        // 找到第一个 - 的位置
        $firstDashPos = mb_strpos($part, '-');
        
        if ($firstDashPos === false) {
            // 没有横杠，直接保留
            $keywords[] = $part;
        } else {
            // 截取第一个横杠之前的部分 + 第一个横杠 + 第一个横杠之后到下一个横杠之前的部分
            $beforeFirstDash = mb_substr($part, 0, $firstDashPos);  // 第一个-之前
            $afterFirstDash = mb_substr($part, $firstDashPos + 1);   // 第一个-之后
            
            // 第一个片段：保留第一个横杠
            // 将第一个-之后的部分，用-继续拆分
            $remainingParts = preg_split('/\-+/', $afterFirstDash);
            
            // 第一个完整词 = 第一个-之前 + "-" + 第一个-之后的第一个片段
            if (!empty($remainingParts[0])) {
                $keywords[] = $beforeFirstDash . '-' . $remainingParts[0];
            } else {
                $keywords[] = $beforeFirstDash . '-';
            }
            
            // 剩余的片段（如果有的话）作为独立关键词
            for ($i = 1; $i < count($remainingParts); $i++) {
                $kw = trim($remainingParts[$i]);
                if (!empty($kw)) {
                    $keywords[] = $kw;
                }
            }
        }
    }
    
    // 过滤空值
    $keywords = array_filter($keywords, function($item) {
        return !empty($item) && $item !== '-';
    });
    
    return array_values($keywords);
}

   /**
 * 构建相关性评分字段（优化版）
 * 评分规则：
 * 1. 完全匹配 > 开头匹配 > 包含匹配
 * 2. 关键词越短，在长文本中匹配权重越低
 * 3. 多关键词同时匹配有额外加分
 * 4. 名称权重 > SKU权重 > 副标题权重 > 商家名称权重
 */
private function buildRelevanceField($keywords)
{
    if (empty($keywords)) {
        return '0 as relevance_score';
    }

    $relevanceParts = [];
    $totalKeywords = count(array_filter($keywords, function($k) {
        return !empty(trim($k));
    }));

    foreach ($keywords as $keyword) {
        $kw = trim($keyword);
        if (empty($kw)) continue;
        
        $safeKw = addslashes($kw);
        $kwLen = mb_strlen($kw); // 关键词长度
        
        // ====== 名称字段匹配（权重最高） ======
        // 完全匹配：关键词和名称完全相同
        $relevanceParts[] = "IF(goods.name = '{$safeKw}', " . (100 * $totalKeywords) . ", 0)";
        
        // 名称开头匹配：名称以关键词开头
        $relevanceParts[] = "IF(goods.name LIKE '{$safeKw}%', " . (50 * $totalKeywords) . ", 0)";
        
        // 名称包含匹配：根据关键词长度调整权重
        $nameWeight = $this->calculateKeywordWeight($kwLen);
        $relevanceParts[] = "IF(goods.name LIKE '%{$safeKw}%', {$nameWeight}, 0)";
        
        // 名称中多个关键词同时存在的额外加分
        $relevanceParts[] = "IF(goods.name LIKE '%{$safeKw}%', LENGTH(goods.name) - LENGTH(REPLACE(goods.name, '{$safeKw}', '')) / {$kwLen}, 0)";
        
        // ====== SKU字段匹配（权重中等） ======
        // SKU完全匹配
        $relevanceParts[] = "IF(goods.sku = '{$safeKw}', " . (80 * $totalKeywords) . ", 0)";
        
        // SKU开头匹配
        $relevanceParts[] = "IF(goods.sku LIKE '{$safeKw}%', " . (40 * $totalKeywords) . ", 0)";
        
        // SKU包含匹配
        $skuWeight = $this->calculateKeywordWeight($kwLen) * 0.8;
        $relevanceParts[] = "IF(goods.sku LIKE '%{$safeKw}%', {$skuWeight}, 0)";
        
        // ====== 副标题匹配（权重中等偏低） ======
        $subNameWeight = $this->calculateKeywordWeight($kwLen) * 0.6;
        $relevanceParts[] = "IF(goods.sub_name LIKE '%{$safeKw}%', {$subNameWeight}, 0)";
        
        // ====== 商家名称匹配（权重较低） ======
        $sellerWeight = $this->calculateKeywordWeight($kwLen) * 0.4;
        $relevanceParts[] = "IF(seller.name LIKE '%{$safeKw}%', {$sellerWeight}, 0)";
        
        // ====== 商品简介匹配（如果有这个字段） ======
        if (array_key_exists('brief', (new Goods())->getFields())) {
            $briefWeight = $this->calculateKeywordWeight($kwLen) * 0.3;
            $relevanceParts[] = "IF(goods.brief LIKE '%{$safeKw}%', {$briefWeight}, 0)";
        }
        
        // ====== 品牌匹配（如果有品牌字段） ======
        if (array_key_exists('brand_name', (new Goods())->getFields())) {
            $relevanceParts[] = "IF(goods.brand_name LIKE '%{$safeKw}%', " . (15 * $totalKeywords) . ", 0)";
        }
    }
    
    // ====== 多关键词匹配加成 ======
    // 如果所有关键词都匹配到，额外加分
    $allMatchCheck = [];
    foreach ($keywords as $keyword) {
        $kw = trim($keyword);
        if (empty($kw)) continue;
        $safeKw = addslashes($kw);
        $allMatchCheck[] = "goods.name LIKE '%{$safeKw}%'";
    }
    
    if (count($allMatchCheck) > 1) {
        $allMatchCondition = implode(' AND ', $allMatchCheck);
        $relevanceParts[] = "IF({$allMatchCondition}, " . (30 * count($allMatchCheck)) . ", 0)";
    }
    
    if (empty($relevanceParts)) {
        return '0 as relevance_score';
    }

    return '(' . implode(' + ', $relevanceParts) . ') as relevance_score';
}

/**
 * 根据关键词长度计算权重
 * 关键词越长，匹配到时的相关性越高
 * 例如：搜索"苹果手机"比搜索"手机"匹配度更高
 */
private function calculateKeywordWeight($keywordLength)
{
    // 基础权重20分
    $baseWeight = 20;
    
    // 根据长度调整
    if ($keywordLength <= 1) {
        return $baseWeight * 0.5; // 单字搜索权重降低
    } elseif ($keywordLength <= 2) {
        return $baseWeight * 0.7; // 两字搜索
    } elseif ($keywordLength <= 4) {
        return $baseWeight * 1.0; // 正常权重
    } else {
        return $baseWeight * (1 + ($keywordLength - 4) * 0.2); // 长关键词权重递增
    }
}

    /**
     * 关键词高亮处理
     * @param string $text
     * @param array $keywords
     * @return string
     */
 private function highlightKeywords($text, $keywords)
{
    if (empty($text) || empty($keywords)) {
        return $text;
    }

    // 过滤空关键词并去重
    $keywords = array_unique(array_filter($keywords, function ($keyword) {
        return !empty(trim($keyword));
    }));

    if (empty($keywords)) {
        return $text;
    }

    // 按长度降序排列，避免短关键词先匹配影响长关键词
    usort($keywords, function ($a, $b) {
        return mb_strlen($b) - mb_strlen($a);
    });

    // 构建正则表达式模式
    $patterns = array_map(function ($keyword) {
        return preg_quote($keyword, '/');
    }, $keywords);

    $pattern = '/(' . implode('|', $patterns) . ')/iu';

    return preg_replace($pattern, '<span class="fbg-s">$1</span>', $text);
}

    private function getParentIds($cateId, $cateModel)
    {
        $parentIds = [];
        while ($cateId > 0) {
            $cate = $cateModel->find($cateId);
            if (!$cate || $cate['pid'] == 0) break;

            $parentIds[] = $cate['pid'];
            $cateId = $cate['pid'];
        }
        return $parentIds;
    }

    private function buildTree(array $categories, $parentId = 0, $currentId = 0, $cateModel = null)
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                // 标记当前选中状态
                $category['is_current'] = ($category['id'] == $currentId);

                // 递归构建子树
                $children = $this->buildTree($categories, $category['id'], $currentId, $cateModel);
                $category['children'] = $children;

                // 标记父级包含当前选中
                $category['is_parent'] = $this->isParentContainsCurrent($children, $currentId);

                $tree[] = $category;
            }
        }
        return $tree;
    }

    private function isParentContainsCurrent($children, $currentId)
    {
        foreach ($children as $child) {
            if ($child['id'] == $currentId || $child['is_parent']) {
                return true;
            }
        }
        return false;
    }

    /**
     * 过滤属性
     * @param $cid
     * @param $string
     * @return array
     * @throws DbException
     */
    public function matchAttr($cateId, $string, $orderBy, $limit, $ids,$zhedie)
    {
 
 
        $ay = array();
        $goodsRuleModel = new GoodsRuleValue();
        $goodsModel = new Goods();
        if ($ids) {

            // 规格筛选：支持「同参数多值 OR、跨参数 AND」。
            // $ids 为分组数组（[[v1,v2],[v3]] 或 [itemId=>[vals]]）时按组处理；
            // 为扁平数组时保持旧的「全部 AND」语义（兼容 Cate.php 调用）。
            $isGrouped = false;
            if (is_array($ids)) {
                foreach ($ids as $__v) {
                    if (is_array($__v)) {
                        $isGrouped = true;
                        break;
                    }
                }
            }
            $allIds = [];
            if ($isGrouped) {
                $cases = [];
                $gi = 0;
                foreach ($ids as $__g) {
                    $__g = array_values(array_unique(array_filter(array_map('intval', (array) $__g), function ($x) {
                        return $x > 0;
                    })));
                    if (!$__g) {
                        continue;
                    }
                    $gi++;
                    $cases[] = 'WHEN val_id IN (' . implode(',', $__g) . ') THEN ' . $gi;
                    $allIds = array_merge($allIds, $__g);
                }
                $allIds = array_values(array_unique($allIds));
                if ($gi > 0) {
                    $having = 'COUNT(DISTINCT CASE ' . implode(' ', $cases) . ' END) = ' . $gi;
                } else {
                    $allIds = [0];
                    $having = 'COUNT(DISTINCT val_id) = 0';
                }
            } else {
                $allIds = array_values(array_unique(array_filter(array_map('intval', (array) $ids), function ($x) {
                    return $x > 0;
                })));
                if (!$allIds) {
                    $allIds = [0];
                }
                $having = 'COUNT(DISTINCT val_id) = ' . count($allIds);
            }

            if($zhedie == 1){
                
               $gids = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                ->field($this->anyGoodsFields())
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where('goods.id', 'IN', function ($query) use ($goodsRuleModel, $allIds, $having) {
                    $query->table($goodsRuleModel->getTable())
                        ->field('goods_id')
                        ->where('val_id', 'IN', $allIds)
                        ->group('goods_id')
                        ->having($having);
                })
                ->where($string)
                ->group($this->glmGroupKey())
                ->select();
            $goodslist = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                ->field($this->anyGoodsFields())
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where('goods.id', 'IN', function ($query) use ($goodsRuleModel, $allIds, $having) {
                    $query->table($goodsRuleModel->getTable())
                        ->field('goods_id')
                        ->where('val_id', 'IN', $allIds)
                        ->group('goods_id')
                        ->having($having);
                })
                ->where($string)
                ->order($this->anyValueOrder($orderBy))
                //->group('goods.id')
                  ->group($this->glmGroupKey())
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $cateId
                    ],
                ]);    
                
            }else{
                
                
            $gids = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                ->field('goods.id as goods_id,goods.seller_id,goods.brand_id,goods.shudi')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where('goods.id', 'IN', function ($query) use ($goodsRuleModel, $allIds, $having) {
                    $query->table($goodsRuleModel->getTable())
                        ->field('goods_id')
                        ->where('val_id', 'IN', $allIds)
                        ->group('goods_id')
                        ->having($having);
                })
                ->where($string)
                ->select();
            $goodslist = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                ->field('goods.*, goods.id as goods_id')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where('goods.id', 'IN', function ($query) use ($goodsRuleModel, $allIds, $having) {
                    $query->table($goodsRuleModel->getTable())
                        ->field('goods_id')
                        ->where('val_id', 'IN', $allIds)
                        ->group('goods_id')
                        ->having($having);
                })
                ->where($string)
                ->order($orderBy)
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $cateId
                    ],
                ]);
                
            }      
                
                

        } else {

   if($zhedie == 1){
       
       
       
            $gids = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                //  ->join([$goodsRuleModel->getTable() => 'value'], 'goods.id=value.goods_id  ')
                ->field('goods.seller_id,goods.brand_id,goods.shudi')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where($string)
                ->group('goods.id')
                ->select();


            $goodslist = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                //    ->join([$goodsRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id  ')
                ->field('goods.*, goods.id as goods_id')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where($string)
                ->order($orderBy)
                ->group('goods.id')
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $cateId
                    ],

                ]);
 
       
   }else{

            $gids = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                //  ->join([$goodsRuleModel->getTable() => 'value'], 'goods.id=value.goods_id  ')
                ->field('goods.seller_id,goods.brand_id,goods.shudi')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where($string)
                ->group('goods.id')
                ->select();


            $goodslist = $goodsModel->alias('goods')
                ->where('goods.is_open', 0)
                //    ->join([$goodsRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id  ')
                ->field('goods.*, goods.id as goods_id')
                ->where(function ($q) use ($cateId) {
                    $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                })
                ->where($string)
                ->order($orderBy)
                ->group('goods.id')
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $cateId
                    ],

                ]);
}

        }

        $goodslist = $this->forDate($goodslist);
        $count = $goodslist->total();

        // 面板基础数据（品牌/供应商/产地/规格项）只与分类有关、与筛选无关，按分类缓存，
        // 避免每次切换筛选都重扫整个分类（大分类三项合计约 2s）。
        $base = $this->panelBase($cateId, $goodsModel, null);
        $gslist = $base['gslist'];
        $gblist = $base['gblist'];
        $shudi = $base['shudi'];
        $arrlist = $base['arrlist'];





        //获取筛选后的产品
        $ay = $gids->toArray();

        $sellerModel = new Seller();
        $gs = $this->selleBrandGet($gslist, $sellerModel, 'seller_id', $ay, 0);
        $goodsBrandsModel = new GoodsBrands();
        $gb = $this->selleBrandGet($gblist, $goodsBrandsModel, 'brand_id', $ay, 1);
        $shudi = $this->selleBrandGet($shudi, $goodsBrandsModel, 'shudi', $ay, 2);
        $tpl = new GoodsRuleItem();

        $clist = $this->clist($arrlist, $tpl, $goodsRuleModel, $ay,$cateId);


        return dataReturn(0, 'success', [
            'list' => $goodslist,
            'count' => $count,
            'arrlist' => $clist,
            'gslist' => $gs,
            'gblist' => $gb,
            'shudi' => $shudi,
            'group_id' => $this->getAgroup()
        ]);

    }

    function selleBrandGet($gslist, $goodsBrandsModel, $s, $ay, $name)
    {

        // 原实现把「按 $ay 收集 $s 值」放在对 $gslist 的外层循环里重复执行，
        // 复杂度 O(品牌数 × 商品数)，大分类下会退化到千万级循环；实际结果与 $k 无关，只需算一次。
        $slist = [];
        foreach ($ay as $ks => $vs) {
            $slist[$ks] = $vs[$s] ?? null;
        }
        $key = array_values(array_unique(array_filter($slist)));

        $array = [];
        if (isset($key)) {


            // 原实现逐个 find() 取名（品牌/供应商各数百次查询，N+1），改为一次 IN 批量取回。
            if ($name == 2) {
                foreach ($key as $k => $v) {
                    $sh = $this->findById($v);
                    $array[$k]['id'] = $v;
                    $array[$k]['name'] = $sh['name'];
                }
            } elseif ($name == 1) {
                $names = [];
                foreach ($goodsBrandsModel->where('id', 'IN', $key)->select() as $row) {
                    $names[$row['id']] = $row['name'] . '/' . $row['enname'];
                }
                foreach ($key as $k => $v) {
                    $array[$k]['id'] = $v;
                    $array[$k]['name'] = $names[$v] ?? '';
                }
            } else {
                $names = [];
                foreach ($goodsBrandsModel->where('id', 'IN', $key)->select() as $row) {
                    $names[$row['id']] = $row['name'];
                }
                foreach ($key as $k => $v) {
                    $array[$k]['id'] = $v;
                    $array[$k]['name'] = $names[$v] ?? '';
                }
            }
        }

        return $array;
    }

    public function findById($id)
    {
        $result = array_filter($this->shudi, function ($item) use ($id) {
            return $item['id'] == $id;
        });

        return !empty($result) ? reset($result) : null;
    }

    public function clist($arrlist, $tpl, $rule, $goods,$cid)
    {

        $clist = [];
        $processedValues = []; // 用于记录已经处理过的属性值

        // 原实现按商品逐条查询 sp_goods_rule_selected（N+1，大分类下上万次查询），
        // 改为按 goods_id 批量 IN 查询后用 PHP 汇总，结果一致。
        $gids = [];
        foreach ($goods as $v) {
            $gid = $v['goods_id'] ?? ($v['id'] ?? null);
            if (!empty($gid)) {
                $gids[] = $gid;
            }
        }
        if (empty($gids)) {
            return $clist;
        }
        $titleCache = [];
        // item_id => arrlist 中的位置（哈希 O(1)，替代逐行 array_search 的 O(n)）
        $keyMap = array_flip(array_column($arrlist, 'id'));
        // 只需「筛选结果中出现过的 规格项/规格值」集合，用 DISTINCT 聚合一次即可，
        // 原实现把每件商品的每条规格行都取回 PHP 遍历，大分类下数十万行导致 10s+。
        foreach (array_chunk($gids, 2000) as $chunk) {
            $canshu = $rule->where('goods_id', 'IN', $chunk)->where('category_id', $cid)
                ->distinct(true)
                ->field('item_id,val_id,val_name')->select()->toArray();
            foreach ($canshu as $ks => $vs) {
                $key = $keyMap[$vs['item_id']] ?? false;
                if ($key === false) {
                    continue;
                }
                if (!isset($titleCache[$vs['item_id']])) {
                    $titleCache[$vs['item_id']] = $tpl->where('id', $vs['item_id'])->value('title');
                }
                $clist[$key]['id'] = $vs['item_id'];
                $clist[$key]['title'] = $titleCache[$vs['item_id']];

                // 检查是否已经添加过这个属性值
                $valueKey = $vs['item_id'] . '_' . $vs['val_id'];
                if (!isset($processedValues[$valueKey])) {
                    $clist[$key]['values'][] = [
                        'id' => $vs['val_id'],
                        'value' => $vs['val_name']
                    ];
                    $processedValues[$valueKey] = true;
                }
            }
        }

        asort($clist);


        return $clist;
    }

    function getAgroup()
    {

        $uid = session('home_user_id');
        $user = new UserService();
        if ($uid > 0) {
            $userinfo = $user->getUserInfo($uid)['data']['userInfo'];
            $gid = $userinfo['group_id'];
        } else {
            $gid = 0;
        }
        return $gid;

    }

    /**
     * 全部产品页首屏：只取筛选面板数据（品牌/供应商/规格 facets/产地），不含商品列表。
     * 新前台 /cate/0 的商品列表由前端单独请求 /api/webCate/goods，首屏接口对列表数据不消费；
     * 原 getCateGoods(0,..) 会白跑一次「14 万行按盖楼码物化分组 + 全表 count」的大查询
     * （冷缓存实测 ~9s），本方法与 getCateGoods 的面板部分同构，专供 WebCate::index id=0 使用。
     * @param int $cateId 分类 id（0=全部产品）
     * @return array dataReturn 结构
     */
    public function getCatePanel($cateId): array
    {
        $goodsModel = new Goods();
        // 可领优惠券：与 getCateGoods 同口径，失败时静默降级为空
        $cou = ['data' => []];
        try {
            $coupon = new CouponService();
            $cou = $coupon->getCanReceiveList(['coupon_type' => 1]);
        } catch (\Throwable $e) {
            $cou = ['data' => []];
        }
        // 面板基础数据（panelBase 内部有 1h 版本缓存）
        $panel = $this->panelBase((int) $cateId, $goodsModel, null);
        return dataReturn(0, 'success', [
            'arrlist' => $panel['arrlist'],
            'gblist' => $panel['gblist'],
            'gslist' => $panel['gslist'],
            'cou' => $cou['data'],
            'shudi' => $panel['shudi'],
            'group_id' => $this->getAgroup(),
        ]);
    }

    public function getCateGoods($cateId, $limit, $orderBy, $search, $whe, $zhedie,$is_v=0)
    {


        $cateModel = new GoodsCate();
        $goodsModel = new Goods();
        $where[] = ['goods.is_del', '=', 2];
        $where[] = ['goods.is_show', '=', 1];
        $where[] = ['goods.is_open', '=', 0];
        if ($whe) {
            // 直接合并：$whe 可能是 ['goods.brand_id'=>331] 这种「字段=>值」结构，
            // 若用 $where[] = $whe 会多包一层，TP6 解析成 (field, op) 报「查询表达式错误」。
            $where = array_merge($where, $whe);
        }


        if ($search) {
            $where[] = ['goods.id', 'in', $search];
        }


        if ($cateId == 0) {   //全部产品

            // 非合并态不要 GROUP BY：goods 是单表无 join，id 天然唯一；
            // 带上 GROUP BY goods.id 会让 paginate 的 count 变成
            //   SELECT COUNT(*) FROM ( SELECT goods.* ... GROUP BY goods.id ) t
            // 16 万行被物化，实测 13.75s，这就是 /cate/0 首屏 14s 的直接原因。
            // 只有 merge=1（按盖楼码合并）才需要分组。
            $query = $goodsModel->alias('goods')
                // ->join([$gooosRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id')
                ->field('goods.*, goods.id as goods_id')
                // 不再写 JSON_LENGTH(cate_ids)>0：该条件无法走索引，paginate 的 count 在 14 万行上
                // 要 0.6s+；实测可见商品（is_show=1 且 is_del=2 且 is_open=0）中无任何分类的为 0 行，
                // 删掉后结果集完全一致（2026-11-14 校验 141,153=141,153）
                ->where($where)
                ->whereRaw(hiddenCateWhereSql('goods'))
                ->order($orderBy);
            // 合并态：全部产品页也按盖楼码分组，total / 页数都按组数算
            if ($zhedie == 1) {
                $query->group($this->glmGroupKey());
            }
            $goodslist = $query->paginate([
                'list_rows' => $limit,
            ]);

        } else {

            if ($zhedie == 1) {
                
              
               if($is_v == 1){ //综合排序
                    $orderBy ='composite_score desc';

                    $goodslist = $goodsModel->field($this->anyGoodsFields() . ',(ANY_VALUE(goods.sales) * 0.3 + ANY_VALUE(goods.views) * 0.2 + ANY_VALUE(goods.is_wholesale) * 100 + ANY_VALUE(goods.stock) * 0.1) as composite_score')->alias('goods')
                        //  ->join([$gooosRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id')
                        ->where(function ($q) use ($cateId) {
                            $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                        })
                        ->where($where)
                        ->whereRaw(hiddenCateWhereSql('goods'))
                        ->order($orderBy)
                            ->group($this->glmGroupKey())
                        ->paginate([
                            'list_rows' => $limit,
                            'query' => [
                                'id' => $cateId
                            ],

                        ]);

 

                }else{
                     $goodslist = $goodsModel->alias('goods')
                    ->field($this->anyGoodsFields())
                    ->where(function ($q) use ($cateId) {
                        $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                    })
                    ->where($where)
                    ->whereRaw(hiddenCateWhereSql('goods'))
                    ->order($this->anyValueOrder($orderBy))
                    ->group($this->glmGroupKey())
                    ->paginate([
                        'list_rows' => $limit,
                        'query' => [
                            'id' => $cateId
                        ],

                    ]);
                


                }   
 
                
                
            } else {

                if($is_v == 1){ //综合排序
                    $orderBy ='goods.composite_score desc';

                    $goodslist = $goodsModel->field('goods.*')->alias('goods')
                        //  ->join([$gooosRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id')
                        ->where(function ($q) use ($cateId) {
                            $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                        })
                        ->where($where)
                        ->whereRaw(hiddenCateWhereSql('goods'))
                        ->order($orderBy)
                        ->paginate([
                            'list_rows' => $limit,
                            'query' => [
                                'id' => $cateId
                            ],

                        ]);




                }else{
                    $goodslist = $goodsModel->alias('goods')
                        //  ->join([$gooosRuleModel->getTable() => 'rule'], 'goods.id=rule.goods_id')
                        ->where(function ($q) use ($cateId) {
                            $q->whereRaw(cateMemberWhere($cateId, 'goods'));
                        })
                        ->where($where)
                        ->whereRaw(hiddenCateWhereSql('goods'))
                        ->order($orderBy)
                        ->paginate([
                            'list_rows' => $limit,
                            'query' => [
                                'id' => $cateId
                            ],

                        ]);


                }



            }

        }

        // ============ 在这里添加产品复制逻辑 ============
        // 从配置获取复制数量

        // ============ 添加结束 ============


        $cou = ['data' => []];
        try {
            $coupon = new CouponService();
            $couay['coupon_type'] = 1;
            $cou = $coupon->getCanReceiveList($couay);
        } catch (\Throwable $e) {
            $cou = ['data' => []];
        }


        $goodslist = $this->forDate($goodslist);

        // 面板基础数据按分类缓存（勿再逐个重扫分类）
        $panel = $this->panelBase($cateId, $goodsModel, null);
        $gslist = $panel['gslist'];
        $gblist = $panel['gblist'];
        $shudi = $panel['shudi'];
        $alist = $panel['arrlist'];

        if ($goodslist) {
            return dataReturn(0, 'success', [
                'list' => $goodslist,
                'arrlist' => $alist,
                'gblist' => $gblist,
                'gslist' => $gslist,
                'cou' => $cou['data'],
                'shudi' => $shudi,
                'group_id' => $this->getAgroup()

            ]);
        }


    }



    /**
     * 获取分类下所有真实产品（不分页）
     */
    public function getAllRealProductsByCate($cateId, $whe = [], $orderBy = 'goods.id asc')
    {
        // 生成缓存键
        $cacheKey = 'cate_real_products_' . $cateId . '_' . md5(json_encode($whe) . $orderBy) . '_' . goods_viewer_cache_tag();

        // 尝试从缓存获取
        $cacheData = cache($cacheKey);
        if ($cacheData) {
            return $cacheData;
        }

        $goodsModel = new Goods();

        $where = [
            ['goods.is_del', '=', 2],
            ['goods.is_show', '=', 1],
            ['goods.is_open', '=', 0]
        ];

        if ($whe) {
            $where = array_merge($where, $whe);
        }

        // 查询所有真实产品
        $goodslist = $goodsModel->alias('goods')
            ->where(function ($q) use ($cateId) {
                $q->whereRaw(cateMemberWhere($cateId, 'goods'));
            })
            ->where($where)
            ->order($orderBy)
            ->select()->toArray();

        $result = $this->forDate($goodslist);

        // 缓存1小时
        cache($cacheKey, $result, 3600);

        return $result;
    }



    function getPosteCate()
    {
        $cateModel = new GoodsCate();
        // 同 buildOneCateList：分类总数 1,727，默认 500 会截断新加的一级/二级
        $alllist = $cateModel->getAllList([
            'status' => 1,
        ], 'id,name,pid,amount', 'sort asc, id asc', 5000)['data'];

        $cclist = $alllist->toArray();
        $blist = $this->buildCategoryTree($cclist, 0);


        return $blist;
    }

    function getPosteSeller()
    {
        $cateModel = new Seller();
        $alllist = $cateModel->getAllList([
            'status' => 1,
            'is_xn'=>0
        ], 'id,name', 'id asc',10000)['data'];

        $blist = $alllist->toArray();


        return $blist;
    }

    function getProductsBySeller($sellerId, $page = 1, $limit = 10)
    {
        $goodsModel = new Goods();
        $query = $goodsModel->field('id,name,slider_image,logoimg,sku,price,bzs,bzdw,glm,cate_id,cate_pid')
            ->where(['seller_id' => $sellerId, 'status' => 2])
            ->order('id desc');
        if ($limit > 0) {
            $query->page($page, $limit);
        }
        $result = ['data' => $query->select()->toArray()];

        foreach ($result['data'] as $key => $vo) {

            $result['data'][$key]['image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image'], false);
        }
        return $result;
    }

    /**
     * 海报页取数：商品分类 ∩ 供应商，数据库侧分页。
     * 两个条件都可为空（都为空则不返回），顶级分类靠 cate_pid 条件覆盖整棵子树。
     */
    function getProductList($cateId = 0, $sellerId = 0, $limit = 48, $page = 1, $type = 0)
    {
        $cateId = (int) $cateId;
        $sellerId = (int) $sellerId;
        if ($cateId <= 0 && $sellerId <= 0) {
            return [];
        }
        $goodsModel = new Goods();
        $cateModel = new GoodsCate();

        if ($type == 1) {  // 叠层：按 glm 去重
            $query = $goodsModel->field('ANY_VALUE(goods.id) as id,ANY_VALUE(goods.name) as name,ANY_VALUE(goods.sku) as sku,ANY_VALUE(goods.slider_image) as slider_image,ANY_VALUE(goods.logoimg) as logoimg,ANY_VALUE(goods.bzs) as bzs,ANY_VALUE(goods.bzdw) as bzdw,ANY_VALUE(goods.price) as price,ANY_VALUE(goods.glm) as glm,ANY_VALUE(goods.cate_id) as cate_id,ANY_VALUE(c.name) as cate_name')
                ->alias('goods')
                ->join([$cateModel->getTable() => 'c'], 'c.id = goods.cate_id', 'LEFT')
                ->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1, 'goods.is_open' => 0])
                ->group('goods.glm')
                ->order('goods.glm asc');
        } else {
            $query = $goodsModel->field('goods.id,goods.name,goods.sku,goods.slider_image,goods.logoimg,goods.bzs,goods.bzdw,goods.price,goods.glm,goods.cate_id,c.name as cate_name')
                ->alias('goods')
                ->join([$cateModel->getTable() => 'c'], 'c.id = goods.cate_id', 'LEFT')
                ->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1, 'goods.is_open' => 0])
                ->order('goods.cate_id asc,goods.glm asc');
        }
        if ($cateId > 0) {
            $query->whereRaw(cateMemberWhere($cateId, 'goods'));
        }
        if ($sellerId > 0) {
            $query->where('goods.seller_id', $sellerId);
        }
        if ($limit > 0) {
            $query->page($page, $limit);
        }
        $products = $query->select()->toArray();

        foreach ($products as $key => $vo) {
            // goods_unwatermark_url：把水印缓存地址还原成原图；海报是发给客户的营销物料，必须用无水印原图（幂等，非水印地址原样返回）
            $products[$key]['image'] = goods_unwatermark_url(goods_display_img($vo['logoimg'] ?? '', $vo['slider_image'], false));
        }
        return $products;
    }

    /**
     * 当前筛选（分类 ∩ 供应商）下的商品总数
     */
    function getProductListCount($cateId = 0, $sellerId = 0)
    {
        $cateId = (int) $cateId;
        $sellerId = (int) $sellerId;
        if ($cateId <= 0 && $sellerId <= 0) {
            return 0;
        }
        $goodsModel = new Goods();
        $query = $goodsModel->alias('goods')
            ->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1, 'goods.is_open' => 0]);
        if ($cateId > 0) {
            $query->whereRaw(cateMemberWhere($cateId, 'goods'));
        }
        if ($sellerId > 0) {
            $query->where('goods.seller_id', $sellerId);
        }
        return (int) $query->count();
    }


// 服务层
    function getProduct($cateId, $limit, $type = 0, $page = 1)
    {

        $goodsModel = new Goods();
        $cateModel = new GoodsCate();


        // 获取当前分类信息
        $currentCate = $cateModel->where('id', $cateId)->find();
        $result = [];

        // 判断是否是父分类
        if ($currentCate['pid'] == 0) {
            // 顶级分类：cate_pid = 该分类即覆盖整棵子树，直接 SQL 分页 + LEFT JOIN 分类表取子类名。
            // 旧写法会把整树商品（连接器 10 万条）全读进内存再切片，必然 503，这里改为数据库侧分页。
            if ($type == 1) {  // 叠层：按 glm 去重
                $query = $goodsModel->field('ANY_VALUE(goods.id) as id,ANY_VALUE(goods.name) as name,ANY_VALUE(goods.sku) as sku,ANY_VALUE(goods.slider_image) as slider_image,ANY_VALUE(goods.logoimg) as logoimg,ANY_VALUE(goods.bzs) as bzs,ANY_VALUE(goods.bzdw) as bzdw,ANY_VALUE(goods.price) as price,ANY_VALUE(goods.glm) as glm,ANY_VALUE(goods.cate_id) as cate_id,ANY_VALUE(c.name) as cate_name')
                    ->alias('goods')
                    ->join([$cateModel->getTable() => 'c'], 'c.id = goods.cate_id', 'LEFT')
                    ->where(function ($q) use ($cateId) { $q->whereRaw(cateMemberWhere($cateId, 'goods')); })
                    ->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1, 'goods.is_open' => 0])
                    ->group('goods.glm')
                    ->order('goods.glm asc');
            } else {
                $query = $goodsModel->field('goods.id,goods.name,goods.sku,goods.slider_image,goods.logoimg,goods.bzs,goods.bzdw,goods.price,goods.glm,goods.cate_id,c.name as cate_name')
                    ->alias('goods')
                    ->join([$cateModel->getTable() => 'c'], 'c.id = goods.cate_id', 'LEFT')
                    ->where(function ($q) use ($cateId) { $q->whereRaw(cateMemberWhere($cateId, 'goods')); })
                    ->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1, 'goods.is_open' => 0])
                    ->order('goods.cate_id asc,goods.glm asc');
            }
            if ($limit > 0) {
                $query->page($page, $limit);
            }
            $products = $query->select()->toArray();

            foreach ($products as $key => $vo) {
                $products[$key]['image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image'], false);
                // 分类表里查不到所属子类时回落到本大类名，避免海报分组出现空标题
                $products[$key]['cate_name'] = !empty($vo['cate_name']) ? $vo['cate_name'] : $currentCate['name'];
                $products[$key]['cate_id'] = !empty($vo['cate_id']) ? $vo['cate_id'] : $currentCate['id'];
            }

            return $products;
        } else {
            // 子分类直接获取产品
            if($type == 1) {  // 叠层
                $query = $goodsModel->field('ANY_VALUE(goods.id) as id,ANY_VALUE(goods.name) as name,ANY_VALUE(goods.sku) as sku,ANY_VALUE(goods.slider_image) as slider_image,ANY_VALUE(goods.logoimg) as logoimg,ANY_VALUE(goods.bzs) as bzs,ANY_VALUE(goods.bzdw) as bzdw,ANY_VALUE(goods.price) as price,ANY_VALUE(goods.glm) as glm')
                    ->alias('goods')
                    ->where(function ($q) use ($cateId) { $q->whereRaw(cateMemberWhere($cateId, 'goods')); })->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1,'goods.is_open'=>0])
                    ->order('goods.glm asc')
                    ->group('goods.glm');
            }else{
                $query = $goodsModel->field('goods.id,goods.name,goods.sku,goods.slider_image,goods.logoimg,goods.bzs,goods.bzdw,goods.price,goods.glm')
                    ->alias('goods')
                    ->where(function ($q) use ($cateId) { $q->whereRaw(cateMemberWhere($cateId, 'goods')); })->where(['goods.status' => 2, 'goods.is_del' => 2, 'goods.is_show' => 1,'goods.is_open'=>0])
                    ->order('goods.glm asc');
            }
            if ($limit > 0) {
                $query->page($page, $limit);
            }
            $products = $query->select()->toArray();


            foreach ($products as $key => $vo) {
                $products[$key]['image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image'], false);
                $products[$key]['cate_name'] = $currentCate['name'];
                $products[$key]['cate_id'] = $currentCate['id'];
            }

            return $products;
        }
    }

    /**
     * 获取用户保存的海报产品列表
     */
    public function getPosterList()
    {
        $uid = session('home_user_id');
        if (!$uid) {
            return [];
        }

        $list = Db::name('saved_products')
            ->where('uid', $uid)
            ->order('create_time', 'desc')
            ->select()
            ->toArray();


        // 解析产品JSON数据
        foreach ($list as &$item) {

            if ($item['product_data']) {
                $item['product_data'] = json_decode($item['product_data'], true);
                $item['id'] = $item['product_data']['id'];
                $item['name'] = $item['product_data']['name'];
                $item['sku'] = $item['product_data']['sku'];
                // goods_unwatermark_url：历史保存的产品 JSON 里存的是水印地址，读出时还原成原图
                $item['image'] = goods_unwatermark_url((string)($item['product_data']['image'] ?? ''));
                $item['price'] = $item['product_data']['price']??0;


            }
        }

        return $list;
    }

    /**
     * 清空用户保存的所有海报产品
     */
    public function clearAll()
    {
        $uid = session('home_user_id');
        if (!$uid) {
            return false;
        }

        return Db::name('saved_products')
            ->where('uid', $uid)
            ->delete();
    }

    /**
     * 添加产品到海报
     * @param int $productId 产品ID
     * @param int $uid 用户ID
     */
    public function addProduct($productId, $uid)
    {
        // 1. 先获取产品完整信息
        // cate_id/cate_name/glm/bzs/bzdw：海报页要按分类分组、显示型号与包装，
        // 只存 id/name/sku/price 的话，卡片「加入海报」进来的商品在 /poster 里会缺这些
        $product = Db::name('goods')
            ->where('id', $productId)
            ->field('id,name,sku,slider_image,logoimg,price,listprice,cate_id,glm,bzs,bzdw')
            ->find();

        if (!$product) {
            return false;
        }
        $product['cate_name'] = (string) (Db::name('goods_cate')->where('id', intval($product['cate_id'] ?? 0))->value('name') ?: '');

        if (is_string($product['listprice'])) {
            $listprice = json_decode($product['listprice'], true);
        } else {
            $listprice = $product['listprice']; // It's already an array
        }


        $listp = [];
        $xprice = 0;
        if (isset($listprice)) {
            foreach ($listprice as $ks => $vs) {

                if ($vs['price'] > 0) {
                    $listp[$ks] = $vs;
                    $xprice =    $vs['price'];
                }

            }


        }

        $nplist =   $listp?$listp: dataPrice($product);



        $base =  getConfByType('base');


        if( $xprice>0 ){
            $product['price'] =  $xprice ?? 0;
        }else{
            $product['price'] = rtrim(sprintf("%.3f", $product['price'] * $base['price10000']),'0.') ?? 0;
        }




        // 处理产品图片
        $product['image'] = goods_display_img($product['logoimg'] ?? '', $product['slider_image'], false);
        unset($product['slider_image']);

        // 2. 检查是否已存在
        $exists = Db::name('saved_products')
            ->where([
                'uid' => $uid,
                'product_id' => $productId
            ])
            ->count();

        if ($exists) {
            return false; // 已存在也算成功
        }

        // 3. 保存到数据库
        $data = [
            'uid' => $uid,
            'product_id' => $productId,
            'product_data' => json_encode($product),
            'create_time' => date('Y-m-d H:i:s')
        ];

        return Db::name('saved_products')->insert($data);
    }


    public function addProducts($productId, $uid)
    {
        foreach ($productId as $v) {


            // 1. 先获取产品完整信息
            $product = Db::name('goods')
                ->where('id', $v)
                ->field('id,name,sku,slider_image,logoimg')
                ->find();

            if ($product) {


                // 处理产品图片
                $product['image'] = goods_display_img($product['logoimg'] ?? '', $product['slider_image'], false);
                unset($product['slider_image']);

                // 2. 检查是否已存在
                $exists = Db::name('saved_products')
                    ->where([
                        'uid' => $uid,
                        'product_id' => $v
                    ])
                    ->count();

                if (!$exists) {


                    // 3. 保存到数据库
                    $data = [
                        'uid' => $uid,
                        'product_id' => $v,
                        'product_data' => json_encode($product),
                        'create_time' => date('Y-m-d H:i:s')
                    ];

                    Db::name('saved_products')->insert($data);
                }
            }
        }
        return true;
    }


    public function getPromotion()
    {
        $param['limit'] =60;
        $goodsCateModel = new GoodsCate();




        // 2. 批量查询分类信息


        $discountCateRows = Db::name('goods')->where('is_discount', 1)
            ->field('cate_id,cate_pid')->group('id')->select()->toArray();
        $allGoodsCateIds = [];
        foreach ($discountCateRows as $__r) {
            if (!empty($__r['cate_id'])) {
                $allGoodsCateIds[] = (int) $__r['cate_id'];
            }
            if (!empty($__r['cate_pid'])) {
                $allGoodsCateIds[] = (int) $__r['cate_pid'];
            }
        }
        $allGoodsCateIds = array_values(array_unique($allGoodsCateIds));


        // 获取完整分类树所需的所有分类（包含父级）
        $fullCateIds = [];
        if (!empty($allGoodsCateIds)) {
            foreach ($allGoodsCateIds as $cateId) {
                // 获取当前分类的所有父级ID
                $parentIds = $this->getParentIds($cateId, $goodsCateModel);
                $fullCateIds = array_merge($fullCateIds, $parentIds, [$cateId]);
            }
            $fullCateIds = array_unique($fullCateIds);
        }

        // 查询完整分类数据
        $fullCates = [];
        if (!empty($fullCateIds)) {
            $fullCates = $goodsCateModel
                ->where('id', 'in', $fullCateIds)

                ->field('id,name,pid')
                ->order('id desc')
                ->select()
                ->toArray();
        }

        // ================ 修正分类数量统计 ================
        // 统计所有分类的商品数量（不受筛选影响）
        $cateCountMap = [];
        $countRows = Db::query(
            "SELECT jt.cid AS cate_id, COUNT(DISTINCT g.id) AS cnt
             FROM sp_goods g, JSON_TABLE(g.cate_ids, '\$[*]' COLUMNS(cid INT PATH '\$')) jt
             WHERE g.is_discount = 1
             GROUP BY jt.cid"
        );
        foreach ($countRows as $__r) {
            $cateCountMap[(int) $__r['cate_id']] = (int) $__r['cnt'];
        }


        // 构建完整分类树（带数量）
        foreach ($fullCates as &$cate) {
            $cate['count'] = $cateCountMap[$cate['id']] ?? 0;
        }

        // ================ 构建分类树 ================
        $currentCateId = $param['cid'] ?? 0;
        $cates = $this->buildTree($fullCates, 0, $currentCateId, $goodsCateModel);




        $info['goods_list'] =(new Goods())->where('is_discount',1)->limit(20)->select()->each(function ($item) {
            $item->slider_image = goods_display_img($item->logoimg ?? '', $item->slider_image);
        });;
        $info['cate_list'] = $cates;



        return dataReturn(0, 'success', compact('info'));


    }

    // 新增：获取所有子分类ID（包含自身）
    private function getAllChildIds($cateId, $cateModel)
    {
        $allIds = [$cateId];
        $children = $cateModel->where('pid', $cateId)->column('id');
        foreach ($children as $childId) {
            $allIds = array_merge($allIds, $this->getAllChildIds($childId, $cateModel));
        }
        return array_unique($allIds);
    }

    // 新增：获取分类路径
    private function getCatePath($cateId, $cateModel)
    {
        $path = [];
        while ($cateId > 0) {
            $cate = $cateModel->find($cateId);
            if (!$cate) break;

            array_unshift($path, [
                'id' => $cate->id,
                'name' => $cate->name
            ]);
            $cateId = $cate->pid;
        }
        return $path;
    }


    /**
     * 获取前台显示的广告（主站调用）
     */
    public function getFrontAdvList(array $param = []): array
    {
        try {
            $currentTime = date('Y-m-d H:i:s');
            $where = [
                ['status', '=', 1], // 只获取审核通过的广告
            ];




            // 添加时间条件：要么没有设置时间限制，要么在当前有效期内
            $where[] = function ($query) use ($currentTime) {
                $query->whereOr([
                    ['ktime', '=', null],
                    ['ktime', '<=', $currentTime]
                ]);
            };

            $where[] = function ($query) use ($currentTime) {
                $query->whereOr([
                    ['dtime', '=', null],
                    ['dtime', '>=', $currentTime]
                ]);
            };

            // 分类筛选
            if (!empty($param['cate_id'])) {
                $where[] = ['cate_id', '=', $param['cate_id']];
            }

            // 尺寸筛选
            if (!empty($param['size'])) {
                $where[] = ['size', '=', $param['size']];
            }

            // 搜索标题
            if (!empty($param['keyword'])) {
                $where[] = ['name', 'like', '%' . $param['keyword'] . '%'];
            }

            // 分页参数
            $page = $param['page'] ?? 1;
            $limit = $param['limit'] ?? 20;
            $offset = ($page - 1) * $limit;

            // 排序参数
            $order = $param['order'] ?? 'sort desc, id desc';
            $adv = new WebsiteHot();
            // 获取列表数据
            $list = $adv
                ->where($where)
                ->order($order)
                ->limit($offset, $limit)
                ->field('id,name,desction,pic_url,size,cate_id,tag,target_url,create_time,click_count')
                ->select()
                ->toArray();

            // 获取总数
            $total = $adv->where($where)->count();

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => $list,
                'total' => $total,
                'current_page' => (int)$page,
                'total_page' => ceil($total / $limit)
            ];

        } catch (\Exception $e) {
            return [
                'code' => -1,
                'msg' => '获取失败: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }



    /**
     * 获取广告统计信息
     */
    public function getAdvStats(): array
    {
        $adv = new WebsiteHot();
        try {
            // 获取各类广告数量
            $stats = $adv
                ->field("
                COUNT(*) as total,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected,
                AVG(click_count) as avg_clicks
            ")
                ->find();

            // 获取热门广告（点击量前5）
            $hotAds = $adv
                ->where('status', 1)
                ->order('click_count desc')
                ->limit(5)
                ->field('id,name,click_count,pic_url')
                ->select()
                ->toArray();

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'stats' => $stats ?: [],
                    'hot_ads' => $hotAds
                ]
            ];

        } catch (\Exception $e) {
            return [
                'code' => -1,
                'msg' => '获取统计失败: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
    public function removeProduct($param){
        $id = $param['id'];
        $uid = session('home_user_id');
        if (!$uid) {
            return false;
        }

        return Db::name('saved_products')
            ->where(['uid'=>$uid,'product_id'=>$id])
            ->delete();

    }


}