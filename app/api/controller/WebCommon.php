<?php
// +----------------------------------------------------------------------
// | 前台站点公共配置（页头/页脚/客服/热搜/友情链接等），供 Nuxt3 全局调用
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\model\system\WebsiteAdv;
use app\common\model\system\WebsiteLinks;
use app\common\model\system\Customer;
use app\common\service\ArticleService;
use app\common\service\HotSearchService;
use app\common\service\CartService;

class WebCommon extends WebBase
{
    public function config(ArticleService $articleService, HotSearchService $hotSearchService, CartService $cartService)
    {
        $base = getConfByType('base');
        // 会员配置分组：取「展示翻页数量」下发给前台，缺省 0 表示不限制
        $member = getConfByType('member');
        // 其他设置分组：优惠券列与日期筛选开关（1=显示 2=隐藏），下发给前台分类页
        $other = getConfByType('other');

        $advModel = new WebsiteAdv();
        // 顶部广告：原表 sp_website_adv 首行为 id=1；合并到 sp_website_block 后 id 会变化，做兜底取首条
        // （与 app/index/controller/Base.php 的 PC 端取法保持一致）
        $topData = $advModel->findOne(['id' => 1], '*')['data'];
        if (empty($topData)) {
            $r2 = $advModel->getAllList([], '*', 'id asc', 1);
            $list = $r2['data'] ?? null;
            if (!empty($list) && count($list) > 0) {
                $topData = $list[0];
            }
        }
        $top = $topData ? $topData->toArray() : [];
        $gg = $advModel->getAllList(['position' => 2], '*', 'id asc')['data']->toArray();

        $hotlist = $hotSearchService->getHotSearchList(8)['data'];
        $links = (new WebsiteLinks())->where(['status' => 1])->select()->toArray();
        $cus = (new Customer())->order('ord1 desc')->select()->toArray();
        $foot = $articleService->getBottomHelp();

        $conf = [
            'website_title' => $base['website_title'] ?? '',
            'website_key'   => $base['website_key'] ?? '',
            'website_desc'  => $base['website_desc'] ?? '',
            'tel'           => $base['tel'] ?? '',
            'email'         => $base['email'] ?? '',
            'address'       => $base['address'] ?? '',
            'icp_no'        => $base['icp_no'] ?? '',
            'price10000'    => $base['price10000'] ?? 1,
            'xvni'          => $base['xvni'] ?? 1,
            // 免费浏览页数（会员配置）：0 表示不限制，前台据此钳制末页
            'free_view_pages' => (int)($member['free_view_pages'] ?? 0),
            // 后台关掉（2）时分类页列表默认隐藏券列，缺省按显示
            'coupon_col_show' => (string)($other['coupon_col_show'] ?? '1') === '2' ? 2 : 1,
            // 后台关掉（2）时前台工具栏不渲染「添加时间」，缺省显示
            'cate_date_filter_open' => (string)($other['cate_date_filter_open'] ?? '1') === '2' ? 2 : 1,
        ];

        // 分页候选项：后台「分页选项」里添加的值，默认 72/102/126
        $pageConf = getConfByType('page');
        $opts = json_decode((string) ($pageConf['page_size_options'] ?? ''), true);
        if (!is_array($opts)) $opts = [72, 102, 126];
        $clean = [];
        foreach ($opts as $one) {
            // 只保留 5~1000 的整数并去重，异常值不发给前台
            $n = intval($one);
            if ($n >= 5 && $n <= 1000) $clean[$n] = $n;
        }
        // 配置为空时退回默认三档
        if (!$clean) $clean = [72, 102, 126];
        ksort($clean);
        $conf['page_size_options'] = array_values($clean);
        // 分类页默认每页条数保持原来的最低档；后台配置只增加候选项，不改默认值
        $conf['page_size'] = $clean ? min($clean) : 72;

        $type1Cart = 0;
        $type2Cart = 0;
        $posterCount = 0;
        $cartAmount = '0.00';
        if ($this->uid) {
            $type1Cart = $cartService->getUserCartNumber($this->uid, 1)['data'];
            $type2Cart = $cartService->getUserCartNumber($this->uid, 2)['data'];
            $cartAmount = number_format($cartService->getUserCartAmount($this->uid)['data'], 2);
            $posterCount = 0;
            try {
                $posterCount = \think\facade\Db::name('saved_products')->where('uid', $this->uid)->count();
            } catch (\Throwable $e) {
                $posterCount = 0;
            }
        }

        return json(dataReturn(0, 'success', [
            'top'         => $top,
            'adv'         => $gg,
            'hotlist'     => $hotlist,
            'links'       => $links,
            'cus'         => $cus,
            'footlist'    => $foot,
            'conf'        => $conf,
            'zm'          => range('A', 'Z'),
            'sz'          => range(0, 9),
            'type1Cart'   => $type1Cart,
            'type2Cart'   => $type2Cart,
            'posterCount' => $posterCount,
            'cartAmount'  => $cartAmount,
        ]));
    }
}
