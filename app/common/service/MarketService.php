<?php
// +----------------------------------------------------------------------
// | 电子元件交易模块服务（用户出售 / 收藏 / 屏蔽 / 处罚 / 日志 / 混合搜索）
// | 文档：docs/prd/电子元件交易模块-PRD.md V1.2.1
// +----------------------------------------------------------------------
namespace app\common\service;

use think\facade\Db;
use think\facade\Log;

class MarketService
{
    /* 联系方式业务类型 */
    const CONTACT_PURCHASE = 1;
    const CONTACT_SALE = 2;

    /* 收藏业务类型（清仓复用商品收藏） */
    const FAV_CLEARANCE = 1;
    const FAV_SALE = 2;
    const FAV_PURCHASE = 3;

    /* 出售状态 */
    const SALE_OPEN = 1;
    const SALE_SOLD = 3;
    const SALE_OFF = 4;
    const SALE_ADMIN_OFF = 5;

    /* 求购状态 */
    const PURCHASE_OPEN = 1;
    const PURCHASE_CLOSED = 4;
    const PURCHASE_ADMIN_OFF = 5;

    /* 日志业务类型 */
    const LOG_SALE = 1;
    const LOG_PURCHASE = 2;

    const UNITS = ['颗', '个', '片', '盘', '卷', '盒', '包', '管', '托', '批'];
    const CONTACT_TYPES = [1 => '手机', 2 => '微信', 3 => 'QQ', 4 => '邮箱'];

    /* =====================================================================
     * 分类
     * ===================================================================*/

