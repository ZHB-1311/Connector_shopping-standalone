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
namespace app\common\service;

use app\common\model\goods\Goods;
use app\common\model\system\Cart;
use think\db\exception\DbException;
use think\Model;

class CartService
{
    /**
     * 添加购物车
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function addCart(array $param, int $userId): array
    {
        try {
            $type = $param['type'];
            $goodsNum = $param['num'];



            $name = isset($param['name'])?$param['name']:'';
            $goodsModel = new Goods();
            $goodsInfo = $goodsModel->where('id', $param['goods_id'])->where('is_del', 2)->find();

            if($type == 1){

                if (!empty($goodsInfo)) {
                    $cfg = ClearanceService::config((int) $goodsInfo['id']);
                    // 清仓启用：暂停展示视为不存在；暂停销售/售罄拒绝加购
                    if (ClearanceService::isEnabled($cfg) && intval($cfg['is_show'] ?? 0) !== 1) {
                        return dataReturn(-1, "该商品不存在");
                    }
                    if (ClearanceService::isPresent($cfg)) {
                        if (intval($cfg['allow_purchase'] ?? 0) !== 1) {
                            return dataReturn(1003, "该清仓商品暂停销售");
                        }
                        if (intval($goodsInfo['stock']) <= 0) {
                            return dataReturn(1004, "该商品已售罄");
                        }
                    }
                }


                if (empty($goodsInfo)) {
                    return dataReturn(-1, "该商品不存在");
                }

                if ( $goodsNum < $goodsInfo['moq']) {
                    return dataReturn(-1, "购买数量不可小于起订量！");
                }

                if ($goodsNum > $goodsInfo['stock']) {

                    return dataReturn(-1, "您要购买的数量大于该商品的库存数量，请重新选择！");
                }
            }
            // 取价：与前台详情同一套规则（梯度为空/整列 0 时按「历史最高价优先」算法补出；
            // 命中档没填价就往有价的档算）；pin 位按其自身梯度，该 pin 一档没填则退回商品自身梯度
            $price = goodsLadderPrice($goodsInfo, intval($goodsNum), (string)$name);
            if ($type == 1) {
                // 自营清仓：作为价格的最后一层（不改变梯度规则）
                $price = ClearanceService::unitPrice(ClearanceService::config((int) $goodsInfo['id']), $price);
            }
            $sku = $goodsInfo['sku'];
            $title = $goodsInfo['name'];
            if ($name !== '') {
                $title = $goodsInfo['name'] . $name;
                $pinNo = pinNoByName($goodsInfo, (string)$name);
                if ($pinNo !== '') {
                    $sku = $pinNo;
                }
            }

            if($type == 2 ){
                // 信息单默认按商品 10+ 档单价取价，与商品详情展示的首档价格一致
                $price = goodsLadderPrice($goodsInfo, 10, '');
            }
            // 单价按前端 money() 同口径定到 2 位，保证阶梯价、落库价、显示价、金额计算全链路一致
            $price = price2($price);

            $cartModel = new Cart();
            // 多规格

            if ($type == 1) {
                // 查询购物车是否有相同的商品
                $hasGoods = $cartModel->findOne([
                    'user_id' => $userId,
                    'goods_id' => $param['goods_id'],
                    'type'=>$type,
                    'pin'=>$name
                ], 'id,goods_num,price')['data'];

                if (!empty($hasGoods)) {
                    $newNum = $hasGoods['goods_num'] + $param['num'];
                    $cartModel->updateById([
                        'goods_num' => $newNum,
                        'price' => $price,
                        'total_amount' => $price * $newNum,
                        'update_time' => now()
                    ], $hasGoods['id']);
                } else {
                    $param = [
                        'user_id' => $userId,
                        'goods_id' => $param['goods_id'],
                        'title' => $title,
                        'sku' =>$sku,
                        'images' => goods_display_img($goodsInfo['logoimg'] ?? '', $goodsInfo['slider_image']),
                        'original_price' => $goodsInfo['original_price'],
                        'price' => $price,
                        'goods_num' =>$goodsNum,
                        'total_amount' => $goodsNum * $price,
                        'rule_id' => 0,
                        'create_time' => now(),
                        'type'=>$type,
                        'pin'=>$name?$name:'',
                    ];
                    $res = $cartModel->insertOne($param);

                    if ($res['code'] != 0) {
                        return $res;
                    }
                }
            } else {
                // 信息单/样品单/采购单(2/3/4)：同一商品在三个单据各保留一条，
                // 重复加入只累加数量，避免出现重复行。
                $pin = $name ? $name : '';
                $existing = $cartModel->where([
                    'user_id' => $userId,
                    'goods_id' => $param['goods_id'],
                    'pin' => $pin,
                ])->whereIn('type', [2, 3, 4])->select()->toArray();
                $existMap = [];
                foreach ($existing as $e) {
                    $existMap[$e['type']] = $e;
                }
                $insertRows = [];
                foreach ([2, 3, 4] as $i) {
                    $numI = ($i == 2) ? 1 : $goodsNum;
                    if (isset($existMap[$i])) {
                        $row = $existMap[$i];
                        $newNum = $row['goods_num'] + $numI;
                        $cartModel->updateById([
                            'goods_num' => $newNum,
                            'price' => $price,
                            'total_amount' => $price * $newNum,
                            'update_time' => now(),
                        ], $row['id']);
                    } else {
                        $insertRows[] = [
                            'user_id' => $userId,
                            'goods_id' => $param['goods_id'],
                            'title' => $title,
                            'sku' => $sku,
                            'images' => goods_display_img($goodsInfo['logoimg'] ?? '', $goodsInfo['slider_image']),
                            'original_price' => $goodsInfo['original_price'],
                            'price' => $price,
                            'goods_num' => $numI,
                            'total_amount' => $numI * $price,
                            'rule_id' => 0,
                            'create_time' => now(),
                            'type' => $i,
                            'pin' => $pin,
                        ];
                    }
                }
                if (!empty($insertRows)) {
                    $res = $cartModel->insertAll($insertRows);
                }
            }


            $cartService = new CartService();
            // $cartNum = $cartService->getUserCartNumber(session('home_user_id'), $type)['data'];
            $uid =  session('home_user_id')?session('home_user_id'):$userId;
            $cartNum = $cartService->getUserCartNumber($uid, $type)['data'];

            //  $cartNum = $cartModel->where('user_id', $userId)->sum('goods_num');
            // 购物车合计按「四舍五入单价 × 数量」逐行累加，兼容历史未舍入的 total_amount
            $cartAmount = number_format($this->sumRoundedAmount($cartModel->where('user_id', $userId)->select()->toArray()), 2);


            // 触发加购统计
            if (hasInstalled('census')) {
                event('AddCartNum', [
                    'goods_id' => $param['goods_id'],
                    'goods_name' => $goodsInfo['name'],
                    'num' => $goodsNum
                ]);
            }
            if($type == 1){
                $cartlist = $cartModel->where([ 'user_id' => $userId,   'type'=>$type])->select();
            }else{
                $cartlist=[];
            }



            return  dataReturn(0, "加入成功", compact('cartNum', 'cartAmount','cartlist'));

        } catch (\Exception $e) {


            return dataReturn(-5, $e->getMessage());
        }
    }

    /**
     * @param int $limit
     * @param int $userId
     * @param  int $type
     * @return array
     */
    public function detail(int $limit, int $userId,int $type=0): array
    {

        try {

            $cartModel = new Cart();
            $cartList = $cartModel->where(['user_id'=> $userId,'type'=>$type])
                ->order('id desc')->paginate($limit);
            // 购物车按阶梯价权威重算单价与小计，让列表展示与商品详情价格梯度一致
            $data = $cartList->toArray();
            $data['data'] = $this->recalcType1Price($data['data'] ?? []);

            return dataReturn(0, "success", $data);
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }
    }

