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

use app\common\model\seller\Seller;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsBrands;

class SystemService
{
    public $systemModel;
    public $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->systemModel = new Seller();
    }

    /**
     * 商户基础信息
     * @return array
     */
    public function index(): array
    {
        $goodsCateModel = new goodsCate();
        $cate = $goodsCateModel->getAllList([
           'status' => 1,'pid'=>0
        ], 'id,pid,name', 'id asc')['data']->toArray();

        $goodsBrandsModel = new goodsBrands();
        $brands = $goodsBrandsModel->getAllList([
            'status' => 1
        ], 'id,name,enname', 'id asc')['data']->toArray();



        $data = $this->systemModel->with(['cate', 'type'])->where([
            'id' => $this->sellerBase['seller_id']
        ])->find();

        $data['goods_cate'] = makeTree($cate);
        $data['brands'] =$brands;
        $data['cate_id'] =  json_decode($data['cate_id'],true);
        $data['brand_id'] =  json_decode($data['brand_id'],true);
        $data['shop_pic'] =  json_decode($data['shop_pic'],true);
        $data['spics'] =  json_decode($data['spics'],true);
        $data['honor'] =  json_decode($data['honor'],true);



        return dataReturn(0, 'success', $data);
    }

    public function getPoster(){

        $data = $this->systemModel->where([
            'id' => $this->sellerBase['seller_id']
        ])->find();
        return dataReturn(0, 'success', $data);
    }

    /**
     * 编辑商户基础信息
     * @param array $param
     * @return array
     */
    public function saveInfo(array $param): array
    {
 

        $updateField = [
            'shop_logo' => $param['shop_logo']?$param['shop_logo']:'',
            'shop_pic' => $param['shop_pic']?json_encode($param['shop_pic']):'',
            'spics' => $param['spics']?json_encode($param['spics']):'',
            'desc' => $param['desc'],
            'contacts' => $param['contacts'],
            'phone' => $param['phone'],
            'contacts1' => $param['contacts1'],
            'phone1' => $param['phone1'],
            'qq' => $param['qq'],
            'email' => $param['email'],
            'view' => $param['view'],
            'cdate' => $param['cdate'],
            'ys' => $param['ys'],
            'web' => $param['web'],
            'address' => $param['address'],
            'name' => $param['name'],
            'name1' => $param['name1']??'',
            'cate_id' => $param['cate_id']?json_encode($param['cate_id']):'',
            'brand_id' =>  '',
            'cate_id_name' =>  '',
            'brand_id_name' => '',
            'bank_name' => $param['bank_name'],
            'bank_no' => $param['bank_no'],
            'bank_sub_name' => $param['bank_sub_name'],
            'update_time' => now(),
            'honor' => $param['honor']?json_encode($param['honor']):'',

        ];
        
    








        if (empty($updateField['contacts'])) {
            return dataReturn(-10, '请输入联系人');
        }

        if (!isValidPhoneNumber($updateField['phone'])) {
            return dataReturn(-11, '请输入正确的手机号');
        }

        // 检测手机号重复
        $has = $this->systemModel->findOne([
            ['id', '<>', $this->sellerBase['seller_id']],
            ['phone', '=', $updateField['phone']]]
        )['data'];
        if (!empty($has)) {
            return dataReturn(-12, '该手机号已被绑定，无法操作');
        }

        return $this->systemModel->updateByWhere($updateField, [
            'id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 保存配置
     * @param array $param
     * @return array
     */
    public function saveSystem(array $param): array
    {

        $updateField =[
            'poser_tpl' =>    $param['poser_tpl'],
            'poser_name' =>   $param['poser_name'],
            'poser_logo' =>   $param['poser_logo'],
            'poser_title1' => $param['poser_title1'],
           'poser_num' =>     $param['poser_num'],
           'poser_lianxi1' => $param['poser_lianxi1'],
           'poser_lianxi2' => $param['poser_lianxi2'],
           'poser_wechat1' => $param['poser_wechat1'],
           'poser_wechat2' => $param['poser_wechat2'],
           'poser_shop' =>    $param['poser_shop'],
           'poser_shopname' => $param['poser_shopname'],
           'poser_address' =>  $param['poser_address'],
           'poser_email' =>    $param['poser_email'],
           'poser_tel' =>      $param['poser_tel'],
           'poser_fax' =>      $param['poser_fax'],
           'poser_title2' =>   $param['poser_title2'],
           'poser_auth' =>     $param['poser_auth'],
           'poser_title' =>    $param['poser_title'],
        ];


      return $this->systemModel->updateByWhere($updateField, [
            'id' => $this->sellerBase['seller_id']
        ]);
    }
}