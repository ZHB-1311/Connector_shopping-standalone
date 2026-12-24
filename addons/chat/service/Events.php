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
namespace addons\chat\service;

class Events
{
    // customerLogin：访客连上 socket 后的登记入口，做三件事——
    // ① 访客档案 upsert（chat_customer）；② 写一条服务日志（chat_service_log，「历史会话」数据源，
    //    旧版不写导致历史会话为空，这里补齐）；③ 写/更新当前接待关系（chat_now_service）
    public static function customerLogin($ip, $db, $data, $socket, $kefuInfo)
    {
        $location = getLocationByIp($ip, 2);
        $now = date('Y-m-d H:i:s');
        $customerId = trim((string)$data['customer_id']);

        // ---- ① 访客档案：有则刷新（在线状态/IP归属地/最新客服），无则新建 ----
        $customerData = [
            'customer_id' => $customerId,
            'client_id' => $socket->id,
            'customer_name' => (string)($data['customer_name'] ?? ''),
            'customer_avatar' => (string)($data['customer_avatar'] ?? ''),
            'customer_ip' => (string)$ip,
            'online_status' => 1,
            'province' => (string)($location['province'] ?? ''),
            'city' => (string)($location['city'] ?? ''),
            'pre_kefu_id' => intval($kefuInfo['id']),
            'update_time' => $now,
        ];

        $has = $db->select('id')->from(env('database.prefix') . 'chat_customer')
            ->where('customer_id="' . addslashes($customerId) . '"')->row();

        if (!empty($has)) {
            $db->update(env('database.prefix') . 'chat_customer')->cols($customerData)
                ->where('id=' . intval($has['id']))->query();
        } else {
            $customerData['create_time'] = $now;
            $db->insert(env('database.prefix') . 'chat_customer')->cols($customerData)->query();
        }

        // ---- ② 服务日志：一次接待从开始（status=1）到断开/定时器收尾（status=2） ----
        $db->insert(env('database.prefix') . 'chat_service_log')->cols([
            'seller_id' => 1,
            'customer_id' => $customerId,
            'client_id' => $socket->id,
            'customer_name' => (string)($data['customer_name'] ?? ''),
            'customer_avatar' => (string)($data['customer_avatar'] ?? ''),
            'customer_ip' => (string)$ip,
            'kefu_code' => (string)$kefuInfo['code'],
            'kefu_name' => (string)$kefuInfo['name'],
            'start_time' => $now,
            'status' => 1,
        ])->query();

        // 同连接取自增 id（workerman/mysql 没有 insertId 助手，用 LAST_INSERT_ID 最稳）
        $idRow = $db->query('SELECT LAST_INSERT_ID() AS id');
        $serviceLogId = intval($idRow[0]['id'] ?? 0);

        // ---- ③ 当前接待关系：同一客服+访客复用一行，只刷新指向最新日志 ----
        $serviceData = [
            'seller_id' => 1,
            'kefu_id' => (string)intval($kefuInfo['id']),
            'customer_id' => $customerId,
            'client_id' => $socket->id,
            'service_log_id' => $serviceLogId,
            'create_time' => time(),
        ];

        $hasService = $db->select('id')->from(env('database.prefix') . 'chat_now_service')
            ->where('kefu_id="' . intval($kefuInfo['id']) . '" AND customer_id="' . addslashes($customerId) . '"')->row();

        if (!empty($hasService)) {
            $db->update(env('database.prefix') . 'chat_now_service')->cols($serviceData)
                ->where('id=' . intval($hasService['id']))->query();
        } else {
            $db->insert(env('database.prefix') . 'chat_now_service')->cols($serviceData)->query();
        }

        return $kefuInfo;
    }
}
