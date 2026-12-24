<?php


use app\index\controller\Base;
namespace app\index\controller\user;


use think\facade\Request;
use app\common\model\user\UserMessage;
use app\common\service\MessageService;

class Message extends Base
{
    protected $messageService;

    public function initialize()
    {
        parent::initialize();
        $this->messageService = new MessageService();
    }

    /**
     * 消息列表
     */


    /**
     * 获取消息详情
     */
    public function detail()
    {
        $id = input('id/d', 0);
        $message = $this->messageService->getMessageDetail($id, session('home_user_id'));

        if (!$message) {
            return json(['code' => 0, 'msg' => '消息不存在']);
        }

        return json(['code' => 1, 'msg' => 'success', 'data' => $message]);
    }

    /**
     * 搜索消息
     */
    public function search()
    {
        $keyword = input('keyword/s', '');
        $result = $this->messageService->searchMessages(session('home_user_id'), $keyword);

        return json(['code' => 1, 'msg' => 'success', 'data' => $result]);
    }

    /**
     * 标记为已读
     */
    public function markRead()
    {
        $id = input('id/d', 0);
        $result = $this->messageService->markAsRead($id, session('home_user_id'));

        return json($result);
    }

    /**
     * 删除消息
     */
    public function delete()
    {
        $id = input('id/d', 0);
        $result = $this->messageService->deleteMessage($id, session('home_user_id'));

        return json($result);
    }
}