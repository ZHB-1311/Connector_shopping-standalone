<?php
// +----------------------------------------------------------------------
// | 商城公告（后台管理接口）
// +----------------------------------------------------------------------
use app\admin\controller\Base;
namespace app\admin\controller\content;

use app\common\service\AnnouncementService;

class Announcement extends Base
{
    /**
     * 公告列表
     */
    public function index()
    {
        return json(AnnouncementService::adminList(input('param.')));
    }

    /**
     * 公告详情（编辑回填）
     */
    public function detail()
    {
        return json(AnnouncementService::adminDetail(intval(input('param.id', 0))));
    }

    /**
     * 新增并立即发布
     */
    public function add()
    {
        return json(AnnouncementService::create(input('post.')));
    }

    /**
     * 修改公告
     */
    public function edit()
    {
        return json(AnnouncementService::update(intval(input('post.id', 0)), input('post.')));
    }

    /**
     * 物理删除
     */
    public function del()
    {
        return json(AnnouncementService::delete(intval(input('param.id', input('post.id', 0)))));
    }

    /**
     * 置顶 / 取消置顶
     */
    public function top()
    {
        return json(AnnouncementService::setTop(
            intval(input('post.id', 0)),
            intval(input('post.is_top', 0))
        ));
    }
}
