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
namespace addons\wechat\service;

use addons\wechat\model\WechatReply;
use EasyWeChat\Factory;
use think\facade\App;

class RelyService
{
    /**
     * 保存回复信息
     * @param array $param
     * @return array
     */
    public function saveReply(array $param) : array
    {
        return $this->saveReplyIntoDb($param, 1);
    }

    /**
     * 关键词列表
     * @param array $param
     * @return array
     */
    public function getReplyList(array $param) : array
    {
        $wechatReplyModel = new WechatReply();
        return $wechatReplyModel->getPageList($param['limit'], ['type' => 3]);
    }

    /**
     * 添加关键词
     * @param array $param
     * @return array
     */
    public function addReply(array $param) : array
    {
        return $this->saveReplyIntoDb($param, 2);
    }

    /**
     * 编辑关键词
     * @param array $param
     * @return array
     */
    public function editReply(array $param) : array
    {
        return $this->saveReplyIntoDb($param, 3);
    }

    /**
     * 删除关键词
     * @param int $id
     * @return array
     */
    public function delReply(int $id) : array
    {
        $wechatReplyModel = new WechatReply();
        return $wechatReplyModel->delById($id);
    }

    /**
     * 获取回复信息
     * @param int $id
     * @return array
     */
    public function getReplyInfo(int $id) : array
    {
        return (new WechatReply())->findOne(['id' => $id]);
    }

    /**
     * 获取回复类型
     * @param int $type
     * @return array
     */
    public function getInfoByType(int $type) : array
    {
        return (new WechatReply())->findOne(['type' => $type]);
    }

    /**
     * 操作回复数据
     * @param array $param
     * @param int $type
     * @return array
     */
    protected function saveReplyIntoDb(array $param, int $type) : array
    {
        try {

            // 校验格式
            $res = $this->checkParam($param);
            if ($res['code'] != 0) {
                return $res;
            }

            $result = [];
            // 上传到微信
            if ($param['msg_type'] == 2 || $param['msg_type'] == 4) {
                $dbConfig = getConfByType('wechat');
                // 发布到微信
                $config = [
                    'app_id' => $dbConfig['wechat_appid'],
                    'secret' => $dbConfig['wechat_app_secret']
                ];
                $app = Factory::officialAccount($config);

                $file = str_replace('\\', '/', App::getRootPath() . DS . 'public' . $param['media_url']);
                if ($param['msg_type'] == 2) {
                    $result = $app->material->uploadImage($file);
                } else {
                    $result = $app->material->uploadVoice($file);
                }

                $param['media_id'] = $result['media_id'];
            }

            $replyModel = new WechatReply();
            if ($type == 1) {
                $replyModel->where('type', $param['type'])->delete();
            }

            if ($type == 1 || $type == 2) {
                $param['create_time'] = now();
                $replyModel->insert($param);
            } else {
                $param['update_time'] = now();
                $replyModel->where('id', $param['id'])->update($param);
            }
        } catch (\Exception $e) {
            return dataReturn(-10, $e->getMessage(), $result);
        }

        return dataReturn(0, '保存成功');
    }

    /**
     * 参数校验
     * @param array $param
     * @return array
     */
    protected function checkParam(array $param) : array
    {
        switch ($param['msg_type']) {
            case 1:
                if (empty($param['content'])) {
                    return dataReturn(-1, '请输消息内容');
                }
                break;
            case 2:
                if (empty($param['media_url'])) {
                    return dataReturn(-2, '请上传图片');
                }
                break;
            case 3:
                if (empty($param['image_text_id'])) {
                    return dataReturn(-2, '请选择图文信息');
                }
                break;
            case 4:
                if (empty($param['media_url'])) {
                    return dataReturn(-4, '请上传语音文件');
                }
                break;
        }

        return dataReturn(0);
    }
}