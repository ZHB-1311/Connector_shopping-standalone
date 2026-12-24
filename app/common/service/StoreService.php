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

use addons\coupon\model\CouponReceiveLog;
use app\index\validate\ApplyValidate;
use app\common\model\goods\Goods;
use app\common\model\system\Article;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsBrands;
use app\common\model\goods\SellerGoodsCate;
use app\common\model\goods\SellerGoodsCateRelation;
use app\common\model\marketing\Coupon;
use app\common\model\seller\Seller;
use app\common\model\seller\SellerCate;
use app\common\model\seller\SellerFollowUser;
use app\common\model\seller\SellerJoinApply;
use app\common\model\seller\SellerType;
use app\common\model\goods\Journal;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Log;
use app\common\model\user\UserMessage;



class StoreService
{


    /**
     * 获取首页数据
     * @param int $id
     * @param int $type
     * @return array
     */
    public function getHomeData(int $id, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        // 商户基础信息
        $sellerInfo = (new Seller())->findOne([
            'id' => $id
        ], 'id,name,shop_logo,follow_num,score')['data'];
        if (empty($sellerInfo)) {
            return dataReturn(-10, '店铺错误');
        }

        $sellerInfo['follow_num'] = formatPopulation($sellerInfo['follow_num']);

        // 是否关注
        $isFollow = $this->getFollow(['id' => $id], $type);

        $goodsModel = new Goods();
        // 热销top3
        $rankList = $goodsModel->field('id,name,slider_image,sales,price,sku,bzs,bzdw')->where('seller_id', $id)->where('status', 2)
            ->where('is_show', 1)->order('sales desc')->limit(3)->select();
        foreach ($rankList as $key => $vo) {
            $rankList[$key]['slider_image'] = goods_viewer_image((string) json_decode($vo['slider_image'], true)[0]);
        }

        // 拥有推荐的商品 top5
        $recommendList = $goodsModel->field('id,name,slider_image,sales,price,sku,bzs,bzdw')->where('seller_id', $id)->where('status', 2)
            ->where('is_show', 1)->where('is_recommend', 1)->order('sales desc')->limit(6)->select();
        foreach ($recommendList as $key => $vo) {
            $slider = json_decode($vo['slider_image'], true);
            $recommendList[$key]['logo'] = goods_viewer_image((string) $slider[0]);
            unset($slider[0]);
            $recommendList[$key]['slider_image'] = goods_viewer_images(array_values($slider));
        }

        return dataReturn(0, 'success', compact('sellerInfo', 'rankList', 'recommendList', 'isFollow'));
    }

    // getFollow：查询当前登录用户是否已关注店铺（seller_id 取 $param['id']）；
    // $type 与调用方保持一致：1=接口 JWT 用户(getUserInfo)、2=PC 前台用户(getFrontUserInfo)
    function getFollow($param, int $type = 1)
    {
        $userInfo = $type == 1 ? getUserInfo() : getFrontUserInfo();
        // 是否关注
        $isFollow = (new SellerFollowUser())->findOne([
            'seller_id' => $param['id'],
            'user_id' => $userInfo['id'] ?? 0
        ], 'id')['data'];
        return !empty($isFollow);
    }

    /**
     * 关注店铺
     * @param array $param
     * @param int $type
     * @return array
     */
    // follow：关注/取消关注店铺（$param['type']=1 关注、2 取消）；重复关注不重复插行，
    // 取消时按实际删掉的行数扣 follow_num，避免关注数被反复加减造成偏差
    public function follow(array $param, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        if (empty($userInfo)) {
            return dataReturn(403, '请先登录');
        }

        $sellerFollowUser = new SellerFollowUser();
        $sellerModel = new Seller();
        // 关注
        if ($param['type'] == 1) {
            // 幂等：同一用户对同一店铺只允许一条关注记录，已存在直接按成功返回
            $exists = $sellerFollowUser->findOne([
                'seller_id' => $param['seller_id'],
                'user_id' => $userInfo['id']
            ], 'id')['data'];
            if (!empty($exists)) {
                return dataReturn(0, '关注成功');
            }

            $sellerFollowUser->insertOne([
                'seller_id' => $param['seller_id'],
                'user_id' => $userInfo['id'],
                'create_time' => now()
            ]);

            $sellerModel->where('id', $param['seller_id'])->inc('follow_num', 1)->update();

            return dataReturn(0, '关注成功');
        } else { // 取消
            // 先数行再删；没删到行就不动 follow_num，防止重复取消把关注数扣成虚低
            $delNum = intval($sellerFollowUser->where([
                'seller_id' => $param['seller_id'],
                'user_id' => $userInfo['id']
            ])->count());
            if ($delNum > 0) {
                $sellerFollowUser->delByWhere([
                    'seller_id' => $param['seller_id'],
                    'user_id' => $userInfo['id'],
                ]);
                $sellerModel->where('id', $param['seller_id'])->dec('follow_num', $delNum)->update();
            }

            return dataReturn(0, '取消成功');
        }
    }

    /**
     * 获取商品列表
     * @param array $param
     * @return array
     */
    public function getGoodsList(array $param): array
    {

        $where[] = ['seller_id', '=', $param['seller_id']];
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
        if (!empty($param['cate_id'])) {
            $list = $goodsModel->field('g.id,g.name,g.slider_image,g.sales,g.price,g.original_price,collects')->alias('g')
                ->leftJoin([SellerGoodsCateRelation::getTable() => 'c'], 'g.id = c.goods_id')
                ->where('c.cate_id', $param['cate_id'])
                ->where($where)->order($orderBy)->paginate(intval($param['limit'] ?? 10));
            return dataReturn(0, 'success', $list);
        } else {
            return $goodsModel->getPageList($param['limit'], $where, 'id,name,slider_image,sales,price,original_price,collects', $orderBy);
        }
    }

    /**
     * 获取待领取列表
     * @param array $param
     * @param int $type
     * @return array
     */
    public function getCouponList(array $param, int $type = 1): array
    {
        $couponModel = new Coupon();
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $userCouponNum = [];
        if (!empty($userInfo)) {
            $couponReceiveLogModel = new CouponReceiveLog();
            $hasReceived = $couponReceiveLogModel->field('coupon_id,count(*) as c_total')->where([
                ['user_id', '=', $userInfo['id']]
            ])->group('coupon_id')->select()->toArray();

            foreach ($hasReceived as $vo) {
                $userCouponNum[$vo['coupon_id']] = $vo['c_total'];
            }
        }

        $field = 'id,name,type,start_time,end_time,amount,validity_type,receive_useful_day,is_threshold,
        threshold_amount,max_receive_num,discount';
        $couponList = $couponModel->getAllList([
            'seller_id' => $param['seller_id']
        ], $field)['data'];

        // 过滤给前端
        foreach ($couponList as $key => $vo) {
            if (!empty($vo['start_time'])) {
                $couponList[$key]['start_time'] = date('Y-m-d', strtotime($vo['start_time']));
            }

            if (!empty($vo['end_time'])) {
                $couponList[$key]['end_time'] = date('Y-m-d', strtotime($vo['end_time']));
            }

            $couponList[$key]['received'] = 0;
            if (!isset($userCouponNum[$vo['id']])) {
                continue;
            }

            $receivedNum = $userCouponNum[$vo['id']];
            if ($receivedNum >= $vo['max_receive_num']) {
                $couponList[$key]['received'] = 1;
            }
        }

        return dataReturn(0, 'success', $couponList);
    }

    /**
     * 获取分类列表
     * @param array $param
     * @return array
     */
    public function getCateList(array $param): array
    {
        $sellerCateModel = new SellerGoodsCate();
        $list = $sellerCateModel->getAllList(['seller_id' => $param['seller_id']], 'id,name,pid', 'sort desc')['data'];
        if (!empty($list)) {
            $list = $list->toArray();
        }

        return dataReturn(0, 'success', makeTree($list));
    }

    /**
     * 搜索
     * @param array $param
     * @return array
     */
    public function search(array $param): array
    {
        $goodsModel = new Goods();

        $where[] = ['seller_id', '=', $param['seller_id']];
        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] = ['name', 'like', '%' . $param['keywords'] . '%'];
        $field = 'id,name,slider_image,sales,price,original_price';

        $list = $goodsModel->getPageList($param['limit'], $where, $field);
        $list['data']->each(function ($item) {
            $item->pic = json_decode($item['slider_image'], true)['0'];
            return $item;
        });

