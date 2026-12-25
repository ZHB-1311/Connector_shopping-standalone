<?php
// +----------------------------------------------------------------------
// | 商品运费配置校验
// | 保存商品时校验：freight 枚举、固定运费金额、全局配送区价格表是否已配置。
// +----------------------------------------------------------------------

namespace app\common\service;

use app\common\model\system\ShippingTemplates;

class FreightGoodsGuardService
{
    /**
     * check：校验商品提交的运费配置，返回 dataReturn 结构。
     * @param array $param      商品保存参数（含 freight/postage/shipping_tpl_id/weight/volume）
     * @param int   $sellerId   商品所属商户（0 = 平台，平台商品不校验商户归属）
     * @return array
     */
    public static function check(array $param, int $sellerId = 0): array
    {
        $freight = intval($param['freight'] ?? 2);
        if (!in_array($freight, [0, 1, 2], true)) {
            return dataReturn(-8, '运费设置不合法');
        }

        // 固定运费：必须填写且不为负
        if ($freight == 1) {
            $postage = trim((string)($param['postage'] ?? ''));
            if ($postage === '' || !is_numeric($postage)) {
                return dataReturn(-8, '请输入有效的邮费');
            }
            if ((float)$postage < 0) {
                return dataReturn(-8, '邮费不能为负数');
            }
        }

        if ($freight != 2) {
            return dataReturn(0, 'success');
        }

        // 模板运费：新版是一张全局「配送区 → 价格」表，不按商户/计费方式区分，只需确认已配置配送区
        $hasZone = (new ShippingTemplates())->where('regions', '<>', '')->find();
        if (empty($hasZone)) {
            return dataReturn(-8, '运费模板尚未配置配送区');
        }

        return dataReturn(0, 'success');
    }
}
