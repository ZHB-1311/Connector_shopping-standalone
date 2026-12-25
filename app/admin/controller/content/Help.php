<?php
// +----------------------------------------------------------------------
// | 帮助中心后台控制器：列表树、新增、编辑、删除
// +----------------------------------------------------------------------

use app\admin\controller\Base;
namespace app\admin\controller\content;

use app\admin\service\HelpService;

class Help extends Base
{
    // index：返回帮助中心两级树，供后台表格树展示
    public function index(HelpService $helpService)
    {
        return json($helpService->getTree());
    }

    // add：新增一级分类或二级内容
    public function add(HelpService $helpService)
    {
        return json($helpService->addHelp(input('post.')));
    }

    // edit：编辑分类或内容
    public function edit(HelpService $helpService)
    {
        return json($helpService->editHelp(input('post.')));
    }

    // del：删除内容；有子项的分类由 service 拦截
    public function del(HelpService $helpService)
    {
        return json($helpService->delHelp((int)input('param.id')));
    }
}
