<?php
// +----------------------------------------------------------------------
// | 求购需求服务（供应求购）
// | 文档：docs/prd/二手市场-PRD.md 第 4 章
// | 要点：公开侧字段白名单（联系方式永不 JOIN）、状态机、筛选、操作日志。
// +----------------------------------------------------------------------
namespace app\common\service;

use app\common\model\goods\GoodsCate;
use app\common\model\system\Purchase;
use think\facade\Db;
use think\facade\Log;

class PurchaseService
{
    /** 状态常量 */
    const ST_WAIT = 0;      // 待审/历史隐藏
    const ST_OPEN = 1;      // 开放
    const ST_DONE = 2;      // 已成交（沿用旧值）
    const ST_REJECT = 3;    // 审核拒绝（沿用旧值）
    const ST_CLOSED = 4;    // 已关闭
    const ST_OFF = 5;       // 违规下架（管理员）
    const ST_RECYCLE = 9;   // 回收站

    /** 可被发布者编辑的状态：历史待审/拒绝编辑后转在售 */
    const EDITABLE_STATUS = [0, 1, 3, 4];

    /** 公开详情字段白名单 */
    const PUBLIC_FIELDS = [
        'id', 'title', 'product_name', 'cate_id', 'brand', 'model',
        'condition_require', 'qty', 'budget_min', 'budget_max',
        'creat_time', 'up_time', 'status',
    ];

    /** 卡片字段白名单 */
    const CARD_FIELDS = ['title', 'category', 'brand_model', 'condition', 'qty', 'budget', 'desc', 'image', 'publish_time', 'status'];
    const CARD_DEFAULT = ['image', 'title', 'category', 'brand_model', 'qty', 'budget', 'publish_time'];

    /* =====================================================================
     * 保存 / 编辑
     * ===================================================================*/

