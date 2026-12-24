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

use app\index\service\CateService;
use app\common\model\goods\GoodsBrands;
use app\common\model\seller\Seller;
use app\common\model\goods\GoodsCate;
use app\common\service\UserService;
use think\facade\View;

class Cate extends Base
{
    public $shudi = [['id' => 1, 'name' => '国际'], ['id' => 2, 'name' => '中国大陆'], ['id' => 3, 'name' => '中国台湾']];

    public function index(CateService $cateService)
    {
        $cateId = input('param.id', 0);
        $level = input('param.level', 1);
        $limit = input('param.limit', 20);
        $sortPrice = input('param.p_s', 'asc');
        $search = input('param.search');


        if (!empty($search)) {

            $cateInfo = $cateService->searchGoods(['search' => $search], (int) $limit);
            View::assign($cateInfo['data']);

        } else {

            $cateInfo = $cateService->getCateList($cateId, $level, $limit, $sortPrice);
            $res = $cateService->getSInfo($cateId);


            View::assign($cateInfo['data']);
            View::assign('rec', $res['rec']);
            View::assign('hotSale', $res['hotSale']);
            View::assign('purchaselist', $res['purchaselist']);
            View::assign('supplylist', $res['supplylist']);

        }


        return View::fetch();


    }

    public function cates(CateService $cateService)
    {

        $cateId = input('param.id', 0);
        $level = input('param.level', 1);
        $limit = input('param.limit', 20);
        $sortPrice = input('param.p_s', 'asc');
        $search = input('param.search');

        $cateInfo = $cateService->getOneCateList($cateId);
        View::assign($cateInfo['data']);
        View::assign('isMenu',1);
        return View::fetch('cate/cate');
    }

    public function catesall(CateService $cateService)
    {

        $cateId = input('param.id', 0);
        $level = input('param.level', 1);
        $limit = input('param.limit', 20);
        $sortPrice = input('param.p_s', 'asc');
        $search = input('param.search');

        $cateInfo = $cateService->getOneCateList($cateId);
        View::assign($cateInfo['data']);
        return View::fetch('cate/cateall');

    }


    public function ajaxPro(CateService $cateService)
    {






        $cateId = input('param.id', 0);
        $limit = input('param.limit', 60);
        $str = input('param.str');
        $name = input('param.name');
        $tname = input('param.tname');
        $nid = input('param.nid');
        $ut = input('param.ut');
        $brand_id = input('param.brand_id');
        $seller_id = input('param.seller_id');
        $shudi_id = input('param.shudi_id');
        $sortname = input('sortname')??'views';
        $sorttype = input('sorttype')??'desc';
        $stock = input('stock');
        $minprice = input('minprice') ? input('minprice') : 0;
        $maxprice = input('maxprice') ? input('maxprice') : 0;
        $bnum = input('bnum') ? input('bnum') : 0;
        $se = input('param.search','');
        $zhedie = input('zhedie')??1;
        
        $qid = input('param.qid', 0); // 促销


        if ($sortname && $sortname !== 'comprehensive') {
            $order = 'goods.' . $sortname . ' ' . $sorttype;
        } else {
            $order = input('param.order', 'goods.id asc');
        }

        $wg = $search = $nut = $ids =  [];
        if ( (is_array($ut) || isset($brand_id[0]) > 0 || isset($shudi_id[0]) > 0 || isset($seller_id[0]) > 0 || $se) ) {
            if (is_array($ut)) {

                foreach ($ut as $k => $v) {

                    foreach ($v['id'] as $id) {

                        // $wg[] = ['value.val_id', '=', $ids];
                        $ids[]=$id;

                    }
                }
                // $ut['attrs'] = $ut;
            }

            if($se){
                $wg[] = ['goods.name|goods.sku', 'like', '%' . $se . '%'];
            }


            if ($brand_id > 0) {
                $wg['goods.brand_id'] = $brand_id;
                $ut['brand_id']['title'] = '品牌';
                $ut['brand_id']['id'] = $brand_id;
                $sname = GoodsBrands::fieLd('name,enname')->find($brand_id);
                $ut['brand_id']['item'] = $sname->name . '/' . $sname->enname;
            }
            if ($shudi_id > 0) {
                $wg['goods.shudi'] = $shudi_id;
                $ut['shudi_id']['title'] = '品牌属地';
                $ut['shudi_id']['id'] = $shudi_id;
                $j = $shudi_id[0] - 1;
                $sname = $this->shudi[$j];
                $ut['shudi_id']['item'] = $sname['name'];
            }
            if ($seller_id > 0) {
                $wg['goods.seller_id'] = $seller_id;
                $ut['seller_id']['title'] = '供应商';
                $ut['seller_id']['id'] = $seller_id;
                $sname = Seller::fieLd('name')->find($seller_id);
                $ut['seller_id']['item'] = mb_substr($sname->name, 0, 1, 'UTF-8') . '**' . mb_substr($sname->name, -1, 1, 'UTF-8');

            }
            if ($sortname == 'is_hot' || $sortname == 'is_recommend' || $sortname == 'is_new') {
                $wg[$sortname] = 1;
            }


            $search = $cateService->matchAttr($cateId, $wg, $order, $limit,  $ids ,$zhedie);
        }





        if (is_array($ut)) {
            foreach ($ut as $k => $v) {

                if($k == 'shudi_id' || $k == 'seller_id' || $k == 'brand_id' ){

                    $nut[$k]['title'] =  $v['title'] ;
                    $nut[$k]['item'] =  $v['item'] ;
                    $nut[$k]['name'] =  $k ;
                    $nut[$k]['id'] = $v['id'][0];

                } else{

                    $nut[$k]['title'] =  $v['title'][0] ;
                    $nut[$k]['item'] =  $v['name'][0] ;
                    $nut[$k]['id'] = $v['id'][0];
                    $nut[$k]['name'] =  $k ;
                }


            }
        }




        //搜索
        if (isset($search['data'])) {
            $count = $search['data']['count'];
            if ($count < 1) {
                $info['code'] = -1;
                $info['count'] = $count;
                $info['data']['nut'] = $nut;
            } else {

                $info = $search;
                $info['data']['kname'] = ['name' => $name, 'tname' => $tname, 'nid' => $nid];
                $info['data']['nut'] = $nut;
                $info['data']['count'] = $count;

            }

            return json($info);
            exit;


        } else {



            if ($sortname == 'is_hot' || $sortname == 'is_recommend' || $sortname == 'is_new'  || $sortname == 'is_free'  || $sortname == 'is_discount') {

                $whe[] = ['goods.' . $sortname, '=', 1];
            } else {
                $whe = [];
            }

            if ($qid == 1 ){
                $whe[] = ['goods.is_discount' , '=', 1];
            }

            if (isset($minprice) || isset($maxprice) || isset($bnum)) {

                if ($minprice == 0) {
                    $whe[] = ['goods.price', '>=', 0];
                } else {
                    $whe[] = ['goods.price', '>=', $minprice / 3];
                }

                if ($maxprice == 0) {
                    $whe[] = ['goods.price', '>=', 0];
                } else {
                    $whe[] = ['goods.price', '<=', $maxprice / 3];
                }

                if ($bnum == 0) {
                    $whe[] = ['goods.stock', '>=', 0];
                } else {
                    $whe[] = ['goods.stock', '>', $bnum];
                }
            }
            if (isset($stock) && $stock == 1) {
                $whe[] = ['goods.stock', '>', 0];
            }
            if (isset($stock) && $stock == 2) {
                $whe[] = ['goods.stock', '>=', 0];
            }
            if ($sortname == 'comprehensive'){
                $zh=1;
            }else{
                $zh=0;
            }
            $info = $cateService->getCateGoods($cateId, $limit, $order, '', $whe,$zhedie,$zh);




            /*****/
            return json($info);


        }
    }



