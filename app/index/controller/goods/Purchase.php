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

use app\index\service\HomeService;
use app\common\service\StoreService;
use app\common\service\UserService;
use app\common\service\PurchaseService;
use app\common\service\QuotationService;
use think\facade\View;
use app\common\model\info\CompanyLicense;
use app\common\model\system\Purchase as PurchaseModel;


class Purchase extends Base
{
    /**
     * pc商城首页
     */
    public function index(PurchaseService $purchaseService)
    {

        $param = input('param.');
        $res = $purchaseService->getList($param,0);
        View::assign([
            'list'=> $res['data']['list'],
            'clist'=> $res['data']['clist'],
            'pages'=> $res['data']['pages'],

        ]);
        return View::fetch();
    }

    public function info(PurchaseService $purchaseService){
        $param = input('param.');
        $res = $purchaseService->getInfoOne($param);



        View::assign([
            'info'=> $res['data']['info'],
            'lists'=> $res['data']['lists'],


        ]);

        return View::fetch();
    }
    public function  cates(PurchaseService $purchaseService){
        $param = input('param.');
        $res = $purchaseService->getCateList($param,0);
        View::assign([
            'clist'=> $res['data']['clist'],
            'list'=> $res['data']['list'],
            'cinfo'=> $res['data']['cinfo']??'',
            'pages'=> $res['data']['pages'],

        ]);
        return View::fetch('purchase/index');
    }

    public  function buyquotation(PurchaseService $purchaseService){
        $param = input('param.');
        $infoid = $param['id'];
        $code = $param['code']??'';

        if(!$code){
            $sts =  PurchaseModel::where(['id'=>$infoid])->value('status');

            // 状态为已成交
            if($sts == 2 ){
                return View::fetch('/404', [
                    'error' => '已成交',
                    'url' => '/'
                ]);
            }
            $ctime =  PurchaseModel::where(['id'=>$infoid])->value('ctime');



            $currentDate = date('Y-m-d');
            if ($ctime < $currentDate) {
                return View::fetch('/404', [
                    'error' => '已过期',
                    'url' => '/'
                ]);
            }
        }



        $uid =  session('home_user_id');
        $un =0;

        if($uid > 0){
            $user = new CompanyLicense();
            $status =  $user->where(['user_id'=>$uid])->value('status');

        }else{
            $status = 0;
        }

        if(isset($param['code'])){
            $quotationService = new QuotationService();
            $res = $quotation = $quotationService->getQuotationDetail(session('home_user_id'),$param['id']);
            $res['info']['product'] =  $quotation['info']->products;

            if( $res['info']['status'] == 2 ){
                echo '确认后不可编辑';
                exit;

            }

            View::assign([
                'info'=> $res['info'] ,
                'quotationNo'=>$res['info']['quotation_no'],
                'nologin'=>$uid,
                'status'=>$status?$status:0,
                'code'=>$param['code'],
                'un'=>$un,
            ]);


        }else{
            $res = $purchaseService->quotation($param);

            if( $res['data']['info']['uid'] == $uid){  //自己禁止报价
                $un = 1;
            }
            $quotationService = new QuotationService();
            $bh =   $quotationService->generateQuotationNo();
            View::assign([
                'info'=> $res['data']['info'],
                'quotationNo'=>$bh,
                'nologin'=>$uid,
                'status'=>$status?$status:0,
                'id'=>$param['id'],
                'un'=>$un,
            ]);

        }



        return View::fetch();

    }

    public function fasesave(PurchaseService $purchaseService){
        $param = input('param.');
        if (request()->isAjax()) {
          return  json($purchaseService->fastSave($param));
        }

    }


}