    /**
     * 删除购物车物品
     * @param int $id
     * @param int $userId
     * @return array
     */
    public function removeCartGoods(int $id, int $userId): array
    {
        $cartModel = new Cart();
        return $cartModel->delByWhere([
            'id' => $id,
            'user_id' => $userId
        ]);
    }

    /**
     * 购物车数量
     * @return array
     */
    public function getCartNum(): array
    {
        $userInfo = getJWT(getHeaderToken());


        if (empty($userInfo)) {
            return dataReturn(0, 'success', 0);
        }

        $num = (new Cart())->where('user_id', $userInfo['id'])->sum('goods_num');
        return dataReturn(0, 'success', $num);
    }

    /**
     * 购物车中的信息
     * @return array
     */
    public function getCartSimpleInfo(): array
    {
        $userInfo = getJWT(getHeaderToken());
        if (empty($userInfo)) {
            return dataReturn(0, 'success', 0);
        }

        $cartModel = new Cart();
        $rows = $cartModel->where('user_id', $userInfo['id'])->field('goods_id,pin,price,goods_num,type')->select()->toArray();
        $num = array_sum(array_column($rows, 'goods_num'));
        $totalAmount = $this->sumRoundedAmount($this->recalcType1Price($rows));

        return dataReturn(0, 'success', compact('num', 'totalAmount'));
    }

