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
namespace app\index\controller\user;

use app\common\model\system\Supply;
use app\common\service\BomService;
use app\common\service\OrderService;
use app\common\service\UserService;
use app\common\service\UserCollectService;
use app\common\service\GoodsCateService;
use app\common\service\SupplyService;
use think\App;
use think\facade\View;
use utils\SparkTools;
use think\captcha\facade\Captcha;
use app\common\service\PurchaseService;
use app\common\model\system\Purchase;
use think\facade\Db;
use app\common\service\MessageService;
use app\common\model\user\UserMessage;
use app\common\model\info\CompanyLicense;
use app\index\service\HomeService;
use app\common\service\StoreService;
use app\common\service\IntegralOrderService;
use app\common\model\seller\SellerJoinApply;




class User extends Base
{


    public function initialize()
    {
        parent::initialize();
        pcLoginCheck();
        $userModel = new \app\common\model\user\User();
        $info = $userModel->findOne([
            'id' => session('home_user_id')
        ])['data'];



        $message = new UserMessage();
        $noread = $message->where(['is_read'=>0,'user_id'=>session('home_user_id')])->count();

        $service = new UserService();
        $res = $service->applyInfo(2);

        if(isset($res['data']['id'])){
            $id =$res['data']['id'];
        }else{
            $id=0;
        }


        View::assign([
            'info2'=>$info,
            'noread'=>$noread,
            'topname'=>'个人中心',
            'sh'=> $id
        ]);

    }

    /**
     * 订单列表
     */
    public function index(UserService $userService)
    {
        $res = $userService->getUserIndex(session('home_user_id'));

        View::assign([
            'res'=>$res['data'],
            'userInfo'=>$res['data']['userInfo']
        ]);
        return View::fetch();
    }

    public function note(MessageService $userService)
    {


        $type = input('type', 'all');
        $keyword = input('keyword', '');

        // 获取消息列表
        $result = $userService->getUserMessages(session('home_user_id'), $type, $keyword);

        // 获取未读消息数量
        $rcount = UserMessage::where([
            'user_id' => session('home_user_id'),
            'is_read' => 0,
            'is_deleted' => 0
        ])->count();

        View::assign([
            'list' => $result['data'],
            'rcount' => $rcount,
            'type' => $type
        ]);



        return View::fetch();
    }


    public function order(OrderService $orderService){
        if (request()->isAjax()) {

            return json($orderService->getUserOrderList(input('param.'), session('home_user_id')));
        }

        // 支付方式开启情况
        $payWayConf = SparkTools::getPayWay();

        View::assign([
            'payWayMap' => $payWayConf['payWayMap'],
            'pay_way' => $payWayConf['payWay'],
            'topname'=>'我的订单'

        ]);

        return View::fetch();
    }

    /**
     * 订单详情
     */
    public function detail(OrderService $orderService)
    {
        $res = $orderService->getOrderDetail(input('param.id'), session('home_user_id'));
        
 

        if ($res['data']['order']['pid'] == -1) {
            return redirect('/index/user');
        }

        if ($res['code'] != 0) {
            return View::fetch('/404', [
                'error' => $res['msg'],
                'url' => isset(request()->header()['referer']) ? request()->header()['referer'] :  '/'
            ]);
        }

        $res['data']['couponInstalled'] = hasInstalled('coupon');
        View::assign($res['data']);
        $vipConf = getConfByType('shop_user_level');

        View::assign([
            'vipConf' => $vipConf
        ]);

        return View::fetch();
    }

    /**
     * 我的优惠券
     */
    public function coupon()
    {
        View::assign([
            'topname'=>'优惠券'
        ]);
        return View::fetch();
    }

    public function bom(UserService $userService){

        $list =  $userService->getBom(session('home_user_id'));


        View::assign([
            'list'=>$list['data']['list'],
            'pager'=>$list['data']['page'],
            'topname'=>'历史BOM列表'
        ]);
        return View::fetch();
    }

