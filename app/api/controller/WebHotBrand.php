<?php
// +----------------------------------------------------------------------
// | 热销品牌（前台公开接口）—— 独立于商品品牌 sp_goods_brands，数据来自 sp_hot_brand
// | 页面：frontend/web/pages/store/type.vue；品牌点击直达 sp_hot_brand.link 外链
// +----------------------------------------------------------------------
namespace app\api\controller;

use think\facade\Db;

class WebHotBrand extends WebBase
{
    /**
     * 初始化：品牌目录 index 为公开只读数据（/store/type 页头统计由 SSR 直接取数），
     * 跳过父类 antiScrape 的 token 校验；其余接口（如 detail）仍走父类保护。
     */
    public function initialize()
    {
        // groups 与 index 同为公开只读数据，跳过反爬 token
        if (in_array($this->request->action(), ['index', 'groups', 'letterPage'], true)) {
            // 仅做跨域与 JSON 体合并，不再校验反爬 token，避免线上缺 secret 时全站 403
            crossDomain();
            $this->mergeJsonBody();
            return;
        }
        parent::initialize();
    }

    /**
     * 品牌目录：按字母/关键字分页返回，不再一次吐出全量 7.6 万条
     * （原实现单次响应 6.6MB、/store/type SSR HTML 30MB，首屏几秒白屏）
     */
    public function index()
    {
        // 元信息（总数/字母/各字母计数/热门推荐）走 60s 缓存，每页请求只查 list 这一小段
        $meta = $this->meta();

        // 当前字母：请求没指定就用第一个有数据的字母，默认只返回一页避免全量
        $letter = strtoupper(trim((string) $this->param('letter', '')));
        // 只接受 A-Z 或 #（数字/中文开头品牌归到 #），其余非法值一律当没传
        if (!in_array($letter, array_merge(range('A', 'Z'), ['#']), true)) {
            $letter = '';
        }
        // 关键字在服务端模糊搜索品牌名（与前端原 match 口径一致，只匹配 name）
        $keyword = trim((string) $this->param('keyword', ''));
        // 默认落到第一个有数据的字母，保证首屏一定有内容
        if ($letter === '' && $keyword === '') {
            $letter = $meta['letters'][0] ?? '';
        }
        // 页码从 1 开始，非法值兜底成 1
        $page = max(1, intval($this->param('page', 1)));
        // 每页条数默认 200，上限 500：7.6 万条不可能一次渲染，前端按翻页/加载更多取
        $limit = intval($this->param('limit', 200));
        if ($limit < 1) {
            $limit = 200;
        } elseif ($limit > 500) {
            $limit = 500;
        }

        // build：按当前筛选条件构造查询，list 与 count 共用以免两处 where 条件写岔
        $build = function () use ($letter, $keyword) {
            $q = Db::name('hot_brand')
                ->field('id,name,code,link,logo')
                ->where('status', 1);
            if ($keyword !== '') {
                // 转义 LIKE 通配符，避免用户输入 % _ 时匹配范围失控
                $q->where('name', 'like', '%' . addcslashes($keyword, '%_\\') . '%');
            } elseif ($letter === '#') {
                $q->where('code', '#');
            } elseif ($letter !== '') {
                $q->where('code', $letter);
            } else {
                // 既没字母也没关键字，落到不可能命中的条件
                $q->where('id', 0);
            }
            return $q;
        };

        // 当前筛选条件的总条数（字母分区/搜索结果都要显示「共 N 个」）
        $listTotal = $build()->count();
        // 当前页数据，排序与旧实现保持 code asc, name asc
        $list = $build()
            ->order('code asc, name asc')
            ->page($page, $limit)
            ->select()
            ->toArray();
        // 把 link 统一成带协议的完整地址（库里大量是 oven168.com 这种裸域名）
        $list = $this->normalizeLinks($list);

        // 商户数据搜索（有关键字才记）：写入搜索记录表，data_type=2、has_result=有无命中，供后台「搜索记录」统计
        if ($keyword !== '') {
            \app\common\service\UserSearchService::record($keyword, $listTotal > 0 ? 1 : 0, null, 2);
        }

        // hot 是 meta 缓存里的，也要过一遍链接规范化（缓存写入前已处理，这里兜旧缓存）
        return json(dataReturn(0, 'success', [
            'total'      => $meta['total'],
            'letters'    => $meta['letters'],
            'counts'     => $meta['counts'],
            'hot'        => $this->normalizeLinks($meta['hot']),
            'letter'     => $letter,
            'keyword'    => $keyword,
            'page'       => $page,
            'limit'      => $limit,
            'list'       => $list,
            'list_total' => $listTotal,
            'has_more'   => $page * $limit < $listTotal,
        ]));
    }

