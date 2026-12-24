<?php
// +----------------------------------------------------------------------
// | 商城自营清仓（前台接口）
// | 契约见 docs/prd/二手市场-PRD.md 5.7
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\ClearanceService;
use think\facade\Db;

class WebClearance extends WebBase
{
    /**
     * 清仓列表（游客可预览卡片与清仓价）
     */
    public function index()
    {
        $param = input('param.');
        return json(dataReturn(0, 'success', ClearanceService::query($param)));
    }

    /**
     * 清仓详情（登录可见；D-03）
     */
    public function detail()
    {
        $this->needLogin401();
        $goodsId = intval($this->param('id', 0));
        $cfg = ClearanceService::config($goodsId);
        if (!ClearanceService::isEnabled($cfg) || intval($cfg['is_show'] ?? 0) !== 1) {
            return json(dataReturn(404, '商品不存在'));
        }
        $goods = Db::name('goods')->where('id', $goodsId)->find();
        if (!$goods || !ClearanceService::goodsSellable($goods)) {
            return json(dataReturn(404, '商品不存在'));
        }
        return json(dataReturn(0, 'success', [
            'goods' => [
                'id' => $goodsId,
                'name' => $goods['name'],
                'sku' => $goods['sku'],
                'image' => goods_display_img($goods['logoimg'] ?? '', $goods['slider_image'] ?? ''),
                'stock' => intval($goods['stock']),
                'moq' => intval($goods['moq']),
                'unit' => $goods['unit'],
            ],
            'clearance' => ClearanceService::detailBlock($goods, $cfg),
        ]));
    }

    /**
     * 生效清仓商品 id 列表（供 sitemap 排除）
     */
    public function ids()
    {
        $ids = Db::name('clearance')->alias('c')
            ->join('goods g', 'g.id = c.goods_id')
            ->whereNull('c.deleted_at')
            ->where('c.is_enabled', 1)
            ->where('c.is_show', 1)
            ->where('g.is_del', 2)
            ->where('g.is_show', 1)
            ->where('g.status', 2)
            ->column('c.goods_id');
        return json(dataReturn(0, 'success', array_map('intval', $ids ?: [])));
    }
}
