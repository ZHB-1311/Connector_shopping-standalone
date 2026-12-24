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

use app\common\model\system\SellerNode;

class MenuService
{
    protected $sellerNodeModel;

    public function __construct()
    {
        $this->sellerNodeModel = new SellerNode();
    }

    /**
     * 获取菜单节点树
     * @return array
     */
    public function getNodeTree(): array
    {
        $adminNodeModel = new SellerNode();
        $nodeList = $adminNodeModel->getAllList([
            'status' => 1
        ], 'id,name,pid', 'sort desc')['data'];
        return makeTree($nodeList->toArray());
    }
}