    /**
     * groups：一次性按多字母取各自第一条（用于「默认展示全部字母」——首屏每个字母各露几行，不必 26 次请求）
     * 参数 letters=A,B,C（只认 A-Z / #）、limit=20（每个字母取几条，上限 500）
     */
    public function groups()
    {
        // 解析 letters 参数，只保留合法字母，去重
        $raw = strtoupper((string) $this->param('letters', ''));
        $valid = array_merge(range('A', 'Z'), ['#']);
        $wanted = [];
        foreach (explode(',', $raw) as $one) {
            $one = trim($one);
            if (in_array($one, $valid, true) && !in_array($one, $wanted, true)) {
                $wanted[] = $one;
            }
        }
        // 每个字母取几条：默认 30 条（约 6 行），上限 500
        $limit = intval($this->param('limit', 30));
        if ($limit < 1) {
            $limit = 30;
        } elseif ($limit > 500) {
            $limit = 500;
        }
        // 每个字母单独查一次：命中 idx_code(code) 索引，排序 code asc, name asc 与列表一致
        $out = [];
        foreach ($wanted as $l) {
            $q = Db::name('hot_brand')
                ->field('id,name,code,link,logo')
                ->where('status', 1)
                ->where('code', $l);
            $rows = $q->order('code asc, name asc')->limit($limit)->select()->toArray();
            $total = $q->count();
            $out[$l] = [
                'list'       => $this->normalizeLinks($rows),
                'list_total' => $total,
                'has_more'   => count($rows) < $total,
            ];
        }
        return json(dataReturn(0, 'success', ['groups' => $out]));
    }

    /**
     * letterPage：给某个字母取「从已经有的条数 offset 之后的 limit 条」，用于 26 字母分区各自按行数懒加载
     * 与 index 的 page 不同：这里按 offset 偏移，前端不依赖固定每页大小（列数变化时条数会变）
     */
    public function letterPage()
    {
        // 字母只认 A-Z 或 #
        $letter = strtoupper(trim((string) $this->param('letter', '')));
        if (!in_array($letter, array_merge(range('A', 'Z'), ['#']), true)) {
            return json(dataReturn(0, 'success', [
                'list' => [], 'list_total' => 0, 'has_more' => false,
            ]));
        }
        // offset 已有条数（不能为负）
        $offset = max(0, intval($this->param('offset', 0)));
        // limit：一次最多取 200 条
        $limit = intval($this->param('limit', 200));
        if ($limit < 1) {
            $limit = 200;
        } elseif ($limit > 200) {
            $limit = 200;
        }
        // 条件
        $q = Db::name('hot_brand')
            ->field('id,name,code,link,logo')
            ->where('status', 1)
            ->where('code', $letter);
        // 总数（同一条件）
        $total = $q->count();
        // 当前页：跳过 offset 条取 limit 条
        $rows = $q->order('code asc, name asc')->limit($offset, $limit)->select()->toArray();
        // 规范化链接
        $rows = $this->normalizeLinks($rows);
        return json(dataReturn(0, 'success', [
            'list'       => $rows,
            'list_total' => $total,
            'offset'     => $offset,
            'has_more'   => $offset + count($rows) < $total,
        ]));
    }

