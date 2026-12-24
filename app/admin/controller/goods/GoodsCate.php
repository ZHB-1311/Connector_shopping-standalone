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

use app\admin\controller\Base;
namespace app\admin\controller\goods;

use app\admin\service\GoodsCateService;
use app\common\model\goods\GoodsCate as GoodsCateModel;
use think\facade\Db;
class GoodsCate extends Base
{
    /**
     * 获取列表
     */
    public function index(GoodsCateModel $goodsCate)
    {
        // sort asc 与前台分类页（CateService 按 sort asc）及立创页面顺序一致；原 desc 会导致后台与前台顺序相反
        // limit 显式给足 5000：getAllList 默认只取 500 条，分类总数已超 500 时会把 id 较大的分类截断
        $list = $goodsCate->getAllList([], "*", "sort asc , id asc", 5000);
        return jsonReturn(0, 'success', makeTree($list['data']->toArray()));
    }

    /**
     * 添加
     */
    public function add(GoodsCateService $goodsCateService)
    {
        if (request()->isPost()) {

            return json($goodsCateService->addGoodsCate(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(GoodsCateService $goodsCateService, GoodsCateModel $goodsCateModel)
    {
        if (request()->isPost()) {

            return json($goodsCateService->editGoodsCate(input('post.')));
        }

        $pid = input('param.pid');
        $id = input('param.id');

        if (0 == $pid) {
            $pName = '顶级分类';
        } else {
            $pName = $goodsCateModel->getInfoById($pid)['data']['name'];
        }

        return jsonReturn(0, 'success', [
            'info' => $goodsCateModel->findOne([
                'id' => $id
            ])['data'],
            'pName' => $pName,
        ]);
    }

    /**
     * 删除
     */
    public function del(GoodsCateService $goodsCateService)
    {
        return json($goodsCateService->delGoodsCate(input('param.id')));
    }


    /**
     * 海报
     */
    public function haibao(GoodsCateService $goodsCateService){

        $pid = input('param.id');


        return json($goodsCateService->getGoodsCate($pid));



    }

    public function updateNum(GoodsCateService $goodsCateService){
        return json($goodsCateService->updateNum());
    }

    public function cateSortUpdate(GoodsCateService $goodsCateService){
        return json($goodsCateService->sortUpdate(input('post.')));
    }


    /**
     * 批量更新分类排序
     */
    public function batchSortUpdate()
    {
        $sortData = $this->request->post('sort_data', []);

        if (empty($sortData)) {
            return json(['code' => 1, 'msg' => '排序数据不能为空']);
        }

        try {
            Db::startTrans();

            foreach ($sortData as $item) {
                if (!isset($item['id']) || !isset($item['sort'])) {
                    continue;
                }

                $id = intval($item['id']);
                $sort = intval($item['sort']);
                $pid = isset($item['pid']) ? intval($item['pid']) : 0;

                // 更新排序和父级ID（确保父子关系不变）
                GoodsCateModel::where('id', $id)
                    ->update([
                        'sort' => $sort,
                        'pid' => $pid, // 保持原有的父子关系
                        'update_time' => time()
                    ]);
            }

            Db::commit();
            bumpCateCache();
            return json(['code' => 0, 'msg' => '排序更新成功']);

        } catch (\Exception $e) {
            Db::rollback();
            return json(['code' => 1, 'msg' => '排序更新失败：' . $e->getMessage()]);
        }
    }

}
