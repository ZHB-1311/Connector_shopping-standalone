<?php
// +----------------------------------------------------------------------
// | 站内消息（需登录）
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\MessageService;

class WebMessage extends WebBase
{
    protected $messageService;

    public function initialize()
    {
        parent::initialize();
        $this->messageService = new MessageService();
    }

    public function list()
    {
        $this->needLogin();
        $type = input('param.type', 'all');
        $keyword = input('param.keyword', '');
        return json($this->messageService->getUserMessages($this->uid, $type, $keyword));
    }

    public function detail()
    {
        $this->needLogin();
        $id = intval($this->param('id', 0));
        $message = $this->messageService->getMessageDetail($id, $this->uid);
        if (!$message) {
            return json(['code' => 0, 'msg' => '消息不存在', 'data' => null]);
        }
        return json(dataReturn(0, 'success', $message));
    }

    public function search()
    {
        $this->needLogin();
        $keyword = input('param.keyword', '');
        return json(dataReturn(0, 'success', $this->messageService->searchMessages($this->uid, $keyword)));
    }

    public function markRead()
    {
        $this->needLogin();
        $id = intval($this->param('id', 0));
        return json($this->messageService->markAsRead($id, $this->uid));
    }

    public function delete()
    {
        $this->needLogin();
        $id = intval($this->param('id', 0));
        return json($this->messageService->deleteMessage($id, $this->uid));
    }
}
