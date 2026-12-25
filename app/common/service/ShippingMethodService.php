<?php
// +----------------------------------------------------------------------
// | 配送方式（二期扩展点）
// | 一期只保留单一默认快递；这里提供配送方式列表与按方式计算运费的入口，
// | 不传 method_id 时走默认方式，不影响旧调用。后续接入独立配送方式表后
// | 只需替换 defaultMethods() / find() 的数据来源。
// +----------------------------------------------------------------------

namespace app\common\service;

class ShippingMethodService
{
    /**
     * defaultMethods：当前仅内置默认快递方式。
     */
    public static function defaultMethods(): array
    {
        return [[
            'id' => 1,
            'code' => 'default',
            'name' => '快递（默认）',
            'carrier' => '',
            'tpl_id' => 0,
            'surcharge' => 0,
            'status' => 1,
        ]];
    }

    /**
     * find：按 id 找配送方式；找不到返回默认方式。
     */
    public static function find(int $methodId): array
    {
        $methods = self::defaultMethods();
        foreach ($methods as $m) {
            if (intval($m['id']) === $methodId) {
                return $m;
            }
        }
        return $methods[0];
    }

    /**
     * getList：给定商户包裹参数，返回各配送方式的运费与是否可选。
     * 目前只有默认快递一种方式，运费与 FreightService 结果一致。
     * @param array $parcel    单个商户的包裹参数（FreightService::calcAll 的入参结构）
     * @param int   $addressId
     * @return array ['id','code','name','fee','available','reason']
     */
    public static function getList(array $parcel, int $addressId): array
    {
        $out = [];
        foreach (self::defaultMethods() as $m) {
            $res = (new FreightService())->calcAll([0 => $parcel], $addressId);
            $ok = $res['code'] == 0;
            $out[] = [
                'id' => $m['id'],
                'code' => $m['code'],
                'name' => $m['name'],
                'fee' => $ok ? ($res['data'][0]['postage_fee'] ?? 0) : 0,
                'available' => $ok,
                'reason' => $ok ? '' : ($res['msg'] ?? ''),
            ];
        }
        return $out;
    }
}
