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
namespace addons\coupon\service;

use addons\coupon\model\Coupon;
use addons\coupon\model\CouponGoods;
use addons\coupon\model\CouponReceiveLog;
use addons\coupon\model\CouponUseType;
use addons\coupon\validate\CouponValidate;
use app\common\model\goods\Goods;
use app\common\model\seller\Seller;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\exception\ValidateException;
use think\facade\Db;

class CouponService
{
    public $couponType;
    public $couponStatus;
    protected $couponModel;

    public function __construct()
    {
        $this->couponModel = new Coupon();

        $coupon = config('coupon');
        $this->couponType = $coupon['couponType'];
        $this->couponStatus = $coupon['couponStatus'];
    }

    /**
     * 获取优惠券列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $status = $param['status'];
        $name = $param['name'];

        $where[] = ['coupon_type', '=', 2];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }



        $list = $this->couponModel->where($where)->with(['sellerInfo'])->order('id desc')->paginate($limit)->each(function ($item) {
            $item->type_txt = $this->couponType[$item->type];
            $item->status_txt = $this->couponStatus[$item->status];
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 查看优惠券
     * @param int $couponId
     * @return array
     */
    public function getDetail(int $couponId): array
    {
        $couponGoodsModel = new CouponGoods();
        $list = $couponGoodsModel->getAllList([
            'coupon_id' => $couponId,
        ], 'goods_id')['data'];

        $goodsIds = [];
        foreach ($list as $vo) {
            $goodsIds[] = $vo['goods_id'];
        }

        $goodsModel = new Goods();
        return $goodsModel->getAllList([
            ['id', 'in', $goodsIds]
        ], 'id,name,price');
    }

    /**
     * 关闭优惠券
     * @param int $id
     * @return array
     */
    public function closeCoupon(int $id): array
    {
        return $this->couponModel->updateById([
            'status' => 2,
            'update_time' => now()
        ], $id);
    }

