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
namespace app\admin\service;

use addons\vip\model\VipGoods;
use app\common\model\goods\Goods;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsBrands;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsRuleTpl;
use app\common\model\goods\GoodsRuleItem;
use app\common\model\goods\GoodsRuleValue;
use app\common\model\goods\GoodsRuleValues;
use app\common\service\GoodsAttrTplService;
use app\common\model\seller\Seller;
use app\common\model\system\ShippingTemplates;
use app\common\model\user\UserLabel;
use Exception;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\db\exception\DbException;
use think\facade\Db;
use think\facade\Filesystem;
use think\facade\Log;
use think\Model;
use ZipArchive;
use setasign\Fpdi\Tcpdf\Fpdi;

class GoodsService
{
    /**
     * 商品列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $name = trim($param['name']);
        $sku = trim($param['sku']) ?? '';
        $glm = trim($param['glm']) ?? '';
        $sellerName = trim($param['seller_name'] ?? '');
        $cateId = $param['cate_id'];
        $type = $param['tab_type'];
        $isbrand = isset($param['isbrand']) ? $param['isbrand'] : 0;
        $isxian = isset($param['isxian']) ? $param['isxian'] : 0;
        $goodsType = $param['type'] ?? 1;
        $start_time=$param['start_time']??'';
        $end_time=$param['end_time']??'';

        $sort = $param['sort']??0;

        $where = [];


        if (!empty($name)) {
            $where[] = ['name', 'like', '%' . $name . '%'];
        }
        if (!empty($sku)) {
            $where[] = ['sku', 'like', '%' . $sku . '%'];
        }
        if (!empty($glm)) {
            $where[] = ['glm', 'like', '%' . $glm . '%'];
        }
        // 按商户名称模糊筛选：先查商户 id 集合，再过滤商品
        if (!empty($sellerName)) {
            $sellerIds = (new Seller())->where('name', 'like', '%' . $sellerName . '%')->column('id');
            $where[] = ['seller_id', 'in', empty($sellerIds) ? [-1] : $sellerIds];
        }

        if (!empty($goodsType)) {
            $where[] = ['type', '=', $goodsType];
        }

        if (!empty($param['seller_id'])) {
            $where[] = ['seller_id', '=', $param['seller_id']];
        }
        if ($isbrand == 0) {
            $where[] = ['isbrand', '=', 0];
        } else {
            $where[] = ['isbrand', '=', 1];
        }

        if ($isxian == 0) {
            $where[] = ['isxian', '=', 0];
        } else {
            $where[] = ['isxian', '=', 1];
        }

        // 按商品数据来源 Product_Source 筛选：0=商户自建 1=自营 2=立创 3=华秋；空=不限
        if (isset($param['Product_Source']) && $param['Product_Source'] !== '') {
            $where[] = ['Product_Source', '=', (int)$param['Product_Source']];
        }

        // 添加时间范围筛选
        if (!empty($start_time) && !empty($end_time)) {
            // 如果提供了开始时间和结束时间
            $where[] = ['create_time', '>=', $start_time . ' 00:00:00'];
            $where[] = ['create_time', '<=', $end_time . ' 23:59:59'];
        } elseif (!empty($start_time)) {
            // 如果只提供了开始时间
            $where[] = ['create_time', '>=', $start_time . ' 00:00:00'];
        } elseif (!empty($end_time)) {
            // 如果只提供了结束时间
            $where[] = ['create_time', '<=', $end_time . ' 23:59:59'];
        }


        if ($type == 2) {  // 销售中
            $where[] = ['is_show', '=', 1];
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 2];
            $where[] = ['is_open', '=', 0];
            $where[] = ['isc', '=', 0];
        } else if ($type == 3) {  // 仓库中
            $where[] = ['is_show', '=', 2];
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 2];
            $where[] = ['is_open', '=', 0];
        } else if ($type == 4) { //预警
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];
            $where[] = ['stock', '<', 10]; // todo 预警动态
            $where[] = ['status', '=', 2];
            $where[] = ['is_open', '=', 0];
        } else if ($type == 5) { //回收站
            $where[] = ['is_del', '=', 1];
            $where[] = ['is_open', '=', 0];
        } else if ($type == 6) { //待审核
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 1];
            $where[] = ['is_open', '=', 0];
        } else if ($type == 7) {  //审核未通过
            $where[] = ['is_del', '=', 2];
            $where[] = ['status', '=', 3];
            $where[] = ['is_open', '=', 0];
        }else if ($type == 8) {  //曝光
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_open', '=', 1];
        }else if ($type == 9) {  //曝光
            $where[] = ['is_del', '=', 2];
            $where[] = ['isc', '=', 1];
        }else if ($type == 10) {  //批发
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_wholesale', '=', 1];
        }
        
        

  

        $goodsModel = new Goods();
        $goodsCateModel = new goodsCate();
        $goodsBrandsModel = new goodsBrands();
        $hasVip = hasInstalled('vip');
        $sellerModel = new Seller();

        if($sort == 1 ){
            $od =  'id desc';
        }else if($sort == 2 ){
            $od =  'id asc';
        }else{
            $od =  'update_time desc, sort desc,id desc';
        }

        // $listField：列表页真正要用到的列（显式列出，排除 content / attrs / skus /
        // media / imglist / pin / rsku / beizhu 等大字段）。少 select 这些，100 行响应能从
        // 几 MB 降到几十 KB，解决后台列表卡顿的主要来源。注意：这里只列 sp_goods 真实存在的列，
        // cate_pid / cate_ids 实际在关联表上、本表没有，漏列不影响（原本就是空）。
        $listField = 'id,seller_id,type,name,sub_name,sku,glm,cate_id,brand_id,slider_image,'
            . 'price,highest_price,original_price,cost_price,postage,weight,moq,bzs,bzdw,'
            . 'stock,sales,is_show,status,is_del,is_open,isc,is_wholesale,isbrand,isxian,sort,create_time,update_time';
        // $goodsQuery：当前筛选条件下的查询构造器，下面的 count / paginate / 排序列都复用同一个
        $goodsQuery = $goodsModel->field($listField)->where($where);
        if (!empty($cateId)) {
            // 分类成员判定：sp_goods.cate_ids JSON 数组（多值索引）
            $goodsQuery->whereRaw(cateMemberWhere($cateId));
        }

        // 分页总数：默认视图（没填任何筛选）只按「页签」缓存 60 秒。
        // 键空间固定（每个页签一个），且沿用 bumpCateCache 的戳失效 → 增删改商品立即反映；
        // 否则每翻一页、每切一次页签都要在 6.3 万行的覆盖索引上重数一遍（实测 ~110ms）。
        // 带筛选条件时不缓存（键会随关键词爆炸），照旧真查。
        $noFilter = empty($name) && empty($sku) && empty($glm) && empty($sellerName)
            && empty($param['seller_id']) && empty($cateId) && empty($start_time) && empty($end_time)
            && empty($param['Product_Source']);
        if ($noFilter) {
            $totalKey = 'admin_goods_cnt_tab' . (int) $type . '_t' . (int) $goodsType
                . '_b' . (int) $isbrand . '_x' . (int) $isxian
                . '_ps' . (int)($param['Product_Source'] ?? '') . '_' . cateCacheVer();
            $total = cache($totalKey);
            if (!is_int($total)) {
                $total = (clone $goodsQuery)->count();
                cache($totalKey, $total, 60);
            }
        } else {
            $total = (clone $goodsQuery)->count();
        }

        $list = $goodsQuery->order($od)->paginate($limit, $total);
        $items = $list->items();
        $ids = array_column($items, 'id');

        // 批量预取关联数据，避免逐行查询（原实现每行 5~6 次查询，20 行约 120 次）
        $flIds = [];
        if ($ids) {
            $flIds = GoodsRuleValue::whereIn('goods_id', $ids)->group('goods_id')->column('goods_id');
        }
        $flSet = array_flip($flIds);

        $relMap = [];
        $allCateIds = [];
        foreach ($items as $it) {
            $cids = [];
            if (!empty($it->cate_pid)) {
                $cids[] = $it->cate_pid;
            }
            if (!empty($it->cate_id)) {
                $cids[] = $it->cate_id;
            }
            $relMap[$it->id] = $cids;
            foreach ($cids as $cid) {
                $allCateIds[] = $cid;
            }
        }
        $cateNameMap = $allCateIds ? $goodsCateModel->whereIn('id', array_unique($allCateIds))->column('name', 'id') : [];

        $sellerIds = array_values(array_unique(array_filter(array_column($items, 'seller_id'))));
        $sellerMap = $sellerIds ? $sellerModel->whereIn('id', $sellerIds)->column('name', 'id') : [];

        $brandIds = array_values(array_unique(array_filter(array_column($items, 'brand_id'))));
        $brandMap = $brandIds ? $goodsBrandsModel->whereIn('id', $brandIds)->column('name', 'id') : [];

        $vipSet = [];
        if ($hasVip && $ids) {
            try {
                $vipSet = array_flip((new VipGoods())->whereIn('goods_id', $ids)->group('goods_id')->column('goods_id'));
            } catch (\Throwable $e) {
                $vipSet = [];
            }
        }

        // floorMap：楼层号读时计算——同盖楼码(glm)在售商品按 id 降序排名，后添加的=1楼、先添加的顺延；
        // 口径与前台盖楼查询一致（is_show=1 且 is_del=2），下架/回收站商品无楼层=0。
        // 不落库：批量导入、agent 数据库导入、运营新增等任何写入口都自动生效，无需人工初始值。
        $floorMap = [];
        $glmSet = [];
        foreach ($items as $it) {
            // 收集本页出现过的非空盖楼码，去重后一次查出全部楼层，避免逐行查询
            $g = trim((string) $it->glm);
            if ($g !== '') {
                $glmSet[] = $g;
            }
        }
        $glmSet = array_values(array_unique($glmSet));
        if ($glmSet) {
            // 按盖楼码个数生成同数量的 ? 占位符，走 idx_glm 索引，一页最多几十个码、毫秒级
            $ph = implode(',', array_fill(0, count($glmSet), '?'));
            // ROW_NUMBER 按 glm 分组、id 降序：组内最新的商品拿到 1
            $floorRows = Db::query(
                "SELECT id, ROW_NUMBER() OVER (PARTITION BY glm ORDER BY id DESC) AS fl
                 FROM sp_goods WHERE glm IN ($ph) AND is_show = 1 AND is_del = 2",
                $glmSet
            );
            foreach ($floorRows as $fr) {
                // 以商品 id 为键存楼层号，下面循环里逐行回填
                $floorMap[$fr['id']] = (int) $fr['fl'];
            }
        }

        foreach ($items as $item) {
            // 列表小图缩略地址：slider_image 是 JSON 数组字符串，取首图映射成 400px WebP 缩略图
            // （原图最大 7MB、一屏能拖 4.5MB+，直接出原图是后台列表「数据渲染卡顿」的主因）；
            // ThumbService 对非 /storage 地址（外链/data:）原样返回，无需另判。
            $sliderArr = @json_decode((string) $item->slider_image, true);
            // 首图存在才映射，空轮播给空串，前端按真值判断是否渲染图片
            $firstImg = is_array($sliderArr) && !empty($sliderArr[0]) ? (string) $sliderArr[0] : '';
            // thumb_img 只供列表小图使用；点击放大预览仍走 slider_image 原图
            $item->thumb_img = \app\common\service\ThumbService::url($firstImg);

            $item->fl = isset($flSet[$item->id]) ? 1 : 0;

            // 楼层号：同盖楼码内自动编号；无盖楼码或不在售=0（前端排序列展示用，只读）
            $item->floor = $floorMap[$item->id] ?? 0;

            $cids = $relMap[$item->id] ?? [];
            $names = [];
            foreach ($cids as $cid) {
                if (isset($cateNameMap[$cid])) $names[] = $cateNameMap[$cid];
            }
            $item->cate = implode(',', $names);
            $item->color = count($names) < 1 ? 1 : 0;

            // 是否设置了付费会员价
            $item->vip = $hasVip ? (isset($vipSet[$item->id]) ? 1 : 2) : 2;

            if ($item->seller_id === 0) {
                $item->seller_name = '自营';
            } else {
                $item->seller_name = $sellerMap[$item->seller_id] ?? null;
                if ($item->brand_id) {
                    $item->brand = $brandMap[$item->brand_id] ?? null;
                }
            }
        }

        return dataReturn(0, 'success', [
            'list' => $list,
            'goodsNum' => $this->censusNumCached($goodsModel)
        ]);
    }

    /**
     * 各状态商品数（页签角标）
     *
     * 9 个 SUM CASE 要扫一遍全表（实测 110~300ms），而它只是页面角标，不必每次翻页都重算。
     * 缓存 60 秒；版本号沿用 bumpCateCache() 的戳（增/改/删商品、上下架、恢复、清回收站都会 bump），
     * 所以运营自己的操作立即反映，只有绕过这些入口的写入（导入脚本、直改库）最多 60 秒后才一致。
     */
    private function censusNumCached(Goods $goodsModel): array
    {
        $key = 'admin_goods_census_' . cateCacheVer();
        $cached = cache($key);
        if (is_array($cached)) {
            return $cached;
        }

        $num = $this->censusNum($goodsModel);
        cache($key, $num, 60);

        return $num;
    }

