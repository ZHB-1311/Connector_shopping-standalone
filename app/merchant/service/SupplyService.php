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
namespace app\merchant\service;

use app\common\model\system\Supply;

use app\common\model\seller\Seller;

use app\common\model\goods\GoodsCate;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Log;
use think\captcha\facade\Captcha;
use think\facade\Config;
use think\facade\Db;

class SupplyService
{
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));


    }

    /**
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function saveData(array $param )
    {


        $supply = new Supply();

        $param['cid'] =  json_encode($param['cate_id']);
        if(count($param['cate_id']) >=2){
            $param['cate_id']    = $param['cate_id'][1];
        }else{
            $param['cate_id']    = $param['cate_id'][0];
        }



        $ip = request()->ip();


        $param['uid'] =0;
        $param['ip'] = $ip;


        $param['seller_id'] =  $this->sellerBase['seller_id'];


        if(isset($param['pics'])){
            $param['pics'] = json_encode($param['pics']);
        }



         unset($param['cardForm']);

        if (isset($param['id'])) {
            $res =  $supply->updateById($param, $param['id']);

        } else {

            $param['creat_time'] = time();
            $param['up_time'] = time();
            
            $res =  $supply->insert($param);




            // $goodsId = $res['data'];

        }

        return dataReturn(0,'添加成功');

    }

    /**
     * @param $param
     * @param $uid
     * @return array
     * @throws DbException
     */
    public function getList($param, $uid)
    {
        $cate = new GoodsCate();
        $limit = isset($param['limit']) ? $param['limit'] :20;
        $supply = new Supply();

        if ($uid == 0) {
            $where  = [];
        } else {
            $where[] = ['uid', '=', $uid];
        }

        $where[] = ['seller_id','=',$this->sellerBase['seller_id']] ;

        if(isset($param['cid'])>0){
            $where[] = [ 'cate_id' , '=' , $param['cid'] ];
        }

        $orderBy = 'id desc';
        $list = $supply->where($where)->order($orderBy)->paginate([
            'list_rows' => $limit,
            'query' => [
                'id' => @$param['id']
            ],
        ]);


        foreach ($list as $k => $v) {
            $list[$k]['name'] = mb_substr($v['name'], 0, 1, 'UTF-8');

            $name = $cate->where([
                [  'id','=', $v['cate_id'] ]
            ])->column('name');

            $list[$k]['cate'] =$name[0];
            $remaining_time = strtotime($v['ctime']) - time();
            $days = floor($remaining_time / (60 * 60 * 24)); // 天数
            $hours = floor(($remaining_time % (60 * 60 * 24)) / (60 * 60)); // 小时数
            $minutes = floor(($remaining_time % (60 * 60)) / 60); // 分钟数
            $seconds = $remaining_time % 60; // 秒数
            if ($minutes > 0) {
                $list[$k]['date'] = '<span>' . $minutes . '</span>分钟';
            }
            if ($hours > 0) {
                $list[$k]['date'] = '<span>' . $hours . '</span>小时';
            }
            if ($days > 0) {
                $list[$k]['date'] = '<span>' . $days . '</span>天';
            }

            $list[$k]['pics'] = json_decode($v['pics'],true);



         //   $list[$k]['pic'] = $v['pics'][0];



        }

        $count = count($list);
        $goodsCate = new GoodsCate();
        $clist = $goodsCate->getAllList([
            ['pid','=',0]
        ]);


        return dataReturn(0, 'success', [

            'list' => $list,
            'clist'=>$clist['data'],

            'pages' => $list->render(),
            'count' => $count,

        ]);
    }

    /**
     * @param $param
     * @param $uid
     * @return array
     */
    public function getInfo($param )
    {

        $supply = new Supply();
        $info = $supply->findOne(   [ 'id'=>$param['id'],'seller_id'=>$this->sellerBase['seller_id'] ]  , '*');
        $info['data']['cate_id'] = $info['data']['cid'];
        $goodsCateModel = new GoodsCate();
        $cate = $goodsCateModel->getAllList([
            'status' => 1
        ], 'id,pid,name', 'id asc')['data']->toArray();


        return dataReturn(0, 'success', [
            'info'=>$info['data'],
            'cate' => makeTree($cate),
            ]
            );




    }

    public function getInfoOne($param)
    {

        $purchase = new Supply();
        $goodsCateModel = new GoodsCate();
        $where[] = ['id', '=', $param['id']];

        $info = $purchase->findOne($where, '*')['data'];


        $info['name'] = mb_substr($info['name'], 0, 1, 'UTF-8');
        $remaining_time = strtotime($info['ctime']) - time();
        $days = floor($remaining_time / (60 * 60 * 24)); // 天数
        $hours = floor(($remaining_time % (60 * 60 * 24)) / (60 * 60)); // 小时数
        $minutes = floor(($remaining_time % (60 * 60)) / 60); // 分钟数
        $seconds = $remaining_time % 60; // 秒数
        if ($minutes > 0) {
            $info['date'] = '<span>' . $minutes . '</span>分钟';
        }
        if ($hours > 0) {
            $info['date'] = '<span>' . $hours . '</span>小时';
        }
        if ($days > 0) {
            $info['date'] = '<span>' . $days . '</span>天';
        }

        $info['pics'] = json_decode($info['pics'],true);



        $info['pic'] = $info['pics'][0];

        $goodsCateModel = new GoodsCate();


        $name = $goodsCateModel->findOne(['id' => $info['cate_id']], 'name')['data']->toArray();




        $info['tel'] = substr($info['tel'], 0, 3) . '*****' . substr($info['tel'], -3);

        $infoname = $goodsCateModel->where(['id'=>$info['cate_id']])->column('name');
        $info['catename'] = $infoname[0];

        return dataReturn(0, 'success', [

            'info' => $info,



        ]);


    }


    /**
     * 删除商品
     * @param string $id
     * @return array
     */
    public function delSupply(string $id): array
    {

        $supply =  new Supply();

        $res = $supply->delByWhere(  [
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', '=', $id],
        ]   );





        $res['msg'] = '操作成功';
        return $res;
    }



}