    /**
     * 获取购物车中的全部信息
     * @return array
     */
    public function getCartInfo(): array
    {
        $userInfo = getJWT(getHeaderToken());
        if (empty($userInfo)) {
            return dataReturn(0, 'success', 0);
        }

        $cartModel = new Cart();
        return $cartModel->getAllList(['user_id' => $userInfo['id']], 'id as cart_id,goods_id as id,price,goods_num as num,rule_id');
    }

    /**
     * 清空购物车
     * @param int $userId
     * @return array
     * @throws DbException
     */
    public function clearCart(int $userId): array
    {
        (new Cart())->where('user_id', $userId)->delete();
        return dataReturn(0, '删除成功');
    }

    /**
     * 购物车数量
     * @param int $userId
     * @return array
     */
    public function getUserCartNum(int $userId): array
    {
        $num = (new Cart())->where('user_id', $userId)->sum('goods_num');
        return dataReturn(0, 'success', $num);
    }
    /**
     * 购物车件数
     * @param int $userId
     * @return array
     */
    public function getUserCartNumber(int $userId,$type): array
    {
        $num = (new Cart())->where(['user_id'=> $userId ,'type'=>$type])->count();

        return dataReturn(0, 'success',   $num );
    }

    /**
     * 购物车金额
     * @param int $userId
     * @return array
     */
    public function getUserCartAmount(int $userId): array
    {
        $rows = (new Cart())->where(['user_id'=>$userId,'type'=>1])->field('goods_id,pin,price,goods_num,type')->select()->toArray();
        // 页头合计与列表同口径：按阶梯价权威重算后再累加
        $rows = $this->recalcType1Price($rows);
        return dataReturn(0, 'success', $this->sumRoundedAmount($rows));
    }

    /**
     * sumRoundedAmount：按「单价四舍五入到 2 位 × 数量」逐行累加，兼容历史未舍入的 total_amount
     */
    private function sumRoundedAmount(array $rows): float
    {
        $sum = 0.0;
        foreach ($rows as $r) {
            $sum += price2($r['price'] ?? 0) * intval($r['goods_num'] ?? 0);
        }
        return round($sum, 2);
    }

    /**
     * recalcType1Price：购物车(type=1)按「当前数量命中的阶梯价 + 清仓价」实时重算单价与小计，阶梯价是权威
     */
    private function recalcType1Price(array $rows): array
    {
        // 收集所有商品 id，批量查一次商品行，避免逐行查库
        $goodsIds = array_values(array_unique(array_map(function ($r) {
            return intval($r['goods_id'] ?? 0);
        }, $rows)));
        $goodsMap = [];
        if ($goodsIds) {
            foreach ((new Goods())->whereIn('id', $goodsIds)->select() as $g) {
                $goodsMap[intval($g['id'])] = $g->toArray();
            }
        }
        foreach ($rows as &$row) {
            // 只重算购物车(type=1)，信息单/样品单/采购单维持手填价
            if (intval($row['type'] ?? 1) !== 1) {
                continue;
            }
            $gid = intval($row['goods_id'] ?? 0);
            if (empty($goodsMap[$gid])) {
                continue;
            }
            // 按当前数量与 pin 位取阶梯价（含清仓价）
            $price = goodsLadderPrice($goodsMap[$gid], intval($row['goods_num'] ?? 0), (string)($row['pin'] ?? ''));
            $price = \app\common\service\ClearanceService::unitPrice(\app\common\service\ClearanceService::config($gid), $price);
            $price = price2($price);
            // 面议(0)不覆盖已有落库价，避免误伤；正数才以阶梯价为准
            if ($price > 0) {
                $row['price'] = $price;
                $row['total_amount'] = $price * intval($row['goods_num'] ?? 0);
            }
        }
        unset($row);
        return $rows;
    }

    /**
     * 改变商品数量
     * @param array $param
     * @return array
     */
    public function changeNum(array $param) : array
    {
        $cartModel = new Cart();
        $row = $cartModel->where(['id' => $param['id'], 'user_id' => $param['user_id']])->find();
        if (empty($row)) {
            return dataReturn(-1, '购物车商品不存在');
        }
        // 数量变化时按梯度（含 pin 位）重算单价与合计，保证购物车显示与结算口径一致
        if (intval($row['type']) === 1) {
            $goodsInfo = (new Goods())->field('price,listprice,highest_price,pin')->where('id', $row['goods_id'])->find();
            $price = goodsLadderPrice($goodsInfo ? $goodsInfo->toArray() : [], intval($param['num']), (string)($row['pin'] ?? ''));
            $price = ClearanceService::unitPrice(ClearanceService::config((int) $row['goods_id']), $price);
            $price = price2($price);
            return $cartModel->updateByWhere([
                'goods_num' => $param['num'],
                'price' => $price,
                'total_amount' => $param['num'] * $price,
            ], ['id' => $param['id'], 'user_id' => $param['user_id']]);
        }
        return $cartModel->updateByWhere([
            'goods_num' => $param['num']
        ], ['id' => $param['id'], 'user_id' => $param['user_id']]);
    }

