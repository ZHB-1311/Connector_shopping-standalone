<?php
// +----------------------------------------------------------------------
// | 帮助中心前台服务：导航树与详情数据（只返回启用中的内容）
// +----------------------------------------------------------------------

namespace app\common\service;

use app\common\model\system\Help;

class HelpService
{
    // getNavTree：取启用中的两级导航树，一级分类下挂子内容，供前台侧边栏渲染
    public function getNavTree(): array
    {
        // 只查前台需要的字段，避免把大段正文塞进导航数据
        $rows = Help::where('status', 1)
            ->field('id,pid,title,sort')
            ->order('sort desc, id asc')
            ->select()
            ->toArray();
        // 一级分类集合，key 为分类 id
        $groups = [];
        // 二级内容先按父级 id 分组暂存
        $children = [];
        foreach ($rows as $row) {
            // pid=0 是一级分类
            if ((int)$row['pid'] === 0) {
                // 统一给 children 空数组，模板可直接判断长度
                $row['children'] = [];
                $groups[$row['id']] = $row;
            } else {
                // 其余按父级 id 归组
                $children[(int)$row['pid']][] = $row;
            }
        }
        foreach ($children as $pid => $list) {
            // 只挂到存在且启用的一级分类下，父级被禁用时子项跟着不显示
            if (isset($groups[$pid])) {
                $groups[$pid]['children'] = $list;
            }
        }
        return array_values($groups);
    }

    // getIndex：帮助中心入口数据，返回导航树与第一条可展示的内容 id
    public function getIndex(): array
    {
        $nav = $this->getNavTree();
        // 默认没有可跳转内容
        $firstId = 0;
        foreach ($nav as $group) {
            // 有子项就取第一个子项，和侧边栏展示顺序一致
            if (!empty($group['children'])) {
                $firstId = (int)$group['children'][0]['id'];
                break;
            }
            // 没有子项的一级分类本身就是内容，直接取它
            $firstId = (int)$group['id'];
            break;
        }
        return dataReturn(0, 'success', [
            'nav' => $nav,
            'first_id' => $firstId,
        ]);
    }

    // getDetail：帮助详情，返回正文、所属分类、子项、导航树与上下篇
    public function getDetail(int $id): array
    {
        // 只允许访问启用中的内容
        $info = Help::where('id', $id)->where('status', 1)->find();
        if (!$info) {
            // 内容不存在时仍返回导航树，页面空态左侧仍可切换其它帮助内容
            return dataReturn(0, 'success', [
                'info' => null,
                'group' => null,
                'children' => [],
                'nav' => $this->getNavTree(),
                'prev' => null,
                'next' => null,
            ]);
        }
        $info = $info->toArray();
        $model = new Help();
        // 所属一级分类：子内容取 pid 对应分类，一级内容为空
        $group = null;
        if ((int)$info['pid'] > 0) {
            $group = $model->where('id', (int)$info['pid'])
                ->where('status', 1)
                ->field('id,title')
                ->find();
        }
        // 当前内容下的启用子项：一级分类被直接访问时用于自动跳第一个子项
        $children = $model->where('pid', $id)
            ->where('status', 1)
            ->field('id,title')
            ->order('sort desc, id asc')
            ->select()
            ->toArray();
        // 同级的启用内容，按前台展示顺序排，用来算上下篇
        $siblings = $model->where('pid', (int)$info['pid'])
            ->where('status', 1)
            ->field('id,title')
            ->order('sort desc, id asc')
            ->select()
            ->toArray();
        $prev = null;
        $next = null;
        foreach ($siblings as $i => $item) {
            if ((int)$item['id'] === $id) {
                // 前一个兄弟就是上一篇，没有则为 null
                $prev = $siblings[$i - 1] ?? null;
                // 后一个兄弟就是下一篇，没有则为 null
                $next = $siblings[$i + 1] ?? null;
                break;
            }
        }
        return dataReturn(0, 'success', [
            'info' => $info,
            'group' => $group,
            'children' => $children,
            'nav' => $this->getNavTree(),
            'prev' => $prev,
            'next' => $next,
        ]);
    }

    // getFooterHelp：取页脚帮助栏目（一级分类+子内容），与帮助中心共用 sp_help 数据
    public function getFooterHelp(): array
    {
        // 取启用中的一级分类，顺序与帮助中心侧边栏一致
        $groups = Help::where('pid', 0)
            ->where('status', 1)
            ->field('id,title')
            ->order('sort desc, id asc')
            ->select()
            ->toArray();
        $out = [];
        foreach ($groups as $group) {
            // 取分类下启用中的内容；name/title 字段名对齐页脚模板
            $list = Help::where('pid', (int)$group['id'])
                ->where('status', 1)
                ->field('id,title')
                ->order('sort desc, id asc')
                ->select()
                ->toArray();
            $out[] = [
                'id' => (int)$group['id'],
                'name' => $group['title'],
                'list' => $list,
            ];
        }
        return $out;
    }
}
