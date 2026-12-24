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

namespace addons\chat\controller\api;

use app\api\controller\Base;
use app\common\model\goods\Goods;
use think\facade\Filesystem;
use utils\SparkTools;

class Index extends Base
{
    public function index()
    {
        $userInfo = getUserInfo();
        $goodsId = input('param.goods_id', 0);

        if ($goodsId == 0) {
            $goodsInfo = '';
        } else {
            $goodsInfo = (new Goods())->findOne(['id' => $goodsId], 'name,price,slider_image as img,seller_id')['data'];
            $goodsInfo['img'] = json_decode($goodsInfo['img'], true)[0];
        }

        return jsonReturn(0, 'success', [
            'userInfo' => $userInfo,
            'goodsInfo' => $goodsInfo,
            'socket' => request()->domain() . ':' . config('chat.ws_port')
        ]);
    }

    /**
     * 上传文件
     */
    public function uploadFile()
    {
        $file = request()->file('file');

        // 上传到本地服务器
        try {

            $imageConf = [
                // 可上传的默认图片后缀
                'ext' => 'jpg|png|bmp|jpeg|gif',
                // 图片允许类型
                'acceptMime' => 'image/jpg,image/png,image/bmp,image/jpeg,image/gif'
            ];
            $extMap = explode('|', $imageConf['ext']);
            $mineMap = explode(',', $imageConf['acceptMime']);

            // 检测文件类型
            $mine = $file->getMime();
            if (!in_array($mine, $mineMap)) {
                return json(['code' => -2, 'data' => [], 'msg' => '上传图片类型有误']);
            }

            // 检测文件后缀
            $ext = $file->getOriginalExtension();
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '上传图片类型有误']);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('chat', $file);
            $url = request()->domain() . DS . 'storage' . DS . $saveName;
            $url = str_replace('\\', '/', $url);

            // 检测图片的合法性
            if (!checkIllegal($url)) {
                unlink(app()->getRootPath() . 'public/storage/' . $saveName);
                return json(['code' => -4, 'data' => [], 'msg' => '错误的图片类型']);
            }

            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }
        } catch (\Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }
}