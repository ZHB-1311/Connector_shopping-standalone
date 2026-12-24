<?php


namespace app\common\service;

use app\common\model\marketing\IntegralOrder;
use app\common\model\marketing\IntegralActivity;
use app\common\model\user\UserAddress;
use think\db\exception\DbException;
use think\facade\Db;
use think\Model;

class IntegralOrderService
{
    /**
     * 获取用户的积分订单列表
     * @param array $param
     * @param int $userId
     * @return array
     * @throws DbException
     */
    public function getUserOrderList(array $param, int $userId): array
    {
        $limit = intval($param['limit'] ?? 10);
        $status = intval($param['status'] ?? 0);
        $keywords = $param['keywords'] ?? '';

        $where = [];
        // status > 0 时按状态过滤（3待发货 4待收货 6已完成），不传或 0 = 全部
        if ($status > 0) {
            $where[] = ['order.status', '=', $status];
        }

        if (!empty($keywords)) {
            $where[] = ['order.order_no', '=', $keywords];
        }

        $orderModel = new IntegralOrder();
        $iamodel = new IntegralActivity();
        // left join 积分商品：商品被删除后订单仍要显示，名称/图片由 each() 兜底
        $orderList = $orderModel->field('order.*,ia.name,ia.image')->alias('order')
            ->leftJoin([$iamodel->getTable()=>'ia'],'order.activity_id = ia.id')
            ->where('order.user_id', $userId)
            ->where($where)
            ->order('order.id desc')->paginate($limit)->each(function ($item) {
                $orderStatus = config('order.order_status');
                $item->status_txt = $orderStatus[$item->status] ?? '未知';
                if (empty($item->name)) {
                    $item->name = '商品已下架';
                }
                return $item;
            });

       return dataReturn(0, 'success', $orderList);
    }


    /**
     * 查询订单详情（地址用下单时的 address_info 快照，不再关联地址表，避免地址被删后详情报错）
     * @param int $id
     * @param int $userId
     * @return array
     * @throws DbException
     * @throws DataNotFoundException
     * @throws ModelNotFoundException
     */
    public function getOrderDetail(int $id, int $userId): array
    {
        $orderStatus = config('order.order_status');
        $orderModel = new IntegralOrder();
        $iamodel = new IntegralActivity();

        $orderInfo = $orderModel->field('order.*,ia.name,ia.image')->alias('order')
            ->leftJoin([$iamodel->getTable()=>'ia'],'order.activity_id = ia.id')
            ->where('order.id', $id)
            ->where('order.user_id', $userId)
            ->find();

        if (empty($orderInfo)) {
            return dataReturn(-11, '订单信息错误');
        }

        $orderInfo['status_txt'] = $orderStatus[$orderInfo['status']] ?? '未知';
        if (empty($orderInfo['name'])) {
            $orderInfo['name'] = '商品已下架';
        }
        $orderInfo['address_info'] = json_decode($orderInfo['address_info'], true);

        return dataReturn(0, 'success', [
            'order' => $orderInfo,
        ]);
    }

    /**
     * 处理订单收货
     * @param int $orderId
     * @param int $userId
     * @param string $userName
     * @return array
     */
    public function doReceived(int $orderId, int $userId, string $userName): array
    {
        $orderModel = new IntegralOrder();
        $orderInfo = $orderModel->findOne([
            'id' => $orderId,
            'user_id' => $userId
        ])['data'];

        if (empty($orderInfo)) {
            return dataReturn(-1, '订单信息异常');
        }

        if ($orderInfo['status'] != 4) {
            return dataReturn(-2, '该订单尚未发货');
        }

        // 查询是否开启会员等级
        $experience = 0;
        // 触发确认收货后事件
        $res = $orderModel->updateById([
            'status' => 6,

            'received_time' => now(),
            'update_time' => now()
        ], $orderId);
        if ($res['code'] != 0) {
            return $res;
        }
        return dataReturn(0, '确认收货成功');



    }

}