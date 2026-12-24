<?php
// +----------------------------------------------------------------------
// | 装修块公开接口（前台 Nuxt3 调用）：按 position 返回启用的 Logo墙/轮播，
// | 页面优先用这里的数据，拿不到再回退旧的 seller/hot_brand/partner/slider。
// | position: 1热门店铺 2热门推荐 3品牌专区 4首页轮播
// +----------------------------------------------------------------------
namespace app\api\controller;

use think\facade\Db;

class WebDecoration extends WebBase
{
    /**
     * 初始化：index 为公开只读数据，跳过父类 antiScrape 的 token 校验，
     * 避免线上缺 WEB_API_TOKEN_SECRET 时全站 403（与 WebHotBrand 同款处理）。
     */
    public function initialize()
    {
        if ($this->request->action() === 'index') {
            crossDomain();
            $this->mergeJsonBody();
            return;
        }
        parent::initialize();
    }

    /**
     * 按展示位返回启用列表：GET ?position=1..4 &sub_position=2
     * 首页轮播(position=4)只取 PC(2)。
     */
    public function index()
    {
        $position = (int) $this->param('position', 0);
        if (!in_array($position, [1, 2, 3, 4], true)) {
            return json(dataReturn(-1, 'position 非法'));
        }

        $where = [
            ['position', '=', $position],
            ['status', '=', 1],
        ];
        // 首页轮播只取 PC 展示位
        if ($position === 4) {
            $sub = (int) $this->param('sub_position', 2);
            $where[] = ['sub_position', '=', $sub ?: 2];
        }
        // pos3「热门品牌/合作品牌」支持类型过滤：1=热门品牌 2=合作品牌；不传返回全部（兼容旧调用）
        $brandType = (int) $this->param('brand_type', 0);
        if ($position === 3 && in_array($brandType, [1, 2], true)) {
            $where[] = ['brand_type', '=', $brandType];
        }

        $rows = Db::name('decoration')
            ->field('id,name,pic_url,target_url' . ($position === 3 ? ',brand_type' : '') . ($position === 4 ? ',sub_position' : ''))
            ->where($where)
            ->order('sort desc, id asc')
            ->select()
            ->toArray();

        return json(dataReturn(0, 'success', [
            'position' => $position,
            'list'     => $rows,
        ]));
    }
}
