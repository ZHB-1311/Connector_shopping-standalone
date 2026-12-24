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

use app\api\validate\UserCollectionValidate;
use app\common\model\user\UserCollection;
use think\exception\ValidateException;


class UserCollectService
{
    /**
     * 获取我的收藏
     * 联 goods 取当前展示图：收藏表 goods_pic 是收藏当时的快照，老数据存的旧站路径
     * （大写 Product/ 目录）在新服务器磁盘上不存在会 404，展示图必须以商品当前主图为准
     * @param array $param
     * @return array
     */
    public function getMyCollect(array $param): array
    {
        $limit = intval($param['limit'] ?? 10);
        // 支持外部指定 uid（保留原行为），没传就取当前登录的前台用户
        $uid = intval($param['uid'] ?? 0);
        if ($uid <= 0) {
            $userInfo = getUserInfo();
            if (!$userInfo) {
                $userInfo = getFrontUserInfo();
            }
            $uid = intval($userInfo['id'] ?? 0);
        }

        // 联 goods 拿主图字段；显式列出列名，避免 f.* 与联表字段重名
        $list = \think\facade\Db::name('user_collection')->alias('f')
            ->leftJoin('goods g', 'g.id = f.goods_id')
            ->where('f.user_id', $uid)
            ->field('f.id, f.goods_id, f.goods_name, f.goods_pic, f.price, f.create_time, g.logoimg, g.slider_image')
            ->order('f.id desc')
            ->paginate($limit)->toArray();

        // 每行展示图：优先商品当前主图（走 goods_display_img 统一出口，内部处理管理员原图/普通用户水印图），
        // 商品主图缺失再用快照兜底
        foreach ($list['data'] as &$row) {
            $row['goods_pic'] = goods_display_img($row['logoimg'], $row['slider_image'], false) ?: (string) $row['goods_pic'];
        }
        unset($row);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加/取消收藏
     * @param array $param
     * @return array
     */
    public function addCollect(array $param): array
    {

        try {

            validate(UserCollectionValidate::class)->check($param);
        } catch (ValidateException $e) {
            print_r($e->getError());
            return dataReturn(-1, $e->getError());
        }




        $userInfo = getUserInfo();
        if(!$userInfo){
            $userInfo = getFrontUserInfo();
        }


        $userCollectModel = new UserCollection();
        $has = $userCollectModel->findOne([
            'goods_id' => $param['goods_id'],
            'user_id' => $userInfo['id']
        ])['data'];
        if (!empty($has)) {
            return dataReturn(0, '收藏成功');
        }

        $param['user_id'] = $userInfo['id'];
        $param['create_time'] = now();
        $res = $userCollectModel->insertOne($param);
        if ($res['code'] != 0) {
            return $res;
        }
        // 收藏量口径：sp_goods.collects 与收藏关系同步
        try {
            \think\facade\Db::name('goods')->where('id', $param['goods_id'])->update([
                'collects' => \think\facade\Db::raw('collects + 1'),
            ]);
        } catch (\Throwable $e) {
        }

        // 处理统计
        if (hasInstalled('census')) {
            event('GoodsCollect', $param);
        }

        return dataReturn(0, '收藏成功');
    }

    /**
     * 移除收藏
     * @param int $id
     * @return array
     */
    public function removeCollect(int $id)
    {

        $userCollectModel = new UserCollection();
        $userInfo = getUserInfo();
        if(!$userInfo){
            $userInfo = getFrontUserInfo();
        }


  $goodsId = (new UserCollection())->where('id', $id)->where('user_id', $userInfo['id'])->value('goods_id');
  $userCollectModel->delByWhere([
            'user_id' =>  $userInfo['id'],
            'id' => $id
        ]);
        if ($goodsId) {
            try {
                $count = (new UserCollection())->where('goods_id', $goodsId)->count();
                \think\facade\Db::name('goods')->where('id', $goodsId)->update(['collects' => $count]);
            } catch (\Throwable $e) {
            }
        }


    }

    /**
     * 移除收藏
     * @param int $goodsId
     * @return array
     */
    public function removeCollectByGoodsId(int $goodsId): array
    {
        $userCollectModel = new UserCollection();
        $res = $userCollectModel->delByWhere([
            'user_id' => getUserInfo()['id'],
            'goods_id' => $goodsId
        ]);
        try {
            $count = (new UserCollection())->where('goods_id', $goodsId)->count();
            \think\facade\Db::name('goods')->where('id', $goodsId)->update(['collects' => $count]);
        } catch (\Throwable $e) {
        }
        return $res;
    }
}