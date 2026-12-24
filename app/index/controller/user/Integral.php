<?php


use app\index\controller\Base;
namespace app\index\controller\user;
use app\common\service\IntegralService;
use think\facade\View;


class Integral extends Base
{
    public function index(   IntegralService $int  ){

        $param =input('param.');
        $res = $int->getIntegral($param);
        $cid = input('param.cid')??0;
        $int = input('param.int')??0;
        $order = input('param.order')??'default';

        View::assign([
            'list'=>$res['data']['list'],
            'page'=>$res['data']['page'],
            'clist'=>$res['data']['clist'],
            'cid'=>$cid,
            'int'=>$int,
            'order'=>$order,
            'info'=>$res['data']['info'],
            'isq'=>$res['data']['isq'],
            ]);

        return View::fetch();

    }


    /**
     * 处理签到
     */
    public function sign( IntegralService $int )
    {

        return json($int->sign());
    }



    /**
     * 余额记录
     */
    public function integralindex( IntegralService $int)

    {
        $param = input('param.');
        $userInfo = getFrontUserInfo();
        $param['user_id'] = $userInfo['id'];


        return json($int->getIntegralList($param));
    }

    /**
     * 积分兑换
     */

    public function exchange(IntegralService $int){
        $param = input('param.');
        $userInfo = getFrontUserInfo();
        $param['user_id'] = $userInfo['id'];


        return json($int->exchange($param));
    }


}