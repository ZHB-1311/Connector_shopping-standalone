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

use app\common\service\CartService;
use app\common\service\ExcleService;
use think\facade\View;
use think\facade\Db;

class Cart extends Base
{
    public function initialize()
    {
        parent::initialize();
        pcLoginCheck();
    }

    /**
     * 加入购物车
     */
    public function add(CartService $cartService)
    {
        return json($cartService->addCart(input('post.'), session('home_user_id')));
    }

    /**
     * 购物车详情
     */
    public function detail(CartService $cartService)
    {
        $type = input('param.type', 1);



        if (request()->isAjax()) {

            return json($cartService->detail(input('param.limit', 1), session('home_user_id'),$type));
        }
        View::assign('type',$type);
        return View::fetch();
    }

    /**
     * 移除购物车
     */
    public function remove(CartService $cartService)
    {
        return json($cartService->removeCartGoods(input('param.id'), session('home_user_id')));
    }

    public function excel(ExcleService $excleService,CartService $cartService)
    {
        $type = input('param.type');
        $ctype = input('param.ctype');



        if($type == 2){
            $sheetTitle = '报价单';
        }
        if($type == 3){
            $sheetTitle = '样品单';
        }
        if($type == 4){
            $sheetTitle = '采购单';
        }


        $fname ="华宇创-".$sheetTitle.date('Y.m.dHis', time() );
        $expTableData= $cartService->cartDetail(input('param.limit', 1), session('home_user_id'),$type)['data'];

        $excleService->exportExcel($expTableData,$fname,$sheetTitle,$ctype,input('param.'));

    }


    public function batchRemove(CartService $cartService)
    {
        return json($cartService->batchRemove(input('param.ids'), session('home_user_id')));
    }

    public function num(CartService $cartService){
        return json($cartService->setNum(input('param.'), session('home_user_id')));

    }

    public function price(CartService $cartService){
        return json($cartService->setPrice(input('param.'), session('home_user_id')));

    }

    public function searchCartList()
    {
        $name = input('get.name', '');
        $type = input('get.type', 0);

        $where = [];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }
        if ($type > 0) {
            $where[] = ['type', '=', $type];
        }

        $list = Db::name('cart_list')
            ->where($where)
            ->field('id, name, username, tel, fax, address, po, address1, address2, tax, pay')
            ->limit(20)
            ->order('id desc')
            ->select();

        return json(['code' => 1, 'data' => $list ?: []]);
    }


}