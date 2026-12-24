<?php
// +----------------------------------------------------------------------
// | 信息单管理（后台，购物车 type != 1 的询价/信息单）
// +----------------------------------------------------------------------
namespace app\admin\service;

use app\common\model\system\Cart;

class CartService
{
    /**
     * 信息单列表
     */
    public function getList(array $param): array
    {
        $limit = intval($param['limit'] ?? 20);
        $where = [['type', 'in', [2, 3, 4]]];
        if (isset($param['type']) && in_array(intval($param['type']), [2, 3, 4])) {
            $where = [['type', '=', intval($param['type'])]];
        }
        if (!empty($param['keyword'])) {
            $where[] = ['title|sku', 'like', '%' . $param['keyword'] . '%'];
        }

        $list = (new Cart())->where($where)->order('id desc')->paginate($limit);

        return dataReturn(0, 'success', [
            'list' => $list->items(),
            'total' => $list->total()
        ]);
    }

    /**
     * 删除信息单
     */
    public function del($id): array
    {
        (new Cart())->where('id', $id)->where('type', 'in', [2, 3, 4])->delete();
        return dataReturn(0, '删除成功');
    }
}