    /**
     * 个人资料
     */
    public function personal(UserService $userService)
    {
        if (request()->isPost()) {

            $res = $userService->personalData(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "编辑成功");
        }

        $userModel = new \app\common\model\user\User();
        $info = $userModel->findOne([
            'id' => session('home_user_id')
        ])['data'];

        if ($info['sex'] == 0) {
            $info['sex'] = '未知';
        } else if ($info['sex'] == 1) {
            $info['sex'] = '男';
        } else {
            $info['sex'] = '女';
        }

        View::assign([
            'info' => $info
        ]);

        return View::fetch();
    }

    public function address()
    {
        return View::fetch();
    }

    /**
     * 我的余额
     */
    public function balance()
    {
        $payWayConf = SparkTools::getPayWay();
        View::assign([
            'payWayMap' => $payWayConf['payWayMap'],
            'pay_way' => $payWayConf['payWay'],
            'topname'=>'我的余额'
        ]);

        return View::fetch();
    }

    /**
     * 我的余额
     */
    public function integral()
    {
        $payWayConf = SparkTools::getPayWay();
        View::assign([
            'payWayMap' => $payWayConf['payWayMap'],
            'pay_way' => $payWayConf['payWay'],
            'topname'=>'我的积分'
        ]);

        return View::fetch();
    }

    /**
     * 申请记录
     */
    public function apply(UserService $service)
    {
        $res = $service->applyInfo(2);

        View::assign([
            'info' => $res['data']
        ]);

        return View::fetch();
    }

    /**
     * 申请记录
     */
    public function  seller(UserService $service)
    {
        $res = $service->applyInfo(2);
        $info = $res['data'];
        $uid =  session('home_user_id');

        $pass = (new SellerJoinApply())->field('init_pwd')->where('user_id', $uid)->order('id desc')->find();

        if($pass){
            $info['init_pwd'] = $pass['init_pwd'];
        }

        View::assign([
            'info' => $info
        ]);

        return View::fetch();
    }

    /**
     * 查看初始密码
     */
    public function showPwd(UserService $service)
    {
        return json($service->showPwd(input('post.pwd'), 2));
    }

    /**
     * @param UserService $service
     * @return string
     */
    public function purchase(UserService $service){
        $captcha = new Captcha();
        $uid =  session('home_user_id');
        $user = new CompanyLicense();
        $status =  $user->where(['user_id'=>$uid])->value('status');
        if($status != 1 ){

            return redirect('/index/user/qualityupload/?type=10001')->with(['msg' => '请上传营业执照']);

        }
        $param = input('param.');
        $ip = request()->ip();
        $location = getLocationByIp($ip, 2);

        if ($location['province'] == "0") {
            $province = "北京市";
            $city = "北京市";
            $county = "东城区";
        } else {
            $province = $location['province'];
            $city = $location['city'];
            $county = "";
        }

        $goodsCateService = new GoodsCateService();
        $glist =  $goodsCateService->getCateList()['data']->toArray();
        $glists =  buildCategoryTree($glist,0);

        $al = $array = range(0,9);



        View::assign([
            'province' => $province,
            'city' => $city,
            'county' => $county,
            'glists'=>$glists,
            'al'=>$al
        ]);

        return View::fetch();

    }



    public function purchaseEdit(UserService $service){
        $param = input('param.');
        $uid =  session('home_user_id');
        $user = new CompanyLicense();
        $status =  $user->where(['user_id'=>$uid])->value('status');
        if($status != 1 ){

            return redirect('/index/user/qualityupload/?type=10001')->with(['msg' => '请上传营业执照']);

        }
        $captcha = new Captcha();
        $param = input('param.');
        $ip = request()->ip();

        $purchaseService = new PurchaseService();
        $info =$purchaseService->getInfo($param, session('home_user_id'));
        $info['product'] = json_decode( $info['product'] , true);
        $info['create_time'] = date('Y-m-d H:i:s',$info['create_time']);
        $info['imgs'] = json_decode($info['pics'],true);
        $info['pics'] = str_replace("\\",'', $info['pics']);
        if ($info['province'] == "0") {
            $province = "北京市";
            $city = "北京市";
            $county = "东城区";
        } else {
            $province = $info['province'];
            $city = $info['city'];
            $county = $info['county'];
        }

        $goodsCateService = new GoodsCateService();
        $glist =  $goodsCateService->getCateList()['data']->toArray();
        $glists =  buildCategoryTree($glist,0);
        $i =  count($info['product']);
        $al = $array = range($i+1,12);

        View::assign([
            'province' => $province,
            'city' => $city,
            'county' => $county,
            'glists'=>$glists,
            'al'=>$al,
            'mode'=>'编辑',
            'info'=>$info
        ]);

        return View::fetch();

    }




