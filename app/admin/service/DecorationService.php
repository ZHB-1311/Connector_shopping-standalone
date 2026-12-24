<?php
// +----------------------------------------------------------------------
// | Logo墙管理服务：四块展示位(热门店铺/热门推荐/品牌专区/首页轮播)统一 CRUD
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\admin\validate\DecorationValidate;
use app\common\model\system\Decoration;
use think\exception\ValidateException;

class DecorationService
{
    /**
     * 列表：按 position 必选过滤；支持按名称模糊搜；按 sort desc 分页
     */
    public function getList(array $param): array
    {
        $limit    = (int) ($param['limit'] ?? 20);
        $position = (int) ($param['position'] ?? 0);
        $name     = $param['name'] ?? '';

        $where = [];
        if ($position > 0) {
            $where[] = ['position', '=', $position];
        }
        if ($name !== '') {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }
        // 「热门品牌/合作品牌」页签的类型筛选：0/缺省=全部，1=热门品牌 2=合作品牌
        $brandType = (int) ($param['brand_type'] ?? 0);
        if ($brandType > 0) {
            $where[] = ['brand_type', '=', $brandType];
        }

        $model = new Decoration();
        // 排序规则必须与前台 WebDecoration 完全一致（sort desc, id asc）：
        // 排序值并列时（如搬入的历史数据都是 0）后台和前台才显示同一顺序，
        // 否则运营在后台看到的次序会和前台正好相反
        $list  = $model->where($where)->order('sort desc, id asc')->paginate($limit);
        return dataReturn(0, 'success', $list);
    }

    /**
     * 新增一条装修块
     */
    public function addItem(array $param): array
    {
        try {
            validate(DecorationValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $data = $this->pick($param);
        // 新增不再让运营填排序值：自动排到当前展示位最后（sort 越大越靠前，取该位最小值再减一）
        $minSort = (new Decoration())->where('position', $data['position'])->min('sort');
        // 该位还没有数据时 min 返回 null，兜底从 0 开始，减一后仍严格排最后
        $data['sort'] = ($minSort === null ? 1 : (int) $minSort) - 1;
        $data['create_time'] = time();
        $data['update_time'] = time();
        return (new Decoration())->insertOne($data);
    }

    /**
     * 编辑一条装修块
     */
    public function editItem(array $param): array
    {
        try {
            validate(DecorationValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }
        if (empty($param['id'])) {
            return dataReturn(-1, '缺少主键');
        }

        $data = $this->pick($param);
        $data['update_time'] = time();
        return (new Decoration())->updateById($data, (int) $param['id']);
    }

    /**
     * 删除（软硬都行，这里是物理删，量小无妨）
     */
    public function delById($id): array
    {
        return (new Decoration())->delById((int) $id);
    }

    /**
     * 拖拽保存排序：传入 id 顺序数组，下标越小排越前（sort 越大越靠前）
     */
    public function saveSort(array $ids): array
    {
        $model = new Decoration();
        $n = count($ids);
        foreach ($ids as $i => $id) {
            // 越靠前的元素 sort 越大，保证“拖到前面=排前面”
            $model->where('id', (int) $id)->update(['sort' => $n - $i, 'update_time' => time()]);
        }
        return dataReturn(0, '排序已保存');
    }

    /**
     * 从入参抽取可写字段，过滤掉无关键
     */
    private function pick(array $param): array
    {
        // 品牌类型：1=热门品牌 2=合作品牌；非法值兜底为热门品牌，避免脏值进库
        $brandType = (int) ($param['brand_type'] ?? 1);
        if (!in_array($brandType, [1, 2], true)) {
            $brandType = 1;
        }
        return [
            'position'     => (int) ($param['position'] ?? 1),
            'sub_position' => (int) ($param['sub_position'] ?? 2),
            'brand_type'   => $brandType,
            'name'         => (string) ($param['name'] ?? ''),
            'pic_url'      => (string) ($param['pic_url'] ?? ''),
            'target_url'   => (string) ($param['target_url'] ?? ''),
            'sort'         => (int) ($param['sort'] ?? 0),
            'status'       => (int) ($param['status'] ?? 1),
        ];
    }
}
