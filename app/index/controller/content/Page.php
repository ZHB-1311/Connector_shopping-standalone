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
namespace app\index\controller\content;

use app\common\service\StoreService;
use think\facade\View;
use app\common\service\TempService;
use think\Request;
use app\common\model\seller\SellerReg;

class Page extends Base
{
    /**
     * 店铺街
     */
    public function index(StoreService $service)
    {

        $res = $service->getStoreList(input('param.'),3);

        // foreach($res['data']['slist'] as $k=>$v){

        //     foreach($res['data']['slist'][$k]['list'] as $ks =>$vs){
        //         $res['data']['slist'][$k]['list'][$ks]['name'] = dataComName($vs['name']);

        //     }

        // }

        View::assign([

            'cate_id' => $res['data']['cate_id'],
            'cate_list' => $res['data']['cate_list'],
            'clist' => $res['data']['clist'],
            'alist'=>$res['data']['alist'],
            'slists'=>$res['data']['slists'],
            'tseller'=>$res['data']['tseller'],
            'nseller'=>$res['data']['nseller'],
            'tnseller'=>$res['data']['tnseller'],
            'slist' => $res['data']['slist'],
            'cate_list' =>$res['data']['cate_list'],
        ]);

        return View::fetch();
    }

    public function login(StoreService $service)
    {
      if (request()->isPost()) {
          $param = input('param.name');
          return json(  $service->searchName($param) );
    }else{
        return View::fetch();
    }

    }


    public function register(StoreService $service)
    {
        if (request()->isPost()) {
            $param = input('param.name');
            return json(  $service->reg($param) );
        }else{
            return View::fetch();
        }

    }



    public function apply(){

        $ps = input('param.');
        $sellerreg = new SellerReg();
        $ps['ctime'] = now();
        $ps =  $sellerreg->insert($ps);
        return json(['code' => 0, 'msg' => '提交成功']);
   }





    public function search(StoreService $service){
        $param = input('param.name');
        return json(  $service->searchName($param) );


    }






    /**
     * 店铺详情
     */
    public function detail(StoreService $service)
    {
        $param = input('param.');



        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }

        // 店铺信息
        $res = $service->getInfo($param, 2);
        View::assign([
            'info' => $res['data']['info'],
            'isFollow' => $res['data']['isFollow'],
            'nav'=>1,
            'clist' => $res['data']['clist'],
        ]);

        // 店铺商品分类
        $res2 = $service->getCateList(['seller_id' => $param['id']]);
        View::assign([
            'cate' => $res2['data']
        ]);