    /**
     * @param PurchaseService $purchaseService
     * @return \think\response\Json
     */
    public function purchaseSave(PurchaseService $purchaseService ){

        if (request()->isPost()) {

            $res = $purchaseService->saveData(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "编辑成功");

        }
    }
    public function purchaseDel(PurchaseService $purchaseService ){
        $id = input('param.id',0);

        if($id > 0){
            $res =   $purchaseService->purchaseDel($id,session('home_user_id'));
            return jsonReturn(0, "删除成功");
        }

    }


    public function bomDel(BomService $bom){
        $id = input('param.id',0);

        if($id > 0){
            $res =   $bom->bomDel($id,session('home_user_id'));
            return jsonReturn(0, "删除成功");
        }

    }



    /**
     * @param PurchaseService $purchaseService
     * @return string
     */
    public function purchaselist(PurchaseService $purchaseService){
        $param = input('param.');
        $res = $purchaseService->getList($param,session('home_user_id'));


        View::assign([
            'list'=> $res['data']['list'],
            'pages'=> $res['data']['pages'],

        ]);
        return View::fetch();

    }
    public function information(PurchaseService $purchaseService){
        $param = input('param.');
        $res = $purchaseService->getInfo($param,session('home_user_id'));


        View::assign([
            'info'=> $res,


        ]);
        return View::fetch();

    }

    public function verify()
    {
        return Captcha::create();
    }


    public  function  collect(){

        $param = input('param.');
        $param['limit'] = 10;
        $param['uid'] =  session('home_user_id');


        $list =  (new UserCollectService)->getMyCollect($param);



        View::assign([
            'topname'=>'我的收藏',
            'list'=>$list['data']
        ]);

        return View::fetch();

    }


    public function removeColl()
    {
        if (request()->isAjax()) {
            $id =intval(input('param.id')) ;

            return (new UserCollectService)->removeCollect($id);
        }
    }


    /**
     * 供应
     * @param UserService $service
     * @return string
     */
    public function supply(UserService $service){
        $captcha = new Captcha();
        $uid =  session('home_user_id');
        $user = new CompanyLicense();
        $status =  $user->where(['user_id'=>$uid])->value('status');
        if($status != 1 ){

            return redirect('/index/user/qualityupload/?type=10001')->with(['msg' => '请上传营业执照']);

        }


        $param = input('param.');
        $ip = request()->ip();

        $location = getLocationByIp($ip, 2);

        if ($location['province'] == "0") {
            $province = "北京市";
            $city = "北京市";
            $county = "东城区";
        } else {
            $province = $location['province'];
            $city = $location['city'];
            $county = "";
        }

        $goodsCateService = new GoodsCateService();
        $glist =  $goodsCateService->getCateList()['data']->toArray();
        $glists =  buildCategoryTree($glist,0);

        $al = $array = range(0,9);



        View::assign([
            'province' => $province,
            'city' => $city,
            'county' => $county,
            'glists'=>$glists,
            'al'=>$al,
            'status'=>$status
        ]);

        return View::fetch();

    }



    public function supplyEdit(UserService $service){
        $captcha = new Captcha();
        $uid =  session('home_user_id');
        $user = new CompanyLicense();
        $status =  $user->where(['user_id'=>$uid])->value('status');
        if($status != 1 ){

            return redirect('/index/user/qualityupload/?type=10001')->with(['msg' => '请上传营业执照']);

        }
        $param = input('param.');
        $ip = request()->ip();
        $supplyService = new SupplyService();
        $info =$supplyService->getInfo($param, session('home_user_id'));
        $info['create_time'] = date('Y-m-d H:i:s',$info['create_time']);
        $info['imgs'] = json_decode($info['pics'],true);
        $info['pics'] = str_replace("\\",'', $info['pics']);
        $two =  json_decode($info['cid'],true);
        if( isset($two[1])  > 0){
            $info['category_id']=$two[1];
        }





        if ($info['province'] == "0") {
            $province = "北京市";
            $city = "北京市";
            $county = "东城区";
        } else {
            $province = $info['province'];
            $city = $info['city'];
            $county = $info['county'];
        }

        $goodsCateService = new GoodsCateService();
        $glist =  $goodsCateService->getCateList()['data']->toArray();
        $glists =  buildCategoryTree($glist,0);

        $al = $array = range(0,9);



        View::assign([
            'province' => $province,
            'city' => $city,
            'county' => $county,
            'glists'=>$glists,
            'al'=>$al,
            'info'=>$info
        ]);

        return View::fetch();

    }

