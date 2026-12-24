<?php
// +----------------------------------------------------------------------
// | 品牌
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\index\service\BrandService;
use app\common\model\goods\Goods;

class WebBrand extends WebBase
{
    public function index(BrandService $brandService)
    {
        // 品牌页数据低频变化：整包缓存 300 秒。原实现对每个品牌单独 COUNT 商品数（几百次查询打在
        // 13 万商品表上），是品牌页 SSR ~1.4s 的主因；缓存后降到毫秒级。
        $ck = 'wbrand_index_v1';
        // 命中缓存直接返回
        $cached = cache($ck);
        if (is_array($cached) && $cached) {
            return json($cached);
        }

        $where['status'] = 1;
        $plist = $brandService->getBrandList($where)['data'];
        $where['is_recommend'] = 1;
        $olist = $brandService->getBrandList($where)['data'];

        $goodsModel = new Goods();
        $blist = [];
        foreach ($plist as $v) {
            $v = is_array($v) ? $v : $v->toArray();
            $v['num'] = $goodsModel->field('id')->where(['brand_id' => $v['id']])->count();
            $blist[$v['code']][] = $v;
        }

        // 写缓存失败不影响返回（异常时静默降级为每次实时计算）
        $payload = dataReturn(0, 'success', [
            'letter' => range('A', 'Z'),
            'tlist' => array_chunk($olist, 4),
            'alist' => $blist
        ]);
        try {
            cache($ck, $payload, 300);
        } catch (\Throwable $e) {
        }
        return json($payload);
    }

    public function info(BrandService $brandService)
    {
        $id = intval($this->param('id', 0));
        $limit = intval($this->param('limit', 30));
        $order = $this->param('order', 'id desc');
        return json($brandService->getBrandInfoList($id, $limit, $order));
    }
}
