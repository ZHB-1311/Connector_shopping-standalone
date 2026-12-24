<?php
// +----------------------------------------------------------------------
// | 商城公告（前台接口）
// | 列表公开；详情需登录（前台页面同样要求登录后进入）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\AnnouncementService;

class WebAnnouncement extends WebBase
{
    /**
     * 公告列表（公开）
     */
    public function index()
    {
        return json(AnnouncementService::publicList(input('param.')));
    }

    /**
     * 公告详情（需登录）
     */
    public function detail()
    {
        $this->needLogin401();

        return json(AnnouncementService::publicDetail(intval($this->param('id', 0))));
    }
}