    public function supplylist(SupplyService $supplyService){
        $param = input('param.');
        $res = $supplyService->getList($param,session('home_user_id'));


        View::assign([
            'list'=> $res['data']['list'],
            'pages'=> $res['data']['pages'],

        ]);
        return View::fetch();

    }

    public function supplySave(SupplyService $supplyService){

        if (request()->isPost()) {

            $res = $supplyService->saveData(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "添加成功");

        }
    }

    /**
     * 修改密码

     */
    public function password(UserService $userService)
    {
        if (request()->isPost()) {

            $res = $userService->passwordData(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "修改成功");
        }

        return View::fetch();

    }

    public function  qualityupload(UserService $userService){
        $service = new UserService();

        if(request()->isPost()){


            $store = new  StoreService();
            $res1 =   $store->doApply(input('post.'), 2);

            if( $res1['code'] == 0 ){
                $res = $userService->setQuality(input('post.'), session('home_user_id'));
                if ($res['code'] != 0) {
                    return jsonReturn(-1, $res['msg']);
                }
                return jsonReturn(0, "添加成功");

            }else{
                return jsonReturn(-1, $res1['msg']);
            }


            return jsonReturn(0, "添加成功");

        }

        $data = $userService->getQuality(session('home_user_id'));

        $homeService = new HomeService();
        $type = input('param.type')??0;
        $res2 = $service->applyInfo(2);








        View::assign([
            'info'=> $data,
            'info1' => $res2['data'],
            'type'=>$type,
            'cate' => $homeService->getSellerCate()['data'],
            'type' => $homeService->getSellerType()['data']

        ]);

        return View::fetch();

    }


    /**
     * 登录商户账号
     */
    public function login(UserService $userService)
    {
        return json($userService->sellerLogin(input('post.'),session('home_user_id')));
    }

    public function supplyDel(SupplyService $supply){
        return json($supply->byDel(input('get.'),session('home_user_id')));
    }


    public function integralOrder( IntegralOrderService $order ){

        if (request()->isAjax()) {

            return json($order->getUserOrderList(input('param.'), session('home_user_id')));
        }



        View::assign([

            'topname'=>'积分订单'

        ]);

        return View::fetch();

    }

    public function integralDetail( IntegralOrderService $order ){



        $res = $order->getOrderDetail(input('param.id'), session('home_user_id'));

        if ($res['code'] != 0) {
            return View::fetch('/404', [
                'error' => $res['msg'],
                'url' => isset(request()->header()['referer']) ? request()->header()['referer'] :  '/'
            ]);
        }
        $res['data']['couponInstalled'] = hasInstalled('coupon');

        View::assign($res['data']);
        View::assign([

            'topname'=>'积分订单详情'

        ]);

        return View::fetch();
    }

    public function integralReceived( IntegralOrderService $order){
        $res = $order->doReceived(input('param.id'), session('home_user_id'), session('home_user_name'));
        if ($res['code'] == 0) {
            $res['msg'] = '操作成功';
        }

        return json($res);
    }
    public function invoice(  UserService $user){
        return View::fetch();
    }
    public function invoiceSave( UserService $user){
        if (request()->isPost()) {

            $res = $user->invoiceSave(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "添加成功");

        }
    }

    public function invoiceList( UserService $user){
        $param = input('param.');
        return  $res = $user->getInvoiceList($param,session('home_user_id'));

    }

    public function invoiceDel( UserService $user){
        $id = input('param.id',0);

        if($id > 0){
            $res =   $user->invoiceDel($id,session('home_user_id'));
            return jsonReturn(0, "删除成功");
        }

    }




}