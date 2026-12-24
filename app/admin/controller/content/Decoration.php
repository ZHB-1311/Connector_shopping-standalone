<?php
// +----------------------------------------------------------------------
// | 后台 Logo墙管理控制器：四块展示位统一增删改 + 拖拽排序保存
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\content;

use app\admin\service\DecorationService;
// 模型必须起别名：本控制器类名也叫 Decoration，直接 use 同名类会触发
// 「Cannot declare class app\admin\controller\Decoration because the name is already in use」
use app\common\model\system\Decoration as DecorationModel;

class Decoration extends Base
{
    /**
     * 列表（按 position 过滤）
     */
    public function index(DecorationService $service)
    {
        return json($service->getList(input('param.')));
    }

    /**
     * 新增
     */
    public function add(DecorationService $service)
    {
        if (request()->isPost()) {
            return json($service->addItem(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(DecorationService $service)
    {
        if (request()->isPost()) {
            return json($service->editItem(input('post.')));
        }
    }

    /**
     * 删除
     */
    public function del(DecorationModel $model)
    {
        // 先转 int 再判断：delById 形参是 int，缺 id 时 input 返回 null 会抛 TypeError→500
        $id = (int) input('param.id');
        if ($id <= 0) {
            return json(dataReturn(-1, '缺少主键'));
        }
        return json($model->delById($id));
    }

    /**
     * 拖拽排序保存：POST { ids: [id,...] }
     */
    public function saveSort(DecorationService $service)
    {
        if (request()->isPost()) {
            $ids = input('post.ids/a', []);
            return json($service->saveSort($ids));
        }
    }
}
