<?php
// +----------------------------------------------------------------------
// | 分类 / 筛选 / 广告
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\index\service\CateService;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsBrands;
use app\common\model\seller\Seller;
use think\facade\Db;
use think\db\Raw;
use app\common\service\UserSearchService;

class WebCate extends WebBase
{
    /**
     * 分类页首屏：分类信息 + 推荐/热卖/求购/供应
     */
    public function index(CateService $cateService)
    {
        $cateId = intval($this->param('id', 0));
        $level = intval($this->param('level', 1));
        $limit = intval($this->param('limit', 20));
        $sortPrice = $this->param('p_s', 'asc');

        // 首屏响应缓存（1h，商品增删改后版本号变化自动失效）。
        // 结果只与分类/层级有关（商品列表已改为前端单独请求），故缓存键不含 limit 等无关参数。
        // 键必须带员工/游客标记：员工看源图、游客看水印图，共用会把游客的水印地址发给管理员。
        $cacheKey = 'wcate_index_' . cateCacheVer() . '_' . $cateId . '_' . $level . '_' . goods_viewer_cache_tag();
        $cached = cache($cacheKey);
        if (is_array($cached)) {
            return json($cached);
        }

        if ($cateId > 0) {
            // 商品列表由前端单独请求 /api/webCate/goods，这里跳过分页查询（省一次 count(*) 全表扫描）
            $cateInfo = $cateService->getCateList($cateId, $level, $limit, $sortPrice, false);
            $res = $cateService->getSInfo($cateId);
            $data = $cateInfo['data'];
            $data['rec'] = $res['rec'];
            $data['hotSale'] = $res['hotSale'];
            $data['purchaselist'] = $res['purchaselist'];
            $data['supplylist'] = $res['supplylist'];
            $out = dataReturn(0, 'success', $data);
        } else {
            // 全部商品：新前台首屏只消费面板数据（品牌/供应商/规格 facets），商品列表由前端
            // 单独请求 /api/webCate/goods。原 getCateGoods(0,..) 会白跑一次「14 万行按盖楼码
            // 物化分组 + 全表 count」的大查询（冷缓存实测 ~9s），这里只取面板。
            $out = $cateService->getCatePanel(0);
        }

        if (is_array($out)) {
            cache($cacheKey, $out, 3600);
        }
        return json($out);
    }

    /**
     * 分类/筛选商品列表（分页）
     */
    public function goods(CateService $cateService)
    {
        // 会员配置：非会员最多翻到「展示翻页数量」页，防改 URL 绕过；0=不限制、会员不钳制。
        // 必须在任何 $this->param() 之前改写 GET：TP8 的 request->param() 首次调用后会把 get/route/post 合并并缓存，
        // 之后 withGet 不再生效；用 withGet 改写后，首次 param() 合并自然拿到钳制后的页码，paginate 与缓存键同步。
        $memberConf = getConfByType('member');
        $freePages = intval($memberConf['free_view_pages'] ?? 0);
        if ($freePages > 0 && !$this->canBrowseAll()) {
            $rawGet = request()->get();
            $rawGet['page'] = min(max(intval($rawGet['page'] ?? 1), 1), $freePages);
            request()->withGet($rawGet);
        }

        // 取分类 id，没传就是 0（全部商品）
        $cateId = intval($this->param('id', 0));
        // 每页条数上限跟随后台「分页选项」里添加的最大值（默认 126，加了 1000 就放到 1000）；
        // 仅精确传 1500（运营「多看一些」选项）时放行，其它大值按配置上限截断
        $pageConf = getConfByType('page');
        $opts = json_decode((string) ($pageConf['page_size_options'] ?? ''), true);
        // 上下限都跟随后台候选项：最高仍是 1000，默认回到最低档 72
        $minLimit = 72;
        $maxLimit = 126;
        if (is_array($opts)) {
            foreach ($opts as $one) {
                $n = intval($one);
                if ($n >= 5 && $n <= 1000) {
                    $minLimit = min($minLimit, $n);
                    $maxLimit = max($maxLimit, $n);
                }
            }
        }
        // 用户显式选了就按用户选的；没传 limit 就按最低档，保持原来的分页逻辑
        $rawQuery = [];
        parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $rawQuery);
        $limit = isset($rawQuery['limit']) && $rawQuery['limit'] !== ''
            ? intval($rawQuery['limit'])
            : $minLimit;
        if ($limit !== 1500) $limit = min(max($limit, 1), $maxLimit);
        // 页码钳制在 1~500：防止无限翻页遍历
        $page = min(max(intval($this->param('page', 1)), 1), 500);

