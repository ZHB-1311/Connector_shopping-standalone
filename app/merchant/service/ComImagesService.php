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

use app\common\model\system\ComImages;
use strategy\store\StoreProvider;
use think\db\exception\DbException;

class ComImagesService
{
    protected $sellerBase = [];
    protected $goodsCateModel;
    /**
     * @var ComImages
     */
    private $comImagesModel;

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));
        $this->comImagesModel = new ComImages();
    }

    /**
     * 获取图片列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $where[] = ['seller_id', '=', $this->sellerBase['seller_id']];
        if (!empty($param['cate_id'])) {
            $where[] = ['cate_id', '=', $param['cate_id']];
        }

        $base = getConfByType('base');
        $list = $this->comImagesModel->where($where)->order('id desc')->paginate($limit)->each(function ($item) use ($base) {
            if ($base['website_url']) {
                $item->url = ((strstr($item->url, 'http://') != false) ||
                    (strstr($item->url, 'https://') != false)) ? $item->url : $base['website_url'] . $item->url;
            }

        });

        return dataReturn(0, 'success', $list);
    }

    /**
     * 删除图片
     * @param array $ids
     * @return array
     */
    public function delComImages(array $ids): array
    {
        // 去删除物理文件
        $files = $this->comImagesModel->getAllList([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', 'in', $ids]
        ])['data'];

        $otherStore = [];
        foreach ($files as $vo) {
            if ($vo['type'] == 'local') {
                @unlink($vo['path']);
            } else {
                $otherStore[$vo['type']][] = $vo;
            }
        }

        // 删除三方存储的内容
        if (!empty($otherStore)) {

            $storeConfigMap = config('shop.store_config');
            foreach ($otherStore as $key => $vo) {

                $config = getConfByType($storeConfigMap[$key]);
                $provider = new StoreProvider($key, $config);

                foreach ($vo as $v) {
                    $provider->getStrategy()->del($v['folder'] . '/' . pathinfo($v['url'])['basename']);
                }
            }
        }

        return $this->comImagesModel->delByWhere([
            ['seller_id', '=', $this->sellerBase['seller_id']],
            ['id', 'in', $ids]
        ]);
    }
}