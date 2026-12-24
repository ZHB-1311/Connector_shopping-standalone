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

use app\merchant\validate\CouponValidate;
use app\common\model\goods\Goods;
use app\common\model\marketing\Coupon;
use app\common\model\marketing\CouponGoods;
use app\common\model\marketing\CouponReceiveLog;
use think\db\exception\DbException;
use think\exception\ValidateException;
use think\facade\Db;

class CouponService
{
    protected $couponModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->couponModel = new Coupon();
    }

    public $couponType = [
        1 => '满减券',
        2 => '折扣券'
    ];

    public $couponStatus = [
        1 => '进行中',
        2 => '已作废',
        3 => '已过期',
        4 => '已领完'
    ];

    public $receiveCouponStatus = [
        1 => '未使用',
        2 => '已使用',
        3 => '已过期'
    ];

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
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        if (!empty($param['source'])) {
            $where[] = ['source', '=', $param['source']];
        }

        $list = $this->couponModel->where($where)->order('id desc')->paginate($limit)->each(function ($item) {
            $item->type_txt = $this->couponType[$item->type];
            $item->status_txt = $this->couponStatus[$item->status];
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加优惠券
     * @param array $param
     * @return array
     */
    public function addCoupon(array $param): array
    {
        try {

            validate(CouponValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        if ($param['type'] == 1) {
            if (empty($param['amount'])) {
                return dataReturn(-2, '优惠券面额需要大于0');
            }
        } else {
            if (empty($param['discount'])) {
                return dataReturn(-3, '优惠折扣需要大于0');
            }
        }

        if ($param['is_limit_num'] == 1 && empty($param['total_num'])) {
            return dataReturn(-4, '发放数量要大于等于0');
        }

        if ($param['is_threshold'] == 1 && (!is_numeric($param['threshold_amount']) || $param['threshold_amount'] < 0)) {
            return dataReturn(-5, '门槛金额要大于等于0');
        }

        if ($param['validity_type'] == 1) {
            if (empty($param['datetime_range'])) {
                return dataReturn(-6, '有效期不能为空');
            } else {
                $param['start_time'] = $param['datetime_range'][0];
                $param['end_time'] = $param['datetime_range'][1];
            }
        } else {
            if (empty($param['receive_useful_day'])) {
                return dataReturn(-7, '领取有效期不能为空');
            }
        }
        unset($param['datetime_range']);

        if ($param['join_goods'] == 2 && empty($param['selectedGoods'])) {
            return dataReturn(-8, '活动商品不能为空');
        }

        Db::startTrans();
        try {

            $joinGoods = $param['selectedGoods'] ?? [];
            unset($param['selectedGoods']);
            $param['create_time'] = now();
            $param['seller_id'] = $this->sellerBase['seller_id'];
            $param['coupon_type'] = 2;

            $couponId = $this->couponModel->insertGetId($param);

            if (!empty($joinGoods)) {
                $goodsBatch = [];
                foreach ($joinGoods as $vo) {
                    $goodsBatch[] = [
                        'seller_id' => $this->sellerBase['seller_id'],
                        'coupon_id' => $couponId,
                        'goods_id' => $vo,
                        'create_time' => now()
                    ];
                }

                $couponGoodsModel = new CouponGoods();
                $couponGoodsModel->insertBatch($goodsBatch);
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-9, $e->getMessage());
        }

        return dataReturn(0, '新增成功');
    }

    /**
     * 获取优惠券关联的商品信息
     * @param int $couponId
     * @return array
     */
    public function getCouponGoodsList(int $couponId): array
    {
        $couponGoodsModel = new CouponGoods();
        $list = $couponGoodsModel->getAllList([
            'coupon_id' => $couponId,
            'seller_id' => $this->sellerBase['seller_id']
        ], 'goods_id')['data'];

        $goodsIds = [];
        foreach ($list as $vo) {
            $goodsIds[] = $vo['goods_id'];
        }

        $goodsModel = new Goods();
        return $goodsModel->getAllList([
            ['id', 'in', $goodsIds],
            ['seller_id', '=', $this->sellerBase['seller_id']]
        ], 'id,name,price');
    }

    /**
     * 关闭优惠券
     * @param int $id
     * @return array
     */
    public function close(int $id): array
    {
        return $this->couponModel->updateByWhere([
            'status' => 2,
            'update_time' => now()
        ], [
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }

    /**
     * 指定优惠券的领取日志
     * @param array $param
     * @return array
     */
    public function getReceiveLog(array $param): array
    {
        $id = $param['id'];
        $limit = $param['limit'];

        $couponReceiveModel = new CouponReceiveLog();
        $list = $couponReceiveModel->where('coupon_id', $id)->where('seller_id', $this->sellerBase['seller_id'])->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 获取所有的优惠券的领取记录
     * @param array $param
     * @return array
     */
    public function getReceiveLogList(array $param): array
    {
        $limit = $param['limit'];
        $status = $param['status'];
        $userName = $param['user_name'];

        $where = [];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($userName)) {
            $where[] = ['user_name', 'like', '%' . $userName . '%'];
        }

        $couponModel = new CouponReceiveLog();
        $list = $couponModel->with('coupon')->where($where)->order('id desc')->paginate($limit)->each(function ($item) {
            $item->status_txt = $this->receiveCouponStatus[$item->status];
        });

        return dataReturn(0, 'success', $list);
    }
}