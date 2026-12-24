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
namespace app\api\controller;

use app\admin\service\CityService;
use app\common\service\AddressService;

class Address extends Base
{
    /**
     * 省市区数据对游客公开（前台供应求购的地区筛选要用），其余接口仍需登录
     */
    public function initialize()
    {
        if (strtolower((string) request()->action()) === 'area') {
            crossDomain();
            return;
        }
        parent::initialize();
    }

    /**
     * 添加地址
     */
    public function add(AddressService $addressService)
    {
        if (request()->isPost()) {
            return json($addressService->addUserAddress(input('post.'), $this->user['id']));
        }
    }

    /**
     * 编辑地址
     */
    public function edit(AddressService $addressService)
    {
        return json($addressService->editUserAddress(input('post.'), $this->user['id']));
    }

    /**
     * 删除地址
     */
    public function del(AddressService $addressService)
    {
        return json($addressService->delUserAddress(input('param.id'), $this->user['id']));
    }

    /**
     * 设置默认地址
     */
    public function setDefault(AddressService $addressService)
    {
        return json($addressService->setDefault(input('param.id'), $this->user['id']));
    }

    /**
     * 获取默认的地址
     */
    public function getDefaultAddress(AddressService $addressService)
    {
        return json($addressService->getDefaultAddress($this->user['id']));
    }

    /**
     * 获取用户地址
     */
    public function getUserAddress(AddressService $addressService)
    {
        return json($addressService->getUserAddressList($this->user['id']));
    }

    /**
     * 省市区数据
     */
    public function area(CityService $cityService)
    {
        return json($cityService->getAreaTree());
    }
}