        return $list;
    }

    /**
     * @param $param
     * @param int $type
     * @return array
     */
    public function getInfoGoodsList($param, $type = 1)
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $info = $this->getStoreInfo($param);

        $goodsModel = new Goods();
        $goodsCateModel = new GoodsCate();

        $qlist = $this->getSellerCateCounts($param['id'], true);

        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }


        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');


        if (!empty($param['cate_id'])) {

            $where[] = ['g.seller_id', '=', $param['id']];
            $where[] = ['g.is_show', '=', 1];
            $where[] = ['is_del', '=', 2];
            $where[] = ['is_show', '=', 1];

            $where[] = ['is_copy', '=', 0];



            $orderBy = 'id desc';
            if (!empty($param['order_by_price'])) {
                if ($param['order_by_price'] == 1) {
                    $orderBy = 'price asc';
                } else {
                    $orderBy = 'price desc';
                }
            }

            $list = $goodsModel->field('g.id,g.name,g.slider_image,g.sales,g.price,g.original_price,collects,g.sku')->alias('g')
                ->whereRaw(cateMemberWhere($param['cate_id'], 'g'))
                ->where($where)->order($orderBy)->paginate(
                    [
                        'list_rows' => 30,
                        'query' => [
                            'id' => $param['id']
                        ],
                    ]
                );


        } else {

            $where[] = ['seller_id', '=', $param['id']];
            $where[] = ['is_show', '=', 1];
            $where[] = ['is_copy', '=', 0];
            if(@$param['wd'] != ''){
                $where[] = ['name|sku', 'like', "%$param[wd]%"];
            }
            $orderBy = 'id desc';
            if (!empty($param['order_by_price'])) {
                if ($param['order_by_price'] == 1) {
                    $orderBy = 'price asc';
                } else {
                    $orderBy = 'price desc';
                }
            }


            $list = $goodsModel->field('id,name,slider_image,sales,price,original_price,collects,sku,bzs,bzdw')->where($where)->order($orderBy)->paginate([
                'list_rows' => $param['limit'],
                'query' => [
                    'id' => $param['id']
                ],
            ]);

        }


        foreach ($list as $ks => $vos) {

            //  $list[$ks]['slider_image'] = json_decode($vos['slider_image'], true)['0'];
            $ban = (new GoodsBrands())->findOne(['id' => $vos['brand_id']], 'name,enname');
            if (!isset($ban['data'])) {
                $list[$ks]['brand_name'] = '---';
            } else {
                $list[$ks]['brand_name'] = $ban['data']['name'] . '/' . $ban['data']['enname'];
            }
            $goodsCate = $goodsModel->where('id', $vos['id'])->field('cate_ids')->find();
            $tasy = [];
            if (!empty($goodsCate)) {
                $tasy = json_decode($goodsCate['cate_ids'], true) ?: [];
            }
            $asy = array_unique($tasy);

            $wherec = [];
            $tam = [];
            if (count($asy) > 0) {
                $wherec[] = ['id', 'in', $asy];
                $arrCate = $goodsCateModel->getAllList($wherec, 'name', 'id desc', 5)['data']->toArray();

                foreach ($arrCate as $v) {
                    $tam[] = $v['name'];
                }
                $list[$ks]['cate_name'] = is_array($tam) ? implode(',', $tam) : $tam;

            } else {

                $list[$ks]['cate_name'] = '---';
            }


        }
        $list = forDate($list);
        $count = count($list);


        // 是否关注
        $isFollow = $this->getFollow($param, $type);


        return dataReturn(0, 'success', [
            'info' => $info,
            'list' => $list,
            'isFollow' => $isFollow,
            'pages' => $list->render(),
            'count' => $count,
            'clist' => $clist,
            'cid'=>$param['cate_id']??0
        ]);

    }

    function getStoreInfo($param)
    {


        $info = (new Seller())
            ->with(['type'])
            ->field('id,type_id,name,shop_logo,spics,follow_num,desc,contacts,phone,contacts1,phone1,cdate,address,score,desc_match,seller_service,express_service,create_time,view,cate_id,tel,qq,shop_pic,brand_id,cate_id,ys,email,honor,apply_id,web,site_tpl,site_open,site_diy')
            ->where(['id' => $param['id']])->find()->toArray();
 
        //分类
        $goodsCateModel = new GoodsCate();

        if ($info['cate_id'] == 0 || $info['cate_id'] == '') {
            $info['cname'] = '---';
        } else {
 
          //  $ins = arrayReturnString(json_decode($info['cate_id'], true));
            
            $cateData = json_decode($info['cate_id'], true);

if (is_array($cateData) && !empty($cateData)) {
    // 如果是最外层数组
    if (is_array($cateData[0])) {
        // 二维数组，取第一个值
        $cateStr = (string)$cateData[0][0];
    } else {
        // 一维数组，用逗号连接
        $cateStr = implode(',', $cateData);
    }
} else {
    $cateStr = (string)$cateData;
}

$ins = arrayReturnString($cateStr);
            
            
            $wherea[] = ['id', 'in', $ins];
          
            $slist = $goodsCateModel->getAllList($wherea, 'name', 'id desc', 5)['data']->toArray();
            $stra = '';
            foreach ($slist as $k => $v) {
                $stra .= $v['name'] . ' | ';
            }
            $info['cname'] = mb_substr($stra, 0, -1);
        }
        //图片
        // shop_pic 历史上有两种存法：单张路径字符串（老数据，如 seller 78）与 JSON 数组。
        // 统一成数组，官网模板（公司实景区）才能安全地 v-for；老的 echo 单值场景取 [0] 即可
        $info['shop_pic'] = $this->decodeJsonArr($info['shop_pic'] ?? null);


        $info['spics'] = $this->decodeJsonArr($info['spics'] ?? null);
        $info['honor'] = $this->decodeJsonArr($info['honor'] ?? null);

        // 店铺官网化三列：与 getStore() 同口径解码与兜底，保证 detail/about/contact 三个接口返回结构一致
        $info['site_diy'] = $this->decodeJsonObj($info['site_diy'] ?? null);
        $info['site_tpl'] = in_array(($info['site_tpl'] ?? ''), ['a', 'b', 'c'], true) ? $info['site_tpl'] : 'a';
        $info['site_open'] = intval($info['site_open'] ?? 0) === 1 ? 1 : 0;

        return $info;
    }

    /**
     * 店铺相册页面
     * @param $param
     * @param int $type
     * @return array
     */
    public function getPhotos($param, $type = 1)
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $limit = isset($param['limit']) ? $param['limit'] : 30;

        $info = $this->getStoreInfo($param);


        // 是否关注
        $isFollow = $this->getFollow($param, $type);


        return dataReturn(0, 'success', [
            'info' => $info,

            'isFollow' => $isFollow,


        ]);

    }

    public function getJournal($param, $type = 1)
    {
        $journal = new Journal();
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }
        $info = $this->getStoreInfo($param);
        $isFollow = $this->getFollow($param, $type);

        $where[] = ['status', '=', 1];
        $where[] = ['sid', '=', $param['id']];
        $list = $journal->where($where)->paginate(intval($param['limit'] ?? 10));

        $pager = $list->render();

        $goodsCateModel = new GoodsCate();

        $qlist = $this->getSellerCateCounts($info['id']);

        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }


        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');

        return dataReturn(0, 'success', [
            'info' => $info,
            'list' => $list->toArray(),
            'pager' => $pager,
            'isFollow' => $isFollow,
            'clist'=>$clist,


        ]);
    }

    private function extractFileName($url)
    {
        $path = parse_url($url, PHP_URL_PATH);
        $baseName = basename($path);
        return pathinfo($baseName, PATHINFO_FILENAME);
    }


    public function getJournalInfo($param, $type = 1)
    {

        $journal = new Journal();
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }
        $info = $this->getStoreInfo($param);
        $goodsCateModel = new GoodsCate();
        $qlist = $this->getSellerCateCounts($info['id']);
        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }
        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');

        $jinfo =  $journal->findOne([
            'id' => $param['jid']
        ])['data'];
        $addressArray = json_decode($jinfo->address, true);
        foreach ($addressArray as $k => &$v) {
            $v['oimg'] = '/img_cache/220/' . $this->extractFileName($v['img']) . '.webp';
        }
        $jinfo->address = $addressArray;


        return dataReturn(0, 'success', [
            'info' => $info,
            'clist'=>$clist,
            'jinfo'=>$jinfo->toArray(),
        ]);
    }


    /**
     * 店铺新闻页面
     * @param $param
     * @param int $type
     * @return array
     */
    public function getNews($param, $type = 1)
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $limit = isset($param['limit']) ? $param['limit'] : 6;
        $info = $this->getStoreInfo($param);

        //新闻

        $articleModel = new Article();
        $alist = $articleModel->field('*')->where(['seller_id' => $param['id']])->order('id desc')->paginate([
            'list_rows' => $limit,
            'query' => [
                'id' => $param['id']
            ],
        ]);


        if (isset($param['news-id']) > 0) {

            $articleModel->where('id' , $param['news-id'])->inc('views',1)->update();;

            $ainfo = $articleModel->findOne(['id' => $param['news-id']], '*')['data'];

            //上一条
            $where[]= ['seller_id','=',$info['id']];
            $where[] =['id','<',$param['news-id']];

            $prev =  $articleModel->where($where)->max('id');
            if ($prev>0){
                $prev = $articleModel->findOne(['id'=>$prev],'id,title')['data']->toArray(); ;
            }else{
                $prev ='无';
            }


            unset($where[1]);

            $where[] =['id','>',$param['news-id']];



            $next =  $articleModel->where($where)->min('id');


            if ($next>0){
                $next = $articleModel->findOne(['id'=>$next],'id,title')['data']->toArray(); ;
            }else{
                $next ='无';
            }


        }

        $isFollow = $this->getFollow($param, $type);

        $goodsCateModel = new GoodsCate();

        $qlist = $this->getSellerCateCounts($info['id']);

        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }


        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');


        return dataReturn(0, 'success', [
            'info' => $info,
            'ainfo' => isset($ainfo) ? $ainfo : array(),
            'list' => $alist->all(),
            'isFollow' => $isFollow,
            'pages' => $alist->render(),
            'last_page' => $alist->lastPage(),
            'total' => $alist->total(),
            'current_page' => $alist->currentPage(),
            'prev'=>$prev??'',
            'next'=>$next??'',
            'clist'=>$clist


        ]);

    }

    /**
     * 获取商户信息
     * @param int $sellerId
     * @param int $type
     * @return array
     */
    public function getInfo($param, int $type = 1): array
    {
        $goodsCateModel = new GoodsCate();
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $info = $this->getStoreInfo($param);
  
        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] = ['is_copy', '=', 0];

        $where[] = ['seller_id', '=', $info['id']];
        //产品
        $goodsList = (new Goods())->where($where)->order('sales desc')
            ->limit(8)->column('id,seller_id,name,slider_image,price,sku,brand_id,stock,listprice,bzs,bzdw');

        foreach ($goodsList as $ks => $vos) {
            //  $goodsList[$ks]['slider_image'] = json_decode($vos['slider_image'], true)['0'];
 
            $goodsCate = (new Goods())->where('id', $vos['id'])->field('cate_ids')->find();
            $tasy = [];
            if (!empty($goodsCate)) {
                $tasy = json_decode($goodsCate['cate_ids'], true) ?: [];
            }
            $asy = array_unique($tasy);

            $wherec = [];
            $tam = [];

            if (count($asy) > 0) {
                $wherec[] = ['id', 'in', $asy];
 
                $arrCate = $goodsCateModel->getAllList($wherec, 'name', 'id desc', 5)['data']->toArray();

                foreach ($arrCate as $v) {
                    $tam[] = $v['name'];
                }
                $goodsList[$ks]['cate_name'] = is_array($tam) ? implode(',', $tam) : $tam;

            } else {

                $goodsList[$ks]['cate_name'] = '---';
            }


        }


        $goodsCateModel = new GoodsCate();

        $qlist = $this->getSellerCateCounts($param['id'], true);

        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }


        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');

        //分类
        $goodsList = forDate($goodsList);
        $info['goods_list'] = $goodsList;
        $info['create_time'] = date('Y-m-d', strtotime($info['create_time']));
        $info['follow_num'] = formatPopulation($info['follow_num']);



        // 是否关注
        $isFollow = $this->getFollow($param, $type);

        //新闻
        $articleModel = new Article();
        $alist = $articleModel->field('*')->where(['seller_id' => $param['id']])->order('id desc')->limit(6)->select();



        $info['alist'] = $alist;


        return dataReturn(0, 'success', compact('info', 'isFollow','clist'));
    }

    /**
     * 获取商户列表
     * @param array $param
     * @return array
     */
    public function getStoreList(array $param,$type=1): array
    {
        $limit = $param['limit'] ?? 12;
        $cateId = $param['cid'] ?? 0;

        // 多选筛选参数（逗号分隔）；注意保留 0（「未分类」选项），不能直接 array_filter
        $cids = array_values(array_unique(array_map('intval', array_filter(
            explode(',', (string)($param['cids'] ?? '')),
            fn($v) => $v !== ''
        ))));
        $types = array_values(array_filter(array_map('intval', explode(',', (string)($param['types'] ?? '')))));

        $seller = new Seller();
        $articleModel = new Article();

        // 展开所选一级分类的子分类（品牌专区的商品挂在末级分类上）
        $cateIds = [];
        if (!empty($cids)) {
            $childIds = [];
            $topIds = array_values(array_filter($cids));
            if (!empty($topIds)) {
                $childIds = array_map('intval', (new GoodsCate())->where('pid', 'in', $topIds)->column('id'));
            }
            $cateIds = array_values(array_unique(array_merge($cids, $childIds)));
        }

        if($type == 1){
            $list = $seller->getAllList(['status' => 1,'is_xn'=>0  ], 'id,name,code,cate_id,type_id', 'id desc', 10000)['data']->toArray();
        }elseif($type == 3 ){
            $list = $seller->getAllList(['status' => 1  ], 'id,name,code,cate_id,type_id', 'id desc', 10000)['data']->toArray();
        }elseif($type == 4 ){
            $list = $seller->field('id,name,code,fname,web,cate_id,type_id')
                ->where(['status' => 1 ])
                ->whereOr(['open'=>0])
                ->order('id desc')
                ->select()->toArray();
        }else{
            // 品牌专区：展示全部正常商户（含已开通的真实商户与虚拟品牌商户），
            // 原先 `is_xn=1 OR open=0` 会把已开通的真实商户排除，导致只显示 367/836 家
            $list = $seller->field('id,name,code,fname,web,cate_id,type_id')
                ->where(['status' => 1])
                ->order('id desc')
                ->select()->toArray();
        }

        // type 4 / else 分支：class 直接用 web 字段。
        // 原来这里还跑一次「836 个 seller_id IN + GROUP BY」的大商品表聚合算 class1（商品数），
        // 但 /store 前端与旧 PC 模板都不消费 class1（JournalInfo 的 class1 来自期刊接口），属废查询，已删除。
        if ($type != 1 && $type != 3) {
            foreach ($list as $k => $v){
                $list[$k]['class'] = $v['web'];  // web直接使用
            }
        }
        // buildTypeList：类型选项按 sp_seller_type 的 name 动态生成，数量在这里（类型筛选之前）统计，
        // 否则勾了「国际」之后其它类型会跟着变成 0，看起来像坏掉了
        $typeList = $this->buildTypeList($list);
        // 店铺类型筛选先执行（分类统计按类型筛选后的结果计算）
        if (!empty($types)) {
            $list = array_values(array_filter($list, function ($v) use ($types) {
                return in_array((int)$v['type_id'], $types, true);
            }));
        }

        // 品牌专区：虚拟商户的 seller.cate_id 全是 0，目录分类要按它们商品的类目统计/筛选
        $sellerGoodsCates = [];
        if ($type == 2) {
            $sellerGoodsCates = $this->getSellerGoodsCateMap(array_column($list, 'id'));
            $cate_list = $this->getCategoryStatsForSellers($list, $sellerGoodsCates);
        } else {
            $cate_list = $this->getCategoryStats();
        }

        // 目录分类筛选：多选取交集（每个选中分类算一组，组内命中任一层即可）
        if (!empty($cateIds)) {
            $wantOther = in_array(0, $cateIds, true);
            $cateGroups = $this->buildCateMatchGroups($cids);
            $list = array_values(array_filter($list, function ($v) use ($cateGroups, $sellerGoodsCates, $wantOther) {
                $sid = (int)$v['id'];
                $own = array_filter(array_map('intval', explode(',', (string)$v['cate_id'])));
                $has = $sellerGoodsCates[$sid] ?? [];
                if (!empty($cateGroups)) {
                    foreach ($cateGroups as $g) {
                        if (!array_intersect($g, $own) && !array_intersect($g, $has)) {
                            return false;
                        }
                    }
                    return true;
                }
                // 「未分类」= 既没有经营类目、也没有可归类商品（只在仅勾选未分类时生效）
                return $wantOther && empty($own) && empty($has);
            }));
        }

        $slist = $this->groupByCodePrefix($list);

        // 热门店铺：品牌专区「热门店铺」轮播固定取 54 家（前端一页 18 张 × 3 页）。
        // 只取「正常且有 logo」的商户——轮播卡片只展示 logo 图、不显示公司名，没有图的位置就是空白。
        // 排序：推荐位 isT=1 最前（原来那 24 家、相对顺序不变）→ 真实商户(is_xn=0) → 虚拟品牌商户(is_xn=1)。
        // 注意必须用链式 where('shop_logo','<>','')：写成 ['shop_logo' => ['<>', '']] 会被 ThinkPHP 编译成
        // shop_logo IN ('<>','')，等于把没有 logo 的商户全捞出来（本项目已踩过）。
        $tseller = $seller->field('shop_logo,id,name,fname')
            ->where('status', 1)
            ->where('shop_logo', '<>', '')
            ->order('isT desc, is_xn asc, id asc')
            ->limit(54)
            ->select()
            ->toArray();

        //最新加入：只取一个月内入驻的真实商户（sp_seller.create_time 是 datetime 类型），按入驻时间倒序，板块固定最多 4 条
        //月起点：从当前时间往前推一个自然月并落到当天 0 点；介意「31 日往前推落到 3 日」这类自然月边界，可换成 '-30 days'
        $monthStart = date('Y-m-d 00:00:00', strtotime('-1 month'));
        $nseller = $seller->getAllList([
            //时间条件用三元组混入 where 数组，getAllList 会原样透传给 TP8 查询构造器
            ['create_time', '>=', $monthStart],
            'status' => 1,
            'is_xn' => 0,
        ], 'shop_logo,id,name,fname,desc', 'create_time desc, id desc', 4);

        //nseller_count：一个月内入驻商户总数，给 banner「最新入驻」数字用（同条件统计，不受板块 4 条上限影响）
        $nsellerCount = $seller->where([
            ['create_time', '>=', $monthStart],
            'status' => 1,
            'is_xn' => 0,
        ])->count();
        //推荐
        $tnseller = $seller->getAllList(['status' => 1, 'isT' => 1,'is_xn'=>0 ], 'shop_logo,id,name,desc', 'id asc', 4);
        //新闻

        $wh[] = ['seller_id','>',0] ;
        $alist = $articleModel->getAllList($wh, '*', 'id desc', 6);

        $goodsCateModel = new GoodsCate();

        $alllist = $goodsCateModel->getAllList([
            'status' => 1,
        ], 'id,name,pid,amount', 'amount desc')['data'];

        $cclist = $alllist->toArray();
        $blist = $this->buildCategoryTree($cclist, 0);

        return dataReturn(0, 'success', [

            'slists' => $blist,
            'clist' => $alllist,
            'alist'=>$alist['data'],
            'cate_id' => $cateId,
            'tseller' => $tseller,
            'nseller' => $nseller['data'],
            'nseller_count' => $nsellerCount,
            'tnseller' => $tnseller['data'],
            'slist' => $slist,
            'cate_list' => $cate_list,
            'type_list' => $typeList
        ]);


    }

    /**
     * buildTypeList：把商户列表按 sp_seller.type_id 计数，再与 sp_seller_type.name 拼成前端「店铺类型」选项；
     * 只返回至少有 1 家商户的类型（避免出现勾了必然空结果的选项），按类型 id 升序
     * @param array $list 已按 status 等条件取出的商户行（每行需含 type_id）
     * @return array [{id, name, count}]
     */
    private function buildTypeList(array $list): array
    {
        $counts = [];
        foreach ($list as $v) {
            $tid = (int)($v['type_id'] ?? 0);
            if ($tid <= 0) continue;
            $counts[$tid] = ($counts[$tid] ?? 0) + 1;
        }
        if (empty($counts)) return [];

        $names = (new SellerType())->where('id', 'in', array_keys($counts))->column('name', 'id');
        $out = [];
        foreach ($names as $tid => $name) {
            $name = trim((string)$name);
            if ($name === '') continue;
            $out[] = ['id' => (int)$tid, 'name' => $name, 'count' => $counts[(int)$tid]];
        }
        usort($out, fn($a, $b) => $a['id'] <=> $b['id']);
        return $out;
    }

    /**
     * @return array
     */
    private function groupByCodePrefix($list)
    {
        $grouped = [];
        foreach ($list as $k => $item) {
            $code = $item['code'];

            // 提取首字母并转大写；空简码/数字开头等非字母统一归到「#」
            $prefix = strtoupper(substr((string)$code, 0, 1));
            if (!preg_match('/^[A-Z]$/', $prefix)) {
                $prefix = '#';
            }

            // 初始化分组结构（确保 num 和 list 存在）
            if (!isset($grouped[$prefix])) {
                $grouped[$prefix] = [
                    'num' => 0,      // 初始数量为 0
                    'list' => [],      // 初始列表为空
                ];
            }

            // 添加数据到分组列表
            $grouped[$prefix]['list'][] = $item;

            // 递增该分组的计数
            $grouped[$prefix]['num']++;
        }

        // 按字母顺序排序
        ksort($grouped);

        return $grouped;
    }

    /**
     * buildCateMatchGroups：把前端勾选的目录分类展开成「判定组」，每个勾选的一级分类一组
     * （该分类自身 + 其全部子分类 id）。多选时要求每组都命中（交集），
     * 组内命中任一层即算命中——商品挂在末级分类上，而商户经营类目只挂一级分类。
     * @param array $cids 前端勾选的一级分类 id（含 0=未分类，会被过滤掉）
     * @return array 形如 [[409,487,488], [390,1529]]
     */
    private function buildCateMatchGroups(array $cids): array
    {
        $selIds = array_values(array_unique(array_filter(array_map('intval', $cids))));
        if (empty($selIds)) {
            return [];
        }
        // 展开勾选分类的子类时也排除 status=2，避免隐藏子类仍参与父分类筛选
        $rows = (new GoodsCate())->where('status', 1)->where('pid', 'in', $selIds)->field('id,pid')->select()->toArray();
        $childMap = [];
        foreach ($rows as $r) {
            $childMap[(int)$r['pid']][] = (int)$r['id'];
        }
        $groups = [];
        foreach ($selIds as $cid) {
            $groups[] = array_values(array_unique(array_merge([$cid], $childMap[$cid] ?? [])));
        }
        return $groups;
    }

    /**
     * 商户 -> 其商品所属类目集合（品牌专区虚拟商户 seller.cate_id 为 0，只能按商品归类）
     * @param array $sellerIds
     * @return array
     */
    private function getSellerGoodsCateMap(array $sellerIds): array
    {
        $sellerIds = array_values(array_filter(array_map('intval', $sellerIds)));
        if (empty($sellerIds)) {
            return [];
        }
        // 该聚合要扫十几万行商品，按商户集合缓存 10 分钟（品牌专区每次筛选都会请求）
        $cacheKey = 'store_seller_cates_' . md5(implode(',', $sellerIds));
        $cached = cache($cacheKey);
        if ($cached !== null && $cached !== false) {
            return $cached;
        }

        $rows = (new Goods())->field('seller_id,cate_id')
            ->where('seller_id', 'in', $sellerIds)
            ->where('is_del', 2)
            ->group('seller_id,cate_id')
            ->select()->toArray();

        $map = [];
        foreach ($rows as $r) {
            $sid = (int)$r['seller_id'];
            $cid = (int)$r['cate_id'];
            if ($cid > 0) {
                $map[$sid][$cid] = $cid;
            }
        }
        cache($cacheKey, $map, 600);
        return $map;
    }

    /**
     * 按「当前列表里的商户」统计目录分类数量：
     * 一级分类数 = 经营类目或其任一商品类目落在该树下的商户数（同一商户只计一次）
     * @param array $list
     * @param array $sellerGoodsCates
     * @return array
     */
    private function getCategoryStatsForSellers(array $list, array $sellerGoodsCates): array
    {
        // 只取 status=1（显示）的类目；sp_goods_cate.status=2 表示不显示，不能出现在品牌专区左侧筛选里
        $allCates = GoodsCate::field('id,pid,name')->where('status', 1)->select()->toArray();
        $categoryTree = [];
        $childMap = [];
        $parentOf = [];
        foreach ($allCates as $cate) {
            $cid = (int)$cate['id'];
            $pid = (int)$cate['pid'];
            $parentOf[$cid] = $pid;
            if ($pid == 0) {
                $categoryTree[$cid] = [
                    'id' => $cid,
                    'name' => $cate['name'],
                    'children' => [],
                    'shop_count' => 0
                ];
            } else {
                $childMap[$pid][] = ['id' => $cid, 'name' => $cate['name'], 'shop_count' => 0];
            }
        }
        foreach ($childMap as $pid => $children) {
            if (isset($categoryTree[$pid])) {
                $categoryTree[$pid]['children'] = $children;
            }
        }

        // 归类：一级分类 -> [商户id...]；二级分类 -> [商户id...]
        $topSellers = [];
        $childSellers = [];
        $uncategorized = 0;
        $resolveTop = function (int $cid) use ($parentOf): int {
            $guard = 0;
            while (isset($parentOf[$cid]) && $parentOf[$cid] > 0 && $guard++ < 10) {
                $cid = $parentOf[$cid];
            }
            return $cid;
        };
        foreach ($list as $s) {
            $sid = (int)$s['id'];
            $own = array_filter(array_map('intval', explode(',', (string)$s['cate_id'])));
            $cats = array_unique(array_merge(array_values($own), array_values($sellerGoodsCates[$sid] ?? [])));
            if (empty($cats)) {
                $uncategorized++;
                continue;
            }
            foreach ($cats as $cid) {
                $top = $resolveTop($cid);
                if (!isset($categoryTree[$top])) {
                    continue;
                }
                $topSellers[$top][$sid] = true;
                if ($top !== $cid) {
                    $childSellers[$cid][$sid] = true;
                }
            }
        }

        foreach ($categoryTree as $topId => &$node) {
            $node['shop_count'] = count($topSellers[$topId] ?? []);
            foreach ($node['children'] as &$child) {
                $child['shop_count'] = count($childSellers[$child['id']] ?? []);
            }
            unset($child);
        }
        unset($node);

        $result = array_values($categoryTree);
        if ($uncategorized > 0) {
            $result[] = [
                'id' => 0,
                'name' => '未分类',
                'children' => [],
                'shop_count' => $uncategorized
            ];
        }
        return $result;
    }

    private function getCategoryStats()
    {

        $seller = new  Seller();
        // 查询所有商家的分类ID


        // 获取所有分类并按父级分组
        $allCates = GoodsCate::field('id,pid,name')
            ->select()
            ->toArray();

        // 构建分类树结构
        $categoryTree = [];
        $childMap = []; // 父级ID => [子分类数组]

        foreach ($allCates as $cate) {
            if ($cate['pid'] == 0) {
                // 顶级分类
                $categoryTree[$cate['id']] = [
                    'id' => $cate['id'],
                    'name' => $cate['name'],
                    'children' => [],
                    'shop_count' => 0
                ];
            } else {
                // 子分类暂存
                $childMap[$cate['pid']][] = [
                    'id' => $cate['id'],
                    'name' => $cate['name'],
                    'shop_count' => 0
                ];
            }
        }

        // 将子分类挂载到父级
        foreach ($childMap as $pid => $children) {
            if (isset($categoryTree[$pid])) {
                $categoryTree[$pid]['children'] = $children;
            }
        }

        // 统计店铺数据
        $sellerCounts = $seller->field('cate_id,count(*) as count')
            ->where(['open'=>1])
            ->group('cate_id')
            ->select()
            ->column('count', 'cate_id');

        // 分配统计数量
        $uncategorized = 0;
        foreach ($sellerCounts as $cateId => $count) {
            $found = false;
            foreach ($categoryTree as &$parent) {
                foreach ($parent['children'] as &$child) {
                    if ($child['id'] == $cateId) {
                        $child['shop_count'] += $count;
                        $parent['shop_count'] += $count;
                        $found = true;
                        break;
                    }
                }
                if ($found) break;
            }

            if (!$found) {
                // 检查是否是顶级分类
                if (isset($categoryTree[$cateId])) {
                    $categoryTree[$cateId]['shop_count'] += $count;
                } else {
                    $uncategorized += $count;
                }
            }
        }

        // 添加未分类项
        $result = array_values($categoryTree);
        if ($uncategorized > 0) {
            $result[] = [
                'id' => 0,
                'name' => '未分类',
                'children' => [],
                'shop_count' => $uncategorized
            ];
        }

        return $result;
    }

    /**
     * @param $categories //分类数组
     * @param $parentId //父id
     * @return array
     *
     */

    private function buildCategoryTree($categories, $parentId)
    {
        $branch = [];

        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                $children = $this->buildCategoryTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }

    /**
     * 处理入驻申请
     * @param array $param
     * @param int $type
     * @return array
     */
    public function doApply(array $param, int $type = 1): array
    {


        $userInfo = getUserInfo();
        if ($type == 2) {
            $userInfo = getFrontUserInfo();
        }

        if (empty($userInfo)) {
            return dataReturn(-403, '请先登录');
        }

        try {
            validate(ApplyValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-10, $e->getError());
        }





        // 如果是个人，则身份证不能为空
        if ($param['apply_type'] == 1 && (empty($param['id_card_front']) || empty($param['id_card_back']))) {
            return dataReturn(-11, '身份证正反面不能为空');
        }

        $img = isset($param['business_pic'])?$param['business_pic']:$param['imagesurl'];




        // 如果是商户，则营业执照不能为空
        if ($param['apply_type'] == 2 && empty($img) ) {
            return dataReturn(-12, '营业执照不能为空');
        }


        $sellerJoinApplyModel = new SellerJoinApply();
        // 该用户是否申请过（仅未删除且未拒绝的申请才占用名额）
        $has = $sellerJoinApplyModel->findOne([
            ['user_id', '=', $userInfo['id']],
            ['status', '<>', 3],
            ['is_del', '=', 1]
        ])['data'];





        if (!empty($has)) {
            return dataReturn(-15, '您有一条申请正在处理，请勿重复申请');
        }

        // 手机号是否已经有过（仅未删除且未拒绝的申请才占用名额）
        $has = $sellerJoinApplyModel->findOne([
            ['phone', '=', $param['phone']],
            ['status', '<>', 3],
            ['is_del', '=', 1]
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-14, '该手机号已经申请，不可重复申请');
        }

        $seller  = new Seller();
        $has1 =    $seller->findOne([
             'phone'=>$param['phone'] ,
         ])['data'];
     


        if (!empty($has1)) {
            return dataReturn(-14, '该手机号已经申请，不可重复申请');
        }

        $sellerTypeInfo = (new SellerType())->findOne(['id' => $param['supplier_type']])['data'];


        $res = $sellerJoinApplyModel->insertOne([
            'user_id' => $userInfo['id'],
            'seller_name' => $param['seller_name'],
            'contacts' => $param['contacts'],
            'phone' => $param['phone'],
            'cate_id' => $param['cate_id'],
            'type_id' => $sellerTypeInfo['id'],
            'apply_type' => $param['apply_type'],
            'status' => 1, // 待审核
            'id_card_front' => $param['id_card_front'],
            'id_card_back' => $param['id_card_back'],
            'business_pic' => $img,
            'is_del' => 1,
            'is_ensure' => $sellerTypeInfo['is_ensure'],
            'create_time' => now()
        ]);



        if ($res['code'] != 0) {

            Log::error('商户申请错误: ' . var_export($res, true));
            return dataReturn(-15, '系统异常，请联系管理员');
        }

        return dataReturn(0, '申请成功，请耐心等待审核');
    }

    /**
     * 获取基础的数据
     * @return array
     */
    public function getSellerData(): array
    {
        return dataReturn(0, 'success', [
            'cate' => (new SellerCate())->getAllList([], 'id as value,name as text')['data'],
            'type' => (new SellerType())->getAllList([], 'id as value,name as text')['data']
        ]);
    }

    public function getCname($parm)
    {

        $seller = new seller();
        if ($parm) {
            $list = $seller->field('id,name,code')->where(['open'=>1])->whereIn('cate_id', $parm)->select();
        } else {
            $list = $seller->field('id,name,code')->where(['open'=>1])->select();
        }
        return $this->groupByCodePrefix($list);
    }

    public function getTname($parm)
    {

        $seller = new seller();
        if ($parm ) {
            $list = $seller->field('id,name,code')->where(['open'=>1])->whereIn('type_id', $parm)->select();
        } else {
            $list = $seller->field('id,name,code')->where(['open'=>1])->select();
        }

        return $this->groupByCodePrefix($list);
    }

    public function getSname($parm)
    {

        $seller = new seller();
        if ($parm) {
            $where[] = ['name', 'like', '%' . $parm . '%'];
            $where[] = ['open','=',1];
            $list = $seller->field('id,name,code')->where($where)->select();
        } else {
            $list = $seller->field('id,name,code')->select();
        }
        return $this->groupByCodePrefix($list);
    }

    public function getStore($param, int $type = 1)
    {


        $goodsCateModel = new GoodsCate();
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $info = (new Seller())
            ->with(['type'])
            ->field('id,type_id,name,shop_logo,follow_num,desc,contacts,phone,address,score,desc_match,seller_service,express_service,create_time,view,cate_id,tel,qq,shop_pic,brand_id,cate_id,web,site_tpl,site_open,site_diy,spics,honor,ys')
            ->where(['id' => $param['id'] ])->find()->toArray();
//  ->where(['id' => $param['id'],'open'=>1])->find()->toArray();
        //产品

        $goodsQuery = (new Goods())->alias('g')->where('g.seller_id', $info['id']);

        $cateId = $param['cid'] ?? 0;
        if ($cateId > 0) {
            $allCateIds = $this->getAllChildIds($cateId, $goodsCateModel);

            $goodsQuery->field('g.*, g.id as goods_id')
                ->whereRaw(cateMemberWhereIn($allCateIds, 'g'))
                ->group('g.id');
        }

        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $where[] = ['is_copy', '<>', 1];

        $goodsList = $goodsQuery->where($where)->order('sales desc')
            ->paginate(
                [
                    'list_rows' => $param['limit'],
                    'query' => [
                        'id' => $param['id'],
                        'cid'=> $cateId,
                    ],
                ]
            );

        $cateMap = [];
        $categoryCount = [];
        $categoryIds = [];

        foreach ($goodsList as $ks => $vos) {
            // 品牌信息处理（保持不变）
            $ban = (new GoodsBrands())->findOne(['id' => $vos['brand_id']], 'name,enname');
            $goodsList[$ks]['brand_name'] = $ban['data'] ? $ban['data']['name'].'/'.$ban['data']['enname'] : '---';

            // 获取商品关联分类ID
            // 获取分类ID并统计
            $asy = json_decode($vos['cate_ids'], true) ?: [];
            $asy = array_unique($asy);

            foreach ($asy as $cateId) {
                $categoryCount[$cateId] = ($categoryCount[$cateId] ?? 0) + 1;
                if (!in_array($cateId, $categoryIds)) {
                    $categoryIds[] = $cateId;
                }
            }

            // 填充分类名称（优化后版本）
            $goodsList[$ks]['cate_name'] = '---';
            if (!empty($asy)) {
                $tam = [];
                foreach ($asy as $cateId) {
                    if (isset($cateMap[$cateId])) { // 后续会定义$cateMap
                        $tam[] = $cateMap[$cateId]['name'];
                    }
                }
                $goodsList[$ks]['cate_name'] = $tam ? implode(',', $tam) : '---';
            }
        }

        // 2. 批量查询分类信息



        $allGoodsCateRows = Db::query(
            "SELECT DISTINCT jt.cid FROM sp_goods g, JSON_TABLE(g.cate_ids,'$[*]' COLUMNS(cid INT PATH '$')) jt WHERE g.seller_id = ?",
            [$info['id']]
        );
        $allGoodsCateIds = array_column($allGoodsCateRows, 'cid');



        // 获取完整分类树所需的所有分类（包含父级）
        $fullCateIds = [];
        if (!empty($allGoodsCateIds)) {
            foreach ($allGoodsCateIds as $cateId) {
                // 获取当前分类的所有父级ID
                $parentIds = $this->getParentIds($cateId, $goodsCateModel);
                $fullCateIds = array_merge($fullCateIds, $parentIds, [$cateId]);
            }
            $fullCateIds = array_unique($fullCateIds);
        }

        // 查询完整分类数据
        $fullCates = [];
        if (!empty($fullCateIds)) {
            $fullCates = $goodsCateModel
                ->where('id', 'in', $fullCateIds)
                ->field('id,name,pid')
                ->order('id desc')
                ->select()
                ->toArray();
        }

        // ================ 修正分类数量统计 ================
        // 统计所有分类的商品数量（不受筛选影响）
        $countRows = Db::query(
            "SELECT jt.cid AS cate_id, COUNT(*) AS num FROM sp_goods g, JSON_TABLE(g.cate_ids,'$[*]' COLUMNS(cid INT PATH '$')) jt WHERE g.seller_id = ? GROUP BY jt.cid",
            [$info['id']]
        );
        $cateCountMap = [];
        foreach ($countRows as $row) {
            $cateCountMap[$row['cate_id']] = (int)$row['num'];
        }




        // 构建完整分类树（带数量）
        foreach ($fullCates as &$cate) {
            $cate['count'] = $cateCountMap[$cate['id']] ?? 0;
        }

        // ================ 构建分类树 ================
        $currentCateId = $param['cid'] ?? 0;
        $cates = $this->buildTree($fullCates, 0, $currentCateId, $goodsCateModel);








        // 新增：获取当前分类路径
        $currentCatePath = [];
        if (isset($param['cid']) > 0) {
            $currentCatePath = $this->getCatePath($param['cid'], $goodsCateModel);
        }






        $pager = $goodsList->render();
        //分类
        $goodsList = forDate($goodsList);
        $info['goods_list'] = $goodsList;
        $info['cate_list'] = $cates;
        $info['current_cate'] = [ // 新增当前分类信息
            'id' => $param['cid']??0,
            'path' => $currentCatePath
        ];



        $info['count'] = count($goodsList);
        $info['pages'] = $pager;
        $info['cid'] = $param['cid']??0;

        // 店铺官网化：spics/honor/site_diy 在库里是 JSON 文本，这里解码成数组供模板直接用；
        // site_tpl 兜底成 'a'、site_open 兜底成 0，避免历史脏值让前端模板匹配失败
        $info['spics'] = $this->decodeJsonArr($info['spics'] ?? null);
        $info['honor'] = $this->decodeJsonArr($info['honor'] ?? null);
        $info['site_diy'] = $this->decodeJsonObj($info['site_diy'] ?? null);
        $info['site_tpl'] = in_array(($info['site_tpl'] ?? ''), ['a', 'b', 'c'], true) ? $info['site_tpl'] : 'a';
        $info['site_open'] = intval($info['site_open'] ?? 0) === 1 ? 1 : 0;

        return dataReturn(0, 'success', compact('info'));

    }

    // decodeJsonArr：把库里的 JSON 文本解成数组；空值/非法 JSON 一律返回空数组，供模板 v-for 安全使用。
    // 兼容「裸字符串路径」（老数据 shop_pic 直接存 /storage/xxx.jpg，不是 JSON），此时包装成单元素数组
    private function decodeJsonArr($raw): array
    {
        if (is_array($raw)) {
            return array_values($raw);
        }
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        $arr = json_decode($raw, true);
        if (is_array($arr)) {
            return array_values($arr);
        }
        // 不是合法 JSON——如果是路径样式就当单张图，其余（数字/占位符）丢弃
        return preg_match('#^/?[\w\-./]+\.(jpe?g|png|gif|webp|bmp|svg)$#i', $raw) ? [$raw] : [];
    }

    // decodeJsonObj：把装修配置 JSON 解成对象（键值对）；空值/非法 JSON 返回空数组，前端按「全部缺省」处理
    private function decodeJsonObj($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        $arr = json_decode((string) $raw, true);
        return is_array($arr) ? $arr : [];
    }
    // 新增：获取所有子分类ID（包含自身）
    private function getAllChildIds($cateId, $cateModel)
    {
        $allIds = [$cateId];
        $children = $cateModel->where('pid', $cateId)->column('id');
        foreach ($children as $childId) {
            $allIds = array_merge($allIds, $this->getAllChildIds($childId, $cateModel));
        }
        return array_unique($allIds);
    }

    private function getParentIds($cateId, $cateModel)
    {
        $parentIds = [];
        while ($cateId > 0) {
            $cate = $cateModel->find($cateId);
            if (!$cate || $cate['pid'] == 0) break;

            $parentIds[] = $cate['pid'];
            $cateId = $cate['pid'];
        }
        return $parentIds;
    }
    // 新增：获取分类路径
    private function getCatePath($cateId, $cateModel)
    {
        $path = [];
        while ($cateId > 0) {
            $cate = $cateModel->find($cateId);
            if (!$cate) break;

            array_unshift($path, [
                'id' => $cate->id,
                'name' => $cate->name
            ]);
            $cateId = $cate->pid;
        }
        return $path;
    }