    /** 发布选择器：仅 market_enabled=1 且 status=1 的分类（树） */
    public function marketCateTree(): array
    {
        try {
            $rows = Db::name('goods_cate')
                ->where('status', 1)
                ->where('market_enabled', 1)
                ->field('id,pid,name,sort')
                ->order('sort asc, id asc')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
        return $this->buildTree($rows);
    }

    private function buildTree(array $rows, int $pid = 0): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (intval($r['pid']) !== $pid) {
                continue;
            }
            $node = [
                'id' => intval($r['id']),
                'pid' => intval($r['pid']),
                'name' => (string) $r['name'],
                'children' => $this->buildTree($rows, intval($r['id'])),
            ];
            $out[] = $node;
        }
        return $out;
    }

    /** 分类及其全部后代 id（按 path 前缀，兼容任意层级） */
    public function cateDescendantIds(int $cateId): array
    {
        if ($cateId <= 0) {
            return [];
        }
        try {
            $ids = Db::name('goods_cate')
                ->where('id', $cateId)
                ->whereOr('path', 'like', $cateId . ',%')
                ->column('id');
        } catch (\Throwable $e) {
            $ids = [$cateId];
        }
        $ids = array_map('intval', $ids ?: []);
        if (!in_array($cateId, $ids, true)) {
            $ids[] = $cateId;
        }
        return array_values(array_unique($ids));
    }

    /** 分类链（一级 → 末级） */
    public function cateChain(int $cateId): array
    {
        if ($cateId <= 0) {
            return [];
        }
        try {
            $row = Db::name('goods_cate')->where('id', $cateId)->field('id,pid,path,name')->find();
        } catch (\Throwable $e) {
            return [];
        }
        if (!$row) {
            return [];
        }
        $ids = array_filter(array_map('intval', explode(',', (string) ($row['path'] ?: $row['id']))));
        if (!$ids) {
            return [];
        }
        $map = Db::name('goods_cate')->whereIn('id', $ids)->column('name', 'id');
        $out = [];
        foreach ($ids as $id) {
            $out[] = ['id' => $id, 'name' => (string) ($map[$id] ?? '')];
        }
        return $out;
    }

    private function cateNameMap(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        try {
            return Db::name('goods_cate')->whereIn('id', $ids)->column('name', 'id');
        } catch (\Throwable $e) {
            return [];
        }
    }

    /* =====================================================================
     * 出售列表 / 详情
     * ===================================================================*/

    /** 出售列表（公开，status=1） */
    public function saleList(array $param, int $uid = 0): array
    {
        $data = $this->saleQuery($param, $uid);
        return dataReturn(0, 'success', $data);
    }

    /** 内部查询，供列表与混合搜索复用 */
    public function saleQuery(array $param, int $uid = 0): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = max(1, min(50, intval($param['limit'] ?? 24)));
        $query = Db::name('supply')->alias('s')
            ->where('s.status', self::SALE_OPEN)
            ->field('s.id,s.uid,s.title,s.sku,s.brand,s.type,s.price,s.quote_type,s.price_unit,s.num,s.unit,s.partial_trade,s.min_qty,s.pics,s.cate_id,s.cid,s.province,s.city,s.county,s.creat_time,s.up_time,s.status,s.views,s.collect_count,s.ist,s.off_reason');

        $keyword = trim((string) ($param['keyword'] ?? ''));
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like) {
                $q->whereLike('s.title', $like)
                    ->whereOr('s.sku', 'like', $like)
                    ->whereOr('s.brand', 'like', $like)
                    ->whereOr('s.miaoshu', 'like', $like);
            });
        }

        $cid = intval($param['cate_id'] ?? ($param['cid'] ?? 0));
        if ($cid > 0) {
            $ids = $this->cateDescendantIds($cid);
            $query->whereIn('s.cate_id', array_map('strval', $ids));
        }

        if (isset($param['condition']) && $param['condition'] !== '' && in_array(intval($param['condition']), [0, 1], true)) {
            $query->where('s.type', intval($param['condition']));
        }

        if (isset($param['quote_type']) && $param['quote_type'] !== '' && in_array(intval($param['quote_type']), [1, 2, 3], true)) {
            $query->where('s.quote_type', intval($param['quote_type']));
        }

        $region = trim((string) ($param['region'] ?? ''));
        if ($region !== '') {
            $like = '%' . $region . '%';
            $query->where(function ($q) use ($like) {
                $q->whereLike('s.province', $like)
                    ->whereOr('s.city', 'like', $like)
                    ->whereOr('s.county', 'like', $like)
                    ->whereOr('s.address', 'like', $like);
            });
        }

        if (!empty($param['has_image'])) {
            $query->where('s.pics', '<>', '')->where('s.pics', '<>', '[]');
        }

        $priceMin = isset($param['price_min']) && $param['price_min'] !== '' ? (float) $param['price_min'] : null;
        $priceMax = isset($param['price_max']) && $param['price_max'] !== '' ? (float) $param['price_max'] : null;
        if ($priceMin !== null) {
            $query->where('s.price', '>=', $priceMin);
        }
        if ($priceMax !== null) {
            $query->where('s.price', '<=', $priceMax);
        }

        $this->applyBlock($query, $uid, 's');

        $sort = (string) ($param['sort'] ?? 'new');
        if ($sort === 'price_asc') {
            $query->orderRaw('(s.quote_type = 3) ASC, s.price ASC, s.id DESC');
        } elseif ($sort === 'price_desc') {
            $query->orderRaw('(s.quote_type = 3) ASC, s.price DESC, s.id DESC');
        } elseif ($sort === 'hot') {
            $query->order('s.views desc, s.collect_count desc, s.id desc');
        } else {
            $query->orderRaw('s.ist DESC, s.creat_time DESC, s.id DESC');
        }

        $total = (clone $query)->count();
        $rows = $query->page($page, $limit)->select()->toArray();

        $cateIds = array_column($rows, 'cate_id');
        foreach ($rows as $r) {
            $chain = array_filter(array_map('intval', explode(',', (string) ($r['cid'] ?? ''))));
            $cateIds = array_merge($cateIds, $chain);
        }
        $cateNames = $this->cateNameMap($cateIds);

        $list = [];
        foreach ($rows as $r) {
            $list[] = $this->saleRow($r, $cateNames, $uid);
        }

        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / max(1, $limit)),
            'cates' => $this->saleCateFacets(),
            'cate_tree' => $this->marketCateTree(),
        ];
    }

    /** 出售详情：公开状态可见；浏览 +1 */
    public function publicInfo(int $id, int $uid = 0, bool $isAdmin = false): array
    {
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        $owner = $uid > 0 && intval($row['uid']) === $uid;
        if (intval($row['status']) !== self::SALE_OPEN && !$owner && !$isAdmin) {
            return dataReturn(404, '信息不存在或已下架');
        }
        // 屏蔽关系：详情返回 404，不泄露
        if (!$owner && !$isAdmin && $uid > 0 && in_array(intval($row['uid']), $this->blockedUids($uid), true)) {
            return dataReturn(404, '信息不存在');
        }

        try {
            Db::name('supply')->where('id', $id)->update(['views' => Db::raw('views + 1')]);
            $row['views'] = intval($row['views'] ?? 0) + 1;
        } catch (\Throwable $e) {
            Log::record('[market_views] ' . $e->getMessage(), 'warning');
        }

        $chain = array_filter(array_map('intval', explode(',', (string) ($row['cid'] ?? ''))));
        $cateNames = $this->cateNameMap(array_merge([intval($row['cate_id'])], $chain));
        $data = $this->saleRow($row, $cateNames, $uid, true);
        $data['description'] = (string) ($row['miaoshu'] ?? '');
        $data['content'] = (string) ($row['content'] ?? '');
        $data['tech_files'] = $this->decodeTechFiles($row['tech_files'] ?? '');
        $data['cate_path'] = $this->cateChain(intval($row['cate_id']));

        $all = $this->contactsOf(self::CONTACT_SALE, $id);
        if ($owner || $isAdmin) {
            $data['contacts'] = $all;
            $data['can_edit'] = $owner && in_array(intval($row['status']), [self::SALE_OPEN, self::SALE_OFF], true);
            $data['can_off'] = $owner && intval($row['status']) === self::SALE_OPEN;
            $data['can_sold'] = $owner && intval($row['status']) === self::SALE_OPEN;
            $data['can_relist'] = $owner && intval($row['status']) === self::SALE_OFF;
        } else {
            $data['contacts'] = array_values(array_filter($all, function ($c) {
                return intval($c['is_public']) === 1;
            }));
            $data['can_edit'] = false;
            $data['can_off'] = false;
            $data['can_sold'] = false;
            $data['can_relist'] = false;
        }
        $data['has_public_contact'] = (bool) array_filter($data['contacts'], function ($c) {
            return intval($c['is_public']) === 1;
        });
        $data['favorited'] = $uid > 0 && $this->isFavorited($uid, self::FAV_SALE, $id);

        if (intval($row['ref_goods_id'] ?? 0) > 0) {
            $g = Db::name('goods')->where('id', intval($row['ref_goods_id']))->field('id,name,sku,logoimg,price')->find();
            $data['ref_goods'] = $g ? [
                'id' => intval($g['id']),
                'name' => (string) $g['name'],
                'sku' => (string) $g['sku'],
                'image' => (string) $g['logoimg'],
            ] : null;
        } else {
            $data['ref_goods'] = null;
        }

        return dataReturn(0, 'success', $data);
    }

    /** 出售行输出 */
    private function saleRow(array $r, array $cateNames, int $uid, bool $detail = false): array
    {
        $status = intval($r['status']);
        $pics = $this->decodePics($r['pics'] ?? '');
        $price = (float) ($r['price'] ?? 0);
        $quoteType = intval($r['quote_type'] ?? ($price > 0 ? 1 : 3));
        $unit = (string) ($r['unit'] ?? '') ?: '个';
        $priceUnit = (string) ($r['price_unit'] ?? '') ?: $unit;

        $priceText = '面议';
        $totalText = '';
        if ($quoteType === 1 && $price > 0) {
            $priceText = '¥' . $this->money($price) . ' / ' . $priceUnit;
        } elseif ($quoteType === 2 && $price > 0) {
            $priceText = '整批 ' . intval($r['num'] ?? 0) . $unit . ' 共 ¥' . $this->money($price);
            $totalText = $priceText;
        }

        $cateId = intval($r['cate_id'] ?? 0);
        return [
            'id' => intval($r['id']),
            'title' => (string) $r['title'],
            'sku' => (string) ($r['sku'] ?? ''),
            'brand' => (string) ($r['brand'] ?? ''),
            'type' => intval($r['type'] ?? 1),
            'type_text' => intval($r['type'] ?? 1) === 0 ? '全新' : '二手',
            'num' => intval($r['num'] ?? 0),
            'unit' => $unit,
            'quote_type' => $quoteType,
            'quote_type_text' => [1 => '单价', 2 => '整批总价', 3 => '面议'][$quoteType] ?? '面议',
            'price' => $price,
            'price_unit' => $quoteType === 1 ? $priceUnit : '',
            'price_text' => $priceText,
            'total_text' => $totalText,
            'partial_trade' => intval($r['partial_trade'] ?? 0),
            'partial_trade_text' => intval($r['partial_trade'] ?? 0) === 1 ? '可部分交易' : '仅整批',
            'min_qty' => intval($r['min_qty'] ?? 0),
            'cate_id' => $cateId,
            'cate_name' => (string) ($cateNames[$cateId] ?? ''),
            'province' => (string) ($r['province'] ?? ''),
            'city' => (string) ($r['city'] ?? ''),
            'county' => (string) ($r['county'] ?? ''),
            'region_text' => implode(' ', array_filter([(string) ($r['province'] ?? ''), (string) ($r['city'] ?? ''), (string) ($r['county'] ?? '')])),
            'creat_time' => (string) ($r['creat_time'] ?? ''),
            'up_time' => (string) ($r['up_time'] ?? ''),
            'status' => $status,
            'status_text' => $this->saleStatusText($status),
            'views' => intval($r['views'] ?? 0),
            'collect_count' => intval($r['collect_count'] ?? 0),
            'image' => $pics[0] ?? '',
            'pics' => $pics,
            'description' => $detail ? (string) ($r['miaoshu'] ?? '') : mb_substr((string) ($r['miaoshu'] ?? ''), 0, 120, 'UTF-8'),
            'ref_goods_id' => intval($r['ref_goods_id'] ?? 0),
            'off_reason' => (string) ($r['off_reason'] ?? ''),
            'is_owner' => $uid > 0 && intval($r['uid']) === $uid,
            'source_label' => '用户出售',
        ];
    }

    public static function saleStatusText(int $status): string
    {
        return [
            self::SALE_OPEN => '在售',
            self::SALE_SOLD => '已售出',
            self::SALE_OFF => '已下架',
            self::SALE_ADMIN_OFF => '违规下架',
            0 => '待审核',
            2 => '已成交',
            3 => '已售出',
        ][$status] ?? '未知';
    }

    /** 后台列表行（含发布人、上下架原因） */
    public function saleRowAdmin(array $r, array $cates, array $users): array
    {
        $uid = intval($r['uid'] ?? 0);
        $user = $users[$uid] ?? null;
        $cateId = intval($r['cate_id'] ?? 0);
        return [
            'id' => intval($r['id']),
            'biz_type' => 'sale',
            'biz_type_text' => '用户出售',
            'title' => (string) $r['title'],
            'sku' => (string) ($r['sku'] ?? ''),
            'brand' => (string) ($r['brand'] ?? ''),
            'cate_id' => $cateId,
            'cate_name' => (string) ($cates[$cateId] ?? ''),
            'qty' => intval($r['num'] ?? 0),
            'unit' => (string) ($r['unit'] ?? '') ?: '个',
            'price' => (float) ($r['price'] ?? 0),
            'price_text' => $this->salePriceText($r),
            'status' => intval($r['status']),
            'status_text' => self::saleStatusText(intval($r['status'])),
            'views' => intval($r['views'] ?? 0),
            'collect_count' => intval($r['collect_count'] ?? 0),
            'uid' => $uid,
            'publisher' => $user
                ? ((string) ($user['nickname'] ?: $this->maskMobile((string) ($user['phone'] ?? ''))) . ' (#' . $uid . ')')
                : ('#' . $uid),
            'creat_time' => is_numeric($r['creat_time'] ?? '') ? date('Y-m-d H:i:s', intval($r['creat_time'])) : (string) ($r['creat_time'] ?? ''),
            'image' => ($this->decodePics($r['pics'] ?? ''))[0] ?? '',
            'off_reason' => (string) ($r['off_reason'] ?? ''),
            'is_violation' => intval($r['status']) === self::SALE_ADMIN_OFF,
        ];
    }

    private function salePriceText(array $r): string
    {
        $qt = intval($r['quote_type'] ?? 1);
        if ($qt === 3 || floatval($r['price'] ?? 0) <= 0) {
            return '面议';
        }
        $money = $this->money((float) $r['price']);
        if ($qt === 2) {
            return '整批 ' . intval($r['num'] ?? 0) . ((string) ($r['unit'] ?? '') ?: '个') . ' 共 ¥' . $money;
        }
        return '¥' . $money . ' / ' . ((string) ($r['price_unit'] ?? '') ?: ((string) ($r['unit'] ?? '') ?: '个'));
    }

    public function saleCateFacets(): array
    {
        try {
            $rows = Db::name('supply')->alias('s')
                ->join('goods_cate c', 'c.id = s.cate_id')
                ->where('s.status', self::SALE_OPEN)
                ->where('c.market_enabled', 1)
                ->group('s.cate_id')
                ->field('s.cate_id as id, c.name as name, COUNT(*) as num')
                ->order('num desc')
                ->limit(60)
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
        return array_map(function ($r) {
            return ['id' => intval($r['id']), 'name' => (string) $r['name'], 'num' => intval($r['num'])];
        }, $rows);
    }

    /* =====================================================================
     * 出售发布 / 状态
     * ===================================================================*/

    public function saleSave(array $param, int $uid, bool $isAdmin = false): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }

        $id = intval($param['id'] ?? 0);
        $len = function ($s) {
            return mb_strlen(trim((string) $s), 'UTF-8');
        };

        $title = trim((string) ($param['title'] ?? ''));
        $cateId = intval($param['cate_id'] ?? 0);
        $desc = trim((string) ($param['miaoshu'] ?? ($param['description'] ?? '')));
        $sku = trim((string) ($param['sku'] ?? ($param['model'] ?? '')));
        $brand = trim((string) ($param['brand'] ?? ''));
        $type = intval($param['type'] ?? 1);
        $num = intval($param['num'] ?? 0);
        $unit = trim((string) ($param['unit'] ?? '个'));
        $quoteType = intval($param['quote_type'] ?? 1);
        $price = $this->toDecimal($param['price'] ?? 0);
        $priceUnit = trim((string) ($param['price_unit'] ?? ''));
        $partial = intval($param['partial_trade'] ?? 0) === 1 ? 1 : 0;
        $minQty = intval($param['min_qty'] ?? 0);
        $content = (string) ($param['content'] ?? '');
        $refGoodsId = intval($param['ref_goods_id'] ?? 0);

        if ($len($title) < 2 || $len($title) > 60) {
            return dataReturn(1001, '商品名称需 2–60 字');
        }
        if ($len($sku) < 2 || $len($sku) > 100) {
            return dataReturn(1001, '型号需 2–100 字');
        }
        if ($len($desc) > 500) {
            return dataReturn(1001, '商品描述不能超过 500 字');
        }
        if ($len($brand) > 50) {
            return dataReturn(1001, '品牌不能超过 50 字');
        }
        if ($len($content) > 2000) {
            return dataReturn(1001, '详细说明不能超过 2000 字');
        }
        if (!in_array($type, [0, 1], true)) {
            $type = 1;
        }
        if ($num < 1 || $num > 999999999) {
            return dataReturn(1001, '可供数量需为 1–999999999 的整数');
        }
        if (!in_array($unit, self::UNITS, true)) {
            return dataReturn(1001, '库存单位不合法');
        }
        if (!in_array($quoteType, [1, 2, 3], true)) {
            return dataReturn(1001, '报价方式不合法');
        }
        if ($quoteType === 3) {
            $price = 0;
            $priceUnit = '';
        } else {
            if ($price === null || $price <= 0) {
                return dataReturn(1001, '请填写大于 0 的价格');
            }
            if ($price > 999999.99) {
                return dataReturn(1001, '价格超出范围');
            }
            if ($quoteType === 1) {
                if (!in_array($priceUnit, self::UNITS, true)) {
                    return dataReturn(1001, '请选择计价单位');
                }
            } else {
                $priceUnit = '';
            }
        }
        if ($partial === 1) {
            if ($minQty < 1 || $minQty > $num) {
                return dataReturn(1001, '最低起订量需在 1 与可供数量之间');
            }
        } else {
            $minQty = 0;
        }

        // 分类
        if ($cateId <= 0) {
            return dataReturn(1001, '请选择商品分类');
        }
        $cate = Db::name('goods_cate')->where('id', $cateId)->field('id,pid,status,market_enabled,market_pic_required,path')->find();
        if (!$cate || intval($cate['status']) !== 1 || intval($cate['market_enabled']) !== 1) {
            return dataReturn(1003, '分类不可用或已停用');
        }
        if (Db::name('goods_cate')->where('pid', $cateId)->where('status', 1)->count() > 0) {
            return dataReturn(1001, '请选择末级分类');
        }

        // 图片
        $pics = $this->normalizeUrlList($param['pics'] ?? ($param['imgs'] ?? []));
        if (count($pics) > 9) {
            return dataReturn(1001, '图片最多 9 张');
        }
        if (intval($cate['market_pic_required']) === 1 && !$pics) {
            return dataReturn(1005, '该分类发布需至少上传 1 张图片');
        }

        // 技术资料（仅 PDF，最多 5 个）
        $techFiles = $this->normalizeTechFiles($param['tech_files'] ?? []);
        if (count($techFiles) > 5) {
            return dataReturn(1006, '技术资料最多 5 个');
        }
        foreach ($techFiles as $f) {
            if (strtolower(pathinfo(parse_url($f['url'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION)) !== 'pdf') {
                return dataReturn(1006, '技术资料仅支持 PDF');
            }
        }

        // 联系方式（至少 1 个公开）
        $contacts = $this->normalizeContacts($param, $id > 0);
        if (is_array($contacts) && isset($contacts['__error'])) {
            return dataReturn(1001, $contacts['__error']);
        }
        if (!$contacts) {
            return dataReturn(1004, '请至少填写一种联系方式');
        }
        $hasPublic = false;
        foreach ($contacts as $c) {
            if (intval($c['is_public']) === 1 && trim((string) $c['value']) !== '') {
                $hasPublic = true;
            }
        }
        if (!$hasPublic) {
            return dataReturn(1004, '至少需要一个公开联系方式');
        }

        $existing = null;
        if ($id > 0) {
            $existing = Db::name('supply')->where('id', $id)->find();
            if (!$existing) {
                return dataReturn(404, '信息不存在');
            }
            if (!$isAdmin && intval($existing['uid']) !== $uid) {
                return dataReturn(403, '无权操作他人的信息');
            }
            if (!in_array(intval($existing['status']), [self::SALE_OPEN, self::SALE_OFF], true)) {
                return dataReturn(1002, intval($existing['status']) === self::SALE_ADMIN_OFF
                    ? '违规下架的信息需管理员恢复后才能编辑'
                    : '已售出的信息不可编辑');
            }
        }

        $chain = array_filter(array_map('intval', explode(',', (string) ($cate['path'] ?? $cateId))));
        $data = [
            'title' => $title,
            'miaoshu' => $desc,
            'sku' => $sku,
            'brand' => $brand,
            'type' => $type,
            'num' => $num,
            'unit' => $unit,
            'quote_type' => $quoteType,
            'price' => $quoteType === 3 ? 0 : $price,
            'price_unit' => $priceUnit,
            'partial_trade' => $partial,
            'min_qty' => $minQty,
            'pics' => json_encode($pics, JSON_UNESCAPED_UNICODE),
            'tech_files' => json_encode($techFiles, JSON_UNESCAPED_UNICODE),
            'ref_goods_id' => $refGoodsId,
            'content' => $content,
            'cate_id' => (string) $cateId,
            'cid' => json_encode($chain, JSON_UNESCAPED_UNICODE),
            'province' => (string) ($param['province'] ?? ''),
            'city' => (string) ($param['city'] ?? ''),
            'county' => (string) ($param['county'] ?? ''),
            'address' => (string) ($param['address'] ?? ''),
            'up_time' => (string) time(),
        ];

        if ($id > 0) {
            Db::name('supply')->where('id', $id)->update($data);
            $this->syncContacts(self::CONTACT_SALE, $id, $contacts);
            return dataReturn(0, '保存成功', ['id' => $id]);
        }

        $sellerId = 0;
        try {
            $sellerId = intval(Db::name('user')->where('id', $uid)->value('seller_id'));
        } catch (\Throwable $e) {
        }
        $data += [
            'uid' => $uid,
            'seller_id' => $sellerId,
            'status' => self::SALE_OPEN,
            'views' => 0,
            'collect_count' => 0,
            'ist' => 0,
            'ip' => (string) request()->ip(),
            'creat_time' => (string) time(),
            'ord' => 0,
            'sex' => 0,
            'fapiao' => 0,
            'jinkou' => 0,
            'chandi' => '',
            'dhh' => '',
            'hh' => '',
            'ctime' => '',
            'video_src' => '',
            'note' => '',
            'name' => '',
            'note1' => '',
            'off_reason' => '',
            'off_by' => 0,
        ];
        $newId = (int) Db::name('supply')->insertGetId($data);
        if (!$newId) {
            return dataReturn(1001, '发布失败，请稍后重试');
        }
        $this->syncContacts(self::CONTACT_SALE, $newId, $contacts);
        return dataReturn(0, '发布成功', ['id' => $newId]);
    }

    public function saleOff(int $id, int $uid, string $reason = ''): array
    {
        return $this->changeSaleStatus($id, $uid, self::SALE_OFF, 'off', $reason ?: '发布者下架', 1);
    }

    public function saleSold(int $id, int $uid): array
    {
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (intval($row['uid']) !== $uid) {
            return dataReturn(403, '无权操作');
        }
        if (intval($row['status']) !== self::SALE_OPEN) {
            return dataReturn(1002, '仅在售信息可标记售出');
        }
        Db::name('supply')->where('id', $id)->update([
            'status' => self::SALE_SOLD,
            'sold_time' => date('Y-m-d H:i:s'),
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已标记售出');
    }

    public function saleRelist(int $id, int $uid): array
    {
        return $this->changeSaleStatus($id, $uid, self::SALE_OPEN, 'relist', '', 1);
    }

    private function changeSaleStatus(int $id, int $uid, int $to, string $action, string $reason, int $operatorType): array
    {
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (intval($row['uid']) !== $uid) {
            return dataReturn(403, '无权操作');
        }
        $status = intval($row['status']);
        if ($to === self::SALE_OFF) {
            if ($status !== self::SALE_OPEN) {
                return dataReturn(1002, '仅在售信息可下架');
            }
            Db::name('supply')->where('id', $id)->update([
                'status' => self::SALE_OFF,
                'off_time' => date('Y-m-d H:i:s'),
                'off_by' => 1,
                'off_reason' => mb_substr($reason, 0, 255, 'UTF-8'),
                'up_time' => (string) time(),
            ]);
        } elseif ($to === self::SALE_OPEN) {
            if ($status !== self::SALE_OFF) {
                return dataReturn(1002, '仅已下架（本人下架）的信息可重新上架');
            }
            Db::name('supply')->where('id', $id)->update([
                'status' => self::SALE_OPEN,
                'off_time' => null,
                'off_by' => 0,
                'off_reason' => '',
                'up_time' => (string) time(),
            ]);
        }
        return dataReturn(0, $to === self::SALE_OPEN ? '已重新上架' : '已下架');
    }

    /** 我的出售 */
    public function mySaleList(int $uid, array $param): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        $page = max(1, intval($param['page'] ?? 1));
        $limit = max(1, min(50, intval($param['limit'] ?? 20)));
        $tab = (string) ($param['tab'] ?? 'all');

        $query = Db::name('supply')->where('uid', $uid);
        if ($tab === 'open') {
            $query->where('status', self::SALE_OPEN);
        } elseif ($tab === 'sold') {
            $query->where('status', self::SALE_SOLD);
        } elseif ($tab === 'off') {
            $query->whereIn('status', [self::SALE_OFF, self::SALE_ADMIN_OFF]);
        }
        if (!empty($param['keyword'])) {
            $kw = '%' . trim((string) $param['keyword']) . '%';
            $query->where(function ($q) use ($kw) {
                $q->whereLike('title', $kw)->whereOr('sku', 'like', $kw);
            });
        }

        $total = (clone $query)->count();
        $rows = $query->order('up_time desc, id desc')->page($page, $limit)->select()->toArray();
        $cateNames = $this->cateNameMap(array_column($rows, 'cate_id'));

        $list = [];
        foreach ($rows as $r) {
            $item = $this->saleRow($r, $cateNames, $uid);
            $item['contacts'] = $this->contactsOf(self::CONTACT_SALE, intval($r['id']));
            $item['sold_time'] = $r['sold_time'] ?? null;
            $item['off_time'] = $r['off_time'] ?? null;
            $item['off_reason'] = (string) ($r['off_reason'] ?? '');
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

    /** 我的出售：编辑回显 */
    public function mySaleEdit(int $id, int $uid): array
    {
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (intval($row['uid']) !== $uid) {
            return dataReturn(403, '无权查看');
        }
        if (!in_array(intval($row['status']), [self::SALE_OPEN, self::SALE_OFF], true)) {
            return dataReturn(1002, '当前状态不可编辑');
        }
        $cateNames = $this->cateNameMap(array_merge([intval($row['cate_id'])], array_map('intval', explode(',', (string) ($row['cid'] ?? '')))));
        $data = $this->saleRow($row, $cateNames, $uid, true);
        $data['description'] = (string) ($row['miaoshu'] ?? '');
        $data['content'] = (string) ($row['content'] ?? '');
        $data['tech_files'] = $this->decodeTechFiles($row['tech_files'] ?? '');
        $data['contacts'] = $this->contactsOf(self::CONTACT_SALE, $id);
        $data['cate_path'] = $this->cateChain(intval($row['cate_id']));
        $data['province'] = (string) ($row['province'] ?? '');
        $data['city'] = (string) ($row['city'] ?? '');
        $data['county'] = (string) ($row['county'] ?? '');
        $data['address'] = (string) ($row['address'] ?? '');
        return dataReturn(0, 'success', $data);
    }

    /* =====================================================================
     * 联系方式
     * ===================================================================*/

    /**
     * 归一化联系方式。
     * 返回 [type => ['type','value','is_public']]；错误返回 ['__error' => msg]。
     * $keepWhenAbsent=true 时，若请求未携带 contacts 且不是显式清空，保留原有（用于兼容旧客户端）。
     */
    public function normalizeContacts(array $param, bool $keepWhenAbsent = false): array
    {
        $raw = $param['contacts'] ?? null;
        if ($raw === null && $keepWhenAbsent) {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                parse_str($raw, $decoded);
            }
            $raw = $decoded;
        }
        $out = [];
        if (is_array($raw)) {
            foreach ($raw as $c) {
                if (!is_array($c)) {
                    continue;
                }
                $type = intval($c['type'] ?? 0);
                $value = trim((string) ($c['value'] ?? ''));
                if (!isset(self::CONTACT_TYPES[$type]) || $value === '') {
                    continue;
                }
                if (mb_strlen($value, 'UTF-8') > 100) {
                    return ['__error' => '联系方式内容过长'];
                }
                $isPublic = intval($c['is_public'] ?? 0) === 1 ? 1 : 0;
                $out[$type] = ['type' => $type, 'value' => $value, 'is_public' => $isPublic];
            }
        }
        // 兼容旧表单 tel/wechat/qq（视为发布者主动提交，默认公开）
        $legacy = [1 => 'tel', 2 => 'wechat', 3 => 'qq'];
        foreach ($legacy as $type => $key) {
            if (!isset($out[$type])) {
                $v = trim((string) ($param[$key] ?? ''));
                if ($v !== '') {
                    $out[$type] = ['type' => $type, 'value' => $v, 'is_public' => 1];
                }
            }
        }
        return $out;
    }

    public function syncContacts(int $bizType, int $bizId, array $contacts): void
    {
        try {
            Db::name('market_contact')->where('biz_type', $bizType)->where('biz_id', $bizId)->delete();
            $now = date('Y-m-d H:i:s');
            foreach ($contacts as $c) {
                if (!is_array($c) || !isset($c['type'])) {
                    continue;
                }
                Db::name('market_contact')->insert([
                    'biz_type' => $bizType,
                    'biz_id' => $bizId,
                    'type' => intval($c['type']),
                    'value' => (string) $c['value'],
                    'is_public' => intval($c['is_public'] ?? 0) === 1 ? 1 : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } catch (\Throwable $e) {
            Log::record('[market_contact] ' . $e->getMessage(), 'warning');
        }
    }

    public function contactsOf(int $bizType, int $bizId, bool $publicOnly = false): array
    {
        try {
            $q = Db::name('market_contact')
                ->where('biz_type', $bizType)
                ->where('biz_id', $bizId);
            if ($publicOnly) {
                $q->where('is_public', 1);
            }
            $rows = $q->order('type asc')->select()->toArray();
        } catch (\Throwable $e) {
            return [];
        }
        return array_map(function ($r) {
            return [
                'type' => intval($r['type']),
                'type_text' => self::CONTACT_TYPES[intval($r['type'])] ?? '',
                'value' => (string) $r['value'],
                'is_public' => intval($r['is_public']),
            ];
        }, $rows);
    }

    /** 详情页只取公开联系方式 */
    public function publicContacts(int $bizType, int $bizId): array
    {
        return $this->contactsOf($bizType, $bizId, true);
    }

    /* =====================================================================
     * 收藏
     * ===================================================================*/

    public function favoriteToggle(array $param, int $uid): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        $bizType = intval($param['biz_type'] ?? 0);
        $bizId = intval($param['biz_id'] ?? ($param['id'] ?? 0));
        if (!in_array($bizType, [self::FAV_CLEARANCE, self::FAV_SALE, self::FAV_PURCHASE], true) || $bizId <= 0) {
            return dataReturn(1001, '参数错误');
        }

        if ($bizType === self::FAV_CLEARANCE) {
            $goods = Db::name('goods')->where('id', $bizId)->where('is_del', 2)->field('id,name,logoimg,price')->find();
            if (!$goods) {
                return dataReturn(404, '商品不存在');
            }
            $exists = Db::name('user_collection')->where('user_id', $uid)->where('goods_id', $bizId)->find();
            if ($exists) {
                Db::name('user_collection')->where('id', $exists['id'])->delete();
                Db::name('goods')->where('id', $bizId)->update(['collects' => Db::raw('GREATEST(collects - 1, 0)')]);
                $favorited = false;
            } else {
                Db::name('user_collection')->insert([
                    'user_id' => $uid,
                    'goods_id' => $bizId,
                    'goods_name' => (string) $goods['name'],
                    'goods_pic' => (string) $goods['logoimg'],
                    'price' => $goods['price'],
                    'create_time' => date('Y-m-d H:i:s'),
                ]);
                Db::name('goods')->where('id', $bizId)->update(['collects' => Db::raw('collects + 1')]);
                $favorited = true;
            }
            $count = intval(Db::name('user_collection')->where('goods_id', $bizId)->count());
            Db::name('goods')->where('id', $bizId)->update(['collects' => $count]);
            return dataReturn(0, $favorited ? '收藏成功' : '已取消收藏', [
                'favorited' => $favorited,
                'collect_count' => $count,
            ]);
        }

        $table = $bizType === self::FAV_SALE ? 'supply' : 'purchase';
        $row = Db::name($table)->where('id', $bizId)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (intval($row['status']) !== 1) {
            return dataReturn(1002, '该信息当前不可收藏');
        }

        $exists = Db::name('market_favorite')
            ->where('user_id', $uid)->where('biz_type', $bizType)->where('biz_id', $bizId)->find();
        if ($exists) {
            Db::transaction(function () use ($uid, $bizType, $bizId, $table, $exists) {
                Db::name('market_favorite')->where('id', $exists['id'])->delete();
                Db::name($table)->where('id', $bizId)->update(['collect_count' => Db::raw('GREATEST(collect_count - 1, 0)')]);
            });
            $favorited = false;
        } else {
            Db::transaction(function () use ($uid, $bizType, $bizId, $table) {
                Db::name('market_favorite')->insert([
                    'user_id' => $uid,
                    'biz_type' => $bizType,
                    'biz_id' => $bizId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                Db::name($table)->where('id', $bizId)->update(['collect_count' => Db::raw('collect_count + 1')]);
            });
            $favorited = true;
        }
        $count = intval(Db::name('market_favorite')->where('biz_type', $bizType)->where('biz_id', $bizId)->count());
        Db::name($table)->where('id', $bizId)->update(['collect_count' => $count]);
        return dataReturn(0, $favorited ? '收藏成功' : '已取消收藏', [
            'favorited' => $favorited,
            'collect_count' => $count,
        ]);
    }

    public function isFavorited(int $uid, int $bizType, int $bizId): bool
    {
        if ($uid <= 0) {
            return false;
        }
        try {
            if ($bizType === self::FAV_CLEARANCE) {
                return Db::name('user_collection')->where('user_id', $uid)->where('goods_id', $bizId)->count() > 0;
            }
            return Db::name('market_favorite')
                ->where('user_id', $uid)->where('biz_type', $bizType)->where('biz_id', $bizId)->count() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** 我的收藏（三类聚合） */
    public function favoriteMyList(int $uid, array $param): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        $page = max(1, intval($param['page'] ?? 1));
        $limit = max(1, min(50, intval($param['limit'] ?? 20)));
        $type = (string) ($param['type'] ?? 'all');
        $types = $type === 'all' ? [self::FAV_CLEARANCE, self::FAV_SALE, self::FAV_PURCHASE] : [intval($type)];
        $types = array_values(array_filter($types, function ($t) {
            return in_array($t, [self::FAV_CLEARANCE, self::FAV_SALE, self::FAV_PURCHASE], true);
        }));

        $items = [];
        if (in_array(self::FAV_CLEARANCE, $types, true)) {
            $rows = Db::name('user_collection')->alias('f')
                ->leftJoin('goods g', 'g.id = f.goods_id')
                ->leftJoin('clearance c', 'c.goods_id = f.goods_id AND c.deleted_at IS NULL')
                ->where('f.user_id', $uid)
                ->field('f.id,f.goods_id,f.goods_name,f.goods_pic,f.price,f.create_time,g.is_del,g.is_show,g.status as gstatus,g.collects,c.discount_rate,c.condition_desc')
                ->select()->toArray();
            foreach ($rows as $r) {
                $available = intval($r['is_del']) === 2 && intval($r['gstatus']) === 2 && intval($r['is_show']) === 1;
                $items[] = [
                    'fav_id' => intval($r['id']),
                    'biz_type' => self::FAV_CLEARANCE,
                    'type_text' => '商城清仓',
                    'biz_id' => intval($r['goods_id']),
                    'title' => (string) $r['goods_name'],
                    'image' => (string) $r['goods_pic'],
                    'price' => (float) $r['price'],
                    'price_text' => '¥' . $this->money((float) $r['price']),
                    'status' => $available ? 1 : 0,
                    'status_text' => $available ? '在售' : '商品已下架',
                    'disabled' => !$available,
                    'collect_count' => intval($r['collects'] ?? 0),
                    'created_at' => (string) $r['create_time'],
                    'url' => '/goods/' . intval($r['goods_id']),
                ];
            }
        }
        if (in_array(self::FAV_SALE, $types, true)) {
            $q = Db::name('market_favorite')->alias('f')
                ->join('supply s', 's.id = f.biz_id')
                ->where('f.user_id', $uid)->where('f.biz_type', self::FAV_SALE)
                ->field('f.id as fav_id,f.created_at,s.*');
            $blocked = $this->blockedUids($uid);
            if ($blocked) {
                $q->whereNotIn('s.uid', $blocked);
            }
            $rows = $q->select()->toArray();
            foreach ($rows as $r) {
                $item = $this->saleRow($r, $this->cateNameMap([intval($r['cate_id'])]), $uid);
                $items[] = [
                    'fav_id' => intval($r['fav_id']),
                    'biz_type' => self::FAV_SALE,
                    'type_text' => '用户出售',
                    'biz_id' => intval($r['id']),
                    'title' => $item['title'],
                    'image' => $item['image'],
                    'price' => $item['price'],
                    'price_text' => $item['price_text'],
                    'status' => $item['status'],
                    'status_text' => $item['status_text'],
                    'disabled' => $item['status'] !== self::SALE_OPEN,
                    'collect_count' => $item['collect_count'],
                    'created_at' => (string) $r['created_at'],
                    'url' => '/market/sale/' . intval($r['id']),
                ];
            }
        }
        if (in_array(self::FAV_PURCHASE, $types, true)) {
            $q = Db::name('market_favorite')->alias('f')
                ->join('purchase p', 'p.id = f.biz_id')
                ->where('f.user_id', $uid)->where('f.biz_type', self::FAV_PURCHASE)
                ->field('f.id as fav_id,f.created_at,p.id,p.uid,p.title,p.product_name,p.model,p.brand,p.qty,p.unit,p.status,p.pics,p.budget_min,p.budget_max,p.collect_count');
            $blocked = $this->blockedUids($uid);
            if ($blocked) {
                $q->whereNotIn('p.uid', $blocked);
            }
            $rows = $q->select()->toArray();
            foreach ($rows as $r) {
                $pics = $this->decodePics($r['pics'] ?? '');
                $budget = '';
                if ($r['budget_min'] !== null || $r['budget_max'] !== null) {
                    $budget = '¥' . $this->money((float) ($r['budget_min'] ?? 0)) . ' – ¥' . $this->money((float) ($r['budget_max'] ?? 0));
                } else {
                    $budget = '预算面议';
                }
                $items[] = [
                    'fav_id' => intval($r['fav_id']),
                    'biz_type' => self::FAV_PURCHASE,
                    'type_text' => '用户求购',
                    'biz_id' => intval($r['id']),
                    'title' => (string) ($r['title'] ?: $r['product_name']),
                    'image' => $pics[0] ?? '',
                    'price' => 0,
                    'price_text' => $budget,
                    'status' => intval($r['status']),
                    'status_text' => PurchaseService::statusTextStatic(intval($r['status'])),
                    'disabled' => intval($r['status']) !== 1,
                    'collect_count' => intval($r['collect_count'] ?? 0),
                    'created_at' => (string) $r['created_at'],
                    'url' => '/purchase/' . intval($r['id']),
                ];
            }
        }

        usort($items, function ($a, $b) {
            return strcmp((string) $b['created_at'], (string) $a['created_at']);
        });
        $total = count($items);
        $slice = array_slice($items, ($page - 1) * $limit, $limit);

        return dataReturn(0, 'success', [
            'list' => $slice,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
        ]);
    }

    /* =====================================================================
     * 屏蔽
     * ===================================================================*/

    public function blockAdd(int $uid, int $blockedUserId): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        if ($blockedUserId <= 0 || $blockedUserId === $uid) {
            return dataReturn(1001, '不能屏蔽自己');
        }
        if (!Db::name('user')->where('id', $blockedUserId)->count()) {
            return dataReturn(404, '用户不存在');
        }
        $exists = Db::name('market_block')->where('user_id', $uid)->where('blocked_user_id', $blockedUserId)->find();
        if (!$exists) {
            Db::name('market_block')->insert([
                'user_id' => $uid,
                'blocked_user_id' => $blockedUserId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return dataReturn(0, '已屏蔽');
    }

    public function blockRemove(int $uid, int $blockedUserId): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        Db::name('market_block')->where('user_id', $uid)->where('blocked_user_id', $blockedUserId)->delete();
        return dataReturn(0, '已解除屏蔽');
    }

    public function blockMyList(int $uid, array $param): array
    {
        if ($uid <= 0) {
            return dataReturn(401, '请先登录');
        }
        $page = max(1, intval($param['page'] ?? 1));
        $limit = max(1, min(50, intval($param['limit'] ?? 20)));
        $query = Db::name('market_block')->alias('b')
            ->leftJoin('user u', 'u.id = b.blocked_user_id')
            ->where('b.user_id', $uid)
            ->field('b.id,b.blocked_user_id,b.created_at,u.nickname,u.phone as mobile,u.avatar');
        $total = (clone $query)->count();
        $rows = $query->order('b.id desc')->page($page, $limit)->select()->toArray();
        $list = array_map(function ($r) {
            return [
                'id' => intval($r['id']),
                'blocked_user_id' => intval($r['blocked_user_id']),
                'nickname' => (string) ($r['nickname'] ?? ''),
                'mobile' => $this->maskMobile((string) ($r['mobile'] ?? '')),
                'avatar' => (string) ($r['avatar'] ?? ''),
                'created_at' => (string) $r['created_at'],
            ];
        }, $rows);
        return dataReturn(0, 'success', [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
        ]);
    }

    public function blockedUids(int $uid): array
    {
        if ($uid <= 0) {
            return [];
        }
        try {
            return array_map('intval', Db::name('market_block')->where('user_id', $uid)->column('blocked_user_id'));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function applyBlock($query, int $uid, string $alias = ''): void
    {
        if ($uid <= 0) {
            return;
        }
        $blocked = $this->blockedUids($uid);
        if ($blocked) {
            $query->whereNotIn(($alias ? $alias . '.' : '') . 'uid', $blocked);
        }
    }

    /* =====================================================================
     * 混合搜索 / 推荐
     * ===================================================================*/

    public function search(array $param, int $uid = 0): array
    {
        $keyword = trim((string) ($param['keyword'] ?? ''));
        $type = (string) ($param['type'] ?? 'all');
        $limit = max(1, min(50, intval($param['limit'] ?? 20)));
        if (mb_strlen($keyword, 'UTF-8') < 2 && intval($param['cate_id'] ?? 0) <= 0) {
            return dataReturn(1001, '关键词至少 2 个字');
        }
        $groups = [];
        $want = function ($t) use ($type) {
            return $type === 'all' || $type === $t;
        };

        if ($want('clearance')) {
            $p = [
                'keyword' => $keyword,
                'cate_id' => intval($param['cate_id'] ?? 0),
                'page' => max(1, intval($param['page_clearance'] ?? 1)),
                'limit' => $limit,
                'sort' => in_array(($param['sort'] ?? ''), ['price_asc', 'price_desc'], true) ? $param['sort'] : 'new',
            ];
            $data = ClearanceService::query($p);
            $groups[] = [
                'type' => 'clearance',
                'label' => '商城清仓',
                'total' => intval($data['total'] ?? 0),
                'list' => array_map(function ($it) {
                    return [
                        'id' => intval($it['id']),
                        'title' => (string) $it['name'],
                        'sku' => (string) $it['sku'],
                        'image' => (string) $it['image'],
                        'price_text' => '¥' . $it['clearance_price'],
                        'original_price' => $it['original_price'],
                        'clearance_price' => $it['clearance_price'],
                        'discount_text' => $it['discount_text'],
                        'status' => '在售',
                        'url' => '/goods/' . intval($it['id']),
                    ];
                }, $data['list'] ?? []),
                'page' => $p['page'],
                'last_page' => intval($data['last_page'] ?? 1),
            ];
        }

        if ($want('sale')) {
            $p = [
                'keyword' => $keyword,
                'cate_id' => intval($param['cate_id'] ?? 0),
                'page' => max(1, intval($param['page_sale'] ?? 1)),
                'limit' => $limit,
                'sort' => in_array(($param['sort'] ?? ''), ['price_asc', 'price_desc'], true) ? $param['sort'] : 'new',
            ];
            $data = $this->saleQuery($p, $uid);
            $groups[] = [
                'type' => 'sale',
                'label' => '用户出售',
                'total' => $data['total'],
                'list' => array_map(function ($it) {
                    return [
                        'id' => $it['id'],
                        'title' => $it['title'],
                        'sku' => $it['sku'],
                        'brand' => $it['brand'],
                        'image' => $it['image'],
                        'price_text' => $it['price_text'],
                        'qty_text' => $it['num'] . $it['unit'],
                        'region_text' => $it['region_text'],
                        'views' => $it['views'],
                        'collect_count' => $it['collect_count'],
                        'url' => '/market/sale/' . $it['id'],
                    ];
                }, $data['list']),
                'page' => $data['page'],
                'last_page' => $data['last_page'],
            ];
        }

        if ($want('purchase')) {
            $p = [
                'keyword' => $keyword,
                'cid' => intval($param['cate_id'] ?? 0),
                'page' => max(1, intval($param['page_purchase'] ?? 1)),
                'limit' => $limit,
                'sort' => in_array(($param['sort'] ?? ''), ['budget_asc', 'budget_desc'], true) ? $param['sort'] : 'new',
            ];
            $res = (new PurchaseService())->publicList($p, $uid);
            $data = $res['data'] ?? [];
            $groups[] = [
                'type' => 'purchase',
                'label' => '用户求购',
                'total' => intval($data['total'] ?? 0),
                'list' => array_map(function ($it) {
                    return [
                        'id' => $it['id'],
                        'title' => $it['title'],
                        'sku' => $it['model'],
                        'brand' => $it['brand'],
                        'image' => $it['image'],
                        'price_text' => $it['budget_text'] ?? '',
                        'qty_text' => intval($it['qty']) . ($it['unit'] ?? '个'),
                        'region_text' => $it['region_text'] ?? '',
                        'views' => $it['views'] ?? 0,
                        'collect_count' => $it['collect_count'] ?? 0,
                        'url' => '/purchase/' . $it['id'],
                    ];
                }, $data['list'] ?? []),
                'page' => $p['page'],
                'last_page' => intval($data['last_page'] ?? 1),
            ];
        }

        return dataReturn(0, 'success', ['groups' => $groups, 'keyword' => $keyword]);
    }

    public function recommend(int $uid = 0, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $out = ['clearance' => [], 'sale' => [], 'purchase' => [], 'hot' => []];

        $data = ClearanceService::query(['limit' => $limit, 'page' => 1, 'sort' => 'featured']);
        $out['clearance'] = $data['list'] ?? [];

        $sale = $this->saleQuery(['limit' => $limit, 'page' => 1], $uid);
        $out['sale'] = $sale['list'];

        $p = (new PurchaseService())->publicList(['limit' => $limit, 'page' => 1], $uid);
        $out['purchase'] = $p['data']['list'] ?? [];

        $hot = $this->saleQuery(['limit' => $limit, 'page' => 1, 'sort' => 'hot'], $uid);
        $out['hot'] = $hot['list'];

        return dataReturn(0, 'success', $out);
    }

    /* =====================================================================
     * 日志 / 通知
     * ===================================================================*/

    public function notify(int $userId, string $title, string $content, int $bizType = 0, int $bizId = 0, string $action = ''): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            Db::name('user_messages')->insert([
                'user_id' => $userId,
                'title' => mb_substr($title, 0, 100, 'UTF-8'),
                'content' => $content,
                'sender_id' => 0,
                'sender_name' => '系统',
                'message_type' => 'market',
                'is_read' => 0,
                'priority' => 3,
                'extra_data' => json_encode(['biz_type' => $bizType, 'biz_id' => $bizId, 'action' => $action], JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            Log::record('[market_notify] ' . $e->getMessage(), 'warning');
        }
    }

    /* =====================================================================
     * 工具
     * ===================================================================*/

    public function decodePics($raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter($raw));
        }
        $raw = (string) $raw;
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter($decoded));
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function normalizeUrlList($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            } else {
                $raw = $raw === '' ? [] : explode(',', $raw);
            }
        }
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', $raw)));
    }

    public function normalizeTechFiles($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $decoded = preg_split('/[\r\n,]+/', $raw) ?: [];
            }
            $raw = $decoded;
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $f) {
            if (is_string($f)) {
                $url = trim($f);
                $name = basename(parse_url($url, PHP_URL_PATH) ?: '');
            } elseif (is_array($f)) {
                $url = trim((string) ($f['url'] ?? ''));
                $name = trim((string) ($f['name'] ?? ''));
                if ($name === '') {
                    $name = basename(parse_url($url, PHP_URL_PATH) ?: '');
                }
            } else {
                continue;
            }
            if ($url !== '') {
                $out[] = ['url' => $url, 'name' => $name, 'type' => 'PDF'];
            }
        }
        return $out;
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
        if ($v === null || $v === '' || !is_numeric($v)) {
            return null;
        }
        return round((float) $v, 2);
    }

    public function money(float $n): string
    {
        return number_format($n, 2, '.', '');
    }

    private function maskMobile(string $mobile): string
    {
        if (strlen($mobile) >= 7) {
            return substr($mobile, 0, 3) . '****' . substr($mobile, -4);
        }
        return $mobile;
    }

    /** 来源标签统一定义 */
    public static function sourceLabels(): array
    {
        return ['clearance' => '商城清仓', 'sale' => '用户出售', 'purchase' => '用户求购'];
    }
}