        return View::fetch();
    }

    /**
     * @param StoreService $service
     * @return string
     */
    public function product(StoreService $service){
        $param = input('param.');
        $param['limit'] = 20;

        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }

        $res = $service->getInfoGoodsList($param,2);



        View::assign([
            'info' => $res['data']['info'],
            'list'=> $res['data']['list'],
            'pages'=> $res['data']['pages'],
            'isFollow' => $res['data']['isFollow'],
            'clist'=>$res['data']['clist'],
            'nav'=>2,
            'count'=>$res['data']['count'],
            'cid'=>$res['data']['cid'],
        ]);


        return View::fetch();

    }


    public function view(StoreService $service){
        $param = input('param.');
        $res = $service->getProduct($param);
        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }
        View::assign([
            'info' => $res['data']['info'],
            'vinfo'=> $res['data']['vinfo'],
            'clist'=>$res['data']['clist'],
            'cinfo'=>$res['data']['cinfo'],
            'gd'=>$res['data']['gd'],
            'isFollow' => $res['data']['isFollow'],
            'nav'=>2,

        ]);



        return View::fetch();
    }

    /**
     * @param StoreService $service
     * @return string
     */
    public function photos(StoreService $service){

        $param = input('param.');
        $res = $service->getPhotos($param,2);
        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }




        View::assign([
            'info' => $res['data']['info'],

            'isFollow' => $res['data']['isFollow'],

            'nav'=>3,
        ]);


        return View::fetch();

    }

    /**
     * @param StoreService $service
     * @return string
     */
    public function news(StoreService $service){

        $param = input('param.');
        $res = $service->getNews($param,2);
        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }
        View::assign([
            'info' => $res['data']['info'],
            'ainfo' => $res['data']['ainfo'],
            'list'=>$res['data']['list'],
            'pages'=>$res['data']['pages'],
            'clist'=>$res['data']['clist'],
            'nid'=>isset($param['news-id'])?$param['news-id']:0,
            'isFollow' => $res['data']['isFollow'],
            'nav'=>4,
            'prev'=>$res['data']['prev'],
            'next'=>$res['data']['next'],
        ]);



        return View::fetch();

    }


    /**
     * 获取商品信息
     */
    public function goodsList(StoreService $service)
    {
        return json($service->getGoodsList(input('param.')));
    }

    /**
     * 收藏
     */
    public function follow(StoreService $service)
    {
        return json($service->follow(input('post.'), 2));
    }
    /**
     * 期刊
     */
    public function journal(StoreService  $storeService){
        $param = input('param.');
        $param['limit'] = 30;
        $res = $storeService->getJournal($param);

        View::assign([
            'info' => $res['data']['info'],
            'isFollow' => $res['data']['isFollow'],
            'nav'=>5,
            'list'=> $res['data']['list'],
            'pager' => $res['data']['pager'],
            'clist'=>$res['data']['clist'],
        ]);

        return  View::fetch();

    }


    public function journalinfo(StoreService  $storeService){

        $id = input('param.');
        $res = $storeService->getJournalInfo($id);




        View::assign([
            'info' => $res['data']['info'],
            'nav'=>5,
            'clist'=>$res['data']['clist'],
            'jinfo'=>$res['data']['jinfo'],

        ]);


        return  View::fetch();

    }



    public function info(JournalService  $journalService){
        $id = input('param.id');
        $info = $journalService->getInfo($id);
        View::assign('info',$info);
        return View::fetch();

    }


    public function about(StoreService  $storeService){
        $param = input('param.');



        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }

        // 店铺信息
        $res = $storeService->getInfo($param, 2);
        View::assign([
            'info' => $res['data']['info'],
            'isFollow' => $res['data']['isFollow'],
            'nav'=>1,
            'clist' => $res['data']['clist'],
            'nav'=>6
        ]);
        return View::fetch();
    }


    public function contact(StoreService  $storeService){
        $param = input('param.');



        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }
        $currentUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
        // 店铺信息
        $res = $storeService->getInfo($param, 2);
        View::assign([
            'info' => $res['data']['info'],
            'isFollow' => $res['data']['isFollow'],
            'nav'=>1,
            'clist' => $res['data']['clist'],
            'nav'=>7,
            'url'=> $currentUrl . $_SERVER['REQUEST_URI']
        ]);
        return View::fetch();
    }

    public function apiName(StoreService  $storeService){
        $name = input('param.name')??'';
        $cids =  input('param.cids')??[];
        $type =  input('param.type')??[];

        if($name){
            return  json_encode( $storeService->getSname($name));
            exit;
        }

        if($type){
            return  json_encode( $storeService->getTname($type));
            exit;
        }

        if($cids){
            return  json_encode( $storeService->getCname($cids));
            exit;
        }

        if(!$name && !$cids && !$type){
            return  json_encode( $storeService->getCname(0));
            exit;

        }

    }

    public function desc(StoreService  $storeService){
        $param = input('param.');
        $param['limit'] = 80;
        $data = $storeService->getStore($param);
        View::assign($data['data']);
        return View::fetch();
    }



    public function ajaxPro(StoreService $cateService)
    {


        $cateId = input('param.cid', 0);
        $limit = input('param.limit', 72);
        $seller_id = input('param.id');
        $sortname = input('sortname');
        $sorttype = input('sorttype');
        $stock = input('stock');


        if ($sortname) {
            $order = 'goods.' . $sortname . ' ' . $sorttype;
        } else {
            $order = input('param.order', 'goods.id desc');
        }

        $wg = $search = $nut = [];





        if ($sortname == 'is_hot' || $sortname == 'is_recommend ' || $sortname == 'is_new') {
            $wg['goods.'.$sortname] = 1;
        }
        if (isset($stock) && $stock == 1) {
            $wg[] = ['goods.stock', '>', 0];
        }
        if (isset($stock) && $stock == 2) {
            $wg[] = ['goods.stock', '>=', 0];
        }



        $search = $cateService->matchAttr($cateId, $wg, $order, $limit,$seller_id);





        //搜索
        if (isset($search['data'])) {
            $count = $search['data']['count'];
            if ($count < 1) {
                $info['code'] = -1;
                $info['count'] = $count;
            } else {

                $info = $search;

                $info['data']['nut'] = $nut;
                $info['data']['count'] = $count;

            }

            return json($info);
            exit;
        }

    }




    public function submitConsult(Request $request)
    {
        // 验证必填字段

        $name = $request->post('name');
        $phone = $request->post('phone');
        $content = $request->post('message');


        // 基础验证
        if (empty($name) || empty($phone) || empty($content)) {
            return json(['success' => false, 'message' => '请填写所有必填字段']);
        }



        // 验证手机号格式
        if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
            return json(['success' => false, 'message' => '请输入有效的手机号码']);
        }



        try {
            // 获取网站配置
            $siteName = getConfByType('base')['website_title'] ?? '网站';

            // 准备消息内容
            $temp = new TempService();
            $template = $temp->getHtml(7); // 假设模板ID 7 是用于留言咨询
            $messageContent = $template['content'];
            $title = $template['title'];



            TempService::sendMessage($supply->uid, $messageContent, [
                'name' => $name,
                'content' => $content,              // 咨询内容
                'href' => url('/index/supply/info/?id=' . $entityId), // Generate product link
                'tel' => $phone,                    // 电话号码
                'time' => date('Y-m-d H:i:s'),       // 发送时间
                'site_name' => $siteName,            // 网站名称
            ], $title);


            return json([
                'success' => true,
                'message' => '留言提交成功，我们会尽快与您联系！'
            ]);

        } catch (\Exception $e) {
            return json([
                'success' => false,
                'message' => '提交失败: ' . $e->getMessage()
            ]);
        }
    }


    public function  message(StoreService $storeService){
        if (request()->isPost()) {

            $param = input('param.');
            $rex =  $storeService->Message($param);

            if($rex){

                return  redirect('/index/store/success/id/'.$rex );

            }

        }else{

            $param = input('param.');
            if (empty($param['id'])) {
                return View::fetch('/404', [
                    'error' => '店铺不存在',
                    'url' => '/'
                ]);
            }

            // 店铺信息
            $res = $storeService->getInfo($param, 2);
            View::assign([
                'info' => $res['data']['info'],
                'isFollow' => $res['data']['isFollow'],
                'nav' => 1,
                'clist' => $res['data']['clist'],
                'nav' => 8
            ]);
            return View::fetch();
        }
    }



    public function  success(StoreService $storeService){

        $param = input('param.');
        if (empty($param['id'])) {
            return View::fetch('/404', [
                'error' => '店铺不存在',
                'url' => '/'
            ]);
        }

        // 店铺信息
        $res = $storeService->getInfo($param, 2);
        View::assign([
            'info' => $res['data']['info'],
            'isFollow' => $res['data']['isFollow'],
            'nav' => 1,
            'clist' => $res['data']['clist'],
            'nav' => 8
        ]);
        return View::fetch();


    }


}