        // 商品列表响应缓存（30min，商品增删改后版本号变化自动失效）；key 对参数排序，避免参数顺序影响命中。
        // 末尾 s/n 区分员工/游客，避免游客缓存里的水印图地址发给管理员。
        // 缓存键用原始查询串，不能用 request()->param()：它含基类注入的 limit，会让默认 72 与显式 1000 共用同一份缓存
        $cacheParam = $rawQuery;
        ksort($cacheParam);
        $cacheKey = 'wcate_goods_' . cateCacheVer() . '_' . md5(json_encode($cacheParam)) . '_' . goods_viewer_cache_tag();
        $cached = cache($cacheKey);
        if (is_array($cached)) {
            return json($cached);
        }
        $se = $this->param('search', '');
        $ut = input('param.ut');
        if (is_string($ut)) {
            $decoded = json_decode($ut, true);
            $ut = is_array($decoded) ? $decoded : [];
        }
        $brandId = intval($this->param('brand_id', 0));
        // 「品牌」维度 = 供应商（seller_id）：品牌规格值在后台绑定供应商（sp_goods_rule_option.seller_id），
        // 前端多选后按逗号串提交（如 seller_id=12,34），这里解析成 id 列表。
        $sellerRaw = $this->param('seller_id', '');
        $sellerIds = [];
        foreach ((is_array($sellerRaw) ? $sellerRaw : explode(',', (string) $sellerRaw)) as $one) {
            $one = intval($one);
            if ($one > 0) {
                $sellerIds[] = $one;
            }
        }
        $sellerIds = array_values(array_unique($sellerIds));
        $stock = $this->param('stock');
        $minprice = floatval($this->param('minprice', 0));
        $maxprice = floatval($this->param('maxprice', 0));
        $bnum = intval($this->param('bnum', 0));
        $isxian = intval($this->param('isxian', 0));
        $sortname = $this->param('sortname', 'views');
        $sorttype = $this->param('sorttype', 'desc');
        // 替代品合并：merge=1 时按盖楼码 glm 分组，同一盖楼码只出一行（旧站分类页 zhedie 同口径）；
        // 分组后 paginate 的 total/last_page 按组数算，合并态下总条数与页数都会变
        $zhedie = intval($this->param('merge', 0)) === 1 ? 1 : 0;

        // comprehensive（综合）没有对应列，getCateGoods 会改用 composite_score 排序；此处给属性筛选路径一个合法列
        $order = ($sortname && $sortname !== 'comprehensive') ? ('goods.' . $sortname . ' ' . $sorttype) : 'goods.id desc';

        $whe = [];
        $groups = [];
        $groupsMap = [];
        $nut = [];

