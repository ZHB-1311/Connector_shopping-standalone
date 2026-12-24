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
namespace app\admin\controller\user;

use app\admin\service\MessageService;
use think\App;
use think\facade\Request;
use think\Response;

class Message extends Base
{
    protected $service;

    // 必须调用父类构造：app\BaseController::__construct 里会触发 initialize()，
    // 而 initialize() 才执行 checkAuth() 鉴权。原先没调用 parent 导致整个消息模块
    // 后台接口完全不鉴权（任意人可匿名读取全部用户消息）。
    public function __construct(App $app, MessageService $service)
    {
        parent::__construct($app);
        $this->service = $service;
    }

    /**
     * 获取消息列表（前台 useCrudPage 的 listUrl 是 /admin/message/index，
     * 必须叫 index 才能被默认路由命中；原先叫 list() 导致列表接口 404）
     * @return Response
     */
    public function index()
    {
        $params = Request::only(['title', 'message_type', 'page', 'limit']);
        $result = $this->service->getMessageList($params);
        return json($result);
    }

    /**
     * 获取消息详情
     * @param int $id
     * @return Response
     */
    public function detail($id)
    {
        $result = $this->service->getMessageDetail($id);
        return json($result);
    }

    /**
     * 发送消息
     * @return Response
     */
    public function send()
    {
        $data = Request::only(['title', 'content', 'message_type', 'user_id', 'priority', 'expire_time']);
        $result = $this->service->sendMessage($data);
        return json($result);
    }

    /**
     * 编辑消息
     * @return Response
     */
    public function edit()
    {
        $data = Request::only(['id', 'title', 'content', 'message_type', 'user_id', 'priority', 'expire_time']);
        $result = $this->service->editMessage($data);
        return json($result);
    }

    /**
     * 编辑消息
     * @return Response
     */
    public function add()
    {
        $data = Request::only(['title', 'content', 'message_type', 'user_id', 'priority', 'expire_time']);
        $result = $this->service->sendMessage($data);
        return json($result);
    }

    /**
     * 删除消息
     * @param int $id
     * @return Response
     */
    public function del($id)
    {
        $result = $this->service->deleteMessage($id);
        return json($result);
    }

    /**
     * 获取编辑信息
     * @param int $id
     * @return Response
     */
    public function getEditInfo($id)
    {
        $result = $this->service->getEditInfo($id);
        return json($result);
    }
}