<?php
// +----------------------------------------------------------------------
// | 帮助中心前台接口（公开，仍需反爬 token）
// +----------------------------------------------------------------------

namespace app\api\controller;

use app\common\service\HelpService;

class Help extends WebBase
{
    // index：帮助中心入口，返回导航树与第一条内容 id
    public function index(HelpService $helpService)
    {
        return json($helpService->getIndex());
    }

    // detail：帮助内容详情，id 为 sp_help 主键
    public function detail(HelpService $helpService)
    {
        return json($helpService->getDetail((int)input('param.id')));
    }
}
