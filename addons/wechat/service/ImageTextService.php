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

use addons\wechat\model\WechatImageText;
use addons\wechat\validate\ImageTextValidate;
use think\exception\ValidateException;

class ImageTextService
{
    /**
     * 图文信息列表
     * @param array $param
     * @return array
     */
    public function getImageTextList(array $param) : array
    {
        $imageTextModel = new WechatImageText();
        return $imageTextModel->getPageList($param['limit']);
    }

    /**
     * 添加图文信息
     * @param array $param
     * @return array
     */
    public function addImageText(array $param) : array
    {
        try {
            validate(ImageTextValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }

        $param['create_time'] = now();
        return (new WechatImageText())->insertOne($param);
    }

    /**
     * 编辑图文信息
     * @param array $param
     * @return array
     */
    public function editImageText(array $param) : array
    {
        try {
            validate(ImageTextValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }

        $param['create_time'] = now();
        return (new WechatImageText())->updateById($param, $param['id']);
    }

    /**
     * 获取图文内容
     * @param int $id
     * @return array
     */
    public function getImageText(int $id) : array
    {
        return (new WechatImageText())->findOne(['id' => $id]);
    }

    /**
     * 删除图文信息
     * @param int $id
     * @return array
     */
    public function delImageText(int $id) : array
    {
        return (new WechatImageText())->delById($id);
    }
}