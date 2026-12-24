<?php
namespace app\admin\service;

use app\model\user\UserMessage;
use app\model\user\User;
use think\facade\Db;
use think\exception\ValidateException;

class  MessageService
{
    /**
     * 获取消息列表
     * @param array $params
     * @return array
     */
    public function getMessageList(array $params): array
    {
        try {
            $page = $params['page'] ?? 1;
            $limit = intval($params['limit'] ?? 15);

            $query = UserMessage::where('is_deleted', 0);

            if (!empty($params['title'])) {
                $query->whereLike('title', '%' . $params['title'] . '%');
            }

            if (!empty($params['message_type'])) {
                $query->where('message_type', $params['message_type']);
            }

            $list = $query->order('id', 'desc')
                ->paginate([
                    'page' => $page,
                    'list_rows' => $limit
                ]);

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'list' => $list->items(),
                    'total' => $list->total()
                ]
            ];
        } catch (\Exception $e) {
            return [
                'code' => 500,
                'msg' => '获取消息列表失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 获取消息详情
     * @param int $id
     * @return array
     */
    public function getMessageDetail(int $id): array
    {
        try {
            $message = UserMessage::find($id);

            if (!$message) {
                return ['code' => 404, 'msg' => '消息不存在'];
            }

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => $message
            ];
        } catch (\Exception $e) {
            return [
                'code' => 500,
                'msg' => '获取消息详情失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 发送消息
     * @param array $data
     * @return array
     */
    public function sendMessage(array $data): array
    {
        Db::startTrans();
        try {
            // 验证数据
            $this->validateMessageData($data);

            // 归一化接收用户：0/空=广播；单个数字包成数组；数组则逐一取正整数
            // （原先直接把 user_id 当数组遍历，单发具体 id 时会报 Warning 导致 500）
            $raw = $data['user_id'] ?? 0;
            if (is_array($raw)) {
                $userIds = array_filter(array_map('intval', $raw), fn($x) => $x > 0);
            } else {
                $uid = (int)$raw;
                $userIds = $uid > 0 ? [$uid] : [];
            }
            $isBroadcast = empty($userIds);

            // 创建消息（补上优先级与过期时间，表单里能填但原先没写入）
            $messageData = [
                'title' => $data['title'],
                'content' => $data['content'],
                'message_type' => $data['message_type'],
                'sender_id' => request()->userId ?? 0, // 从请求中获取发送者ID
                'sender_name' => request()->userName ?? '系统',
                'priority' => (int)($data['priority'] ?? 1),
                'expire_time' => empty($data['expire_time']) ? null : $data['expire_time'],
                'is_broadcast' => $isBroadcast ? 1 : 0
            ];

            if ($isBroadcast) {
                // 广播消息
                $message = UserMessage::create($messageData);

                // 获取所有活跃用户ID
                $userIds = User::where('status', 1)->column('id');

                // 为每个用户创建消息记录
                $insertData = [];
                foreach ($userIds as $userId) {
                    $insertData[] = [
                        'title' => $messageData['title'],
                        'content' => $messageData['content'],
                        'message_type' => $messageData['message_type'],
                        'sender_id' => $messageData['sender_id'],
                        'sender_name' => $messageData['sender_name'],
                        'priority' => $messageData['priority'],
                        'expire_time' => $messageData['expire_time'],
                        'user_id' => $userId,
                        'original_id' => $message->id,
                        'is_broadcast' => 0
                    ];
                }

                if (!empty($insertData)) {
                    (new UserMessage)->insertAll($insertData);
                }
            } else {
                // 单发消息
                foreach ($userIds as $userId) {
                    $messageData['user_id'] = $userId;
                    UserMessage::create($messageData);
                }
            }

            Db::commit();
            return ['code' => 0, 'msg' => '消息发送成功'];
        } catch (ValidateException $e) {
            Db::rollback();
            return ['code' => 400, 'msg' => $e->getMessage()];
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 500, 'msg' => '消息发送失败: ' . $e->getMessage()];
        }
    }

    /**
     * 编辑消息
     * @param array $data
     * @return array
     */
    public function editMessage(array $data): array
    {
        Db::startTrans();
        try {
            // 验证数据
            //  $this->validateMessageData($data);

            $message = UserMessage::find($data['id']);
            if (!$message) {
                return ['code' => 404, 'msg' => '消息不存在'];
            }

            // 更新消息（补上优先级与过期时间）
            $message->save([
                'title' => $data['title'],
                'content' => $data['content'],
                'message_type' => $data['message_type'],
                'priority' => (int)($data['priority'] ?? 1),
                'expire_time' => empty($data['expire_time']) ? null : $data['expire_time']
            ]);

            Db::commit();
            return ['code' => 0, 'msg' => '消息更新成功'];
        } catch (ValidateException $e) {
            Db::rollback();
            return ['code' => 400, 'msg' => $e->getMessage()];
        } catch (\Exception $e) {
            Db::rollback();
            return ['code' => 500, 'msg' => '消息更新失败: ' . $e->getMessage()];
        }
    }

    /**
     * 删除消息
     * @param int $id
     * @return array
     */
    public function deleteMessage(int $id): array
    {
        try {
            $message = UserMessage::find($id);
            if (!$message) {
                return ['code' => 404, 'msg' => '消息不存在'];
            }
            $message->where('id', $id)->delete();

//            $message->is_deleted = 1;
//            $message->save();

            return ['code' => 0, 'msg' => '消息删除成功'];
        } catch (\Exception $e) {
            return ['code' => 500, 'msg' => '消息删除失败: ' . $e->getMessage()];
        }
    }

    /**
     * 获取编辑信息
     * @param int $id
     * @return array
     */
    public function getEditInfo(int $id): array
    {
        try {
            $message = UserMessage::find($id);
            if (!$message) {
                return ['code' => 404, 'msg' => '消息不存在'];
            }

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'info' => $message
                ]
            ];
        } catch (\Exception $e) {
            return [
                'code' => 500,
                'msg' => '获取编辑信息失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 验证消息数据
     * @param array $data
     * @throws ValidateException
     */
    protected function validateMessageData(array $data)
    {
        if (empty($data['title'])) {
            throw new ValidateException('消息标题不能为空');
        }

        if (empty($data['content'])) {
            throw new ValidateException('消息内容不能为空');
        }

        if (empty($data['message_type'])) {
            throw new ValidateException('请选择消息类型');
        }

        if (mb_strlen($data['title']) > 100) {
            throw new ValidateException('消息标题不能超过100个字符');
        }
    }
}