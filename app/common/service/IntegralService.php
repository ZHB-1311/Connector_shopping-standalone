<?php


namespace app\common\service;
use app\common\model\marketing\IntegralActivity;
use app\common\model\marketing\IntegralSign;
use app\common\model\marketing\IntegralSignLog;
use app\common\model\user\UserIntegralLog;
use app\common\model\marketing\IntegralOrder;
use app\common\model\marketing\IntegralOrderExpress;
use app\common\model\user\UserAddress;
use app\common\model\user\User;
use think\facade\Db;
use think\Model;


class IntegralService
{
    public  function getIntegral($param){

        $userModel = new User()  ;
        $info = $userModel->findOne([
            'id' => session('home_user_id')
        ])['data'];

        $cid = $param['cid']??0;
        $limit = intval($param['limit'] ?? 30);
        $intv =   $param['int'] ??0;
        $order = $param['order']??'default';
        $int = new IntegralActivity();

        $where[] = ['is_show','=',1];
        if($cid>0){
            $where[] =  ['cate_id','=',$cid];
        }


        if($order){

           if( $order == 'default' ){
               $order = 'id desc';
           } else{
               $order = 'integral '.$order;
           }
        }else{
            $order = 'id desc';
        }





        switch (intval($intv)){
            case  1 :
                $where[] = ['integral','<=',50000];
                break;
            case 2 :

                $where[] = ['integral','>',50000];
                $where[] = ['integral','<=',100000];
                break;
            case 3 :
                $where[] = ['integral','>',100000];
                $where[] = ['integral','<=',2000000];
                break;
            case 4 :
                $where[] = ['integral','>',200000];
                break;
            default:
                $where[] = ['integral','>',0];


        }


        $list =  $int->where($where)->order($order)->paginate([
            'list_rows' => 20,
            'query'=>[
                'cid'=>$cid
            ]
        ]);

        $today = date('Y-m-d');
        $integralSignModel = new IntegralSign();
        $userInfo = getFrontUserInfo();
        $isq = 0;
        if(  isset($userInfo['id']) && $userInfo['id']>0){
            $signInfo = $integralSignModel->findOne(['user_id' => $userInfo['id']])['data'];

            if (isset( $signInfo) && $signInfo['last_sign_date'] == $today) {
                $isq = 1;
            }
        }


        $page = $list->render();
        $clist =  $this->getCate();



        return dataReturn(0, 'success', ['list'=>$list,'page'=>$page,'clist'=>$clist,'info'=>$info,'isq'=>$isq]);
    }



