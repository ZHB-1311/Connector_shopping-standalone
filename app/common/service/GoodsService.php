<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +-----------------------------------------------------use app\common\model\goods\Goods;
//use app\common\model\goods\GoodsAttr;
//use app\common\model\goods\GoodsCate;
//use app\common\model\goods\GoodsContent;
//use app\common\model\goods\GoodsEnsureRelation;
//use app\common\model\goods\GoodsRule;
//use app\common\model\goods\GoodsRuleExtend;-----------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai  <1902822973@qq.com>
// +----------------------------------------------------------------------
namespace app\common\service;


use app\common\model\goods\GoodsBrands;
use app\common\model\order\OrderComment;
use app\common\model\seller\Seller;
use app\common\model\user\UserCollection;
use app\common\model\system\Purchase;
use app\common\model\system\Supply;
use app\common\model\system\Down;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;
use app\common\service\UserService;
use addons\coupon\service\CouponService;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Log;
use think\Model;
use app\common\model\goods\GoodsRuleTpl;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleValue;
use app\common\model\goods\GoodsRuleValues;
use app\common\model\goods\GoodsEnsure;
use think\facade\Db;

class GoodsService
{
    /**
     * 获取商品页详情信息
     * @param int $goodsId
     * @return array
     */
    public function getGoodsDetail(int $goodsId): array
    {
        try {
            $goodsModel = new Goods();
            $goodsDetail = $goodsModel->findOne([
                'id' => $goodsId,
                'is_show' => 1,
                'is_del' => 2
            ],'id,name,glm,cate_id,cate_pid')['data'];
            if (empty($goodsDetail)) {
                return dataReturn(-10, '商品不存在');
            }
            // 隐藏分类下的商品按不存在处理，堵住手动拼 URL 或快捷码直达
            if (!goodsVisibleInCate($goodsId)) {
                return dataReturn(-10, '商品不存在');
            }


            // 增加流量量


            $goodsModel->where(['id'=>$goodsId])->inc('views',1)->update();

            $ids=[];
            if($goodsDetail['glm']){
                $ids =  $this->hasGoodsId($goodsDetail['glm'],$goodsId);
            }


 



            // $goodinfo = [];
            // $goodinfo[0] = $this->getDetail($goodsId);



 

            if(count($ids) > 0 ){
                foreach ($ids as $k=>$id){
                    $goodinfo[$k] =   $this->getDetail($id['id']);
                }
               $countl = @count($goodinfo);
           }else{
                $goodinfo[0] = $this->getDetail($goodsId);
           }
            
        
            //推荐
            $cateId = (int) ($goodsDetail['cate_id'] ?? 0);   // 叶子分类
            $catePid = (int) ($goodsDetail['cate_pid'] ?? 0); // 一级分类
            
            
 
 


            $cate = new GoodsCate();

            if($catePid > 0){  //二级分类
                $cinfo[0] =  $cate->field('id,name')->where(['id'=>$catePid])->find();
                $cinfo[1] =  $cate->field('id,name')->where(['id'=>$cateId])->find();
                
                
                
                
                
            }else{
                $cinfo[0]=  $cate->field('id,name')->where(['id'=>$cateId])->find();
            }

 




            if ($cateId > 0) {
                $rec = $goodsModel->alias('goods')
                    ->whereRaw(cateMemberWhere($cateId, 'goods'))
                    ->where(['goods.is_recommend' => 1])
                    ->limit(10)
                    ->select();
            } else {
                $rec = [];
            }
            foreach ($rec as $key => $vo) {
                $rec[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            }


            $hotSale = $goodsModel->getLimitList(['is_del' => 2], 10, 'id,name,slider_image,logoimg,price,sales,sku,stock', 'sales desc')['data'];
            foreach ($hotSale as $key => $vo) {
                $hotSale[$key]['img'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
            }
            //采购
            $purchaselist = [];
            try {
                $purchase = new Purchase();
                $pwhere[] = ['cate_id','like',"%|".$cateId."|%"];
                $purchaselist = $purchase->field('id,title' )->where($pwhere)->limit(10)->select();
            } catch (\Throwable $e) {
                $purchaselist = [];
            }

            //供应
            $supply = new Supply();
            $swhere[] = ['cate_id','=', $cateId ];
            $supplylist = $supply->field('id,title')->where($swhere)->limit(10)->select();

            $cou = ['data' => []];
            try {
                $coupon =  new CouponService();
                $couay['coupon_type']=1;
                $cou =  $coupon->getCanReceiveList($couay,2);
            } catch (\Throwable $e) {
                $cou = ['data' => []];
            }



            // 是否安装了客服
            $hasChat = hasInstalled('chat');

            return  [
                'goodsDetail'=>$goodinfo,
                'goodsId'=>$goodsId,
                'hasChat'=>$hasChat,
                'countl'=>$countl,
                'rec'=>$rec,
                'hotSale'=>$hotSale,
                'purchaselist'=>$purchaselist,
                'supplylist'=>$supplylist,
                'cinfo'=>$cinfo,
                'coulist'=>$cou['data']
            ];


        } catch (Exception $e) {

            Log::error('PC试算失败:' . formatError($e));
            return dataReturn(-10, '系统错误');
        }
    }

    /**
     * 生成所有子集是否可选、库存状态 map
     * @param $goodsRuleExtend
     * @return array
     */
    protected function formatRule($goodsRuleExtend): array
    {
        $res = [];
        if (empty($goodsRuleExtend)) {
            return $res;
        }
        $goodsRuleExtend = $goodsRuleExtend->toArray();

        $allKeys = [];
        foreach ($goodsRuleExtend as $vo) {
            $allKeys[] = $vo['sku'];
        }

        foreach ($allKeys as $key => $vo) {
            $sku = $goodsRuleExtend[$key]['id'];
            // 获取keys的所有排列组合
            $allSets = $this->powerSet(explode('※', $vo));
            foreach ($allSets as $v) {
                $key = implode('※', $v);
                if (isset($res[$key])) {
                    $res[$key][] = $sku;
                } else {
                    $res[$key] = [$sku];
                }
            }
        }

        return $res;
    }

    /**
     * 取得集合的所有子集「幂集」(所有可能性)
     * @param $item
     * @return array[]
     */
    protected function powerSet($item): array
    {
        $ps = [[]];
        for ($i = 0; $i < count($item); $i++) {
            for ($j = 0, $len = count($ps); $j < $len; $j++) {
                $ps[] = array_merge($ps[$j], [$item[$i]]);
            }
        }

        return $ps;
    }

    /**
     * 移动端商品详情
     * @param int $goodsId
     * @return array
     */
    public function getMobileGoodsDetail(int $goodsId): array
    {
        try {
            $base =  getConfByType('base');
            // 清仓详情可见性（D-03）：暂停展示一律按不存在处理；生效配置对游客返回登录引导
            $clearanceCfg = ClearanceService::config($goodsId);
            if (ClearanceService::isEnabled($clearanceCfg) && intval($clearanceCfg['is_show'] ?? 0) !== 1) {
                return dataReturn(-10, '商品不存在');
            }
            if (ClearanceService::isPresent($clearanceCfg)) {
                $jwtUser = getJWT(getHeaderToken());
                $viewerUid = intval($jwtUser['id'] ?? 0);
                if ($viewerUid <= 0) {
                    $brief = (new Goods())->field('id,name,logoimg,slider_image')->where('id', $goodsId)->find();
                    $brief = $brief ? $brief->toArray() : [];
                    $img = goods_display_img($brief['logoimg'] ?? '', $brief['slider_image'] ?? '');
                    return dataReturn(401, '请登录后查看清仓商品', [
                        'id' => $goodsId,
                        'name' => $brief['name'] ?? '',
                        'logoimg' => $img,
                        'clearance_wall' => true,
                    ]);
                }
            }

            $goodsModel = new Goods();
            $goodsDetail = $goodsModel->findOne([
                'id' => $goodsId,
                'is_show' => 1,
                'is_del' => 2
            ], 'name,spec,price,sales,slider_image,stock,unit,views,original_price,type,seller_id')['data'];
            if (empty($goodsDetail)) {
                return dataReturn(-10, '商品不存在');
            }
            // 隐藏分类下的商品按不存在处理，堵住手动拼 URL 或快捷码直达
            if (!goodsVisibleInCate($goodsId)) {
                return dataReturn(-10, '商品不存在');
            }

            $goodsDetail =  $this->getDetail($goodsId);

            // 今日价格（库内原值，未乘 price1）：前台「商品信息修改」表单按它回显并原样回写；
            // 否则表单会把 ×price1 的展示价写回 sp_goods.price，每保存一次就再乘一次。
            // 清仓生效时 getDetail 已把 price 折后化，折前原值在 price_original。
            $goodsDetail['price_base'] = (string) ($goodsDetail['price_original'] ?? $goodsDetail['price']);

            $goodsDetail['price'] =  sprintf("%.2f",$goodsDetail['price']*$base['price1']);



            //  $goodsDetail['slider_image'] = json_decode($goodsDetail['slider_image'], true);

            // 商品属性：规格勾选为准，attrs 补额外参数，「包装/方式」由 bzdw 派生、「品牌」由供应商派生
            $goodsAttr = goodsAttrRows(
                [(int) $goodsDetail['id']],
                [(int) $goodsDetail['id'] => json_decode($goodsDetail['attrs'] ?? '[]', true) ?: []],
                true,
                true
            )[(int) $goodsDetail['id']] ?? [];

            // 商品详情（已并入 sp_goods.content）
            $goodsContent = [
                'id' => 0,
                'seller_id' => $goodsDetail['seller_id'] ?? 0,
                'goods_id' => $goodsId,
                'content' => $goodsDetail['content'] ?? ''
            ];

            // 商品规格（原 sp_goods_rule 全表为空壳，已删除）
            $goodsRule = [];

//            if (!empty($goodsRule)) {
//                $goodsRule = $goodsRule->toArray();
//                $goodsRule['rule'] = array_values(json_decode($goodsRule['rule'], true));
//            }

            // 规格的具体数据

            // 增加流量量
            $goodsModel->updateById([
                'views' => $goodsDetail['views'] + 1
            ], $goodsId);

            // 触发census插件统计
            if (hasInstalled('census')) {
                if (!empty(getUserInfo())) {
                    event('GoodsVisit', [
                        'goods_id' => $goodsId,
                        'goods_name' => $goodsDetail['name'],
                        'ip' => request()->ip(),
                        'userInfo' => getUserInfo(),
                        'user_agent' => request()->header()['user-agent']
                    ]);
                }
            }

            // 查询评价
            $comments = [];
            try {
                $OrderCommentsModel = new OrderComment();
                $comments = $OrderCommentsModel->field('count(*) as `t_total`,type')
                    ->where('goods_id', $goodsId)->group('type')->select()->toArray();
            } catch (\Throwable $e) {
                $comments = [];
            }

            $commentTotal = count($comments);
            $goodsAppraise = 0;
            foreach ($comments as $vo) {
                if ($vo['type'] <= 2) {
                    $goodsAppraise += 1;
                }
            }

            if ($commentTotal == 0) {
                $goodPercent = 100;
            } else {
                $goodPercent = ceil($goodsAppraise / $commentTotal) * 100;
            }

            // 我的收藏
            $favorite = false;
            $userInfo = getUserInfo();
            if (!empty($userInfo)) {
                $has = (new UserCollection())->findOne([
                    'goods_id' => $goodsId,
                    'user_id' => $userInfo['id']
                ], 'id')['data'];
                if (!empty($has)) {
                    $favorite = true;
                }
            }

            // 超级会员
            $vipPlugin = hasInstalled('vip');
            $svip = [
                'vip' => $vipPlugin, // 超级会员插件
                'hasVip' => 2, // 是否开通vip
                'hasVipPrice' => 2, // 设置了vip价格
                'vipPrice' => 0 // 超级会员价格
            ];

            if ($vipPlugin) {
                try {
                    $ruleId = 0;
                    if ($goodsDetail['spec'] == 2) {
                        $ruleId = $goodsRuleMap[0]['id'] ?? 0;
                    }
                    $res = event('VipGoodsDetail', [
                        'goods_id' => $goodsId,
                        'user_id' => $userInfo['id'] ?? 0,
                        'rule_id' => $ruleId
                    ])[0]['data'] ?? [];
                    $svip['hasVip'] = $res['hasVip'] ?? 2;
                    $svip['hasVipPrice'] = $res['hasVipPrice'] ?? 2;
                    $svip['vipPrice'] = $res['vipPrice'] ?? 0;
                    $svip['sku2Price'] = $res['sku2Price'] ?? 0;
                } catch (\Throwable $e) {
                    // vip 插件表已移除，忽略
                }
            }

            // 所属商户信息
            $sellerInfo = (new Seller())->field('id,name,shop_logo,desc_match,seller_service,express_service')
                ->where('id', $goodsDetail['seller_id'])->find();

            // 商品服务（关联已并入 sp_goods.ensure_ids，名称查 sp_goods_ensure）
            $ensure = [];
            $ensureIds = json_decode($goodsDetail['ensure_ids'] ?? '[]', true) ?: [];
            if (!empty($ensureIds)) {
                $ensureRows = (new GoodsEnsure())->whereIn('id', $ensureIds)
                    ->where('seller_id', $goodsDetail['seller_id'])->select()->toArray();
                foreach ($ensureRows as $ensureRow) {
                    $ensure[] = ['ensure_id' => (int) $ensureRow['id'], 'ensure' => $ensureRow];
                }
            }

            // 盖楼：同一盖楼码(glm)下的全部在售商品按楼层排序——楼层读时计算：id 降序即后添加的=1F、先添加的顺延
            // 前端据此渲染 1F..NF 楼层导航与楼层角标；只有 1 层时前端不展示楼层信息。
            $floorList = [];
            $floorDetails = [];
            $glm = trim((string)($goodsDetail['glm'] ?? ''));
            if ($glm !== '') {
                $floorRows = Db::query(
                    "SELECT g.id, g.name, g.sku, g.price
                     FROM sp_goods g
                     WHERE g.glm = :glm AND g.is_show = 1 AND g.is_del = 2
                     ORDER BY g.id DESC",
                    ['glm' => $glm]
                );
                foreach ($floorRows as $i => $row) {
                    $floorList[] = [
                        'id' => (int)$row['id'],
                        'name' => $row['name'],
                        'sku' => $row['sku'],
                        'price' => $row['price'],
                        'floor' => $i + 1,
                        'current' => ((int)$row['id'] === $goodsId) ? 1 : 0
                    ];
                }

                // 多楼层时，附带每层的完整详情，供前台像旧站一样把各楼层平铺在同一页展示
                if (count($floorList) > 1) {
                    foreach ($floorList as $f) {
                        try {
                            $fd = $this->getDetail((int)$f['id'], true);
                            $fd['price_base'] = (string) ($fd['price_original'] ?? $fd['price']);
                            $fd['price'] = sprintf("%.2f", $fd['price'] * $base['price1']);
                            $fd['floor'] = $f['floor'];
                            $floorDetails[] = $fd;
                        } catch (\Throwable $e) {
                            // 单层组装失败不影响整页
                        }
                    }
                }
            }

            return dataReturn(0, 'success', compact('goodsDetail', 'goodsAttr', 'goodsContent',
                'goodsRule',  'commentTotal', 'goodPercent', 'favorite', 'svip', 'sellerInfo', 'ensure', 'floorList', 'floorDetails'));
        } catch (Exception $e) {
            Log::error('mobile试算失败:' . formatError($e));
            return dataReturn(-10, '系统错误');
        }
    }
    /**
     * 获取商品的规格详情
     * @param string $sku
     * @param int $goodsId
     * @return array
     */
    public function getGoodsRuleDetail(string $sku, int $goodsId): array
    {
        // 规格已并入 sp_goods.skus（原 sp_goods_rule_extend 为空表，已删除）
        $skuInfo = null;
        $row = (new Goods())->findOne(['id' => $goodsId], 'skus')['data'];
        if (!empty($row)) {
            $skus = json_decode($row['skus'] ?? '[]', true) ?: [];
            foreach ($skus as $i => $item) {
                if ((string) ($item['sku'] ?? '') === $sku) {
                    $skuInfo = [
                        'id' => $item['id'] ?? $i,
                        'goods_id' => $goodsId,
                        'sku' => $item['sku'],
                        'stock' => $item['stock'] ?? 0,
                        'original_price' => $item['original_price'] ?? 0,
                        'price' => $item['price'] ?? 0,
                        'image' => $item['image'] ?? '',
                        'spu' => $item['spu'] ?? '',
                    ];
                    break;
                }
            }
        }

        if (!empty($skuInfo)) {
            $skuInfo['original_price'] = number_format((float) $skuInfo['original_price'], 2);
            $skuInfo['price'] = number_format((float) $skuInfo['price'], 2);
        }

        return dataReturn(0, 'success', $skuInfo);
    }

    /**
     * 获取商品评论
     * @param array $param
     * @return array
     */
    public function getComments(array $param): array
    {
        $limit = intval($param['limit'] ?? 10);
        $type = $param['type'];
        $goodsId = $param['goods_id'];

        $where = [];
        if (!empty($type)) {
            $where[] = ['type', '=', $type];
        }

        $list = [];
        $finalNum = [];
        try {
            $commentsModel = new OrderComment();
            $list = $commentsModel->where('goods_id', $goodsId)->where($where)->order('id desc')->paginate($limit)
                ->each(function ($item) {
                    $item->user_name = encryptName($item->user_name);
                    $item->sku = str_replace('※', ' ', $item->sku);
                    $item->pictures = !empty($item->pictures) ? explode(',', $item->pictures) : [];
                    $item->create_time = date('Y-m-d', strtotime($item->create_time));
                });

            $appraiseNum = $commentsModel->field('type,count(*) t_total')->where('goods_id', $goodsId)->group('type')->select()->toArray();
            foreach ($appraiseNum as $vo) {
                $finalNum[$vo['type']] = $vo['t_total'];
            }
        } catch (\Throwable $e) {
            $list = [];
            $finalNum = [];
        }

        return dataReturn(0, 'success', ['list' => $list, 'num' => $finalNum]);
    }

    /**
     * 根据查询分类下的商品列表
     * @param array $param
     * @return array
     */
    public function getGoodsByCateId(array $param): array
    {
        $limit = intval($param['limit'] ?? 10);
        $cateId = $param['cate_id'];

        $goodsCateModel = new GoodsCate();
        $cateInfo = $goodsCateModel->findOne(['id' => $cateId])['data'];
        if (empty($cateInfo)) {
            return dataReturn(-10, '分类信息错误');
        }

        $goodsIds = (new Goods())->whereRaw(cateMemberWhere($cateId))->column('id');
        if (!empty($goodsIds)) {
            $where[] = ['id', 'in', array_unique($goodsIds)];
        } else {
            return dataReturn(0, 'success', ['data' => [], 'total' => 0]);
        }

        $where[] = ['is_show', '=', 1];
        $orderBy = 'id desc';
        if (!empty($param['order_by_sales'])) {
            $orderBy = 'sales desc';
        }

        if (!empty($param['order_by_price'])) {
            if ($param['order_by_price'] == 1) {
                $orderBy = 'price asc';
            } else {
                $orderBy = 'price desc';
            }
        }

        $goodsModel = new Goods();
        $list = $goodsModel->getPageList($limit, $where, 'id,name,slider_image,logoimg,sales,price,original_price', $orderBy);
        foreach ($list['data'] as $key => $vo) {
            $list['data'][$key]['slider_image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
        }
        return $list;
    }

    /**
     * 获取推荐商品
     * @return array
     */
    public function getRecommendGoods(): array
    {
        $goodsModel = new Goods();
        $list = $goodsModel->getLimitList([
            'is_recommend' => 1,
            'is_del' => 2,
            'is_show' => 1,
            'status' => 2
        ], 3, 'id,name,slider_image,logoimg,price,original_price');
        foreach ($list['data'] as $key => $vo) {
            $list['data'][$key]['slider_image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
        }


        return $list;
    }

    public function findReplace($param)
    {

        $word = trim($param['word']);
        if ($word === '') {
            return dataReturn(-3, '暂未找到改型号替代料', ['list' => []]);
        }

        // 优先走 ES（支持型号前缀/子串）；ES 不可用时回退到 aliases 多值索引精确匹配
        $ids = (new GoodsSearchService())->searchIds($word, 20, ['aliases^4', 'sku^3', 'name^2', 'sub_name']);
        if ($ids === null) {
            // 多值索引写法必须是 值 MEMBER OF (列->'$[*]')，否则退化为全表扫
            $list = Db::name('goods')
                ->whereRaw('? MEMBER OF (aliases->\'$[*]\')', [$word])
                ->field('id,name,sku')
                ->order('id desc')
                ->limit(20)
                ->select()->toArray();
        } else {
            $list = [];
            if (!empty($ids)) {
                $rows = Db::name('goods')->whereIn('id', $ids)
                    ->field('id,name,sku')->select()->toArray();
                // 保持 ES 的相关度顺序
                $map = array_column($rows, null, 'id');
                foreach ($ids as $id) {
                    if (isset($map[$id])) {
                        $list[] = $map[$id];
                    }
                }
            }
        }

        if (count($list) > 0) {
            $code = 0;
            $msg = '';
        } else {
            $msg = '暂未找到改型号替代料';
            $code = -3;
        }

        return dataReturn($code, $msg, ['list' => $list]);

    }


    public function ajaxSubmitCont($param){
        // 图文详情已并入 sp_goods.content
        Db::name('goods')->where('id', $param['id'])->update(['content' => $param['cont']]);

        return dataReturn(0, '修改成功', []);
    }

    /**
     * @param $param
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function ajaxSubmit($param)
    {
        $seller = new Seller();
        $goods = new Goods();
        $value = new GoodsRuleValue();
        $values = new GoodsRuleValues();
        $tpl = new GoodsRuleTpl();

        $seller_id = $param['seller_id'];
        $id = $param['id'];
        $rule = $param['rule'] ?? [];
        $gid = $param['gid'];

        // 归档用：商品来源与现有轮播图（决定 Product_Source=1 的 imglist 新命名落哪个目录）
        $archiveRow = $goods->where('id', $id)
            ->field('Product_Source,sku,slider_image')
            ->find();

        // 开始事务
        Db::startTrans();

        try {
            if ($rule) {
                $valIds = array_keys($rule);

                $valInfos = $values->field('id, rule_tpl_id, rule_item_id')
                    ->whereIn('id', $valIds)
                    ->select()
                    ->toArray();
                $valInfoMap = array_column($valInfos, null, 'id');

                $addData = [];
                foreach ($rule as $k => $v) {
                    if (isset($k) && isset($valInfoMap[$k])) {
                        $val = $valInfoMap[$k];
                        $cid = $tpl->where('id', $val['rule_tpl_id'])->value('cid');
                        $addData[] = [
                        'category_id' => $cid,
                            'goods_id' => $id,
                            'tpl_id' => $val['rule_tpl_id'],
                            'item_id' => $val['rule_item_id'],
                            'val_id' => $k,
                            'val_name' => $v
                        ];
                    }
                }

                $tplid = $value->where(['goods_id' => $id])->value('tpl_id');
                if ($tplid !== $gid) {
                    $value->where(['goods_id' => $id, 'tpl_id' => $tplid])->delete();
                }

                $existingValIds = $value->where(['goods_id' => $id])->column('val_id');
                $newValIds = array_keys($rule);

                // 删除不再需要的数据
                $valIdsToDelete = array_diff($existingValIds, $newValIds);
                if (!empty($valIdsToDelete)) {
                    $value->where(['goods_id' => $id])
                        ->whereIn('val_id', $valIdsToDelete)
                        ->delete();
                }

                // 插入新数据（只插入不存在的）
                if (!empty($addData)) {
                    $existingValIds = $value->where(['goods_id' => $id])->column('val_id');
                    $filteredAddData = array_filter($addData, function ($item) use ($existingValIds) {
                        return !in_array($item['val_id'], $existingValIds);
                    });

                    if (!empty($filteredAddData)) {
                        $value->insertAll($filteredAddData);
                    }
                }
            }

            // 更新商家信息
            $sell = [
                'name' => $param['company'],
                'name1' => $param['company1'],
                'address' => $param['address'],
                'web' => $param['web'],
                'code' => $param['code'],
                'contacts' => $param['contacts'],
                'phone' => $param['phone'],
                'contacts1' => $param['contacts1'],
                'phone1' => $param['phone1'],
                'tel' => $param['tel'],
                'fax' => $param['fax'],
                'qq' => $param['qq'],
                'email' => $param['email'],
                'update_time' => now(),
            ];

            $sellerResult = $seller->updateById($sell, $seller_id);
            if ($sellerResult === false) {
                throw new \Exception('更新商家信息失败');
            }

            // 处理rsku
            if (isset($param['rsku'])) {
                $rsku = formatRskuField($param['rsku']);
            } else {
                $rsku = '';
            }

            // 替代料号显示控制：新表单(rsku 为数组)同步 rsku_hidden；旧入口(rsku 为字符串)不动该字段
            $syncHidden = (array_key_exists('rsku', $param) && is_array($param['rsku'])) || array_key_exists('rsku_hidden', $param);
            $rskuHidden = '';
            if ($syncHidden) {
                $hiddenList = array_values(array_intersect(rskuToArray($param['rsku_hidden'] ?? []), rskuToArray($rsku)));
                $rskuHidden = empty($hiddenList) ? '' : '|' . implode('|', $hiddenList) . '|';
            }

            // 更新商品信息
            $goo = [
                'beizhu' => $param['beizhu'],
                'name' => $param['name'],
                'sku' => $param['sku'],
                'osku' => $param['osku'],
                'rsku' => $rsku,
                'price' => $param['price'],
                'sales' => $param['sales'],
                'moq' => $param['moq'],
                'scmoq' => $param['scmoq'],
                'original_price' => $param['original_price'],
                'cost_price' => $param['cost_price'],
                'stock' => $param['stock'],
                'bzdw' => $param['bzdw'],
                'bzs' => $param['bzs'],
                'weight' => $param['weight'],
                'caizhi' => $param['caizhi'],
                'is_hot' => $param['is_hot'] ?? 2,
                'is_recommend' => $param['is_recommend'] ?? 2,
                'is_new' => $param['is_new'] ?? 2,
                'is_free' => $param['is_free'] ?? 0,
                'is_discount' => $param['is_discount'] ?? 0,
                'imglist' => isset($param['imglist']) ? json_encode($param['imglist']) : '',
                'gid' => $gid,
                'update_time' => now(),
            ];

            if ($syncHidden) {
                $goo['rsku_hidden'] = $rskuHidden;
            }

            // 价格梯度：仅当表单明确提交了 listprice 才覆盖（旧入口/商户端不传，保持原值）
            if (array_key_exists('listprice', $param)) {
                $rows = $param['listprice'];
                if (is_string($rows)) {
                    $decoded = json_decode($rows, true);
                    $rows = is_array($decoded) ? $decoded : [];
                }
                $clean = [];
                if (is_array($rows)) {
                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $num = trim((string) ($row['num'] ?? ''));
                        if ($num === '') {
                            continue;
                        }
                        $price = $row['price'] ?? '';
                        $clean[] = [
                            'num' => $num,
                            'number' => isset($row['number']) && is_numeric($row['number'])
                                ? 0 + $row['number']
                                : (float) preg_replace('/[^\d.]/', '', $num),
                            'price' => is_numeric($price) ? (string) $price : '0',
                        ];
                    }
                }
                $goo['listprice'] = json_encode($clean, JSON_UNESCAPED_UNICODE);
            }
            if (array_key_exists('highest_price', $param)) {
                $goo['highest_price'] = is_numeric($param['highest_price']) ? 0 + $param['highest_price'] : 0;
            }

            // 「料号增加」：把本次替代料号**追加**到同盖楼码的其它型号（不覆盖各自原有料号）
            if (isset($param['is_rsku']) && $param['is_rsku'] == 1) {
                $glm = (string) $goods->where('id', $id)->value('glm');
                // glm 为空时绝不批量写，否则会命中全表所有空 glm 的商品
                if ($glm !== '') {
                    $siblings = $goods->where('glm', $glm)
                        ->where('id', '<>', $id)
                        ->field('id,rsku,rsku_hidden')
                        ->select()
                        ->toArray();
                    $addList = rskuToArray($rsku);
                    $addHidden = $syncHidden ? rskuToArray($rskuHidden) : [];
                    foreach ($siblings as $row) {
                        $merged = rskuToArray($row['rsku'] ?? '');
                        foreach ($addList as $one) {
                            if (!in_array($one, $merged, true)) {
                                $merged[] = $one;
                            }
                        }
                        $merged = array_values(array_filter($merged, static fn($v) => (string) $v !== ''));
                        $rskuUpdate = [
                            'rsku' => empty($merged) ? '' : '|' . implode('|', $merged) . '|',
                        ];
                        if ($syncHidden) {
                            $mergedHidden = rskuToArray($row['rsku_hidden'] ?? '');
                            foreach ($addHidden as $one) {
                                if (in_array($one, $merged, true) && !in_array($one, $mergedHidden, true)) {
                                    $mergedHidden[] = $one;
                                }
                            }
                            // 只保留仍在 rsku 列表里的隐藏项
                            $mergedHidden = array_values(array_intersect($mergedHidden, $merged));
                            $rskuUpdate['rsku_hidden'] = empty($mergedHidden)
                                ? ''
                                : '|' . implode('|', $mergedHidden) . '|';
                        }
                        $goods->updateByWhere($rskuUpdate, ['id' => (int) $row['id']]);
                    }
                }
            }

            $goodsResult = $goods->updateById($goo, $id);
            if ($goodsResult === false) {
                throw new \Exception('更新商品信息失败');
            }

            // Product_Source=1：多图上传的 imglist 按 <SKU>_备注图N 归档到 product/<SKU>/，
            // 与后台归档规则一致（其它来源保持原样）。
            if ($archiveRow && (int) $archiveRow['Product_Source'] === 1 && !empty($goo['imglist'])) {
                $sub = '';
                if (preg_match('#/storage/product/([^/]+)/#', (string) ($archiveRow['slider_image'] ?? ''), $m)) {
                    $sub = rawurldecode($m[1]);
                }
                if ($sub === '') {
                    $sub = goods_safe_name((string) ($archiveRow['sku'] ?? ($param['sku'] ?? '')));
                }
                if ($sub === 'unknown') {
                    $sub = (string) $id;
                }
                $archived = goods_archive_value('imglist', $goo['imglist'], $sub, true);
                if ($archived !== $goo['imglist']) {
                    $goods->updateById(['imglist' => $archived], $id);
                }
            }

            // 提交事务
            Db::commit();

            // 价格/替代料号/包装等字段会影响分类页列表与筛选面板缓存
            if (function_exists('bumpCateCache')) {
                bumpCateCache();
            }

            return dataReturn(0, '修改成功', []);

        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 记录错误日志（可选）
            // Log::error('商品更新失败：' . $e->getMessage());

            return dataReturn(-1, '修改失败：' . $e->getMessage(), []);
        }
    }


    public function down($param)
    {
        $nav = 'pro';
        $id = $param['id'];
        $ty = htmlspecialchars($param['type']);
        $goods = new Goods();


        $info = $goods->findOne(['id' => $id], '*')['data']->toArray();


        if ($ty == "ppdf") {
            $file_name = $info['ppdf'];
        } elseif ($ty == "2d") {
            $file_name = $info['img2d'];
        } elseif ($ty == "3d") {
            $file_name = $info['img3d'];
        } elseif ($ty == "sgs") {
            $file_name = $info['sgsimg'];
        } elseif ($ty == "comimg") {
            $file_name = $info['comimg'];
        }
   

        $userId = session('home_user_id');
        if (!$userId) {

            echo "<html><head></head><body><script>gotoUrl('/index/login/index');function gotoUrl(url){var gotoLink = document.createElement('a');gotoLink .href = url;document.body.appendChild(gotoLink);gotoLink .click();}</script></body></html>";
            exit;
        }
        //判断当天下载次数是否超过6次
        $st = strtotime(date('Y-m-d', time())); //今天时间
        $et = $st + 86400;
        $where = "create_time > $st and create_time < $et and uid =" . $userId;

        $down = new Down();
        $num = $down->where($where)->count();





        if ($num > 12) {
            echo "<meta charset='utf-8'><script>alert('对不起，您今天下载次数超过12次！');window.location.href = document.referrer;</script>";
            exit;
        }

//            //连续3天下载，冻结账号
//            //昨天时间
//            $zt = $st - 86400;
//            //前天时间
//            $qt = $zt - 86400;
//            //查询前天有没有下载
//            $qtnum = M('download')->where("timeline > $qt and timeline < $zt and user_id =" . $_SESSION['id'])->count();
//            //查询昨天有没有下载
//            $ztnum = M('download')->where("timeline > $zt and timeline < $st and user_id =" . $_SESSION['id'])->count();
//
//            $isdisabled = true;
//
//            $admin_open_time = M('userinfo')->where("id = " . $_SESSION['id'])->getField("admin_open_time");
//
//            if (!empty($admin_open_time) && $admin_open_time > $qt) {
//                $isdisabled = false;
//            }
//
//
//            if ($num > 0 && $qtnum > 0 && $ztnum > 0) {
//                if ($isdisabled) {
//                    $data['is_colse'] = 1;
//                    $data['id'] = $_SESSION['id'];
//                    M('userinfo')->save($data);
//                    echo "<meta charset='utf-8'><script>alert('对不起，您已连续三天下载资料，您的账号已被冻结！');location.href='loginout.html'</script>";
//                    exit;
//                }
//            }


        $filename = app()->getRootPath() . 'public' . $file_name;
 

        $user = new UserService();
        $userinfo = $user->getUserInfo($userId)['data']['userInfo'];



        if (file_exists($filename)) {
            $data['uid'] = $userId;
            $data['pid'] = $id;
            $data['proid'] = $ty;
            $data['create_time'] = time();
            $down->save($data);
 

            download1($filename);

        } else {
            echo "<meta charset='utf-8'><script>alert('文件不存在');window.location.href = document.referrer;</script>";
            exit;
        }

    }

    /**
     * @param $name
     * @param $id
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function hasGoodsId($name,$id){
        // 同盖楼码的全部商品 id，按楼层序返回：id 降序 = 后添加的楼层在前（1F），与列表页楼层口径一致
        $goodsid = Db::query(
            "SELECT g.id FROM sp_goods g
             WHERE g.glm = :glm
             ORDER BY g.id DESC",
            ['glm' => $name]
        );

        return $goodsid;
    }

    public function getDetail($goodsId, bool $silent = false){

        $goodsModel = new Goods();
        $brand = new GoodsBrands();
        $goodsDetail = $goodsModel->findOne([
            'id' => $goodsId,
            'is_show' => 1,
            'is_del' => 2
        ])['data']->toArray();
        $seller = new Seller();

        if($goodsDetail['seller_id'] > 0){

            $sellerRow = $seller->where([
                'id' => $goodsDetail['seller_id']
            ])->find();
            $goodsDetail['sellerInfo'] = $sellerRow ? $sellerRow->toArray() : [];

            $goodsDetail['open']  = $goodsDetail['sellerInfo']['open'] ?? 0;
            $goodsDetail['sellername']  = $goodsDetail['sellerInfo']['name'] ?? '';

        }




        $goodsDetail['slider_image'] = json_decode($goodsDetail['slider_image'], true);
        $goodsDetail['img3dlist'] = json_decode($goodsDetail['img3dlist'], true);
        //阶梯价格
        $listprice = json_decode($goodsDetail['listprice'], true);
        $hasLadderPrice = false;
        if (is_array($listprice)) {
            foreach ($listprice as $k => $v) {
                $listprice[$k]['number'] = str_replace('+', "", $v['num']);
                if (floatval($v['price'] ?? 0) > 0) {
                    $hasLadderPrice = true;
                }
            }
        }
        // 空数组、或整列都是 0（历史数据里被后台「批量价格」留空保存成 0）→ 用同一套
        // 「按最高价/售价」算法补出梯度（等同后台「按售价/最高价重算」），
        // 否则前台「最新价格」整列都是「面议」
        if (!$hasLadderPrice) {
            $listprice = dataPrice($goodsDetail);
        }
        $goodsDetail['listprice'] = $listprice;
        $goodsDetail['ppdftxt'] = str_replace('/storage/Product/', '', $goodsDetail['ppdf']);
        $goodsDetail['epdftxt'] = str_replace('/storage/Product/', '', $goodsDetail['epdf']);
        $goodsDetail['img2dtxt'] = str_replace('/storage/Product/', '', $goodsDetail['img2d']);
        $goodsDetail['img3dtxt'] = str_replace('/storage/Product/', '', $goodsDetail['img3d']);
        $goodsDetail['sgsimgtxt'] = str_replace('/storage/Product/', '', $goodsDetail['sgsimg']);
        $goodsDetail['comimgtxt'] = str_replace('/storage/Product/', '', $goodsDetail['comimg']);
        $goodsDetail['pcode'] = procode($goodsDetail['id']);
        $rsku =  str_replace('|','<br>',$goodsDetail['rsku']);

        $rlist = explode('|',$goodsDetail['rsku']);
        $rlist = array_filter($rlist, function($value) {
            return strlen($value) > 0; // 返回长度大于0的字符串
        });

        // 过滤被隐藏的替代料号（PC 前台「替换型号」区块不展示）
        $rskuHidden = rskuToArray($goodsDetail['rsku_hidden'] ?? '');

        // 编辑表单用：全部型号（含隐藏），并标记隐藏状态
        $rskuEditList = [];
        foreach ($rlist as $rm) {
            $rskuEditList[] = ['model' => $rm, 'hidden' => in_array($rm, $rskuHidden, true)];
        }
        $goodsDetail['rsku_list'] = $rskuEditList;

        // 管理员可见：被隐藏的替代料号
        $goodsDetail['rsku_hidden_list'] = $rskuHidden;

        if (!empty($rskuHidden)) {
            $rlist = array_filter($rlist, function($value) use ($rskuHidden) {
                return !in_array($value, $rskuHidden, true);
            });
        }

        $goodsDetail['rskus'] = array_values($rlist);
        $jsonpin = $goodsDetail['pin'];
        $goodsDetail['pin'] = json_decode($goodsDetail['pin'], true);
        $goodsDetail['jsonpin'] =$jsonpin ;

        $binfo = $seller->where(['id'=>$goodsDetail['seller_id']])->find();

        $goodsDetail['bname'] = $binfo['name'] ?? '';
        $goodsDetail['bicon'] =  $binfo['shop_logo'] ?? '';
        // 仅当商户存在且其 code 非空时才覆盖；否则保留商品自身的 code（seller_id=0 的商品不被清空）
        $sellerCode = $seller->where('id',$goodsDetail['seller_id'])->value('code');
        if (!empty($sellerCode)) {
            $goodsDetail['code'] = $sellerCode;
        }

        $goodsDetail['imglist'] = json_decode($goodsDetail['imglist'], true);

        $extf = str_replace('/storage/Product/', '', $goodsDetail['epdf']);

        $goodsDetail['ext']     = pathinfo($extf, PATHINFO_EXTENSION);


        // 商品属性：规格勾选（sp_goods_rule_selected）为准，attrs 只补规格项没覆盖到的额外参数，
        // 「包装/方式」由商品字段 bzdw 派生、「品牌」由供应商（seller_id）派生
        $goodsDetail['goodsAttr'] = goodsAttrRows(
            [(int) $goodsDetail['id']],
            [(int) $goodsDetail['id'] => json_decode($goodsDetail['attrs'] ?? '[]', true) ?: []],
            true,
            true
        )[(int) $goodsDetail['id']] ?? [];
        // 商品详情（已并入 sp_goods.content）
        $goodsDetail['goodsContent'] = ['content' => $goodsDetail['content'] ?? ''];

        // 面包屑：一级(cate_pid) → 二级(cate_id)，与旧站 goods/detail.html 的 {$cinfo} 同口径
        $goodsDetail['catePath'] = goodsCatePath(
            (int) ($goodsDetail['cate_pid'] ?? 0),
            (int) ($goodsDetail['cate_id'] ?? 0)
        );




        // 替代
        $unk = $goodsDetail['rsku'];
        if (substr_count($unk, '|') >= 2) {
            $unk = substr($unk, 1);
            $unk = substr($unk, 0, -1);
            $goodsDetail['rsku'] = str_replace('|', "\n", $unk);
        }
        $value = new GoodsRuleValue();
        $values =  $value->where('goods_id',$goodsId)->select()->toArray();
        $array = [];
        $ids =[];
        foreach ($values as $k=> $v){
            $array[$v['item_id']][] = $v['val_name'];
            $ids[$k]['id'] = $v['val_id'];
            $ids[$k]['name'] = $v['val_name'];
        }


        $goodsDetail['checkarray'] =$array;
        $goodsDetail['ids'] =$ids;



        $goodsCate = [];
        $cate_id=0;   // 一级分类（规格模板）
        $xcate_id=0;  // 叶子分类（子类参数）
        if (!empty($goodsDetail['cate_pid'])) {
            $cate_id = (int) $goodsDetail['cate_pid'];
            $xcate_id = (int) ($goodsDetail['cate_id'] ?? 0);
        } else {
            $cate_id = (int) ($goodsDetail['cate_id'] ?? 0);
        }




        // 商品规格（原 sp_goods_rule 全表为空壳，已删除）
        $goodsDetail['goodsRule'] = [];

        // 规格的具体数据
        $goodsRuleTplModel = new GoodsRuleTpl();
        $gid = 0;
        // if($goodsDetail['gid']>0){
        //     $gid = $goodsDetail['gid'];
        // }else{
        if($cate_id>0)
        {

            $gid =  $goodsRuleTplModel->where('cid',$cate_id)->value('id');}
        // }



        $goodsDetail['gid_stored'] = $goodsDetail['gid'] ?? 0;
        $goodsDetail['gid']=$gid;


        $ruleTpl = GoodsRuleTpl::where('cid',$cate_id)->find();

        if ($ruleTpl) {
            // 获取规格项和规格值
            $items = GoodsRuleItem::with(['values' => function($query) {
                $query->order('sort_order asc, id asc');
            }])
                ->where('rule_tpl_id',  $ruleTpl['id'])
                ->order('sort_order asc, id asc')
                ->select();

            // 格式化数据
            $ruleData = $ruleTpl->toArray();
            $ruleData['items'] = $items->toArray();
            $ruleData['cid_arr'] = json_decode($ruleData['cid'], true) ?? [];
        }else{
            $ruleData = [];
        }


        if($xcate_id>0){


            $ruleTpl1 =  GoodsRuleTpl::where('cid',$xcate_id)->find();   // 子类参数



            if ($ruleTpl1) {
                // 获取规格项和规格值
                $items1 = GoodsRuleItem::with(['values' => function($query) {
                    $query->order('sort_order asc, id asc');
                }])
                    ->where('rule_tpl_id', $ruleTpl1['id'])
                    ->order('sort_order asc, id asc')
                    ->select();

                // 格式化数据
                $ruleData1 = $ruleTpl1->toArray();
                $ruleData1['items'] = $items1->toArray();

            }else{
                $ruleData1 = [];
            }
        }



        $goodsDetail['ruleData'] = $ruleData??[];
        $goodsDetail['ruleData1'] = $ruleData1??[];




        // 触发census插件统计 TODO 只统计登录用户的行为
        // 盖楼平铺时每层都会调用 getDetail()，$silent=true 避免同一页面重复上报
        if (!$silent && hasInstalled('census')) {
            $userInfo = getFrontUserInfo();
            if (!empty($userInfo['id'])) {
                event('GoodsVisit', [
                    'goods_id' => $goodsId,
                    'goods_name' => $goodsDetail['name'],
                    'ip' => request()->ip(),
                    'userInfo' => $userInfo,
                    'user_agent' => request()->header()['user-agent']
                ]);
            }
        }

        // 初始价格


        // 查询评价
        $comments = [];
        try {
            $OrderCommentsModel = new OrderComment();
            $comments = $OrderCommentsModel->field('count(*) as `t_total`,type')
                ->where('goods_id', $goodsId)->group('type')->select()->toArray();
        } catch (\Throwable $e) {
            $comments = [];
        }
        $goodsDetail['commentsMap'] = [
            1 => 0,
            2 => 0,
            3 => 0
        ];
        $total = count($comments);
        $goodsAppraise = 0;
        foreach ($comments as $vo) {
            $goodsDetail['commentsMap'][$vo['type']] = $vo['t_total'];
            if ($vo['type'] <= 2) {
                $goodsAppraise += 1;
            }
        }

        if ($total == 0) {
            $goodsDetail['goodsPercent'] = 100;
        } else {
            $goodsDetail['goodsPercent'] = ceil($goodsAppraise / $total) * 100;
        }

        // 实时水印：普通用户侧展示图（logoimg）与水印版 PDF（epdf）映射到水印缓存地址；
        // 管理员侧原图字段（slider_image / ppdf）保持原样。须放在所有 xxxtxt/ext 派生之后。
        // 水印开关（后台「系统设置 → 水印设置」）：开着给水印缓存地址，关着还原成原图地址
        if (!empty($goodsDetail['logoimg'])) {
            $goodsDetail['logoimg'] = \app\common\service\WatermarkService::mapUrlFor((string)$goodsDetail['logoimg'], 'image');
        } elseif (!empty($goodsDetail['slider_image'][0])) {
            $goodsDetail['logoimg'] = \app\common\service\WatermarkService::mapUrlFor((string)$goodsDetail['slider_image'][0], 'image');
        }
        if (!empty($goodsDetail['epdf'])) {
            $goodsDetail['epdf'] = \app\common\service\WatermarkService::mapUrlFor((string)$goodsDetail['epdf'], 'pdf');
        }

        // SGS图 / 承诺书 / 3D图集 同样按普通用户口径映射水印地址；原图另以 *_raw 返回给 staff
        // （前台 GoodsFloor 按 isAdmin 选择，避免管理员在「商品信息修改」里把水印地址存回库）。
        foreach (['sgsimg', 'comimg'] as $field) {
            if (!empty($goodsDetail[$field])) {
                $goodsDetail[$field . '_raw'] = (string) $goodsDetail[$field];
                $goodsDetail[$field] = \app\common\service\WatermarkService::mapUrlFor((string) $goodsDetail[$field], 'image');
            }
        }
        if (!empty($goodsDetail['img3dlist']) && is_array($goodsDetail['img3dlist'])) {
            $goodsDetail['img3dlist_raw'] = $goodsDetail['img3dlist'];
            $goodsDetail['img3dlist'] = \app\common\service\WatermarkService::mapValueFor($goodsDetail['img3dlist'], 'image');
        }

        // 分类关闭商品图：仅普通用户拼 _nophotos；管理员侧保留原图
        if (!goods_viewer_is_admin_side() && goodsCateNoPhotos($goodsDetail['cate_id'] ?? 0, $goodsDetail['cate_pid'] ?? 0)) {
            // 递归处理数组里的每个字符串，口径与水印 mapValueFor 的遍历一致
            $noPhotoWalk = function ($v) use (&$noPhotoWalk) {
                if (is_array($v)) {
                    foreach ($v as $k => $item) {
                        $v[$k] = $noPhotoWalk($item);
                    }
                    return $v;
                }
                return is_string($v) && $v !== '' ? goodsNoPhotosSuffix($v) : $v;
            };
            foreach (['logoimg', 'slider_image', 'sgsimg', 'comimg', 'img3dlist'] as $f) {
                if (!empty($goodsDetail[$f])) {
                    $goodsDetail[$f] = $noPhotoWalk($goodsDetail[$f]);
                }
            }
        }

        // 轮播原图（Nuxt 详情图廊直接用 slider_image）不走水印映射，
        // 这里补 ?v=mtime：换图后地址变化，绕开 30 天浏览器强缓存。
        // 必须放在 noPhoto 分支之后，避免 _nophotos 后缀拼到查询串后面。
        if (!empty($goodsDetail['slider_image']) && is_array($goodsDetail['slider_image'])) {
            $goodsDetail['slider_image'] = array_map('storage_versioned_url', $goodsDetail['slider_image']);
        }

        // 自营清仓：只在商品可售且有生效配置时套用（价格梯度、单价同步折后价）
        $clearanceCfg = ClearanceService::config((int) $goodsId);
        if (ClearanceService::isPresent($clearanceCfg) && ClearanceService::goodsSellable($goodsDetail)) {
            $block = ClearanceService::detailBlock($goodsDetail, $clearanceCfg, $goodsDetail['listprice']);
            $rate = (float) $clearanceCfg['discount_rate'];
            $goodsDetail['price_original'] = $goodsDetail['price'];
            if ((float) $goodsDetail['price'] > 0) {
                $goodsDetail['price'] = round(ClearanceService::calc((float) $goodsDetail['price'], $rate), 3);
            }
            $goodsDetail['listprice'] = ClearanceService::applyLadder($goodsDetail['listprice'], $clearanceCfg);
            $goodsDetail['clearance'] = $block;
        } else {
            $goodsDetail['clearance'] = ['active' => false];
        }

        return $goodsDetail;

    }


    public function getRule($param){

        $goodsId = $param['goods_id']??0;
        $ruleTpl = GoodsRuleTpl::find($param['id']);
        $value = new GoodsRuleValue();
        if ($ruleTpl) {
            // 获取规格项和规格值
            $items = GoodsRuleItem::with(['values' => function ($query) {
                $query->order('sort_order asc, id asc');
            }])
                ->where('rule_tpl_id', $param['id'])
                ->order('sort_order asc, id asc')
                ->select();

        }
        $ay =  $items->toArray();


        if($goodsId >0 ){
            $values =  $value->where('goods_id', $goodsId)->select()->toArray();





// 提取第二个数组中的所有 val_id，用于快速查找
            $valIds = array_column($values, 'val_id');

// 遍历第一个数组
            foreach ($ay as &$ruleItem) {
                // 检查每个 ruleItem 下的 values
                if (isset($ruleItem['values']) && is_array($ruleItem['values'])) {
                    foreach ($ruleItem['values'] as &$value) {
                        // 如果当前 value 的 id 在 $valIds 中，则标记 is_cheak = 1，否则为 0（或不设置，根据需求）
                        if (in_array($value['id'], $valIds)) {
                            $value['is_check'] = 1;
                        } else {
                            // 如果需要明确标记未选中的为 0，可以取消下一行的注释
                            $value['is_check'] = 0;
                        }
                    }
                }
            }
            unset($ruleItem, $value); // 取消引用


            return $ay;
        }else{
            return $ay;
        }








    }



    public function proFilter($cateId): array

    {
        // 获取规格模板信息
        $ruleTpl = GoodsRuleTpl::where('cid', $cateId)->find();
        if (!$ruleTpl) {
            $pid = GoodsCate::where('id', $cateId)->value('pid');
            $ruleTpl = $pid != 0 ? GoodsRuleTpl::where('cid', $pid)->find() : null;
            if (!$ruleTpl) {
                return [];
            }
        }

        // 获取规格项和规格值
        $items = GoodsRuleItem::with(['values' => function($query) {
            $query->order('sort_order asc, id asc');
        }])
            ->where('rule_tpl_id', $ruleTpl['id'])
            ->order('sort_order asc, id asc')
            ->select();

        // 格式化数据
        $ruleData = $ruleTpl->toArray();
        $ruleData['items'] = $items->toArray();

        return $ruleData;


    }

    /**
     * 获取推荐商品
     * @return array
     */
    public function getHot($param): array
    {
        $limit = intval($param['limit'] ?? 10);



        $where[] = ['is_show', '=', 1];
        $where[] = ['is_discount', '=', 1];
        $orderBy = 'id desc';
        if (!empty($param['order_by_sales'])) {
            $orderBy = 'sales desc';
        }

        if (!empty($param['order_by_price'])) {
            if ($param['order_by_price'] == 1) {
                $orderBy = 'price asc';
            } else {
                $orderBy = 'price desc';
            }
        }

        $goodsModel = new Goods();
        $list = $goodsModel->getPageList($limit, $where, 'id,name,slider_image,logoimg,sales,price,original_price', $orderBy);
        foreach ($list['data'] as $key => $vo) {
            $list['data'][$key]['slider_image'] = goods_display_img($vo['logoimg'] ?? '', $vo['slider_image']);
        }
        return $list;
    }





}