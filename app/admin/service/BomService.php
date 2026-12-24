<?php
// +----------------------------------------------------------------------
// | BOM 配单管理（后台）
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\common\model\system\BomTemp;
use app\common\model\system\BomTempList;

class BomService
{
    /**
     * BOM 上传记录列表
     */
    public function getList(array $param): array
    {
        $limit = intval($param['limit'] ?? 20);
        $where = [];
        if (!empty($param['keyword'])) {
            $kw = $param['keyword'];
            $where[] = ['name|bh', 'like', '%' . $kw . '%'];
        }

        $list = (new BomTemp())->where($where)->order('id desc')->paginate($limit);

        return dataReturn(0, 'success', [
            'list' => $list->items(),
            'total' => $list->total()
        ]);
    }

    /**
     * BOM 详情（含匹配明细）
     */
    public function detail($id): array
    {
        $info = (new BomTemp())->find($id);
        if (empty($info)) {
            return dataReturn(-1, '记录不存在');
        }

        $lines = (new BomTempList())->where('bomid', $info['bh'])->order('id asc')->select()->toArray();

        return dataReturn(0, 'success', [
            'info' => $info->toArray(),
            'lines' => $lines
        ]);
    }

    /**
     * 删除 BOM 记录
     */
    public function del($id): array
    {
        $info = (new BomTemp())->find($id);
        if (!empty($info)) {
            (new BomTempList())->where('bomid', $info['bh'])->delete();
            $info->delete();
        }
        return dataReturn(0, '删除成功');
    }
}
