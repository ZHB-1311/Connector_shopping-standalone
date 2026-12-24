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

use app\index\service\BrandsService;
use app\common\model\goods\GoodsBrands;
use app\common\model\seller\Seller;
use think\facade\View;

class Brands extends Base
{


    public function cates(BrandsService $brandsService)
    {

        $cateId = input('param.id', 0);
        $level = input('param.level', 1);
        $limit = input('param.limit', 20);
        $sortPrice = input('param.p_s', 'asc');
        $search = input('param.search');
        $cateInfo = $brandsService->getOneCateList($cateId);
        View::assign($cateInfo['data']);
        return View::fetch('cate/brands');
   }

    public function brand(BrandsService $brandsService)
    {

        $cateId = input('param.brand_id', 0);
        $level = input('param.level', 1);
        $limit = input('param.limit', 20);
        $sortPrice = input('param.p_s', 'asc');
        $search = input('param.search');


        if (!empty($search)) {

            $cateInfo = $brandsService->searchGoods($search, $limit);
            View::assign($cateInfo['data']);
        } else {

            $cateInfo = $brandsService->getCateList($cateId, $level, $limit, $sortPrice);
            View::assign($cateInfo['data']);


        }
        return View::fetch('cate/brandss');
    }


    public function ajaxPro(BrandsService $brandsService)
    {
        $cateId = input('param.id', 0);
        $limit = input('param.limit', 30);
        $str = input('param.str');
        $name = input('param.name');
        $tname = input('param.tname');
        $nid = input('param.nid');
        $ut = input('param.ut');
        $brand_id = input('param.brand_id');
        $seller_id = input('param.seller_id');

        $sortname = input('sortname');
        $sorttype = input('sorttype');
        $stock = input('stock');


        if ($sortname && $sortname !== 'comprehensive') {
            $order = 'goods.' . $sortname . ' ' . $sorttype;
        } else {
            $order = input('param.order', 'goods.id desc');
        }

        $wg = $search = $nut = [];


        if (is_array($str) || isset($brand_id[0]) > 0 || isset($seller_id[0]) > 0) {

            if (is_array($str)) {
                foreach ($str as $k => $v) {
                    if ($v) {
                        $wg['rule.item' . $k] = $v[0];

                    }

                }
            }


            if ($brand_id > 0) {
                $wg['rule.brand_id'] = $brand_id;
                $ut['brand_id']['title'] = '品牌';
                $ut['brand_id']['id'] = $brand_id;
                $sname = GoodsBrands::fieLd('name,enname')->find($brand_id);
                $ut['brand_id']['item'] = $sname->name . '/' . $sname->enname;

            }
            if ($seller_id > 0) {
                $wg['rule.seller_id'] = $seller_id;
                $ut['seller_id']['title'] = '供应商';
                $ut['seller_id']['id'] = $seller_id;
                $sname = Seller::fieLd('name')->find($seller_id);
                $ut['seller_id']['item'] = mb_substr($sname->name, 0, 1, 'UTF-8') . '**' . mb_substr($sname->name, -1, 1, 'UTF-8');

            }
            if ($sortname == 'is_hot' || $sortname == 'is_recommend ' || $sortname == 'is_new') {
                $wg[$sortname] = 1;
            }

            $search = $brandsService->matchAttr($cateId, $wg, $order, $limit);
        }


        if (is_array($ut)) {
            foreach ($ut as $k => $v) {
                if ($v['title']) {
                    $nut[$k] = $v;

                }

            }
        }


        //搜索
        if (isset($search['data'])) {
            $count = $search['data']['count'];
            if ($count < 1) {
                $info['code'] = -1;
                $info['count'] = $count;
            } else {

                $info = $search;
                $info['data']['kname'] = ['name' => $name, 'tname' => $tname, 'nid' => $nid];
                $info['data']['nut'] = $nut;
                $info['data']['count'] = $count;

            }

            return json($info);
            exit;


        } else {

            if ($sortname == 'is_hot' || $sortname == 'is_recommend ' || $sortname == 'is_new') {

                $whe[] = ['goods.' . $sortname, '=', 1];
            } else {
                $whe = [];
            }

            if (isset($stock) && $stock == 1) {
                $whe[] = ['goods.stock', '>', 0];
            }
            if (isset($stock) && $stock == 2) {
                $whe[] = ['goods.stock', '>=', 0];
            }


            $info = $brandsService->getCateGoods($cateId, $limit, $order, '', $whe);

            return json($info);


        }
    }

    public function apiName(BrandsService $brandsService)
    {
        $name = input('param.name') ?? '';
        $cids = input('param.cids') ?? [];
        $type = input('param.type') ?? [];

        if ($name) {
            return json_encode($brandsService->getSname($name));
            exit;
        }

        if ($type) {  //分类ID
            return json_encode($brandsService->getTname($type));
            exit;
        }

        if ($cids) {
            return json_encode($brandsService->getCname($cids));
            exit;
        }

        if (!$name && !$cids && !$type) {
            return json_encode($brandsService->getCname(0));
            exit;

        }

    }


}