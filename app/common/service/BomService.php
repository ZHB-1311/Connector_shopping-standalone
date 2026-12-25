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
use app\common\model\goods\GoodsBrands;
use app\common\model\goods\GoodsCate;
use think\facade\Db;
use app\common\model\system\Bom;
use app\common\model\system\BomTemp;
use app\common\model\system\BomTempList;
use app\common\service\CartService;
use Exception;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class BomService
{


    public function bomTemp($oname, $file, $uid = 0)
    {
        $sessionId = session_id() ?: '';
        $bomModel = new Bom();
        $bomTempModel = new BomTemp();


        $uniqueId = uniqid(md5(uniqid(rand(), true)), true);

        $pam = [
            'uid' => $uid,
            'name' => $oname,
            'url' => $file,
            'sessionid' => $sessionId,
            'bh' => $uniqueId,
            'create_time' => now()
        ];

        $res = $bomTempModel->insertOne($pam);

        // insertOne 返回 dataReturn 数组：只有 code=0 才算登记成功，
        // 否则把失败当成功会让前端拿着一个查不到的 bh 去跳转
        if (is_array($res)) {
            if (($res['code'] ?? -1) === 0) {
                return $uniqueId;
            }
            return false;
        }

        return $res ? $uniqueId : false;
    }


    public function detali($bomname)
    {


    }

    /**
     * 添加Bom 单
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function addBom(array $param, $bh): array
    {

        try {
            $uid = session('home_user_id') ?? 0;
            //已登录
            $goodsModel = new Goods();
            $goodsBrands = new GoodsBrands();
            $boomTempListModel = new BomTempList();

            $list = $alist= [];
            $ni = 0;
            $m1 = 0;
            $m2 = 0;
            $keys=0;

            $count = 0;
            $list1 = [];
            foreach ($param as $k => $v) {
                // 空白/纯提示行跳过：旧模板说明文字常写在表格底部，会把它们当物料匹配出「无匹配」行
                $rawSku = trim((string)($v['sku'] ?? ''));
                $rawArr = trim((string)($v['arr'] ?? ''));
                $rawNum = trim((string)($v['num'] ?? ''));
                // 整行三个字段都空时直接丢弃（只有备注列也可能被 Excel 当有效行）
                if ($rawSku === '' && $rawArr === '' && $rawNum === '') {
                    continue;
                }
                // 说明/提示行识别：型号列以「数字+顿号/点/括号」开头，或含「请删除/示例/为二选一」字样，
                // 这类行是模板底的注释文字，不是物料（即使 Excel 把用量填成了 1 也一律丢掉）
                $looksLikeNote = (bool) preg_match('/^[0-9]+\s*[、.．)）]/u', $rawSku)
                    || strpos($rawSku, '请删除') !== false
                    || strpos($rawSku, '示例') !== false
                    || strpos($rawSku, '为二选一') !== false;
                if ($looksLikeNote) {
                    continue;
                }
                $count++;
                $keys++;
                $list[$k]['cont'] = $v;
                // 需求型号/规格：主匹配词为型号列；型号为空时（旧模板允许只填参数描述）退回参数列作为匹配词
                $kw = $rawSku !== '' ? $rawSku : $rawArr;
                if ($kw === '') {
                    continue;
                }
                $arr = $rawArr;
                $matchNum = intval($v['num'] ?? 1);
                if ($matchNum < 1) {
                    $matchNum = 1;
                }
                $bwhere = [];
                if (!empty($v['brand'])) {
                    // TP8 的 whereOr(数组) 会被渲染成 AND，必须用标量三参形式
                    $bn = $goodsBrands->field('id')
                        ->where('name', '=', $v['brand'])
                        ->whereOr('enname', '=', $v['brand'])
                        ->find();
                    if ($bn) {
                        $bn = $bn->toArray();
                        $bwhere[] = ['brand_id', '=', $bn['id']];
                    }
                }

                // 第一步：精确匹配（型号主词命中 sku；若未命中且参数列有值再尝试 rule 精确命中）
                $alist = $goodsModel
                    ->field('id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price')
                    ->where($bwhere)
                    ->where('sku', '=', $kw)
                    ->order('id desc')
                    ->limit(1)->select()->toArray();
                if (!$alist && $arr !== '' && $arr !== $kw) {
                    $alist = $goodsModel
                        ->field('id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price')
                        ->where($bwhere)
                        ->where('rule', '=', $arr)
                        ->order('id desc')
                        ->limit(1)->select()->toArray();
                }
                $match = 0; // 0=无匹配 1=完全匹配 2=待确认
                if ($alist) {
                    $nlist = $alist;
                    $match = 1;
                } else {
                    // 第二步：模糊匹配（sku 或 rule 包含匹配词；闭包包住 OR，避免 TP8 把 whereOr 变 AND）
                    $nlist = $goodsModel
                        ->field('id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price')
                        ->where(function ($q) use ($kw, $arr) {
                            $q->where('sku', 'like', '%' . $kw . '%')
                                ->whereOr('rule', 'like', '%' . $kw . '%');
                            // 型号和参数都填了但型号没命中时，再用参数补一次模糊匹配
                            if ($arr !== '' && $arr !== $kw) {
                                $q->whereOr('sku', 'like', '%' . $arr . '%')
                                    ->whereOr('rule', 'like', '%' . $arr . '%');
                            }
                        })
                        ->where($bwhere)
                        ->order('id desc')
                        ->limit(1)->select()->toArray();
                }
                if ($nlist) {
                    $list[$k]['isn'] = 1;
                    if ($match != 1) {
                        $match = 2; // 模糊命中 → 待确认
                    }
                    $nlist[0] = $this->foramData($goodsBrands, $nlist[0], $matchNum);
                    $list[$k]['count'] = count($nlist);
                    $list[$k]['list'] = $nlist[0];
                    $list[$k]['match'] = $match;
                    if ($match == 1) {
                        $m1++;
                    } else {
                        $m2++;
                    }
                } else {
                    $list[$k]['isn'] = 0;
                    $list[$k]['match'] = 0;
                    $list[$k]['list'] = '无法匹配型号， 请修改需求型号/参数';
                    $ni++;
                }
                $list[$k]['keys'] = $keys;
            }



            $list1['count'] = $count;
            $list1['neirong'] = $list;
            $list1['match1count'] = $m1;
            $list1['match2count'] = $m2;
            $list1['match0count'] = $ni;



            if ($list) {
                return $list1;
            }

            return [];


        } catch (Exception $e) {

            return dataReturn(-5, $e->getMessage());
        }
    }


    /**
     * @param $key
     * @param $num
     * @param $brand
     * @param $pid
     * @param $limit
     * @return array
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function searchBom($key, $num, $brand, $pid, $limit)
    {
        $goodsModel = new Goods();
        $goodsBrands = new GoodsBrands();
        $bwhere = [];
        if ($brand) {
            // 标量 whereOr 才能按 name/enname 任一命中；find() 可能返回 null，先判空
            $bn = $goodsBrands->field('id')
                ->where('name', '=', $brand)
                ->whereOr('enname', '=', $brand)
                ->find();
            if ($bn) {
                $bn = $bn->toArray();
                $bwhere[] = ['brand_id', '=', $bn['id']];
            }
        }


        $awhere[] = ['sku', '=',   $key ];
        $alist = $goodsModel
            ->field('id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price')
            ->where($bwhere)
            ->where($awhere)
            ->order('id desc')
            ->limit($limit)->select()->toArray();

        if($alist){

            $nlist = $alist;

            foreach ($nlist as $k => $v) {
                $nlist[$k]['match']=1;
            }

        }else{


            // 闭包包住 OR，避免 TP8 把 whereOr(数组) 渲染成 AND
            $nlist = $goodsModel
                ->field('id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price')
                ->where(function ($q) use ($key) {
                    $q->where('sku', 'like', '%' . $key . '%')
                        ->whereOr('rule', 'like', '%' . $key . '%');
                })
                ->where($bwhere)
                ->order('id desc')
                ->limit($limit)->select()->toArray();
            foreach ($nlist as $k => $v) {
                $nlist[$k]['match']=0;
            }
        }
        if ($nlist) {
            $list['isn'] = 1;
            foreach ($nlist as $k => $v) {
                $nlist[$k] = $this->foramData($goodsBrands, $nlist[$k], $num);

            }
            //把pid放第一

            if ($pid > 0) {
                $temarray = [];
                foreach ($nlist as $key => $val) {

                    if ($key == 0) {
                        $temarray = $val;
                    }

                    if ($val['id'] == $pid) {
                        $nlist[$key] = $temarray;
                        $nlist[0] = $val;
                    }

                }

            }


            $list['list'] = $nlist;

        } else {
            $list['isn'] = 0;
            // 返回空数组而不是提示字符串：前端直接 v-for 遍历 list，字符串会被拆成单字渲染
            $list['list'] = [];


        }


        return $list;


    }

    /**
     * 格式化数据
     * @param $goodsBrands
     * @param $arr
     * @param $num
     * @return mixed
     */
    public function foramData($goodsBrands, $arr, $num)
    {
        


        $listprice = json_decode($arr['listprice'], true);
     


        // 品牌：seller_id → sp_seller.code（简码如 FH）；查不到直接给 ---，不回退旧品牌名
        $sellerCode = !empty($arr['seller_id']) ? Db::name('seller')->where('id', $arr['seller_id'])->value('code') : '';
        $arr['brandname'] = $sellerCode ?: '---';

        // 分类：按 cate_id 反查 sp_goods_cate，取自身 + 父级拼「一级/二级」；一级商品只显示自己
        $cateName = '';
        if (!empty($arr['cate_id'])) {
            $cate = GoodsCate::field('id,pid,name')->where('id', $arr['cate_id'])->find();
            if ($cate) {
                $cateName = $cate['name'];
                if (!empty($cate['pid'])) {
                    $pname = GoodsCate::where('id', $cate['pid'])->value('name');
                    if ($pname) {
                        $cateName = $pname . '/' . $cateName;
                    }
                }
            }
        }
        $arr['catename'] = $cateName ?: '---';

        // 参数：sp_goods.attrs 的 JSON [{name,value}] 解析成「名称：值」，每 3 个拼一行用竖线分隔
        $attrs = json_decode($arr['attrs'] ?? '[]', true);
        $attrPairs = [];
        if (is_array($attrs)) {
            foreach ($attrs as $a) {
                $n = trim((string) ($a['name'] ?? ''));
                $v = trim((string) ($a['value'] ?? ''));
                if ($n !== '' && $v !== '') {
                    $attrPairs[] = $n . '：' . $v;
                }
            }
        }
        // 每 3 个属性拼一行、行内用 | 分隔；前端 v-for 每行渲染一个 div，无需改模板
        $arr['attrrows'] = array_map(
            fn($group) => implode(' | ', $group),
            array_chunk($attrPairs, 3)
        );

        // 图片地址：优先 logoimg，回退轮播首图，统一走水印/缩略图规则，供「图片」列展示
        $arr['imgurl'] = goods_display_img($arr['logoimg'] ?? '', $arr['slider_image'] ?? '');

        if ($arr['moq'] > $num) {
            $arr['moqnote'] = '起订量限制';
            $arr['goods_num']=$arr['moq'];
              $num = $arr['moq'];

        } else {
            $arr['moqnote'] = '';
            $arr['goods_num']=$num;
          
        }

//        if ($listprice) {
//            foreach ($listprice as $kv => $vv) {
//                $nnm = str_replace('+', "", $vv['num']);
//                $listprice[$kv]['number'] = $arr['goods_num'];
//
//                if ($num >= $nnm) {
//                    $arr['cprice'] = $vv['price'] == 0 ? $arr['price'] : $vv['price'];
//                    $arr['zprice'] = $vv['price'] == 0 ? $arr['price']* $arr['goods_num'] : $vv['price'] * $arr['goods_num'];
//
//                }
//
//            }
//        } else {
//
//            $arr['cprice'] = $arr['price'];
//            $arr['zprice'] = $arr['price'] * $arr['goods_num'];
//        }


        if (is_string($arr['listprice'])) {
            $listprice = json_decode($arr['listprice'], true);
        } else {
            $listprice = $arr['listprice']; // It's already an array
        }
        
      

        if (isset($listprice)) {
            foreach ($listprice as $k => $v) {
                $listprice[$k]['number'] = str_replace('+', "", $v['num']);
            }
        } else {
            $listprice =  dataPrice($arr);
        }
        
      $price=0;
    
      
      
      foreach ($listprice as $k=>$v){
          
            if($v['number'] <= $num){
                $price =    $v['price'] ;
             }
             
        }
        
   
 

 
        $arr['cprice'] = $price;
        $arr['zprice'] = $price * $arr['goods_num'];
      

        if ($arr['stock'] < $arr['goods_num']) {
            $arr['stocknote'] = '库存不足';
        } else {
            $arr['stocknote'] = '';
        }


        $arr['listprice'] = $listprice;
 

        return $arr;


    }


    // addCart：把 BOM 勾选商品逐条加入购物车；任一条失败立即中断，全部成功返回本次行的 cart_id 与实际单价
    public function addCart($array,$uid){
        // 复用购物车的加购逻辑（含起订量/库存/价格校验）
        $cateService = new CartService();
        // 按勾选顺序收集购物车行 id 与按数量算好的实际单价，供前端写结算 state
        $cartIds = [];
        $prices = [];
        foreach ($array as $k=>$v){
            // 单条加购，失败时直接返回错误，避免部分成功却提示全部成功
            $t = $cateService->addCart($v,$uid);
            if (!is_array($t) || ($t['code'] ?? -1) !== 0) {
                return $t;
            }
            // 从本次返回的全量购物车行里，按 goods_id 找到刚加购那一行的 id 与单价
            $rows = $t['data']['cartlist'] ?? [];
            $cartId = 0;
            $price = 0;
            foreach ($rows as $row){
                if (($row['goods_id'] ?? 0) == $v['goods_id']) {
                    $cartId = $row['id'];
                    $price = $row['price'];
                    break;
                }
            }
            // 按顺序记录，0 表示没匹配到（下单后该行无法自动清理购物车）
            $cartIds[] = $cartId;
            $prices[] = $price;
        }
        return dataReturn(0, '加入成功', ['cart_ids' => $cartIds, 'prices' => $prices]);
    }

    public function bomDel($id,$uid)
    {
        $bomtmp = new BomTemp();
        $res = $bomtmp->delByWhere(['bh'=>$id,'uid'=>$uid]);
        $res['msg'] = '操作成功';
        return $res;

    }



}