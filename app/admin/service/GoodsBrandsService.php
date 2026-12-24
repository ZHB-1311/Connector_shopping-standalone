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
namespace app\admin\service;


use app\common\model\goods\Goods;
use app\common\model\goods\GoodsBrands;
use think\exception\ValidateException;

class goodsBrandsService
{
    /**
     * 添加商品分类
     * @param array $param
     * @return array
     */
    public function addGoodsBrands(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }


        if($param['name']){
            $code =  getEnFirstChars($param['name']);
        }else{
            $code =  getFirstCharter($param['enname']);
        }

        $param['code'] =strtoupper($code);

        // 检验完整性

        $goodsBrandsModel = new GoodsBrands();
        $has = $goodsBrandsModel->checkUnique([
            'name' => $param['name']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '分类名已经存在');
        }



        $param['create_time'] = now();
        return $goodsBrandsModel->insertOne($param);
    }

    /**
     * 编辑商品分类
     * @param array $param
     * @return array
     */
    public function editGoodsBrands(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }
        if($param['name']){
          $code =  getEnFirstChars($param['name']);
        }else{
          $code =  getFirstCharter($param['enname']);
        }

        $param['code'] =strtoupper($code);



        $goodsBrandsModel = new goodsBrands();

        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $goodsBrandsModel->checkUnique($where)['data'];

        if (!empty($has)) {
            return dataReturn(-2, '品牌名已经存在');
        }

        // 处理子分类隐藏


        return $goodsBrandsModel->updateById($param, $param['id']);
    }

    /**
     * 删除商品分类
     * @param int $id
     * @return array
     */
    public function delgoodsBrands(int $id): array
    {
        // 查询是否有商品使用否则不让删
        $goodsModel = new Goods();
        $goodsInfo = $goodsModel->findOne([
            'cate_id' => $id,
            'is_del' => 2
        ], 'id')['data'];
        if (!empty($goodsInfo)) {
            return dataReturn(-1, '有商品在使用该分类，不可删除');
        }

        $goodsBrandsModel = new goodsBrands();


        $goodsBrandsModel = new goodsBrands();
        return $goodsBrandsModel->delById($id);
    }


    public function  updateNum(){

        $brand = new GoodsBrands();

        $goods = new Goods();

        $catelist = $brand->select()->toArray();
        foreach ($catelist as $k=>$v){

            $count =  $brand->alias('b')
                ->join([$goods->getTable()=>'goods'],'b.id = goods.brand_id')
                ->where(['goods.isbrand'=>1,'goods.brand_id'=>$v['id']])->count('goods.id');



            $param['amount'] = $count;

            $brand->updateById($param, $v['id']);
        }
        return dataReturn(0, '更新成功',[]);

    }






}