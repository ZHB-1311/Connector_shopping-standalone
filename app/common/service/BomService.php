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
                $rawName = trim((string)($v['name'] ?? ''));
                $rawArr = trim((string)($v['arr'] ?? ''));
                $rawNum = trim((string)($v['num'] ?? ''));
                // 整行字段都空时直接丢弃（只有备注列也可能被 Excel 当有效行）
                if ($rawSku === '' && $rawName === '' && $rawArr === '' && $rawNum === '') {
                    continue;
                }
                // 说明/提示行识别：型号列以「数字+顿号/点/括号」开头，或料号/型号名称含「请删除/示例/为二选一」字样，
                // 这类行是模板的示例/注释文字，不是物料（即使 Excel 把用量填成了 1 也一律丢掉）
                $looksLikeNote = (bool) preg_match('/^[0-9]+\s*[、.．)）]/u', $rawSku)
                    || strpos($rawSku, '请删除') !== false
                    || strpos($rawSku, '示例') !== false
                    || strpos($rawSku, '为二选一') !== false
                    || strpos($rawName, '请删除') !== false
                    || strpos($rawName, '示例') !== false;
                if ($looksLikeNote) {
                    continue;
                }
                $count++;
                $keys++;
                $list[$k]['cont'] = $v;
                // 料号有值按料号匹配；料号为空才退回参数描述（旧模板允许只填参数）
                $kw = $rawSku !== '' ? $rawSku : $rawArr;
                // 料号和参数都为空、只填了型号名称时：直接用名称匹配，保持无匹配行也不丢
                if ($kw === '' && $rawName !== '') {
                    $kw = $rawName;
                }
                if ($kw === '') {
                    continue;
                }
                $arr = $rawArr;
                $matchNum = intval($v['num'] ?? 1);
                if ($matchNum < 1) {
                    $matchNum = 1;
                }
                // 品牌：按 sp_seller 的 name/fname 模糊匹配成 seller_id 列表；匹配不到就不加品牌条件
                $bwhere = $this->sellerWhere((string)($v['brand'] ?? ''));

                // 料号优先（精确→模糊），没命中再按型号名称匹配；$match 带回 1=完全匹配 2=待确认
                $match = 0; // 0=无匹配
                $nlist = $this->findMatch($goodsModel, $kw, $rawSku !== '' ? $rawName : $kw, $arr, $bwhere, 1, $match);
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
        // 品牌按 sp_seller 的 name/fname 模糊匹配；匹配不到就不加品牌条件
        $bwhere = $this->sellerWhere($brand);

        // 关键词既当料号（精确→模糊）又当型号名称（精确→模糊）去匹配；$m 带回命中方式
        $m = 0;
        $nlist = $this->findMatch($goodsModel, $key, $key, '', $bwhere, $limit, $m);
        foreach ($nlist as $k => $v) {
            $nlist[$k]['match'] = $m === 1 ? 1 : 0;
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

    // 品牌模糊匹配命中的 seller 上限：超过说明关键词太泛（如「电子」命中上千家），直接忽略品牌条件
    const SELLER_MATCH_MAX = 50;

    /**
     * sellerWhere：把模板里填的品牌文本按 sp_seller 匹配成 seller_id 过滤条件。
     * 先 name 模糊匹配，没有再 fname 模糊匹配；都没有（或命中过多）返回 [] 表示不限品牌。
     */
    public function sellerWhere(string $brand): array
    {
        $brand = trim($brand);
        if ($brand === '') {
            return [];
        }
        $ids = Db::name('seller')->where('name', 'like', '%' . $brand . '%')->limit(self::SELLER_MATCH_MAX + 1)->column('id');
        // name 没有命中任何 seller 时再用 fname 模糊匹配一次
        if (empty($ids)) {
            $ids = Db::name('seller')->where('fname', 'like', '%' . $brand . '%')->limit(self::SELLER_MATCH_MAX + 1)->column('id');
        }
        // 没命中 → 忽略品牌；命中过多 → 关键词太泛，同样忽略，避免 IN 几千个 id 拖慢查询
        if (empty($ids) || count($ids) > self::SELLER_MATCH_MAX) {
            return [];
        }
        return [['seller_id', 'in', array_map('intval', $ids)]];
    }

    /**
     * findMatch：按「料号精确 → 参数精确 → 料号模糊 → 型号名称精确 → 型号名称模糊」顺序找商品，
     * 命中即返回。$match 是引用带回的命中方式：1=完全匹配（料号或型号名称完全相等）2=待确认（模糊命中）。
     * @param string $sku  料号（BOM 的料号列 / 搜索关键词）
     * @param string $name 型号名称（BOM 的型号名称列）
     * @param string $arr  参数描述（旧模板兼容）
     * @param array  $bwhere 品牌条件（sellerWhere 的返回值）
     * @param int    $limit 最多返回几条
     */
    public function findMatch($goodsModel, string $sku, string $name, string $arr, array $bwhere, int $limit, ?int &$match): array
    {
        $match = 0;
        $fields = 'id,sku,brand_id,seller_id,cate_id,rule,name,logoimg,slider_image,attrs,listprice,price,highest_price,stock,moq,cost_price';

        // 料号精确：sku 完全相等才算完全匹配
        if ($sku !== '') {
            $alist = $goodsModel->field($fields)->where($bwhere)
                ->where('sku', '=', $sku)
                ->order('id desc')->limit($limit)->select()->toArray();
            if ($alist) {
                $match = 1;
                return $alist;
            }
            // 参数精确（旧模板兼容）：料号没命中且参数列有值时用 rule 精确命中，仍算完全匹配
            if ($arr !== '' && $arr !== $sku) {
                $alist = $goodsModel->field($fields)->where($bwhere)
                    ->where('rule', '=', $arr)
                    ->order('id desc')->limit($limit)->select()->toArray();
                if ($alist) {
                    $match = 1;
                    return $alist;
                }
            }
            // 料号模糊：sku 或 rule 包含料号 → 待确认；闭包包住 OR，避免 TP8 把 whereOr 变 AND。
            // 先走 search_norm 的 ngram 全文索引缩小范围（纯 LIKE 要全表扫 20 万行约 0.6s），再 LIKE 保证是子串命中
            $norm = (string) preg_replace('/[^0-9A-Za-z\p{L}]+/u', '', $sku);
            $query = $goodsModel->field($fields)->where($bwhere)
                ->where(function ($q) use ($sku) {
                    $q->where('sku', 'like', '%' . $sku . '%')
                        ->whereOr('rule', 'like', '%' . $sku . '%');
                });
            // ngram 最小 2 个字符，归一化后不足 2 字符时只能纯 LIKE
            if (mb_strlen($norm, 'UTF-8') >= 2) {
                $query->whereRaw('MATCH(search_norm) AGAINST(? IN BOOLEAN MODE)', ['"' . $norm . '"']);
            }
            $alist = $query->order('id desc')->limit($limit)->select()->toArray();
            if ($alist) {
                $match = 2;
                return $alist;
            }
        }

        // 型号名称：和料号相同时也照常查（一键匹配/更换型号的关键词可能本来就是名称）
        // 不单独跑「name = ?」精确查询（name 无索引，未命中要全表扫约 0.5s）：
        // 只跑一次模糊查询，命中的首行名称与需求完全相等就算完全匹配
        if ($name === '') {
            return [];
        }
        // 走 search_norm 的 ngram 全文索引缩小范围，再用 name LIKE 保证是子串命中
        $norm = (string) preg_replace('/[^0-9A-Za-z\p{L}]+/u', '', $name);
        $query = $goodsModel->field($fields)->where($bwhere)
            ->where('name', 'like', '%' . $name . '%');
        // ngram 最小 2 个字符，归一化后不足 2 字符时只能纯 LIKE
        if (mb_strlen($norm, 'UTF-8') >= 2) {
            $query->whereRaw('MATCH(search_norm) AGAINST(? IN BOOLEAN MODE)', ['"' . $norm . '"']);
        }
        $alist = $query->order('id desc')->limit($limit)->select()->toArray();
        if ($alist) {
            // 首行名称与需求一字不差 → 完全匹配；否则是包含命中 → 待确认
            $match = (string) ($alist[0]['name'] ?? '') === $name ? 1 : 2;
        }
        return $alist;
    }

    /**
     * parseBatchLines：把「一键匹配」弹窗粘贴的一坨文本拆成物料行。
     * 一行一条；空白/逗号/分号分隔多段时，最后一段是纯整数就当数量（如「STM32F103C8T6 50」），
     * 否则整行当关键词、数量按 10。最多取 $max 行，防止粘贴超长文本拖垮接口。
     * @return array<int, array{sku: string, num: int}>
     */
    public static function parseBatchLines(string $text, int $max = 500): array
    {
        $lines = [];
        // 兼容 Windows/Unix/Mac 换行
        foreach (preg_split('/\r\n|\n|\r/', (string) $text) as $line) {
            // 按空白、中英文逗号/分号拆段并去掉空段
            $parts = array_values(array_filter(preg_split('/[\s,，;；]+/u', trim($line)), fn($p) => $p !== ''));
            // 空行直接跳过
            if (empty($parts)) {
                continue;
            }
            $num = 10;
            // 两段及以上且最后一段是正整数时，把它当数量，剩下的拼回关键词；
            // 但首段含中文等非 ASCII 字符（如「贴片电容 0402」）时后面的数字是规格不是数量，整行当关键词
            $asciiFirst = (bool) preg_match('/^[A-Za-z0-9._\-\/+]+$/', $parts[0]);
            if ($asciiFirst && count($parts) >= 2 && preg_match('/^\d{1,7}$/', $parts[count($parts) - 1]) && (int) $parts[count($parts) - 1] > 0) {
                $num = (int) array_pop($parts);
            }
            $lines[] = ['sku' => implode(' ', $parts), 'num' => $num];
            // 超过上限就停，后面的不再处理
            if (count($lines) >= $max) {
                break;
            }
        }
        return $lines;
    }

    /**
     * matchBatch：把「一键匹配」文本拆行后逐行匹配商品，返回与 BOM 明细同结构的行（不含 keys，由前端编号）。
     * 每行既当料号又当型号名称去匹配，口径与 addBom 一致。
     */
    public function matchBatch(string $text, int $max = 500): array
    {
        $goodsModel = new Goods();
        $goodsBrands = new GoodsBrands();
        $lines = self::parseBatchLines($text, $max);
        if (empty($lines)) {
            return dataReturn(-1, '请粘贴要匹配的型号');
        }
        $rows = [];
        $m1 = $m2 = $ni = 0;
        foreach ($lines as $i => $line) {
            $row = [
                'cont' => [
                    'xuhao' => '', 'fenlei' => '', 'brand' => '', 'sku' => $line['sku'], 'name' => '',
                    'arr' => '', 'baozhuang' => '', 'weihao' => '', 'num' => $line['num'], 'beizhu' => '',
                ],
                'isn' => 0,
                'match' => 0,
                'list' => '无法匹配型号， 请修改需求型号/参数',
            ];
            $match = 0;
            $nlist = $this->findMatch($goodsModel, $line['sku'], $line['sku'], '', [], 1, $match);
            if ($nlist) {
                $row['isn'] = 1;
                $row['match'] = $match;
                $row['count'] = count($nlist);
                $row['list'] = $this->foramData($goodsBrands, $nlist[0], $line['num']);
                $match == 1 ? $m1++ : $m2++;
            } else {
                $ni++;
            }
            $rows[] = $row;
        }
        return dataReturn(0, 'success', [
            'list' => $rows,
            'count' => count($rows),
            'match1count' => $m1,
            'match2count' => $m2,
            'match0count' => $ni,
        ]);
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
        // 同时带出 sellername（公司全称）：导出 Excel 的「品牌」列按 sp_seller.name 输出
        $seller = !empty($arr['seller_id']) ? Db::name('seller')->where('id', $arr['seller_id'])->find() : null;
        $arr['brandname'] = $seller['code'] ?? '';
        $arr['brandname'] = $arr['brandname'] !== '' ? $arr['brandname'] : '---';
        $arr['sellername'] = $seller['name'] ?? '';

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