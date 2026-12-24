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

use app\merchant\controller\Base;
namespace app\merchant\controller\finance;


use app\merchant\service\JournalService;
use think\facade\View;

class Journal extends Base


{
    /**
     * 获取列表
     */
    public function index(JournalService $journalService)
    {
        $limit =isset($param['limit'])?$param['limit']:30;
        $list = $journalService->getJournalList($limit);

        return jsonReturn(0, 'success',  $list['data']  );
    }

    public function add(JournalService $journalService){
        if (request()->isPost()) {

            return json($journalService->addJournal(input('post.'), 'add'));
        }

        return jsonReturn(0, 'success', $journalService->getJournal());

    }

    /**
     * 编辑
     */
    public function edit(JournalService $journalService)
    {
        if (request()->isPost()) {

            return json($journalService->editJournal(input('post.'), 'edit'));
        }

        return json($journalService->getEditJournal(input('param.id')));
    }


    /**
     * 删除
     */
    public function del(JournalService $journalService)
    {
        return json($journalService->delJournal(input('param.id')));
    }





}