    private function censusNum(Goods $goodsModel)
    {
        // 原来 9 次独立 count，改为一次聚合查询
        $table = (new Goods())->getTable();
        $rows = Db::query(
            "SELECT "
            . "SUM(CASE WHEN is_show=1 AND is_del=2 AND status=2 THEN 1 ELSE 0 END) AS sellNum,"
            . "SUM(CASE WHEN is_show=2 AND is_del=2 AND status=2 THEN 1 ELSE 0 END) AS storeNum,"
            . "SUM(CASE WHEN is_del=2 AND is_show=1 AND stock<10 AND status=2 THEN 1 ELSE 0 END) AS warningNum,"
            . "SUM(CASE WHEN is_del=1 THEN 1 ELSE 0 END) AS delNum,"
            . "SUM(CASE WHEN status=1 AND is_del=2 THEN 1 ELSE 0 END) AS checkNum,"
            . "SUM(CASE WHEN status=3 AND is_del=2 THEN 1 ELSE 0 END) AS denyNum,"
            . "SUM(CASE WHEN is_del=2 AND is_open=1 THEN 1 ELSE 0 END) AS bgNum,"
            . "SUM(CASE WHEN is_del=2 AND isc=1 THEN 1 ELSE 0 END) AS bg1Num,"
            . "SUM(CASE WHEN status=2 AND is_wholesale=1 THEN 1 ELSE 0 END) AS wNum"
            . " FROM `{$table}`"
        );
        $row = $rows[0] ?? [];

        return [
            'sellNum' => (int) ($row['sellNum'] ?? 0),
            'storeNum' => (int) ($row['storeNum'] ?? 0),
            'warningNum' => (int) ($row['warningNum'] ?? 0),
            'delNum' => (int) ($row['delNum'] ?? 0),
            'checkNum' => (int) ($row['checkNum'] ?? 0),
            'denyNum' => (int) ($row['denyNum'] ?? 0),
            'bgNum' => (int) ($row['bgNum'] ?? 0),
            'bg1Num' => (int) ($row['bg1Num'] ?? 0),
            'wNum' => (int) ($row['wNum'] ?? 0),
        ];
    }

    /**
     * 添加商品
     * @param array $param
     * @param string $mode
     * @return array
     */
    public function addGoods(array $param, string $mode, $isxian = 0, $isbrand = 0): array
    {
        bumpCateCache();
        $res = $this->checkParam($param, $mode);
        if ($res['code'] != 0) {
            return $res;
        }


        Db::startTrans();
        try {

            $res = $this->goodsTemplate($param, $mode, $isxian, $isbrand);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }

        // 新增：goodsTemplate -> dealBase 的 insertOne 返回自增 id
        add_goods_log((int) ($res['data'] ?? 0), 18);

        return dataReturn(0, '添加成功');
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


//        if (empty($param['slider_image'])) {
//            return dataReturn(-4, "请选择商品图", 1);
//        }



        // 运费配置统一校验：freight 枚举、固定运费金额、模板归属、重量/体积计量
        // 后台商品保存时 seller_id 可能不在入参里（按原商品归属），未传时传 0 表示平台/跳过归属校验
        $goodsGuard = \app\common\service\FreightGoodsGuardService::check($param, intval($param['seller_id'] ?? 0));
        if ($goodsGuard['code'] != 0) {
            return dataReturn($goodsGuard['code'], $goodsGuard['msg'], 4);
        }

        // 商品参数校验
        if (!empty($param['attr_tpl_id']) || (isset($param['attr_item']) && !empty(array_filter($param['attr_item'])))) {

            if (count($param['attr_item']) != count(array_filter($param['attr_item']))) {
                return dataReturn(-9, "商品参数名存在空值，请认真检查", 5);
            }

            if (count($param['attr_value']) != count(array_filter($param['attr_value']))) {
                return dataReturn(-10, "商品参数值存在空值，请认真检查", 5);
            }
        }




        return dataReturn(0);
    }

    /**
     * 处理业务逻辑
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function goodsTemplate(array $param, string $mode, $isxian, $isbrand): array
    {
        $res = $this->dealBase($param, $mode, $isxian, $isbrand);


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
     * 处理基础信息
     * @param array $param
     * @param string $mode
     * @return array
     */
    private function dealBase(array $param, string $mode, $isxian, $isbrand): array
    {
        $goodsModel = new Goods();


        if (isset($param['sku'])) {
            $param['code'] = getEnFirstChars($param['sku']);
        } else {
            $param['code'] = '';
        }


        if (isset($param['rsku'])) {
            $rskuItems = rskuToArray($param['rsku']);
            $rsku = empty($rskuItems) ? '' : '|' . implode('|', $rskuItems) . '|';
        } else {
            $rsku = '';
        }

        // 替代料号显示控制：后台编辑器按行提交隐藏项（换行串），与 rsku 求交集后存 |a|b|
        // 未提交该键时保持数据库原值（兼容商户端/老客户端）
        $rskuHiddenParam = null;
        if (array_key_exists('rsku_hidden', $param)) {
            $hiddenItems = rskuToArray($param['rsku_hidden']);
            $rskuItems = rskuToArray($rsku);
            $hiddenItems = array_values(array_intersect($hiddenItems, $rskuItems));
            $rskuHiddenParam = empty($hiddenItems) ? '' : '|' . implode('|', $hiddenItems) . '|';
        }

        // 分类：由提交的分类结构生成 主末级(cate_id)、主一级(cate_pid) 与全量(cate_ids JSON)
        $cate = buildGoodsCateIds($param['cate_id'] ?? []);

        $baseParam = [
            'type' => $param['type'] ?? 1,
            'name' => $param['name'] ?? '',
            'sub_name' => $param['sub_name'] ?? '',
            'sku' => $param['sku'] ?? '',
            'arr' => $param['arr'] ?? '',
            'caizhi' => $param['caizhi'] ?? '',
            'osku' => $param['osku'] ?? '',
            'cate_id' => $cate['cate_id'],
            'cate_pid' => $cate['cate_pid'],
            'cate_ids' => $cate['cate_ids'],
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
            'seller_id' => $param['seller_id'] ?? 0,
            'status' => 2,
            'create_time' => now(),
            'update_time' => now(),
            'listprice' => json_encode($param['listprice'] ?? []),
            'pin' => json_encode($param['pin'] ?? []),
            'isxian' => $isxian ?? 0,
            'price' =>  $param['price'] ?? 0,
            'highest_price' => $param['highest_price'] ?? 0,
            'isbrand' => $isbrand ?? 0,
            'Product_Source' => (int)($param['Product_Source'] ?? 1), // 数据来源，默认自营
            'bzs' => $param['bzs'] ?? '',
            'moq' => $param['moq'] ?? '',
            'bzdw' => $param['bzdw'] ?? '',
            'glm' => $param['glm'] ?? '',
            'shudi' => $param['shudi'] ?? 0,
            'zhekou' => $param['zhekou'] ?? 1,
            'stock' => $param['stock']??0,
            'cost_price' => $param['cost_price'] ?? 0,
            'original_price' => $param['original_price'] ?? 0,
            'spu' => $param['spu']??0,
            'weight' => $param['weight']??0,
            'volume' => $param['volume']??0,
            'scmoq' => $param['scmoq']??0,
            'sales' => $param['sales']??0,
            'views' => $param['views']??0,
            // 以下为 sp_goods 中 NOT NULL 且无默认值的列：新库 sql_mode 为严格模式，
            // 不显式赋值会报 1364（原 test 库非严格模式会自动补 ''/0）
            'rule' => $param['rule'] ?? '',
            'beizhu' => $param['beizhu'] ?? '',
            'is_copy' => $param['is_copy'] ?? 0,
            'is_edit' => $param['is_edit'] ?? 0,
            'sort' => $param['sort'] ?? 0,
            'is_free' => $param['is_free'] ?? 0,
            'min_quantity' => $param['min_quantity'] ?? 0,
            'wprice' => $param['wprice'] ?? 0,
            'promotion_ctime' => $param['promotion_ctime'] ?? '',
            'promotion_dtime' => $param['promotion_dtime'] ?? '',
            'wholesale_note' => $param['wholesale_note'] ?? '',
        ];
        if ($rskuHiddenParam !== null) {
            $baseParam['rsku_hidden'] = $rskuHiddenParam;
        }
        // 报价图表 imglist（多图）：只在表单提交了该键时才写。
        // 商户端编辑器没有这个字段，若无条件写会把商户商品已有的报价图表冲成空。
        if (array_key_exists('imglist', $param)) {
            $baseParam['imglist'] = json_encode($param['imglist'] ?? [], JSON_UNESCAPED_SLASHES);
        }

        // 商品图片/附件统一归档到 /storage/product/<子目录>/（子目录 = SKU，无 SKU 用商品 ID），
        // 与存量商品 product/<型号>/ 布局一致。用户端展示图 logoimg 直接指归档后的原图相对路径，
        // 由 WatermarkService 实时合成水印、缓存到 /storage/watermark_image_cache/product/<子目录>/；
        // 不再生成 *_watermark.* 预烘焙副本 —— 旧逻辑对中文文件名会因 filter_var 判定失败而漏生成副本，
        // 使 logoimg 指向不存在的文件，用户端 404 破图（管理员看 slider_image 原图正常）。
        // 归档须在商品写入后执行（无 SKU 商品要拿 ID），见 dealBase() 末尾与 archiveGoodsImages()。
        // PDF（ppdf/epdf）同样入列：后台编辑器上传落到 /storage/files/<日期>/，须随轮播图归位到
        // product/<子目录>/，否则同一商品的图片与资料分散在两处目录。

        // PDF 不再在源目录预烘焙 *_watermark.* 副本（与图片口径一致，取消旧的 epdf 预烘焙链路）：
        // ppdf/epdf 都保留原始文件路径，普通用户侧由 WatermarkService::mapUrl 实时合成水印并缓存到
        // /storage/watermark_image_cache/<相对路径>（FPDI 读不了的 PDF 由 ghostscript 定时任务兜底）。
        // 旧逻辑在 /storage/product/<子目录>/ 里生成 datasheet_watermark.pdf 并让 epdf 指过去，
        // 水印产物与源文件混在一起、且绕开了统一的实时水印缓存目录。
        // 后台编辑器资料 PDF 只保留可编辑的「PDF产品图」(ppdf)，epdf 由后端按 ppdf 派生（随表单回传
        // 只为避免历史值被清空）。这里把两者对齐到同一个原始文件：ppdf 优先，ppdf 为空时用 epdf 回填。
        if (!empty($baseParam['ppdf'])) {
            $baseParam['epdf'] = $baseParam['ppdf'];
        } elseif (!empty($baseParam['epdf'])) {
            $baseParam['ppdf'] = $baseParam['epdf'];
        }


        if ($mode == 'edit') {

        // 前端未提交批量价格时，按全局默认(今日/历史最高价)+商品字段联动重算 listprice
        if (empty($param['listprice'])) {
            $baseParam['listprice'] = json_encode(dataPrice([
                'price' => $baseParam['price'] ?? 0,
                'highest_price' => $baseParam['highest_price'] ?? 0
            ]), JSON_UNESCAPED_UNICODE);
        }
        $baseParam['highest_price'] = $baseParam['highest_price'] ?? 0;

            unset($baseParam['create_time']);
            $baseParam['update_time'] = now();
            $isCopy =  $goodsModel->where('id',$param['id'])->value('is_copy');
            if($isCopy == 1){
                $baseParam['is_edit'] = 1;
            }
            $res = $goodsModel->updateById($baseParam, $param['id']);
            $goodsId = $param['id'];




        } else {








            $res = $goodsModel->insertOne($baseParam);

            $goodsId = $res['data'];
        }

        // 图片归档：统一到 /storage/product/<子目录>/ 并改写成相对 URL（幂等，重复保存不搬运）
        if (($res['code'] ?? 0) == 0 && !empty($goodsId)) {
            $this->archiveGoodsImages((int) $goodsId, (string) ($param['sku'] ?? ''), $baseParam);
        }

        return $res;
    }

