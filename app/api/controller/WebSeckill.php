<?php
// +----------------------------------------------------------------------
// | 秒杀
// +----------------------------------------------------------------------
namespace app\api\controller;

use addons\seckill\service\OrderService;
use addons\seckill\service\SeckillService;
use app\common\model\goods\Goods;
use think\facade\Db;  

class WebSeckill extends WebBase
{
    public function index(SeckillService $seckillService)
    {
        return json($seckillService->getSeckillTime());
    }

    public function list(SeckillService $seckillService)
    {
        return json($seckillService->getSeckillListByTimeId(input('param.')));
    }

    public function goods(SeckillService $seckillService, Goods $goodsModel)
    {
        $seckillId = intval($this->param('seckill_id', 0));
        $seckillInfo = $seckillService->seckillDetail($seckillId)['data'];

        $hotSale = $goodsModel->getLimitList(['is_del' => 2], 4, 'id,name,slider_image,logoimg,price,sales', 'sales desc')['data'];
        foreach ($hotSale as $key => $vo) {
            $hotSale[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
        }
        $seckillInfo['seckill_id'] = $seckillId;
        $seckillInfo['hotSale'] = $hotSale;
        return json(dataReturn(0, 'success', $seckillInfo));
    }

    public function goodsInfo(OrderService $orderService)
    {
        $param = input('post.');
        return json($orderService->seckillGoodsInfo($param));
    }

        /**
     * 秒杀下单试算（必须登录）
     * 返回秒杀单价、总价、应付、用户余额，前端弹窗里展示金额用
     */
    public function trail(OrderService $orderService)
    {
        // 未登录直接 403，前端会跳登录页
        $this->needLogin();
        // goods 字段是 JSON 字符串：[{id: 活动id, rule: sku, num: 数量}]
        $param = input('post.');
        // platform 从请求头取（与 /api/order/createOrder 同口径），会写进 sp_order.source
        $param['platform'] = (string) request()->header('x-csrf-token', '');
        // type=2 表示「插件/新前台身份」：内部走 session 桥接拿用户（WebBase 已把 JWT 写入 session）
        return json($orderService->trail($param, 2));
    }

    /**
     * 创建秒杀订单（必须登录）
     * 成功返回 { order_id, order_no, pay }：pay 为空表示未开启在线支付，只落单
     */
    public function createOrder(OrderService $orderService)
    {
        // 未登录直接 403
        $this->needLogin();
        // 取表单参数
        $param = input('post.');
        // 平台标识（pc / h5，h5 为移动浏览器下单来源）
        $param['platform'] = (string) request()->header('x-csrf-token', '');
        // 秒杀订单必须有收货地址，提前拦一次给出可读文案（下游是 -3 收货地址异常）
        if (empty($param['address_id'])) {
            return json(dataReturn(-3, '请选择收货地址'));
        }
        // 真正下单：扣 redis 库存、写 sp_order/sp_order_*、按秒杀价计算金额
        $res = $orderService->createOrder($param, 2);
        // 失败原样返回（库存不足 / 超限购 / 活动已结束等文案都在 msg 里）
        if ($res['code'] != 0) {
            return json($res);
        }
        // 成功时 OrderService 把订单号放在 msg 里，取出来给前端展示
        $orderNo = (string) $res['msg'];
        // 用订单号反查订单 id，前端下单后可直接跳订单详情
        $orderId = (int) Db::name('order')->where('order_no', $orderNo)->value('id');
        // 统一返回形状：pay 为支付参数（未开启支付时是 waiting_pay 标记）
        return json(dataReturn(0, '下单成功', [
            'order_id' => $orderId,
            'order_no' => $orderNo,
            'pay' => $res['data'] ?: null
        ]));
    }
}
