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

namespace app\index\service;

use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerCate;
use app\common\model\seller\SellerType;
use app\common\model\system\Article;
use app\common\model\system\ArticleCate;
use app\common\model\goods\GoodsBrands;
use app\common\model\system\WebsiteSlider;
use app\common\model\system\WebsiteAdv;
use app\common\model\user\UserAgreement;
use app\common\model\system\Purchase;
use app\common\model\system\Supply;
use app\common\model\BaseModel;
use app\common\model\system\Partner;
use app\common\model\user\User;





class HomeService
{


    /**
     * 首页数据（带 60 秒整包缓存：首页各模块数据低频变化，原实现 ~0.9s/次是首页 SSR 的最大头；
     * 键带 cateCacheVer() 版本号，商品保存时 bumpCateCache() 会自动换键失效）
     * @return array
     */
    public function getHomeData(): array
    {
        // 缓存键：版本号联动分类缓存，商品/分类变动后自然失效
        $ck = 'whome_index_v1_' . cateCacheVer();
        // 命中缓存直接返回（文件缓存读取毫秒级；旧 PC 模板 app/index/controller/Index.php 同样受益）
        $cached = cache($ck);
        if (is_array($cached) && $cached) {
            return $cached;
        }
        // 未命中：实时构建一次
        $data = $this->buildHomeData();
        // 写缓存失败不影响返回（异常时静默降级为每次实时计算，不阻断线上）
        try {
            cache($ck, $data, 60);
        } catch (\Throwable $e) {
        }
        return $data;
    }

