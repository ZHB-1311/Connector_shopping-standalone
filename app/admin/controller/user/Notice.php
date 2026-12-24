<?php
// +----------------------------------------------------------------------
// | 平台后台「待办提醒」接口
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\user;

use app\admin\service\NoticeService;

class Notice extends Base
{
    /**
     * 待办提醒聚合数据（角标总数 + 分组明细）
     */
    public function index(NoticeService $service)
    {
        return json($service->getNotice());
    }
}
