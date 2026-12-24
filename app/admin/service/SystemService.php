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
namespace app\admin\service;

use app\model\system\SysSetting;
use app\model\goods\Goods;

class SystemService
{
    /**
     * 保存配置
     * @param array $param
     * @return array
     */
    public function saveSystem(array $param): array
    {
        try {

            $sysSettingModel = new SysSetting();
            foreach ($param as $key => $vo) {
                // 水印开关（wm_image_open / wm_pdf_open）只认 1=开、2=关：
                // 任何保存入口传来的空值/布尔/非法值都不写库，避免把已有状态覆盖成空串
                // （空串会让 WatermarkService::switchOpen 读不出「关闭」，2026-11-16 踩过）
                // 优惠券列与日期筛选开关都只认 1=开、2=关，空值/非法值直接跳过不写库
                if ($key === 'wm_image_open' || $key === 'wm_pdf_open' || $key === 'coupon_col_show' || $key === 'cate_date_filter_open') {
                    $vo = self::normalizeSwitch($vo);
                    if ($vo === null) {
                        continue;
                    }
                }
                $sysSettingModel->where('key', $key)->update([
                    'value' => $vo
                ]);
            }

            // 全局默认价格基准变更时，联动重算所有商品 listprice
            if (isset($param['default_price_mode'])) {
                $goodsList = (new Goods())->field('id,price,highest_price')->select();
                foreach ($goodsList as $g) {
                    $lp = json_encode(dataPrice([
                        'price' => $g['price'],
                        'highest_price' => $g['highest_price']
                    ]), JSON_UNESCAPED_UNICODE);
                    (new Goods())->where('id', $g['id'])->update(['listprice' => $lp]);
                }
            }
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0);
    }

    /**
     * 水印开关取值归一：1=开启、2=关闭；空值/空串/非法值返回 null（调用方跳过，不写库）。
     * 兼容前端 el-switch 可能传来的布尔值（true=1 / false=2）。
     */
    private static function normalizeSwitch($val)
    {
        // 布尔：el-switch 若没绑 active-value 会直接给 true/false
        if (is_bool($val)) {
            return $val ? '1' : '2';
        }
        // 数组/对象等异常类型一律忽略
        if (!is_scalar($val)) {
            return null;
        }
        // 转成字符串后按数字判断：只有 2 才算关闭
        $s = trim((string) $val);
        // 空串 = 页面没带这个开关，保持库里原值
        if ($s === '') {
            return null;
        }
        // 明确传 2 才是关闭，其余（含 0、true、任意其它）一律开启
        return $s === '2' ? '2' : '1';
    }
}