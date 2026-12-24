<?php
// +----------------------------------------------------------------------
// | 后台：信息管理
// | 文档：docs/prd/电子元件交易模块-PRD.md 第 13 章
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\common\service\MarketService;
use app\common\service\PurchaseService;
use think\facade\Db;
use think\facade\Log;

class MarketAdminService
{
    /* ============================ 内容管理 ============================ */

    public function contentList(array $param): array
    {
        $tab = (string) ($param['tab'] ?? 'sale');
        return $tab === 'purchase' ? $this->purchaseList($param) : $this->saleList($param);
    }

    private function pageArgs(array $param): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = max(1, min(100, intval($param['limit'] ?? 20)));
        return [$page, $limit];
    }

    private function applyCommon($query, array $param, string $alias = '', array $keywordFields = []): void
    {
        $p = $alias ? $alias . '.' : '';
        $kw = trim((string) ($param['keyword'] ?? ''));
        if ($kw !== '' && $keywordFields) {
            $like = '%' . $kw . '%';
            $query->where(function ($q) use ($like, $p, $keywordFields) {
                foreach ($keywordFields as $i => $f) {
                    if ($i === 0) {
                        $q->whereLike($p . $f, $like);
                    } else {
                        $q->whereOr($p . $f, 'like', $like);
                    }
                }
            });
        }
        if (!empty($param['cate_id'])) {
            $query->where($p . 'cate_id', intval($param['cate_id']));
        }
        if (isset($param['status']) && $param['status'] !== '') {
            $query->where($p . 'status', intval($param['status']));
        }
        if (!empty($param['uid'])) {
            $query->where($p . 'uid', intval($param['uid']));
        }
        if (!empty($param['date_from'])) {
            $query->where($p . 'creat_time', '>=', (string) strtotime((string) $param['date_from']));
        }
        if (!empty($param['date_to'])) {
            $query->where($p . 'creat_time', '<=', (string) (strtotime((string) $param['date_to']) + 86399));
        }
        if (!empty($param['violation'])) {
            $query->where($p . 'status', 5);
        }
    }

    private function saleList(array $param): array
    {
        [$page, $limit] = $this->pageArgs($param);
        $query = Db::name('supply')->alias('s');
        $this->applyCommon($query, $param, 's', ['title', 'sku', 'brand', 'miaoshu']);
        $total = (clone $query)->count();
        $rows = $query->field('s.*')->order('s.id desc')->page($page, $limit)->select()->toArray();

        $uids = array_unique(array_column($rows, 'uid'));
        $users = $uids ? Db::name('user')->whereIn('id', $uids)->column('nickname,phone', 'id') : [];
        $cates = Db::name('goods_cate')->column('name', 'id');

        $ms = new MarketService();
        $list = [];
        foreach ($rows as $r) {
            $item = $ms->saleRowAdmin($r, $cates, $users);
            $list[] = $item;
        }
        return ['list' => $list, 'total' => $total, 'page' => $page, 'limit' => $limit, 'last_page' => (int) ceil($total / $limit)];
    }

    private function purchaseList(array $param): array
    {
        [$page, $limit] = $this->pageArgs($param);
        $query = Db::name('purchase')->alias('p');
        $subTab = (string) ($param['sub_tab'] ?? '');
        if ($subTab !== '' && $subTab !== 'all') {
            unset($param['status']);
        }
        $this->applyCommon($query, $param, 'p', ['title', 'product_name', 'brand', 'model', 'note']);
        switch ($subTab) {
            case 'wait':
                $query->whereIn('p.status', [0, 3]);
                break;
            case 'open':
                $query->where('p.status', 1);
                break;
            case 'closed':
                $query->where('p.status', 4);
                break;
            case 'done':
                $query->where('p.status', 2);
                break;
            case 'violation':
                $query->where('p.status', 5);
                break;
            case 'recycle':
                $query->where('p.status', 9);
                break;
        }
        $total = (clone $query)->count();
        $rows = $query->field('p.*')->order('p.id desc')->page($page, $limit)->select()->toArray();

        $uids = array_unique(array_column($rows, 'uid'));
        $users = $uids ? Db::name('user')->whereIn('id', $uids)->column('nickname,phone', 'id') : [];
        $cates = Db::name('goods_cate')->column('name', 'id');

        $list = [];
        foreach ($rows as $r) {
            $pics = (new MarketService())->decodePics($r['pics'] ?? '');
            $cateIds = array_filter(array_map('intval', explode('|', (string) ($r['cate_id'] ?? ''))));
            $leaf = $cateIds ? end($cateIds) : 0;
            $status = intval($r['status']);
            $list[] = [
                'id' => intval($r['id']),
                'biz_type' => 'purchase',
                'biz_type_text' => '用户求购',
                'title' => (string) $r['title'],
                'sku' => (string) ($r['model'] ?? ''),
                'brand' => (string) ($r['brand'] ?? ''),
                'cate_id' => $leaf,
                'cate_name' => (string) ($cates[$leaf] ?? ''),
                'qty' => intval($r['qty'] ?? 0),
                'unit' => (string) ($r['unit'] ?? '') ?: '个',
                'price' => $r['budget_min'] !== null ? (float) $r['budget_min'] : 0,
                'price_text' => $this->purchaseBudgetText($r['budget_min'] ?? null, $r['budget_max'] ?? null),
                'status' => $status,
                'status_text' => PurchaseService::statusTextStatic($status),
                'views' => intval($r['views'] ?? 0),
                'collect_count' => intval($r['collect_count'] ?? 0),
                'uid' => intval($r['uid']),
                'publisher' => $this->userLabel($users[intval($r['uid'])] ?? null, intval($r['uid'])),
                'creat_time' => $this->timeText($r['creat_time'] ?? ''),
                'image' => $pics[0] ?? '',
                'off_reason' => (string) ($r['off_reason'] ?? ''),
                'is_violation' => $status === 5,
            ];
        }
        return ['list' => $list, 'total' => $total, 'page' => $page, 'limit' => $limit, 'last_page' => (int) ceil($total / $limit)];
    }

    public function detail(string $bizType, int $id): array
    {
        $ms = new MarketService();
        if ($bizType === 'purchase') {
            $row = Db::name('purchase')->where('id', $id)->find();
            if (!$row) {
                return dataReturn(404, '信息不存在');
            }
            $cates = Db::name('goods_cate')->column('name', 'id');
            $cateIds = array_filter(array_map('intval', explode('|', (string) ($row['cate_id'] ?? ''))));
            $leaf = $cateIds ? end($cateIds) : 0;
            $row['cate_name'] = (string) ($cates[$leaf] ?? '');
            $row['contacts'] = $ms->contactsOf(MarketService::CONTACT_PURCHASE, $id);
            $row['tech_files'] = json_decode((string) ($row['tech_files'] ?? '[]'), true) ?: [];
            $row['pics'] = $ms->decodePics($row['pics'] ?? '');
            $row['status_text'] = PurchaseService::statusTextStatic(intval($row['status']));
            $row['biz_type'] = 'purchase';
            return dataReturn(0, 'success', $row);
        }
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        $cates = Db::name('goods_cate')->column('name', 'id');
        $row['cate_name'] = (string) ($cates[intval($row['cate_id'])] ?? '');
        $row['contacts'] = $ms->contactsOf(MarketService::CONTACT_SALE, $id);
        $row['tech_files'] = json_decode((string) ($row['tech_files'] ?? '[]'), true) ?: [];
        $row['pics'] = $ms->decodePics($row['pics'] ?? '');
        $row['price_text'] = $this->salePriceText($row);
        $row['status_text'] = MarketService::saleStatusText(intval($row['status']));
        $row['biz_type'] = 'sale';
        return dataReturn(0, 'success', $row);
    }

    public function edit(array $param, int $operatorId): array
    {
        $bizType = (string) ($param['biz_type'] ?? 'sale');
        $id = intval($param['id'] ?? 0);
        if ($id <= 0) {
            return dataReturn(1001, '缺少信息 id');
        }
        if ($bizType === 'purchase') {
            $row = Db::name('purchase')->where('id', $id)->find();
            if (!$row) {
                return dataReturn(404, '信息不存在');
            }
            $res = (new PurchaseService())->save($param, intval($row['uid']), true);
            return $res;
        }
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        $res = (new MarketService())->saleSave($param, intval($row['uid']), true);
        return $res;
    }

    public function off(string $bizType, int $id, int $operatorId, string $reason): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason, 'UTF-8') < 5) {
            return dataReturn(1001, '下架原因至少 5 个字');
        }
        $ms = new MarketService();
        if ($bizType === 'purchase') {
            return (new PurchaseService())->adminOff($id, $operatorId, $reason);
        }
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (!in_array(intval($row['status']), [1, 4], true)) {
            return dataReturn(1002, '当前状态不可下架');
        }
        Db::name('supply')->where('id', $id)->update([
            'status' => MarketService::SALE_ADMIN_OFF,
            'off_time' => date('Y-m-d H:i:s'),
            'off_by' => 2,
            'off_reason' => mb_substr($reason, 0, 255, 'UTF-8'),
            'up_time' => (string) time(),
        ]);
        $ms->notify(
            intval($row['uid']),
            '您的出售信息已被下架',
            '对象：' . (string) $row['title'] . '<br>时间：' . date('Y-m-d H:i:s')
            . '<br>原因：' . htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') . '<br>如需恢复请联系平台管理员。',
            MarketService::LOG_SALE,
            $id,
            'off'
        );
        return dataReturn(0, '已下架');
    }

    public function restore(string $bizType, int $id, int $operatorId, string $reason = ''): array
    {
        $ms = new MarketService();
        if ($bizType === 'purchase') {
            return (new PurchaseService())->adminRestore($id, $operatorId, $reason);
        }
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (!in_array(intval($row['status']), [MarketService::SALE_OFF, MarketService::SALE_ADMIN_OFF], true)) {
            return dataReturn(1002, '当前状态不可恢复（已售出不可直接恢复）');
        }
        Db::name('supply')->where('id', $id)->update([
            'status' => MarketService::SALE_OPEN,
            'off_time' => null,
            'off_by' => 0,
            'off_reason' => '',
            'up_time' => (string) time(),
        ]);
        $ms->notify(
            intval($row['uid']),
            '您的出售信息已恢复',
            '对象：' . (string) $row['title'] . '<br>时间：' . date('Y-m-d H:i:s') . '<br>当前状态：在售',
            MarketService::LOG_SALE,
            $id,
            'restore'
        );
        return dataReturn(0, '已恢复');
    }

    public function mark(string $bizType, int $id, int $operatorId): array
    {
        if ($bizType === 'purchase') {
            $row = Db::name('purchase')->where('id', $id)->find();
            if (!$row) {
                return dataReturn(404, '信息不存在');
            }
            $res = (new PurchaseService())->markDone($id, intval($row['uid']), true);
            return $res;
        }
        $row = Db::name('supply')->where('id', $id)->find();
        if (!$row) {
            return dataReturn(404, '信息不存在');
        }
        if (intval($row['status']) !== MarketService::SALE_OPEN) {
            return dataReturn(1002, '仅在售信息可标记售出');
        }
        Db::name('supply')->where('id', $id)->update([
            'status' => MarketService::SALE_SOLD,
            'sold_time' => date('Y-m-d H:i:s'),
            'up_time' => (string) time(),
        ]);
        return dataReturn(0, '已标记售出');
    }

    /** 求购状态操作：关闭 / 开放 / 回收站 / 恢复 / 永久删除（原「求购管理」页功能） */
    public function purchaseAction(array $param): array
    {
        $id = intval($param['id'] ?? 0);
        $action = (string) ($param['action'] ?? '');
        if ($id <= 0) {
            return dataReturn(1001, '缺少信息 id');
        }
        $svc = new PurchaseService();
        switch ($action) {
            case 'close':
                return $svc->close($id, 0, true);
            case 'reopen':
                return $svc->reopen($id, 0, true);
            case 'recycle':
                return $svc->recycle($id, 0, true);
            case 'restore':
                return $svc->restore($id, 0, true);
            case 'forceDelete':
                return $svc->forceDelete($id, 0, true);
        }
        return dataReturn(1001, '不支持的操作');
    }

    /* ============================ 工具 ============================ */

    private function userLabel($user, int $uid): string
    {
        if (!$user) {
            return '#' . $uid;
        }
        return (string) ($user['nickname'] ?: $this->maskMobile((string) ($user['phone'] ?? ''))) . ' (#' . $uid . ')';
    }

    private function maskMobile(string $mobile): string
    {
        return strlen($mobile) >= 7 ? substr($mobile, 0, 3) . '****' . substr($mobile, -4) : $mobile;
    }

    private function timeText($v): string
    {
        return is_numeric($v) ? date('Y-m-d H:i:s', intval($v)) : (string) $v;
    }

    private function purchaseBudgetText($min, $max): string
    {
        $min = $min !== null && $min !== '' ? (float) $min : null;
        $max = $max !== null && $max !== '' ? (float) $max : null;
        if ($min === null && $max === null) {
            return '面议';
        }
        if ($min !== null && $max !== null) {
            return number_format($min, 2, '.', '') . ' – ' . number_format($max, 2, '.', '');
        }
        return $min !== null ? ('≥ ' . number_format($min, 2, '.', '')) : ('≤ ' . number_format((float) $max, 2, '.', ''));
    }

    private function salePriceText(array $r): string
    {
        $qt = intval($r['quote_type'] ?? 1);
        if ($qt === 3 || floatval($r['price'] ?? 0) <= 0) {
            return '面议';
        }
        $money = number_format((float) $r['price'], 2, '.', '');
        if ($qt === 2) {
            return '整批 ' . intval($r['num'] ?? 0) . (string) ($r['unit'] ?: '个') . ' 共 ¥' . $money;
        }
        return '¥' . $money . ' / ' . ((string) ($r['price_unit'] ?? '') ?: (string) ($r['unit'] ?? '个'));
    }
}
