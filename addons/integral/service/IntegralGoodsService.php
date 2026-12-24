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
namespace addons\integral\service;

use addons\integral\model\IntegralActivity;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsAttr;
use app\common\model\goods\GoodsContent;
use app\common\model\marketing\IntegralActivityGoods;
use think\facade\Db;
use app\common\model\system\SysSetting;

class IntegralGoodsService
{
    protected $activityModel;

    public function __construct()
    {
        $this->activityModel = new IntegralActivity();
    }

    /**
     * 获取商品列表
     * @param array $param
     * @return array
     */
    public function getGoodsList(array $param) : array
    {
        $where = [];
        if (!empty($param['name'])) {
            $where[] = ['name', 'like', '%' . $param['name'] . '%'];
        }

        if (!empty($param['is_show'])) {
            $where[] = ['is_show', '=', $param['is_show']];
        }

        if (!empty($param['cate_id'])) {
            $where[] = ['cate_id', '=', $param['cate_id']];
        }

        if (!empty($param['type'])) {
            if ($param['type'] == 2) {
                $where[] = ['check_status', '=', 2]; // 审核成功
                $where[] = ['is_show', '=', 1]; // 上架
            } else if ($param['type'] == 3) {
                $where[] = ['check_status', '=', 1]; // 待审核
                $where[] = ['is_show', '=', 2]; // 上架
            } else if ($param['type'] == 4) {
                $where[] = ['check_status', '=', 3]; // 未通过
                $where[] = ['is_show', '=', 2]; // 上架
            } else if ($param['type'] == 5) {
                $where[] = ['is_show', '=', 2]; // 下架
            }
        }

        $list = $this->activityModel->where($where)->with(['sellerInfo'])->order('id desc')->paginate($param['limit']);

        foreach ($list as $k=>$v){
            $list[$k]['catename'] = $this-> getCateName($v['cate_id']);

        }


        return dataReturn(0, $this->censusNum(), $list);
    }