    /**
     * 新建或编辑（统一入口）。
     *
     * @param array $param
     * @param int $uid 登录用户（不等同于请求体里的 uid）
     * @param bool $isAdmin
     * @return array
     */
    public function save(array $param, int $uid, bool $isAdmin = false): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }

        $id = intval($param['id'] ?? 0);
        $title = trim((string) ($param['title'] ?? ''));
        $productList = $this->normalizeProducts($param);
        $first = $productList[0] ?? [];

        $productName = trim((string) ($param['product_name'] ?? ($first['productname'] ?? '')));
        $cateId = intval($param['cate_id'] ?? ($first['cid'] ?? 0));
        $brand = trim((string) ($param['brand'] ?? ($first['brand'] ?? '')));
        $model = trim((string) ($param['model'] ?? ($first['model'] ?? '')));
        $condition = intval($param['condition_require'] ?? $param['condition'] ?? 3);
        $qty = intval($param['qty'] ?? ($first['buynum'] ?? 0));
        $unit = trim((string) ($param['unit'] ?? '个'));
        $budgetMin = $this->toDecimal($param['budget_min'] ?? null);
        $budgetMax = $this->toDecimal($param['budget_max'] ?? null);
        // 富文本先做标签白名单过滤，再按纯文本长度校验，避免 HTML 标签占掉 2000 字额度
        $note = $this->sanitizeRichText((string) ($param['note'] ?? ($param['content'] ?? '')));
        if (mb_strlen(strip_tags($note), 'UTF-8') > 2000) {
            return dataReturn(1001, '补充说明不能超过 2000 字');
        }
        $name = trim((string) ($param['name'] ?? ''));
        // 性别与发票类型来自发布表单，旧客户端不传时保持 0（未选择 / 不需要发票）
        $sex = intval($param['sex'] ?? 0);
        if (!in_array($sex, [0, 1, 2], true)) {
            $sex = 0;
        }
        $fapiao = intval($param['fapiao'] ?? 0);
        if (!in_array($fapiao, [0, 1, 2], true)) {
            $fapiao = 0;
        }
        // 采购类型 0=全新 1=二手或回收；老客户端不传时沿用成色推导
        $type = intval($param['type'] ?? ($condition === 2 ? 1 : 0));
        if (!in_array($type, [0, 1], true)) {
            $type = 0;
        }
        $imgs = $param['pics'] ?? ($param['imgs'] ?? []);
        $market = new MarketService();
        $techFiles = $market->normalizeTechFiles($param['tech_files'] ?? []);
        // ---------- 多料号明细 ----------
        // normalizeItems：解析前端提交的 items 数组；旧客户端没传 items 时返回空数组，由下面回落到单条字段
        $items = $this->normalizeItems($param);
        if (isset($items['__error'])) {
            return dataReturn(1001, $items['__error']);
        }
        if ($items) {
            // 汇总列 model/qty/brand 只写第一条，保证旧模板、首页采购块、分类页、后台列表读汇总列的地方不破
            $model = $items[0]['model'];
            $qty = $items[0]['qty'];
            if ($items[0]['brand'] !== '') {
                $brand = $items[0]['brand'];
            }
            if ($title === '') {
                $title = $this->buildItemsTitle($items);
            }
        }
        // ---------- 校验 ----------
        $len = function ($s) {
            return mb_strlen(trim((string) $s), 'UTF-8');
        };
        if ($len($title) < 2 || $len($title) > 80) {
            return dataReturn(1001, '需求标题需 2–80 字');
        }
        if ($len($productName) < 2 || $len($productName) > 100) {
            return dataReturn(1001, '商品名称需 2–100 字');
        }
        // 所属行业字段已从发布页去掉：未提交分类时按商品名匹配一个末级分类，匹配不到就用 0（未分类），不阻断发布
        if ($cateId <= 0) {
            $cateId = intval(Db::name('goods_cate')->where('name', $productName)->order('id desc')->value('id') ?? 0);
        }
        if ($cateId > 0 && !Db::name('goods_cate')->where('id', $cateId)->count()) {
            $cateId = 0;
        }
        if (!in_array($condition, [1, 2, 3], true)) {
            $condition = 3;
        }
        // 数量留空表示面议，存 0；有数量时仍限制 1–999999999
        if ($qty < 0 || $qty > 999999999) {
            return dataReturn(1001, '需求数量超出范围');
        }
        if (!in_array($unit, MarketService::UNITS, true)) {
            return dataReturn(1001, '数量单位不合法');
        }
        if ($budgetMin !== null && $budgetMin < 0) {
            return dataReturn(1001, '预算不能为负数');
        }
        if ($budgetMax !== null && $budgetMax < 0) {
            return dataReturn(1001, '预算不能为负数');
        }
        if ($budgetMin !== null && $budgetMax !== null && $budgetMin > $budgetMax) {
            return dataReturn(1001, '预算下限不能大于上限');
        }
        if ($len($note) > 2000) {
            return dataReturn(1001, '需求描述不能超过 2000 字');
        }
        if ($len($brand) > 50) {
            return dataReturn(1001, '品牌不能超过 50 字');
        }
        if ($len($model) > 100) {
            return dataReturn(1001, '型号不能超过 100 字');
        }
        if ($len($name) < 1 || $len($name) > 20) {
            return dataReturn(1001, '请填写 1–20 字的联系人姓名');
        }
        if (is_string($imgs)) {
            $decoded = json_decode($imgs, true);
            $imgs = is_array($decoded) ? $decoded : array_filter(explode(',', $imgs));
        }
        if (!is_array($imgs)) {
            $imgs = [];
        }
        $imgs = array_values(array_filter(array_map('trim', $imgs)));
        if (count($imgs) > 6) {
            return dataReturn(1001, '参考图片最多 6 张');
        }
        if (count($techFiles) > 5) {
            return dataReturn(1006, '技术资料最多 5 个');
        }
        foreach ($techFiles as $f) {
            if (strtolower(pathinfo(parse_url($f['url'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION)) !== 'pdf') {
                return dataReturn(1006, '技术资料仅支持 PDF');
            }
        }

        $market = $market ?? new MarketService();
        $contacts = $market->normalizeContacts($param, $id > 0);
        if (is_array($contacts) && isset($contacts['__error'])) {
            return dataReturn(1001, $contacts['__error']);
        }
        $syncContacts = true;
        if (!$contacts && $id > 0) {
            // 旧客户端编辑未提交 contacts：保留原联系方式
            $syncContacts = false;
        } elseif (!$contacts) {
            return dataReturn(1004, '请至少填写一种联系方式');
        } else {
            $hasPublic = false;
            foreach ($contacts as $c) {
                if (intval($c['is_public']) === 1 && trim((string) $c['value']) !== '') {
                    $hasPublic = true;
                }
            }
            if (!$hasPublic) {
                return dataReturn(1004, '至少需要一个公开联系方式');
            }
        }

        $existing = null;
        if ($id > 0) {
            $existing = Purchase::where('id', $id)->find();
            if (!$existing) {
                return dataReturn(404, '需求不存在');
            }
            if (!$isAdmin && intval($existing['uid']) !== $uid) {
                return dataReturn(403, '无权操作他人的需求');
            }
            if (intval($existing['status']) === self::ST_RECYCLE) {
                return dataReturn(1002, '回收站中的需求请先恢复');
            }
            if (!$isAdmin && !in_array(intval($existing['status']), self::EDITABLE_STATUS, true)) {
                return dataReturn(1002, intval($existing['status']) === self::ST_OFF
                    ? '违规下架的信息需管理员恢复后才能编辑'
                    : '当前状态不可编辑');
            }
        }

        $legacyContact = [1 => '', 2 => '', 3 => ''];
        foreach ($contacts as $c) {
            if (isset($legacyContact[$c['type']])) {
                $legacyContact[$c['type']] = (string) $c['value'];
            }
        }

        // ---------- 组装 ----------
        // 有 items 时 product 写成完整数组（多条料号）；没有时保留原单条格式，兼容旧入口
        $productItems = [];
        if ($items) {
            foreach ($items as $it) {
                $productItems[] = [
                    'productname' => $it['productname'] !== '' ? $it['productname'] : $productName,
                    'cid' => $it['cid'] > 0 ? (string) $it['cid'] : (string) $cateId,
                    'brand' => $it['brand'],
                    'model' => $it['model'],
                    'buynum' => $it['qty'],
                    'condition' => $condition,
                    'remark' => $it['remark'],
                    'unit' => $it['unit'] !== '' ? $it['unit'] : $unit,
                    'unitprice' => $it['unitprice'],
                    'pic' => $it['pic'],
                ];
            }
        } else {
            $productItem = [
                'productname' => $productName,
                'cid' => (string) $cateId,
                'brand' => $brand, 
                'model' => $model,
                'buynum' => $qty,
                'condition' => $condition,
                'remark' => $note,
            ];
            if (isset($first['unitprice'])) {
                $productItem['unitprice'] = $first['unitprice'];
            }
            $productItems[] = $productItem;
        }
        $productJson = json_encode($productItems, JSON_UNESCAPED_UNICODE);

        $data = [
            'title' => $title,
            'product_name' => $productName,
            'product' => $productJson,
            'brand' => $brand,
            'model' => $model,
            'condition_require' => $condition,
            'qty' => $qty,
            'unit' => $unit,
            'budget_min' => $budgetMin,
            'budget_max' => $budgetMax,
            'note' => $note,
            'content' => $note,
            'cate_id' => '|' . $cateId . '|',
            'pics' => json_encode($imgs, JSON_UNESCAPED_UNICODE),
            'tech_files' => json_encode($techFiles, JSON_UNESCAPED_UNICODE),
            'name' => $name,
            'sex' => $sex,
            'fapiao' => $fapiao,
            'type' => $type,
            'tel' => $legacyContact[1],
            'wechat' => $legacyContact[2],
            'qq' => $legacyContact[3],
            'up_time' => (string) time(),
            'province' => (string) ($param['province'] ?? ''),
            'city' => (string) ($param['city'] ?? ''),
            'county' => (string) ($param['county'] ?? ''),
            'address' => (string) ($param['address'] ?? ''),
            'ctime' => (string) ($param['ctime'] ?? ''),
        ];

        if (!$syncContacts) {
            unset($data['tel'], $data['wechat'], $data['qq']);
        }

        if ($id > 0) {
            $old = $existing->toArray();
            // 审核拒绝 → 编辑后重新提交
            if (intval($old['status']) === self::ST_REJECT) {
                $data['status'] = self::ST_OPEN;
            }
            // creat_time 保持原始发布时间（字符串时间戳）
            Purchase::where('id', $id)->update($data);
            $changed = [];
            foreach ($data as $k => $v) {
                if (array_key_exists($k, $old) && (string) $old[$k] !== (string) $v) {
                    $changed[] = $k;
                }
            }
            if ($syncContacts) {
                (new MarketService())->syncContacts(MarketService::CONTACT_PURCHASE, $id, $contacts);
            }
            return dataReturn(0, '保存成功', ['id' => $id]);
        }

        $data['uid'] = $uid;
        $data['status'] = self::ST_OPEN;
        $data['creat_time'] = (string) time();
        $data['ip'] = (string) request()->ip();
        $data['ord'] = 0;
        $data['note1'] = '';
        $data['prev_status'] = 0;

        $newId = (int) Db::name('purchase')->insertGetId($data);
        if (!$newId) {
            return dataReturn(1001, '发布失败，请稍后重试');
        }
        (new MarketService())->syncContacts(MarketService::CONTACT_PURCHASE, $newId, $contacts);
        return dataReturn(0, '发布成功', ['id' => $newId]);
    }

    /**
     * 兼容旧入口（app/index/controller/User.php 等）；新代码请用 save()。
     */
    public function saveData(array $param, int $userId): array
    {
        return $this->save($param, $userId);
    }

    /** 兼容旧入口：已废弃，保留一个版本周期返回 410 */
    public function fastSave($data): array
    {
        return dataReturn(410, '该接口已废弃，请使用 /api/webPurchase/save');
    }

    /* =====================================================================
     * 查询
     * ===================================================================*/

    /**
     * 公开列表（仅 status=1）
     */
    public function publicList(array $param, int $uid = 0): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? 20);
        $limit = max(1, min(50, $limit));

        $query = Db::name('purchase')->where('status', self::ST_OPEN);
        (new MarketService())->applyBlock($query, $uid);

        $keyword = trim((string) ($param['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $like = '%' . $keyword . '%';
                $q->whereLike('title', $like)
                    ->whereOr('product_name', 'like', $like)
                    ->whereOr('brand', 'like', $like)
                    ->whereOr('model', 'like', $like)
                    ->whereOr('product', 'like', $like)
                    ->whereOr('note', 'like', $like);
            });
        }

        $cid = intval($param['cid'] ?? 0);
        if ($cid > 0) {
            $ids = [$cid];
            $children = Db::name('goods_cate')->where('pid', $cid)->column('id');
            foreach ($children ?: [] as $child) {
                $ids[] = intval($child);
            }
            $query->where(function ($q) use ($ids) {
                foreach ($ids as $i) {
                    $q->whereOr('cate_id', 'like', '%|' . $i . '|%');
                }
            });
        }

        $brand = trim((string) ($param['brand'] ?? ''));
        if ($brand !== '') {
            $query->where('brand', 'like', $brand . '%');
        }

        $condition = intval($param['condition'] ?? 0);
        if (in_array($condition, [1, 2, 3], true)) {
            $query->where('condition_require', $condition);
        }

        $budgetMin = isset($param['budget_min']) && $param['budget_min'] !== '' ? (float) $param['budget_min'] : null;
        $budgetMax = isset($param['budget_max']) && $param['budget_max'] !== '' ? (float) $param['budget_max'] : null;
        if ($budgetMin !== null) {
            // 与需求预算区间求交：需求无上限视为无上限；完全没填预算的需求排除
            $query->where(function ($q) use ($budgetMin) {
                $q->where(function ($q2) use ($budgetMin) {
                    $q2->whereNotNull('budget_max')->where('budget_max', '>=', $budgetMin);
                })->whereOr(function ($q2) use ($budgetMin) {
                    $q2->whereNull('budget_max')->whereNotNull('budget_min')->where('budget_min', '>=', $budgetMin);
                });
            });
        }
        if ($budgetMax !== null) {
            $query->where(function ($q) use ($budgetMax) {
                $q->where(function ($q2) use ($budgetMax) {
                    $q2->whereNotNull('budget_min')->where('budget_min', '<=', $budgetMax);
                })->whereOr(function ($q2) use ($budgetMax) {
                    $q2->whereNull('budget_min')->whereNotNull('budget_max')->where('budget_max', '<=', $budgetMax);
                });
            });
        }

        if (!empty($param['date_from'])) {
            $query->where('creat_time', '>=', strtotime((string) $param['date_from']) ?: 0);
        }
        if (!empty($param['date_to'])) {
            $query->where('creat_time', '<=', (strtotime((string) $param['date_to']) ?: time()) + 86399);
        }

        $sort = (string) ($param['sort'] ?? 'new');
        if ($sort === 'budget_asc') {
            $query->order('budget_min asc, id desc');
        } elseif ($sort === 'budget_desc') {
            $query->order('budget_min desc, id desc');
        } else {
            $query->order('creat_time desc, id desc');
        }

        $total = (clone $query)->count();
        $rows = $query->page($page, $limit)->select()->toArray();

        $list = [];
        $cateNames = $this->cateNameMap(array_column($rows, 'cate_id'));
        foreach ($rows as $r) {
            $list[] = $this->publicRow($r, $cateNames, $uid);
        }

        return dataReturn(0, 'success', [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
            'clist' => $this->topCates(),
            'card_fields' => $this->cardFields(),
        ]);
    }

    /**
     * 公开详情：游客可看；发布者额外拿到全部联系方式与操作权。
     */
    public function publicInfo(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        $status = intval($row['status']);
        $owner = intval($row['uid']) === $uid && $uid > 0;
        if ($status !== self::ST_OPEN && !$owner && !$isAdmin) {
            return dataReturn(404, '需求不存在或已关闭');
        }
        $market = new MarketService();
        if (!$owner && !$isAdmin && in_array(intval($row['uid']), $market->blockedUids($uid), true)) {
            return dataReturn(404, '需求不存在');
        }

        try {
            Db::name('purchase')->where('id', $id)->update(['views' => Db::raw('views + 1')]);
            $row['views'] = intval($row['views'] ?? 0) + 1;
        } catch (\Throwable $e) {
            Log::record('[purchase_views] ' . $e->getMessage(), 'warning');
        }

        $cateNames = $this->cateNameMap([$row['cate_id']]);
        $data = $this->publicRow($row, $cateNames, $uid);
        $data['description'] = (string) ($row['note'] ?? '');
        $data['content'] = (string) ($row['content'] ?? $row['note'] ?? '');
        $data['pics'] = $this->decodePics($row['pics'] ?? '');
        $data['publisher_display_name'] = $this->displayName($row['name'] ?? '');
        $data['tech_files'] = $this->decodeTechFiles($row['tech_files'] ?? '');
        $data['province'] = (string) ($row['province'] ?? '');
        $data['city'] = (string) ($row['city'] ?? '');
        $data['county'] = (string) ($row['county'] ?? '');
        $data['address'] = (string) ($row['address'] ?? '');
        $data['ctime'] = (string) ($row['ctime'] ?? '');
        $data['publisher_uid'] = intval($row['uid']);
        $data['off_reason'] = (string) ($row['off_reason'] ?? '');
        $data['favorited'] = $uid > 0 && $market->isFavorited($uid, MarketService::FAV_PURCHASE, $id);
        $data['source_label'] = '用户求购';

        $all = $market->contactsOf(MarketService::CONTACT_PURCHASE, $id);
        if ($owner || $isAdmin) {
            $data['contacts'] = $all;
            $data['can_edit'] = $owner && in_array($status, self::EDITABLE_STATUS, true);
            $data['can_close'] = $owner && $status === self::ST_OPEN;
            $data['can_delete'] = $owner;
            $data['can_reopen'] = $owner && in_array($status, [self::ST_DONE, self::ST_REJECT, self::ST_CLOSED], true);
        } else {
            $data['contacts'] = array_values(array_filter($all, function ($c) {
                return intval($c['is_public']) === 1;
            }));
            $data['can_edit'] = false;
            $data['can_close'] = false;
            $data['can_delete'] = false;
            $data['can_reopen'] = false;
        }
        $data['can_quote'] = false;
        $data['has_public_contact'] = (bool) array_filter($data['contacts'], function ($c) {
            return intval($c['is_public']) === 1;
        });

        return dataReturn(0, 'success', $data);
    }

    /**
     * 我的求购列表（发布者视角，含联系方式）
     */
    public function myList(int $uid, array $param): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? 20);
        $limit = max(1, min(50, $limit));

        $tab = (string) ($param['tab'] ?? 'all');
        $query = Db::name('purchase')->where('uid', $uid);
        switch ($tab) {
            case 'open':
                $query->where('status', self::ST_OPEN);
                break;
            case 'closed':
                $query->where('status', self::ST_CLOSED);
                break;
            case 'done':
                $query->where('status', self::ST_DONE);
                break;
            case 'recycle':
                $query->where('status', self::ST_RECYCLE);
                break;
            case 'off':
                $query->where('status', self::ST_OFF);
                break;
            case 'wait':
                $query->whereIn('status', [self::ST_WAIT, self::ST_REJECT]);
                break;
        }
        if (!empty($param['keyword'])) {
            $kw = '%' . trim((string) $param['keyword']) . '%';
            $query->where(function ($q) use ($kw) {
                $q->whereLike('title', $kw)->whereOr('product_name', 'like', $kw);
            });
        }

        $total = (clone $query)->count();
        $rows = $query->order('up_time desc, id desc')->page($page, $limit)->select()->toArray();
        $cateNames = $this->cateNameMap(array_column($rows, 'cate_id'));

        $ids = array_column($rows, 'id');
        $quoteCounts = [];
        if ($ids) {
            try {
                $quoteCounts = Db::name('quotation')
                    ->whereIn('qid', $ids)
                    ->where('status', '>', 0)
                    ->group('qid')
                    ->column('COUNT(*) as c', 'qid');
            } catch (\Throwable $e) {
                $quoteCounts = [];
            }
        }

        $list = [];
        $market = new MarketService();
        foreach ($rows as $r) {
            $item = $this->publicRow($r, $cateNames, $uid);
            $item['contacts'] = $market->contactsOf(MarketService::CONTACT_PURCHASE, intval($r['id']));
            $item['quotation_count'] = intval($quoteCounts[intval($r['id'])] ?? 0);
            $item['recycle_time'] = $r['recycle_time'] ?? null;
            $item['closed_time'] = $r['closed_time'] ?? null;
            $item['prev_status'] = intval($r['prev_status'] ?? 0);
            $list[] = $item;
        }

        return dataReturn(0, 'success', [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
        ]);
    }

    /**
     * 发布者编辑回显（含联系方式）
     */
    public function myEdit(int $id, int $uid): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (intval($row['uid']) !== $uid) {
            return dataReturn(403, '无权查看');
        }
        if (intval($row['status']) === self::ST_RECYCLE) {
            return dataReturn(1002, '回收站中的需求请先恢复');
        }
        $cateNames = $this->cateNameMap([$row['cate_id']]);
        $data = $this->publicRow($row, $cateNames, $uid);
        $data['description'] = (string) ($row['note'] ?? '');
        $data['content'] = (string) ($row['content'] ?? $row['note'] ?? '');
        $data['pics'] = $this->decodePics($row['pics'] ?? '');
        $data['tech_files'] = $this->decodeTechFiles($row['tech_files'] ?? '');
        $data['contacts'] = (new MarketService())->contactsOf(MarketService::CONTACT_PURCHASE, $id);
        $data['unit'] = (string) ($row['unit'] ?? '') ?: '个';
        $data['contact_name'] = (string) ($row['name'] ?? '');
        $data['contact_types'] = array_column($data['contacts'], 'type');
        $data['province'] = (string) ($row['province'] ?? '');
        $data['city'] = (string) ($row['city'] ?? '');
        $data['county'] = (string) ($row['county'] ?? '');
        $data['address'] = (string) ($row['address'] ?? '');
        $data['ctime'] = (string) ($row['ctime'] ?? '');
        $data['product'] = $this->productForClient($row['product'] ?? '');
        return dataReturn(0, 'success', $data);
    }

    /* =====================================================================
     * 状态操作
     * ===================================================================*/

    public function close(int $id, int $uid, bool $isAdmin = false): array
    {
        return $this->changeStatus($id, $uid, self::ST_CLOSED, 'close', $isAdmin);
    }

    public function reopen(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        if (!in_array(intval($row['status']), [self::ST_DONE, self::ST_REJECT, self::ST_CLOSED], true)) {
            return dataReturn(1002, '当前状态不可重新开放');
        }
        Db::name('purchase')->where('id', $id)->update([
            'status' => self::ST_OPEN,
            'closed_time' => null,
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已重新开放');
    }

    public function recycle(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        $status = intval($row['status']);
        if ($status === self::ST_RECYCLE) {
            return dataReturn(1002, '已在回收站');
        }
        if (!in_array($status, [self::ST_WAIT, self::ST_OPEN, self::ST_DONE, self::ST_REJECT, self::ST_CLOSED], true)) {
            return dataReturn(1002, '当前状态不可移入回收站');
        }
        Db::name('purchase')->where('id', $id)->update([
            'prev_status' => $status,
            'status' => self::ST_RECYCLE,
            'recycle_time' => date('Y-m-d H:i:s'),
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已移入回收站');
    }

    public function restore(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        if (intval($row['status']) !== self::ST_RECYCLE) {
            return dataReturn(1002, '该需求不在回收站');
        }
        $prev = intval($row['prev_status'] ?? 0);
        if (!in_array($prev, [self::ST_WAIT, self::ST_OPEN, self::ST_DONE, self::ST_REJECT, self::ST_CLOSED], true)) {
            $prev = self::ST_OPEN;
        }
        Db::name('purchase')->where('id', $id)->update([
            'status' => $prev,
            'prev_status' => 0,
            'recycle_time' => null,
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已恢复');
    }

    public function forceDelete(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        if (intval($row['status']) !== self::ST_RECYCLE) {
            return dataReturn(1002, '仅回收站中的需求可永久删除');
        }
        Db::transaction(function () use ($id, $uid, $isAdmin) {
            Db::name('market_contact')->where('biz_type', MarketService::CONTACT_PURCHASE)->where('biz_id', $id)->delete();
            Db::name('purchase')->where('id', $id)->delete();
        });
        return dataReturn(0, '已永久删除');
    }

    /** 发布者标记成交 */
    public function markDone(int $id, int $uid, bool $isAdmin = false): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        if (intval($row['status']) !== self::ST_OPEN) {
            return dataReturn(1002, '仅求购中的需求可标记成交');
        }
        Db::name('purchase')->where('id', $id)->update([
            'status' => self::ST_DONE,
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已标记成交');
    }

    /** 管理员违规下架（必填原因 ≥5 字） */
    public function adminOff(int $id, int $operatorId, string $reason): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason, 'UTF-8') < 5) {
            return dataReturn(1001, '下架原因至少 5 个字');
        }
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!in_array(intval($row['status']), [self::ST_OPEN, self::ST_CLOSED], true)) {
            return dataReturn(1002, '当前状态不可下架');
        }
        Db::name('purchase')->where('id', $id)->update([
            'status' => self::ST_OFF,
            'off_time' => date('Y-m-d H:i:s'),
            'off_by' => 2,
            'off_reason' => mb_substr($reason, 0, 255, 'UTF-8'),
            'up_time' => (string) time(),
        ]);
        (new MarketService())->notify(
            intval($row['uid']),
            '您的求购信息已被下架',
            '对象：' . (string) $row['title'] . '<br>时间：' . date('Y-m-d H:i:s') . '<br>原因：' . htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') . '<br>如需恢复请联系平台管理员。',
            MarketService::LOG_PURCHASE,
            $id,
            'off'
        );
        return dataReturn(0, '已下架');
    }

    /** 管理员恢复（回到求购中） */
    public function adminRestore(int $id, int $operatorId, string $reason = ''): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!in_array(intval($row['status']), [self::ST_OFF, self::ST_CLOSED, self::ST_REJECT], true)) {
            return dataReturn(1002, '当前状态不可恢复');
        }
        Db::name('purchase')->where('id', $id)->update([
            'status' => self::ST_OPEN,
            'off_time' => null,
            'off_by' => 0,
            'off_reason' => '',
            'closed_time' => null,
            'up_time' => (string) time(),
        ]);
        (new MarketService())->notify(
            intval($row['uid']),
            '您的求购信息已恢复',
            '对象：' . (string) $row['title'] . '<br>时间：' . date('Y-m-d H:i:s') . '<br>当前状态：求购中',
            MarketService::LOG_PURCHASE,
            $id,
            'restore'
        );
        return dataReturn(0, '已恢复');
    }

    /* =====================================================================
     * 兼容旧页面（PHP 模板）
     * ===================================================================*/

    /**
     * 旧列表接口：uid>0 时看本人，否则看公开列表。
     */
    public function getList($param, $uid)
    {
        if ($uid > 0) {
            $res = $this->myList((int) $uid, is_array($param) ? $param : []);
            $data = $res['data'];
            return dataReturn(0, 'success', [
                'list' => $this->pagedShim($data['list'], $data['page'], $data['limit'], $data['total']),
                'clist' => $this->topCates(),
                'pages' => '',
                'count' => $data['total'],
            ]);
        }
        $res = $this->publicList(is_array($param) ? $param : [], 0);
        $data = $res['data'];
        return dataReturn(0, 'success', [
            'list' => $this->pagedShim($data['list'], $data['page'], $data['limit'], $data['total']),
            'clist' => $data['clist'],
            'pages' => '',
            'count' => $data['total'],
        ]);
    }

    public function getInfoOne($param)
    {
        $id = intval($param['id'] ?? 0);
        $res = $this->publicInfo($id, 0);
        if (($res['code'] ?? -1) !== 0) {
            return $res;
        }
        return dataReturn(0, 'success', ['info' => $res['data'], 'lists' => []]);
    }

    public function getInfo($param, $uid)
    {
        return $this->myEdit(intval($param['id'] ?? 0), (int) $uid);
    }

    public function purchaseDel($id, $uid)
    {
        return $this->recycle((int) $id, (int) $uid);
    }

    public function quotation($array, $type = 1)
    {
        return $this->getInfoOne($array);
    }

    public function getCateList($param, $uid)
    {
        $res = $this->publicList($param, (int) $uid);
        $data = $res['data'];
        return dataReturn(0, 'success', [
            'list' => $this->pagedShim($data['list'], $data['page'], $data['limit'], $data['total']),
            'clist' => $data['clist'],
            'cinfo' => ['name' => '全部'],
            'pages' => '',
            'count' => $data['total'],
        ]);
    }

    /* =====================================================================
     * 卡片字段配置
     * ===================================================================*/

    public function cardFields(): array
    {
        try {
            $raw = Db::name('sys_setting')->where('type', 'purchase_card')->where('key', 'purchase_card_fields')->value('value');
        } catch (\Throwable $e) {
            $raw = null;
        }
        $fields = [];
        if ($raw) {
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $f) {
                    if (in_array($f, self::CARD_FIELDS, true)) {
                        $fields[] = $f;
                    }
                }
            }
        }
        return $fields ?: self::CARD_DEFAULT;
    }

    public function saveCardFields(array $fields): array
    {
        $clean = [];
        foreach ($fields as $f) {
            if (in_array($f, self::CARD_FIELDS, true) && !in_array($f, $clean, true)) {
                $clean[] = $f;
            }
        }
        if (!$clean) {
            $clean = self::CARD_DEFAULT;
        }
        $value = json_encode($clean);
        $exists = Db::name('sys_setting')->where('type', 'purchase_card')->where('key', 'purchase_card_fields')->value('id');
        if ($exists) {
            Db::name('sys_setting')->where('id', $exists)->update(['value' => $value]);
        } else {
            Db::name('sys_setting')->insert([
                'type' => 'purchase_card',
                'text' => '求购列表卡片字段',
                'key' => 'purchase_card_fields',
                'value' => $value,
            ]);
        }
        return dataReturn(0, '保存成功', ['fields' => $clean]);
    }

    /* =====================================================================
     * 内部工具
     * ===================================================================*/

    private function changeStatus(int $id, int $uid, int $to, string $action, bool $isAdmin): array
    {
        $row = Db::name('purchase')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '需求不存在');
        }
        if (!$this->canOperate($row, $uid, $isAdmin)) {
            return dataReturn(403, '无权操作');
        }
        if (intval($row['status']) !== self::ST_OPEN) {
            return dataReturn(1002, '仅开放中的需求可执行该操作');
        }
        $update = ['status' => $to, 'up_time' => (string) time()];
        if ($to === self::ST_CLOSED) {
            $update['closed_time'] = date('Y-m-d H:i:s');
        }
        Db::name('purchase')->where('id', $id)->update($update);
        return dataReturn(0, $to === self::ST_CLOSED ? '已关闭' : '操作成功');
    }

    private function canOperate(array $row, int $uid, bool $isAdmin): bool
    {
        return $isAdmin || ($uid > 0 && intval($row['uid']) === $uid);
    }

    private function publicRow(array $r, array $cateNames, int $uid): array
    {
        $status = intval($r['status']);
        $isOwner = $uid > 0 && intval($r['uid']) === $uid;
        $cateIds = $this->parseCateIds($r['cate_id'] ?? '');
        $leaf = $cateIds ? end($cateIds) : 0;
        $pics = $this->decodePics($r['pics'] ?? '');
        $rowItems = $this->productItems($r);
        // 倒计时只做展示：ctime 由服务端算成天数，前端不需要读客户端时钟
        $deadline = $this->deadlineInfo((string) ($r['ctime'] ?? ''));
        $firstPrice = $rowItems[0]['unitprice'] ?? null;
        return [
            'id' => intval($r['id']),
            'title' => (string) $r['title'],
            'product_name' => (string) ($r['product_name'] ?? ''),
            'cate_id' => $leaf,
            'cate_name' => $cateNames[$leaf] ?? '',
            'brand' => (string) ($r['brand'] ?? ''),
            'model' => (string) ($r['model'] ?? ''),
            'condition_require' => intval($r['condition_require'] ?? 3),
            'qty' => intval($r['qty'] ?? 0),
            'unit' => (string) ($r['unit'] ?? '') ?: '个',
            // 数量 0 表示面议，列表与详情统一显示「面议」
            'qty_text' => intval($r['qty'] ?? 0) > 0 ? intval($r['qty']) . ((string) ($r['unit'] ?? '') ?: '个') : '面议',
            'budget_min' => $r['budget_min'] !== null ? (float) $r['budget_min'] : null,
            'budget_max' => $r['budget_max'] !== null ? (float) $r['budget_max'] : null,
            'budget_text' => $this->budgetText($r['budget_min'] ?? null, $r['budget_max'] ?? null),
            'region_text' => implode(' ', array_filter([(string) ($r['province'] ?? ''), (string) ($r['city'] ?? '')])),
            'views' => intval($r['views'] ?? 0),
            'collect_count' => intval($r['collect_count'] ?? 0),
            'creat_time' => (string) ($r['creat_time'] ?? ''),
            'up_time' => (string) ($r['up_time'] ?? ''),
            'status' => $status,
            'status_text' => $this->statusText($status),
            'description' => mb_substr(strip_tags((string) ($r['note'] ?? '')), 0, 200, 'UTF-8'),
            'image' => $pics[0] ?? '',
            'publisher_display_name' => $this->displayName($r['name'] ?? ''),
            'is_owner' => $isOwner,
            'num' => intval($r['qty'] ?? 0),
            'type' => intval($r['type'] ?? 0),
            'fapiao' => intval($r['fapiao'] ?? 0),
            'sex' => intval($r['sex'] ?? 0),
            'ctime' => (string) ($r['ctime'] ?? ''),
            'deadline_days' => $deadline['days'],
            'deadline_expired' => $deadline['expired'],
            'deadline_text' => $deadline['text'],
            'unitprice' => $firstPrice,
            'unitprice_text' => $firstPrice === null ? '面议' : '¥' . number_format((float) $firstPrice, 2, '.', ''),
            'productname' => (string) ($rowItems[0]['productname'] ?? ''),
            'items' => $rowItems,
            'item_count' => count($rowItems),
        ];
    }

    private function statusText(int $status): string
    {
        return self::statusTextStatic($status);
    }

    public static function statusTextStatic(int $status): string
    {
        return [
            self::ST_WAIT => '待审核',
            self::ST_OPEN => '求购中',
            self::ST_DONE => '已成交',
            self::ST_REJECT => '审核未通过',
            self::ST_CLOSED => '已关闭',
            self::ST_OFF => '违规下架',
            self::ST_RECYCLE => '回收站',
        ][$status] ?? '未知';
    }

    /** 公开侧只显示首字 + ** */
    private function displayName($name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '匿名';
        }
        return mb_substr($name, 0, 1, 'UTF-8') . '**';
    }

    private function parseCateIds($raw): array
    {
        $raw = (string) $raw;
        if (strpos($raw, '|') === false) {
            return array_values(array_filter(array_map('intval', preg_split('/[,|]/', $raw) ?: [])));
        }
        return array_values(array_filter(array_map('intval', explode('|', $raw))));
    }

    private function cateNameMap(array $rawIds): array
    {
        $ids = [];
        foreach ($rawIds as $raw) {
            foreach ($this->parseCateIds($raw) as $id) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return [];
        }
        try {
            return Db::name('goods_cate')->whereIn('id', $ids)->column('name', 'id');
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function topCates(): array
    {
        try {
            return Db::name('goods_cate')
                ->where('pid', 0)
                ->where('status', 1)
                ->order('sort asc, id asc')
                ->field('id,name')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function normalizeProducts(array $param): array
    {
        $product = $param['product'] ?? [];
        if (is_string($product)) {
            $decoded = json_decode($product, true);
            $product = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($product)) {
            return [];
        }
        $out = [];
        foreach ($product as $p) {
            if (!is_array($p)) {
                continue;
            }
            if (trim((string) ($p['productname'] ?? '')) === '' && empty($p['cid']) && empty($p['buynum'])) {
                continue;
            }
            $out[] = $p;
        }
        return $out;
    }

    // normalizeItems：把发布页提交的多料号明细归一化并逐条校验；返回清洗后的明细数组，出错时返回 ['__error' => 提示]
    private function normalizeItems(array $param): array
    {
        $raw = $param['items'] ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw) || !$raw) {
            return [];
        }
        if (count($raw) > 20) {
            return ['__error' => '一次最多发布 20 条料号'];
        }
        $out = [];
        $seen = [];
        $idx = 0;
        foreach ($raw as $it) {
            $idx++;
            if (!is_array($it)) {
                $it = ['model' => (string) $it];
            }
            $model = trim((string) ($it['model'] ?? ''));
            if ($model === '') {
                continue;
            }
            if (mb_strlen($model, 'UTF-8') > 100) {
                return ['__error' => '第 ' . $idx . ' 条型号不能超过 100 字'];
            }
            // 数量留空表示面议，存 0；有数量时限制 1–999999999
            $itemQty = intval($it['qty'] ?? 0);
            if ($itemQty < 0 || $itemQty > 999999999) {
                return ['__error' => '第 ' . $idx . ' 条（' . $model . '）数量超出范围'];
            }
            $itemBrand = trim((string) ($it['brand'] ?? ''));
            if (mb_strlen($itemBrand, 'UTF-8') > 50) {
                return ['__error' => '第 ' . $idx . ' 条品牌不能超过 50 字'];
            }
            $itemRemark = trim((string) ($it['remark'] ?? ''));
            if (mb_strlen($itemRemark, 'UTF-8') > 200) {
                return ['__error' => '第 ' . $idx . ' 条备注不能超过 200 字'];
            }
            // 每行产品名与所属行业：老客户端不传时留空，由 save() 用全局字段兜底
            $itemProduct = trim((string) ($it['productname'] ?? ''));
            if (mb_strlen($itemProduct, 'UTF-8') > 100) {
                return ['__error' => '第 ' . $idx . ' 条采购产品不能超过 100 字'];
            }
            $itemCid = intval($it['cid'] ?? 0);
            $itemUnit = trim((string) ($it['unit'] ?? ''));
            if ($itemUnit !== '' && !in_array($itemUnit, MarketService::UNITS, true)) {
                $itemUnit = '';
            }
            // 目标单价留空表示面议；写 0 也视为面议，避免列表出现 ¥0.00
            $unitPriceRaw = trim((string) ($it['unitprice'] ?? ''));
            if ($unitPriceRaw !== '' && !is_numeric($unitPriceRaw)) {
                return ['__error' => '第 ' . $idx . ' 条目标单价只能是数字'];
            }
            $unitPrice = $unitPriceRaw === '' ? null : round((float) $unitPriceRaw, 2);
            if ($unitPrice !== null && ($unitPrice < 0 || $unitPrice > 99999999.99)) {
                return ['__error' => '第 ' . $idx . ' 条目标单价超出范围'];
            }
            // 每行图片只存一个已上传的 URL，限制长度防止把整段 HTML 塞进 JSON
            $itemPic = trim((string) ($it['pic'] ?? ''));
            if (mb_strlen($itemPic, 'UTF-8') > 255) {
                return ['__error' => '第 ' . $idx . ' 条图片地址过长'];
            }
            $key = mb_strtolower($model, 'UTF-8');
            if (isset($seen[$key])) {
                return ['__error' => '型号 ' . $model . ' 重复，请合并后再提交'];
            }
            $seen[$key] = true;
            $out[] = [
                'model' => $model,
                'qty' => $itemQty,
                'brand' => $itemBrand,
                'remark' => $itemRemark,
                'productname' => $itemProduct,
                'cid' => $itemCid,
                'unit' => $itemUnit,
                'unitprice' => $unitPrice,
                'pic' => $itemPic,
            ];
        }
        if (!$out) {
            return ['__error' => '请至少填写一条料号明细'];
        }
        return $out;
    }

    // buildItemsTitle：多条料号且用户没填标题时，自动拼「型号 数量 / 型号 数量」，超过 80 字截断加省略号
    private function buildItemsTitle(array $items): string
    {
        $parts = [];
        foreach ($items as $it) {
            $parts[] = $it['model'] . ' ' . $it['qty'];
        }
        $t = implode(' / ', $parts);
        if (mb_strlen($t, 'UTF-8') > 80) {
            $t = mb_substr($t, 0, 78, 'UTF-8') . '…';
        }
        return $t;
    }

    // productItems：把 sp_purchase.product 的 JSON 解析成统一的料号明细数组；
    // 老数据没有明细结构（或只有汇总列）时用 model/qty/brand 汇总列兜底一条，保证前端永远拿到数组
    private function productItems(array $r): array
    {
        $raw = $this->productForClient($r['product'] ?? '');
        $unit = (string) ($r['unit'] ?? '') ?: '个';
        $out = [];
        foreach ($raw as $p) {
            if (!is_array($p)) {
                continue;
            }
            $m = trim((string) ($p['model'] ?? ''));
            if ($m === '') {
                continue;
            }
            $out[] = [
                'model' => $m,
                'qty' => intval($p['buynum'] ?? 0),
                'unit' => (string) ($p['unit'] ?? '') ?: $unit,
                'brand' => (string) ($p['brand'] ?? ''),
                'remark' => (string) ($p['remark'] ?? ''),
                'productname' => (string) ($p['productname'] ?? ''),
                'cid' => intval($p['cid'] ?? 0),
                'unitprice' => isset($p['unitprice']) && $p['unitprice'] !== '' ? (float) $p['unitprice'] : null,
                'pic' => (string) ($p['pic'] ?? ''),
            ];
        }
        if (!$out && trim((string) ($r['model'] ?? '')) !== '') {
            $out[] = [
                'model' => (string) $r['model'],
                'qty' => intval($r['qty'] ?? 0),
                'unit' => $unit,
                'brand' => (string) ($r['brand'] ?? ''),
                'remark' => '',
                'productname' => (string) ($r['product_name'] ?? ''),
                'cid' => 0,
                'unitprice' => null,
                'pic' => '',
            ];
        }
        return $out;
    }

    private function productForClient($raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        return is_array($raw) ? $raw : [];
    }

    private function decodePics($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values($decoded);
            }
            return $raw === '' ? [] : array_values(array_filter(explode(',', $raw)));
        }
        return is_array($raw) ? $raw : [];
    }

    // deadlineInfo：把 ctime 折算成剩余天数与展示文案；无截止时间时返回 null 天数，前端据此隐藏倒计时
    private function deadlineInfo(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return ['days' => null, 'expired' => false, 'text' => ''];
        }
        $ts = is_numeric($raw) ? intval($raw) : strtotime($raw);
        if (!$ts) {
            return ['days' => null, 'expired' => false, 'text' => ''];
        }
        $diff = $ts - time();
        if ($diff <= 0) {
            return ['days' => 0, 'expired' => true, 'text' => '报价已结束'];
        }
        $days = (int) ceil($diff / 86400);
        return ['days' => $days, 'expired' => false, 'text' => '距报价结束还有 ' . $days . ' 天'];
    }

    // sanitizeRichText：富文本入库前做白名单过滤，去掉脚本、事件属性和 javascript: 链接，避免存储型 XSS
    private function sanitizeRichText(string $html): string
    {
        if ($html === '') {
            return '';
        }
        $html = preg_replace('/<\s*script\b[^>]*>.*?<\s*\/\s*script\s*>/is', '', $html) ?? '';
        $html = preg_replace('/\bon[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/href\s*=\s*("javascript:[^"]*"|\'javascript:[^\']*\'|javascript:[^\s>]+)/i', 'href="#"', $html) ?? '';
        $allow = '<p><br><strong><b><em><i><u><s><strike><sub><sup><ul><ol><li><blockquote><h3><h4><div><span><a>';
        return trim(strip_tags($html, $allow));
    }

    private function budgetText($min, $max): string
    {
        $min = $min !== null && $min !== '' ? (float) $min : null;
        $max = $max !== null && $max !== '' ? (float) $max : null;
        if ($min === null && $max === null) {
            return '预算面议';
        }
        if ($min !== null && $max !== null) {
            return '¥' . number_format($min, 2, '.', '') . ' – ¥' . number_format($max, 2, '.', '');
        }
        if ($min !== null) {
            return '¥' . number_format($min, 2, '.', '') . ' 起';
        }
        return '不超过 ¥' . number_format((float) $max, 2, '.', '');
    }

    private function decodeTechFiles($raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $f) {
            if (is_string($f)) {
                $out[] = ['url' => $f, 'name' => basename(parse_url($f, PHP_URL_PATH) ?: ''), 'type' => 'PDF'];
            } elseif (is_array($f) && !empty($f['url'])) {
                $out[] = [
                    'url' => (string) $f['url'],
                    'name' => (string) ($f['name'] ?? basename(parse_url((string) $f['url'], PHP_URL_PATH) ?: '')),
                    'type' => 'PDF',
                ];
            }
        }
        return $out;
    }

    private function toDecimal($v)
    {
        if ($v === null || $v === '' || $v === false) {
            return null;
        }
        if (!is_numeric($v)) {
            return null;
        }
        return round((float) $v, 2);
    }

    /**
     * 联系方式归一：contacts[] 优先，退回 tel/wechat/qq 单值。
     */
    private function normalizeContacts(array $param): array
    {
        $out = [];
        $contacts = $param['contacts'] ?? [];
        if (is_string($contacts)) {
            $decoded = json_decode($contacts, true);
            $contacts = is_array($decoded) ? $decoded : [];
        }
        if (is_array($contacts)) {
            foreach ($contacts as $c) {
                if (!is_array($c)) {
                    continue;
                }
                $type = intval($c['type'] ?? 0);
                $value = trim((string) ($c['value'] ?? ''));
                if (in_array($type, [1, 2, 3], true) && $value !== '') {
                    $out[$type] = $value;
                }
            }
        }
        $legacy = [1 => 'tel', 2 => 'wechat', 3 => 'qq'];
        foreach ($legacy as $type => $key) {
            if (!isset($out[$type])) {
                $v = trim((string) ($param[$key] ?? ''));
                if ($v !== '') {
                    $out[$type] = $v;
                }
            }
        }
        foreach ($out as $type => $value) {
            if (mb_strlen($value, 'UTF-8') < 2 || mb_strlen($value, 'UTF-8') > 40) {
                if ($type === 1 && !preg_match('/^[0-9+\-\s]{5,20}$/', $value)) {
                    return [];
                }
                if ($type !== 1 && mb_strlen($value, 'UTF-8') < 2) {
                    return [];
                }
            }
        }
        return $out;
    }

    private function contactValue(array $contacts, int $type): string
    {
        return (string) ($contacts[$type] ?? '');
    }

    /** 旧模板兼容：把数组包装成带 render() 的假分页对象 */
    private function pagedShim(array $list, int $page, int $limit, int $total)
    {
        $obj = new class($list) {
            private $items;
            public function __construct($items)
            {
                $this->items = $items;
            }
            public function toArray()
            {
                return $this->items;
            }
            public function render()
            {
                return '';
            }
        };
        return $obj;
    }
}
