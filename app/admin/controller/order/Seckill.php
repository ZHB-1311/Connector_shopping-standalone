<?php
use app\admin\controller\Base;
namespace app\admin\controller\order;

use addons\seckill\service\SeckillService;

class Seckill extends Base
{
    public function index()
    {
        $service = new SeckillService();
        $res = $service->getList(input('param.'));
        return jsonReturn(0, 'success', $res);
    }

    public function add()
    {
        $service = new SeckillService();
        $res = $service->add(input('post.'));
        return json($res);
    }

    public function edit()
    {
        $service = new SeckillService();
        $res = $service->edit(input('post.'));
        return json($res);
    }

    public function del()
    {
        $service = new SeckillService();
        $res = $service->del(input('param.id'));
        return json($res);
    }
}
