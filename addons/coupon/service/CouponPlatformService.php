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

use addons\coupon\model\CouponGoods;
use addons\coupon\model\CouponUseType;
use addons\coupon\validate\CouponValidate;
use app\common\model\marketing\Coupon;
use app\common\model\seller\SellerType;
use think\exception\ValidateException;

class CouponPlatformService
{
    public $couponType;
    public $couponStatus;
    protected $couponPlatformModel;

    public function __construct()
    {
        $this->couponPlatformModel = new Coupon();

        $coupon = config('coupon');
        $this->couponType = $coupon['couponType'];
        $this->couponStatus = $coupon['couponStatus'];
    }

    /**
     * 获取优惠券列表
     * @param array $param
     * @return array
     */
    public function getCouponList(array $param): array
    {
        // 前端列表可能只传 page/limit：统一给默认值，避免 PHP8 未定义下标被 TP 转成 500
        $limit = $param['limit'] ?? 10;
        $status = $param['status'] ?? '';
        $name = $param['name'] ?? '';

        $where[] = ['coupon_type', '=', 1];
        if (!empty($status)) {
            $where[] = ['status', '=', $status];
        }

        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }

        // 平台券恒为全场券(use_type=1)，无需预加载 typeInfo（且线上库无 sp_coupon_use_type 表）
        // 传 is_freight=1 时，优先用该条件精确筛选；前端传了就只查运费券
        if (isset($param['is_freight']) && $param['is_freight'] !== '') {
            $where[] = ['is_freight', '=', intval($param['is_freight'])];
        }
        $list = $this->couponPlatformModel->where($where)->order('id desc')->paginate($limit)->each(function ($item) {
            $item->type_txt = $this->couponType[$item->type] ?? '';
            $item->status_txt = $this->couponStatus[$item->status] ?? '';
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 把前端传来的起止时间统一成 [起,止] 数组。
     * 后台 axios 统一发 form-urlencoded，URLSearchParams 会把数组拍成 "起,止" 字符串，
     * 所以这里必须兼容字符串形态，否则校验会误判「没选时间」。
     */
    protected function normalizeDatetimeRange($range): array
    {
        // 已经是数组且有两项，去空格后返回
        if (is_array($range) && count($range) >= 2) {
            return [trim((string)$range[0]), trim((string)$range[1])];
        }
        // 逗号串形态：按第一个逗号切开（日期时间格式本身不含逗号）
        if (is_string($range) && strpos($range, ',') !== false) {
            $parts = explode(',', $range, 2);
            return [trim($parts[0]), trim($parts[1])];
        }
        // 其它（空/单个值）视为未填
        return [];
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
            if (empty($param['amount']) || $param['amount'] <= 0) {
                return dataReturn(-2, '优惠券面额需要大于0');
            }
        } else {
            if (empty($param['discount']) || $param['discount'] <= 0 || $param['discount'] > 10) {
                return dataReturn(-3, '折扣需为 0<折≤10（如 9 表示 9 折）');
            }
            $param['discount'] = round($param['discount'] / 10, 2);
        }

        if ($param['is_limit_num'] == 1 && empty($param['total_num'])) {
            return dataReturn(-4, '发放数量要大于等于0');
        }

        if ($param['is_threshold'] == 1 && (!is_numeric($param['threshold_amount']) || $param['threshold_amount'] < 0)) {
            return dataReturn(-5, '门槛金额要大于等于0');
        }

        if ($param['validity_type'] == 1) {
            $param['datetime_range'] = $this->normalizeDatetimeRange($param['datetime_range'] ?? '');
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

        if ($param['use_type'] == 2 && empty($param['seller_type'])) {
            return dataReturn(-8, '店铺类型不能为空');
        }

        $sellerType = $param['seller_type'];
        $param['coupon_type'] = 1;
        $param['use_type'] = 1;
        $param['is_limit_num'] = $param['is_limit_num'] ?? 2;
        $param['is_threshold'] = $param['is_threshold'] ?? 2;
        // 运费券字段规范化：运费券只能由平台承担
        $param['is_freight'] = intval($param['is_freight'] ?? 0) === 1 ? 1 : 0;
        if ($param['is_freight'] === 1) {
            $param['max_freight_discount'] = round((float)($param['max_freight_discount'] ?? 0), 2);
            $param['freight_carrier'] = trim((string)($param['freight_carrier'] ?? ''));
            $param['freight_max_num'] = max(1, intval($param['freight_max_num'] ?? 1));
            $param['share_percent'] = 0; // 运费券由平台承担
        }
        unset($param['seller_type'], $param['datetime_range']);

        $res = $this->couponPlatformModel->insertOne($param);
        if ($param['use_type'] == 2) {
            $typeArr = [];
            foreach ($sellerType as $v) {
                $typeArr[] = [
                    'coupon_id' => $res['data'],
                    'seller_type_id' => $v,
                    'create_time' => now()
                ];
            }

            (new CouponUseType())->insertAll($typeArr);
        }

        return $res;
    }

    /**
     * 作废优惠券
     * @param int $id
     * @return array
     */
    public function closeCoupon(int $id): array
    {
        return $this->couponPlatformModel->updateById([
            'status' => 2,
            'update_time' => now()
        ], $id);
    }

    /**
     * 删除平台优惠券（仅已作废 status=2 的券可删，物理删除并级联清理关联表）
     * @param int $id
     * @return array
     */
    public function deleteCoupon(int $id): array
    {
        // 先查券是否存在，不存在直接返回错误，避免误删
        $info = $this->couponPlatformModel->find($id);
        if (empty($info)) {
            return dataReturn(-1, '优惠券不存在');
        }
        // 只允许删除已作废的券，未作废的要先作废再删，降低误删风险
        if ($info['status'] != 2) {
            return dataReturn(-1, '只能删除已作废的优惠券');
        }
        // 级联删除关联表：平台券多为全场券，sp_coupon_goods / sp_coupon_use_type
        // 在线上库可能不存在或为空表，用 try/catch 包住，避免缺表抛 PDOException 导致整页 500
        try {
            (new CouponGoods())->where('coupon_id', $id)->delete();
        } catch (\Exception $e) {
            // 表不存在等情况忽略，不影响主表删除
        }
        try {
            (new CouponUseType())->where('coupon_id', $id)->delete();
        } catch (\Exception $e) {
            // 表不存在等情况忽略，不影响主表删除
        }
        // 物理删除主表行
        return $this->couponPlatformModel->delById($id);

    }

        /**
     * 平台券详情（编辑回显用，前端直接用列表行也可，这里提供独立接口更稳）
     */
    public function detail($id): array
    {
        $info = $this->couponPlatformModel->find($id);
        if (empty($info)) {
            return dataReturn(-1, '优惠券不存在');
        }
        return dataReturn(0, 'success', $info);
    }

    /**
     * 编辑平台券：只允许改业务字段，禁止改 coupon_type/seller_id/received_num；
     * 已领完(status=4) 且调大总量时恢复为进行中(1)
     */
    public function editCoupon(array $param): array
    {
        $id = intval($param['id'] ?? 0);
        if ($id <= 0) {
            return dataReturn(-1, '缺少优惠券ID');
        }
        $info = $this->couponPlatformModel->find($id);
        if (empty($info)) {
            return dataReturn(-1, '优惠券不存在');
        }

        // 白名单：只允许这些键进入更新，杜绝改归属/领取计数
        $allow = ['name', 'type', 'amount', 'discount', 'max_discount_amount', 'max_receive_num',
            'is_limit_num', 'total_num', 'is_threshold', 'threshold_amount', 'validity_type',
            'datetime_range', 'receive_useful_day', 'share_percent', 'description', 'sort',
            'is_freight', 'max_freight_discount', 'freight_carrier', 'freight_max_num'];
        $data = [];
        foreach ($allow as $k) {
            if (isset($param[$k])) {
                $data[$k] = $param[$k];
            }
        }

        if (!empty($data['type']) && $data['type'] == 1) {
            if (empty($data['amount']) || $data['amount'] <= 0) {
                return dataReturn(-5, '满减券面额需大于0');
            }
        }
        if (!empty($data['type']) && $data['type'] == 2) {
            if (empty($data['discount']) || $data['discount'] <= 0 || $data['discount'] > 10) {
                return dataReturn(-2, '折扣需为 0<折≤10');
            }
            $data['discount'] = round($data['discount'] / 10, 2);
        }

        if (isset($data['validity_type'])) {
            if ($data['validity_type'] == 1) {
                $data['datetime_range'] = $this->normalizeDatetimeRange($data['datetime_range'] ?? '');
                if (empty($data['datetime_range'])) {
                    return dataReturn(-3, '请选择有效起止时间');
                }
                $data['start_time'] = $data['datetime_range'][0];
                $data['end_time'] = $data['datetime_range'][1];
                unset($data['datetime_range']);
            } else {
                if (empty($data['receive_useful_day'])) {
                    return dataReturn(-4, '请填写领后有效天数');
                }
                unset($data['datetime_range']);
            }
        }

        $data['use_type'] = 1; // 强制全场券
        if (isset($data['is_freight'])) {
            $data['is_freight'] = intval($data['is_freight']) === 1 ? 1 : 0;
            if ($data['is_freight'] === 1) {
                $data['share_percent'] = 0; // 运费券由平台承担
            }
        }
        $data['update_time'] = now();

        // 已领完且调大总量 → 恢复进行中
        if ($info['status'] == 4 && isset($data['total_num']) && $data['total_num'] > $info['received_num']) {
            $data['status'] = 1;
        }

        return $this->couponPlatformModel->updateById($data, $id);
    }


    /**
     * 获取商户类型
     * @return array
     */
    public function getSellerType(): array
    {
        return (new SellerType())->getAllList([], 'id,name');
    }
}