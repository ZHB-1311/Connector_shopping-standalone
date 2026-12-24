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
namespace app\admin\service;


use app\common\model\system\Partner;

use think\db\exception\DbException;
use think\exception\ValidateException;

class PartnerService
{
    /**
     * 获取轮播列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $type = $param['type']??1;

        $where = [];
        if (!empty($type)) {
            $where[] = ['type', '=',   $type  ];
        }

        $websiteAdvModel = new Partner();
        $list = $websiteAdvModel->where($where)->order('sort desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 添加轮播图
     * @param array $param
     * @return array
     */
    public function addAdv(array $param): array
    {


      $websiteAdvModel = new  Partner();
        $has = $websiteAdvModel->checkUnique([
            'name' => $param['name']
        ])['data'];

    //    if (!empty($has)) {
        //    return dataReturn(-2, '商家已经存在');
     //   }

$data['type'] = $param['type'];
$data['name'] = $param['name'];
$data['pic'] = $param['pic_url'];
$data['url'] = $param['target_url'];
 $data['sort'] = $param['sort'];
$data['status'] = 1;
 $data['ctime'] = now();
        return $websiteAdvModel->insertOne($data);
    }

    /**
     * 编辑轮播图
     * @param array $param
     * @return array
     */
    public function editAdv(array $param): array
    {
        // 检验完整性


        $websiteAdvModel = new Partner();

        $where[] = ['id', '<>', $param['id']];

        $has = $websiteAdvModel->checkUnique($where)['data'];

//        if (!empty($has)) {
//            return dataReturn(-2, '轮播描述已经存在');
//        }
        unset($param['size']);

        $data['type'] = $param['type'];
        $data['name'] = $param['name'];
        $data['pic'] = $param['pic_url'];
        $data['url'] = $param['target_url'];
        $data['sort'] = $param['sort'];


        return $websiteAdvModel->updateById($data, $param['id']);
    }

    public function delById($id){
        $websiteAdvModel = new  Partner();
        return $websiteAdvModel->delById($id);

    }
}