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

use app\common\model\system\HotSearch;

class HotSearchService
{
    protected $hotSearchModel;

    public function __construct()
    {
        $this->hotSearchModel = new HotSearch();
    }

    /**
     * 获取热搜记录
     * @param int $limit
     * @return array
     */
    public function getHotSearchList(int $limit): array
    {
        return $this->hotSearchModel->getLimitList([], $limit, 'id,word,url', 'sort desc');
    }
}