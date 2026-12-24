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
use app\merchant\controller\Base;
namespace app\merchant\controller\goods;

use app\merchant\service\ComImagesService;
use app\common\model\system\ComImages as ComImagesModel;

class ComImages extends Base
{
    /**
     * 获取列表
     */
    public function index(ComImagesService $comImagesService)
    {
        return json($comImagesService->getList(input('param.')));
    }

    /**
     * 删除
     */
    public function del(ComImagesService $comImagesService)
    {
        set_time_limit(0);
        return json($comImagesService->delComImages(input('param.ids')));
    }

    /**
     * 移动图片分类
     */
    public function edit(ComImagesModel $comImagesModel)
    {
        $ids = array_unique(input('param.ids'));
        $cateId = input('param.cate_id');

        $res = $comImagesModel->updateByIds([
            'cate_id' => $cateId
        ], $ids);

        return json($res);
    }

    /**
     * 显示图片选择器
     */
    public function show()
    {
        return jsonReturn(0, 'success', [
            'type' => input('param.type', 'img'),
            'img_ext' => config('images2.ext'),
            'video_ext' => config('images2.video_ext'),
            'limit' => input('param.limit'),
            'callback' => input('param.callback')
        ]);
    }
}