    /**
     * 处理签到
     * @return array
     */
    public function sign() : array
    {
        // 签到奖励数据
        $signReward = getConfByType('integral');
        // 关闭直接通知
        if ($signReward['sign_open'] == 2) {
            return dataReturn(-3, '暂未开启签到');
        }

        $userInfo = getUserInfoInPlugin();


        $today = date('Y-m-d');
        $days = 0;
        // 签到的数据
        $integralSignModel = new IntegralSign();
        $signInfo = $integralSignModel->findOne(['user_id' => $userInfo['id']])['data'];

        $noSignInfo = false;
        if (empty($signInfo)) {
            $signInfo['sign_start_date'] = '';
            $signInfo['sign_end_date'] = '';
            $noSignInfo = true;
        } else if ($signInfo['last_sign_date'] == $today) {
            return dataReturn(-4, '今日已签到');
        }

        // 开始签到
        Db::startTrans();
        try {

            // 到了重置周期
            if ($today > $signInfo['sign_end_date']) {

                if ($noSignInfo) {
                    $integralSignModel->insert([
                        'user_id' => $userInfo['id'],
                        'days' => 1,
                        'sign_start_date' => $today,
                        'sign_end_date' => date('Y-m-d', strtotime('+' . ($signReward['sign_day'] - 1) . ' days')),
                        'last_sign_date' => $today,
                        'has_sign_days' => json_encode([0]),
                        'create_time' => now()
                    ]);
                } else {
                    $integralSignModel->where('user_id', $userInfo['id'])
                        ->update([
                            'days' => 1,
                            'sign_start_date' => $today,
                            'sign_end_date' => date('Y-m-d', strtotime('+' . ($signReward['sign_day'] - 1) . ' days')),
                            'last_sign_date' => $today,
                            'has_sign_days' => json_encode([0]),
                            'update_time' => now()
                        ]);
                }

                $signInfo['sign_start_date'] = $today;
                $days = 1;
            } else {
                // 判断是否连续
                $yesterday = date('Y-m-d', strtotime('-1 day'));
                if ($signInfo['last_sign_date'] == $yesterday) {
                    $days = $signInfo['days'] + 1;
                }

                $hasSignDays = json_decode($signInfo['has_sign_days'], true);
                // 计算天数index
                $hasSignDays[] = (strtotime($today) - strtotime($signInfo['sign_start_date'])) / 86400;

                $integralSignModel->where('user_id', $userInfo['id'])
                    ->update([
                        'days' => $days,
                        'last_sign_date' => $today,
                        'has_sign_days' => json_encode($hasSignDays),
                        'update_time' => now()
                    ]);

            }

            $userModel = new User();
            $userInfo = $userModel->where('id', $userInfo['id'])->lock(true)->find();

            // 计算奖励
            $index = ceil((strtotime($today) - strtotime($signInfo['sign_start_date'])) / (60 * 60 * 24));
            $index = intval($index);
            $signDataTable = json_decode($signReward['sign_day_table'], true);
            $integral = isset($signDataTable[$index]) ? $signDataTable[$index]['value'] : 0;

            $integralSignLogModel = new IntegralSignLog();
            $integralSignLogModel->insert([
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => $integral,
                'type' => 1,
                'create_time' => now()
            ]);

            $continueIntegral = 0;
            // 计算连续签到的奖励
            $continuousReward = json_decode($signReward['continuous_reward'], true);
            foreach ($continuousReward as $vo) {
                if ($vo['day'] == $days) {
                    $continueIntegral = $vo['value'];
                }
            }

            if (!empty($continueIntegral)) {
                $integralSignLogModel->insert([
                    'user_id' => $userInfo['id'],
                    'username' => $userInfo['nickname'],
                    'integral' => $continueIntegral,
                    'type' => 2,
                    'create_time' => now()
                ]);
            }

            (new UserIntegralLog())->insert([
                'type' => 1,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => $integral + $continueIntegral,
                'remark' => '签到获取',
                'create_time' => now()
            ]);

            // 增加积分
            $userModel->where('id', $userInfo['id'])->inc('integral', $integral + $continueIntegral)->update();

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, '签到失败', $e->getMessage() . '|' . $e->getLine() . '|' . $e->getFile());
        }