    /**
     * 构建首页各模块数据（原 getHomeData 主体，改为私有方法供缓存壳调用）
     * @return array
     */
    private function buildHomeData(): array
    {


        // 幻灯
        $websiteModel = new WebsiteSlider();
        $flash = $websiteModel->getAllList(['position' => 2], '*', 'sort desc')['data'];
        foreach ($flash as $key => $vo) {
            $flash[$key]['pic_url'] = str_replace('\\', '/', $vo['pic_url']);
        }
        $websiteAdv = new WebsiteAdv();
        $gg = $websiteAdv->getAllList(['position' => 2], '*','id asc',30)['data']->toArray();




        // 分类

        $cateModel = new GoodsCate();

        // limit 显式给足 5000：分类总数已达 1,727（连接器2~7 各带 237 个二级），
        // 默认 500 会把 id 较大的新一级截断，首页一级导航里看不到它们。
        $cateList = $cateModel->getAllList([
            [ ['status', '=', 1 ] ]
        ], 'id,pid,name,icon,amount', 'sort asc,id asc', 5000)['data'];

        // 分类商品数：sp_goods_cate.amount 是历史存量列（商品增删后不会自动更新，首页一直显示旧数字）。
        // 复用分类页同一套实时统计 CateService::cateLiveCounts()：按 sp_goods.cate_ids 统计可见商品
        // （is_show=1 且 is_del=2），父类目的数字已包含子类目商品，不能再累加；
        // 结果带 cache（版本号由 bumpCateCache() 在商品保存时递增），不会拖慢首页。
        $cateRows = $cateList->toArray();
        $liveCounts = (new CateService())->cateLiveCounts();
        foreach ($cateRows as $idx => $cateRow) {
            $cateRows[$idx]['amount'] = $liveCounts[(int)$cateRow['id']] ?? 0;
        }
        //品牌

        $goodsBrandsModel = new GoodsBrands();
        $bwhere[] = ['id','>',0];
        $imgb =  $goodsBrandsModel->getAllList($bwhere,'id,name,icon,enname','id desc',15)['data']->toArray();

        //采购.
        $cwhere[] = ['status','=',1];
        $purlist = [];
        try {
            $purchase =  new Purchase();
            $purlist =   $purchase->getAllList($cwhere,'id,title,ctime,province,city,name,tel,product','id desc',30)['data']->toArray();
        } catch (\Throwable $e) {
            $purlist = [];
        }

        foreach ($purlist as $k => $v) {
            $purlist[$k]['name'] = mb_substr($v['name'], 0, 1, 'UTF-8');
            $purlist[$k]['tel'] = substr($v['tel'], 0, 3) . '*****' . substr($v['tel'], -3);

            if($v['product']){

                $l = json_decode($v['product'], true);
                $nu = 0;
                foreach ($l as $ks => $vs) {
                    $nu += $vs['buynum'];
                }
                $purlist[$k]['num'] = $nu;

            }else{
                $purlist[$k]['num'] = '面议';
            }



        }
        // 供应
        $swhere[] = ['status','=',1];
        $supply = new Supply();
        $suplist = $supply->getAllList($swhere,'id,title,pics,price,num,ctime','id desc',18)['data']->toArray();

        foreach ($suplist as $k => $v) {
            if(isset($v['pics'])){
                $suplist[$k]['pics'] = @json_decode($v['pics'],true)[0];
            }

        }



        //店铺

        $sellerModel = new Seller();
        $dwhere[] = ['id','>',0];
        $storelist =   $sellerModel->getAllList($dwhere,'id,shop_logo,name,ys,cdate,create_time','id desc',50)['data']->toArray();
        foreach ($storelist as $k=>$v){

            $storelist[$k]['name'] =   dataComName($v['name']);
        }

        /*
         $brand = new GoodsBrands();
         $brandlist =   $brand->getAllList($dwhere,'id,name','id desc',50)['data']->toArray();
         foreach ($brandlist as $k=>$v){

             $brandlist[$k]['name'] =   dataComName($v['name']);
         }
        */

        $users = new User();
        $brandlist = $users->getAllList($dwhere,'id,username,nickname','id desc',50)['data']->toArray();
        foreach ($brandlist as $k=>$v){

            $brandlist[$k]['name'] =   dataComName($v['username']);
            $brandlist[$k]['nickname'] =   dataComName($v['nickname']);
        }




        // 文章
        $article = new Article();

        $companyNews = $article->getLimitList(['cate_id' => 2], 8)['data'];
        $companyNews1 = $article->getLimitList(['cate_id' => 3], 26)['data'];

        // 行业新闻分类名（供首页新闻模块展示分类标签）
        $newsCateMap = (new ArticleCate())->where('isc', 1)->column('name', 'id');
        foreach ($companyNews as $nk => $nv) {
            $companyNews[$nk]['cate_name'] = $newsCateMap[$nv['cate_id']] ?? '';
        }

        // 精品推荐
        $goodsModel = new Goods();

        $c_id = [7=>'USB插座',1=>'记忆卡座',59=>'TYPE C',23=>'网络插座',12=>'HDMI高清插座',19=>'Wafer针座',22=>'开关按键',21=>'耳机座',33=>'D-SUB插座',77=>'接线端子',20=>'DC电源座',18=>'FPC插座'];  //热门分类
        $c_array=[];
        $base =  getConfByType('base');
        foreach($c_id as $k=>$v){
            $c_array[$k]['cid']=$k;
            $c_array[$k]['name']=$v;
            $gIds = (new Goods())->whereRaw(cateMemberWhere($k))->column('id');

            $recommendList = $goodsModel->getLimitList([
                ['is_recommend', '=', 1],
                ['is_del', '=', 2],
                ['is_show', '=', 1],
                ['id', 'in', $gIds]
            ], 20, 'id,name,slider_image,logoimg,sales,price,original_price,sku,bzs,bzdw')['data'];
            foreach ($recommendList as $key => $v) {
                $recommendList[$key]['pic'] = goods_display_img($v['logoimg'] ?? '', $v['slider_image']);
                // 列表卡片直接读 slider_image 字段，这里同步成按水印开关映射后的地址（原来裸返回库里的水印缓存地址）
                $recommendList[$key]['slider_image'] = goods_viewer_images($v['slider_image'] ?? '');
                // logoimg 库里存的是水印缓存地址，裸返回会绕过开关，这里同样归一
                $recommendList[$key]['logoimg'] = goods_logoimg($v['logoimg'] ?? '', $v['slider_image'] ?? '');




                if (is_string($v['listprice'])) {
                    $listprice = json_decode($v['listprice'], true);
                } else {
                    $listprice = $v['listprice']; // It's already an array
                }


                $listp = [];
                $xprice = 0;
                if (isset($listprice)) {
                    foreach ($listprice as $ks => $vs) {

                        if ($vs['price'] > 0) {
                            $listp[$ks] = $vs;
                            $xprice =    $vs['price'];
                        }

                    }


                }

                $nplist =   $listp?$listp: dataPrice($v);






                if( $xprice>0 ){
                    $recommendList[$key]['price'] =  $xprice ?? '面议';
                }else{

                    $recommendList[$key]['price'] =rtrim( sprintf("%.3f",  $v['price']*$base['price10000']),'0.') ?? '面议';
                }





            }
            $c_array[$k]['glist'] = $recommendList;

        }






        //最新
        $newlist  = $goodsModel->getLimitList([

            ['is_del', '=', 2],
            ['is_show', '=', 1]
        ], 18, 'id,name,slider_image,logoimg,sales,price,original_price,sku,bzs,bzdw','id desc ')['data'];

        // 最新 / 热卖 / 数码办公 三段的 slider_image 同样按水印开关映射（列表卡片读的是这个字段）
        foreach ($newlist as $key => $vo) {
            $newlist[$key]['slider_image'] = goods_viewer_images($vo['slider_image'] ?? '');
            $newlist[$key]['logoimg'] = goods_logoimg($vo['logoimg'] ?? '', $vo['slider_image'] ?? '');
        }

        //热卖
        $hotlist = $goodsModel->getLimitList([

            ['is_del', '=', 2],
            ['is_show', '=', 1]
        ], 6, 'id,name,slider_image,logoimg,sales,price,original_price,sku,bzs,bzdw','sales desc ')['data'];


        foreach ( $hotlist as $key => $vo) {
            $hotlist[$key]['pic'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            $hotlist[$key]['slider_image'] = goods_viewer_images($vo['slider_image'] ?? '');
            $hotlist[$key]['logoimg'] = goods_logoimg($vo['logoimg'] ?? '', $vo['slider_image'] ?? '');
        }

        // 数码办公
        $pcIds = [2, 3, 4, 5, 7, 8, 9];
        $goodsIds = (new Goods())->whereRaw(cateMemberWhereIn($pcIds))->column('id');

        $pcList = $goodsModel->getLimitList([
            ['id', 'in', $goodsIds],
            ['is_del', '=', 2],
            ['is_show', '=', 1]
        ], 8, 'id,name,slider_image,logoimg,collects,price,original_price,bzs,bzdw')['data'];
        foreach ($pcList as $key => $vo) {
            $pcList[$key]['pic'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            $pcList[$key]['slider_image'] = goods_viewer_images($vo['slider_image'] ?? '');
            $pcList[$key]['logoimg'] = goods_logoimg($vo['logoimg'] ?? '', $vo['slider_image'] ?? '');
        }

        $seckillList = [];
        $seckillHour = 0;
        $endHour = 0;
        // 首页秒杀信息
        $res = [];
        try {
            $res = event('SeckillHomeData');
        } catch (\Throwable $e) {
            $res = [];
        }
        if (!empty($res)) {
            $seckillList = $res[0]['data']['list'];
            $seckillHour = $res[0]['data']['seckillHour'];
            $endHour = $res[0]['data']['seckillHour'] + $res[0]['data']['continueHour'];
        }

        // 文章

        $updateNews = $article->getLimitList(['cate_id' => 5], 6)['data'];

        $news = $article->getLimitList([['cate_id' ,'=', 1,'id','<>',75]], 3)['data'];


        // 推荐商户
        $sellerList = (new Seller())->getAllList([
            ['status', '=', 1]
        ], 'id,name,shop_logo,follow_num', 'follow_num desc')['data'];

        // 成交
        $array = $this->generateRecentData(80);

        // 热门品牌和合作伙伴
        $partner =  new Partner();
        $hotbrand = $partner->getAllList(['type'=>1],'*','sort desc', 27)['data'];
        $huoban = $partner->getAllList(['type'=>2],'*','sort desc', 27)['data'];

        $scount = (new Seller())->count();
        $ucount =$users->count();







        return dataReturn(0, 'success', [
            'flash' => $flash,
            'cate' => makeTree($cateRows),
            'recommend' => $recommendList,
            'pcList' => $pcList,
            'seckillList' => $seckillList,
            'seckillHour' => $seckillHour,
            'endHour' => date('Y-m-d ') . $endHour . ':00:00',
            'updateNews' => $updateNews,
            'companyNews' => $companyNews,
            'companyNews1' => $companyNews1,
            'news' => $news,
            'sellerList' => $sellerList,
            'brand1'=> $imgb,
            'purlist'=>$purlist,
            'suplist'=>$suplist,
            'storelist'=>$storelist,
            'array' => $array,
            'adv'=>$gg,
            'hotbrand'=>$hotbrand,
            'huoban'=>$huoban,
            'hotlists'=>$hotlist,
            'newlist'=>$newlist,
            'brandlist'=>$brandlist,
            'c_array'=>$c_array,
            'scount'=>$scount+5000,
            'ucount'=>$ucount+10000,

        ]);
    }

    /**
     * 获取用户协议
     * @param $type
     * @return array
     */
    public function getAgreement($type): array
    {
        $userAgreementModel = new UserAgreement();
        $info = $userAgreementModel->findOne([
            'type' => $type
        ], 'content')['data'];

        return dataReturn(0, 'success', $info);
    }

    /**
     * 获取商户经营类目
     * @return array
     */
    public function getSellerCate(): array
    {
        return (new GoodsCate())->getAllList(['pid'=>0]);
    }

    /**
     * 获取店铺类型
     * @return array
     */
    public function getSellerType(): array
    {
        return (new SellerType())->getAllList();
    }


    function generateRecentData()
    {
        $dataList = [];
        $baseSku = 'HYC-'; // SKU 基础部分
        $basePrice = 600;         // 基础价格

        for ($i = 0; $i < 80; $i++) {
            // 动态生成时间（最近20天，每天一条）
            $y = rand(1,8);
            $time = date('Y-m-d ', strtotime("-$y day"));
            $time = $time.' '.rand(10,23).':'.rand(10,59);
            // 模拟手机号脱敏（动态生成后4位）
            $telSuffix = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT); // 随机4位尾号

            $dh = [133,134,135,136,137,138,139,133,131,187,188,189,190,191,131,132,178,190,199,189,153,149,145,152,172];
            $tel = $dh[rand(0,17)].'****' . $telSuffix;

            // 动态生成 SKU（基础 + 递增序号）
            $chars = range('A', 'Z');
            shuffle($chars);
            $result2 = implode('', array_slice($chars, 0, 3));



            $sku = $baseSku .  $result2.'-'.(100 + rand(100,999)); // 示例：HYC10-HDMIA19-600, 601, ..., 619



            // 动态生成数量和价格（带随机浮动）
            $num =  rand(80, 5200);               // 数量在 1800~2200 随机
            $price = $basePrice + rand(-550, 90020)/10; // 价格在 680.36~690.36 随机

            $dataList[] = [
                'time'  => $time,
                'tel'   => $tel,
                'sku'   => $sku,
                'num'   => $num,
                'price' => number_format($price, 2, '.', '') // 保留两位小数
            ];
        }


        usort($dataList, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });

        return $dataList;
    }

    public  function partner($type){


        // 热门品牌和合作伙伴
        $partner =  new Partner();
//        $hotbrand = $partner->getAllList(['type'=>1],'*','sort desc', 100)['data'];
//        $huoban =   $partner->getAllList(['type'=>2],'*','sort desc', 100)['data'];

        $hotbrand =  $partner->where('type',$type)->order('sort desc')->paginate([
            'list_rows' => 60,
            'query' => [
                'type' => $type
            ],

        ]);
        $huoban =  $partner->where('type',$type)->order('sort desc')->paginate([
            'list_rows' => 60,
            'query' => [
                'type' => $type
            ],

        ]);

        $info['hotbrand']['list'] = $hotbrand ;
        $info['hotbrand']['pager'] = $hotbrand->render() ;

        $info['huoban']['list'] = $huoban ;
        $info['huoban']['pager'] = $hotbrand->render() ;

        return dataReturn(0, 'success', $info);

    }


    public function word($word){
        $goods = new Goods();

    }



}