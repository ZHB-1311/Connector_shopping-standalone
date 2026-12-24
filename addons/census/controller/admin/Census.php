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

namespace addons\census\controller\admin;

use addons\census\service\CensusService;
use app\PluginBaseController;

class Census extends PluginBaseController
{
    /**
     * 商品概况
     */
    public function goods()
    {
        if (request()->isGet()) {

            $param = input('param.');

            $censusService = new CensusService();
            return json($censusService->goodsInfo($param));
        }
    }

    /**
     * 商品排行
     */
    public function goodsRank()
    {
        if (request()->isGet()) {

            $param = input('param.');

            $censusService = new CensusService();
            return json($censusService->getRankList($param));
        }
    }

    // index：后台「搜索记录明细」分页接口（GET），返回 { list, total, time }
    public function index()
    {
        if (request()->isGet()) {
            $param = input('param.');
            $censusService = new CensusService();
            return json($censusService->getRecordList($param));
        }
    }

    // remove：删除搜索记录接口，只按传入 ids 删除，返回实际删除条数
    public function remove()
    {
        $param = input('param.');
        $censusService = new CensusService();
        return json($censusService->removeRecords($param));
    }

    // export：按当前筛选条件把搜索记录导出为 xlsx 文件流（GET）
    public function export()
    {
        $param = input('param.');
        $censusService = new CensusService();
        $content = $censusService->buildExportContent($param);
        if ($content === '') {
            return json(dataReturn(-1, '没有可导出的记录'));
        }
        return download($content, '搜索记录_' . date('Ymd_His') . '.xlsx', true);
    }
}