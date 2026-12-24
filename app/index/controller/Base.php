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

namespace app\index\controller;

use app\BaseController;
use app\common\model\system\WebsiteAdv;
use app\common\model\system\WebsiteLinks;
use app\common\service\CartService;
use app\common\service\HotSearchService;
use think\facade\App;
use think\facade\View;
use app\common\model\system\Customer;
use app\common\service\UserService;
use app\common\service\ArticleService;
use app\common\model\goods\GoodsCate;
use app\index\service\CateService;

class Base extends BaseController
{
    public function initialize()
    {
        // JWT → session 桥接：新站登录态存于 cookie token，旧 index 控制器依赖 session。
        // 浏览器访问 /index/* 时（如导出 Excel）始终以 token 为准刷新 session，
        // 避免残留的旧 session（home_user_id 指向别的用户）导致取到错误的数据。
        $token = cookie('token');
        if (empty($token)) {
            $token = getHeaderToken();
        }
        if (!empty($token)) {
            $u = getJWT($token);
            if (!empty($u['id'])) {
                session('home_user_id', intval($u['id']));
            }
        }

        $base = getConfByType('base');
        // if (request()->isMobile()) {
        //     header('location:' . $base['h5_domain']);
        //     exit;
        // }

        // 检测站点是否关闭
        $isClose = $base['is_open'];
        if ($isClose != 1) {
            exit(file_get_contents(App::getAppPath() . 'view' . DS . 'default' . DS . 'close.html'));
        }


        $cartService = new CartService();

        if (session('home_user_id')) {
            $cartlist = $cartService->detail(10, session('home_user_id'), 1)['data'];

            if ($cartService->getUserCartNumber(session('home_user_id'), 1)['data'] == 0) {
                $cartlist = [];
            }
        } else {
            $cartlist = [];
        }


        $isnav = 1;

        $conller = $this->app->request->controller();
        if($_SERVER['HTTP_HOST'] == 'store.szsmld.com' && $conller != 'Page'){
            exit('暂不对外展示');
        }
        $action = $this->app->request->action();

        $pa = $this->app->request->param();

        if (isset($pa['id'])) {
            $fid = $pa['id'];
        } else {
            $fid = 0;
        }


        if ($conller == 'Index' && $action == 'seller') {
            $conller = 'Seller';
        }

        if ($conller == 'Cate' && $action == 'product') {
            $conller = 'Product';
        }

        if ($conller == 'Store' && $action == 'type') {
            $conller = 'Type';
        }

        $zm = range('A', 'Z');
        $sz = range(0, 9);

        $navMap = [
            'Cate' => ($fid == 144) ? 21 : 2,
            'Goods' => 2,
            'Brand' => 3,
            'Brands' => 22,
            'Store' => 4,
            'Seller' => 11,
            'Coupon' => 6,
            'Replace' => 7,
            'Supply' => 12,
            'Purchase' => 8,
            'Bom' => 9,
            'Journal' => 10,
            'Integral' => 21,
            'Article' => 22,
            'Type'=>30,
            'Product'=>31
        ];

        $isnav = $navMap[$conller] ?? null;

        // 顶部广告：原表 sp_website_adv 首行为 id=1；合并到 sp_website_block 后 id 会变化，做兜底取首条
        $websiteAdv = new WebsiteAdv();
        $topData = null;
        $r1 = $websiteAdv->findOne(['id' => 1], '*');
        if (!empty($r1['data'])) {
            $topData = $r1['data'];
        } else {
            $r2 = $websiteAdv->getAllList([], '*', 'id asc', 1);
            if (!empty($r2['data']) && count($r2['data']) > 0) {
                $topData = $r2['data'][0];
            }
        }
        $top = $topData ? $topData->toArray() : [];

        $websiteAdv = new WebsiteAdv();
        $ggRes = $websiteAdv->getAllList(['position' => 2], '*', 'id asc');
        $gg = !empty($ggRes['data']) ? $ggRes['data']->toArray() : [];
        //热搜
        $hot = new HotSearchService();
        $hotlist = $hot->getHotSearchList(8);

        //友情链接
        $link = new WebsiteLinks();
        $links = $link->where(['status' => 1])->select();
        //客服
        $customer = new Customer();
        $cus = $customer->order('ord1 desc')->select();

        $user = new UserService();
        $uid = session('home_user_id');
        if($uid > 0){
            $userinfo =   $user->getUserInfo($uid)['data']['userInfo'];
            $cate = new CateService();
            $postercount = count($cate->getPosterList());
            View::assign('group_id',$userinfo['group_id']);
            View::assign('uid',$uid);
            View::assign('postercount',$postercount);
        }else{
            View::assign('group_id',0);
            View::assign('uid',0);
            View::assign('postercount',0);
        }
        $cateModel = new GoodsCate();
        $cateList = $cateModel->getAllList([
            [ ['status', '=', 1 ] ]
        ], 'id,pid,name,icon,amount', 'amount desc','500')['data'];

        $foot =  (new ArticleService())->getBottomHelp();
        $base = getConfByType('base');

        View::assign([
            'title' => $base['website_title'],
            'key' => $base['website_key'],
            'desc' => $base['website_desc'],
            'userInfo' => getFrontUserInfo(),
            'conf' => getConfByType('base'),
            'cartNum' => empty(session('home_user_id')) ? 0.00 : $cartService->getUserCartNum(session('home_user_id'))['data'],
            'type1Cart' => empty(session('home_user_id')) ? 0 : $cartService->getUserCartNumber(session('home_user_id'), 1)['data'],
            'type2Cart' => empty(session('home_user_id')) ? 0 : $cartService->getUserCartNumber(session('home_user_id'), 2)['data'],
            'type3Cart' => empty(session('home_user_id')) ? 0 : $cartService->getUserCartNumber(session('home_user_id'), 3)['data'],
            'type4Cart' => empty(session('home_user_id')) ? 0 : $cartService->getUserCartNumber(session('home_user_id'), 4)['data'],
            'cartAmount' => empty(session('home_user_id')) ? 0.00 : number_format($cartService->getUserCartAmount(session('home_user_id'))['data'], 2),
            'isnav' => $isnav,
            'cartlist' => $cartlist,
            'zm' => $zm,
            'sz' => $sz,
            'top' => $top,
            'adv' => $gg,
            'hotlist' => $hotlist['data'],
            'links' => $links,
            'cus' => $cus,
            'footlist'=>$foot,
            'topcate' => makeTree($cateList->toArray()),
            'xvni'=>$base['xvni']??1,
            'vprice1'=>$base['price1'],
            'vprice100'=>$base['price100'],
            'vprice1000'=>$base['price1000'],
            'vprice10000'=>$base['price10000'],

        ]);
    }
}