    public function product(CateService $cateService){

        $info = $cateService->getPromotion();



        View::assign([
            'info' => $info['data']['info']
        ]);

        return View::fetch( );
    }



    /**
     * 获取前台广告列表
     */
    public function hotlist(CateService $advService)
    {
        try {
            $param = input('param.');

            // 只获取审核通过的广告
            $param['status'] = 1;

            // 调用服务类获取前台广告
            $result = $advService->getFrontAdvList($param);

            return json($result);

        } catch (\Exception $e) {
            return json([
                'code' => -1,
                'msg' => '获取失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 获取分类列表
     */
    public function categories(GoodsCate $goodsCateModel)
    {
        try {
            $cate = $goodsCateModel->getAllList([
                'status' => 1,
                'pid' => 0
            ], 'id,pid,name', 'sort asc')['data']->toArray();

            return json([
                'code' => 0,
                'msg' => 'success',
                'data' => $cate
            ]);

        } catch (\Exception $e) {
            return json([
                'code' => -1,
                'msg' => '获取失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 获取单个广告详情
     */
    public function detail(CateService $advService)
    {
        try {
            $id = input('param.id', 0);

            if (empty($id)) {
                return json(['code' => -1, 'msg' => '广告ID不能为空']);
            }

            // 获取广告信息
            $advInfo = Db::name('website_hot')
                ->where('id', $id)
                ->where('status', 1) // 只获取审核通过的
                ->field('id,name,desction,pic_url,size,cate_id,tag,target_url,create_time')
                ->find();

            if (empty($advInfo)) {
                return json(['code' => -1, 'msg' => '广告不存在或未通过审核']);
            }

            return json([
                'code' => 0,
                'msg' => 'success',
                'data' => $advInfo
            ]);

        } catch (\Exception $e) {
            return json([
                'code' => -1,
                'msg' => '获取失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 按分类获取广告
     */
    public function byCategory(CateService $advService)
    {
        try {
            $param = input('param.');

            if (empty($param['cate_id'])) {
                return json(['code' => -1, 'msg' => '分类ID不能为空']);
            }

            // 只获取审核通过的广告
            $param['status'] = 1;
            $param['cate_id'] = $param['cate_id'];

            // 调用服务类获取前台广告
            $result = $advService->getFrontAdvList($param);

            return json($result);

        } catch (\Exception $e) {
            return json([
                'code' => -1,
                'msg' => '获取失败: ' . $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 获取热门广告
     */
    public function hot(CateService $advService)
    {
        return View::fetch( );
    }

    /**
     * 统计广告点击量
     */
    public function click()
    {
        try {
            $id = input('param.id', 0);

            if (empty($id)) {
                return json(['code' => -1, 'msg' => '广告ID不能为空']);
            }

            // 更新点击量
            Db::name('website_hot')
                ->where('id', $id)
                ->where('status', 1)
                ->inc('click_count', 1)
                ->update();

            return json(['code' => 0, 'msg' => 'success']);

        } catch (\Exception $e) {
            return json(['code' => -1, 'msg' => '统计失败']);
        }
    }

}