    /**
     * normalizeLinks：把裸域名/无协议外链补成 https://，避免浏览器把「oven168.com」当站内相对路径跳去登录页
     * 只补在 API 返回层，不改数据库；空串原样返回（前端据此显示黄点）
     */
    private function normalizeLinks(array $rows): array
    {
        foreach ($rows as &$r) {
            // link 可能是空串 / null
            $link = trim((string) ($r['link'] ?? ''));
            if ($link === '') {
                $r['link'] = '';
                continue;
            }
            // 已经是 http/https 开头的不动（含大小写和首尾空白）
            if (preg_match('#^https?://#i', $link)) {
                $r['link'] = $link;
                continue;
            }
            // 兜底：带 javascript: / data:/mailto: / tel: 等危险或非 http 协议的一律清空，前端当无外链
            if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) {
                $r['link'] = '';
                continue;
            }
            // 裸域名（www.xxx.com / xxx.com/path）统一补 https://
            $r['link'] = 'https://' . ltrim($link, '/');
        }
        unset($r);
        return $rows;
    }

    /**
     * meta：统计品牌目录的元信息（各字母条数、字母序、热门推荐），60s 缓存避免每次请求重复 GROUP BY
     * 后台 HotBrand 增删改后会清掉该缓存，改完立刻生效不用等 60 秒
     */
    private function meta(): array
    {
        // 缓存键：清缓存也按这个 key 删（admin/controller/HotBrand.php 同步维护）
        $ck = 'web_hot_brand_meta_v1';
        // 只有数组且含 counts 才算有效缓存，防止旧版本残留的畸形值
        $cached = cache($ck);
        if (is_array($cached) && isset($cached['counts'])) {
            return $cached;
        }

        // 各字母条数：一次 GROUP BY 拿到全部字母分布
        $rows = Db::name('hot_brand')
            ->field('UPPER(code) AS l, COUNT(*) AS c')
            ->where('status', 1)
            ->group('l')
            ->select()
            ->toArray();

        // counts 以字母为 key；非 A-Z/# 的异常 code 归到 #
        $counts = [];
        $total = 0;
        $valid = array_merge(range('A', 'Z'), ['#']);
        foreach ($rows as $r) {
            $l = strtoupper(substr((string) $r['l'], 0, 1));
            if (!in_array($l, $valid, true)) {
                $l = '#';
            }
            $c = intval($r['c']);
            $counts[$l] = ($counts[$l] ?? 0) + $c;
            $total += $c;
        }

        // 字母顺序：A-Z 在前，数字/中文 # 放最后，且只保留有数据的字母
        $letters = [];
        foreach (range('A', 'Z') as $l) {
            if (!empty($counts[$l])) {
                $letters[] = $l;
            }
        }
        if (!empty($counts['#'])) {
            $letters[] = '#';
        }

        // 热门推荐：卡片只展示 logo 图不显示名字，所以只取有图的品牌；90 条 = 3 页 × 30
        $hot = Db::name('hot_brand')
            ->field('id,name,link,logo')
            ->where('status', 1)
            ->where('logo', '<>', '')
            ->order('sort desc, id asc')
            ->limit(90)
            ->select()
            ->toArray();
        // 缓存前先规范化链接，避免缓存里存着裸域名
        $hot = $this->normalizeLinks($hot);

        // 组装元信息
        $meta = [
            'total'   => $total,
            'letters' => $letters,
            'counts'  => $counts,
            'hot'     => $hot,
        ];
        // 写缓存失败（runtime 属主异常）不影响本次返回，下次重算即可
        try {
            cache($ck, $meta, 60);
        } catch (\Throwable $e) {
        }
        return $meta;
    }

    /**
     * 单个品牌的公司简介（列表不含简介，避免首屏多出 ~2MB；将来做悬停卡/弹窗用）
     */
    public function detail()
    {
        $id  = intval($this->param('id', 0));
        $row = Db::name('hot_brand')
            ->field('id,name,code,summary,link,logo')
            ->where('id', $id)
            ->where('status', 1)
            ->find();
        if (!$row) {
            return json(dataReturn(404, '品牌不存在'));
        }
        // 详情页同样过一遍链接规范化
        $row = $this->normalizeLinks([$row])[0];
        return json(dataReturn(0, 'success', $row));
    }
}