<?php
// +----------------------------------------------------------------------
// | 帮助中心后台服务：树形列表、新增、编辑、删除
// +----------------------------------------------------------------------

namespace app\admin\service;

use app\admin\validate\HelpValidate;
use app\common\model\system\Help;
use think\exception\ValidateException;

class HelpService
{
    // getTree：取帮助中心全部内容并组装成两级树；一级分类 pid=0，二级内容挂在 children 下
    public function getTree(): array
    {
        // 一次查出全部记录，按 sort 倒序、id 正序，与前台展示顺序保持一致
        $rows = Help::order('sort desc, id asc')->select()->toArray();
        // 先按 id 索引一级分类，方便后面挂子项
        $roots = [];
        // 暂存二级内容，等一级分类都就位后再挂上去
        $children = [];
        foreach ($rows as $row) {
            // pid=0 视为一级分类
            if ((int)$row['pid'] === 0) {
                // children 固定给空数组，前端表格树不会因缺字段报错
                $row['children'] = [];
                $roots[$row['id']] = $row;
            } else {
                // 其余先按父级 id 分组
                $children[(int)$row['pid']][] = $row;
            }
        }
        foreach ($children as $pid => $list) {
            // 父级存在就挂到 children，不存在（脏数据）就补到顶层，避免后台看不到
            if (isset($roots[$pid])) {
                $roots[$pid]['children'] = $list;
            } else {
                foreach ($list as $item) {
                    $item['children'] = [];
                    $roots[$item['id']] = $item;
                }
            }
        }
        return dataReturn(0, 'success', array_values($roots));
    }

    // addHelp：后台新增帮助内容；校验标题、父级层级与同级重名，写入创建/更新时间
    public function addHelp(array $param): array
    {
        // 先做基础字段校验
        try {
            validate(HelpValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }
        // 统一整理成入库字段，避免前端多传字段写进表
        $data = $this->buildData($param);
        // 检查父级是否存在且只能挂一级分类（限制两级结构）
        $check = $this->checkParent((int)$data['pid'], 0);
        if ($check !== null) {
            return $check;
        }
        // 同级下不允许重名，避免侧边栏出现两个同名入口
        $has = (new Help())->checkUnique([
            'pid' => $data['pid'],
            'title' => $data['title'],
        ])['data'];
        if (!empty($has)) {
            return dataReturn(-2, '同级下已存在同名内容');
        }
        // 写入时间戳，格式与 sp_article 保持一致
        $data['create_time'] = now();
        $data['update_time'] = now();
        return (new Help())->insertOne($data);
    }

    // editHelp：后台编辑帮助内容；校验存在性、父级层级、不能把有子项的分类挂到别人下面
    public function editHelp(array $param): array
    {
        try {
            validate(HelpValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }
        // 取要编辑的记录 id，非法值直接拒绝
        $id = (int)($param['id'] ?? 0);
        if ($id <= 0) {
            return dataReturn(-1, '参数错误');
        }
        $model = new Help();
        // 原记录必须存在
        $old = $model->where('id', $id)->find();
        if (!$old) {
            return dataReturn(-1, '内容不存在');
        }
        $data = $this->buildData($param);
        // 不能把自己设成自己的父级
        if ((int)$data['pid'] === $id) {
            return dataReturn(-1, '上级分类不能选择自己');
        }
        // 校验父级层级
        $check = $this->checkParent((int)$data['pid'], $id);
        if ($check !== null) {
            return $check;
        }
        // 已有子项的一级分类不能再挂到其它分类下，否则会出现三级
        if ((int)$data['pid'] > 0 && $model->where('pid', $id)->count() > 0) {
            return dataReturn(-1, '该分类下还有内容，不能移到其它分类下');
        }
        // 同级下不允许重名（排除自己）
        $has = $model->checkUnique([
            'pid' => $data['pid'],
            'title' => $data['title'],
        ], $id)['data'];
        if (!empty($has)) {
            return dataReturn(-2, '同级下已存在同名内容');
        }
        $data['update_time'] = now();
        return $model->updateById($data, $id);
    }

    // delHelp：后台删除帮助内容；有子项的分类禁止直接删除
    public function delHelp(int $id): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '参数错误');
        }
        $model = new Help();
        $row = $model->where('id', $id)->find();
        if (!$row) {
            return dataReturn(-1, '内容不存在');
        }
        // 先删子项会丢数据，这里直接拦住
        if ($model->where('pid', $id)->count() > 0) {
            return dataReturn(-1, '该分类下还有内容，请先删除下级内容');
        }
        return $model->delById($id);
    }

    // buildData：只保留允许入库的字段并统一类型，避免前端多传字段污染表
    private function buildData(array $param): array
    {
        return [
            // 上级分类 id，0 表示一级分类
            'pid' => max(0, (int)($param['pid'] ?? 0)),
            // 标题/分类名
            'title' => trim((string)($param['title'] ?? '')),
            // 正文 HTML，分类可留空
            'content' => (string)($param['content'] ?? ''),
            // 排序，越大越靠前
            'sort' => (int)($param['sort'] ?? 0),
            // 状态：1 启用、2 禁用
            'status' => (int)($param['status'] ?? 1),
        ];
    }

    // checkParent：校验上级分类是否合法；只允许 0（顶级）或存在的一级分类，返回 null 表示通过
    private function checkParent(int $pid, int $selfId): ?array
    {
        // 顶级不需要校验
        if ($pid === 0) {
            return null;
        }
        // 不能选自己
        if ($pid === $selfId) {
            return dataReturn(-1, '上级分类不能选择自己');
        }
        $parent = (new Help())->where('id', $pid)->find();
        // 父级必须存在
        if (!$parent) {
            return dataReturn(-1, '上级分类不存在');
        }
        // 只支持两级：父级本身必须是一级分类
        if ((int)$parent['pid'] !== 0) {
            return dataReturn(-1, '只支持两级结构，上级只能选择一级分类');
        }
        return null;
    }
}
