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
namespace app\api\controller;

use app\BaseController;
use app\common\model\user\User;
use app\common\service\GoodsService;
use app\index\service\CateService;
use think\facade\Db;

class Goods extends BaseController
{
    public function initialize()
    {
        crossDomain();
    }

    /**
     * 商品详情
     */
    public function detail(GoodsService $goodsService)
    {
        $res = $goodsService->getMobileGoodsDetail(intval(input('param.id')));
        // 实时匹配 public/storage/public/<型号目录> 下的图片/PDF，供前台详情页展示
        if (($res['code'] ?? -1) === 0 && !empty($res['data']['goodsDetail'])) {
            $mediaService = new \app\common\service\GoodsMediaService();
            $media = $mediaService->matchForGoods($res['data']['goodsDetail']);
            $res['data']['goodsDetail']['mediaImages'] = $media['images'];
            $res['data']['goodsDetail']['mediaPdfs'] = $media['pdfs'];

            // 盖楼平铺：各楼层同样补上素材匹配，保证每层的「工程图」tab 与主商品一致
            if (!empty($res['data']['floorDetails']) && is_array($res['data']['floorDetails'])) {
                foreach ($res['data']['floorDetails'] as $k => $fd) {
                    try {
                        $m = $mediaService->matchForGoods($fd);
                        $res['data']['floorDetails'][$k]['mediaImages'] = $m['images'];
                        $res['data']['floorDetails'][$k]['mediaPdfs'] = $m['pdfs'];
                    } catch (\Throwable $e) {
                        $res['data']['floorDetails'][$k]['mediaImages'] = [];
                        $res['data']['floorDetails'][$k]['mediaPdfs'] = [];
                    }
                }
            }
        }

        // 匿名接口收口（2026-11-19）：ppdf 是「原稿路径」，只给管理员/员工（凭 staff 身份判定）；
        // 普通用户统一走 epdf（后台开启 PDF 水印时即水印缓存地址），避免接口把原稿地址成批下发给爬虫。
        // 注意：必须放在 mediaImages/mediaPdfs 组装之后、return 之前，且 floors 要一并处理，
        // 否则盖楼楼层仍会漏出原稿路径。
        if (!goods_viewer_is_staff() && !empty($res['data']['goodsDetail'])) {
            $res['data']['goodsDetail']['ppdf'] = (string) ($res['data']['goodsDetail']['epdf'] ?? '');
            $res['data']['goodsDetail']['ppdftxt'] = (string) ($res['data']['goodsDetail']['epdftxt'] ?? '');
            if (!empty($res['data']['floorDetails']) && is_array($res['data']['floorDetails'])) {
                foreach ($res['data']['floorDetails'] as $fk => $floor) {
                    $res['data']['floorDetails'][$fk]['ppdf'] = (string) ($floor['epdf'] ?? '');
                    $res['data']['floorDetails'][$fk]['ppdftxt'] = (string) ($floor['epdftxt'] ?? '');
                }
            }
        }

        return json($res);
    }

    /**
     * 商品规格详情
     */
    public function goodsRuleDetail(GoodsService $goodsService)
    {
        return json($goodsService->getGoodsRuleDetail((string) input('param.sku', ''), intval(input('param.goods_id', 0))));
    }

    /**
     * 获取商品评论
     */
    public function getComments(GoodsService $goodsService)
    {
        return json($goodsService->getComments(input('param.')));
    }

    /**
     * 获取分类下的商品
     */
    public function getGoodsByCateInfo(GoodsService $goodsService)
    {
        return json($goodsService->getGoodsByCateId(input('param.')));
    }

    /**
     * 获取推荐的商品
     */
    public function getRecommendGoods(GoodsService $goodsService)
    {
        return json($goodsService->getRecommendGoods());
    }

    /**
     * 获取推荐的商品
     */
    public function getHot(GoodsService $goodsService)
    {
        return json($goodsService->getHot(input('param.')));
    }

    /**
     * 前台商品信息修改（仅管理员）
     */
    public function ajaxsubmit(GoodsService $goodsService)
    {
        $this->verifyAdmin();
        return json($goodsService->ajaxSubmit(input('post.')));
    }

    /**
     * 前台商品详情内容修改（仅管理员）
     */
    public function ajaxsubmitcont(GoodsService $goodsService)
    {
        $this->verifyAdmin();
        return json($goodsService->ajaxSubmitCont(input('post.')));
    }

