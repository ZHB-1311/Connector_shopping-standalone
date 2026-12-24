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

namespace app\common\model\system;

use app\common\model\BaseModel;

class ComImages extends BaseModel
{
    /**
     * 检测文件是否存在
     * @param string $sha1
     * @param int $sellerId
     * @return array
     */
    public function checkImageExist(string $sha1, int $sellerId = 0)
    {
        try {

            $has = $this->where('sha1', $sha1)->where('seller_id', $sellerId)->find();
            if (!empty($has)) {
             //   return ['code' => 203, 'data' => $has, 'msg' => '该图片已经存在了'];
            }
        } catch (\Exception $e) {
            return ['code' => -1, 'data' => 0, 'msg' => $e->getMessage()];
        }

        return ['code' => 0, 'data' => [], 'msg' => 'success'];
    }
}

