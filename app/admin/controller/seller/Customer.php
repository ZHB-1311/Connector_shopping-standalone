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

use app\admin\controller\Base;
namespace app\admin\controller\seller;

use app\admin\service\CustomerService;
use app\common\model\system\Customer as CustomerModel;

class Customer extends Base
{
    /**
     * 获取列表
     */
    public function index(CustomerService $customerService)
    {
        return json($customerService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(CustomerService $customerService)
    {
        if (request()->isPost()) {

            return json($customerService->addSlider(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(CustomerService $customerService)
    {
        if (request()->isPost()) {

            return json($customerService->editSlider(input('post.')));
        }
    }

    /**
     * 删除
     * 注意：必须注入模型（delById 是模型方法），注入 Service 会报
     * Call to undefined method CustomerService::delById() -> 500
     */
    public function del(CustomerModel $customerModel)
    {
        return json($customerModel->delById(input('param.id')));
    }
}
