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

use addons\coupon\model\Coupon;
use addons\coupon\model\CouponReceiveLog;
use app\common\model\order\Order;
use app\common\model\user\User;
use app\common\model\user\UserLabel;
use app\common\model\user\UserLabelRelation;
use app\common\model\user\UserSellerRelation;
use think\facade\Db;

class UserService
{
    protected $sellerBase;
    protected $userSellerRelation;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->userSellerRelation = new UserSellerRelation();
    }

    /**
     * 获取商户用户
     * @param array $param
     * @return array
     */
    public function getUserList(array $param): array
    {
        try {

            $where[] = ['r.seller_id', '=', $this->sellerBase['seller_id']];
            if (!empty($param['user_id'])) {
                $where[] = ['r.user_id', '=', $param['user_id']];
            }

            if (!empty($param['phone'])) {
                $where[] = ['u.phone', '=', $param['phone']];
            }

            if (!empty($param['nickname'])) {
                $where[] = ['u.nickname', 'like', '%' . $param['nickname'] . '%'];
            }

            if (!empty($param['last_buy_time'])) {
                $where[] = ['r.last_buy_time', '>=', $param['last_buy_time'][0] . ' 00:00:00'];
                $where[] = ['r.last_buy_time', '<=', $param['last_buy_time'][1] . ' 23:59:59'];
            }

            if (!empty($param['label_id'])) {
                $userIds = (new UserLabelRelation())->whereIn('id', $param['label_id'])
                    ->where('seller_id', $this->sellerBase['seller_id'])->column('user_id');
                $where[] = ['r.user_id', 'in', $userIds];
            }

            $list = $this->userSellerRelation->alias('r')->field('r.*,u.avatar,u.nickname,u.phone,source_id')
                ->join([User::getTable() => 'u'], 'u.id=r.user_id', 'LEFT')->where($where)->paginate($param['limit']);
        } catch (\Exception $e) {
            return dataReturn(-10, $e->getMessage());
        }

        $labelList = (new UserLabel())->getAllList([
            'seller_id' => $this->sellerBase['seller_id']
        ], 'id value,name', 'id asc')['data'];

        return dataReturn(0, 'success', [
            'list' => $list,
            'label' => $labelList
        ]);
    }

    /**
     * 发放优惠券
     * @param array $param
     * @return array
     */
    public function sendCoupon(array $param): array
    {
        if (empty($param['coupon_id']) || empty($param['user_ids'])) {
            return dataReturn(-10, '参数错误');
        }

        if (!is_numeric($param['num']) || $param['num'] < 1) {
            return dataReturn(-11, '赠送的优惠券需大于等于1');
        }

        $couponModel = new Coupon();
        Db::startTrans();
        try {

            $couponInfo = $couponModel->where('id', $param['coupon_id'])
                ->where('seller_id', $this->sellerBase['seller_id'])->find();
            if (empty($couponInfo)) {
                throw new \Exception('优惠券错误');
            }

            $userRelationModel = new UserSellerRelation();
            $userList = $userRelationModel->whereIn('user_id', $param['user_ids'])->with(['userInfo'])->select();

            $startDate = '';
            $endDate = '';
            if ($couponInfo['validity_type'] == 1) {
                $startDate = $couponInfo['start_time'];
                $endDate = $couponInfo['end_time'];
            } else if ($couponInfo['validity_type'] == 2) {
                $startDate = now();
                $endDate = date('Y-m-d H:i:s', strtotime('+' . $couponInfo['receive_useful_day'] . ' days'));
            }

            $couponArr = [];
            foreach ($userList as $vo) {
                for ($i = 0; $i < $param['num']; $i++) {
                    $couponArr[] = [
                        'seller_id' => $this->sellerBase['seller_id'],
                        'type' => 1, // 店铺券
                        'code' => uniqid(),
                        'coupon_id' => $param['coupon_id'],
                        'coupon_name' => $couponInfo['name'],
                        'user_id' => $vo['user_id'],
                        'user_name' => $vo['userInfo']['nickname'],
                        'status' => 1,
                        'start_time' => $startDate,
                        'end_time' => $endDate,
                        'source' => 2, // 商家赠送
                        'create_time' => now()
                    ];
                }
            }

            $couponReceiveLog = new CouponReceiveLog();
            $couponReceiveLog->insertAll($couponArr);

            // 记录领取数量
            $couponModel->where('id', $couponInfo['id'])->inc('received_num', $param['num'])->update();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-12, $e->getMessage());
        }

        return dataReturn(0, '赠送成功');
    }

    /**
     * 用户详情
     * @param array $param
     * @return array
     */
    public function getUserDetail(array $param): array
    {
        $orderModel = new Order();
        // 所有的订单
        if ($param['type'] == 1) {

            $orderStatus = config('order.order_status');
            $list = $orderModel->where('seller_id', $this->sellerBase['seller_id'])->where('user_id', $param['user_id'])
                ->where('pid', '<>', -1)->order('id desc')
                ->paginate($param['limit'])->each(function ($item) use ($orderStatus) {
                    $item->status = $orderStatus[$item->status];
                    return $item;
                });
        } else { // 所有的优惠券

            $list = (new CouponReceiveLog())->where('user_id', $param['user_id'])->order('id desc')
                ->where('seller_id', $this->sellerBase['seller_id'])->order('id desc')->paginate($param['limit']);
        }

        // 统计消费次数和消费金额
        $orderInfo = $orderModel->field('count(*) as t_total,sum(order_price) as t_price')->where('user_id', $param['user_id'])
            ->where('seller_id', $this->sellerBase['seller_id'])->group('user_id')->find();
        if (empty($orderInfo)) {
            $orderInfo['t_total'] = 0;
            $orderInfo['t_price'] = 0;
        }

        // 用户信息
        $userInfo = (new User())->field('nickname,avatar')->where('id', $param['user_id'])->find();

        return dataReturn(0, 'success', compact('orderInfo', 'list', 'userInfo'));
    }
}