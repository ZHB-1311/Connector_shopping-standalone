<?php

use app\index\controller\Base;
namespace app\index\controller\goods;

use app\common\model\system\BomTemp;
use app\common\service\BomService;
use app\common\service\ExcleService;
use think\facade\View;

class Bom extends Base
{

    public function index()
    {

        return View::fetch();

    }

    /**
     * @param ExcleService $excleService
     * @return array|string|\think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function detail(ExcleService $excleService)
    {
        $bom = input('param.bom');
        if ($bom) {
            $bomTempModel = new BomTemp();
            $bomData = $bomTempModel->findOne(['bh' => "$bom"])['data']->toArray();
            if ($bomData) {
                $cont = $excleService->bomExcel($bomData['url']);
            }

            //获取表格数据
            $bomService = new BomService();


            $rlist = $bomService->addBom($cont,$bom);


            if (request()->isAjax()) {

                return json($cont);
            }


            $uid = session('home_user_id') ?? 0;


            if ($uid > 0) {

                $fbom = $bomTempModel->where(['bh' => $bom])->find();

                if (empty($fbom)) {
                    return dataReturn(-4, "没有该BOM");
                }
                $bomTempModel->updateById([
                    'uid' => $uid
                ], $fbom['id']);
            }

 

            View::assign([
                'bomData' => $bomData,
                'list' => array_values($rlist['neirong']),
                'count' => $rlist['count'],
                'nocount' => $rlist['nocount'],
                'tcount' => $rlist['tcount'],
                'uid' => $uid,
                'bom' => $bom
            ]);

            return View::fetch();


        }

    }

    /**
     *
     */

    public function search(){
        $key = trim(input('param.searchKty'));
        $brand = trim(input('param.brand',''));
        $num = trim(input('param.num'));
        $pid = input('param.pid',0);
        $limit = input('param.limit',10);
        $bomService = new BomService();
        $list =  $bomService->searchBom($key,$num,$brand,$pid,$limit);

        return json( $list);



    }


    /**
     * @param $param
     */
    public function setBom($param){

    }

    /**
     * @param ExcleService $excleService
     */

    public function  exportExcel(ExcleService $excleService){
        $totle = input('param.totle');
        $bom = input('param.bom');
        $temp =[];


        foreach ($totle as $k=>$v){
            $temp1=[];
            foreach ($v  as $ks=>$vs){

                foreach ($vs as  $key=>$val){
                    $temp1=  $vs[$key] ;
                    $temp[$key][$ks] =  $temp1;
                }
                }
        }
         $excleService->exportBomExcel($temp,$bom);

    }
    public function addCart(BomService  $bomService){
        $pid= input('param.pid');
        $num= input('param.num');

        $temp =[];
     foreach ($pid as $k=>$v){
         $temp[$k]['type'] =1;
         $temp[$k]['goods_id'] =$v;
         $temp[$k]['num'] =$num[$k];
     }


     $uid = session('home_user_id') ?? 0;

   return   $bomService->addCart($temp,$uid) ;

    }



}