    /**
     * 加入海报：把商品存入 saved_products（供 /poster 生成海报）
     * 沿用旧站 /index/index/addToPoster 逻辑，返回 { count: 已加入数量, exists: 是否本来就已加入 }
     * 「已加入过」不算失败：重复点击时前端提示「该商品已在海报中」，而不是报错
     */
    public function addPoster()
    {
        $u = getJWT(getHeaderToken());
        $uid = intval($u['id'] ?? 0);
        if (!$uid) {
            return json(dataReturn(403, '请登录'));
        }
        // 同步旧站 session，保证 /poster 页（走 /index/index/savedProducts）能读到
        session('home_user_id', $uid);

        $goodsId = intval(input('param.id'));
        $exists = Db::name('saved_products')->where('uid', $uid)->where('product_id', $goodsId)->count() > 0;
        if (!$exists) {
            $ok = (new CateService())->addProduct($goodsId, $uid);
            if (!$ok) {
                $count = Db::name('saved_products')->where('uid', $uid)->count();
                return json(dataReturn(-1, '加入失败', ['count' => (int) $count, 'exists' => false]));
            }
        }
        $count = Db::name('saved_products')->where('uid', $uid)->count();
        return json(dataReturn(0, 'success', ['count' => (int) $count, 'exists' => (bool) $exists]));
    }

    /**
     * 移出海报：把商品从 saved_products 删掉（与 addPoster 对称，按 JWT 的 uid）
     * 返回 { count: 剩余数量 }
     * 注：旧站 /index/index/removeProduct 用 session('home_user_id')，Nuxt 页面的请求不带该 session，
     * 会静默删不掉，所以海报页的「删除」改走这里
     */
    public function removePoster()
    {
        $u = getJWT(getHeaderToken());
        $uid = intval($u['id'] ?? 0);
        if (!$uid) {
            return json(dataReturn(403, '请登录'));
        }
        $goodsId = intval(input('param.id'));
        Db::name('saved_products')->where(['uid' => $uid, 'product_id' => $goodsId])->delete();
        $count = Db::name('saved_products')->where('uid', $uid)->count();
        return json(dataReturn(0, 'success', ['count' => (int) $count]));
    }

    /**
     * 获取已加入海报的商品（JWT，避免依赖旧站 session）
     */
    public function savedProducts()
    {
        $u = getJWT(getHeaderToken());
        $uid = intval($u['id'] ?? 0);
        if (!$uid) {
            return json(dataReturn(403, '请登录'));
        }
        $rows = Db::name('saved_products')->where('uid', $uid)->order('create_time', 'desc')->select()->toArray();
        $list = [];
        foreach ($rows as $r) {
            $p = json_decode($r['product_data'] ?? '', true) ?: [];
            $p['id'] = $p['id'] ?? (int)$r['product_id'];
            $list[] = $p;
        }
        return json(dataReturn(0, 'success', $list));
    }

    /**
     * 清空已加入海报的商品（JWT）
     */
    public function clearSavedProducts()
    {
        $u = getJWT(getHeaderToken());
        $uid = intval($u['id'] ?? 0);
        if (!$uid) {
            return json(dataReturn(403, '请登录'));
        }
        Db::name('saved_products')->where('uid', $uid)->delete();
        return json(dataReturn(0, 'success', []));
    }

    /**
     * downLog：Nuxt 静态直链下载后补写 sp_down，让后台「下载记录」继续更新
     */
    public function downLog()
    {
        // 从 JWT 取当前用户信息
        $u = getJWT(getHeaderToken());
        // 用户ID转整数，避免字符串ID误判
        $uid = intval($u['id'] ?? 0);
        // 匿名请求不记录，按项目习惯返回未登录
        if (!$uid) {
            // 直接返回 403
            return json(dataReturn(403, '请登录'));
        }
        // 取商品ID并转整数
        $goodsId = intval(input('post.goods_id', 0));
        // 取资料类型并去掉首尾空格
        $type = trim((string)input('post.type', ''));
        // 商品ID无效就忽略，不打断用户下载
        if ($goodsId <= 0) {
            // 直接返回成功
            return json(dataReturn(0, 'success'));
        }
        // 只接受后台已定义的资料类型，防止写入脏 proid
        if (!in_array($type, ['ppdf', '2d', '3d', 'sgs', 'comimg'], true)) {
            // 直接返回成功
            return json(dataReturn(0, 'success'));
        }
        // 写入下载记录，字段与旧 GoodsService::down() 保持一致
        Db::name('down')->insert([
            // 下载用户
            'uid' => $uid,
            // 商品ID对应旧表的 pid
            'pid' => $goodsId,
            // 资料类型
            'proid' => $type,
            // Unix 时间戳，与旧入口一致
            'create_time' => time()
        ]);
        // 返回成功
        return json(dataReturn(0, 'success'));
    }

    /**
     * 校验权限：前台 管理员(group_id=1) / 运维(group_id=2)，或后台登录态 + goods/edit 节点
     */
    private function verifyAdmin()
    {
        // 统一走 app/common.php 的公共实现（与 app/index 同名入口共用一份逻辑，避免两处漂移）
        verify_goods_admin();
    }
}