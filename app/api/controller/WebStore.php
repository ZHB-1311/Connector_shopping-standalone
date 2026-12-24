<?php
// +----------------------------------------------------------------------
// | 店铺（公开浏览）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\StoreService;

class WebStore extends WebBase
{
    public function index(StoreService $service)
    {
        // index：品牌专区筛选接口，整响应缓存 60s。类目/类型切换只改 cids/types，
        // 但原实现每次点击都重跑「全量商户 + 大商品表聚合 + 全部分类树 + 热门/新闻」（实测 ~1s），
        // 缓存键含 cateCacheVer（后台改商品自动失效）+ 员工/游客图标记（避免源图水印串用）。
        $param = input('param.');
        $ck = 'wstore_index_' . cateCacheVer() . '_' . goods_viewer_cache_tag() . '_'
            . md5((string)($param['cids'] ?? '') . '|' . (string)($param['types'] ?? '') . '|' . (string)($param['cid'] ?? ''));
        // 命中缓存直接返回，跳过全部查询
        $cached = cache($ck);
        if (is_array($cached) && $cached) {
            return json($cached);
        }

        // 未命中才真正查库
        $out = $service->getStoreList($param, 2);
        // 写缓存失败（如 runtime 属主异常）不影响本次返回，静默降级为实时查询
        try {
            cache($ck, $out, 60);
        } catch (\Throwable $e) {
        }
        return json($out);
    }

    public function detail(StoreService $service)
    {
        $param = input('param.');
        if (empty($param['id'])) {
            return json(dataReturn(-1, '店铺不存在'));
        }
        $res = $service->getInfo($param, 2);
        $res['data']['cate'] = $service->getCateList(['seller_id' => $param['id']])['data'];
        // 店铺官网化：给前端一个现成的布尔位与模板键，避免每个模板组件各自判空
        $info = $res['data']['info'] ?? [];
        $res['data']['has_site'] = intval($info['site_open'] ?? 0) === 1;
        $res['data']['tpl'] = in_array(($info['site_tpl'] ?? ''), ['a', 'b', 'c'], true) ? $info['site_tpl'] : 'a';
        $res['data']['web'] = trim((string) ($info['web'] ?? ''));
        return json($res);
    }

    public function product(StoreService $service)
    {
        $param = input('param.');
        $param['limit'] = intval($param['limit'] ?? 20);
        if (empty($param['id'])) {
            return json(dataReturn(-1, '店铺不存在'));
        }
        return json($service->getInfoGoodsList($param, 2));
    }

    public function view(StoreService $service)
    {
        $param = input('param.');
        if (empty($param['id'])) {
            return json(dataReturn(-1, '店铺不存在'));
        }
        return json($service->getProduct($param, 2));
    }

    public function photos(StoreService $service)
    {
        return json($service->getPhotos(input('param.'), 2));
    }

    public function news(StoreService $service)
    {
        return json($service->getNews(input('param.'), 2));
    }

    public function journal(StoreService $service)
    {
        $param = input('param.');
        $param['limit'] = intval($param['limit'] ?? 30);
        return json($service->getJournal($param, 2));
    }

    public function journalinfo(StoreService $service)
    {
        return json($service->getJournalInfo(input('param.'), 2));
    }

    public function about(StoreService $service)
    {
        return json($service->getInfo(input('param.'), 2));
    }

    public function contact(StoreService $service)
    {
        return json($service->getInfo(input('param.'), 2));
    }

    public function desc(StoreService $service)
    {
        $param = input('param.');
        $param['limit'] = 80;
        return json($service->getStore($param, 2));
    }

    public function ajaxPro(StoreService $service)
    {
        $cateId = intval($this->param('cid', 0));
        $limit = intval($this->param('limit', 72));
        $sellerId = $this->param('id');
        $sortname = $this->param('sortname');
        $sorttype = $this->param('sorttype');
        $stock = $this->param('stock');

        $order = $sortname ? ('goods.' . $sortname . ' ' . $sorttype) : $this->param('order', 'goods.id desc');
        $wg = [];
        if (in_array($sortname, ['is_hot', 'is_recommend', 'is_new'])) {
            $wg['goods.' . $sortname] = 1;
        }
        if ($stock == 1) {
            $wg[] = ['goods.stock', '>', 0];
        }

        // 规格筛选：attrs 为规格值 id 平铺逗号串，服务端按规格项标题分组（同组 OR、跨组 AND）
        $attrs = [];
        foreach (explode(',', (string) $this->param('attrs', '')) as $one) {
            $one = intval($one);
            if ($one > 0) {
                $attrs[] = $one;
            }
        }
        $attrGroups = $attrs ? $service->groupAttrIdsByTitle($attrs) : [];

        // 「在结果中搜索」：料号/商品名模糊匹配
        $keyword = trim((string) $this->param('keyword', ''));

        // 替代品合并：merge=1 时按盖楼码分组，同一盖楼码只出一行（与旧站分类页 zhedie 同口径）
        $merge = intval($this->param('merge', 0)) === 1;

        return json($service->matchAttr($cateId, $wg, $order, $limit, $sellerId, $attrGroups, $keyword, $merge));
    }

    public function specPanel(StoreService $service)
    {
        $param = input('param.');
        if (empty($param['id'])) {
            return json(dataReturn(-1, '店铺不存在'));
        }
        return json($service->specPanel($param));
    }

    public function follow(StoreService $service)
    {
        $this->needLogin();
        return json($service->follow(input('post.'), 2));
    }

    public function message(StoreService $service)
    {
        return json($service->Message(input('param.')));
    }
}
