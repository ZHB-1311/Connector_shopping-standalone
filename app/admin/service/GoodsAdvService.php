<?php

namespace app\admin\service;

use app\common\model\system\WebsiteHot;
use think\facade\Db;

class GoodsAdvService
{
    protected $advModel;

    public function __construct()
    {
        $this->advModel = new WebsiteHot();
    }

    /**
     * 获取瀑布流广告列表
     * @param array $param
     * @return array
     */
    public function getList(array $param = []): array
    {
        $where = [];

        // 搜索条件
        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        if (!empty($param['cate_id'])) {
            $where[] = ['cate_id', '=', $param['cate_id']];
        }

        if (!empty($param['status']) || $param['status'] === '0') {
            $where[] = ['status', '=', $param['status']];
        }

        // 时间筛选条件
        if (!empty($param['start_time'])) {
            $where[] = ['create_time', '>=', $param['start_time']];
        }

        if (!empty($param['end_time'])) {
            $where[] = ['create_time', '<=', $param['end_time'] . ' 23:59:59'];
        }

        // 分页参数
        $page = $param['page'] ?? 1;
        $limit = $param['limit'] ?? 15;
        $offset = ($page - 1) * $limit;

        // 排序方式
        $orderField = $param['order_field'] ?? 'sort';
        $orderDirection = $param['order_direction'] ?? 'desc';

        // 获取总数
        $count = $this->advModel->where($where)->count();

        // 获取列表数据
        $list = $this->advModel
            ->where($where)
            ->order($orderField . ' ' . $orderDirection . ', id desc')
            ->limit($offset, $limit)
            ->select()
            ->toArray();

        // 检查广告是否在有效期内
        $currentTime = date('Y-m-d H:i:s');
        foreach ($list as &$item) {
            $item['is_valid'] = $this->checkAdValidity($item, $currentTime);
        }

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => $list,
            'total' => $count
        ];
    }

    /**
     * 检查广告是否在有效期内
     * @param array $adData
     * @param string $currentTime
     * @return bool
     */
    private function checkAdValidity(array $adData, string $currentTime): bool
    {
        // 如果广告未通过审核，直接返回false
        if ($adData['status'] != 1) {
            return false;
        }

        // 检查开始时间
        if (!empty($adData['ktime']) && $adData['ktime'] > $currentTime) {
            return false;
        }

        // 检查结束时间
        if (!empty($adData['dtime']) && $adData['dtime'] < $currentTime) {
            return false;
        }

        return true;
    }

    /**
     * 添加瀑布流广告
     * @param array $param
     * @return array
     */
    public function addGoodsCate(array $param): array
    {
        try {
            // 验证必填字段
            if (empty($param['name'])) {
                return dataReturn(-1, '广告标题不能为空');
            }

            if (empty($param['pic_url'])) {
                return dataReturn(-1, '广告图片不能为空');
            }

            // 验证时间逻辑：结束时间不能早于开始时间
            if (!empty($param['ktime']) && !empty($param['dtime'])) {
                if (strtotime($param['dtime']) < strtotime($param['ktime'])) {
                    return dataReturn(-1, '结束时间不能早于开始时间');
                }
            }

            // 准备数据
            $data = [
                'name' => $param['name'],
                'desction' => $param['desction'] ?? '',
                'size' => $param['size'] ?? 'size_portrait',
                'cate_id' => $param['cate_id'] ?? 1,
                'tag' => $param['tag'] ?? '',
                'target_url' => $param['target_url'] ?? '',
                'pic_url' => $param['pic_url'],
                'sort' => $param['sort'] ?? 0,
                'ktime' => !empty($param['ktime']) ? $param['ktime'] : null,
                'dtime' => !empty($param['dtime']) ? $param['dtime'] : null,
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s'),
                'status' => 0, // 默认待审核状态
                'statustxt' => '',
                'seller_id' => $param['seller_id'] ?? 0,
            ];

            // 保存数据
            $result = $this->advModel->insert($data);

            if ($result) {
                return dataReturn(0, '添加成功');
            }

            return dataReturn(-1, '添加失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '添加失败: ' . $e->getMessage());
        }
    }

    /**
     * 编辑瀑布流广告
     * @param array $param
     * @return array
     */
    public function editGoodsCate(array $param): array
    {
        try {
            // 验证必填字段
            if (empty($param['id'])) {
                return dataReturn(-1, '广告ID不能为空');
            }

            if (empty($param['name'])) {
                return dataReturn(-1, '广告标题不能为空');
            }

            // 验证时间逻辑：结束时间不能早于开始时间
            if (!empty($param['ktime']) && !empty($param['dtime'])) {
                if (strtotime($param['dtime']) < strtotime($param['ktime'])) {
                    return dataReturn(-1, '结束时间不能早于开始时间');
                }
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $param['id'])->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 准备更新数据
            $updateData = [
                'name' => $param['name'],
                'desction' => $param['desction'] ?? '',
                'size' => $param['size'] ?? 'size_portrait',
                'cate_id' => $param['cate_id'] ?? 1,
                'tag' => $param['tag'] ?? '',
                'target_url' => $param['target_url'] ?? '',
                'sort' => $param['sort'] ?? 0,
                'ktime' => !empty($param['ktime']) ? $param['ktime'] : null,
                'dtime' => !empty($param['dtime']) ? $param['dtime'] : null,
                'update_time' => date('Y-m-d H:i:s'),
                'seller_id' => $param['seller_id'] ?? 0,
            ];

            // 如果修改了图片，更新图片地址
            if (!empty($param['pic_url'])) {
                $updateData['pic_url'] = $param['pic_url'];
                // 如果修改了图片，需要重新审核
                if ($advInfo['status'] == 1) {
                    $updateData['status'] = 0;
                    $updateData['statustxt'] = '';
                }
            }

            // 更新数据
            $result = $this->advModel->where('id', $param['id'])->update($updateData);

            if ($result !== false) {
                return dataReturn(0, '编辑成功');
            }

            return dataReturn(-1, '编辑失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '编辑失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取编辑信息
     * @param array $param
     * @return array
     */
    public function getEditInfo(array $param = []): array
    {
        try {
            $id = $param['id'] ?? 0;

            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            // 获取广告信息
            $advInfo = $this->advModel->where('id', $id)->find();

            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            return dataReturn(0, 'success', $advInfo);

        } catch (\Exception $e) {
            return dataReturn(-1, '获取失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除瀑布流广告
     * @param int $id
     * @return array
     */
    public function delGoodsCate(int $id): array
    {
        try {
            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $id)->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 删除广告
            $result = $this->advModel->where('id', $id)->delete();

            if ($result) {
                return dataReturn(0, '删除成功');
            }

            return dataReturn(-1, '删除失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '删除失败: ' . $e->getMessage());
        }
    }

    /**
     * 审核通过广告
     */
    public function approveAdv(array $param): array
    {
        try {
            $id = $param['id'] ?? 0;
            $remark = $param['remark'] ?? '审核通过';

            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $id)->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 更新状态为已通过
            $updateData = [
                'status' => 1,
                'statustxt' => $remark,
                'update_time' => date('Y-m-d H:i:s')
            ];

            $result = $this->advModel->where('id', $id)->update($updateData);

            if ($result !== false) {
                return dataReturn(0, '审核通过成功');
            }

            return dataReturn(-1, '审核通过失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '审核失败: ' . $e->getMessage());
        }
    }

    /**
     * 审核拒绝广告
     */
    public function rejectAdv(array $param): array
    {
        try {
            $id = $param['id'] ?? 0;
            $remark = $param['remark'] ?? '';

            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            if (empty($remark)) {
                return dataReturn(-1, '拒绝原因不能为空');
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $id)->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 更新状态为已拒绝
            $updateData = [
                'status' => 2,
                'statustxt' => $remark,
                'update_time' => date('Y-m-d H:i:s')
            ];

            $result = $this->advModel->where('id', $id)->update($updateData);

            if ($result !== false) {
                return dataReturn(0, '已拒绝该广告');
            }

            return dataReturn(-1, '操作失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '操作失败: ' . $e->getMessage());
        }
    }

    /**
     * 批量操作
     */
    public function batchOperation(array $param): array
    {
        try {
            $ids = $param['ids'] ?? [];
            $action = $param['action'] ?? '';
            $remark = $param['remark'] ?? '';

            if (empty($ids)) {
                return dataReturn(-1, '请选择要操作的广告');
            }

            if (empty($action)) {
                return dataReturn(-1, '请选择操作类型');
            }

            // 批量审核通过
            if ($action == 'approve') {
                $updateData = [
                    'status' => 1,
                    'statustxt' => $remark ?: '批量审核通过',
                    'update_time' => date('Y-m-d H:i:s')
                ];

                $result = $this->advModel->whereIn('id', $ids)->update($updateData);

                if ($result !== false) {
                    return dataReturn(0, "已成功审核通过 {$result} 个广告");
                }
            }

            // 批量拒绝
            if ($action == 'reject') {
                if (empty($remark)) {
                    return dataReturn(-1, '批量拒绝时拒绝原因不能为空');
                }

                $updateData = [
                    'status' => 2,
                    'statustxt' => $remark,
                    'update_time' => date('Y-m-d H:i:s')
                ];

                $result = $this->advModel->whereIn('id', $ids)->update($updateData);

                if ($result !== false) {
                    return dataReturn(0, "已成功拒绝 {$result} 个广告");
                }
            }

            // 批量删除
            if ($action == 'delete') {
                $result = $this->advModel->whereIn('id', $ids)->delete();

                if ($result !== false) {
                    return dataReturn(0, "已成功删除 {$result} 个广告");
                }
            }

            return dataReturn(-1, '操作失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '操作失败: ' . $e->getMessage());
        }
    }


    /**
     * 更新排序
     * @param array $param
     * @return array
     */
    public function updateSort(array $param): array
    {
        try {
            $id = $param['id'] ?? 0;
            $sort = $param['sort'] ?? 0;

            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $id)->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 更新排序值
            $result = $this->advModel->where('id', $id)->update([
                'sort' => $sort,
                'update_time' => date('Y-m-d H:i:s')
            ]);

            if ($result !== false) {
                return dataReturn(0, '排序更新成功');
            }

            return dataReturn(-1, '排序更新失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新广告时间和排序
     * @param array $param
     * @return array
     */
    public function updateAdvTime(array $param): array
    {
        try {
            $id = $param['id'] ?? 0;

            if (empty($id)) {
                return dataReturn(-1, '广告ID不能为空');
            }

            // 验证时间逻辑：结束时间不能早于开始时间
            if (!empty($param['ktime']) && !empty($param['dtime'])) {
                if (strtotime($param['dtime']) < strtotime($param['ktime'])) {
                    return dataReturn(-1, '结束时间不能早于开始时间');
                }
            }

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $id)->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 准备更新数据
            $updateData = [
                'sort' => $param['sort'] ?? $advInfo['sort'],
                'update_time' => date('Y-m-d H:i:s'),
            ];

            // 更新开始时间
            if (isset($param['ktime'])) {
                $updateData['ktime'] = $param['ktime'] ?: null;
            }

            // 更新结束时间
            if (isset($param['dtime'])) {
                $updateData['dtime'] = $param['dtime'] ?: null;
            }

            // 更新数据
            $result = $this->advModel->where('id', $id)->update($updateData);

            if ($result !== false) {
                return dataReturn(0, '更新成功');
            }

            return dataReturn(-1, '更新失败');

        } catch (\Exception $e) {
            return dataReturn(-1, '更新失败: ' . $e->getMessage());
        }
    }
}