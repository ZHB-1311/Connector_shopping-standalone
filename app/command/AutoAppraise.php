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
namespace app\command;

use app\common\model\order\Order;
use app\common\model\user\User;
use app\common\service\UserOrderService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class AutoAppraise extends Command
{
    protected function configure()
    {
        $this->setName('autoAppraise')
            ->setDescription('SparkShop商城自动评价');
    }

    protected function execute(Input $input, Output $output)
    {
        $orderModel =  new Order();
        $orderNum = $orderModel->where('status', 6)->where('user_comments', 1)->count('id');

        $systemConfig = getConfByType('shop_base');
        $autoAppraiseDay = $systemConfig['auto_goods_appraise'] ?: 3;

        $limit = 1000;
        $page = 1;
        $pageSize = ceil($orderNum / $limit);

        $userModel = new User();
        $userOrderService = new UserOrderService();

        for ($i = 0; $i < $pageSize; $i++) {
            $offset = ($page - 1) * $limit;

            // 明细来自 sp_order.details JSON（id, user_comments）
            $orderList = $orderModel->field('id,user_id,received_time,details')->where('status', 6)
                ->where('user_comments', 1)->limit($offset, $limit)->select()->toArray();
            foreach ($orderList as $vo) {

                $overTime = date('Y-m-d H:i:s', strtotime($vo['received_time']) + $autoAppraiseDay * 86400);
                if ($overTime < now()) {
                    $userInfo = $userModel->findOne(['id' => $vo['user_id']], 'nickname,avatar')['data'];

                    // 原写法少了全局反斜杠：在 app\command 命名空间下被解析成 app\command\app\common\model\...，
                    // 导致每天 02:10 的自动评价定时任务直接 fatal（runtime/log 有 Class not found）。
                    // hydrate 自身兼容数组/JSON 串/空值（见 OrderItem::hydrate），无需在外面预处理
                    $detailItems = \app\common\model\order\OrderItem::hydrate($vo['details'] ?? '[]');
                    foreach ($detailItems as $v) {
                        $userOrderService->doAppraise([
                            'content' => '自动评价',
                            'desc_match' => 5,
                            'order_detail_id' => $v['id'],
                            'order_id' => $vo['id'],
                            'pictures' => "",
                            'type' => 1
                        ], [
                            'id' => $vo['user_id'],
                            'name' => $userInfo['nickname'],
                            'avatar' => $userInfo['avatar']
                        ]);
                    }
                }
            }

            $page += 1;
        }
    }
}