    /**
     * 下架商品
     * @param $param
     * @return array
     */
    public function unshelf($param): array
    {
        try {
            $this->activityModel->whereIn('id', $param['id'])->update([
                'is_show' => 2,
                'update_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-10, '下架失败');
        }

        return dataReturn(0, '下架成功');
    }


    /**
     * 下架商品
     * @param $param
     * @return array
     */
    public function shelf($param): array
    {
        try {
            $this->activityModel->whereIn('id', $param['id'])->update([
                'is_show' => 1,
                'update_time' => now()
            ]);
        } catch (\Exception $e) {
            return dataReturn(-10, '上架失败');
        }

        return dataReturn(0, '上架成功');
    }

    /**
     * 审核秒杀
     * @param array $param
     * @return array
     */
    public function doCheck(array $param): array
    {
        // 审核拒绝
        if ($param['status'] == 2 && empty($param['reason'])) {
            return dataReturn(-10, '请输入拒绝原因');
        }

        try {

            $list = $this->activityModel->whereIn('id', $param['id'])->select()->toArray();
            foreach ($list as $info) {
                if ($param['status'] == 1) {
                    $data = [
                        'check_status' => 2,
                        'is_show' => 1, // 自动上架
                        'update_time' => now()
                    ];
                } else {
                    $data = [
                        'check_status' => 3, // 审核拒绝
                        'reason' => $param['reason'],
                        'update_time' => now()
                    ];
                }

                $this->activityModel->where('id', $info['id'])->update($data);
            }
        } catch (\Exception $e) {
            return dataReturn(-11, '审核失败');
        }

        return dataReturn(0, '审核成功');
    }

    /**
     * 获取商品详情
     * @param int $activityId
     * @return array
     */
    public function getGoodsDetail(int $activityId) : array
    {
        try {

            // 积分活动信息
            $goodsDetail = (new IntegralActivity())->with('activityGoods')->where([
                'id' => $activityId,
                'check_status' => 2,
                'is_show' => 1
            ])->find();
             $goodsDetail['slider_image']= [0=>$goodsDetail['image']];
         //     $goodsDetail['price']=  $goodsDetail['integral'] ;
             
            // $goodsDetail['slider_image'][0] =  $goodsDetail['image'];
//            $goodsId = $integralActivityInfo['goods_id'];
//            // 商品属性
//            $goodsAttrModel = new GoodsAttr();
//            $goodsAttr = $goodsAttrModel->getAllList([
//                'goods_id' => $goodsId
//            ], 'name,value', 'id asc')['data'];
//            // 商品详情
//            $goodsContentModel = new GoodsContent();
//            $goodsContent = $goodsContentModel->findOne([
//                'goods_id' => $goodsId
//            ])['data'];
//            // 商品详情
//            $goodsModel = new Goods();
//            $goodsDetail = $goodsModel->findOne([
//                'id' => $goodsId,
//                'is_show' => 1,
//                'is_del' => 2
//            ], 'name,spec,price,sales,slider_image,stock,unit,views,original_price')['data'];
//            $goodsDetail['slider_image'] = json_decode($goodsDetail['slider_image'], true);
//            // 商品规格
//            $goodsRule['rule'] = json_decode($integralActivityInfo['integral_goods_rule'], true);
//            // 规格的具体数据
//            $goodsRuleMap = $integralActivityInfo['activityGoods'];
//            // 积分详情
 $integralActivityInfo =$goodsDetail;
            unset($integralActivityInfo['activityGoods'], $integralActivityInfo['integral_goods_rule']);

        } catch (\Exception $e) {
            return dataReturn(-3, $e->getMessage());
        }

        return dataReturn(0, 'success', compact('goodsDetail','integralActivityInfo' ));
    }

    private function censusNum()
    {
        return [
            'selling' => $this->activityModel->where([
                ['check_status', '=', 2],
                ['is_show', '=', 1],
            ])->count('id'),
            'check' => $this->activityModel->where([
                ['check_status', '=', 1],
                ['is_show', '=', 2]
            ])->count('id'),
            'refuse' => $this->activityModel->where([
                ['check_status', '=', 3],
                ['is_show', '=', 2]
            ])->count('id'),
            'offShelf' => $this->activityModel->where([
                ['is_show', '=', 2]
            ])->count('id')
        ];
    }
    /**
     * 添加积分商品
     * @param array $param
     * @return array
     */
    public function addIntegralGoods(array $param) : array
    {

        Db::startTrans();
        try {

            $data['name']=$param['name'];
            $data['image']=$param['image'];
            $data['cate_id']=$param['cate_id'];
            $data['desctxt']=$param['desc'];
            $data['sdesc']=$param['sdesc'];
            $data['integral']=$param['integral'];
            $data['once_buy_limit']=$param['once_buy_limit'];
            $data['price']=0;
            $data['stock']=$param['stock'];
            $data['check_status'] =2;
            $data['is_show'] =1;
            $data['create_time'] = now();
            $this->activityModel->save($data);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, '添加失败', $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '添加成功');
    }

    /**
     * 编辑积分商品
     * @param array $param
     * @return array
     */
    public function editIntegralGoods(array $param) : array
    {

        Db::startTrans();
        try {
            $data['name']=$param['name'];
            $data['image']=$param['image'];
            $data['cate_id']=$param['cate_id'];
            $data['desctxt']=$param['desc'];
            $data['integral']=$param['integral'];
            $data['once_buy_limit']=$param['once_buy_limit'];
            $data['sdesc']=$param['sdesc'];
            $data['stock']=$param['stock'];

            $data['update_time'] = now();
            $this->activityModel->where('id', $param['id'])->update($data);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, $e->getMessage(), $e->getMessage() . '|' . $e->getFile() . '|' . $e->getLine());
        }

        return dataReturn(0, '编辑成功');
    }


    public function buildEditParam($id){
        $result =  $this->activityModel->where(['id'=>$id])->find();
        return dataReturn(0, 'success', $result);
    }

    /**
     * 删除积分商品
     * @param int $id
     * @return array
     */
    public function delGoods(int $id) : array
    {


        Db::startTrans();
        try {

            $this->activityModel->where('id', $id)->delete();

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return dataReturn(-10, '删除失败', $e->getMessage());
        }

        return dataReturn(0, '删除成功');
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

        return dataReturn(0, 'success', $result);
    }


    public function getCateName($id){

        $base = getConfByType('base');
        $cate = $base['intcate'] ?? '';

        $lines = explode("\n", trim($cate));
        $result = [];

        foreach ($lines as $line) {
            $parts = explode(",", $line);
            if (count($parts) >= 2) {

                $tid = (int)$parts[0];

                if($tid == $id ){
                    return  trim($parts[1]);
                }
            }
        }

    }


}