    /**
     * 处理规则数据
     * @param array $param
     * @param string $mode
     * @return array
     */
    // private function dealRule(array $param, string $mode): array
    // {
    //     $value = new GoodsRuleValue();
    //     $values = new GoodsRuleValues();
    //     $items = new GoodsRuleItem();
    //     $tpl = new GoodsRuleTpl();

    //     $ids = $param['rule_ids'];
    //     $goodsId = $param['goods_id'] ?? $param['id'];

    //     if (!empty($ids)) {
    //         // 获取所有val_id对应的rule_tpl_id
    //         $valIds = array_column($ids, 'id');
    //         $valInfos = $values->field('id, rule_tpl_id, rule_item_id')
    //             ->whereIn('id', $valIds)
    //             ->select()
    //             ->toArray();



    //         $valInfoMap = array_column($valInfos, null, 'id');

    //         // 准备要插入的数据
    //         $addData = [];
    //         $newItemIds = []; // 记录新的item_id集合
    //         foreach ($ids as $v) {


    //             if (isset($valInfoMap[$v['id']])) {
    //                 $val = $valInfoMap[$v['id']];
    //                 $cid =  $tpl->where('id',$val['rule_tpl_id'])->value('cid');

    //                 $addData[] = [
    //                     'seller_id' => $param['seller_id']??0,
    //                     'brand_id' => $param['brand_id'],
    //                     'category_id' => $cid?$cid:$param['cate_id'][0][0],
    //                     'goods_id' => $goodsId,
    //                     'tpl_id' => $val['rule_tpl_id'],
    //                     'item_id' => $val['rule_item_id'],
    //                     'val_id' => $v['id'],
    //                     'val_name' => $v['name']
    //                 ];

    //                 // 记录新的item_id
    //                 $newItemIds[] = $val['rule_item_id'];
    //             }
    //         }

    //         if ($mode == 'add') {
    //             // 初次添加，直接插入所有数据
    //             if (!empty($addData)) {
    //                 $res = $value->insertAll($addData);
    //             }
    //         } elseif ($mode == 'edit') {
    //             // 编辑模式，先删除再插入
    //             // 获取当前商品已有的所有记录
    //             $existingRecords = $value->where(['goods_id' => $goodsId])->select()->toArray();
    //             $existingValIds = array_column($existingRecords, 'val_id');
    //             $existingItemIds = array_column($existingRecords, 'item_id');

    //             $newValIds = array_column($ids, 'id');
    //             $tplid = $value->where(['goods_id' => $goodsId])->value('tpl_id');

    //             if($tplid !== $param['gid']) {
    //                 $value->where(['goods_id' => $goodsId, 'tpl_id' => $tplid])->delete();
    //             }

    //             // 删除不再需要的数据：根据val_id删除
    //             $valIdsToDelete = array_diff($existingValIds, $newValIds);
    //             if (!empty($valIdsToDelete)) {
    //                 $value->where(['goods_id' => $goodsId])
    //                     ->whereIn('val_id', $valIdsToDelete)
    //                     ->delete();
    //             }

    //             // 删除不再需要的数据：根据item_id删除（item里id找不到的）
    //             $itemIdsToDelete = array_diff($existingItemIds, $newItemIds);
    //             if (!empty($itemIdsToDelete)) {
    //                 $value->where(['goods_id' => $goodsId])
    //                     ->whereIn('item_id', $itemIdsToDelete)
    //                     ->delete();
    //             }

    //             // 插入新数据（只插入不存在的）
    //             if (!empty($addData)) {
    //                 // 重新获取删除后的现有记录
    //                 $existingValIds = $value->where(['goods_id' => $goodsId])->column('val_id');
    //                 $filteredAddData = array_filter($addData, function($item) use ($existingValIds) {
    //                     return !in_array($item['val_id'], $existingValIds);
    //                 });

    //                 if (!empty($filteredAddData)) {
    //                     $value->insertAll($filteredAddData);
    //                 }
    //             }
    //         }
    //     }

