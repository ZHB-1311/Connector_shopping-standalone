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

use app\admin\service\PartnerService;
use app\common\model\system\WebsiteAdv;

class Partner extends Base
{
    /**
     * 获取列表
     */
    public function index(PartnerService $PartnerService)
    {
        return json($PartnerService->getList(input('param.')));
    }

    /**
     * 添加
     */
    public function add(PartnerService $PartnerService)
    {
        if (request()->isPost()) {

            return json($PartnerService->addAdv(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(PartnerService $PartnerService)
    {
        if (request()->isPost()) {

            return json($PartnerService->editAdv(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(PartnerService $PartnerService)
    {
        return json($PartnerService->delById(input('param.id')));
    }
}