        if (is_array($ut)) {
            foreach ($ut as $vk => $v) {
                if (in_array($vk, ['shudi_id', 'seller_id', 'brand_id'])) {
                    continue;
                }
                if (isset($v['id']) && is_array($v['id'])) {
                    $g = [];
                    foreach ($v['id'] as $id) {
                        $id = intval($id);
                        if ($id > 0) {
                            $g[] = $id;
                        }
                    }
                    $g = array_values(array_unique($g));
                    if ($g) {
                        // 面板带的 id 可能是「本分类模板」的选项，而商品的规格值挂在「父分类模板」
                        // 的同名同值选项上，展开成等价 id 集合再筛，否则会出现"有商品却 0 条"。
                        $g = $cateService->expandAttrIds($cateId, $g);
                        $groups[] = $g;
                        $groupsMap[intval($vk)] = $g;
                    }
                }
            }
        }
        if ($se !== '' && $se !== null) {
            $whe = array_merge($whe, $this->buildKeywordWheres($se));
        }
        if ($brandId > 0) {
            $whe['goods.brand_id'] = $brandId;
            $b = GoodsBrands::field('name,enname')->find($brandId);
            $nut['brand_id'] = ['title' => '品牌', 'id' => $brandId, 'name' => 'brand_id', 'item' => $b ? ($b->name . '/' . $b->enname) : ''];
        }
        if ($sellerIds) {
            if (count($sellerIds) === 1) {
                $whe['goods.seller_id'] = $sellerIds[0];
            } else {
                // 品牌多选：同维度多值 OR
                $whe[] = ['goods.seller_id', 'in', $sellerIds];
            }
            $names = Seller::whereIn('id', $sellerIds)->column('name');
            $nut['seller_id'] = ['title' => '品牌', 'id' => $sellerIds, 'name' => 'seller_id', 'item' => implode(' / ', $names)];
        }
        if (in_array($sortname, ['is_hot', 'is_recommend', 'is_new', 'is_free', 'is_discount'])) {
            $whe['goods.' . $sortname] = 1;
        }
        if ($minprice > 0) {
            $whe[] = ['goods.price', '>=', $minprice / 3];
        }
        if ($maxprice > 0) {
            $whe[] = ['goods.price', '<=', $maxprice / 3];
        }
        if ($bnum > 0) {
            $whe[] = ['goods.stock', '>', $bnum];
        }
        if ($stock == 1) {
            $whe[] = ['goods.stock', '>', 0];
        }
        if ($isxian > 0) {
            $whe[] = ['goods.isxian', '=', $isxian];
        }

        // 添加时间：开始取当天 00:00:00，结束取次日 00:00:00（左闭右开，不漏当天 23:59:59）
        // 非标量（如 start_date[]=x）直接当没传，避免 Array to string conversion 混进响应
        $startRaw = $this->param('start_date', '');
        $endRaw = $this->param('end_date', '');
        $startDate = is_scalar($startRaw) ? trim((string) $startRaw) : '';
        $endDate = is_scalar($endRaw) ? trim((string) $endRaw) : '';
        // 只接受真实存在的 Y-m-d，非法值忽略；sp_goods.create_time 是 datetime，不能直接拿日期字符串比
        $normDate = static function ($v) {
            // 正则先卡死格式，挡掉 2026-2-3 或带时分秒的值
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return false;
            // checkdate 再排除 2026-02-31 这类溢出日期
            return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $v : false;
        };
        if ($normDate($startDate)) {
            // 有开始日期就加下界，字段带 goods. 前缀与现有 $whe 口径一致
            $whe[] = ['goods.create_time', '>=', $startDate . ' 00:00:00'];
        }
        if ($normDate($endDate)) {
            // 有结束日期就加上界（次日零点，不含），同时兼容 matchAttr 与 getCateGoods 两条查询路径
            $whe[] = ['goods.create_time', '<', date('Y-m-d 00:00:00', strtotime($endDate . ' +1 day'))];
        }

        if (is_array($ut)) {
            foreach ($ut as $k => $v) {
                if (in_array($k, ['shudi_id', 'seller_id', 'brand_id'])) {
                    continue;
                }
                if (isset($v['title'][0], $v['name'][0], $v['id'][0])) {
                    $nut[$k] = ['title' => $v['title'][0], 'item' => $v['name'][0], 'id' => $v['id'][0], 'name' => $k];
                }
            }
        }

        $facets = null;
        if (!empty($groups)) {
            $info = $cateService->matchAttr($cateId, $whe, $order, $limit, $groups, $zhedie);
            try {
                $facets = $cateService->attrFacets($cateId, $whe, $groupsMap);
            } catch (\Throwable $e) {
                $facets = null;
            }
        } else {
            $info = $cateService->getCateGoods($cateId, $limit, $order, '', $whe, $zhedie, $sortname === 'comprehensive' ? 1 : 0);
        }

