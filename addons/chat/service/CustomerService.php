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

use addons\chat\model\ChatCustomer;
use addons\chat\model\ChatLog;
use addons\chat\model\ChatNowService;
use addons\chat\model\ChatServiceLog;
use app\common\model\order\Order;
use app\common\model\user\User;

class CustomerService
{
 
   /**
 * 获取聊天记录
 * @param array $param
 * @return array
 */
public function getChatLog(array $param) : array
{
    try {
        $customerId = $param['customerId'] ?? '';
        $limit = $param['limit'] ?? 15;

        if (empty($customerId)) {
            return dataReturn(0, 'success', [
                'data' => [],
                'total' => 0,
                'last_page' => 1
            ]);
        }

        $log = (new ChatLog())->where(function ($query) use ($customerId) {
            // 注意：whereOr 传数组在 TP8 下会被渲染成 AND（实测 buildSql 变 AND），
            // 必须用标量三参写法才能得到正确的 OR（双向匹配一段对话）
            $query->where('from_id', '=', $customerId)->whereOr('to_id', '=', $customerId);
        })
        ->order('id desc')
        ->paginate($limit)
        ->each(function($item, $key) {
            $item['time'] = date('Y-m-d H:i', strtotime($item['create_time']));
            
            // 如果是卡片消息，解码JSON
            if ($item['msg_type'] == 'card') {
                try {
                    $item['content'] = json_decode($item['content'], true);
                } catch (\Exception $e) {
                    $item['content'] = ['name' => '商品信息', 'img' => ''];
                }
            }
            
            return $item;
        })
        ->toArray();

        // 按时间正序排序
        sort($log['data']);

    } catch (\Exception $e) {
        return dataReturn(-3, $e->getMessage());
    }

    return dataReturn(0, 'success', $log);
}
}