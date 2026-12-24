<?php
// +----------------------------------------------------------------------
// | 行业期刊
// +----------------------------------------------------------------------
namespace app\api\controller;

use app\common\service\JournalService;

class WebJournal extends WebBase
{
    public function index(JournalService $journalService)
    {
        $cid = intval($this->param('cid', 0));
        return json($journalService->getJournalIndexList(intval($this->param('limit', 30)), $cid));
    }

    public function cate(JournalService $journalService)
    {
        $cid = intval($this->param('cid', 0));
        return json($journalService->getJournalList(intval($this->param('limit', 30)), $cid));
    }

    public function info(JournalService $journalService)
    {
        $id = intval($this->param('id', 0));
        $info = $journalService->getInfo($id, $this->param('ord', 'new'));
        return json(dataReturn(0, 'success', $info));
    }

    public function all(JournalService $journalService)
    {
        $info = $journalService->getAllInfo($this->param('ord', 'new'));
        return json(dataReturn(0, 'success', $info));
    }
}
