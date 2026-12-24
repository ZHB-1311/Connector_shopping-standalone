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

use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;

class GoodsCateService
{
    /**
     * 获取分类列表
     * @return array
     */
    public function getCateList(): array
    {
        $goodsCateModel = new GoodsCate();
        $list = $goodsCateModel->getAllList(['status' => 1], 'id,pid,name,icon,level', 'amount desc')['data'];

        return dataReturn(0, 'success', $list);
    }

    /**
     * 获取分类下的商品
     * @param int $id
     * @return array
     */
    public function getGoodsByCate(int $id) : array
    {
        $goodsIds = (new Goods())->whereRaw(cateMemberWhere($id))->column('id');
        $list = (new Goods())->getAllList([
            ['id', 'in', $goodsIds],
            ['is_del', '=', 2],
            ['is_show', '=', 1]
        ], 'id,type,name,slider_image,logoimg,price');

        foreach ($list['data'] as $key => $vo) {
            $list['data'][$key]['slider_image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
     
        }

        return $list;
    }
}