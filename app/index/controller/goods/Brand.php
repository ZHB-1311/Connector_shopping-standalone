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
use app\index\service\BrandService;
use app\common\model\goods\Goods;
use think\facade\View;

class Brand extends Base
{
    public function index(BrandService $brandService)
    {
        $goodsModel = new goods();
        $where['status'] = 1;
        $plist =  $brandService->getBrandList($where);
        $where['is_recommend']=1;
        $olist =  $brandService->getBrandList($where);

        $alist =$plist['data'];
        $blist =[];
        $redis = getRedisHandler();
        foreach ($alist as $k=>$v){
   
           if( $redis->get('b_names'.$k) >= 0  ){  
               $v['num']  = $redis->get('b_names'.$k);
           }else{
              $v['num']  = $goodsModel->field('id')->where(['brand_id'=>$v['id']])->count();
              $redis->set('b_names'.$k,  $v['num']);
           }  
            
          
   
          $blist[$v['code']][] = $v;
        }



        $tlist = array_chunk($olist['data'], 4);
        $letter = range('A','Z');


        View::assign('letter',$letter );
        View::assign('tlist',$tlist );
        View::assign('alist',$blist );
        return View::fetch();


    }

    public function info(BrandService $brandService){
        $id =input('param.id', 0);
        $limit = input('param.limit',30);
        $order = input('param.order','id desc');

        $data = $brandService->getBrandInfoList($id,$limit,$order)['data'];





        View::assign($data);
        return View::fetch();

    }

}