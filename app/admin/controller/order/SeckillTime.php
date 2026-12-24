<?php
use app\admin\controller\Base;
namespace app\admin\controller\order;

use addons\seckill\service\SeckillTimeService;

class SeckillTime extends Base
{
    public function index()
    {
        $service = new SeckillTimeService();
        $res = $service->getList(input('param.'));
        return jsonReturn(0, 'success', $res);
    }

    public function add()
    {
        $param = input('post.');
        $param['create_time'] = now();
        $service = new SeckillTimeService();
        $res = $service->addTime($param);
        return json($res);
    }

    public function edit()
    {
        $param = input('post.');
        $param['update_time'] = now();
        $service = new SeckillTimeService();
        $res = $service->editTime($param);
        return json($res);
    }

    public function del()
    {
        $service = new SeckillTimeService();
        $res = $service->delTime(input('param.id'));
        return json($res);
    }
}