    //     return dataReturn(0);
    // }
    
    
    private function dealRule(array $param, string $mode): array
{
    $value = new GoodsRuleValue();
    $values = new GoodsRuleValues();
    $items = new GoodsRuleItem();
    $tpl = new GoodsRuleTpl();

    $ids = $param['rule_ids'];
    $goodsId = $param['goods_id'] ?? $param['id'];

    if ($mode == 'add') {
        // 初次添加模式
        if (!empty($ids)) {
            $valIds = array_column($ids, 'id');
            $valInfos = $values->field('id, rule_tpl_id, rule_item_id')
                ->whereIn('id', $valIds)
                ->select()
                ->toArray();

            $valInfoMap = array_column($valInfos, null, 'id');

            $addData = [];
            foreach ($ids as $v) {
                if (isset($valInfoMap[$v['id']])) {
                    $val = $valInfoMap[$v['id']];
                    $cid = $tpl->where('id', $val['rule_tpl_id'])->value('cid');

                    $addData[] = [
                        'category_id' => $cid ? $cid : $param['cate_id'][0][0],
                        'goods_id' => $goodsId,
                        'tpl_id' => $val['rule_tpl_id'],
                        'item_id' => $val['rule_item_id'],
                        'val_id' => $v['id'],
                        'val_name' => $v['name']
                    ];
                }
            }

            if (!empty($addData)) {
                $value->insertAll($addData);
            }
        }
    } elseif ($mode == 'edit') {
        // 编辑模式
        // 获取当前商品已有的所有记录
        $existingRecords = $value->where(['goods_id' => $goodsId])->select()->toArray();
        $existingValIds = array_column($existingRecords, 'val_id');
        $existingItemIds = array_column($existingRecords, 'item_id');

        $newValIds = array_column($ids, 'id');
        $tplid = $value->where(['goods_id' => $goodsId])->value('tpl_id');

        // 如果模板ID变更，删除旧模板数据
        if ($tplid !== $param['gid']) {
            $value->where(['goods_id' => $goodsId, 'tpl_id' => $tplid])->delete();
        }

        if (!empty($ids)) {
            // 有选择：正常处理删除和插入
            // 获取所有val_id对应的rule_tpl_id
            $valIds = array_column($ids, 'id');
            $valInfos = $values->field('id, rule_tpl_id, rule_item_id')
                ->whereIn('id', $valIds)
                ->select()
                ->toArray();

            $valInfoMap = array_column($valInfos, null, 'id');

            $addData = [];
            $newItemIds = [];
            foreach ($ids as $v) {
                if (isset($valInfoMap[$v['id']])) {
                    $val = $valInfoMap[$v['id']];
                    $cid = $tpl->where('id', $val['rule_tpl_id'])->value('cid');

                    $addData[] = [
                        'category_id' => $cid ? $cid : $param['cate_id'][0][0],
                        'goods_id' => $goodsId,
                        'tpl_id' => $val['rule_tpl_id'],
                        'item_id' => $val['rule_item_id'],
                        'val_id' => $v['id'],
                        'val_name' => $v['name']
                    ];

                    $newItemIds[] = $val['rule_item_id'];
                }
            }

            // 删除不再需要的val_id
            $valIdsToDelete = array_diff($existingValIds, $newValIds);
            if (!empty($valIdsToDelete)) {
                $value->where(['goods_id' => $goodsId])
                    ->whereIn('val_id', $valIdsToDelete)
                    ->delete();
            }

            // 删除不再需要的item_id
            $itemIdsToDelete = array_diff($existingItemIds, $newItemIds);
            if (!empty($itemIdsToDelete)) {
                $value->where(['goods_id' => $goodsId])
                    ->whereIn('item_id', $itemIdsToDelete)
                    ->delete();
            }

            // 插入新数据
            if (!empty($addData)) {
                $existingValIds = $value->where(['goods_id' => $goodsId])->column('val_id');
                $filteredAddData = array_filter($addData, function ($item) use ($existingValIds) {
                    return !in_array($item['val_id'], $existingValIds);
                });

                if (!empty($filteredAddData)) {
                    $value->insertAll($filteredAddData);
                }
            }
        } else {
            // 全不选：全部删除
            $value->where(['goods_id' => $goodsId])->delete();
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
        $goodsModel = new Goods();
        $res = $goodsModel->updateById([
            'content' => $param['content'] ?? ''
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
            'freight' => $param['freight'] ?? 2,
            'postage' => $param['postage'] ?? '',
            'shipping_tpl_id' => $param['shipping_tpl_id'] ?? 0
        ];

        $goodsModel = new Goods();
        $res = $goodsModel->updateById($freightMap, $param['goods_id']);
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

        $goodsModel = new Goods();
        $res = $goodsModel->updateById($otherMap, $param['goods_id']);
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
        // 编辑器没提交附加参数时（老客户端/商户端）保留库里已有的额外行，避免被清掉。
        $gid = (int) $param['goods_id'];
        $projected = array_key_exists('attr_item', $param)
            ? (goodsAttrRows([$gid], [$gid => $attrList], true, true)[$gid] ?? [])
            : (goodsAttrRows([$gid], [], true, true)[$gid] ?? []);

        $res = $goodsModel->updateById([
            'attrs' => $projected ? json_encode($projected, JSON_UNESCAPED_UNICODE) : null
        ], $param['goods_id']);
        if ($res['code'] != 0) {
            return $res;
        }

        // 「包装/方式」再镜像一行到规格勾选表：分类页的筛选与计数只认 sp_goods_rule_selected，
        // 而包装方式的真源是 bzdw（改包装单位后这里会自动跟着变）
        syncGoodsPackRule($gid);

        // 「品牌归属地」同理：真源是 shudi（后台「品牌属地」下拉），镜像进规格勾选表供前台筛选
        syncGoodsBrandOriginRule($gid);

        return dataReturn(0);
    }

    /**
     * 编辑商品
     * @param array $param
     * @param string $mode
     * @return array
     */
    public function editGoods(array $param, string $mode, $isxian = 0, $isbrand = 0): array
    {
        bumpCateCache();

        $res = $this->checkParam($param, $mode);


        if ($res['code'] != 0) {
            return $res;
        }

        Db::startTrans();
        try {


            $res = $this->goodsTemplate($param, $mode, $isxian, $isbrand);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }


            Db::commit();


        } catch (Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }

        add_goods_log((int) ($param['id'] ?? 0), 19);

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

        // 规格项名：编辑器把「参数信息」由规格勾选派生展示时要显示这一行的名字
        $itemTitles = $values
            ? Db::name('goods_rule_item')->whereIn('id', array_column($values, 'item_id'))->column('title', 'id')
            : [];

        $array = [];
        $ids =[];
        foreach ($values as $k=> $v){
            $array[$v['item_id']][] = $v['val_name'];
            $ids[$k]['id'] = $v['val_id'];
            $ids[$k]['name'] = $v['val_name'];
            $ids[$k]['title'] = $itemTitles[(int) $v['item_id']] ?? '';
        }
        
        
        
        $goodsCateRel = Db::name('goods')->where('id', $id)->field('cate_id,cate_pid,cate_ids')->find();
        $goodsCate = [];
        $cate_id=0;
        $xcate_id=0;
        if ($goodsCateRel) {
            // 主分类：cate_pid=主一级，cate_id=主末级
            $cate_id = $goodsCateRel['cate_pid'] ?? 0;
            $xcate_id = $goodsCateRel['cate_id'] ?? 0;

            // 全量分类来自 cate_ids JSON：pid=0 的为一级 [id]，pid>0 的为 [pid,id]
            $allCateIds = json_decode($goodsCateRel['cate_ids'] ?? '[]', true) ?: [];
            $catePidMap = $allCateIds ? (new goodsCate())->whereIn('id', $allCateIds)->column('pid', 'id') : [];
            foreach ($allCateIds as $cid) {
                $cid = (int) $cid;
                if ($cid <= 0) {
                    continue;
                }
                $pid = (int) ($catePidMap[$cid] ?? 0);
                if ($pid > 0) {
                    $goodsCate[] = [$pid, $cid];
                } else {
                    $goodsCate[] = [$cid];
                }
            }
        }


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
            // gid 必须是本商品分类树里的模板。历史上「选择规格」是全站模板扁平下拉，
            // 会出现商品分类是按键开关、gid 却指向连接器模板这种挂错树的情况——
            // 编辑器就会拿连接器的规格项当「大类」。挂错树时按商品分类重推（保存时自愈写回）。
            $gidTpl = $goodsRuleTplModel->where('id', $info['gid'])->find();
            if ($gidTpl && in_array((int) $gidTpl['cid'], array_map('intval', $allCateIds ?? []), true)) {
                $gid = (int) $info['gid'];
            }
        }
        if (!$gid && $cate_id > 0) {
            $gid = $goodsRuleTplModel->where('cid', $cate_id)->value('id');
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
            'checkarray'=>$array,
            'ids'=>$ids,
            'pid'=>$cate_id??0,
            'xid'=>$xcate_id??0,
            'content' => ['content' => $info['content'] ?? ''],
            'attrData' => json_decode($info['attrs'] ?? '[]', true) ?: [],
            'goods_cate' => $goodsCate,

        ];

        $return = array_merge($base, $this->getBaseParam());

        return dataReturn(0, 'success', $return);
    }

    /**
     * 构建基础信息（编辑器用的全站静态下拉数据）
     *
     * 这份数据是「全站配置」而不是商品数据：规格模板 227 行、分类 340 行、标签、运费模板、base 配置……
     * 实测 ~100ms / 102KB，且每开关一次商品编辑器就要整份重查一遍。这里做两件事：
     *   1) 结果缓存 60 秒；版本号沿用 bumpCateCache() 的戳 → 增删改商品/上下架后立即失效；
     *   2) 砍掉编辑器用不到的部分：brands（1000 行）与 attr（参数模板，编辑器早就不填了）前端从不读，
     *      rule 只留「类目 id → 规格模板 id」映射需要的 id/cid（原来回全字段含 value JSON）。
     *
     * @param int $isxian 1=线材线束（分类只取 144 子树）
     * @return array
     */
    public function getBaseParam($isxian = 0): array
    {
        $cacheKey = 'admin_goods_base_' . ($isxian == 1 ? 'x' : 'n') . '_' . cateCacheVer();
        $cached = cache($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->buildBaseParam((int) $isxian);
        cache($cacheKey, $data, 60);

        return $data;
    }

    /**
     * getBaseParam 的真实查询：只放全站静态配置，结果会被缓存 60 秒
     */
    private function buildBaseParam(int $isxian): array
    {
        $rule = Db::name('goods_rule_tpl')->field('id,cid')->order('cid asc, id asc')->select()->toArray();

        $goodsCateModel = new goodsCate();
        $wh = [
            'status' => 1,
        ];
        if ($isxian == 1) {

            $wh = [
                'status' => 1,
                'id' => 144
            ];

            $un = [
                'pid' => 144
            ];

            $cate = $goodsCateModel
                ->field('id,pid,name')
                ->where($wh)
                ->whereOr($un)
                ->select()
                ->toArray();

        } else {
            $cate = $goodsCateModel->getAllList($wh, 'id,pid,name', 'sort asc, id asc')['data']->toArray();
        }

        $labelModel = new UserLabel();
        $labelList = $labelModel->getAllList([], 'id value,name', 'id asc')['data']->toArray();

        $shippingTemplatesModel = new ShippingTemplates();
        $list = array_map(function ($t) {
            return ['id' => intval($t['id']), 'name' => '配送区 ' . intval($t['id'])];
        }, $shippingTemplatesModel->getAllList([], 'id,regions', 'id asc')['data']->toArray());
        $base =  getConfByType('base');
        $price1 = $base['price1'];
        $price100 = $base['price100'];
        $price1000 = $base['price1000'];
        $price10000 = $base['price10000'];
        return [
            'rule' => $rule,
            'cate' => makeTree($cate),
            'label' => $labelList,
            'tpl' => $list,
            'price1'=>$price1,
            'price100'=>$price100,
            'price1000'=>$price1000,
            'price10000'=>$price10000,

        ];
    }

    /**
     * 审核商品
     * @param array $param
     * @return array
     */
    public function examine(array $param): array
    {
        if ($param['type'] == 2 && empty($param['remark'])) {
            return dataReturn(-2, '请输入审核意见');
        }

        // 审核通过
        if ($param['type'] == 1) {
            $data['status'] = 2;
            $data['update_time'] = now();
            $data['is_show'] = 1;
        } else {
            $data['status'] = 3;
            $data['update_time'] = now();
            $data['remark'] = $param['remark'];
        }

        $res = (new Goods())->updateByIds($data, $param['id']);

        add_goods_log((string) $param['id'], $param['type'] == 1 ? 20 : 21);

        return $res;
    }

    /**
     * 删除商品（移入回收站，只改标志位，图片/资料文件原样保留，便于回收站恢复）
     * @param string $id
     * @return array
     */
    public function delGoods(string $id): array
    {
        bumpCateCache();
        $goodsModel = new GoodsModel();
        $res = $goodsModel->updateByWhere([
            'is_show' => 2,
            'is_del' => 1
        ], [

            ['id', 'in', $id]
        ]);

        add_goods_log($id, 13);

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 彻底删除商品：数据库行 + 各文件字段 + 该 SKU 的资源文件夹一并删除（不可恢复）
     * 支持单个 id / 逗号串 / 数组（后台列表可多选批量删除）
     * @param string|array $id
     * @return array
     */
    public function delRealGoods($id): array
    {
        $ids = is_array($id) ? $id : explode(',', (string) $id);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return dataReturn(0, '操作成功');
        }

        $goodsModel = new GoodsModel();
        $val = new GoodsRuleValue();
        $res = dataReturn(0, '操作成功');

        foreach ($ids as $gid) {
            // 删除文件字段
            $goodsInfo = $goodsModel->where('id', $gid)->find();
            $sku = '';
            $sellerId = 0;
            if ($goodsInfo) {
                $sku = (string) ($goodsInfo['sku'] ?? '');
                $sellerId = (int) ($goodsInfo['seller_id'] ?? 0);
                $this->deleteGoodsFiles($goodsInfo);
                // 商品没了，它的历史日志一并清掉，避免列表里出现悬空商品名
                Db::name('seller_log')->where('goods_id', $gid)->delete();
            }

            $res = $goodsModel->delById($gid);
            $val->delByWhere(['goods_id' => $gid]);

            // 删除 /storage/product/<SKU>/ 与对应的水印缓存目录
            if ($sku !== '') {
                $this->deleteGoodsResourceDirs($sku);
                // 保留一条「彻底删除」的痕迹（商品行已删，商品名会为空，SKU 仍在）
                add_seller_log($sellerId, $gid, 16, '', $sku);
            }
        }

        bumpCateCache();

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * clearGoods：分批清空回收站 / 彻底删除指定商品（id 为空或 'all' 时清空整个回收站）
     * 每次最多删 $limit 条，返回本批删掉的 id 与剩余数量；前端循环调用直到 remaining=0
     * （原来一次 select 全表再逐条删，16000+ 条必超时/耗尽内存，表现为 500）
     * 顺序刻意「先删库行、再删文件」：中途失败时没删的行仍留在回收站，重试可继续，
     * 不会出现「库里有行、文件却已删」的半残状态
     */
    public function clearGoods($id, int $limit = 200): array
    {
        // 每批上限收口到 10~500，防止前端传 0 或超大值把参数搞坏
        $limit = max(10, min(500, $limit));
        // 规格值表模型：商品删掉后它的规格勾选也要清掉（前台筛选查这张表）
        $val = new GoodsRuleValue();
        // 商品表模型
        $goodsModel = new GoodsModel();
        // 回收站条件：is_del=1 即「已移入回收站」的商品
        $where = [['is_del', '=', 1]];

        // 把传入 id 统一成字符串（可能是数组，也可能是逗号串）
        $idStr = is_array($id) ? implode(',', $id) : (string) $id;
        // 传了具体 id 就只删这些；'all' 或不传 = 整个回收站
        if ($idStr !== '' && $idStr !== 'all') {
            // 逐个转整数并去重，防止非数字把 SQL 搞坏
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idStr)))));
            // 一个合法 id 都没有时追加 in [-1]，让本批查询直接为空（TP8 要求三参写法，裸数组会报「查询表达式错误」）
            $where[] = ['id', 'in', $ids ?: [-1]];
        }

        // 只取本批需要的字段 + 最多 $limit 条，按 id 升序保证循环稳定推进
        $fg = $goodsModel->where($where)
            ->field('id,sku,seller_id,slider_image,img3dlist,imglist,logoimg,epdf,ppdf,img2d,img3d,sgsimg,comimg,video_src')
            ->order('id', 'asc')
            ->limit($limit)
            ->select()
            ->toArray();

        // 本批实际删掉的商品 id，返回给前端累计进度
        $doneIds = [];

        foreach ($fg as $v) {
            // 当前商品 id 转整数
            $gid = (int) $v['id'];
            // 先删商品行；这一步成功才算「本批删掉」
            $res = $goodsModel->delById($gid);
            // 模型返回非成功（code 不为 0）说明没删掉，跳过文件删除，留到下次重试
            if (!is_array($res) || ($res['code'] ?? 0) !== 0) {
                continue;
            }
            // 行已删，再清它的规格勾选，避免前台筛选挂悬空数据
            $val->delByWhere(['goods_id' => $gid]);
            // 该商品的历史日志一并清掉，避免列表出现悬空商品名
            Db::name('seller_log')->where('goods_id', $gid)->delete();

            // 删除数据库里各文件字段对应的物理文件
            $this->deleteGoodsFiles($v);

            // SKU 兼作资源目录名，空 SKU 说明没有资源目录可删
            $sku = (string) ($v['sku'] ?? '');
            if ($sku !== '') {
                // 删除 /storage/product/<SKU>/ 与水印缓存里的同名目录
                $this->deleteGoodsResourceDirs($sku);
                // 留一条「彻底删除」痕迹（商品行已删，商品名留空，SKU 仍在）
                add_seller_log((int) ($v['seller_id'] ?? 0), $gid, 16, '', $sku);
            }

            // 记录本批删掉的 id
            $doneIds[] = $gid;
        }

        // 分类缓存里有商品数与列表，删完必须失效
        bumpCateCache();

        // 本批处理完后回收站还剩多少行（前端据此决定是否继续）
        $remaining = (int) $goodsModel->where($where)->count();

        // 主动释放本请求的查询结果与 PDO 连接，避免长循环把内存留在 worker 里
        try {
            Db::connect()->close();
        } catch (\Throwable $e) {
            // 关闭失败不影响删除结果，忽略
        }

        return dataReturn(0, '操作成功', [
            'ids'       => $doneIds,
            'deleted'   => count($doneIds),
            'remaining' => $remaining,
        ]);
    }

    /**
     * 恢复商品（移出回收站并直接上架）
     * @param string $id
     * @return array
     */
    public function recover(string $id): array
    {
        $goodsModel = new GoodsModel();
        $res = $goodsModel->updateByWhere([
            'is_del' => 2,
            'is_show' => 1
        ], [

            ['id', 'in', $id]
        ]);

        add_goods_log($id, 17);
        bumpCateCache();

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 重新提审商品
     * @param int $id
     * @return array
     */
    public function submitGoods(int $id): array
    {
        $goodsModel = new GoodsModel();
        $res = $goodsModel->updateByWhere([
            'is_del' => 2
        ], [

            ['id', 'in', $id]
        ]);

        $res['msg'] = '操作成功';
        return $res;
    }

    /**
     * 选择产品生成海报
     * @param $id
     */
    public function getPoster($id)
    {


        $goodsModel = new Goods();
        $str = implode(',', $id);

        $goodslist = $goodsModel->whereIn('id', $str)->order('id desc')->limit(63)->select()->each(function ($item) {
            $item->slider_image = json_decode($item->slider_image, true)['0'];
            //  $item->listprice = json_decode($item->listprice, true);
        });
        $poster = getConfByType('poster');
        return dataReturn(0, 'success', [
            'list' => $goodslist->toArray(),
            'poster' => $poster
        ]);

    }

    /**
     * @param $param
     * 导出商品
     */
    public function exportExcel($param)
    {

        try {


            // 参数验证
            if (empty($param['id'])) {

                return json(['code' => 400, 'msg' => '参数错误']);
            }

            // 创建临时目录
            $tempDir = Filesystem::disk('public')->path('temp/' . uniqid());
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // 生成Excel文件
            $excelFile = $this->generateExcel($param, $tempDir);

            // 收集需要打包的文件
            $files = $this->collectFiles($param['id'], $tempDir);

            // 创建ZIP压缩包
            $zipFile = $this->createZip($tempDir, $files, $excelFile);

            // 返回下载地址
            return dataReturn(200, 'success', [
                'url' => config('filesystem.disks.public.url') . '/temp/' . basename($tempDir) . '.zip'
            ]);

        } catch (Exception $e) {

            // 清理临时文件
            if (isset($tempDir)) {
                $this->deleteDirectory($tempDir);
            }
            return json(['code' => 500, 'msg' => '导出失败: ' . $e->getMessage()]);
        }
    }

    private function generateExcel($param, $tempDir)
    {
        // 原导出Excel逻辑（路径改为临时目录）
        $filename = 'goods_export_' . date('YmdHis') . '.xlsx';
        $filePath = $tempDir . '/' . $filename;

        // 2. 查询数据（包含完整字段）
        $data = Db::name('goods')
            ->field('*')
            ->whereIn('id', $param['id'])
            ->order('id', 'desc')
            ->select()
            ->toArray();


        if (empty($data)) {
            return json(['code' => 404, 'msg' => '没有可导出的数据']);
        }

        // 3. 创建 Spreadsheet 对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 4. 设置标题行（严格对应模板）
        $headers = [
            'SKU 唯一(一定要唯一)', '供应商ID', '产品名', '商品副标题', '产品原料号',
            '分类ID(格式 大类|子类)', '单位', '产品多图', '销量', '点击量', '收藏数',
            '基本价', '产量', '交期', '生产周期', '库存', '最小起订量', '重量 KG',
            '体积 m³', '是否上架 1:是 2:否 3:违规下架', '是否热门 1:是 2:否',
            '是否推荐 1:是 2:否', '是否新品 1:是 2:否', '是否删除 1:是 2:否',
            'seo标题', 'seo关键词', 'seo描述', '状态 1:待审核 2:审核通过 3:审核拒绝',
            '创建时间 格式 2024/12/16 10:07:00', '更新时间', '品牌ID', '绑定的属性id',
            '产品logo', 'PDF工程图', 'PDF产品图', '2D图', '3D图', 'SGS图', '承诺书',
            '价格区间', '替代料 名称用||间隔 如|sku0001|sku00002|', '备注',
            '材质', '是否品牌', '是否线材', '多PIN'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // 5. 填充数据
        $row = 2;
        foreach ($data as $item) {
            // 特殊字段处理
            $processed = [
                $item['sku'],
                $item['seller_id'],
                $item['name'],
                $item['sub_name'],
                $item['osku'],
                $this->formatCategory($item),
                $item['unit'],
                $this->formatImages($item['slider_image']),
                $item['sales'],
                $item['views'],
                $item['collects'],
                $this->formatPrice($item['price']),
                $item['cost_price'],
                $item['original_price'],
                $item['spu'],
                $item['stock'],
                $item['moq'],
                $item['weight'],
                $item['volume'],
                $item['is_show'],
                $item['is_hot'],
                $item['is_recommend'],
                $item['is_new'],
                $item['is_del'],
                $item['seo_title'],
                $item['seo_keywords'],
                $item['seo_desc'],
                $item['status'],
                $this->formatDateTime($item['create_time']),
                $this->formatDateTime($item['update_time']),
                $item['brand_id'],
                $item['gid'],
                $this->formatFileUrl($item['logoimg']),
                $this->formatFileUrl($item['epdf']),
                $this->formatFileUrl($item['ppdf']),
                $this->formatFileUrl($item['img2d']),
                $this->formatFileUrl($item['img3d']),
                $this->formatFileUrl($item['sgsimg']),
                $this->formatFileUrl($item['comimg']),
                $this->formatPriceRange($item['listprice']),
                $this->formatRsku($item['rsku']),
                $item['beizhu'],
                $item['caizhi'],
                $item['isbrand'],
                $item['isxian'],
                $this->formatPin($item['pin'])
            ];

            // 逐列处理保证格式
            $col = 'A';
            foreach ($processed as $value) {
                $sheet->setCellValueExplicit($col . $row, $value, DataType::TYPE_STRING);
                $col++;
            }
            $row++;
        }


        // 6. 设置列格式
        $this->setColumnFormats($sheet, $row);

        // 7. 保存文件
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $filename;
    }

    private function formatCategory($item)
    {
        if (!is_array($item)) {
            return '';
        }
        $leaf = $item['cate_id'] ?? 0;
        $top = $item['cate_pid'] ?? 0;
        return "{$leaf}|{$top}";
    }

    private function formatImages($json)
    {
        $images = json_decode($json, true) ?: [];
        return '["' . implode('","', $images) . '"]'; // 保持数组格式
    }

    private function formatPrice($value)
    {
        return number_format($value, 2, '.', '');
    }

    private function formatDateTime($value)
    {
        return date('Y/m/d H:i:s', strtotime($value));
    }

    private function formatFileUrl($path)
    {
        return $path ? $path : '';
    }

    private function formatPriceRange($json)
    {
        $data = json_decode($json, true) ?: [];
        $result = [];
        foreach ($data as $item) {
            $result[] = "{$item['num']}:{$item['price']}";
        }
        return implode(';', $result);
    }

    private function formatRsku($json)
    {
        $data = json_decode($json, true) ?: [];
        return '|' . implode('|', $data) . '|';
    }

    private function formatPin($json)
    {
        $data = json_decode($json, true) ?: [];
        $result = [];
        foreach ($data as $item) {
            $attrs = [];
            foreach ($item['attr'] as $attr) {
                $attrs[] = "{$attr['num']}={$attr['price']}";
            }
            $result[] = "{$item['name']}:{$item['no']}(" . implode(',', $attrs) . ")";
        }
        return implode(';', $result);
    }

    private function setColumnFormats($sheet, $row)
    {
        // 设置日期列格式
        $sheet->getStyle('Y2:Z' . ($row - 1))
            ->getNumberFormat()
            ->setFormatCode('yyyy/mm/dd hh:mm:ss');

        // 设置数值列格式
        $sheet->getStyle('L2:L' . ($row - 1))
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER_00);

        // 设置自动列宽
        foreach (range('A', 'AZ') as $col) {
            $sheet->getColumnDimension($col)
                ->setAutoSize(true);
        }


    }

    private function collectFiles($goodsIds, $tempDir)
    {
        $files = [];
        $goodsList = Db::name('goods')
            ->whereIn('id', $goodsIds)
            ->field('id,logoimg,epdf,ppdf,img2d,img3d,sgsimg,comimg,slider_image')
            ->select();

        foreach ($goodsList as $goods) {
            foreach ([
                         'logoimg', 'epdf', 'ppdf',
                         'img2d', 'img3d', 'sgsimg', 'comimg'
                     ] as $field) {
                if (empty($goods[$field])) continue;

                // 获取原始相对路径（示例：files/20250314/filename.jpg）
                $relativePath = ltrim(str_replace('/storage/', '', $goods[$field]), '/');

                // 构建完整源路径
                $sourcePath = Filesystem::disk('public')->path($relativePath);

                if (!file_exists($sourcePath)) {
                    Log::error("文件不存在: {$sourcePath}");
                    continue;
                }

                // 在临时目录创建相同目录结构
                $destPath = $tempDir . '/' . $relativePath;
                $destDir = dirname($destPath);

                if (!is_dir($destDir)) {
                    mkdir($destDir, 0755, true); // 递归创建目录
                }

                if (!copy($sourcePath, $destPath)) {
                    Log::error("文件复制失败: {$sourcePath} => {$destPath}");
                    continue;
                }
                // 记录相对路径用于ZIP打包
                $files[] = [
                    'local_path' => $destPath,
                    'zip_path' => $relativePath // 保持原始目录结构
                ];

                if (!empty($goods['slider_image'])) {
                    $sliderImages = json_decode($goods['slider_image'], true);
                    foreach ($sliderImages as $index => $imageUrl) {
                        $this->processSliderImage($imageUrl, $tempDir, $files, $index + 1);
                    }
                }


            }
        }


        return $files;
    }

    private function processSliderImage($imageUrl, $tempDir, &$files)
    {
        try {
            // 解析URL路径（示例：http://www.qd.com/storage/local/20241120/xxx.jpg）
            $parsedUrl = parse_url($imageUrl);
            $urlPath = ltrim($parsedUrl['path'], '/');

            // 转换URL路径为存储路径（去除/storage前缀）
            $relativePath = preg_replace('/^storage\//', '', $urlPath);

            $sourcePath = Filesystem::disk('public')->path($relativePath);
            $destPath = $tempDir . '/slider_images/' . $relativePath;

            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            $fileInfo = [
                'source' => $sourcePath,
                'dest' => $destPath,
                'zip_path' => str_replace($tempDir . '/', '', $destPath),

            ];

            if (copy($sourcePath, $destPath)) {

                $files[] = $fileInfo;

            }

            return $files;

        } catch (Exception $e) {
            Log::error("处理轮播图失败：{$imageUrl}，错误：" . $e->getMessage());
        }
    }

    private function createZip($tempDir, $files, $excelFile)
    {


        $zip = new ZipArchive();
        $zipPath = $tempDir . '.zip';

        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            throw new Exception('无法创建ZIP文件');
        }


        foreach ($files as $file) {
            // 按原始目录结构添加到ZIP
            if (isset($file['dest'])) {
                $zip->addFile($file['dest'], $file['zip_path']);
            } else {
                $zip->addFile($file['local_path'], $file['zip_path']);
            }
        }

        $zip->addFile($tempDir . '/' . $excelFile, $excelFile);

        // 添加目录空文件夹（可选）
        $this->addEmptyDirs($zip, $tempDir);

        $zip->close();
        return $zipPath;
    }

    private function addEmptyDirs($zip, $path, $parent = '')
    {
        $dirs = array_filter(glob($path . '/*'), 'is_dir');
        foreach ($dirs as $dir) {
            $dirName = $parent . basename($dir) . '/';
            $zip->addEmptyDir($dirName);
            $this->addEmptyDirs($zip, $dir, $dirName);
        }
    }

    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->deleteDirectory("$dir/$file") : unlink("$dir/$file");
        }
        rmdir($dir);
    }


    public function sortUpdate($array){
        $goods = new Goods();

        $goods->updateById(['sort'=>$array['sort']],$array['id']);

        return jsonReturn(0 ,'排序成功');
    }
    
        public function sordUpdate($array){
        $goods = new Goods();

        $goods->updateById(['sord'=>$array['sord']],$array['id']);

        return jsonReturn(0 ,'排序成功');
    }


    public function baoguangUpdate($array)
    {
        $goods = new Goods();

        if ($array['type'] == 2) {
            return (new Goods())->updateByIds(['is_open' => $array['type'], 'isc' => 0], $array['id']);
        } else {
            return (new Goods())->updateByIds(['is_open' => $array['type'], 'isc' => 1], $array['id']);
        }
    }

    /**
     * 为文件添加水印 - 参考批量导入的简单实现
     * @param string $filePath 文件路径
     * @return string 加水印后的文件路径
     */
    private function addWatermarkToFile(string $filePath): string
    {
        // 直接使用批量导入中的路径处理方式
        $absolutePath = $this->convertToLocalPath($filePath);

        if (!file_exists($absolutePath)) {
            return $filePath; // 文件不存在，返回原路径
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        try {
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                // 图片水印
                $this->addImageWatermark($absolutePath);
            } elseif ($extension === 'pdf') {
                // PDF水印
                $watermarkedPath = $this->addPdfWatermark($absolutePath);
                if ($watermarkedPath !== $absolutePath) {
                    copy($watermarkedPath, $absolutePath);
                    unlink($watermarkedPath);
                }
            }
        } catch (Exception $e) {
            // 静默失败
        }

        return $filePath;
    }


    /**
     * 商品图片值（JSON 数组字符串 / 数组 / 单值）统一归档到 /storage/product/<子目录>/，
     * 并把入库地址改写成相对 URL（绝对 URL 也一并规整）。
     * 幂等：已在 product/ 下的地址只做相对化，不重复搬运。
     */
    private function archiveGoodsImages(int $goodsId, string $sku, array $values): void
    {
        $sub = $this->resolveArchiveSubDir($goodsId, $sku, $values);

        // Product_Source=1（自营/人工）按 2026-10-21 的规范命名：<SKU>_img1 / <SKU>_pdf / <SKU>_2D图…
        // 其它来源保持原有命名，避免波及 12.7 万条立创/华秋数据。
        $useNewNames = (int) Db::name('goods')->where('id', $goodsId)->value('Product_Source') === 1;
        $updates = [];

        $fields = ['slider_image', 'img3dlist', 'img2d', 'img3d', 'sgsimg', 'comimg', 'ppdf', 'imglist'];
        if (!$useNewNames) {
            $fields[] = 'epdf';
        }

        foreach ($fields as $field) {
            $val = $values[$field] ?? '';
            if ($val === '' || $val === null) {
                continue;
            }
            $new = $useNewNames
                ? goods_archive_value($field, $val, $sub, true)
                : $this->archiveImageValue($val, $sub);
            if ($new !== $val) {
                $updates[$field] = $new;
            }
        }

        // epdf 一律等于 ppdf（水印版由 WatermarkService 读取时生成）
        if ($useNewNames) {
            $pdf = $updates['ppdf'] ?? ($values['ppdf'] ?? '');
            if ($pdf !== '' && $pdf !== null && ($values['epdf'] ?? '') !== $pdf) {
                $updates['epdf'] = $pdf;
            }
        }

        // 轮播图归档会改文件名，pin[].img 存的还是旧路径；按索引建旧→新映射同步改写，
        // 否则重开编辑器时 pinIdxOfImg() 按文件名比对不上，绑定下拉显示「不绑定」
        if (!empty($updates['slider_image'])) {
            // 归档函数对数组/JSON 字符串都可能返回，统一转成数组再比对
            $rawOld = $values['slider_image'] ?? '';
            $rawNew = $updates['slider_image'];
            $oldSlider = is_array($rawOld) ? $rawOld : json_decode((string) $rawOld, true);
            $newSlider = is_array($rawNew) ? $rawNew : json_decode((string) $rawNew, true);
            if (is_array($oldSlider) && is_array($newSlider) && count($oldSlider) === count($newSlider)) {
                // 用 array_values 去掉可能的非连续键，保证按索引一一对应
                $map = array_combine(array_values($oldSlider), array_values($newSlider));
                $pins = json_decode((string) Db::name('goods')->where('id', $goodsId)->value('pin'), true);
                if (is_array($pins)) {
                    $changed = false;
                    foreach ($pins as &$pin) {
                        if (!empty($pin['img']) && isset($map[$pin['img']])) {
                            $pin['img'] = $map[$pin['img']];
                            $changed = true;
                        }
                    }
                    unset($pin);
                    if ($changed) {
                        $updates['pin'] = json_encode($pins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                }
            }
        }

        // 用户端展示图 logoimg 直接存**水印缓存地址**（后台/DB 里看到的地址与用户实际加载的一致，
        // 避免任何漏映射的出口把原图地址露出来）；读取时 mapUrl() 会补上版本令牌。
        $slider = json_decode((string) ($updates['slider_image'] ?? ($values['slider_image'] ?? '')), true);
        if (is_array($slider) && !empty($slider[0])) {
            $first = (string) $slider[0];
            $updates['logoimg'] = \app\common\service\WatermarkService::cacheUrlFor($first) ?: $first;
        }

        if (!empty($updates)) {
            (new Goods())->updateById($updates, $goodsId);
        }
    }

    /**
     * 归档子目录名。
     * 优先沿用「本商品图片已在 product/<子目录>/ 里的那个子目录」——同一商品的多类文件
     * （轮播图、资料 PDF 等）必须落进同一个目录，哪怕该目录名与当前 SKU 不一致
     * （历史上商品先按 ID 归档、之后才补 SKU），否则图与资料会被拆到两个目录。
     * 没有可沿用的目录时：SKU 优先，为空用商品 ID。
     */
    private function resolveArchiveSubDir(int $goodsId, string $sku, array $values): string
    {
        foreach (['slider_image', 'logoimg', 'img3dlist', 'img2d', 'img3d', 'sgsimg', 'comimg', 'ppdf', 'epdf', 'imglist'] as $field) {
            $sub = $this->productSubDirFromValue($values[$field] ?? '');
            if ($sub !== '') {
                return $sub;
            }
        }
        return $this->goodsImageSubDir($sku, $goodsId);
    }

    /**
     * 从字段值（JSON 数组字符串 / 数组 / 单值）里取出已有 /storage/product/<子目录>/ 的子目录名，
     * 没有则返回空串。
     */
    private function productSubDirFromValue($value): string
    {
        if (is_array($value)) {
            foreach ($value as $v) {
                $sub = $this->productSubDirFromValue($v);
                if ($sub !== '') {
                    return $sub;
                }
            }
            return '';
        }
        if (!is_string($value) || $value === '') {
            return '';
        }
        if ($value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                return $this->productSubDirFromValue($arr);
            }
        }
        if (preg_match('#/storage/product/([^/]+)/#i', $value, $m)) {
            $sub = rawurldecode($m[1]);
            if ($sub !== '' && strpos($sub, '..') === false) {
                return $sub;
            }
        }
        return '';
    }

    /**
     * 归档子目录名：SKU 优先（去掉路径分隔符等不安全字符），为空则用商品 ID。
     */
    private function goodsImageSubDir(string $sku, int $goodsId): string
    {
        $sku = trim($sku);
        if ($sku !== '') {
            $safe = goods_safe_name($sku);
            if ($safe !== 'unknown') {
                return $safe;
            }
        }
        return (string) $goodsId;
    }

    /**
     * 递归处理字段值里的图片地址（JSON 数组字符串 / 数组 / 单值）
     */
    private function archiveImageValue($value, string $sub)
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->archiveImageValue($v, $sub);
            }
            return $value;
        }
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if ($value[0] === '[') {
            $arr = json_decode($value, true);
            if (is_array($arr)) {
                return json_encode($this->archiveImageValue($arr, $sub), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return $this->archiveImagePath($value, $sub);
    }

    /**
     * 归档单个地址：把 /storage 下的文件复制到 product/<sub>/，返回新的相对 URL。
     * 文件不在本机、或已是 product/ 下的地址时不做搬运。
     * 只复制不搬移：同一张图可能被其它商品/资源库引用，移走会让它们 404。
     */
    private function archiveImagePath(string $url, string $sub): string
    {
        $rel = $this->storageRelativePath($url);
        if ($rel === '' || strpos($rel, '..') !== false) {
            return $url;
        }
        if (strpos($rel, 'product/') === 0) {
            return '/storage/' . $rel;
        }

        $src = Filesystem::disk('public')->path($rel);
        if (!is_file($src)) {
            return $url;
        }

        $name = basename($rel);
        $dir = Filesystem::disk('public')->path('product/' . $sub);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $target = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;

        if (!$this->isSameFile($src, $target)) {
            if (is_file($target)) {
                $name = $this->uniqueFileName($name, $dir);
                $target = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;
            }
            if (!@copy($src, $target)) {
                return $url;
            }
        }

        return '/storage/product/' . $sub . '/' . $name;
    }

    private function isSameFile(string $a, string $b): bool
    {
        return is_file($b) && filesize($a) === filesize($b) && md5_file($a) === md5_file($b);
    }

    private function uniqueFileName(string $name, string $dir): string
    {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        for ($i = 1; $i < 100; $i++) {
            $candidate = $base . '_' . $i . ($ext !== '' ? '.' . $ext : '');
            if (!is_file(rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $candidate)) {
                return $candidate;
            }
        }
        return uniqid() . ($ext !== '' ? '.' . $ext : '');
    }

    /**
     * 「绝对 URL / /storage/xxx / storage/xxx」→ storage 下的相对路径（去域名、去查询串）
     */
    private function storageRelativePath(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^(?:https?:)?//[^/]+(.*)$#i', $url, $m)) {
            $url = $m[1];
        }
        $pos = strpos($url, '/storage/');
        if ($pos !== false) {
            $rel = substr($url, $pos + strlen('/storage/'));
        } else {
            $rel = ltrim($url, '/');
            if (strpos($rel, 'storage/') === 0) {
                $rel = substr($rel, strlen('storage/'));
            }
        }
        foreach (['?', '#'] as $mark) {
            if (($p = strpos($rel, $mark)) !== false) {
                $rel = substr($rel, 0, $p);
            }
        }
        return rawurldecode($rel);
    }

    /**
     * 地址 → 本机绝对路径。
     * 只处理 storage 体系内的地址（绝对 URL / /storage/... / storage/...），其它原样返回。
     * 注意不要用 filter_var(FILTER_VALIDATE_URL)：它对含中文等非 ASCII 字符的 URL 一律返回 false，
     * 会让中文文件名解析失败（历史上导致 addWatermarkToFile 静默跳过、logoimg 404）。
     */
    private function convertToLocalPath(string $filePath): string
    {
        $filePath = trim($filePath);
        if ($filePath === '') {
            return '';
        }
        if (strpos($filePath, '/storage/') === false && stripos($filePath, 'storage/') !== 0) {
            return $filePath;
        }
        $rel = $this->storageRelativePath($filePath);
        if ($rel === '' || strpos($rel, '..') !== false) {
            return $filePath;
        }
        return Filesystem::disk('public')->path($rel);
    }




    /**
     * 图片水印 - 直接使用批量导入中的逻辑
     */
    private function addImageWatermark(string $filePath)
    {

        // 先拷贝原图到新文件
        $pathInfo = pathinfo($filePath);
        $newFilePath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_watermark.' . $pathInfo['extension'];


        // 拷贝原图
        copy($filePath, $newFilePath);

        // 对新文件添加水印
        $image = \think\Image::open($newFilePath);
        $image->water(public_path('statics/home/default/image/shuiyin.png'))->save($newFilePath);


    }

    /**
     * PDF水印 - 直接使用批量导入中的逻辑
     */
    private function addPdfWatermark(string $sourcePath): string
    {
        $outputPath = tempnam(sys_get_temp_dir(), 'watermark_');




        try {
            $pdf = new Fpdi();
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);

            $pageCount = $pdf->setSourceFile($sourcePath);

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $templateId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($templateId);

                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);

                $pdf->useTemplate($templateId, 0, 0, $size['width'], $size['height'], true);

                // 设置水印 - 使用批量导入中的水印文字
                $pdf->SetFont('stsongstdlight', 'B', 60);
                $pdf->SetTextColor(200, 200, 200);
                $pdf->SetAlpha(0.3);

                $x = $size['width'] / 2;
                $y = $size['height'] / 2;

                $pdf->Rotate(45, $x, $y);
                $pdf->Text(0, $y, 'CONNECTOR-SHOPPING  CONNECTOR-SHOPPING');
                $pdf->Rotate(0);
            }

            $pdf->Output($outputPath, 'F');
            return $outputPath;

        } catch (Exception $e) {
            if (file_exists($outputPath)) {
                unlink($outputPath);
            }
            return $sourcePath; // 失败时返回原文件
        }
    }


    /**
     * 获取商家操作日志列表
     * @param array $params
     * @return array
     */
    public function listlog(array $params): array
    {
        try {
            // 构建查询条件
            $query = Db::name('seller_log')
                ->alias('sl')
                ->field('sl.*, s.name as seller_name, g.name as goods_name, g.sku as nsku')
                ->leftJoin('seller s', 'sl.seller_id = s.id')
                ->leftJoin('goods g', 'sl.goods_id = g.id')
                ->order('sl.ctime', 'desc');

            // 筛选条件
            if (!empty($params['type'])) {
                $query->where('sl.type', $params['type']);
            }

            // 按 SKU 筛：用日志自己的 sl.sku，商品删掉后仍能筛出来
            if (!empty($params['goods_sku'])) {
                $query->where('sl.sku', 'like', '%' . trim($params['goods_sku']) . '%');
            }

            if (!empty($params['seller_id'])) {
                $query->where('sl.seller_id', $params['seller_id']);
            }

            // 时间范围（ctime 是 'Y-m-d H:i:s' 字符串，字典序比较即可）
            if (!empty($params['start_date'])) {
                $query->where('sl.ctime', '>=', date('Y-m-d 00:00:00', strtotime($params['start_date'])));
            }
            if (!empty($params['end_date'])) {
                $query->where('sl.ctime', '<=', date('Y-m-d 23:59:59', strtotime($params['end_date'])));
            }

            // 分页参数
            $page = isset($params['page']) ? max(1, intval($params['page'])) : 1;
            $limit = isset($params['limit']) ? max(1, intval($params['limit'])) : 20;
            $offset = ($page - 1) * $limit;

            // 获取总数
            $total = $query->count();

            // 获取分页数据
            $list = $query->limit($offset, $limit)->select()->toArray();

            $typeMap = get_seller_log_type();

            // 处理每个日志项
            foreach ($list as $k => &$v) {
                // 安全地处理sku查找
                $searchSku = $v['nsku'] ?: $v['sku'];

                if (!empty($searchSku)) {
                    $unk = Db::name('goods')
                        ->field('id, sku')
                        ->where('osku', $searchSku)
                        ->find();
                } else {
                    $unk = null;
                }

                // 安全地分配值
                $v['yid'] = $unk['id'] ?? null;
                $v['ysku'] = $unk['sku'] ?? null;
                $v['sku'] = $searchSku; // 直接使用搜索的sku
                $v['type_name'] = $typeMap[$v['type']] ?? ('类型' . $v['type']);
            }
            unset($v); // 解除引用

            // 获取未读消息数量
            $unreadCount = Db::name('seller_log')
                ->where('is_new', 1)
                ->count();

            return [
                'list' => $list,
                'total' => $total,
                'unread_count' => $unreadCount,
                'types' => $typeMap
            ];

        } catch (\Exception $e) {
            throw new \Exception('获取操作日志失败：' . $e->getMessage());
        }
    }

    /**
     * 获取未读消息数量
     * @param array $params
     * @return array
     */
    public function unreadCount(array $params): array
    {
        try {
            $query = Db::name('seller_log')->where('is_new', 1);



            // 如果有商户ID参数，则只统计该商户的未读消息
            if (!empty($params['seller_id'])) {
                $query->where('seller_id', $params['seller_id']);
            }

            $count = $query->count();


            return ['count' => $count];

        } catch (\Exception $e) {
            throw new \Exception('获取未读消息数量失败：' . $e->getMessage());
        }
    }

    /**
     * 标记单条消息为已读
     * @param array $params
     * @return bool
     */
    public function markAsRead(array $params): bool
    {
        try {
            if (empty($params['id'])) {
                throw new \Exception('消息ID不能为空');
            }

            $result = Db::name('seller_log')
                ->where('id', $params['id'])
                ->update([
                    'is_new' => 0,
                    'update_time' => date('Y-m-d H:i:s')
                ]);

            if ($result === false) {
                throw new \Exception('标记已读失败');
            }

            return true;

        } catch (\Exception $e) {
            throw new \Exception('标记已读失败：' . $e->getMessage());
        }
    }

    /**
     * 标记所有消息为已读
     * @param array $params
     * @return bool
     */
    public function markAllAsRead(array $params): bool
    {
        try {
            $updateData = [
                'is_new' => 0,
                'update_time' => date('Y-m-d H:i:s')
            ];

            // 如果有商户ID参数，则只标记该商户的消息
            if (!empty($params['seller_id'])) {
                $result = Db::name('seller_log')
                    ->where('seller_id', $params['seller_id'])
                    ->where('is_new', 1)
                    ->update($updateData);
            } else {
                // 标记所有消息为已读
                $result = Db::name('seller_log')
                    ->where('is_new', 1)
                    ->update($updateData);
            }

            if ($result === false) {
                throw new \Exception('标记全部已读失败');
            }

            return true;

        } catch (\Exception $e) {
            throw new \Exception('标记全部已读失败：' . $e->getMessage());
        }
    }


    /**
     * 获取sku
     * @param array $params
     * @return array
     */
    public function getBySku(array $params): array
    {
        try {
            $sku = isset($params['sku']) ? trim((string) $params['sku']) : '';
            if ($sku === '') {
                return [];
            }

            $list = Db::name('goods')
                ->alias('g')
                ->field('g.id,g.name,g.sku,g.is_open,s.name as seller_name')
                ->leftJoin('seller s', 'g.seller_id = s.id ')
                ->where('g.sku', $sku)
                ->where('g.is_show', 1)
                ->order('g.id', 'desc')
                ->select()->toArray();

            return isset($list[0]) ? $list[0] : [];

        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 标记单条消息为已读
     * @param array $params
     * @return bool
     */
    public function setExposure(array $params): bool
    {
        try {
            if (empty($params['id'])) {
                throw new \Exception('ID不能为空');
            }

            if($params['is_open'] == 0){
                $isc = 1;
            }else{
                $isc = 0;
            }

            $result = Db::name('goods')
                ->where('id', $params['id'])
                ->update([
                    'is_open' => $params['is_open'],
                    'isc'=>$isc

                ]);

            if ($result === false) {
                throw new \Exception('标记已读失败');
            }

            return true;

        } catch (\Exception $e) {
            throw new \Exception('标记已读失败：' . $e->getMessage());
        }
    }



    /**
     * 批量删除消息
     * @param array $params
     * @return array
     */
    public function batchDeleteMessages($params)
    {
        try {
            $ids = $params['ids'] ?? [];

            // 如果是全部清空
            if ($ids === 'all') {
                $result = Db::name('seller_log')->where('1=1')->delete();
                return [
                    'deleted_count' => $result,
                    'type' => 'all'
                ];
            }



            // 如果是批量删除选中的消息
            if (is_array($ids) && !empty($ids)) {
                $result = Db::name('seller_log')
                    ->where('id', 'in', $ids)
                    ->delete();

                return [
                    'deleted_count' => $result,
                    'type' => 'batch',
                    'ids' => $ids
                ];
            }

            return [
                'deleted_count' => 0,
                'type' => 'none'
            ];

        } catch (\Exception $e) {
            throw new \Exception('删除消息失败: ' . $e->getMessage());
        }
    }

    /**
     * 按时间删除消息
     * @param array $params
     * @return array
     */
    public function deleteMessagesByTimeSimple($params)
    {
        try {
            $timeRange = $params['time_range'] ?? '';

            $days = 0;
            switch ($timeRange) {
                case '1':
                    $days = 30;
                    break;
                case '3':
                    $days = 90;
                    break;
                case '6':
                    $days = 180;
                    break;
                default:
                    return [
                        'deleted_count' => 0,
                        'time_range' => $timeRange,
                        'message' => '无效的时间范围'
                    ];
            }

            if ($days > 0) {
                $date = date('Y-m-d H:i:s', time() - ($days * 24 * 60 * 60));

                // 直接使用 where 条件
                $result = Db::name('seller_log')
                    ->where('ctime', '<', $date)
                    ->delete();

                return [
                    'deleted_count' => $result,
                    'time_range' => $timeRange,
                    'condition_date' => $date
                ];
            }

            return [
                'deleted_count' => 0,
                'time_range' => $timeRange
            ];

        } catch (\Exception $e) {
            throw new \Exception('按时间删除消息失败: ' . $e->getMessage());
        }
    }



    /**
     * 删除商品相关的文件字段
     * @param array $goodsInfo
     */
    private function deleteGoodsFiles($goodsInfo)
    {
        // JSON 数组字段（多图/多文件）
        $multiFields = ['slider_image', 'img3dlist', 'imglist'];
        // 单文件字段（含商品视频）
        $singleFields = ['logoimg', 'epdf', 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg', 'video_src'];
        $fileFields = array_merge($multiFields, $singleFields);

        foreach ($fileFields as $field) {
            if (!empty($goodsInfo[$field])) {
                try {
                    if (in_array($field, $multiFields, true)) {
                        $images = is_array($goodsInfo[$field])
                            ? $goodsInfo[$field]
                            : json_decode($goodsInfo[$field], true);
                        if (is_array($images)) {
                            foreach ($images as $imagePath) {
                                $this->deletePhysicalFile(is_string($imagePath) ? $imagePath : ($imagePath['url'] ?? ''));
                            }
                        }
                    } else {
                        // 处理单文件字段
                        $this->deletePhysicalFile(is_array($goodsInfo[$field]) ? ($goodsInfo[$field]['url'] ?? '') : $goodsInfo[$field]);
                    }

                    // 删除数据库字段值
                    Db::name('goods')->where('id', $goodsInfo['id'])->update([$field => '']);

                } catch (Exception $e) {
                    Log::error("删除商品文件失败：商品ID {$goodsInfo['id']}, 字段 {$field}, 错误：" . $e->getMessage());
                }
            }
        }
    }

    /**
     * 商品资源目录（与导入侧 `public/storage/product/<SKU>/` 约定一致；SKU 里的 / 会变成子目录）。
     * 返回 [待删目录, 该目录的停止边界] 列表——边界外（product / watermark_image_cache 本身）永不触碰。
     * @param string $sku
     * @return array[]
     */
    private function goodsResourceDirs(string $sku): array
    {
        $sku = str_replace('\\', '/', trim($sku));
        $sku = trim($sku, '/');
        // 防目录穿越：SKU 里不允许出现 .. 或盘符
        if ($sku === '' || strpos($sku, '..') !== false || preg_match('#^[a-zA-Z]:#', $sku)) {
            return [];
        }

        $root = rtrim(app()->getRootPath(), '/\\') . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'storage';

        $sub = str_replace('/', DIRECTORY_SEPARATOR, $sku);

        $productBase = $root . DIRECTORY_SEPARATOR . 'product';
        $cacheBase = $root . DIRECTORY_SEPARATOR . 'watermark_image_cache' . DIRECTORY_SEPARATOR . 'product';

        return [
            ['dir' => $productBase . DIRECTORY_SEPARATOR . $sub, 'stop' => $productBase],
            ['dir' => $cacheBase . DIRECTORY_SEPARATOR . $sub, 'stop' => $cacheBase],
        ];
    }

    /**
     * 彻底删除某 SKU 的资源文件夹（含实时水印缓存副本），并顺手清掉因此变空的上级目录。
     */
    private function deleteGoodsResourceDirs(string $sku): void
    {
        foreach ($this->goodsResourceDirs($sku) as $item) {
            $dir = $item['dir'];
            $stop = $item['stop'];
            if (!is_dir($dir)) {
                continue;
            }

            $this->deleteDirectory($dir);

            // 回退清空上级空目录，但绝不越过 product / watermark_image_cache 这一层
            $parent = dirname($dir);
            while ($parent !== $stop && strlen($parent) > strlen($stop) && strpos($parent, $stop) === 0 && is_dir($parent)) {
                $items = array_diff(scandir($parent) ?: [], ['.', '..']);
                if (!empty($items)) {
                    break;
                }
                @rmdir($parent);
                $parent = dirname($parent);
            }
        }
    }

    /**
     * 删除物理文件
     * @param string $filePath
     */
    private function deletePhysicalFile($filePath)
    {
        if (empty($filePath) || !is_string($filePath)) {
            return;
        }

        $localPath = $this->convertToLocalPath($filePath);
        if (file_exists($localPath)) {
            unlink($localPath);
        }

        // 同时删除水印文件（如果存在）
        $pathInfo = pathinfo($localPath);
        $watermarkPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_watermark.' . $pathInfo['extension'];
        if (file_exists($watermarkPath)) {
            unlink($watermarkPath);
        }
    }


    /**
     * 获取商品批发价信息
     */
    public function getWholesaleInfo($params)
    {
        $id = $params['id'] ?? 0;
        if (!$id) {
            return [];
        }

        // 查询商品批发价信息
        $goods = Db::name('goods')
            ->where('id', $id)
            ->field('id, is_wholesale, min_quantity, wprice, promotion_dtime, promotion_ctime, wholesale_note')
            ->find();

        if (!$goods) {
            return [];
        }

        return $goods;
    }

    /**
     * 设置商品批发价
     */
    public function setWholesalePrice($params)
    {
        $id = $params['id'] ?? 0;
        if (!$id) {
            return false;
        }

        // 构建更新数据
        $updateData = [
            'is_wholesale' => isset($params['is_wholesale']) ? intval($params['is_wholesale']) : 1,
            'min_quantity' => $params['min_quantity'] ?? 0,
            'wprice' => $params['wprice'] ?? 0,
            'promotion_dtime' => $params['promotion_dtime'] ?? '',
            'promotion_ctime' => $params['promotion_ctime'] ?? '',
            'wholesale_note' => $params['wholesale_note'] ?? '',
            'update_time' => now()
        ];

        // 如果是清除操作，设置相应字段
        if (isset($params['is_wholesale']) && $params['is_wholesale'] == 0) {
            $updateData['min_quantity'] = 0;
            $updateData['wprice'] = 0;
            $updateData['promotion_dtime'] = '';
            $updateData['promotion_ctime'] = '';
            $updateData['wholesale_note'] = '';
        }

        // 更新数据库
        $result = Db::name('goods')
            ->where('id', $id)
            ->update($updateData);

        return $result !== false;
    }

    public function batchSetPrivilege($params){
        try {
            // 参数验证
            if (empty($params['ids'])) {
                return ['code' => 1, 'msg' => '请选择商品'];
            }

            if (empty($params['type'])) {
                return ['code' => 1, 'msg' => '请选择权限类型'];
            }

            // 处理商品ID
            $goodsIds = is_array($params['ids']) ? $params['ids'] : explode(',', (string)$params['ids']);

            // 去除空值和重复值
            $goodsIds = array_filter(array_unique($goodsIds));
            if (empty($goodsIds)) {
                return ['code' => 1, 'msg' => '商品ID不能为空'];
            }

            // 验证状态
            $status = isset($params['status']) ? (int)$params['status'] : 1;
            if (!in_array($status, [2, 1])) {
                $status = 2; // 默认开启
            }



            $field =  trim($params['type']) ;

            // 批量更新
            $updateData = [
                $field => $status,
                'update_time' => now()
            ];

            $result = Goods::whereIn('id', $goodsIds)
                ->update($updateData);

            if ($result === false) {
                return ['code' => 1, 'msg' => '权限设置失败'];
            }



            return [
                'code' => 0,
                'msg' => '设置成功',
                'data' => [
                    'affected_rows' => $result,
                    'goods_ids' => $goodsIds
                ]
            ];

        } catch (\Exception $e) {

            return ['code' => 1, 'msg' => '系统错误，请重试'];
        }
    }



}