// 修改后的树构建方法（增加当前分类标记）
    private function buildTree(array $categories, $parentId = 0, $currentId = 0, $cateModel = null)
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                // 标记当前选中状态
                $category['is_current'] = ($category['id'] == $currentId);

                // 递归构建子树
                $children = $this->buildTree($categories, $category['id'], $currentId, $cateModel);
                $category['children'] = $children;

                // 标记父级包含当前选中
                $category['is_parent'] = $this->isParentContainsCurrent($children, $currentId);

                $tree[] = $category;
            }
        }
        return $tree;
    }

// 判断子节点是否包含当前选中分类
    private function isParentContainsCurrent($children, $currentId)
    {
        foreach ($children as $child) {
            if ($child['id'] == $currentId || $child['is_parent']) {
                return true;
            }
        }
        return false;
    }



    /**
     * 过滤属性
     * @param $cid
     * @param $string
     * @return array
     * @throws DbException
     */
    // matchAttr：店铺商品列表查询（商家目录页）。$attrGroups 为按规格项标题分组的 val_id 二维数组
    // （同组=同规格项内 OR，跨组=不同规格项间 AND），$keyword 在料号/商品名里做模糊匹配；两者均可选。
    // $mergeAlts 为 true 时按盖楼码 glm 分组（同一盖楼码的替代品只出一行），与旧站分类页 zhedie=1 同口径，
    // 分组后 paginate 的 total/last_page 按「组数」统计，所以合并态下总条数与页数都会变
    public function matchAttr($cateId, $string, $orderBy, $limit, $sid, array $attrGroups = [], string $keyword = '', bool $mergeAlts = false)
    {


        $goodsRuleModel = new Seller();
        $goodsModel = new Goods();

        //   $where[] = ['goods.is_del', '=', 2];
        //     $where[] = ['goods.is_show', '=', 1];
        //  $string[] = ['goods.is_copy', '<>', 1];
        $string[] = ['goods.is_open', '<>', 1];

        // 「在结果中搜索」：按料号/商品名模糊过滤
        if ($keyword !== '') {
            $string[] = ['goods.sku|goods.name', 'like', '%' . $keyword . '%'];
        }

        $goodsQuery = $goodsModel->alias('goods')
            ->join([$goodsRuleModel->getTable() => 'seller'], 'goods.seller_id=seller.id  ')
            ->field('goods.*, goods.id as goods_id, ANY_VALUE(seller.name) as sellername')
            ->where('seller.id', $sid)
            ->where('goods.is_del', 2)
            ->where('goods.is_show', 1)
            ->where($string);

        // 规格筛选：goods.id IN (选中值命中的商品集)，HAVING 保证「每个规格项至少命中一个所选值」
        $attrGroups = array_values(array_filter(array_map(function ($g) {
            return array_values(array_unique(array_filter(array_map('intval', (array) $g), function ($x) {
                return $x > 0;
            })));
        }, $attrGroups)));
        if ($attrGroups) {
            $all = [];
            $cases = [];
            $gi = 0;
            foreach ($attrGroups as $g) {
                if (!$g) {
                    continue;
                }
                $gi++;
                $cases[] = 'WHEN val_id IN (' . implode(',', $g) . ') THEN ' . $gi;
                $all = array_merge($all, $g);
            }
            if ($gi > 0) {
                $all = array_values(array_unique($all));
                $selTable = Db::name('goods_rule_selected')->getTable();
                $having = 'COUNT(DISTINCT CASE ' . implode(' ', $cases) . ' END) = ' . $gi;
                $goodsQuery->where('goods.id', 'IN', function ($q) use ($selTable, $all, $having) {
                    $q->table($selTable)->field('goods_id')
                        ->where('val_id', 'IN', $all)
                        ->group('goods_id')
                        ->having($having);
                });
            }
        }

        if ($cateId > 0) {
            $goodsQuery->whereRaw(cateMemberWhere($cateId, 'goods'));
        }

        // 合并态按「非空 glm」分组，空 glm 用商品 id 单独成组（否则所有无盖楼码商品会被并成一行）。
        // 用数组传 group：TP 的 parseGroup 会对字符串按逗号盲切，函数里的逗号会被切坏
        $groupKey = $mergeAlts
            ? ["CASE WHEN goods.glm IS NULL OR goods.glm = '' THEN goods.id ELSE 0 END", "NULLIF(TRIM(goods.glm), '')"]
            : ' goods.id ';

        $goodslist = $goodsQuery->order($orderBy)
            ->group($groupKey)
            ->paginate([
                'list_rows' =>  $limit,
                'query' => [
                    'id' => $sid
                ],

            ]);


        $goodslist =  $this->forDate($goodslist);





        $count = $goodslist->total();
        return dataReturn(0, 'success', [
            'list' => $goodslist,
            'count' => $count,


        ]);

    }

    // specPanel：店铺规格筛选面板——统计该店铺（可再限定商品分类 cid）在售商品出现过的
    // 规格项与规格值。同标题规格项（父子模板各一份）合并为一行，同文本规格值合并为一个选项
    // 并把等价 val_id 归在一起（vids），前端选中时把 vids 一起提交，筛选才不漏父子模板两份勾选
    public function specPanel(array $param): array
    {
        $sellerId = intval($param['id'] ?? 0);
        if ($sellerId <= 0) {
            return dataReturn(-1, '店铺不存在');
        }
        $cid = intval($param['cid'] ?? 0);

        $goodsTable = Db::name('goods')->getTable();
        $selTable = Db::name('goods_rule_selected')->getTable();
        $itemTable = Db::name('goods_rule_item')->getTable();
        $optTable = Db::name('goods_rule_option')->getTable();
        $where = 'g.seller_id = ' . $sellerId . ' AND g.is_del = 2 AND g.is_show = 1 AND g.is_open = 0';
        if ($cid > 0) {
            $where .= ' AND ' . cateMemberWhere($cid, 'g');
        }
        // 按「规格项标题 + 规格值文本」分组：父子模板的同名同值在此合并，
        // COUNT(DISTINCT goods_id) 即真实去重商品数（不会因一个商品勾了两个等价 val 而翻倍）
        $rows = Db::query(
            "SELECT i.title AS t, o.value AS v, MIN(i.sort_order) AS sort,
                    COUNT(DISTINCT s.goods_id) AS c,
                    GROUP_CONCAT(DISTINCT s.val_id) AS vids
             FROM {$selTable} s
             JOIN {$goodsTable} g ON g.id = s.goods_id
             JOIN {$itemTable} i ON i.id = s.item_id
             JOIN {$optTable} o ON o.id = s.val_id
             WHERE {$where}
             GROUP BY i.title, o.value"
        );
        if (empty($rows)) {
            return dataReturn(0, 'success', ['list' => []]);
        }

        $map = [];
        foreach ($rows as $r) {
            $title = trim((string) $r['t']);
            $text = trim((string) $r['v']);
            if ($title === '' || $text === '') {
                continue;
            }
            if (!isset($map[$title])) {
                $map[$title] = ['sort' => intval($r['sort']), 'values' => []];
            }
            $map[$title]['sort'] = min($map[$title]['sort'], intval($r['sort']));
            $vids = array_values(array_filter(array_map('intval', explode(',', (string) $r['vids']))));
            $map[$title]['values'][] = ['value' => $text, 'count' => intval($r['c']), 'vids' => $vids];
        }

        $list = [];
        foreach ($map as $title => $row) {
            $values = array_values($row['values']);
            usort($values, function ($a, $b) {
                return $b['count'] <=> $a['count'] ?: strcmp($a['value'], $b['value']);
            });
            $list[] = ['title' => $title, 'sort' => $row['sort'], 'values' => $values];
        }
        usort($list, function ($a, $b) {
            return $a['sort'] <=> $b['sort'] ?: strcmp($a['title'], $b['title']);
        });
        return dataReturn(0, 'success', ['list' => $list]);
    }

    // groupAttrIdsByTitle：把前端提交的扁平规格值 id（attrs）按规格项标题分组返回二维数组，
    // 供 matchAttr 做「同组 OR、跨组 AND」；查不到所属规格项的 id 直接丢弃，避免拼出无效条件
    public function groupAttrIdsByTitle(array $vids): array
    {
        $vids = array_values(array_unique(array_filter(array_map('intval', $vids), function ($x) {
            return $x > 0;
        })));
        if (!$vids) {
            return [];
        }
        $rows = Db::name('goods_rule_option')->alias('o')
            ->join([Db::name('goods_rule_item')->getTable() => 'i'], 'o.rule_item_id = i.id')
            ->whereIn('o.id', $vids)
            ->field('o.id AS vid, i.title')
            ->select()->toArray();
        $groups = [];
        foreach ($rows as $r) {
            $title = trim((string) $r['title']);
            if ($title === '') {
                continue;
            }
            $groups[$title][] = intval($r['vid']);
        }
        return array_values($groups);
    }

    function forDate($goodslist){
        $goods = new Goods();

        $seller = new Seller();

        // 富信息行批量取参数：规格勾选为准、attrs 补额外项，一次查完避免逐条 N+1
        $ids = [];
        foreach ($goodslist as $v) {
            $ids[] = (int) ($v['goods_id'] ?? $v['id'] ?? 0);
        }
        $attrsMap = $ids ? goodsAttrRows($ids, [], true, true) : [];
        // 类目名批量取，供列表行显示「一级 > 二级」
        $cateIds = [];
        foreach ($goodslist as $v) {
            foreach (['cate_id', 'cate_pid'] as $cf) {
                $cid = intval($v[$cf] ?? 0);
                if ($cid > 0) $cateIds[] = $cid;
            }
        }
        $cateNameMap = $cateIds ? \think\facade\Db::name('goods_cate')->whereIn('id', array_unique($cateIds))->column('name', 'id') : [];

        foreach ($goodslist as $k => $v) {

            // 商品属性
            $goodslist[$k]['sellername'] = $v['sellername'] ?? $v['name'];
            $goodslist[$k]['name'] = $goods->where('id',$v['goods_id'])->value('name')??'--';
            $gid = (int) ($v['goods_id'] ?? $v['id'] ?? 0);
            // arrs：与分类页同口径的参数行，品牌/包装由 goodsAttrRows 派生
            $goodslist[$k]['arrs'] = $attrsMap[$gid] ?? [];
            // 类目路径：列表行「类目: 一级 > 二级」直接拼接，缺级时只显示有的
            $goodslist[$k]['cate_pname'] = (string) ($cateNameMap[intval($v['cate_pid'] ?? 0)] ?? '');
            $goodslist[$k]['cate_name'] = (string) ($cateNameMap[intval($v['cate_id'] ?? 0)] ?? '');
            // 数据手册：普通用户给水印缓存地址，员工保留原文件，不绕过水印
            if (!empty($v['epdf']) && !goods_viewer_is_staff()) {
                $goodslist[$k]['epdf'] = \app\common\service\WatermarkService::mapUrlFor((string) $v['epdf'], 'pdf');
            }

            $base =  getConfByType('base');

            $goodslist[$k]['pricex'] = sprintf("%.2f", $v['price']*$base['price1'])??'面议';

            // 自营清仓：店铺列表价格与详情一致（D-10）
            $clearanceCfg = \app\common\service\ClearanceService::config((int) ($v['goods_id'] ?? $v['id'] ?? 0));
            if (\app\common\service\ClearanceService::isPresent($clearanceCfg)) {
                $rate = (float) $clearanceCfg['discount_rate'];
                $px = (float) $goodslist[$k]['pricex'];
                if ($px > 0) {
                    $goodslist[$k]['pricex_original'] = $goodslist[$k]['pricex'];
                    $goodslist[$k]['pricex'] = \app\common\service\ClearanceService::trimPrice(
                        \app\common\service\ClearanceService::calc($px, $rate)
                    );
                }
                $goodslist[$k]['clearance'] = [
                    'rate' => number_format($rate, 4, '.', ''),
                    'discount_text' => \app\common\service\ClearanceService::discountText($rate),
                    'is_featured' => intval($clearanceCfg['is_featured'] ?? 0),
                    'allow_purchase' => intval($clearanceCfg['allow_purchase'] ?? 0),
                ];
            }
            $goodslist[$k]['shudiv'] = shudi($v['shudi']);

            if(isset(json_decode($v['slider_image'], true)[0])){
                $goodslist[$k]['slider_image'] = goods_viewer_image((string) json_decode($v['slider_image'], true)['0']);
            }
            $where =[];
            if($v['glm']){
                $where[] = ['glm','=',$v['glm']];
                $goodslist[$k]['low'] =  $goods->field('id')->where($where)->count();
            }else{
                $goodslist[$k]['low'] = 1;
            }
            $goodslist[$k]['pcode'] = procode($v['id']);
            $listprice = json_decode($v['listprice'], true);
            $listp = [];

            if (isset($listprice)) {
                foreach ($listprice as $ks => $vs) {

                    if ($vs['price'] > 0) {
                        $listp[$ks] = $vs;
                    }

                }

            }

            $goodslist[$k]['listprice'] =    dataPrice($v) ;




        }


        return $goodslist;
    }




    public function Message($arr){
        $sid = $arr['sourceId'];
        $seller = new Seller();
        $sellerJoinApplyModel = new SellerJoinApply();
        $aid = $seller->where('id',$sid)->value('apply_id');
        $uid = $sellerJoinApplyModel->where('id',$aid)->value('user_id');
        $message = new UserMessage();
        $userId=$uid>0?$uid:$arr['sourceId'];
        $title=$arr['subject'];
        $content =$arr['content'];
        $options['sender_name']=$arr['senderCom'];
        $message->sendMessage($userId, $title, $content, $options = []);



        $arr['senderTel'];
        $arr['senderMail'];
        $arr['sourceId'];


        // return json(['code' => 0, 'msg' => '消息已发送成功']);


        return $arr['sourceId'];

    }

    public function searchName($name){
        $seller = new Seller();
        return  $seller->field('id,name')->where('name',$name)->find();

    }

    /**
     * 按商家统计商品所属分类数量（叶子 cate_id + 顶级 cate_pid 合并）
     * 返回值元素结构：['cate_id'=>x, 'cate_pid'=>父级id, 'num'=>数量]
     * @param int $sellerId
     * @param bool $goodsJoin 是否按旧关联表语义过滤商品（is_copy=0 且 is_show=1）
     * @return array
     */
    private function getSellerCateCounts($sellerId, $goodsJoin = false): array
    {
        $sql = "SELECT jt.cid AS cate_id, COUNT(*) AS num
                FROM sp_goods g, JSON_TABLE(g.cate_ids,'$[*]' COLUMNS(cid INT PATH '$')) jt
                WHERE g.seller_id = ?";
        if ($goodsJoin) {
            $sql .= " AND g.is_copy=0 AND g.is_show=1";
        }
        $sql .= " GROUP BY jt.cid";

        $rows = Db::query($sql, [$sellerId]);
        if (empty($rows)) {
            return [];
        }

        $pids = (new GoodsCate())->where('id', 'in', array_column($rows, 'cate_id'))->column('pid', 'id');

        $list = [];
        foreach ($rows as $row) {
            $cid = $row['cate_id'];
            $list[] = [
                'cate_id' => $cid,
                'cate_pid' => $pids[$cid] ?? 0,
                'num' => (int)$row['num'],
            ];
        }

        return $list;
    }


    public function getProduct($param, $type = 1){
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        $info = $this->getStoreInfo($param);
        $goodsModel = new Goods();
        $goodsCateModel = new GoodsCate();
        $goodsModel->where(['id'=>$param['pid']])->inc('views',1)->update();
        $vinfo = $goodsModel->where('id',$param['pid'])->find();
        $vinfo['slider_image'] = goods_viewer_images(json_decode($vinfo['slider_image'], true));
        if (!empty($vinfo['epdf'])) {
            $vinfo['epdf'] = goods_viewer_image((string)$vinfo['epdf']);
        }

        $extf = str_replace('/storage/Product/', '', $vinfo['ppdf']);

        $vinfo['ext']     = pathinfo($extf, PATHINFO_EXTENSION);

        $jsonpin = $vinfo['pin'];
        $vinfo['pin'] = json_decode($vinfo['pin'], true);
        $vinfo['jsonpin'] =$jsonpin ;
        $listprice = json_decode($vinfo['listprice'], true);
        $uk = 0;

        if (isset($listprice)) {
            foreach ($listprice as $k => $v) {
                $uk += $v['price'];
            }
        }


        if($uk > 0){
            $vinfo['listprice'] = $listprice;
        }else{
            if($jsonpin){
                $vinfo['listprice'] = [[ 'num'=>'1+','price'=>$vinfo['price'] ]];
            }

        }



        $cate = new GoodsCate();
        $cinfo =  $cate->field('id,name')->where(['id'=>$vinfo['cate_id']])->find();

        $rec = $goodsModel->alias('goods')
            ->whereRaw(cateMemberWhere($vinfo['cate_id'], 'goods'))
            ->where(['goods.seller_id' => $param['id'], 'goods.is_copy' => 0])
            ->limit(10)
            ->select();
        foreach ($rec as $key => $vo) {

            $rec[$key]['img'] =json_decode($vo['slider_image'], true)!=null?json_decode($vo['slider_image'], true)[0]:'';
        }



        $isFollow = $this->getFollow($param, $type);



        $qlist = $this->getSellerCateCounts($info['id']);

        foreach ($qlist as $k => $v) {
            $qlist[$k]['name'] = $goodsCateModel->where(['id' => $v['cate_id']])->column('name')[0];
        }


        $clist = buildCategoryTree($qlist, 0, 'cate_id', 'cate_pid');


        return dataReturn(0, 'success', [
            'info' => $info,
            'isFollow' => $isFollow,
            'clist'=>$clist,
            'vinfo'=>$vinfo,
            'cinfo'=>$cinfo,
            'gd'=>$rec,


        ]);

    }



}