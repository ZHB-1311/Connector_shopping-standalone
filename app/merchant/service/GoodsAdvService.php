<?php

namespace app\merchant\service;

use app\common\model\system\WebsiteHot;
use app\common\model\goods\Goods;
use think\facade\Db;

class GoodsAdvService
{
    protected $advModel;
    protected $sellerBase = [];

    public function __construct()
    {
        $this->advModel = new WebsiteHot();
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
    }

    /**
     * 获取瀑布流广告列表
     * @param array $param
     * @return array
     */
    public function getList(array $param = []): array
    {

        $where = [];

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];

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


        // 分页参数
        $page = $param['page'] ?? 1;
        $limit = $param['limit'] ?? 15;
        $offset = ($page - 1) * $limit;

        // 获取总数
        $count = $this->advModel->where($where)->count();

        // 获取列表数据
        $list = $this->advModel
            ->where($where)
            ->order('sort desc, id desc')
            ->limit($offset, $limit)
            ->select()
            ->toArray();

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => $list,
            'total' => $count
        ];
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

            // 准备数据
            $data = [
                'name' => $param['name'],
                'desction' => $param['desction'] ?? '',
                'size' => $param['size'] ?? 'size_portrait_3d8',
                'cate_id' => $param['cate_id'] ?? 1,
                'tag' => $param['tag'] ?? '',
                'target_url' => $param['target_url'] ?? '',
                'pic_url' => $param['pic_url'],
                'sort' => $param['sort'] ?? 0,
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s'),
                'status' => 0, // 默认待审核状态
                'statustxt' => '',
                'seller_id'=> $this->sellerBase['seller_id'],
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

            // 检查广告是否存在
            $advInfo = $this->advModel->where('id', $param['id'])->find();
            if (empty($advInfo)) {
                return dataReturn(-1, '广告不存在');
            }

            // 准备更新数据
            $updateData = [
                'name' => $param['name'],
                'desction' => $param['desction'] ?? '',
                'size' => $param['size'] ?? 'size_portrait_3d8',
                'cate_id' => $param['cate_id'] ?? 1,
                'tag' => $param['tag'] ?? '',
                'target_url' => $param['target_url'] ?? '',
                'sort' => $param['sort'] ?? 0,
                'update_time' => date('Y-m-d H:i:s')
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
            $id = input('param.id', 0);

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


}