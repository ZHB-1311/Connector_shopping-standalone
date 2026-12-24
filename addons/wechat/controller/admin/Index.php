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
namespace addons\wechat\controller\admin;

use addons\wechat\service\WechatService;
use app\admin\service\SystemService;
use app\PluginBaseController;
use think\facade\Filesystem;

class Index extends PluginBaseController
{
    /**
     * 基础配置
     */
    public function index()
    {
        if (request()->isPost()) {

            $param = input('param.');

            $systemService = new SystemService();
            $systemService->saveSystem($param);
            return jsonReturn(0, '请求成功');
        }

        if (request()->isGet()) {
            $config = getConfByType('wechat');
            $configForm = [
                'wechat_appid' => $config['wechat_appid'],
                'wechat_app_secret' => $config['wechat_app_secret'],
                'wechat_url' => $config['wechat_url'],
                'wechat_token' => $config['wechat_token']
            ];
            return jsonReturn(0, 'success', $configForm);
        }
    }

    /**
     * 系统菜单
     */
    public function menu()
    {
        if (request()->isPost()) {
            $param = input('post.');

            try {
                $wechatService = new WechatService();
                return json($wechatService->publishMenu($param));
            } catch (\Throwable $e) {
                return jsonReturn(-1, '微信接口不可用：' . $e->getMessage());
            }
        }

        if (request()->isGet()) {
            $config = getConfByType('wechat');

            if (empty($config['wechat_menu'])) {
                $menu = [];
            } else {
                $menu = json_decode($config['wechat_menu'], true);
            }

            return jsonReturn(0, 'success', $menu);
        }
    }

    /**
     * 上传图片
     */
    public function upImg()
    {
        $file = request()->file('file');
        $extMap = ['bmp', 'png', 'jpeg', 'jpg', 'gif'];

        // 检测文件后缀
        $ext = $file->getOriginalExtension();
        if (!in_array($ext, $extMap)) {
            return json(['code' => -1, 'data' => [], 'msg' => '上传图片类型有误']);
        }

        // 存到本地
        $saveName = Filesystem::disk('public')->putFile('wechat_img', $file);
        $url = DS . 'storage' . DS . $saveName;
        $url = str_replace('\\', '/', $url);

        return jsonReturn(0, 'success', ['url' => $url]);
    }

    /**
     * 上传声音
     */
    public function upVoice()
    {
        $file = request()->file('file');
        $extMap = ['mp3'];

        // 检测文件后缀
        $ext = $file->getOriginalExtension();
        if (!in_array($ext, $extMap)) {
            return json(['code' => -1, 'data' => [], 'msg' => '上传声音类型有误']);
        }

        // 存到本地
        $saveName = Filesystem::disk('public')->putFile('wechat_voice', $file);
        $url = DS . 'storage' . DS . $saveName;
        $url = str_replace('\\', '/', $url);

        return jsonReturn(0, 'success', ['url' => $url]);
    }
}