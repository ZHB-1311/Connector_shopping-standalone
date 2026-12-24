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
namespace addons\wechat\controller\api;

use addons\wechat\model\WechatImageText;
use addons\wechat\model\WechatReply;
use app\BaseController;
use EasyWeChat\Factory;
use EasyWeChat\Kernel\Messages\Image;
use EasyWeChat\Kernel\Messages\News;
use EasyWeChat\Kernel\Messages\Text;
use EasyWeChat\Kernel\Messages\Voice;
use think\facade\Log;

class Index extends BaseController
{
    public function serve()
    {
        $dbConfig = getConfByType('wechat');

        $config = [
            'app_id' => $dbConfig['wechat_appid'],
            'secret' => $dbConfig['wechat_app_secret'],
            'response_type' => 'array',
            'token' => $dbConfig['wechat_token'],
        ];

        $app = Factory::officialAccount($config);

        $app->server->push(function ($message) {
            switch ($message['MsgType']) {
                case 'event':
                    return $this->handleEvent($message);
                    break;
                case 'text':
                    return $this->handleMessage($message['Content']);
                    break;
                default:
                    return $this->handleDefault();
                    break;
            }
        });

        return $app->server->serve()->send();
    }

    /**
     * 事件处理
     * @param $message
     * @return Image|News|Text|Voice|string|void|null
     */
    protected function handleEvent($message)
    {
        $replyModel = new WechatReply();

        switch ($message['Event']) {
            // 订阅事件
            case 'subscribe':
                $info = $replyModel->findOne(['type' => 1])['data'];
                if (empty($info)) {
                    return "欢迎关注";
                }

                return $this->getContentByType($info['type'], $info);
                break;
            // 点击事件
            case 'CLICK':
                return $this->handleMessage($message['EventKey']);
                break;
        }
    }

    /**
     * 消息处理
     * @param $message
     * @return Image|News|Text|Voice|string|null
     */
    protected function handleMessage($message)
    {
        try {

            $replyModel = new WechatReply();
            $info = $replyModel->whereRaw('FIND_IN_SET("' . $message . '", key_word)')->where('type', 3)->find();
            if (empty($info)) {
                return $this->handleDefault();
            }

            return $this->getContentByType($info['msg_type'], $info);
        } catch (\Exception $e) {
            Log::error("公众号回复消息异常:" . $e->getMessage());
            return "系统异常";
        }
    }

    /**
     * 处理默认无效回复
     * @return Image|News|Text|Voice|string|null
     */
    protected function handleDefault()
    {
        $replyModel = new WechatReply();
        $info = $replyModel->findOne(['type' => 2])['data'];
        if (empty($info)) {
            return "";
        }

        return $this->getContentByType($info['msg_type'], $info);
    }

    /**
     * 根据类型获取内容
     * @param int $msgType
     * @param $param
     */
    protected function getContentByType(int $msgType, $param)
    {
        // 1:文字消息
        if ($msgType == 1) {
            return new Text($param['content']);
        }

        //  2:图片消息
        if ($msgType == 2) {
            return new Image($param['media_id']);
        }

        //  3:图文消息
        if ($msgType == 3) {
            // 查询具体的图文消息
            $imageTextModel = new WechatImageText();
            $info = $imageTextModel->findOne(['id' => $param['image_text_id']])['data'];
            if (empty($info)) {
                return "图文配置异常";
            }

            $config = getConfByType('base');

            return new News([
                'title' => $info['title'],
                'description' => $info['description'],
                'url' => $config['h5_domain'] . '/article/' . $info['id'],
                'image' => $info['pic']
            ]);
        }

        //  4:声音消息
        if ($msgType == 4) {
            return new Voice($param['media_id']);
        }
    }
}