        return dataReturn(0, '签到成功', [
            'integral' => $integral + $continueIntegral,
            'days' => $days
        ]);
    }


    public function getCate()
    {
        $base = getConfByType('base');
        $cate = $base['intcate'] ?? '';

        $lines = explode("\n", trim($cate));
        $result = [];

        foreach ($lines as $line) {
            $parts = explode(",", $line);
            if (count($parts) >= 2) {
                $id = (int)$parts[0];
                $name = trim($parts[1]);
                $result[] = ['value' => $id, 'label' => $name];
            }
        }

        return    $result ;
    }

    public function getIntegralList($param){
        $where[] = ['user_id', '=', $param['user_id']];
//        if (!empty($param['type'])) {
//            if ($param['type'] == 1) {
//                $where[] = ['type', '=', 1];
//            } else {
//                $where[] = ['type', 'in', [2, 3, 4]];
//            }
//        }

        $balanceLogModel = new UserIntegralLog();
        $list = $balanceLogModel->where($where)->order('id desc')->paginate(intval($param['limit'] ?? 10));

        return dataReturn(0, 'success', $list);
    }

    // getGoodsDetail：积分商品详情（仅 is_show=1 可见），供兑换页读取介绍/限购/库存
    public function getGoodsDetail(int $id): array
    {
        $info = (new IntegralActivity())->where(['id' => $id, 'is_show' => 1])->find();
        if (empty($info)) {
            return dataReturn(-1, '商品不存在或已下架');
        }

        return dataReturn(0, 'success', $info);
    }

    /**
     * 积分兑换
     */

    public function exchange($param){
        $param['num'] =1;
        if($param['user_id']<1){
            return dataReturn(-10, '请先登录！');
        }

        // 兑换开关：后台「积分设置」exchange_open=2 时拒绝兑换
        $integralConf = getConfByType('integral');
        if (($integralConf['exchange_open'] ?? 2) == 2) {
            return dataReturn(-10, '积分兑换暂未开启');
        }

        // 收货地址必须是本人的（防拿他人地址 id 兑换），且必须有效
        $addressInfo = (new UserAddress())->where('id', $param['aid'] ?? 0)
            ->where('user_id', $param['user_id'])->find();
        if (empty($addressInfo)) {
            return dataReturn(-10, '请选择收货地址');
        }

        Db::startTrans();
        try {
            $userModel = new User();
            $userInfo = $userModel->where('id', $param['user_id'])->lock(true)->find();
            if(!$userInfo){
                return dataReturn(-10, '该用户不存在');
            }


            $int =  $userInfo['integral'];  //积分余额

            $gint = new IntegralActivity();
            $jifen = $gint->where('id',$param['id'])->find();

            if(!$jifen){
                return dataReturn(-10, '该商品不存在');
            }

            $integralOrderModel = new IntegralOrder();
            // 购买数量限制

            if ($param['num'] > $jifen['once_buy_limit']) {
                return dataReturn(-10, '一次最多购买' . $jifen['once_buy_limit'] . '件');
            }
            //库存
            if ($jifen['stock'] < $param['num']) {
                return dataReturn(-10, '库存不足');
            }
            $jifenint = $jifen['integral'];  //产品需要的积分
            if( $int - $jifenint < 0){
                return dataReturn(-10, '现有积分不足已支付该商品');
            }


            $payOrderNo = makeOrderNo('P');
            $orderNo = makeOrderNo('I');

            $order = [
                'seller_id' =>0,
                'order_no' => $orderNo,
                'pay_order_no' => $payOrderNo,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'activity_id' => $jifen['id'],
                'activity_goods_id' => 0,
                'integral' =>$jifenint,
                'price' => 0,
                'num' => $param['num'],
                'pay_way' => '',
                'remark' =>'',
                'address_id' => $param['aid'],
                'address_info' => json_encode($addressInfo),
                'create_time' => now(),
                'pay_time'  => now(),
                'pay_status' => 2, // 已支付
                'status' => 3, // 待发货
            ];

            // 插入订单
            $orderid =  $integralOrderModel->insert($order,true);
            $xjifen = $int - $jifenint;   //剩余新积分
            //更新用户积分
            $userInfo->where('id', $param['user_id'])->update(['integral'=>$xjifen]);  // 更新新的积分
            //积分记录
            $ulog = new UserIntegralLog();
            $data = [
                'type' => 4,
                'user_id' => $userInfo['id'],
                'username' => $userInfo['nickname'],
                'integral' => 0 - $jifenint,
                'order_id' =>$orderid,
                'order_no' =>$orderNo,
                'remark' => '兑换商品消耗',
                'create_time' => now()
            ];
            $ulog->insert($data);
            //扣库存
            $gint->where('id',$param['id'])->dec('stock',$param['num'])->update();
            $gint->where('id',$param['id'])->inc('sales',$param['num'])->update();
            Db::commit();
            return dataReturn(0, '兑换成功');
        }catch (\Exception $e){
            Db::rollback();
            return dataReturn(-10, '兑换失败', $e->getMessage());
        }

    }


}