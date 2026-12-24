<?php
// +----------------------------------------------------------------------
// | 供应求购 / 电子元件交易模块（前台接口）
// | 契约见 docs/prd/电子元件交易模块-PRD.md 第 17 章
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\ClearanceService;
use app\common\service\MarketService;
use app\common\service\PurchaseService;
use think\facade\Db;

class WebMarket extends WebBase
{
    /**
     * 入口页聚合：清仓数 / 最低折扣 / 出售数 / 求购数 / 今日新增
     */
    public function summary(PurchaseService $purchaseService)
    {
        $cacheKey = 'market_summary_v2';
        $cached = cache($cacheKey);
        if (is_array($cached)) {
            return json($cached);
        }

        $openCount = 0;
        $todayCount = 0;
        $saleCount = 0;
        try {
            $openCount = Db::name('purchase')->where('status', PurchaseService::ST_OPEN)->count();
            $start = strtotime(date('Y-m-d'));
            $todayCount = Db::name('purchase')
                ->where('status', PurchaseService::ST_OPEN)
                ->where('creat_time', '>=', (string) $start)
                ->count();
            $saleCount = Db::name('supply')->where('status', MarketService::SALE_OPEN)->count();
        } catch (\Throwable $e) {
        }

        $clearanceCount = 0;
        $lowestRate = 0;
        try {
            $clearanceCount = Db::name('clearance')->alias('c')
                ->join('goods g', 'g.id = c.goods_id')
                ->whereNull('c.deleted_at')
                ->where('c.is_enabled', 1)
                ->where('c.is_show', 1)
                ->where('g.is_del', 2)
                ->where('g.is_show', 1)
                ->where('g.status', 2)
                ->count();
            $lowestRate = (float) Db::name('clearance')->alias('c')
                ->join('goods g', 'g.id = c.goods_id')
                ->whereNull('c.deleted_at')
                ->where('c.is_enabled', 1)
                ->where('c.is_show', 1)
                ->where('g.is_del', 2)
                ->where('g.is_show', 1)
                ->where('g.status', 2)
                ->min('c.discount_rate');
        } catch (\Throwable $e) {
            $clearanceCount = 0;
        }

        $out = dataReturn(0, 'success', [
            'purchase_open' => $openCount,
            'purchase_today' => $todayCount,
            'sale_open' => $saleCount,
            'clearance_count' => $clearanceCount,
            'lowest_rate' => $lowestRate > 0 ? number_format($lowestRate, 4, '.', '') : '',
            'lowest_discount_text' => $lowestRate > 0 ? ClearanceService::discountText($lowestRate) : '',
            'card_fields' => $purchaseService->cardFields(),
            'logged_in' => $this->uid > 0,
            'units' => MarketService::UNITS,
            'source_labels' => MarketService::sourceLabels(),
        ]);

        cache($cacheKey, $out, 60);
        return json($out);
    }

    /* ============================ 出售 ============================ */

    public function saleIndex(MarketService $service)
    {
        return json($service->saleList(input('param.'), $this->uid));
    }

    public function saleDetail(MarketService $service)
    {
        $id = intval($this->param('id', 0));
        return json($service->publicInfo($id, $this->uid));
    }

    public function saleSave(MarketService $service)
    {
        $this->needLogin401();
        return json($service->saleSave(input('post.'), $this->uid));
    }

    public function saleOff(MarketService $service)
    {
        $this->needLogin401();
        return json($service->saleOff(intval(input('post.id')), $this->uid, (string) input('post.reason', '')));
    }

    public function saleSold(MarketService $service)
    {
        $this->needLogin401();
        return json($service->saleSold(intval(input('post.id')), $this->uid));
    }

    public function saleRelist(MarketService $service)
    {
        $this->needLogin401();
        return json($service->saleRelist(intval(input('post.id')), $this->uid));
    }

    public function saleMyList(MarketService $service)
    {
        $this->needLogin401();
        return json($service->mySaleList($this->uid, input('param.')));
    }

    public function saleMyEdit(MarketService $service)
    {
        $this->needLogin401();
        return json($service->mySaleEdit(intval($this->param('id', 0)), $this->uid));
    }

    /** 发布页元数据：分类树 / 单位 / 参考商品搜索 */
    public function saleForm(MarketService $service)
    {
        $ref = [];
        $kw = trim((string) $this->param('ref_keyword', ''));
        if ($kw !== '') {
            $ref = Db::name('goods')
                ->where('is_del', 2)
                ->where('is_show', 1)
                ->where(function ($q) use ($kw) {
                    $like = '%' . $kw . '%';
                    $q->whereLike('name', $like)->whereOr('sku', 'like', $like);
                })
                ->field('id,name,sku,logoimg')
                ->limit(10)
                ->select()
                ->toArray();
        }
        return json(dataReturn(0, 'success', [
            'cate_tree' => $service->marketCateTree(),
            'units' => MarketService::UNITS,
            'contact_types' => MarketService::CONTACT_TYPES,
            'ref_goods' => $ref,
        ]));
    }

    /* ============================ 搜索 / 推荐 ============================ */

    public function search(MarketService $service)
    {
        return json($service->search(input('param.'), $this->uid));
    }

    public function cate(MarketService $service)
    {
        $param = input('param.');
        $cateId = intval($param['id'] ?? ($param['cate_id'] ?? 0));
        $cate = $cateId > 0 ? Db::name('goods_cate')->where('id', $cateId)->find() : null;
        if (!$cate || intval($cate['market_enabled'] ?? 1) !== 1 || intval($cate['status']) !== 1) {
            return json(dataReturn(404, '分类不存在或不可用'));
        }
        $childId = intval($param['child'] ?? ($param['cate_id'] ?? 0));
        $param['cate_id'] = $childId > 0 ? $childId : $cateId;
        $res = $service->search($param + ['keyword' => $param['keyword'] ?? ''], $this->uid);
        if (($res['code'] ?? -1) === 1001) {
            // 仅分类浏览时允许空关键词
            $res['code'] = 0;
            $res['msg'] = 'success';
        }
        $res['data']['cate'] = [
            'id' => intval($cate['id']),
            'name' => (string) $cate['name'],
            'pid' => intval($cate['pid']),
        ];
        $res['data']['children'] = Db::name('goods_cate')
            ->where('pid', $cateId)
            ->where('status', 1)
            ->where('market_enabled', 1)
            ->field('id,name')
            ->select()
            ->toArray();
        return json($res);
    }

    public function recommend(MarketService $service)
    {
        return json($service->recommend($this->uid, intval($this->param('limit', 8))));
    }

    /* ============================ 收藏 ============================ */

    public function favoriteToggle(MarketService $service)
    {
        $this->needLogin401();
        return json($service->favoriteToggle(input('post.'), $this->uid));
    }

    public function favoriteMyList(MarketService $service)
    {
        $this->needLogin401();
        return json($service->favoriteMyList($this->uid, input('param.')));
    }

    /* ============================ 屏蔽 ============================ */

    public function blockAdd(MarketService $service)
    {
        $this->needLogin401();
        return json($service->blockAdd($this->uid, intval(input('post.blocked_user_id'))));
    }

    public function blockRemove(MarketService $service)
    {
        $this->needLogin401();
        return json($service->blockRemove($this->uid, intval(input('post.blocked_user_id'))));
    }

    public function blockMyList(MarketService $service)
    {
        $this->needLogin401();
        return json($service->blockMyList($this->uid, input('param.')));
    }
}