    /**
     * 获取领取日志
     * @param array $param
     * @return array
     */
    public function getCouponLog(array $param): array
    {
        $couponReceiveModel = new CouponReceiveLog();
        $list = $couponReceiveModel->where('coupon_id', $param['id'])->paginate($param['limit']);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 获取可领取的优惠券
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getCanReceiveList(array $param, int $type = 1): array
    {
        // 一键过期优惠券
        $this->couponModel->updateByWhere([
            'status' => 3, // 已过期
            'update_time' => now()
        ], [
            ['validity_type', '=', 1],
            ['end_time', '<', now()]
        ]);

        $where[] = ['status', '=', 1];
        if (!empty($param['coupon_type'])) {
            $where[] = ['coupon_type', '=', $param['coupon_type']];
        }

        if (isset($param['type']) && !empty($param['type'])) {
            $where[] = ['coupon_type', '=', $param['type']];
        }

        $where[] = ['coupon_type', '=', 1];
        // 全部优惠券
        $field = 'id,coupon_type,name,type,amount,max_receive_num,validity_type,start_time,end_time,receive_useful_day,is_threshold,threshold_amount,discount,use_type,join_goods';
        if (isset($param['limit'])) {
            $couponList = $this->couponModel->getLimitList($where, $param['limit'], $field)['data'];
        } else {
            $couponList = $this->couponModel->getAllList($where, $field)['data'];
        }

        if (!empty($couponList)) {
            $couponList = $couponList->toArray();
        }

        // 商品限制
        $couponGoodsModel = new CouponGoods();
        $couponLimitGoodsIds = [];
        if (!empty($param['goods_id'])) {
            $couponIds = [];
            foreach ($couponList as $vo) {
                if ($vo['coupon_type'] == 2 && $vo['join_goods'] == 2) {
                    $couponIds[] = $vo['id'];
                }
            }

            $couponLimitGoodsList = $couponGoodsModel->field('goods_id,coupon_id')->whereIn('coupon_id', $couponIds)->select()->toArray();
            foreach ($couponLimitGoodsList as $vo) {
                $couponLimitGoodsIds[$vo['coupon_id']][] = $vo['goods_id'];
            }
        }

        // 如果限定了商家
        if (isset($param['seller_id'])) {
            $sellerTypeInfo = (new Seller())->findOne(['id' => $param['seller_id']], 'type_id')['data'];
            $couponSellerTypeModel = new CouponUseType();

            foreach ($couponList as $key => $vo) {
                if ($vo['coupon_type'] == 1 && $vo['use_type'] == 2) {
                    $has = $couponSellerTypeModel->where([
                                ['coupon_id', '=', $vo['id']],
                                ['seller_type_id', '=', $sellerTypeInfo['type_id']]
                            ])->count('id') > 0;
                    if (!$has) {
                        unset($couponList[$key]);
                    }
                }
            }
        }

        // 用户已经领过的这些券
        $validCouponIds = array_column($couponList, 'id');

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $userCouponNum = [];
        if (!empty($userInfo)) {
            $couponReceiveLogModel = new CouponReceiveLog();
            $hasReceived = $couponReceiveLogModel->field('coupon_id,count(*) as c_total')->where([
                ['coupon_id', 'in', $validCouponIds],
                ['user_id', '=', $userInfo['id']]
            ])->group('coupon_id')->select()->toArray();

            foreach ($hasReceived as $vo) {
                $userCouponNum[$vo['coupon_id']] = $vo['c_total'];
            }
        }

        // 过滤给前端
        foreach ($couponList as $key => $vo) {
            // 移除商品限制
            if (!empty($param['goods_id']) && ($vo['coupon_type'] == 2) && ($vo['join_goods'] == 2) ) {
                $goodsLimit = $couponLimitGoodsIds[$vo['id']];
                if (!in_array($param['goods_id'], $goodsLimit)) {
                    unset($couponList[$key]);
                    continue;
                }
            }

            if (!empty($vo['start_time'])) {
                $couponList[$key]['start_time'] = date('Y-m-d', strtotime($vo['start_time']));
            }

            if (!empty($vo['end_time'])) {
                $couponList[$key]['end_time'] = date('Y-m-d', strtotime($vo['end_time']));
            }

            $couponList[$key]['received'] = 0;
            if (!isset($userCouponNum[$vo['id']])) {
                continue;
            }

            $receivedNum = $userCouponNum[$vo['id']];
            if ($receivedNum >= $vo['max_receive_num'] ) {
                $couponList[$key]['received'] = 1;
            }
        }

        return dataReturn(0, 'success', array_values($couponList));
    }

    /**
     * 获取我的优惠券
     * @param array $param
     * @param int $type
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getMyCouponList(array $param, int $type = 1): array
    {
        // 一键过期优惠券
        $this->couponModel->updateByWhere([
            'status' => 3, // 已过期
            'update_time' => now()
        ], [
            ['validity_type', '=', 1],
            ['end_time', '<', now()]
        ]);

 
        if ($param['status'] == 2) {
            $param['status'] = [2, 3];
        }

        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getUserInfoInPlugin();
        }

        if (empty($userInfo)) {
            return dataReturn(-11, '请先登陆');
        }

        $couponReceiveLogModel = new CouponReceiveLog();
        
        $couponReceiveLogModel->updateByWhere([
            'status' => 3, // 已过期
            'update_time' => now()
        ], [
          
            ['end_time', '<', now()],
             ['user_id', '=', $userInfo['id']],
        ]);

        $list = $couponReceiveLogModel->field('code,coupon_id,coupon_name name,start_time,end_time,status')->where([
            ['user_id', '=', $userInfo['id']],
            ['status', 'in', $param['status']],
          
        ])->order('end_time desc')->paginate($param['limit'])->toArray();

        $couponIds = [];
        foreach ($list['data'] as $vo) {
            $couponIds[] = $vo['coupon_id'];
        }

        $couponModel = new Coupon();
        $couponList = $couponModel->whereIn('id', $couponIds)->with(['couponGoods'])->select()->toArray();
 
        $couponInfo = [];
        foreach ($couponList as $vo) {
            $couponInfo[$vo['id']] = $vo;
        }

        foreach ($list['data'] as $key => $vo) {

            $info = $couponInfo[$vo['coupon_id']];
            if (!empty($vo['start_time'])) {
                $list['data'][$key]['start_time'] = date('Y-m-d', strtotime($vo['start_time']));
            }

            if (!empty($vo['end_time'])) {
                $list['data'][$key]['end_time'] = date('Y-m-d', strtotime($vo['end_time']));
            }

            $list['data'][$key]['type'] = $info['type'];
            $list['data'][$key]['amount'] = $info['amount'];
            $list['data'][$key]['max_receive_num'] = $info['max_receive_num'];
            $list['data'][$key]['validity_type'] = $info['validity_type'];
            $list['data'][$key]['receive_useful_day'] = $info['receive_useful_day'];
            $list['data'][$key]['is_threshold'] = $info['is_threshold'];
            $list['data'][$key]['threshold_amount'] = $info['threshold_amount'];
            $list['data'][$key]['discount'] = $info['discount'];
        }

        return dataReturn(0, 'success', $list);
    }
}