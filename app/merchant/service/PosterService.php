<?php

namespace app\merchant\service;


use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\Poster;
use app\common\model\seller\Seller;
use Exception;
use think\facade\Db;
use app\common\model\system\ComImages;

class PosterService
{
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));



    }
    public function getPosterList($param)
    {


        $type = isset($param['type'])?$param['type']:0;
        $name = isset($param['name'])?trim($param['name']):'';
        $page = isset($param['page'])?$param['page']:1;
        $limit =isset($param['limit'])?$param['limit']:30;

        $posterModel = new Poster();
        $where[] = ['status', '=', 1];
        $where[] =['sid','=',$this->sellerBase['seller_id']];
        if($type){
            $where[] = ['type', '=', $type];
        }

        if($name){
            $where[] = ['name', 'like', "%$name%"];
        }


        $list = $posterModel->where($where)->paginate($limit);
        return dataReturn(0, 'success', [
            'list' => $list,

        ]);

    }

    public function getPoster()
    {

        $goodsCateModel = new goodsCate();
        $cate = $goodsCateModel->getAllList([
            'status' => 1,

        ], 'id,pid,name', 'id asc')['data']->toArray();

        return [
            'cate' => makeTree($cate),
        ];
    }

    public function getEditPoster(int $id)
    {
        $goodsCateModel = new goodsCate();
        $posterModel = new Poster();
        $cate = $goodsCateModel->getAllList([
            'status' => 1,

        ], 'id,pid,name', 'id asc')['data']->toArray();
        $info = $posterModel->findOne([
            'id' => $id
        ])['data'];

        $info->address = json_decode($info->address, true);

        $list = [
            'cate' => makeTree($cate),
            'info' => $info,
        ];

        return dataReturn(0, '', $list);
    }


    public function addPoster(array $param, string $mode)
    {

        Db::startTrans();

        try {
            $param['sid'] =  $this->sellerBase['seller_id'];
            $res = $this->dealBase($param, $mode);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }


        return dataReturn(0, '添加成功');


    }

    private function dealBase(array $param, string $mode)
    {

        $poster = new Poster();

        $baseParam = [
            'name' => $param['name'],
            'cate_id' => $param['cate_id'],
            'desc1' => $param['desc'],
            'address' => json_encode($param['address']),
            'pic' => $param['pic'],
            'create_time' => now(),
            'seller_id' => $param['seller_id'],
            'seo_title' => $param['seo_title'],
            'seo_desc' => $param['seo_desc'],
            'seo_keywords' => $param['seo_keywords'],
            'ord' => $param['sort'],
            'is_recommend' => $param['is_recommend'],
            'status' => 1,
            'sid'=>$param['sid']
        ];
        if ($mode == 'edit') {
            unset($baseParam['create_time']);
            $baseParam['update_time'] = now();
            $res = $poster->updateById($baseParam, $param['id']);

        } else {
            $res = $poster->insertOne($baseParam);


        }

        return $res;

    }

    public function editPoster(array $param, string $mode)
    {

        Db::startTrans();

        try {

            $res = $this->dealBase($param, $mode);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }


        return dataReturn(0, '编辑成功');


    }

    public function delPoster($id)
    {

        $poster = new Poster();
        $where[] = ['id','=',$id];
        $where[] =['sid','=',$this->sellerBase['seller_id']];
        $find =  $poster->field('id,sha1,pic')->where('id',$id)->find();




        if(isset($find['pic'])){
            $file =  app()->getRootPath() .'public'. $find['pic'];

            if( file_exists($file )  ){
            unlink($file );
            }

        }
        $com =  new ComImages();
        $where1[] = ['sha1','=',$find['sha1']];
        $idd =  $com->where($where1)->column('id');
        $com->delById($idd[0]);




       return $poster->delById($id);

    }


    /**
     * 选择产品生成海报
     * @param $id
     */
    public function getPosterType($id, $type, $page, $limit)
    {

        $goodsModel = new Goods();
        $goodslist = [];




        if ($type == 1) {  //分类下产品
            $where[] = ['goods.is_del', '=', 2];
            $where[] = ['goods.is_show', '=', 1];
            $where[] =['goods.seller_id','=',$this->sellerBase['seller_id']];
            $goodslist = $goodsModel->field('goods.id,goods.name,goods.sku,goods.slider_image')->alias('goods')
                ->whereRaw(cateMemberWhere($id, 'goods'))
                ->where($where)
                ->order('goods.id desc')
                ->paginate([
                    'list_rows' => $limit,


                ])->each(function ($item) {
                    $item->slider_image = json_decode($item->slider_image, true)['0'];

                });
        }

        if($type == 2){


            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];
            $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];


            $goodslist = $goodsModel ->field('id,name,sku,slider_image')->where($where)
                ->order('id desc')
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $id
                    ],

                ])->each(function ($item) {
                    $item->slider_image = json_decode($item->slider_image, true)['0'];
                 });

        }

        if($type == 3){

            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];
            $where[] = ['id', 'in', $id];


            $goodslist = $goodsModel ->field('id,name,sku,slider_image')->where($where)
                ->order('id desc')
                ->paginate([
                    'list_rows' => $limit,
                    'query' => [
                        'id' => $id
                    ],

                ])->each(function ($item) {
                    $item->slider_image = json_decode($item->slider_image, true)['0'];
                });


        }



      //  $poster = getConfByType('poster');
        $seller = new Seller();

        $sl =  $seller->findOne(['id'=>$this->sellerBase['seller_id']],'`poser_tpl`, `poser_name`, `poser_logo`, `poser_title1`, `poser_num`, `poser_lianxi1`, `poser_lianxi2`, `poser_wechat1`, `poser_wechat2`, `poser_shop`, `poser_shopname`, `poser_address`, `poser_email`, `poser_tel`, `poser_fax`, `poser_title2`, `poser_auth`, `poser_title`');
        $poster = $sl['data']->toArray() ;






        return dataReturn(0, 'success', [
            'list' => $goodslist->toArray(),
            'poster' => $poster
        ]);

    }


    public function getCate($id, $limit)
    {

        $goods = new Goods();
        $where['seller_id'] = $this->sellerBase['seller_id'];

        $count = $goods->where($where)
            ->whereRaw(cateMemberWhere($id))
            ->count();



        return ceil($count / $limit);
    }

    public function getSeller($id, $limit)
    {

        $goods = new   Goods();

        $where['seller_id'] =  $this->sellerBase['seller_id'];
        $count = $goods->field('seller_id')->where($where)->count();


        return ceil($count / $limit);
    }

    public  function  getProducts($page,$limit,$sku){
        $goods = new   Goods();
        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] =['seller_id','=',$this->sellerBase['seller_id']];
        if($sku){
        $where[] = ['sku', 'like', "%$sku%"];
        }
        $goodslist = $goods ->field('id,name,sku')->where($where)
            ->order('id desc')
            ->paginate([
                'list_rows' => $limit,
            ]);
        return dataReturn(200, 'success',  $goodslist->toArray() );
    }

}
