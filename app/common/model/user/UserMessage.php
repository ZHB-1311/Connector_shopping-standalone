<?php

namespace app\common\model\user;


use think\Model;

class UserMessage extends Model
{
    // 设置当前模型对应的完整数据表名称
    protected $table = 'sp_user_messages';

    // 自动时间戳
    protected $autoWriteTimestamp = true;

    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    // JSON字段自动转换
    protected $json = ['extra_data'];

    // 消息类型常量
    const TYPE_SYSTEM = 'system';
    const TYPE_ORDER = 'order';
    const TYPE_PAYMENT = 'payment';
    const TYPE_SECURITY = 'security';

    // 优先级常量
    const PRIORITY_LOW = 1;
    const PRIORITY_NORMAL = 2;
    const PRIORITY_HIGH = 3;
    const PRIORITY_URGENT = 4;
    const PRIORITY_CRITICAL = 5;

    /**
     * 发送消息
     * @param int $userId 接收用户ID(0表示全体用户)
     * @param string $title 消息标题
     * @param string $content 消息内容
     * @param array $options 可选参数
     *        - sender_id: 发送者ID(默认0)
     *        - sender_name: 发送者名称
     *        - message_type: 消息类型(默认system)
     *        - priority: 优先级(默认1)
     *        - extra_data: 扩展数据
     *        - expire_time: 过期时间
     * @return bool|UserMessage
     */
    public static function sendMessage($userId, $title, $content, $options = [])
    {
        $data = [
            'user_id' => $userId,
            'title' => $title,
            'content' => $content,
            'sender_id' => $options['sender_id'] ?? 0,
            'sender_name' => $options['sender_name'] ?? '系统',
            'message_type' => $options['message_type'] ?? self::TYPE_SYSTEM,
            'priority' => $options['priority'] ?? self::PRIORITY_NORMAL,
            'extra_data' => $options['extra_data'] ?? null,
            'expire_time' => $options['expire_time'] ?? null,
        ];

        // 如果是广播消息
        if ($userId === 0) {
            $data['is_broadcast'] = 1;
            $broadcast = self::create($data);

            // 为每个用户创建消息记录
            $userIds = User::where('status', 1)->column('id');
            $insertData = [];
            foreach ($userIds as $uid) {
                $insertData[] = [
                    'user_id' => $uid,
                    'title' => $title,
                    'content' => $content,
                    'sender_id' => $data['sender_id'],
                    'sender_name' => $data['sender_name'],
                    'message_type' => $data['message_type'],
                    'priority' => $data['priority'],
                    'extra_data' => $data['extra_data'],
                    'expire_time' => $data['expire_time'],
                    'is_broadcast' => 0,
                    'original_id' => $broadcast->id,
                ];
            }

            // 批量插入
            if (!empty($insertData)) {
                (new self)->insertAll($insertData);
            }

            return $broadcast;
        }

        return self::create($data);
    }

    /**
     * 撤回消息
     * @param int $messageId 消息ID
     * @param int $senderId 发送者ID(用于验证权限)
     * @return bool
     */
    public static function recallMessage($messageId, $senderId)
    {
        $message = self::where('id', $messageId)
            ->where('sender_id', $senderId)
            ->find();

        if (!$message) {
            return false;
        }

        // 如果是广播消息，撤回所有子消息
        if ($message->is_broadcast) {
            self::where('original_id', $message->id)
                ->update([
                    'is_recalled' => 1,
                    'recalled_at' => date('Y-m-d H:i:s')
                ]);
        }

        return $message->save([
            'is_recalled' => 1,
            'recalled_at' => date('Y-m-d H:i:s')
        ]);
    }
}