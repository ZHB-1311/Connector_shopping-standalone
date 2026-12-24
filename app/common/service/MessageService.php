<?php


namespace app\common\service;

use app\common\model\user\UserMessage;
use think\facade\Db;

class MessageService
{
    /**
     * 获取用户消息列表
     * @param int $userId 用户ID
     * @param string $type 消息类型 all/unread/read
     * @param string $keyword 搜索关键词
     * @return array
     */
    public function getUserMessages($userId, $type = 'all', $keyword = '')
    {
        try {
            $query = UserMessage::where('user_id', $userId)
                ->where('is_deleted', 0);

            // 根据类型筛选
            if ($type == 'unread') {
                $query->where('is_read', 0);
            } elseif ($type == 'read') {
                $query->where('is_read', 1);
            }

            // 关键词搜索
            if (!empty($keyword)) {
                $query->whereLike('title|content', "%{$keyword}%");
            }

            $list = $query->order('id', 'desc')
                ->select()
                ->toArray();

            // 处理内容预览
            foreach ($list as &$item) {
                $item['txt'] = mb_substr(strip_tags($item['content']), 0, 50) . '...';
            }

            return [
                'code' => 1,
                'data' => $list
            ];
        } catch (\Exception $e) {
            return [
                'code' => 0,
                'msg' => '获取消息列表失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 获取消息详情
     * @param int $id 消息ID
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getMessageDetail($id, $userId)
    {
        try {
            $message = UserMessage::where('id', $id)
                ->where('user_id', $userId)
                ->where('is_deleted', 0)
                ->find();

            if (!$message) {
                return null;
            }

            return $message->toArray();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 搜索消息
     * @param int $userId 用户ID
     * @param string $keyword 关键词
     * @return array
     */
    public function searchMessages($userId, $keyword)
    {
        try {
            $list = UserMessage::where('user_id', $userId)
                ->where('is_deleted', 0)
                ->whereLike('title|content', "%{$keyword}%")
                ->order('id', 'desc')
                ->select()
                ->toArray();

            // 处理内容预览
            foreach ($list as &$item) {
                $item['txt'] = mb_substr(strip_tags($item['content']), 0, 50) . '...';
            }

            return $list;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * 标记消息为已读
     * @param int $id 消息ID
     * @param int $userId 用户ID
     * @return array
     */
    public function markAsRead($id, $userId)
    {
        Db::startTrans();
        try {
            $message = UserMessage::where('id', $id)
                ->where('user_id', $userId)
                ->where('is_deleted', 0)
                ->find();

            if (!$message) {
                return ['code' => 0, 'msg' => '消息不存在'];
            }

            if ($message->is_read == 0) {
                $message->is_read = 1;
                $message->read_time = date('Y-m-d H:i:s');
                $message->save();
            }

            Db::commit();
            return ['code' => 1, 'msg' => '操作成功'];
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 0, 'msg' => '操作失败: ' . $e->getMessage()];
        }
    }

    /**
     * 删除消息
     * @param int $id 消息ID
     * @param int $userId 用户ID
     * @return array
     */
    public function deleteMessage($id, $userId)
    {
        Db::startTrans();
        try {
            $message = UserMessage::where('id', $id)
                ->where('user_id', $userId)
                ->where('is_deleted', 0)
                ->find();

            if (!$message) {
                return ['code' => 0, 'msg' => '消息不存在'];
            }

            $message->is_deleted = 1;
            $message->save();

            Db::commit();
            return ['code' => 1, 'msg' => '删除成功'];
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 0, 'msg' => '删除失败: ' . $e->getMessage()];
        }
    }
}