<?php
// +----------------------------------------------------------------------
// | 后台清仓管理服务
// | 文档：docs/prd/二手市场-PRD.md 5.1 / 5.7
// +----------------------------------------------------------------------
namespace app\admin\service;

use think\facade\Db;

class ClearanceService
{
    const AFTER_SALES_KEYS = ['return', 'exchange', 'warranty', 'extra'];

    public function getList(array $param): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? 20);
        $limit = max(1, min(100, $limit));

        $query = Db::name('clearance')->alias('c')
            ->join('goods g', 'g.id = c.goods_id', 'LEFT')
            ->whereNull('c.deleted_at');

        $keyword = trim((string) ($param['keyword'] ?? ''));
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like) {
                $q->whereLike('g.name', $like)->whereOr('g.sku', 'like', $like);
            });
        }
        $status = (string) ($param['status'] ?? '');
        if ($status === 'enabled') {
            $query->where('c.is_enabled', 1);
        } elseif ($status === 'disabled') {
            $query->where('c.is_enabled', 0);
        } elseif ($status === 'paused') {
            $query->where('c.allow_purchase', 0);
        }
        if (isset($param['featured']) && $param['featured'] !== '') {
            $query->where('c.is_featured', intval($param['featured']));
        }

        $total = (clone $query)->count();
        $rows = $query->field('c.*,g.name as goods_name,g.sku as goods_sku,g.price as goods_price,g.stock as goods_stock,g.is_show as goods_is_show,g.is_del as goods_is_del,g.status as goods_status,g.logoimg,g.slider_image,g.cate_id')
            ->order('c.id desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $base = getConfByType('base');
        $price1 = (float) ($base['price1'] ?? 1);

        foreach ($rows as $k => $r) {
            $after = $r['after_sales'];
            if (is_string($after)) {
                $after = json_decode($after, true) ?: [];
            }
            $rows[$k]['after_sales'] = is_array($after) ? $after : [];
            $rows[$k]['is_deleted_goods'] = intval($r['goods_is_del'] ?? 2) !== 2;
            $rows[$k]['image'] = goods_display_img($r['logoimg'] ?? '', $r['slider_image'] ?? '');
            $rows[$k]['original_price'] = \app\common\service\ClearanceService::trimPrice((float) $r['goods_price'] * $price1);
            $rows[$k]['clearance_price'] = \app\common\service\ClearanceService::trimPrice(
                \app\common\service\ClearanceService::calc((float) $r['goods_price'] * $price1, (float) $r['discount_rate'])
            );
            $rows[$k]['discount_text'] = \app\common\service\ClearanceService::discountText((float) $r['discount_rate']);
        }

        return [
            'list' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => (int) ceil($total / $limit),
        ];
    }

    public function save(array $param): array
    {
        $id = intval($param['id'] ?? 0);
        $goodsId = intval($param['goods_id'] ?? 0);
        if ($goodsId <= 0) {
            return dataReturn(1001, '请选择关联商品');
        }
        $goods = Db::name('goods')->where('id', $goodsId)->find();
        if (!$goods || intval($goods['is_del'] ?? 2) !== 2) {
            return dataReturn(1001, '商品不存在或已删除');
        }

        $rate = $this->normalizeRate($param['discount_rate'] ?? $param['discount'] ?? null);
        if ($rate === null) {
            return dataReturn(1001, '折扣需在 0.01–1.00 之间');
        }
        $reason = trim((string) ($param['reason'] ?? ''));
        $condition = trim((string) ($param['condition_desc'] ?? ''));
        $defect = trim((string) ($param['defect_desc'] ?? ''));
        if (mb_strlen($reason, 'UTF-8') < 5 || mb_strlen($reason, 'UTF-8') > 100) {
            return dataReturn(1001, '清仓原因需 5–100 字');
        }
        if (mb_strlen($condition, 'UTF-8') < 2 || mb_strlen($condition, 'UTF-8') > 100) {
            return dataReturn(1001, '成色说明需 2–100 字');
        }
        if (mb_strlen($defect, 'UTF-8') > 300) {
            return dataReturn(1001, '瑕疵说明不能超过 300 字');
        }

        $afterSales = $param['after_sales'] ?? [];
        if (is_string($afterSales)) {
            $afterSales = json_decode($afterSales, true) ?: [];
        }
        if (!is_array($afterSales)) {
            $afterSales = [];
        }
        $afterSales = array_intersect_key($afterSales, array_flip(self::AFTER_SALES_KEYS));

        $operator = $this->operatorId();

        $exists = Db::name('clearance')->where('goods_id', $goodsId)->find();
        if ($id > 0) {
            $row = Db::name('clearance')->where('id', $id)->find();
            if (!$row) {
                return dataReturn(404, '配置不存在');
            }
            if ($exists && intval($exists['id']) !== $id) {
                return dataReturn(1005, '该商品已在清仓管理中');
            }
        } elseif ($exists) {
            if ($exists['deleted_at'] !== null) {
                // 解除关联后重新添加：复活原配置
                $id = intval($exists['id']);
                Db::name('clearance')->where('id', $id)->update(['deleted_at' => null]);
            } else {
                return dataReturn(1005, '该商品已在清仓管理中，请编辑原配置');
            }
        }

        $data = [
            'goods_id' => $goodsId,
            'discount_rate' => number_format($rate, 4, '.', ''),
            'reason' => $reason,
            'condition_desc' => $condition,
            'defect_desc' => $defect,
            'after_sales' => json_encode($afterSales, JSON_UNESCAPED_UNICODE),
            'is_featured' => intval($param['is_featured'] ?? 0) === 1 ? 1 : 0,
            'is_enabled' => intval($param['is_enabled'] ?? 1) === 1 ? 1 : 0,
            'is_show' => intval($param['is_show'] ?? 1) === 1 ? 1 : 0,
            'allow_purchase' => intval($param['allow_purchase'] ?? 1) === 1 ? 1 : 0,
            'updated_by' => $operator,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            Db::name('clearance')->where('id', $id)->update($data);
        } else {
            $data['created_by'] = $operator;
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['deleted_at'] = null;
            $id = (int) Db::name('clearance')->insertGetId($data);
        }

        // 加入清仓即视为参与折扣
        Db::name('goods')->where('id', $goodsId)->update(['is_discount' => 1]);

        // 价格/展示变化后清理前台缓存
        \app\common\service\ClearanceService::clearCache();
        try {
            bumpCateCache();
        } catch (\Throwable $e) {
        }

        if ($rate < 0.01) {
            return dataReturn(0, '保存成功（折扣过低，请确认）', ['id' => $id]);
        }
        return dataReturn(0, '保存成功', ['id' => $id]);
    }

    public function toggle(array $param): array
    {
        $id = intval($param['id'] ?? 0);
        $field = (string) ($param['field'] ?? '');
        $value = intval($param['value'] ?? 0);
        if (!in_array($field, ['is_enabled', 'is_show', 'allow_purchase', 'is_featured'], true)) {
            return dataReturn(1001, '不支持的开关');
        }
        $row = Db::name('clearance')->where('id', $id)->whereNull('deleted_at')->find();
        if (!$row) {
            return dataReturn(404, '配置不存在');
        }
        Db::name('clearance')->where('id', $id)->update([
            $field => $value === 1 ? 1 : 0,
            'updated_by' => $this->operatorId(),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        \app\common\service\ClearanceService::clearCache();
        try {
            bumpCateCache();
        } catch (\Throwable $e) {
        }
        return dataReturn(0, '已更新');
    }

    public function delete(int $id): array
    {
        $row = Db::name('clearance')->where('id', $id)->whereNull('deleted_at')->find();
        if (!$row) {
            return dataReturn(404, '配置不存在');
        }
        Db::name('clearance')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
            'is_enabled' => 0,
            'updated_by' => $this->operatorId(),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        // 解除关联后退出清仓，取消折扣标记
        Db::name('goods')->where('id', intval($row['goods_id'] ?? 0))->update(['is_discount' => 0]);
        \app\common\service\ClearanceService::clearCache();
        try {
            bumpCateCache();
        } catch (\Throwable $e) {
        }
        return dataReturn(0, '已解除关联');
    }

    public function goodsSearch(array $param): array
    {
        $keyword = trim((string) ($param['keyword'] ?? ''));
        $limit = max(1, min(50, intval($param['limit'] ?? 20)));
        $query = Db::name('goods')
            ->where('is_del', 2)
            ->where('is_show', 1)
            ->where('status', 2);
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where(function ($q) use ($like) {
                $q->whereLike('name', $like)->whereOr('sku', 'like', $like);
            });
        }
        $rows = $query->field('id,name,sku,price,stock,logoimg,slider_image')->order('id desc')->limit($limit)->select()->toArray();
        foreach ($rows as $k => $r) {
            $rows[$k]['image'] = goods_display_img($r['logoimg'] ?? '', $r['slider_image'] ?? '');
            unset($rows[$k]['slider_image']);
        }
        return $rows;
    }

    private function normalizeRate($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        $rate = (float) $v;
        // 允许后台传「折」（0-10），也允许传比例（0-1）
        if ($rate > 1 && $rate <= 10) {
            $rate = $rate / 10;
        }
        if ($rate < 0.01 || $rate > 1) {
            return null;
        }
        return round($rate, 4);
    }

    private function operatorId(): int
    {
        $u = getJWT(getHeaderToken());
        return intval($u['id'] ?? 0);
    }
}
