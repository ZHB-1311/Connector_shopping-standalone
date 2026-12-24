<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------

use app\index\controller\Base;
namespace app\index\controller\goods;
use app\common\service\GoodsService;
use app\common\model\goods\GoodsCate;
use app\common\service\UserService;
use app\common\service\UserCollectService;
use think\facade\View;

class Goods extends Base
{
    /**
     * 商品详情页
     */
    public function detail(GoodsService $goodsService)
    {
        error_reporting(E_ERROR);
        $goodsId = input('param.id');
        $type = input('param.type', 1);

        $res = $goodsService->getGoodsDetail($goodsId);
        $parentCategories = GoodsCate::where('pid', 0)->select();

        if ($res['code'] != 0) {
            return build404($res);
        }
        $user = new UserService();
        $uid = session('home_user_id');

        if($uid > 0){
            $userinfo =   $user->getUserInfo($uid)['data']['userInfo'];
            View::assign('group_id',$userinfo['group_id']);
            View::assign('uid',$uid);
        }else{
            View::assign('group_id',0);
            View::assign('uid',0);
        }


        View::assign('parentCategories',$parentCategories);
        View::assign('goodsDetail',$res['goodsDetail']);
        View::assign('countl',$res['countl']);
        View::assign('rec',$res['rec']);
        View::assign('hotSale',$res['hotSale']);
        View::assign('purchaselist',$res['purchaselist']);
        View::assign('supplylist',$res['supplylist']);
        View::assign('cinfo',$res['cinfo']);
        View::assign('coulist',$res['coulist']);
         View::assign('g_id',$goodsId);



        View::assign(['type' => $type]);

        return View::fetch();
    }

    /**
     * 商品规格详情
     */
    public function goodsRuleDetail(GoodsService $goodsService)
    {
        return json($goodsService->getGoodsRuleDetail(input('param.sku'), input('param.goods_id')));
    }

    /**
     * 获取商品评论
     */
    public function getComments(GoodsService $goodsService)
    {
        if (request()->isAjax()) {

            return json($goodsService->getComments(input('param.')));
        }
    }

    public function ajaxsubmit(GoodsService $goodsService){

        // 先过权限再动数据：仅前台管理员/运维或后台授权账号可改商品（修复：此前只拦 isAjax，公网可匿名改商品）
        verify_goods_admin();
        if (request()->isAjax()) {
            return json($goodsService->ajaxSubmit(input('param.')));
        }

    }
    public function ajaxsubmitcont(GoodsService $goodsService){

        // 同 ajaxsubmit：先鉴权再进业务（verify_goods_admin 不通过会直接 401/403 退出）
        verify_goods_admin();
        if (request()->isAjax()) {
            return json($goodsService->ajaxSubmitCont(input('param.')));
        }

    }

    public function down(GoodsService $goodsService){
        return json(  $goodsService->down(input('param.')) );

    }
    public function addColl(UserCollectService  $coll){
        if (request()->isAjax()) {
            $coll->addCollect(input('param.'));
        }
    }

    public function getRule(GoodsService $goodsService){
        if (request()->isAjax()) {
            return json($goodsService->getRule(input('param.')));
        }
    }


}