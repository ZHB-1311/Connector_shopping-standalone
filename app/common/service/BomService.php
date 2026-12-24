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
namespace app\common\service;


use app\common\model\goods\Goods;
use app\common\model\goods\GoodsBrands;
use app\common\model\system\Bom;
use app\common\model\system\BomTemp;
use app\common\model\system\BomTempList;
use app\common\service\CartService;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class BomService
{


    public function bomTemp($oname, $file, $uid = 0)
    {
        $sessionId = session_id() ?: '';
        $bomModel = new Bom();
        $bomTempModel = new BomTemp();


        $uniqueId = uniqid(md5(uniqid(rand(), true)), true);

        $pam = [
            'uid' => $uid,
            'name' => $oname,
            'url' => $file,
            'sessionid' => $sessionId,
            'bh' => $uniqueId,
            'create_time' => now()
        ];

        $res = $bomTempModel->insertOne($pam);


        if ($res) {
            return $uniqueId;

        }


    }


    public function detali($bomname)
    {


    }

    /**
     * 添加Bom 单
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function addBom(array $param, $bh): array
    {

        try {
            $uid = session('home_user_id') ?? 0;
            //已登录
            $goodsModel = new Goods();
            $goodsBrands = new GoodsBrands();
            $boomTempListModel = new BomTempList();

            $list = $alist= [];
            $ni = 0;
            $tni = 0;
            $keys=0;

            $count = count($param);
            $list1 = [];
            foreach ($param as $k => $v) {
                $keys++;
                $list[$k]['cont'] = $v;
                foreach ($v as $ks => $vs) {
                    if ($ks == 'sku' || $ks == 'arr') {
                        if ($vs) {
                            $where = $where1 = $bwhere = $awhere= [];
                            if ($v['brand']) {

                                $bn = $goodsBrands->field('id')->where(['name' => $v['brand']])->whereOr(['enname' => $v['brand']])->find();
                                if ($bn) {
                                    $bn=   $bn->toArray();
                                    $bwhere[] = ['brand_id', '=', $bn['id']];
                                }
                            }

                            //完全匹配
                            $awhere[] = ['sku', '=',   $vs ];
                            $alist = $goodsModel
                                ->field('id,sku,brand_id,rule,name,listprice,price,stock,moq,cost_price')
                                ->where($bwhere)
                                ->where($awhere)
                                ->order('id desc')
                                ->limit(1)->select()->toArray();
                            $match=0; //是否完全匹配
                            if($alist){
                                $nlist = $alist;
                                $match=1;
                            }else{
                                $where[] = ['sku', 'like', '%' . $vs . '%'];
                                $where1[] = ['rule', 'like', '%' . $vs . '%'];
                                $nlist = $goodsModel
                                    ->field('id,sku,brand_id,rule,name,listprice,price,stock,moq,cost_price')
                                    ->where($where)
                                    ->whereOr($where1)
                                    ->where($bwhere)
                                    ->order('id desc')
                                    ->limit(1)->select()->toArray();
                            }
                            if ($nlist) {
                                $list[$k]['isn'] = 1;
                                $nlist[0] = $this->foramData($goodsBrands, $nlist[0], $v['num']);
                                $list[$k]['count'] = count($nlist);
                                $list[$k]['list'] = $nlist[0];
                                $list[$k]['match'] = $match;


                                /*

                                                                $array = [];
                                                                $array = [
                                                                    'bomid' => $bh,
                                                                    'arr' => $v['arr'] ? $v['arr'] : $v['sku'],
                                                                    'num' => $v['num'],
                                                                    'goods_id' => $nlist[0]['id'],
                                                                    'moq' => $nlist[0]['moq'],
                                                                    'price' => $nlist[0]['price'],
                                                                    'brand' => $v['brand'],
                                                                    'sku' => $nlist[0]['sku'],
                                                                    'rule' => $nlist[0]['rule'],
                                                                    'listprice' => json_encode($nlist[0]['listprice']),
                                                                    'stock' => $nlist[0]['stock'],
                                                                    'cost_price' => $nlist[0]['cost_price'],
                                                                    'brandname' => $nlist[0]['brandname'],
                                                                    'cprice' => $nlist[0]['cprice'],
                                                                    'zprice' => $nlist[0]['zprice'],
                                                                    'goods_txt' => json_encode($nlist[0]),
                                                                    'create_time' => now(),

                                                                ];


                                                                //   $boomTempListModel->insertOne($array);
                                */


                                $tni++;


                            } else {

                                $list[$k]['isn'] = 0;
                                $list[$k]['list'] = '无法匹配型号， 请修改需求型号/参数';
                                $ni++;

                            }
                            $list[$k]['keys'] = $keys;

                        }

                    }
                }
            }



            $list1['count'] = $count;
            $list1['neirong'] = $list;
            $list1['nocount'] = $ni;
            $list1['tcount'] = $tni;



            if ($list) {
                return $list1;
            }

            return [];


        } catch (Exception $e) {

            return dataReturn(-5, $e->getMessage());
        }
    }


    /**
     * @param $key
     * @param $num
     * @param $brand
     * @param $pid
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function searchBom($key, $num, $brand, $pid, $limit)
    {
        $goodsModel = new Goods();
        $goodsBrands = new GoodsBrands();
        $where = $where1 = $bwhere = [];
        if ($brand) {
            $bn = $goodsBrands->field('id')->where(['name' => $brand])->whereOr(['enname' => $brand])->find()->toArray();
            if ($bn) {
                $bwhere[] = ['brand_id', '=', $bn['id']];


            }
        }


        $awhere[] = ['sku', '=',   $key ];
        $alist = $goodsModel
            ->field('id,sku,brand_id,rule,name,listprice,price,stock,moq,cost_price')
            ->where($bwhere)
            ->where($awhere)
            ->order('id desc')
            ->limit($limit)->select()->toArray();

        if($alist){

            $nlist = $alist;

            foreach ($nlist as $k => $v) {
                $nlist[$k]['match']=1;
            }

        }else{


            $where[] = ['sku', 'like', '%' . $key . '%'];
            $where1[] = ['rule', 'like', '%' . $key . '%'];
            $nlist = $goodsModel
                ->field('id,sku,brand_id,rule,name,listprice,price,stock,moq,cost_price')
                ->where($where)
                ->whereOr($where1)
                ->where($bwhere)
                ->order('id desc')
                ->limit($limit)->select()->toArray();
            foreach ($nlist as $k => $v) {
                $nlist[$k]['match']=0;
            }
        }
        if ($nlist) {
            $list['isn'] = 1;
            foreach ($nlist as $k => $v) {
                $nlist[$k] = $this->foramData($goodsBrands, $nlist[$k], $num);

            }
            //把pid放第一

            if ($pid > 0) {
                $temarray = [];
                foreach ($nlist as $key => $val) {

                    if ($key == 0) {
                        $temarray = $val;
                    }

                    if ($val['id'] == $pid) {
                        $nlist[$key] = $temarray;
                        $nlist[0] = $val;
                    }

                }

            }


            $list['list'] = $nlist;

        } else {
            $list['isn'] = 0;
            $list['list'] = '该需求型号/参数无法匹配';


        }


        return $list;


    }

    /**
     * 格式化数据
     * @param $goodsBrands
     * @param $arr
     * @param $num
     * @return mixed
     */
    public function foramData($goodsBrands, $arr, $num)
    {
        


        $listprice = json_decode($arr['listprice'], true);
     


        $brand = $goodsBrands->field('id,name,enname')->where(['id' => $arr['brand_id']])->find();
        if ($brand) {
            $arr['brandname'] = $brand['name'] . '/' . $brand['enname'];
        } else {
            $arr['brandname'] = '---';
        }

        if ($arr['moq'] > $num) {
            $arr['moqnote'] = '起订量限制';
            $arr['goods_num']=$arr['moq'];
              $num = $arr['moq'];

        } else {
            $arr['moqnote'] = '';
            $arr['goods_num']=$num;
          
        }

//        if ($listprice) {
//            foreach ($listprice as $kv => $vv) {
//                $nnm = str_replace('+', "", $vv['num']);
//                $listprice[$kv]['number'] = $arr['goods_num'];
//
//                if ($num >= $nnm) {
//                    $arr['cprice'] = $vv['price'] == 0 ? $arr['price'] : $vv['price'];
//                    $arr['zprice'] = $vv['price'] == 0 ? $arr['price']* $arr['goods_num'] : $vv['price'] * $arr['goods_num'];
//
//                }
//
//            }
//        } else {
//
//            $arr['cprice'] = $arr['price'];
//            $arr['zprice'] = $arr['price'] * $arr['goods_num'];
//        }


        if (is_string($arr['listprice'])) {
            $listprice = json_decode($arr['listprice'], true);
        } else {
            $listprice = $arr['listprice']; // It's already an array
        }
        
      

        if (isset($listprice)) {
            foreach ($listprice as $k => $v) {
                $listprice[$k]['number'] = str_replace('+', "", $v['num']);
            }
        } else {
            $listprice =  dataPrice($arr);
        }
        
      $price=0;
    
      
      
      foreach ($listprice as $k=>$v){
          
            if($v['number'] <= $num){
                $price =    $v['price'] ;
             }
             
        }
        
   
 

 
        $arr['cprice'] = $price;
        $arr['zprice'] = $price * $arr['goods_num'];
      

        if ($arr['stock'] < $arr['goods_num']) {
            $arr['stocknote'] = '库存不足';
        } else {
            $arr['stocknote'] = '';
        }


        $arr['listprice'] = $listprice;
 

        return $arr;


    }


    public function addCart($array,$uid){


        $cateService =   new CartService();


        foreach ($array as $k=>$v){

           $t = $cateService->addCart($v,$uid);
        }
        return json($t);
  }

    public function bomDel($id,$uid)
    {
        $bomtmp = new BomTemp();
        $res = $bomtmp->delByWhere(['bh'=>$id,'uid'=>$uid]);
        $res['msg'] = '操作成功';
        return $res;

    }



}