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
namespace app\common\service;

use app\api\validate\AddressValidate;
use app\common\model\user\UserAddress;
use think\exception\ValidateException;

class AddressService
{
    /**
     * 获取默认地址
     * @param int $userId
     * @return array
     */
    public function getDefaultAddress(int $userId): array
    {
        $userAddressModel = new UserAddress();
        $addressInfo = $userAddressModel->findOne([
            'user_id' => $userId,
            'is_del' => 1,
            'is_default' => 1
        ])['data'];

        return dataReturn(0, 'success', $addressInfo);
    }

    /**
     * 获取用户的地址
     * @param int $userId
     * @return array
     */
    public function getUserAddressList(int $userId): array
    {
        $userAddressModel = new UserAddress();
        $addressList = $userAddressModel->getAllList([
            'user_id' => $userId,
            'is_del' => 1
        ], '*', 'is_default asc, id desc')['data'];

        return dataReturn(0, 'success', $addressList);
    }

    /**
     * 添加用户地址
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function addUserAddress(array $param, int $userId): array
    {
        try {
            validate(AddressValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }

        // 只保留 sp_user_address 真实存在的列：前端可能带 show 这类纯 UI 字段，
        // 直接拿去 insert/update 会抛 fields not exists
        $allowFields = ['real_name', 'phone', 'province', 'city', 'county', 'detail', 'post_code', 'longitude', 'latitude', 'is_default'];
        $param = array_intersect_key($param, array_flip($allowFields));
        $param['create_time'] = now();
        $param['user_id'] = $userId;

        $userAddressModel = new UserAddress();
        if ($param['is_default'] == 1) {
            $userAddressModel->updateByWhere([
                'is_default' => 2
            ], ['user_id' => $param['user_id']]);
        }

        return $userAddressModel->insertOne($param);
    }

    /**
     * 编辑用户地址
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function editUserAddress(array $param, int $userId): array
    {
        try {
            validate(AddressValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-2, $e->getError());
        }
        // 只保留 sp_user_address 真实存在的列：前端可能带 show 这类纯 UI 字段，
        // 直接拿去 update 会抛 fields not exists（id 必须留着，下面拼 where 要用）
        $allowFields = ['id', 'real_name', 'phone', 'province', 'city', 'county', 'detail', 'post_code', 'longitude', 'latitude', 'is_default'];
        $param = array_intersect_key($param, array_flip($allowFields));

        $param['update_time'] = now();
        $param['user_id'] = $userId;

        $userAddressModel = new UserAddress();
        if ($param['is_default'] == 1) {
            $userAddressModel->updateByWhere([
                'is_default' => 2
            ], ['user_id' => $param['user_id']]);
        }

        return $userAddressModel->updateByWhere($param, [
            'id' => $param['id'],
            'user_id' => $userId
        ]);
    }

    /**
     * 删除用户地址
     * @param int $id
     * @param int $userId
     * @return array
     */
    public function delUserAddress(int $id, int $userId): array
    {
        $userAddressModel = new UserAddress();
        return $userAddressModel->delByWhere([
            'id' => $id,
            'user_id' => $userId
        ]);
    }

    /**
     * 设置默认地址
     * @param int $id
     * @param int $userId
     * @return array
     */
    public function setDefault(int $id, int $userId): array
    {
        $userAddressModel = new UserAddress();
        $userAddressModel->updateByWhere(['is_default' => 2], [
            'user_id' => $userId
        ]);

        $userAddressModel->updateByWhere(['is_default' => 1], [
            'user_id' => $userId,
            'id' => $id
        ]);

        return dataReturn(0);
    }
}