    /**
     * updateInfoSheetItem：前台 2/3/4 单据行改单价/数量，小计按单价×数量同步重算
     */
    public function updateInfoSheetItem(array $param, int $userId): array
    {
        // 从参数取行ID并转整数
        $id = intval($param['id'] ?? 0);
        // 从参数取单价并转浮点
        $price = floatval($param['price'] ?? 0);
        // 从参数取数量并转整数
        $num = intval($param['num'] ?? 0);
        // 从参数取单据类型，只接受 2/3/4
        $type = intval($param['type'] ?? 2);
        // 非法类型按信息单处理，避免改到购物车
        $type = in_array($type, [2, 3, 4], true) ? $type : 2;
        // 单价不能为负，避免异常金额
        if ($price < 0) {
            // 直接返回错误
            return dataReturn(-1, '单价不能小于 0');
        }
        // 数量至少为 1，避免出现空行
        if ($num < 1) {
            // 直接返回错误
            return dataReturn(-1, '数量至少为 1');
        }
        // 只改当前用户指定单据类型的行
        $where = ['id' => $id, 'user_id' => $userId, 'type' => $type];
        // 先确认这行存在，避免误更新
        $row = (new Cart())->where($where)->find();
        // 找不到就报错
        if (empty($row)) {
            // 直接返回错误
            return dataReturn(-1, '信息单商品不存在');
        }
        // 更新单价、数量、小计与更新时间
        return (new Cart())->updateByWhere([
            // 新单价
            'price' => $price,
            // 新数量
            'goods_num' => $num,
            // 小计按新单价×新数量重算
            'total_amount' => $price * $num,
            // 更新时间
            'update_time' => now()
        ], $where);
    }


    /**
     * @param int $limit
     * @param int $userId
     * @param  int $type
     * @return array
     */
    public function cartDetail(int $limit, int $userId,int $type): array
    {
        try {

            $cartModel = new Cart();
            $goodsModel = new Goods();
            $cartList = $cartModel->where(['user_id'=> $userId,'type'=>$type])
                ->order('id desc')->select()->toArray();

            foreach ($cartList as $k=>$v){


                $goodsInfo = $goodsModel->findOne(['id'=>$v['goods_id']],'listprice,sku,unit,attrs')['data'];
                $alist = json_decode($goodsInfo['attrs'] ?? '[]', true) ?: [];

                $cartList[$k]['listprice'] =  json_decode($goodsInfo['listprice'],true) ;
                $cartList[$k]['alist'] = $alist ;
                $cartList[$k]['sku']=$goodsInfo['sku'];
                $cartList[$k]['unit']=$goodsInfo['unit'];

            }

            return dataReturn(0, "success", $cartList);
        } catch (\Exception $e) {
            return dataReturn(-1, $e->getMessage());
        }
    }


    public function batchRemove($id, $userId): array
    {
        $cartModel = new Cart();
        if($id == 'all'){
            $wh[] = ['user_id','=',$userId];
            $wh[]=['type','in',[2,3,4]];
            return  $cartModel->delByWhere($wh);
        }else{
            return  $cartModel->delByIds($id);
        }



    }


    public function setNum(array $param, int $userId): array
    {

        $type=$param['type']??0;
        $num = $param['num']??0;
        $id = $param['id']??0;
        $cartModel = new Cart();
        $where[] = ['id','=',$id];
        $where[] = ['type','=',$type];
        $where[] = ['user_id','=',$userId];

        $goods = new Goods();
        $goods_id = $cartModel->where($where)->value('goods_id');
        // 改数量时按同一套梯度规则重算单价（pin 位按其自身梯度；梯度空/整列 0 按「最高价优先」补出）
        $cartPin = (string)($cartModel->where($where)->value('pin') ?? '');
        $goodsInfo = $goods->field('price,listprice,highest_price,pin')->where('id', $goods_id)->find();
        $price = goodsLadderPrice($goodsInfo ? $goodsInfo->toArray() : [], intval($num), $cartPin);
        $price = ClearanceService::unitPrice(ClearanceService::config((int) $goods_id), $price);

        $res =  $cartModel->where($where)->update(['goods_num'=>$num,'price'=>$price]);
        return  [];

    }

    public function setPrice(array $param, int $userId): array
    {
        $type=$param['type']??0;
        $price = $param['price']??0;
        $id = $param['id']??0;
        $cartModel = new Cart();
        $where[] = ['id','=',$id];
        $where[] = ['type','=',$type];
        $where[] = ['user_id','=',$userId];




        $res =  $cartModel->where($where)->update(['price'=>$price]);
        return  [];

    }





}