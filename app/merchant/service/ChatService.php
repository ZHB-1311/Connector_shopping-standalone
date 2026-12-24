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
namespace app\merchant\service;

use addons\chat\model\ChatCustomer;
use addons\chat\model\ChatLog;
use addons\chat\model\ChatNowService;
use addons\chat\model\ChatServiceLog;
use app\common\model\order\Order;
use app\common\model\user\User;

class ChatService
{
    /**
     * 获取访客列表
     * @param string $customerType
     * @return array
     */
    public function getCustomerList(string $customerType): array
    {
        $kefuInfo = getUserInfo(config('shop.jwt_mer_key'));
        try {
            // 当前服务的用户
            if ($customerType == 'first') {
                $customerRes = (new ChatNowService())->with(['customer'])->where(['kefu_id' => $kefuInfo['id']])->select();

                $customerList = [];
                foreach ($customerRes as $vo) {
                    $customerList[] = [
                        'customer_id' => $vo['customer']['customer_id'],
                        'customer_name' => $vo['customer']['customer_name'],
                        'avatar' => $vo['customer']['customer_avatar'],
                        'last_word' => '',
                        'time' => date('H:i', $vo['create_time']),
                        'online_status' => $vo['customer']['online_status'],
                        'unread_msg' => 0
                    ];
                }
            } else { // 历史服务用户 TODO 最近7天
                $customerRes = (new ChatServiceLog())->field('customer_id, ANY_VALUE(customer_name) as customer_name, ANY_VALUE(customer_avatar) as customer_avatar, ANY_VALUE(start_time) as start_time, ANY_VALUE(status) as status, MAX(id) as id')
                    ->where(['kefu_code' => $kefuInfo['code']])
                    ->where('start_time', '>', date('Y-m-d', strtotime('-7 days')) . ' 00:00:00')->group('customer_id')
                    ->order('id desc')->select();

                $customerList = [];
                foreach ($customerRes as $vo) {
                    $customerList[] = [
                        'customer_id' => $vo['customer_id'],
                        'customer_name' => $vo['customer_name'],
                        'avatar' => $vo['customer_avatar'],
                        'last_word' => '',
                        'time' => date('H:i', strtotime($vo['start_time'])),
                        'online_status' => $vo['online_status'],
                        'unread_msg' => 0
                    ];
                }
            }
        } catch (\Exception $e) {
            return dataReturn(-2, $e->getMessage());
        }

        return dataReturn(0, 'success', $customerList);
    }

    /**
     * 获取聊天记录
     * @param array $param
     * @return array
     */
    public function getChatLog(array $param): array
    {
        try {

            $customerId = $param['customer_id'];
            $limit = $param['limit'];
            $log = (new ChatLog())->where(function ($query) use ($customerId) {
                $where[] = [
                    'from_id', '=', $customerId
                ];

                $whereOr[] = [
                    'to_id', '=', $customerId
                ];

                $query->where($where)->whereOr($whereOr);
            })->order('id desc')->paginate($limit)->each(function($item, $key){
                $item['time'] = date('m-d H:i', strtotime($item['create_time']));
                return $item;
            })->toArray();

            sort($log['data']);
        } catch (\Exception $e) {
            return dataReturn(-3, $e->getMessage());
        }

        return dataReturn(0, 'success', $log);
    }

    /**
     * 用户信息概览
     * @param int $customerId
     * @return array
     */
    public function getCustomerInfo(int $customerId) : array
    {
        try {

            $customerInfo = (new ChatCustomer())->where('customer_id', $customerId)->find();
            $info = (new User())->where('id', $customerId)->find();

            $orderModel = new Order();
            $orderNum = $orderModel->where('user_id', $customerId)->where('pay_status', 2)->count('id');
            $orderPrice = $orderModel->where('user_id', $customerId)->where('pay_status', 2)->sum('pay_price');
            $lastOrderTime = $orderModel->where('user_id', $customerId)->where('pay_status', 2)->order('id desc')->find();
            if (!empty($lastOrderTime)) {
                $lastOrderTime = $lastOrderTime->create_time;
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, 'success', compact('customerInfo', 'info', 'orderNum', 'orderPrice', 'lastOrderTime'));
    }
}