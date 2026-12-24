<?php
// +----------------------------------------------------------------------
// | 平台后台「待办提醒」聚合接口服务
// +----------------------------------------------------------------------
namespace app\admin\service;

use think\facade\Db;

class NoticeService
{
    /**
     * 聚合各来源的待办事项（实时计算，不落库）
     * @return array
     */
    public function getNotice(): array
    {
        $groups = [];
        $total = 0;

        // 订单：待发货(3) + 库存不足(9)
        $orderCount = Db::name('order')
            ->where('pid', '<>', -1)
            ->where('is_del', '!=', 2)
            ->whereIn('status', [3, 9])
            ->count('id');

        if ($orderCount > 0) {
            $orderList = Db::name('order')
                ->field('id,order_no,order_price,pay_price,status,create_time')
                ->where('pid', '<>', -1)
                ->where('is_del', '!=', 2)
                ->whereIn('status', [3, 9])
                ->order('id', 'desc')
                ->select()->toArray();

            $total += $orderCount;
            $groups[] = [
                'key'   => 'order',
                'title' => '订单待处理',
                'count' => $orderCount,
                'url'   => '/order/index?status=3',
                'items' => $orderList,
            ];
        }

        // 退款：待审批(1)
        $refundCount = Db::name('order_refund')->where('status', 1)->count('id');

        if ($refundCount > 0) {
            $refundList = Db::name('order_refund')
                ->field('id,order_no,refund_order_no,refund_price,refund_type,user_name,create_time')
                ->where('status', 1)
                ->order('id', 'desc')
                ->select()->toArray();

            $total += $refundCount;
            $groups[] = [
                'key'   => 'refund',
                'title' => '退款待审批',
                'count' => $refundCount,
                'url'   => '/refund/index',
                'items' => $refundList,
            ];
        }

        // 客服：顾客新消息、客服未回复的会话
        $chat = $this->chatPending();

        if ($chat['count'] > 0) {
            $total += $chat['count'];
            $groups[] = [
                'key'   => 'chat',
                'title' => '客服未回复',
                'count' => $chat['count'],
                'url'   => '/chat/index',
                'items' => $chat['items'],
            ];
        }

        return dataReturn(0, 'success', [
            'total'  => $total,
            'groups' => $groups,
        ]);
    }

    /**
     * 统计「最后一条消息来自顾客」的会话（客服尚未回复）
     * @return array
     */
    protected function chatPending(): array
    {
        $table = Db::name('chat_log')->getTable();
        $kefu  = 'system_kefu';

        // 顾客消息: from_id=顾客, to_id=system_kefu；客服消息: from_id=system_kefu, to_id=顾客
        $sub = "SELECT CASE WHEN from_id='{$kefu}' THEN to_id ELSE from_id END AS customer_id, id FROM {$table} WHERE from_id='{$kefu}' OR to_id='{$kefu}'";
        $base = "SELECT t.customer_id, t.last_id FROM (SELECT x.customer_id, MAX(x.id) AS last_id FROM ({$sub}) x GROUP BY x.customer_id) t JOIN {$table} l ON l.id = t.last_id WHERE l.from_id = t.customer_id";

        $row = Db::query("SELECT COUNT(*) AS c FROM ({$base}) tt");
        $count = (int)($row[0]['c'] ?? 0);

        if ($count <= 0) {
            return ['count' => 0, 'items' => []];
        }

        $rows = Db::query("{$base} ORDER BY t.last_id DESC");

        $items = [];
        foreach ($rows as $r) {
            $last = Db::name('chat_log')->where('id', $r['last_id'])->field('from_name,content,create_time')->find();
            $cust = Db::name('chat_customer')->where('customer_id', $r['customer_id'])->field('customer_name')->find();

            $items[] = [
                'customer_id'   => $r['customer_id'],
                'customer_name' => $cust['customer_name'] ?? ($last['from_name'] ?? '访客'),
                'last_msg'      => mb_substr((string)($last['content'] ?? ''), 0, 30),
                'time'          => $last['create_time'] ?? '',
            ];
        }

        return ['count' => $count, 'items' => $items];
    }
}
