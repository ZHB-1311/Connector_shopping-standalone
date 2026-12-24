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

use app\admin\validate\goodsCateValidate;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;
use think\exception\ValidateException;
use think\facade\Db;

class goodsCateService
{
    /**
     * 添加商品分类
     * @param array $param
     * @return array
     */
    public function addgoodsCate(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }

        // 检验完整性


        $goodsCateModel = new goodsCate();
        $has = $goodsCateModel->checkUnique([
            'name' => $param['name']
        ])['data'];

        // if (!empty($has)) {
        //     return dataReturn(-2, '分类名已经存在');
        // }

        if ($param['pid'] == 0) {
            $param['level'] = 1;
        } else {
            $parentInfo = $goodsCateModel->findOne([
                'id' => $param['pid']
            ], 'pid')['data'];

            if ($parentInfo['pid'] == 0) {
                $param['level'] = 2;
            } else {
                $param['level'] = 3;
            }
        }

        // 新建分类默认沉底：sort=0 会被前台 sort ASC 排到最前面，
        // 统一给 100（列是 tinyint，上限 127，留余量；之后可手动改小调整位置）
        if (!isset($param['sort']) || intval($param['sort']) === 0) {
            $param['sort'] = 100;
        }

        $param['create_time'] = now();
        $res = $goodsCateModel->insertOne($param);
        bumpCateCache();
        return $res;
    }

    /**
     * 编辑商品分类
     * @param array $param
     * @return array
     */
    public function editgoodsCate(array $param): array
    {
        if (isset($param['file'])) {
            unset($param['file']);
        }

        // 检验完整性


        $goodsCateModel = new goodsCate();
        $count = (new Goods())->whereRaw(cateMemberWhere($param['id']))->count();
        $param['amount'] = $count;

        $where[] = ['id', '<>', $param['id']];
        $where[] = ['name', '=', $param['name']];
        $has = $goodsCateModel->checkUnique($where)['data'];

        // if (!empty($has)) {
        //     return dataReturn(-2, '分类名已经存在');
        // }

        // 处理子分类隐藏
        $goodsCateModel->updateByWhere([
            'status' => $param['status'],
            'update_time' => now()
        ], [
            'pid' => $param['id']
        ]);

        $res = $goodsCateModel->updateById($param, $param['id']);
        bumpCateCache();
        return $res;
    }

    /**
     * 删除商品分类
     * @param int $id
     * @return array
     */
    public function delgoodsCate(int $id): array
    {
        // 查询是否有商品使用否则不让删
        $goodsModel = new Goods();
        $goodsInfo = $goodsModel->where('is_del', 2)
            ->whereRaw(cateMemberWhere($id))
            ->field('id')->find();
        if (!empty($goodsInfo)) {
            return dataReturn(-1, '有商品在使用该分类，不可删除');
        }

        $goodsCateModel = new goodsCate();
        $has = $goodsCateModel->findOne([
            'pid' => $id
        ], 'id')['data'];
        if (!empty($has)) {
            return dataReturn(-2, '该分类下有子分类，不可删除');
        }

        // 交易模块引用保护：有出售/求购信息的分类只能停用，不能物理删除
        try {
            $childIds = Db::name('goods_cate')->where('id', $id)->whereOr('path', 'like', $id . ',%')->column('id');
            $childIds = array_map('intval', $childIds ?: [$id]);
            $usedSale = Db::name('supply')->whereIn('cate_id', array_map('strval', $childIds))->count();
            $usedPurchase = 0;
            foreach ($childIds as $cid) {
                $usedPurchase += Db::name('purchase')->where('cate_id', 'like', '%|' . $cid . '|%')->count();
            }
            if ($usedSale + $usedPurchase > 0) {
                return dataReturn(-3, '该分类下存在交易信息，只能停用，不可删除');
            }
        } catch (\Throwable $e) {
        }

        $goodsCateModel = new goodsCate();
        $res = $goodsCateModel->delById($id);
        bumpCateCache();
        return $res;
    }

    /**
     * @param $id
     * @return array
     * @throws \think\db\exception\DbException
     */
    public function getGoodsCate($id){

        $goodsModel = new Goods();
        $where[] = ['is_del', '=', 2];
        $where[] = ['is_show', '=', 1];
        $goodslist = $goodsModel->where($where)
            ->whereRaw(cateMemberWhere($id))
            ->order('sort asc')
            ->paginate([
                'list_rows' => 63,
                'query' => [
                    'id' => $id
                ],

            ])->each(function ($item) {
                $item->slider_image = json_decode($item->slider_image, true)['0'];
                //  $item->listprice = json_decode($item->listprice, true);
            });



        return dataReturn(0, 'success',[
            'list'=>$goodslist->toArray()
        ]);

    }


    public function  updateNum(){

        $goodsCateModel = new goodsCate();
        $goods = new Goods();

        // 商品归属：按 cate_ids JSON 数组展开（每个商品归属其全部分类）
        $goodsTable = $goods->getTable();
        $rows = Db::query(
            "SELECT jt.cid AS cate_id,"
            . " SUM(g.isbrand=0) AS amount,"
            . " SUM(g.isbrand=1) AS bmount"
            . " FROM `{$goodsTable}` g,"
            . " JSON_TABLE(g.cate_ids, '$[*]' COLUMNS(cid INT PATH '$')) jt"
            . " WHERE g.is_del=2 AND g.is_show=1 AND g.is_open=0"
            . " GROUP BY jt.cid"
        );

        $hitIds = [];
        foreach ($rows as $r) {
            $hitIds[] = (int) $r['cate_id'];
            $goodsCateModel->updateById([
                'amount' => (int) $r['amount'],
                'bmount' => (int) $r['bmount'],
            ], (int) $r['cate_id']);
        }

        // 没有任何商品的分类清零
        $reset = ['amount' => 0, 'bmount' => 0];
        if (!empty($hitIds)) {
            $goodsCateModel->whereNotIn('id', $hitIds)->update($reset);
        } else {
            $goodsCateModel->where('id', '>', 0)->update($reset);
        }

        return dataReturn(0, '更新成功',[]);

    }

    public function sortUpdate($array){
        $goods = new GoodsCate();

        $res = $goods->updateById(['sort'=>$array['sort']], intval($array['id']));
        bumpCateCache();
        return $res;
    }






}