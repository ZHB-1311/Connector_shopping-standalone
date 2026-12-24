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

use app\common\model\goods\GoodsEnsure;
use app\common\model\goods\GoodsEnsureRelation;
use think\facade\Db;

class GoodsEnsureService
{
    protected $ensureModel;

    public function __construct()
    {
        $this->ensureModel = new GoodsEnsure();
    }

    /**
     * 保障服务列表
     * @param array $param
     * @return array
     */
    public function getEnsureList(array $param): array
    {
        $where = [];
        if (!empty($param['title'])) {
            $where[] = ['title', 'like', '%' . $param['title'] . '%'];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }

        $list = $this->ensureModel->with(['sellerInfo'])->where($where)->paginate($param['limit']);
        return dataReturn(0, 'success', $list);
    }

    /**
     * 删除保障服务
     * @param int $id
     * @return array
     */
    public function delEnsure(int $id): array
    {
        Db::startTrans();
        try {

            // 关联已并入 sp_goods.ensure_ids：从各商品的数组里摘掉该保障
            $rows = Db::name('goods')
                ->whereRaw('? MEMBER OF (ensure_ids->\'$[*]\')', [$id])
                ->field('id,ensure_ids')->select()->toArray();
            foreach ($rows as $row) {
                $ids = json_decode((string) $row['ensure_ids'], true) ?: [];
                $ids = array_values(array_filter($ids, function ($v) use ($id) {
                    return (int) $v !== $id;
                }));
                Db::name('goods')->where('id', $row['id'])
                    ->update(['ensure_ids' => $ids ? json_encode($ids) : null]);
            }
            // 删除保障服务
            $this->ensureModel->where('id', $id)->delete();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-3, $e->getMessage());
        }

        return dataReturn(0, '删除成功');
    }
}