        // 合并态：额外取一份「未合并」总数，页面标题区显示分类总数，与合并后的条数互不影响
        if ($zhedie === 1 && isset($info['data'])) {
            $allInfo = !empty($groups)
                ? $cateService->matchAttr($cateId, $whe, $order, 1, $groups, 0)
                : $cateService->getCateGoods($cateId, 1, $order, '', $whe, 0, $sortname === 'comprehensive' ? 1 : 0);
            // list 是 Paginator，总数要走 total()（数组下标取的是当页数据）
            $info['data']['total_all'] = intval($allInfo['data']['list']->total() ?? 0);
        }

        if (isset($info['data'])) {
            $info['data']['nut'] = $nut;
            $info['data']['page'] = $page;
            // attrFacets 成功计算时返回 stdClass（可能为空对象），未计算时返回 []，以此区分
            if (is_object($facets)) {
                $info['data']['facets'] = ['attrs' => $facets];
            }
        }
        if (is_array($info)) {
            cache($cacheKey, $info, 1800);
        }
        return json($info);
    }

    // search：PC 前台搜索接口，执行商品搜索后把搜索词与「有无结果」标志写入 sp_user_search
    public function search(CateService $cateService)
    {
        // 会员配置：钳制非会员页码，必须在任何 $this->param() 之前用 withGet 改写（TP8 param 首次调用后即缓存），
        // 这样后续 paginate 与缓存键都按钳制后的页走；0=不限制、会员不钳制。
        $memberConf = getConfByType('member');
        $freePages = intval($memberConf['free_view_pages'] ?? 0);
        if ($freePages > 0 && !$this->canBrowseAll()) {
            $rawGet = request()->get();
            $rawGet['page'] = min(max(intval($rawGet['page'] ?? 1), 1), $freePages);
            request()->withGet($rawGet);
        }

        $keywords = trim((string) $this->param('keywords', $this->param('keyword', '')));
        // 每页条数钳制 1~126：与前台分页选项 72/102/126 对齐，防爬虫拉光全库；
        // 仅精确传 1500（运营「多看一些」选项）时放行，其它大值仍按 126 截断
        $limit = intval($this->param('limit', 40));
        if ($limit !== 1500) $limit = min(max($limit, 1), 126);
        $cid = intval($this->param('cid', 0));
        // 排序 / 标记筛选 / 库存 / 结果内搜索：与分类页 /api/webCate/goods 同一套参数口径
        $sortname = (string) $this->param('sortname', 'comprehensive');
        $sorttype = (string) $this->param('sorttype', 'desc');
        $stock    = intval($this->param('stock', 0));
        $inner    = trim((string) $this->param('search', ''));
        // 替代品合并：merge=1 时按盖楼码 glm 分组，与分类页 /api/webCate/goods 的 merge 同口径
        $merge    = intval($this->param('merge', 0)) === 1 ? 1 : 0;

        if (preg_match('/^HYC\d{6}$/i', $keywords)) {
            $quickId = (int) substr(strtoupper($keywords), 3);
            // 隐藏分类下的商品不能靠快捷码直达详情，校验不过就落到下面的正常搜索
            if (goodsVisibleInCate($quickId)) {
                UserSearchService::record($keywords, 1);
                return json(dataReturn(0, 'success', ['goods_id' => $quickId]));
            }
        }

        // 搜索结果缓存（5min，商品增删改后版本号变化自动失效）；key 含登录态与全部参数（含分页），
        // 末尾 s/n 区分员工/游客（员工看源图、游客看水印图）。
        $cacheParam = request()->param();
        ksort($cacheParam);
        $cacheKey = 'wcate_search_' . cateCacheVer() . '_' . (int) session('home_user_id') . '_' . md5(json_encode($cacheParam)) . '_' . goods_viewer_cache_tag();
        $cached = cache($cacheKey);
        if (is_array($cached)) {
            UserSearchService::record($keywords, UserSearchService::judgeHasResult($cached));
            return json($cached);
        }

        $res = $cateService->searchGoods([
            'search'   => $keywords,
            'cid'      => $cid,
            'sortname' => $sortname,
            'sorttype' => $sorttype,
            'stock'    => $stock,
            'inner'    => $inner,
            'merge'    => $merge,
        ], $limit, 1);
        if (is_array($res)) {
            cache($cacheKey, $res, 300);
        }
        UserSearchService::record($keywords, UserSearchService::judgeHasResult($res));
        if (is_int($res)) {
            return json(dataReturn(0, 'success', ['goods_id' => $res]));
        }
        // 唯一命中已带 goods_id(+pin) 结构：原样返回，pin 供前台 /goods/{id}?pin= 定位
        if (isset($res['data']['goods_id'])) {
            return json($res);
        }
        if (isset($res['data']['seller_id'])) {
            return json(dataReturn(0, 'success', ['seller_id' => $res['data']['seller_id']]));
        }
        return json($res);
    }

    public function cates(CateService $cateService)
    {
        $info = $cateService->getOneCateList(intval($this->param('id', 0)));
        return json($info);
    }

    public function categories(GoodsCate $goodsCateModel)
    {
        $cate = $goodsCateModel->getAllList(['status' => 1, 'pid' => 0], 'id,pid,name', 'sort asc')['data'];
        return json(dataReturn(0, 'success', $cate));
    }

    public function promotion(CateService $cateService)
    {
        return json($cateService->getPromotion());
    }

    public function hotlist(CateService $advService)
    {
        $param = input('param.');
        $param['status'] = 1;
        return json($advService->getFrontAdvList($param));
    }

    public function byCategory(CateService $advService)
    {
        $param = input('param.');
        if (empty($param['cate_id'])) {
            return json(['code' => -1, 'msg' => '分类ID不能为空', 'data' => []]);
        }
        $param['status'] = 1;
        return json($advService->getFrontAdvList($param));
    }

    public function detail()
    {
        $id = intval($this->param('id', 0));
        if (!$id) {
            return json(['code' => -1, 'msg' => '广告ID不能为空', 'data' => []]);
        }
        $info = Db::name('website_hot')->where('id', $id)->where('status', 1)
            ->field('id,name,desction,pic_url,size,cate_id,tag,target_url,create_time')->find();
        if (empty($info)) {
            return json(['code' => -1, 'msg' => '广告不存在或未通过审核', 'data' => []]);
        }
        return json(dataReturn(0, 'success', $info));
    }

    public function click()
    {
        $id = intval($this->param('id', 0));
        if (!$id) {
            return json(['code' => -1, 'msg' => '广告ID不能为空']);
        }
        Db::name('website_hot')->where('id', $id)->where('status', 1)->inc('click_count', 1)->update();
        return json(dataReturn(0, 'success'));
    }

    // buildKeywordWheres：把关键词转成与全站搜索同口径的查询条件（search_norm 的 ngram 全文索引；
    // 归一化后不足 2 字符时 ngram 切不出词，退化为多列 LIKE）；含空格/逗号时按词拆开逐词 AND。
    // 返回数组的每一项都可直接塞进 $whe（TP8 的 where 数组里认 Raw 对象和闭包）；无有效关键词时返回空数组。
    private function buildKeywordWheres($se): array
    {
        if (!is_string($se)) {
            return [];
        }
        $se = trim($se);
        if ($se === '') {
            return [];
        }
        // 只按空格/逗号拆词，不拆短横线：料号（如 FFC03009-25SBD113W5M）要整串去比
        $words = array_values(array_filter(array_map('trim', preg_split('/[\s,，]+/u', $se) ?: [])));
        if (empty($words)) {
            $words = [$se];
        }
        $out = [];
        foreach ($words as $w) {
            // 与 sp_goods.search_norm 生成列同口径：只留字母/数字/汉字，去掉 . - / 空格等标点
            $norm = (string) preg_replace('/[^0-9A-Za-z\p{L}]+/u', '', $w);
            if ($norm !== '' && mb_strlen($norm, 'UTF-8') >= 2) {
                $out[] = new Raw('MATCH(goods.search_norm) AGAINST (? IN BOOLEAN MODE)', ['"' . $norm . '"']);
            } else {
                // 单字符（如搜「5」）走不了 ngram，退回 名称/料号/替代料号/原厂料号 的 LIKE
                $out[] = ['goods.name|goods.sku|goods.rsku|goods.osku', 'like', '%' . $w . '%'];
            }
        }
        return $out;
    }
}
