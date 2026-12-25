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

use app\common\model\system\SetCity;
use app\common\model\system\ShippingTemplates;
use think\facade\Db;

class ShippingService
{
    /**
     * getList：返回配送区价格列表（城市名用逗号连接）+ 可选地区列表
     */
    public function getList(array $param = []): array
    {
        $rows = (new ShippingTemplates())->order('id asc')->select()->toArray();
        $cityMap = $this->cityMap();
        $list = [];
        $used = [];
        foreach ($rows as $row) {
            $regions = (string)($row['regions'] ?? '');
            foreach ($this->parseIds($regions) as $id) {
                $used[$id] = intval($row['id']);
            }
            $list[] = [
                'id' => intval($row['id']),
                'regions' => $regions,
                'price' => round((float)($row['price'] ?? 0), 2),
                'area_name' => $this->formatAreaName($regions, $cityMap),
            ];
        }
        return dataReturn(0, 'success', [
            'list' => $list,
            'total' => count($list),
            'areas' => $this->areaOptions($cityMap),
            'used' => $used,
        ]);
    }

    /**
     * getShippingInfo：返回单条配送区价格及其城市名称
     */
    public function getShippingInfo(int $id): array
    {
        $row = (new ShippingTemplates())->where('id', $id)->find();
        if (empty($row)) {
            return dataReturn(-1, '配送区不存在');
        }
        $data = $row->toArray();
        $data['area_name'] = $this->formatAreaName((string)($data['regions'] ?? ''), $this->cityMap());
        $data['price'] = round((float)($data['price'] ?? 0), 2);
        return dataReturn(0, 'success', $data);
    }

    /**
     * savePrices：批量保存各配送区价格；rows 为 [['id'=>1,'price'=>0], ...]
     */
    public function savePrices(array $param): array
    {
        $rows = $param['rows'] ?? [];
        if (is_string($rows)) {
            $rows = json_decode($rows, true);
        }
        if (!is_array($rows) || empty($rows)) {
            return dataReturn(-1, '没有需要保存的价格');
        }

        $updates = [];
        foreach ($rows as $r) {
            if (!is_array($r) || !isset($r['id']) || !isset($r['price']) || !is_numeric($r['price'])) {
                return dataReturn(-1, '价格参数不合法');
            }
            $price = round((float)$r['price'], 2);
            if ($price < 0) {
                return dataReturn(-1, '价格不能为负数');
            }
            $updates[intval($r['id'])] = $price;
        }

        $model = new ShippingTemplates();
        Db::startTrans();
        try {
            foreach ($updates as $id => $price) {
                $model->where('id', $id)->update(['price' => $price]);
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }
        return dataReturn(0, '保存成功');
    }

    /**
     * updateRow：编辑单条配送区的地区与价格；已存在于其它配送区的地区不允许重复配置
     */
    public function updateRow(array $param): array
    {
        $id = intval($param['id'] ?? 0);
        $model = new ShippingTemplates();
        $row = $model->where('id', $id)->find();
        if (empty($row)) {
            return dataReturn(-1, '配送区不存在');
        }

        $regions = $param['regions'] ?? '';
        if (is_array($regions)) {
            $ids = $this->parseIds(implode(',', $regions));
        } else {
            $ids = $this->parseIds((string)$regions);
        }
        if (empty($ids)) {
            return dataReturn(-1, '请至少选择一个地区');
        }
        $ids = array_values(array_unique($ids));

        $cityMap = $this->cityMap();
        foreach ($ids as $cid) {
            if (!isset($cityMap[$cid])) {
                return dataReturn(-1, '存在无效地区');
            }
        }
        $price = $param['price'] ?? 0;
        if (!is_numeric($price) || round((float)$price, 2) < 0) {
            return dataReturn(-1, '价格不能为负数');
        }

        // 反查其它行是否已占用所选地区，避免同一地区出现两条运费
        foreach ($model->where('id', '<>', $id)->select() as $other) {
            $conflict = array_intersect($ids, $this->parseIds((string)($other['regions'] ?? '')));
            if (!empty($conflict)) {
                return dataReturn(-2, '所选地区已存在运费配置');
            }
        }

        $model->where('id', $id)->update([
            'regions' => implode(',', $ids),
            'price' => round((float)$price, 2),
        ]);
        return dataReturn(0, '编辑成功');
    }

    /**
     * deleteRow：删除单条配送区价格配置
     */
    public function deleteRow(int $id): array
    {
        $model = new ShippingTemplates();
        if (empty($model->where('id', $id)->find())) {
            return dataReturn(-1, '配送区不存在');
        }
        $model->where('id', $id)->delete();
        return dataReturn(0, '删除成功');
    }

    /**
     * parseIds：把逗号分隔的字符串解析成去重后的正整数 id 列表
     */
    private function parseIds(string $regions): array
    {
        $ids = [];
        foreach (explode(',', $regions) as $part) {
            $v = intval(trim($part));
            if ($v > 0) {
                $ids[] = $v;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * cityMap：读取 sp_set_city，返回 id => [name, pid, level] 映射
     */
    private function cityMap(): array
    {
        $map = [];
        foreach ((new SetCity())->field('id,pid,name,level')->select() as $c) {
            $map[intval($c['id'])] = [
                'name' => (string)$c['name'],
                'pid' => intval($c['pid']),
                'level' => intval($c['level']),
            ];
        }
        return $map;
    }

    /**
     * areaOptions：生成编辑弹窗可选的省/市地区选项（只取 level 1、2）
     */
    private function areaOptions(array $cityMap): array
    {
        $options = [];
        foreach ($cityMap as $id => $info) {
            if ($info['level'] == 1) {
                $options[] = ['id' => $id, 'name' => $info['name'], 'label' => $info['name']];
            } elseif ($info['level'] == 2) {
                $pName = $cityMap[$info['pid']]['name'] ?? '';
                $options[] = ['id' => $id, 'name' => $info['name'], 'label' => $pName . ' / ' . $info['name']];
            }
        }
        return $options;
    }

    /**
     * formatAreaName：把逗号分隔的 sp_set_city id 直接渲染成 name 列表，用中文逗号连接
     */
    private function formatAreaName(string $regions, array $cityMap): string
    {
        $names = [];
        foreach ($this->parseIds($regions) as $id) {
            if (!empty($cityMap[$id]['name'])) {
                $names[] = $cityMap[$id]['name'];
            }
        }
        return implode('，', $names);
    }
}
