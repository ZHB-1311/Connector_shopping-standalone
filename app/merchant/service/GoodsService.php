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
namespace app\merchant\service;

use addons\vip\model\VipGoods;
use app\common\model\goods\Goods;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCard;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsBrands;
use app\common\model\goods\GoodsEnsure;
use app\common\model\goods\GoodsRuleTpl;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleValue;
use app\common\model\goods\GoodsRuleValues;
use app\common\model\goods\SellerGoodsAttrTpl;
use app\common\model\goods\SellerGoodsCate;
use app\common\model\goods\SellerGoodsCateRelation;
use app\common\model\system\ShippingTemplates;
use app\common\model\user\UserLabel;
use think\db\exception\DbException;
use think\facade\Db;
use app\common\model\seller\Seller;
use think\Model;
use app\common\model\seller\SellerLog;
use app\common\service\GoodsAttrTplService;

class GoodsService
{
    protected $goodsModel;
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));

        $this->goodsModel = new Goods();
    }

    /**
     * 商品列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {



        $limit = intval($param['limit'] ?? 20);
        if ($limit <= 0) {
            $limit = 20;
        }
        $name = (string) ($param['name'] ?? '');
        $sku = (string) ($param['sku'] ?? '');
        $cateId = (int) ($param['cate_id'] ?? 0);
        $type = intval($param['tab_type'] ?? 2);
        $goodsType = $param['type'] ?? '';


        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['is_copy', '=', 0];
        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }
        if (!empty($sku)) {
            $where[] = ['sku', 'like', '%' . $sku . '%'];
        }

        if (!empty($goodsType)) {
            $where[] = ['type', '=', $goodsType];
        }

        if ($type == 2) {
            $where[] = ['is_show', '=', 1];
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 2];
        } else if ($type == 3) {
            $where[] = ['is_show', '=', 2];
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 2];
        } else if ($type == 4) {
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];
            $where[] = ['stock', '<', 10]; // todo 预警动态
            $where[] = ['status', '=', 2];
        } else if ($type == 5) {
            $where[] = ['is_del', '=', 1];
        } else if ($type == 6) {
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 1];
        } else if ($type == 7) {
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 3];
        }



        $goodsModel = new Goods();
        $goodsCateModel = new GoodsCate();
        $goodsBrandsModel = new goodsBrands();
        $hasVip = hasInstalled('vip');
        $listQuery = $this->goodsModel->where($where);
        if (!empty($cateId)) {
            $listQuery = $listQuery->whereRaw(cateMemberWhere($cateId));
        }
        $list = $listQuery->order('id desc')->paginate($limit)->each(function ($item) use ($goodsCateModel, $hasVip) {

            $cateIds = [];
            if (!empty($item->cate_id)) {
                $cateIds[] = $item->cate_id;
            }
            if (!empty($item->cate_pid)) {
                $cateIds[] = $item->cate_pid;
            }
            $cateInfo = $goodsCateModel->whereIn('id', $cateIds)->column('name');
            $item->cate = implode(',', $cateInfo);

            // 是否设置了付费会员价
            $item->vip = 2;
            if ($hasVip) {
                try {
                    $has = (new VipGoods())->where('goods_id', $item->id)->count('id');
                    $item->vip = $has > 0 ? 1 : 2;
                } catch (\Throwable $e) {
                    $item->vip = 2;
                }
            }

            return $item;
        });

        //  $orderNum = $this->calcGoodsNum();
        //  return dataReturn(0, $orderNum, $list);



        return dataReturn(0, 'success', [
            'list' => $list,
            'goodsNum' => $this->censusNum($goodsModel),
            'seller_id'=>$this->sellerBase['seller_id']
        ]);
    }

    /**
     * 添加商品
     * @param array $param
     * @param string $mode
     * @return array
     */
    public function addGoods(array $param, string $mode): array
    {
        bumpCateCache();
        $res = $this->checkParam($param, $mode);
        if ($res['code'] != 0) {
            return $res;
        }

        Db::startTrans();
        try {
            $open = 1;
            $seller_id =  $this->sellerBase['seller_id']??0;
            if($seller_id>0) {

                $seller = new Seller();
                $open = $seller->where('id', $seller_id)->value('is_con');  //半控制

                if ($open == 0) {
                    $open = 5;
                }


            }



            if($open == 5){
                $param['is_open'] =1;
            }
            $res = $this->goodsTemplate($param, $mode);
            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }


            if($open == 5){

                $param['is_open'] =0;
                $param['is_copy'] =1;
                $param['is_edit']=0;
                $param['is_show']=2;
                $param['osku']=$param['sku'];
                $res1 = $this->goodsTemplate($param, $mode);
                if ($res1['code'] != 0) {
                    Db::rollback();
                    return $res;
                }
            }


            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }

        return dataReturn(0, '添加成功');
    }

    /**
     * 编辑商品
     * @param array $param
     * @param string $mode
     * @return array
     */
    public function editGoods(array $param, string $mode): array
    {
        bumpCateCache();
        $res = $this->checkParam($param, $mode);
        if ($res['code'] != 0) {
            return $res;
        }


        Db::startTrans();
        try {

            $res = $this->goodsTemplate($param, $mode);

            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (\Exception $e) {

            Db::rollback();
            return dataReturn(-1, formatError($e));
        }

        return dataReturn(0, '编辑成功');
    }

    /**
     * 返回编辑参数
     * @param int $id
     * @return array
     */


    public function getEditParam(int $id): array
    {
        $goodsModel = new GoodsModel();
        $goodsRuleTplModel = new GoodsRuleTpl();
        $value = new GoodsRuleValue();
        $values =  $value->where('goods_id',$id)->select()->toArray();
        $array = [];
        $ids =[];
        foreach ($values as $k=> $v){
            $array[$v['item_id']][] = $v['val_name'];
            $ids[$k]['id'] = $v['val_id'];
            $ids[$k]['name'] = $v['val_name'];
        }
        // 规格项名：编辑器用它派生「参数信息」（只读表），没有 title 时前台参数会缺行
        $itemIds = array_values(array_unique(array_map('intval', array_column($values, 'item_id'))));
        $itemTitles = !empty($itemIds)
            ? Db::name('goods_rule_item')->whereIn('id', $itemIds)->column('title', 'id')
            : [];
        foreach ($ids as $k => $row) {
            $itemId = (int) ($values[$k]['item_id'] ?? 0);
            $ids[$k]['title'] = $itemTitles[$itemId] ?? '';
        }
        $goodsCateRow = $goodsModel->findOne(['id' => $id])['data'];
        $goodsCate = [];
        $cate_id = 0;
        $xcate_id = 0;
        $topCate = (int) ($goodsCateRow['cate_pid'] ?? 0);
        $leafCate = (int) ($goodsCateRow['cate_id'] ?? 0);
        $cate_ids = json_decode($goodsCateRow['cate_ids'] ?? '[]', true) ?: [];
        if (!empty($cate_ids)) {
            $catePidMap = (new GoodsCate())->whereIn('id', $cate_ids)->column('pid', 'id');
            foreach ($cate_ids as $cid) {
                $cid = (int) $cid;
                $cp = (int) ($catePidMap[$cid] ?? 0);
                $goodsCate[] = $cp > 0 ? [$cp, $cid] : [$cid];
            }
        } elseif ($topCate > 0 && $leafCate > 0) {
            $goodsCate[] = [$topCate];
            $goodsCate[] = [$topCate, $leafCate];
        } elseif ($leafCate > 0) {
            $goodsCate[] = [$leafCate];
        } elseif ($topCate > 0) {
            $goodsCate[] = [$topCate];
        }
        // 主分类（展示与规格模板）：一级用 cate_pid、末级用 cate_id
        $xcate_id = $topCate > 0 ? $leafCate : 0;
        $cate_id = $topCate > 0 ? $topCate : $leafCate;

        $info = $goodsModel->findOne([
            'id' => $id
        ])['data'];
        $unk = $info['rsku'];


        if (substr_count($unk, '|') >= 2) {
            $unk = substr($unk, 1);
            $unk = substr($unk, 0, -1);
            $info['rsku'] = str_replace('|', "\n", $unk);
        }

        $gid = 0;
        if($info['gid']>0){
            $gid = $info['gid'];
        }else{
            if($cate_id>0)
                $gid =  $goodsRuleTplModel->where('cid',$cate_id)->value('id');
        }




        $info['gid']=$gid;



        $ruleTpl = GoodsRuleTpl::where('id',$gid)->find();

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
                // $ruleData1['cid_arr'] = json_decode($ruleData['cid'], true) ?? [];
            }else{
                $ruleData1 = [];
            }
        }






        $base = [
            'info' => $info,
            'ruleData' => $ruleData??[],
            'ruleData1' => $ruleData1??[],
            'pid'=>$cate_id??0,
            'xid'=>$xcate_id??0,
            'checkarray'=>$array,
            'ids'=>$ids,
            'content' => ['content' => $info['content'] ?? ''],
            'attrData' => json_decode($info['attrs'] ?? '[]', true) ?: [],
            'goods_cate' => $goodsCate,

        ];

        $return = array_merge($base, $this->getBaseParam());

        return dataReturn(0, 'success', $return);
    }




    /**
     * 获取卡密详情
     * @param array $param
     * @return array
     */
    public function getCardList(array $param) : array
    {
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['goods_id', '=', $param['goods_id']];
        if (!empty($param['status'])) {
            $where[] = ['status', '=', $param['status']];
        }

        return (new GoodsCard())->getPageList($param['limit'], $where);
    }

    /**
     * 处理业务逻辑
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function goodsTemplate(array $param, string $mode ): array
    {
        $res = $this->dealBase($param, $mode );


        if ($res['code'] != 0) {
            return $res;
        }

        if ($mode == 'edit') {
            $param['goods_id'] = $param['id'];
        } else {
            $param['goods_id'] = $res['data'];
        }

        // 处理规格
        $res = $this->dealRule($param, $mode);

        if ($res['code'] != 0) {
            return $res;
        }

        // 处理内容
        $res = $this->dealContent($param, $mode);
        if ($res['code'] != 0) {
            return $res;
        }

        // 处理物流
        $res = $this->dealExpress($param);
        if ($res['code'] != 0) {
            return $res;
        }

        // 处理其他
        $res = $this->dealOther($param, $mode);
        if ($res['code'] != 0) {
            return $res;
        }

        return dataReturn(0, "添加成功");
    }

    /**
     * 构建基础信息
     * @return array
     */


    public function getBaseParam(): array
    {
        $goodsRuleModel = new GoodsRuleTpl();
        $rule = $goodsRuleModel->getAllList([], '*', 'id asc')['data'];
        foreach ($rule as $vo) {
            $vo->value = json_decode($vo->value, true);
        }

        $goodsBrandsModel = new goodsBrands();
        $brands = $goodsBrandsModel->getAllList([
            'status' => 1,

        ], 'id,name,enname', 'isz desc,id asc', '1000')['data']->toArray();


        $goodsCateModel = new goodsCate();
        $wh = [
            'status' => 1,
        ];

        $cate = $goodsCateModel->getAllList($wh, 'id,pid,name', 'id asc')['data']->toArray();



        //

        $attr = GoodsAttrTplService::list();

        $labelModel = new UserLabel();
        $labelList = $labelModel->getAllList([], 'id value,name', 'id asc')['data'];

        $shippingTemplatesModel = new ShippingTemplates();
        $list = array_map(function ($t) {
            return ['id' => intval($t['id']), 'name' => '配送区 ' . intval($t['id'])];
        }, $shippingTemplatesModel->getAllList([], 'id,regions', 'id asc')['data']->toArray());

        $baseConf = getConfByType('base');

        return [
            'rule' => $rule,
            'cate' => makeTree($cate),
            'brands' => $brands,
            'attr' => $attr,
            'label' => $labelList,
            'tpl' => $list,
            // 批量价格系数（与后台编辑器同一口径，来自「设置-基础」）
            'price1' => $baseConf['price1'] ?? 1,
            'price100' => $baseConf['price100'] ?? 1,
            'price1000' => $baseConf['price1000'] ?? 1,
            'price10000' => $baseConf['price10000'] ?? 1
        ];
    }


    /**
     * 删除商品
     * @param string $id
     * @return array
     */
    public function delGoods(string $id): array
    {
        bumpCateCache();
        $res = $this->goodsModel->updateByWhere([
            'is_show' => 2,
            'is_del' => 1
        ], [
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', 'in', $id]
        ]);

        add_seller_log($this->sellerBase['seller_id'], $id, 13 );

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 恢复商品
     * @param string $id
     * @return array
     */
    public function recover(string $id) : array
    {
        $res = $this->goodsModel->updateByWhere([
            'is_del' => 2
        ], [
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', 'in', $id]
        ]);

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 重新提审商品
     * @param int $id
     * @return array
     */
    // submitGoods：商户把「审核拒绝」的商品重新提审；重置为待审核+下架并清空上次拒绝理由，避免带着旧备注进入下一轮
    public function submitGoods(int $id): array
    {
        // 先确认这些 id 里确实有「审核拒绝」的商品，防止已通过/待审商品被误重置
        $count = Db::name('goods')->where('seller_id', $this->sellerBase['seller_id'])
            ->where('id', 'in', $id)->where('status', 3)->count();
        // 没有可提审的商品就直接返回提示，不写库
        if (!$count) {
            return dataReturn(-1, '仅审核未通过的商品可重新提审');
        }
        // 写回四个字段：恢复未删除、状态回到待审、强制下架、清掉上一次的拒绝理由
        $res = $this->goodsModel->updateByWhere([
            'is_del'  => 2,
            'status'  => 1,
            'is_show' => 2,
            'remark'  => '',
        ], [
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', 'in', $id],
            ['status', '=', 3],
        ]);
        // 覆盖提示文案，让用户知道只是提交、不是立即生效
        $res['msg'] = '已提交审核，请等待运营审核';
        return $res;
    }

    /**
     * 检测资源的合法性
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function checkParam(array $param, string $mode): array
    {
        if (empty($param['cate_id'])) {
            return dataReturn(-1, "请选择商品分类", 1);
        }

        if (empty($param['name'])) {
            return dataReturn(-2, "请输入商品名称", 1);
        }


        if (empty($param['slider_image'])) {
            return dataReturn(-4, "请选择商品图", 1);
        }



        // 运费配置统一校验：freight 枚举、固定运费金额、模板归属、重量/体积计量
        $goodsGuard = \app\common\service\FreightGoodsGuardService::check(
            $param,
            intval($this->sellerBase['seller_id'] ?? 0)
        );
        if ($goodsGuard['code'] != 0) {
            return dataReturn($goodsGuard['code'], $goodsGuard['msg'], 4);
        }

        // SKU 在同一商户内唯一（只在新增时校验，避免历史重复数据导致老商品无法编辑）
        $sku = trim((string) ($param['sku'] ?? ''));
        if ($mode === 'add' && $sku !== '') {
            $exists = Db::name('goods')
                ->where('seller_id', $this->sellerBase['seller_id'])
                ->where('sku', $sku)
                ->where('is_del', 2)
                ->value('id');
            if ($exists) {
                return dataReturn(-11, "料号 {$sku} 已存在，请更换", 1);
            }
        }

        // 商品参数校验
        /*   if (!empty($param['attr_tpl_id']) || (isset($param['attr_item']) && !empty(array_filter($param['attr_item'])))) {

               if (count($param['attr_item']) != count(array_filter($param['attr_item']))) {
                   return dataReturn(-9, "商品参数名存在空值，请认真检查", 5);
               }

               if (count($param['attr_value']) != count(array_filter($param['attr_value']))) {
                   return dataReturn(-10, "商品参数值存在空值，请认真检查", 5);
               }
           }
           */



        return dataReturn(0);
    }

    /**
     * 处理基础信息
     * @param array $param
     * @param string $mode
     * @return array
     */

    private function dealBase(array $param, string $mode ): array
    {
        $goodsModel = new Goods();


        if (isset($param['sku'])) {
            $param['code'] = getEnFirstChars($param['sku']);
        } else {
            $param['code'] = '';
        }


        if (isset($param['rsku'])) {
            $rsku = '|' . str_replace("\n", '|', $param['rsku']) . '|';
        } else {
            $rsku = '';
        }

        // 分类：生成主分类与全量分类数组（cate_ids）
        $cateArr = (!empty($param['cate_id']) && is_array($param['cate_id'])) ? $param['cate_id'] : [];
        $cateData = buildGoodsCateIds($cateArr);




        $baseParam = [
            'type' => $param['type'] ?? 1,
            'name' => $param['name'] ?? '',
            'sub_name' => $param['sub_name'] ?? '',
            'sku' => $param['sku'] ?? '',
            'caizhi' => $param['caizhi'] ?? '',
            'osku' => $param['osku'] ?? '',
            'cate_id' => $cateData['cate_id'],
            'cate_pid' => $cateData['cate_pid'],
            'cate_ids' => $cateData['cate_ids'],
            'brand_id' => $param['brand_id'] ?? 0,
            'unit' => 'PCS',
            'slider_image' => json_encode($param['slider_image'] ?? [], JSON_UNESCAPED_SLASHES),
            'img3dlist' => json_encode($param['img3dlist'] ?? [], JSON_UNESCAPED_SLASHES),
            'video_src' => $param['video_src'] ?? '',
            'is_show' => $param['is_show'] ?? 1,
            'gid' => isset($param['gid']) ? $param['gid'] : 0,
            'rsku' => $rsku,
            'logoimg' => $param['logoimg'] ?? '',
            'epdf' => $param['epdf'] ?? '',
            'ppdf' => $param['ppdf'] ?? '',
            'img2d' => $param['img2d'] ?? '',
            'img3d' => $param['img3d'] ?? '',
            'sgsimg' => $param['sgsimg'] ?? '',
            'comimg' => $param['comimg'] ?? '',
            'seller_id' => $this->sellerBase['seller_id'],
            'create_time' => now(),
            'update_time' => now(),
            'listprice' => json_encode($param['listprice'] ?? []),
            'pin' => json_encode($param['pin'] ?? []),
            'isxian' => $param['isxian'] ?? 0,
            'isbrand' => $param['isbrand'] ?? 0,
            'bzs' => $param['bzs'] ?? '',
            'bzdw' => $param['bzdw'] ?? '',
            'glm' => $param['glm'] ?? '',
            'is_copy' => $param['is_copy'] ?? 0,
            'is_edit' => $param['is_edit'] ?? 0,
            'is_open' => $param['is_open'] ?? 0,
            'shudi' => $param['shudi'] ?? 0,
            'zhekou' => $param['zhekou'] ?? 1,
            'stock' => $param['stock'] ?? 0,
            'price' => $param['price'] ?? 0,
            'highest_price' => $param['highest_price'] ?? 0,
            'moq' => $param['moq'] ?? 0,
            'original_price' => $param['original_price'] ?? 0,
            'cost_price' => $param['cost_price'] ?? 0,
            'spu' => $param['spu'] ?? 0,
            'weight' => $param['weight'] ?? 0,
            'volume' => $param['volume'] ?? 0,
            'scmoq' => $param['scmoq'] ?? 0,
            'sales' => $param['sales'] ?? 0,
            'views' => $param['views'] ?? 0,
            // 以下为 sp_goods 中 NOT NULL 且无默认值的列：新库 sql_mode 为严格模式，不显式赋值会报 1364
            'rule' => $param['rule'] ?? '',
            'beizhu' => $param['beizhu'] ?? '',
            'sort' => $param['sort'] ?? 0,
            'is_free' => $param['is_free'] ?? 0,
            'min_quantity' => $param['min_quantity'] ?? 0,
            'wprice' => $param['wprice'] ?? 0,
            'promotion_ctime' => $param['promotion_ctime'] ?? '',
            'promotion_dtime' => $param['promotion_dtime'] ?? '',
            'wholesale_note' => $param['wholesale_note'] ?? '',
        ];

        // addAuditFields：新增商品强制置为待审核+下架；编辑时完全不写 status/is_show，保留商户原有上下架状态
        if ($mode === 'add') {
            // 新增时不写库默认审核状态，必须显式置 1（1=待审核），后台审核通过后才变 2
            $baseParam['status'] = 1;
            // 强制下架：即使表单传了「立即上架」也忽略，审核通过由后台 examine() 统一上架
            $baseParam['is_show'] = 2;
        }

        // 资料 PDF 双字段对齐：编辑器只维护 ppdf，epdf 由它派生（空值时互相回填，避免历史值被清空）
        if (!empty($baseParam['ppdf'])) {
            $baseParam['epdf'] = $baseParam['ppdf'];
        } elseif (!empty($baseParam['epdf'])) {
            $baseParam['ppdf'] = $baseParam['epdf'];
        }


        if ($mode == 'edit') {

            unset($baseParam['create_time']);

            $oldData = Db::name('goods')->where('id', $param['id'])->find();



            $baseParam['update_time'] = now();
            $res = $goodsModel->updateById($baseParam, $param['id']);
            $goodsId = $param['id'];
            if( $oldData ){
                $changes = $this->compareGoodsChanges($oldData, $baseParam);
                if (!empty($changes)) {
                    foreach ($changes as $change) {
                        add_seller_log(
                            $this->sellerBase['seller_id'],
                            $goodsId,
                            $change['type'],
                            $change['content']
                        );
                    }
                }
            }


        } else {
            $res = $goodsModel->insertOne($baseParam);

            $goodsId = $res['data'];


        }

        return $res;
    }


    /**
     * 处理规则数据
     * @param array $param
     * @param string $mode
     * @return array
     */

    private function dealRule(array $param, string $mode): array
    {


        $value = new GoodsRuleValue();
        $values = new GoodsRuleValues();
        $tpl = new GoodsRuleTpl();



        $ids = $param['rule_ids'] ?? [];
        $goodsId = $param['goods_id'] ?? $param['id'] ?? 0;

        if (!empty($ids)) {
            // 获取所有val_id对应的rule_tpl_id
            $valIds = array_column($ids, 'id');
            $valInfos = $values->field('id, rule_tpl_id, rule_item_id')
                ->whereIn('id', $valIds)
                ->select()
                ->toArray();

            $valInfoMap = array_column($valInfos, null, 'id');


            // 准备要插入的数据
            $addData = [];
            foreach ($ids as $v) {
                if (isset($valInfoMap[$v['id']])) {
                    $val = $valInfoMap[$v['id']];
                    $cid =  $tpl->where('id',$val['rule_tpl_id'])->value('cid');
                    $addData[] = [
                        'category_id' => $cid?$cid:$param['cate_id'][0][0],
                        'goods_id' => $goodsId,
                        'tpl_id' => $val['rule_tpl_id'],
                        'item_id' => $val['rule_item_id'],
                        'val_id' => $v['id'],
                        'val_name' => $v['name']
                    ];
                }
            }

            if ($mode == 'add') {
                // 初次添加，直接插入所有数据
                if (!empty($addData)) {
                    $res =  $value->insertAll($addData);
                }
            } elseif ($mode == 'edit') {
                // 编辑模式，先删除再插入
                // 获取当前商品已有的所有val_id
                $existingValIds = $value->where(['goods_id' => $goodsId])->column('val_id');
                $newValIds = array_column($ids, 'id');
                $tplid = $value->where(['goods_id'=>$goodsId])->value('tpl_id');
                if($tplid !== ($param['gid'] ?? 0)){
                    $value->where(['goods_id' =>$goodsId,'tpl_id'=>$tplid])->delete();

                }

                // 删除不再需要的数据
                $valIdsToDelete = array_diff($existingValIds, $newValIds);
                if (!empty($valIdsToDelete)) {
                    $value->where(['goods_id' => $goodsId])
                        ->whereIn('val_id', $valIdsToDelete)
                        ->delete();
                }

                // 插入新数据（只插入不存在的）
                if (!empty($addData)) {
                    // 过滤掉已存在的数据
                    $existingValIds = $value->where(['goods_id' => $goodsId])->column('val_id');
                    $filteredAddData = array_filter($addData, function($item) use ($existingValIds) {
                        return !in_array($item['val_id'], $existingValIds);
                    });

                    if (!empty($filteredAddData)) {
                        $value->insertAll($filteredAddData);

                    }
                }

            }

        }



        return dataReturn(0);
    }



    /**
     * 处理商品详情
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function dealContent(array $param, string $mode): array
    {
        // 图文详情已并入 sp_goods.content
        $res = $this->goodsModel->updateById([
            'content' => $param['content']
        ], $param['goods_id']);

        if ($res['code'] != 0) {
            return $res;
        }

        return dataReturn(0);
    }

    /**
     * 处理物流信息
     * @param array $param
     * @return array
     */
    private function dealExpress(array $param): array
    {
        $freightMap = [
            'freight' => $param['freight'] ?? 0,
            'postage' => $param['postage'] ?? '',
            'shipping_tpl_id' => $param['shipping_tpl_id'] ?? 0
        ];

        $res = $this->goodsModel->updateById($freightMap, $param['goods_id']);
        if ($res['code'] != 0) {
            return $res;
        }

        return dataReturn(0);
    }

    /**
     * 处理其他数据
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function dealOther(array $param, string $mode): array
    {
        $otherMap = [
            'seo_title' => $param['seo_title'] ?? '',
            'seo_keywords' => $param['seo_keywords'] ?? '',
            'seo_desc' => $param['seo_desc'] ?? '',
            'is_hot' => $param['is_hot'] ?? 2,
            'is_recommend' => $param['is_recommend'] ?? 2,
            'is_new' => $param['is_new'] ?? 2,
            'is_free' => $param['is_free'] ?? 0,
            'is_discount' => $param['is_discount'] ?? 0,
            'user_label' => $param['label_id'] ?? ''
        ];

        $res = $this->goodsModel->updateById($otherMap, $param['goods_id']);
        if ($res['code'] != 0) {
            return $res;
        }

        // 属性已并入 sp_goods.attrs（JSON 数组）：编辑器只提交规格项没覆盖到的「附加参数」
        $attrList = [];
        if (!empty($param['attr_tpl_id']) || (isset($param['attr_item']) && !empty(array_filter($param['attr_item'])))) {
            foreach ($param['attr_item'] as $key => $vo) {
                $attrList[] = [
                    'name' => $vo,
                    'value' => $param['attr_value'][$key],
                ];
            }
        }

        // 规格是唯一真源，attrs 是它的物化投影：规格派生行 + 附加参数，随规格保存一起写回。
        // 编辑器没提交附加参数时保留库里已有的额外行，避免被清掉。
        $gid = (int) $param['goods_id'];
        $projected = array_key_exists('attr_item', $param)
            ? (goodsAttrRows([$gid], [$gid => $attrList], true, true)[$gid] ?? [])
            : (goodsAttrRows([$gid], [], true, true)[$gid] ?? []);

        $res = $this->goodsModel->updateById([
            'attrs' => $projected ? json_encode($projected, JSON_UNESCAPED_UNICODE) : null
        ], $param['goods_id']);
        if ($res['code'] != 0) {
            return $res;
        }

        // 「包装/方式」再镜像一行到规格勾选表（分类页筛选/计数只认 sp_goods_rule_selected，真源是 bzdw）
        syncGoodsPackRule($gid);

        // 「品牌归属地」同理（真源是 shudi，即后台「品牌属地」下拉）
        syncGoodsBrandOriginRule($gid);

        // 维护服务（关联已并入 sp_goods.ensure_ids）
        if (!empty($param['ensure'])) {
            $res = $this->goodsModel->updateById([
                'ensure_ids' => json_encode(array_values(array_map('intval', $param['ensure'])))
            ], $param['goods_id']);
            if ($res['code'] != 0) {
                return $res;
            }
        }

        return dataReturn(0);
    }

    /**
     * 生成卡密
     * @param array $cardForm
     * @param int $goodsId
     * @param string $mode
     * @return array
     */
    protected function makeCardSecret(array $cardForm, int $goodsId, string $mode) : array
    {
        $goodsCardModel = new GoodsCard();
        if ($mode == 'add') {

            $goodsCard = [];
            // 固定卡密
            if ($cardForm['type'] == 1) {
                for ($i = 0; $i < $cardForm['num']; $i++) {
                    $goodsCard[] = [
                        'goods_id' => $goodsId,
                        'card_no' => $cardForm['card_no'],
                        'card_secret' => $cardForm['card_secret'],
                        'status' => 1,
                        'create_time' => now()
                    ];
                }
            } else { // 一次一密

                $data = array_filter(explode(PHP_EOL, $cardForm['card_no_list']));
                foreach ($data as $vo) {
                    $arr = explode(',', $vo);
                    $goodsCard[] = [
                        'goods_id' => $goodsId,
                        'card_no' => (count($arr) == 2) ? $arr[0] : '',
                        'card_secret' => (count($arr) == 2) ? $arr[1] : $arr[0],
                        'status' => 1,
                        'create_time' => now()
                    ];
                }
            }

            $goodsCardModel->insertAll($goodsCard);
        }

        return dataReturn(0);
    }

    /**
     * 统计各类商品的数量
     * @return array
     * @throws DbException
     */
    private function calcGoodsNum()
    {
        // 正在销售的数量
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['is_show', '=', 1];
        $where[] = ['is_del', '=', 2];
        $where[] = ['status', '=', 2];

        $sellNum = $this->goodsModel->where($where)->count('id');

        // 库存中的数量
        $where = [];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['is_show', '=', 2];
        $where[] = ['is_del', '=', 2];
        $where[] = ['status', '=', 2];
        $storeNum = $this->goodsModel->where($where)->count('id');

        // 警告的数量
        $where = [];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] = ['stock', '<', 10]; // todo 预警动态
        $where[] = ['status', '=', 2];
        $warningNum = $this->goodsModel->where($where)->count('id');

        // 回收站中的数量
        $where = [];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['is_del', '=', 1];
        $delNum = $this->goodsModel->where($where)->count('id');

        // 审核中的数量
        $where = [];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['status', '=', 1];
        $where[] = ['is_del', '=', 2];
        $checkNum = $this->goodsModel->where($where)->count('id');

        // 审核拒绝的数量
        $where = [];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        $where[] = ['status', '=', 3];
        $where[] = ['is_del', '=', 2];
        $denyNum = $this->goodsModel->where($where)->count('id');

        return compact('sellNum', 'storeNum', 'warningNum', 'delNum', 'checkNum', 'denyNum');
    }

    private function censusNum(Goods $goodsModel)
    {
        /* return [
             'selling' => $goodsModel->where([
                 ['is_show', '=', 1],
                 ['is_del', '=', 2]
             ])->count('id'),
             'store' => $goodsModel->where([
                 ['is_show', '=', 2],
                 ['is_del', '=', 2],
                 ['status', '=', 2]
             ])->count('id'),
             'check' => $goodsModel->where([
                 ['is_show', '=', 2],
                 ['is_del', '=', 2],
                 ['status', '=', 1]
             ])->count('id'),
             'refuse' => $goodsModel->where([
                 ['is_show', '=', 2],
                 ['is_del', '=', 2],
                 ['status', '=', 3]
             ])->count('id')
         ];*/

        $goodsModel = new Goods();
        // 正在销售的数量

        $where[] = ['is_show', '=', 1];
        $where[] = ['is_del', '=', 2];
        $where[] = ['status', '=', 2];

        $where[]=['seller_id','=',$this->sellerBase['seller_id']];

        $sellNum = $goodsModel->where($where)->count('id');

        // 库存中的数量
        $where = [];

        $where[] = ['is_show', '=', 2];
        $where[] = ['is_del', '=', 2];
        $where[] = ['status', '=', 2];
        $where[] = ['is_copy', '=', 0];
        $where[]=['seller_id','=',$this->sellerBase['seller_id']];
        $storeNum = $goodsModel->where($where)->count('id');

        // 警告的数量
        $where = [];

        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] = ['stock', '<', 10]; // todo 预警动态
        $where[] = ['status', '=', 2];
        $where[]=['seller_id','=',$this->sellerBase['seller_id']];
        $warningNum = $goodsModel->where($where)->count('id');

        // 回收站中的数量
        $where = [];

        $where[] = ['is_del', '=', 1];
        $where[]=['seller_id','=',$this->sellerBase['seller_id']];
        $delNum =$goodsModel->where($where)->count('id');

        // 审核中的数量
        $where = [];

        $where[] = ['status', '=', 1];
        $where[] = ['is_del', '=', 2];
        $where[]=['seller_id','=',$this->sellerBase['seller_id']];
        $checkNum = $goodsModel->where($where)->count('id');

        // 审核拒绝的数量
        $where = [];

        $where[] = ['status', '=', 3];
        $where[] = ['is_del', '=', 2];
        $where[]=['seller_id','=',$this->sellerBase['seller_id']];
        $denyNum = $goodsModel->where($where)->count('id');

        return compact('sellNum', 'storeNum', 'warningNum', 'delNum', 'checkNum', 'denyNum');


    }
    /**
     * 选择产品生成海报
     * @param $id
     */
    public  function getPoster($id){


        $goodsModel = new Goods();
        $str = implode(',',$id);

        $goodslist = $goodsModel->whereIn('id',$str)->order('id desc')->limit(63)->select()->each(function ($item) {
            $item->slider_image = json_decode($item->slider_image, true)['0'];
            //  $item->listprice = json_decode($item->listprice, true);
        });
        ;
        return dataReturn(0, 'success',[
            'list'=>$goodslist->toArray()
        ]);

    }

    /**
     * 彻底删除商品
     * @param string $id
     * @return array
     */
    public function delRealGoods($id): array
    {
        $goodsModel = new GoodsModel();
        $val = new GoodsRuleValue();

        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $id))));
        if (empty($ids)) {
            return dataReturn(-1, '请选择要删除的商品');
        }

        $rows = $goodsModel->whereIn('id', $ids)
            ->where('seller_id', $this->sellerBase['seller_id'])
            ->field('id,sku')
            ->select()
            ->toArray();

        $res = ['code' => 0];
        foreach ($rows as $row) {
            $res = $goodsModel->delBywhere([
                'id' => $row['id'],
                'seller_id' => $this->sellerBase['seller_id']
            ]);
            if ($res) {
                $val->delByWhere(['goods_id' => $row['id']]);
            }
            Db::name('seller_log')->where('goods_id', $row['id'])->delete();
            add_seller_log($this->sellerBase['seller_id'], $row['id'], 16, '', $row['sku']);
        }

        $res['msg'] = '操作成功';
        return $res;
    }

    public function clearGoods($id){

        $val = new GoodsRuleValue();
        $goodsModel = new GoodsModel();

        foreach ($id as $ids){
            $res = $goodsModel->delBywhere(['id'=>$ids,'seller_id'=>$this->sellerBase['seller_id'] ]);
            if($res){
                $val->delByWhere(['goods_id'=>$ids]);
            }
        }


        $res['msg'] = '操作成功';
        return $res;

    }

    /**
     * 比对商品数据变动
     * @param array $oldData 原始数据
     * @param array $newData 新数据
     * @return array
     */
    private function compareGoodsChanges(array $oldData, array $newData): array
    {
        $changes = [];

        // 字段与操作类型的映射
        $fieldTypeMap = [
            'price' => 1,        // 修改价格
            'ppdf' => 2,         // 修改工程图
            'slider_image' => 3,         // 修改商品图
            'img2d' => 4,        // 修改2D图
            'img3d' => 5,        // 修改3D图
            'sgsimg' => 6,       // 修改完整sgs
            'comimg' => 7,       // 修改承诺书
            'stock' => 8,        // 修改库存
            'bzdw' => 9,         // 修改包装方式
            'bzs' => 10,         // 修改最小包装数
            'original_price' => 11, // 修改交期
            'moq' => 12,         // 修改最小起订量
            'is_show' => [14, 15], // 下架产品/上架产品
        ];

        // 调试信息：记录所有变动的字段
        $changedFields = [];

        foreach ($fieldTypeMap as $field => $type) {
            if (array_key_exists($field, $newData)) {
                $oldValue = $oldData[$field] ?? '';
                $newValue = $newData[$field] ?? '';

                // 处理上下架状态
                if ($field === 'is_show') {
                    if ($oldValue != $newValue) {
                        $logType = ($newValue == 2) ? 14 : 15; // 2:下架, 其他:上架
                        $content = $newValue == 2 ? '商品下架' : '商品上架';
                        $changes[] = [
                            'type' => $logType,
                            'content' => $content,
                            'field' => $field
                        ];
                        $changedFields[] = $field;
                    }
                    continue;
                }

                // 普通字段比对 - 严格比较值的变化
                if ($this->isValueChanged($oldValue, $newValue)) {
                    $changes[] = [
                        'type' => is_array($type) ? $type[0] : $type,
                        'content' => $this->generateChangeContent($field, $oldValue, $newValue),
                        'field' => $field
                    ];
                    $changedFields[] = $field;
                }
            }
        }

        return $changes;
    }

    /**
     * 判断值是否真正发生变化
     * @param mixed $oldValue
     * @param mixed $newValue
     * @return bool
     */
    private function isValueChanged($oldValue, $newValue): bool
    {
        // 处理空值情况
        $oldValue = $oldValue === null ? '' : $oldValue;
        $newValue = $newValue === null ? '' : $newValue;

        // 处理数字和字符串的对比
        if (is_numeric($oldValue) && is_numeric($newValue)) {
            return floatval($oldValue) != floatval($newValue);
        }

        // 字符串对比
        return strval($oldValue) !== strval($newValue);
    }

    /**
     * 生成变动内容描述
     * @param string $field 字段名
     * @param mixed $oldValue 旧值
     * @param mixed $newValue 新值
     * @return string
     */
    private function generateChangeContent(string $field, $oldValue, $newValue): string
    {
        $fieldNames = [
            'price' => '价格',
            'ppdf' => '工程图',
            'slider_image' => '商品图',
            'img2d' => '2D图',
            'img3d' => '3D图',
            'sgsimg' => 'SGS证书',
            'comimg' => '承诺书',
            'stock' => '库存',
            'bzdw' => '包装方式',
            'bzs' => '最小包装数',
            'original_price' => '交期',
            'moq' => '最小起订量',
        ];

        $fieldName = $fieldNames[$field] ?? $field;

        // 处理空值显示
        $oldValueDisplay = $this->formatValueForDisplay($oldValue);
        $newValueDisplay = $this->formatValueForDisplay($newValue);

        // 处理文件类型的变动
        if (in_array($field, ['epdf', 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg'])) {
            if (empty($oldValue) && !empty($newValue)) {
                return "上传{$fieldName}";
            } elseif (!empty($oldValue) && empty($newValue)) {
                return "删除{$fieldName}";
            } else {
                return "修改{$fieldName}";
            }
        }

        // 处理数值类型的变动
        if (in_array($field, ['price', 'stock', 'bzs', 'moq'])) {
            return "{$fieldName}从 {$oldValueDisplay} 修改为 {$newValueDisplay}";
        }

        // 处理文本类型的变动
        return "{$fieldName}从 '{$oldValueDisplay}' 修改为 '{$newValueDisplay}'";
    }

    /**
     * 格式化值用于显示
     * @param mixed $value
     * @return string
     */
    private function formatValueForDisplay($value): string
    {
        if ($value === null || $value === '') {
            return '空';
        }
        return (string)$value;
    }

}