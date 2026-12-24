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

use app\common\model\order\OrderComment;
use think\db\exception\DbException;

class AppraiseService
{
    protected $commentModel;
    protected $sellerBase;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->commentModel = new OrderComment();
    }

    /**
     * 获取评价列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $type = $param['type'];
        $appraiseTime = $param['create_time'] ?? '';

        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($type)) {
            $where[] = ['type', '=', $type];
        }

        if (!empty($appraiseTime)) {
            $where[] = ['create_time', 'between', [$appraiseTime[0] . ' 00:00:00', $appraiseTime[1] . ' 23:59:59']];
        }

        $appraise = config('shop.appraise');
        $list = $this->commentModel->where($where)->order('id desc')->paginate($limit)->each(function ($item) use ($appraise) {
            $item->type = $appraise[$item->type];
        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 删除评价
     * @param int $id
     * @return array
     */
    public function delAppraise(int $id): array
    {
        return $this->commentModel->delByWhere([
            'id' => $id,
            'seller_id' => $this->sellerBase['seller_id']
        ]);
    }
}