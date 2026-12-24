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

use app\common\model\user\UserSearch;

class UserSearchService
{
    public $userSearchModel;

    public function __construct()
    {
        $this->userSearchModel = new UserSearch();
    }

    /**
     * 获取搜索记录
     * @param int $limit
     * @param int $type
     * @return array
     */
    public function getSearchLog(int $limit, int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        if (empty($userInfo)) {
            return dataReturn(0);
        }

        return $this->userSearchModel->getLimitList([
            'user_id' => $userInfo['id'],
        ], $limit, 'id,word');
    }


    // setSearch：把一次搜索写入 sp_user_search；由旧 PC 前台搜索触发，内部统一走 record
    public function setSearch($word, int $hasResult = 0)
    {
        self::record($word, $hasResult);
    }

    // record：把一次搜索写入 sp_user_search；同词已存在（uk_word 唯一索引命中）则搜索次数 num+1，
    // 并把用户ID/时间/有无结果/数据类型刷新为本次（即行上展示的是最近一次搜索），新词才插新行；
    // PC/移动端各搜索入口调用，$hasResult=1有结果/0无结果，$dataType=1商品数据/2商户数据；
    // 写失败只记日志，绝不影响搜索接口
    public static function record($word, int $hasResult = 0, $userId = null, int $dataType = 1): void
    {
        // 去掉首尾空白，纯空白的词不记，避免唯一索引里塞一条空串
        $word = trim((string)$word);
        // 空词直接返回，不写库
        if ($word === '') {
            return;
        }
        try {
            // 本次搜索时间：合并模式下它代表「最近一次搜索时间」
            $now = date('Y-m-d H:i:s');
            // 用户 id：显式传入时优先，否则从 JWT/session 里取，未登录为 0
            $uid = (int)($userId ?? self::currentUserId());
            // 数据类型只认 1/2，非法值一律按商品数据（1）处理
            $dataType = $dataType === 2 ? 2 : 1;
            // 新词插入 num=1；同词已存在则 num 累加，并刷新最近一次的用户/结果/时间/数据类型
            \think\facade\Db::execute(
                'INSERT INTO `sp_user_search` (`word`, `user_id`, `has_result`, `num`, `data_type`, `create_time`) VALUES (?, ?, ?, 1, ?, ?) '
                . 'ON DUPLICATE KEY UPDATE `num` = `num` + 1, `user_id` = VALUES(`user_id`), `has_result` = VALUES(`has_result`), `data_type` = VALUES(`data_type`), `create_time` = VALUES(`create_time`)',
                [$word, $uid, $hasResult === 1 ? 1 : 0, $dataType, $now]
            );
        } catch (\Throwable $e) {
            // 记录失败不影响搜索本身，只写日志
            error_log('user_search record failed: ' . $e->getMessage());
        }
    }

    // currentUserId：兼容前台/API 的 JWT 与 PC session 三种登录态取用户 id，未登录返回 0
    public static function currentUserId(): int
    {
        try {
            if (function_exists('getFrontUserInfo')) {
                $front = getFrontUserInfo();
                if (!empty($front['id'])) {
                    return (int)$front['id'];
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            $sessionUid = session('home_user_id');
            if (!empty($sessionUid)) {
                return (int)$sessionUid;
            }
        } catch (\Throwable $e) {
        }
        try {
            if (function_exists('getUserInfo')) {
                $apiUser = getUserInfo();
                if (!empty($apiUser['id'])) {
                    return (int)$apiUser['id'];
                }
            }
        } catch (\Throwable $e) {
        }
        return 0;
    }

    // judgeHasResult：判断 searchGoods 返回里是否有商品，有=1 无=0，供 has_result 落库
    public static function judgeHasResult($searchData): int
    {
        if (is_int($searchData)) {
            return $searchData > 0 ? 1 : 0;
        }
        if (!is_array($searchData)) {
            return 0;
        }
        $payload = $searchData['data'] ?? [];
        if (!is_array($payload)) {
            return 0;
        }
        if (isset($payload['goods_id']) || isset($payload['seller_id'])) {
            return 1;
        }
        $goodsList = $payload['goods_list'] ?? [];
        if (is_object($goodsList) && method_exists($goodsList, 'toArray')) {
            $goodsList = $goodsList->toArray();
        }
        if (!is_array($goodsList)) {
            return 0;
        }
        if (array_key_exists('total', $goodsList)) {
            return (int)$goodsList['total'] > 0 ? 1 : 0;
        }
        if (isset($goodsList['data'])) {
            return count((array)$goodsList['data']) > 0 ? 1 : 0;
        }
        return count($goodsList) > 0 ? 1 : 0;
    }


    /**
     * 清理搜索记录
     * @param int $type
     * @return array
     */
    public function clearSearchLog(int $type = 1): array
    {
        if ($type == 1) {
            $userInfo = getUserInfo();
        } else {
            $userInfo = getFrontUserInfo();
        }

        return $this->userSearchModel->delByWhere(['user_id' => $userInfo['id']]);
    }
}