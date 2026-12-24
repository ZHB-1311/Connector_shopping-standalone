<?php

use app\admin\controller\Base;
namespace app\admin\controller\goods;

use app\admin\service\QualityService;

class Quality extends Base
{


    /**
     * 商户入驻申请
     */
    public function index(QualityService $applyService)
    {
        return json($applyService->getApplyList(input('param.')));
    }

    /**
     * 商户审核
     */
    public function pass(QualityService $applyService)
    {
        return json($applyService->pass(input('post.')));
    }

    /**
     * 删除申请
     */
    public function delApply(QualityService $applyService)
    {
        return json($applyService->delApply(input('param.id')));
    }


}