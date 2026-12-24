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

use app\common\model\user\UserFootprint;
use app\common\model\user\UserPv;

class FootprintService
{
    public $footprintModel;

    public function __construct()
    {
        $this->footprintModel = new UserFootprint();
    }

    /**
     * 添加我的足迹
     * @param int $goodsId
     * @param int $type
     * @return array
     */
    public function addFootprint(int $goodsId, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        if (empty($userInfo)) {
            return dataReturn(0);
        }

        $has = $this->footprintModel->findOne([
            'goods_id' => $goodsId,
            'date' => date('Y-m-d')
        ])['data'];
        if (!empty($has)) {
            return dataReturn(0);
        }

        return $this->footprintModel->insertOne([
            'user_id' => $userInfo['id'],
            'goods_id' => $goodsId,
            'date' => date('Y-m-d'),
            'create_time' => now(),
        ]);
    }

    /**
     * 一键清除我的足迹
     * @param int $type
     * @return array
     */
    public function delFootprint(int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $pv = new UserPv();
        return $pv->delByWhere([
            'user_id' => $userInfo['id']
        ]);
    }

    /**
     * 获取我的足迹列表
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getFootprintList(array $param, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $pv = new UserPv();

        $list =  $pv->where('user_id', $userInfo['id'])->with(['goods'])
            ->order('id desc')->paginate(intval($param['limit'] ?? 10));

        $footprintData = [];
        $list->each(function ($item) use (&$footprintData) {
            $item = $item->toArray();



            $item['goods']['slider_image'] = goods_display_img($item['goods']['logoimg'] ?? '', $item['goods']['slider_image'] ?? '');


            $footprintData[$item['date']][] = $item;
        });

        $finalData = [];
        foreach ($footprintData as $date => $items) {
            $finalData[] = [
                'date' => $date,
                'list' => $items
            ];
        }

        $finalList['data'] = $finalData;
        $finalList['page']['total'] = $list->total();
        $finalList['page']['current_page'] = $list->currentPage();
        $finalList['page']['last_page'] = $list->lastPage();

        return dataReturn(0, 'success', $finalList);
    }
}