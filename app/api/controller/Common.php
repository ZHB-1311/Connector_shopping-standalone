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
namespace app\api\controller;

use app\BaseController;
use app\common\service\GoodsService;
use think\facade\Filesystem;
use utils\SparkTools;

class Common extends BaseController
{
    public function initialize()
    {
        crossDomain();
    }

    /**
     * 发送登录短信
     */
    public function sendMsg()
    {
        $phone = input('post.phone');
        $type = input('post.type', 'login_sms_code');

        $res = SparkTools::sendSms(['phone' => $phone, 'type' => $type]);
        if ($res['code'] != 0) {
            return json($res);
        }

        $res['msg'] = '短信发送成功';
        return json($res);
    }

    /**
     * 上传
     */
    public function uploadFile()
    {
        $file = request()->file('file');
        if (empty($file)) {
            return json(['code' => -4, 'data' => [], 'msg' => '请选择文件']);
        }

        // 落盘前先校验后缀：只放行图片，避免 .php/.phtml/.pht/.phar 等脚本写进 storage
        $ext = strtolower($file->getOriginalExtension());
        $allowExt = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        if (!in_array($ext, $allowExt, true)) {
            return json(['code' => -4, 'data' => [], 'msg' => '文件类型错误']);
        }

        // 上传到本地服务器
        try {

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('api', $file);
            $url = request()->domain() . '/storage/' . $saveName;
            $url = str_replace('\\', '/', $url);
            $storeWay = getConfByType('store')['store_way'];

            // 再查一遍文件头/尾是否夹带 PHP/脚本标签，命中就删除
            $filePath = app()->getRootPath() . 'public/storage/' . $saveName;
            if (!checkIllegal($filePath)) {
                unlink($filePath);
                return json(['code' => -4, 'data' => [], 'msg' => '错误的图片类型']);
            }

            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }

        } catch (\Exception $e) {
            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => 'upload success']);
    }

    /**
     * 图片转base64
     */
    public function changeImg()
    {
        $src = input('param.path');
        if (empty($src)) {
            return json(dataReturn(-1, '参数错误'));
        }

        return json(SparkTools::image2Base64($src));
    }
    /**
     * 猜你喜欢
     */
    public function userLike(GoodsService $service)
    {
        return json($service->guessYouLike(input('post.')));
    }
}