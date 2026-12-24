<?php
// +----------------------------------------------------------------------
// | 客服工作台（后台）接口
// +----------------------------------------------------------------------
// | 会话列表 / 聊天记录 / 访客资料 / 删除 / 图片上传 / HTTP兜底发送
// +----------------------------------------------------------------------
namespace addons\chat\controller\admin;

use addons\chat\model\ChatCustomer;
use addons\chat\model\ChatLog;
use addons\chat\model\ChatNowService;
use addons\chat\model\ChatServiceLog;
use app\common\model\order\Order;
use app\common\model\user\User;
use app\PluginBaseController;
use think\facade\Filesystem;

class Index extends PluginBaseController
{
    // 工作台全部接口只允许总管理员（JWT 里 role_id=1）访问；
    // 旧版 checkAuth 是空的（接口裸奔），这里堵上
    protected function checkAuth()
    {
        $admin = getJWT(getHeaderToken());
        if (empty($admin) || intval($admin['role_id'] ?? 0) !== 1) {
            exit(json_encode(dataReturn(401, '登录过期')));
        }
        // 后续方法里统一用 $this->admin 取当前管理员身份
        $this->admin = $admin;
    }

    /**
     * kefu：当前管理员作为客服的身份信息 + socket 端口，工作台建连前先取
     */
    public function kefu()
    {
        // code 为空时用 kefu+id 兜底，必须与 ChatServer::kefuCode 的规则一致（房间名/from_id）
        $code = trim((string)($this->admin['code'] ?? ''));
        if ($code === '') {
            $code = 'kefu' . intval($this->admin['id']);
        }

        return json(dataReturn(0, 'success', [
            'id' => intval($this->admin['id']),
            'code' => $code,
            'name' => (string)($this->admin['nickname'] ?? '客服'),
            'avatar' => (($this->admin['avatar'] ?? '') !== '') ? $this->admin['avatar'] : '/statics/images/logo.png',
            'ws_port' => config('chat.ws_port'),
        ]));
    }

    /**
     * sessions：左侧会话列表。type=first 当前会话（接待中），type=second 历史会话（近7天）
     */
    public function sessions()
    {
        $type = input('param.type', 'first');
        $adminId = intval($this->admin['id']);
        // 历史会话按 kefu_code 查，code 为空时与 socket 侧同一兜底规则
        $adminCode = trim((string)($this->admin['code'] ?? ''));
        if ($adminCode === '') {
            $adminCode = 'kefu' . $adminId;
        }

        try {
            if ($type === 'second') {
                // 历史会话：近7天本人接待过的访客，按访客去重
                $rows = (new ChatServiceLog())
                    ->where('kefu_code', $adminCode)
                    ->where('start_time', '>', date('Y-m-d', strtotime('-7 days')) . ' 00:00:00')
                    ->group('customer_id')
                    ->order('id desc')
                    ->limit(200)
                    ->select()->toArray();

                $list = [];
                foreach ($rows as $vo) {
                    $list[] = $this->formatSession(
                        (string)($vo['customer_id'] ?? ''),
                        (string)($vo['customer_name'] ?? ''),
                        (string)($vo['customer_avatar'] ?? ''),
                        date('H:i', strtotime($vo['start_time'] ?? 'now')),
                        $vo['online_status'] ?? 0,
                        0
                    );
                }
            } else {
                // 当前会话：接待中的访客（chat_now_service），customer 关联带出档案
                $rows = (new ChatNowService())->with(['customer'])
                    ->where('kefu_id', (string)$adminId)
                    ->order('create_time desc')
                    ->limit(200)
                    ->select()->toArray();

                $list = [];
                foreach ($rows as $vo) {
                    $customer = $vo['customer'] ?? [];
                    $customerId = (string)($customer['customer_id'] ?? ($vo['customer_id'] ?? ''));
                    if ($customerId === '') {
                        continue;
                    }
                    $list[] = $this->formatSession(
                        $customerId,
                        (string)($customer['customer_name'] ?? ''),
                        (string)($customer['customer_avatar'] ?? ''),
                        date('Y-m-d H:i', $vo['create_time'] ?? time()),
                        $customer['online_status'] ?? 0,
                        intval($vo['unread'] ?? 0)
                    );
                }
            }
        } catch (\Throwable $e) {
            return json(dataReturn(-1, $e->getMessage()));
        }

        return json(dataReturn(0, 'success', $list));
    }

    /**
     * log：某访客的聊天记录，倒序分页取回后按时间正序返回（msg_type=card 的 content 是 JSON）
     */
    public function log()
    {
        $customerId = trim((string)input('param.customer_id', ''));
        $limit = intval(input('param.limit', 15));
        $page = max(1, intval(input('param.page', 1)));

        if ($customerId === '') {
            return json(dataReturn(0, 'success', ['data' => [], 'total' => 0, 'last_page' => 1]));
        }

        try {
            $log = (new ChatLog())->where(function ($query) use ($customerId) {
                // 一段对话里既有我发的也有发给我的，所以双向匹配
                $query->where('from_id', $customerId)->whereOr('to_id', $customerId);
            })
                ->order('id desc')
                ->paginate(['page' => $page, 'list_rows' => $limit])
                ->each(function ($item) {
                    $item['time'] = date('Y-m-d H:i', strtotime($item['create_time']));
                    // 商品卡片消息的 content 存的是 JSON 字符串，解码给前端渲染
                    if ($item['msg_type'] === 'card') {
                        $decoded = json_decode($item['content'], true);
                        $item['content'] = is_array($decoded) ? $decoded : ['name' => '商品信息', 'img' => '', 'price' => ''];
                    }
                    return $item;
                })
                ->toArray();

            // 倒序取回的记录翻转成正序，直接按顺序渲染
            sort($log['data']);
        } catch (\Throwable $e) {
            return json(dataReturn(-1, $e->getMessage()));
        }

        return json(dataReturn(0, 'success', $log));
    }

    /**
     * info：右侧访客资料卡。游客只给 IP 归属地；注册用户带出账号信息 + 累计订单统计
     */
    public function info()
    {
        $customerId = trim((string)input('param.customer_id', ''));

        try {
            $customerInfo = (new ChatCustomer())->where('customer_id', $customerId)->find();
            $customerInfo = $customerInfo ? $customerInfo->toArray() : [];

            $result = [
                'customerInfo' => $customerInfo,
                'is_guest' => 0,
                'info' => [],
                'orderNum' => 0,
                'orderPrice' => 0,
                'lastOrderTime' => '',
            ];

            // 游客（customer_id 以 guest_ 开头）没有注册账号/订单，只返回档案与归属地
            if ($customerId !== '' && strpos($customerId, 'guest_') === 0) {
                $result['is_guest'] = 1;
                return json(dataReturn(0, 'success', $result));
            }

            $uid = intval($customerId);
            if ($uid > 0) {
                $user = (new User())->where('id', $uid)->find();
                if ($user) {
                    $result['info'] = $user->toArray();
                    $orderModel = new Order();
                    // 与旧站口径一致：只统计已支付（pay_status=2）的订单
                    $result['orderNum'] = $orderModel->where('user_id', $uid)->where('pay_status', 2)->count('id');
                    $result['orderPrice'] = $orderModel->where('user_id', $uid)->where('pay_status', 2)->sum('pay_price');
                    $lastOrder = $orderModel->where('user_id', $uid)->where('pay_status', 2)->order('id desc')->find();
                    $result['lastOrderTime'] = $lastOrder ? (string)$lastOrder->create_time : '';
                }
            }
        } catch (\Throwable $e) {
            return json(dataReturn(-1, $e->getMessage()));
        }

        return json(dataReturn(0, 'success', $result));
    }

    /**
     * del：删除某访客的会话（接待关系 + 访客档案），聊天记录保留
     */
    public function del()
    {
        $customerId = trim((string)input('param.customer_id', ''));
        if ($customerId === '') {
            return json(dataReturn(-1, '参数不完整'));
        }

        (new ChatNowService())->delByWhere(['customer_id' => $customerId]);
        (new ChatCustomer())->delByWhere(['customer_id' => $customerId]);

        return json(dataReturn(0, '删除成功'));
    }

    /**
     * upload：聊天图片上传，存本地 storage/chat 下并返回可访问 URL
     */
    public function upload()
    {
        $file = request()->file('file');
        if (empty($file)) {
            return json(dataReturn(-1, '请选择图片'));
        }

        // 与旧站口径一致：只放行常见图片格式
        $allowExt = ['jpg', 'png', 'bmp', 'jpeg', 'gif'];
        $ext = strtolower((string)$file->getOriginalExtension());
        if (!in_array($ext, $allowExt)) {
            return json(dataReturn(-2, '上传图片类型有误'));
        }

        try {
            // 存到 public/storage/chat/...（disk public 的根是 public/storage）
            $saveName = Filesystem::disk('public')->putFile('chat', $file);
            $url = request()->domain() . '/storage/' . str_replace('\\', '/', $saveName);

            // 复检图片内容，拦住改后缀的伪图片
            if (function_exists('checkIllegal') && !checkIllegal($url)) {
                @unlink(app()->getRootPath() . 'public/storage/' . $saveName);
                return json(dataReturn(-3, '错误的图片类型'));
            }
        } catch (\Throwable $e) {
            return json(dataReturn(-4, $e->getMessage()));
        }

        return json(dataReturn(0, '上传成功', ['url' => $url]));
    }

    /**
     * send：HTTP 兜底发送（socket 断开时前端降级走这里），同样以「系统客服」名义落库
     */
    public function send()
    {
        $customerId = trim((string) input('post.to_id', ''));
        $content = trim((string) input('post.content', ''));
        if ($customerId === '' || $content === '') {
            return json(dataReturn(-1, '参数不完整'));
        }

        // from_id 用当前管理员的客服标识，与 socket 发送口径一致
        $code = trim((string)($this->admin['code'] ?? ''));
        if ($code === '') {
            $code = 'kefu' . intval($this->admin['id']);
        }

        $data = [
            'seller_id' => 1,
            'from_id' => $code,
            'from_name' => '系统客服',
            'from_avatar' => '/statics/images/logo.png',
            'to_id' => $customerId,
            'to_name' => trim((string) input('post.to_name', '')),
            'to_avatar' => trim((string) input('post.to_avatar', '')),
            'content' => $content,
            'msg_type' => trim((string) input('post.msg_type', 'text')) ?: 'text',
            'create_time' => date('Y-m-d H:i:s'),
        ];
        (new ChatLog())->insert($data);
        $data['time'] = date('Y-m-d H:i', strtotime($data['create_time']));

        return json(dataReturn(0, '发送成功', $data));
    }

    // formatSession：统一会话卡片字段（补最后一句消息预览 + 未读数 + 游客标记 + 头像兜底）
    private function formatSession(string $customerId, string $name, string $avatar, string $time, $onlineStatus, int $unread = 0): array
    {
        return [
            'customer_id' => $customerId,
            'customer_name' => $name !== '' ? $name : '未知用户',
            'avatar' => $avatar !== '' ? $avatar : '/statics/images/avatar.png',
            'last_word' => $this->getLastMessage($customerId),
            'time' => $time,
            'online_status' => intval($onlineStatus),
            'unread_msg' => $unread,
            'is_guest' => strpos($customerId, 'guest_') === 0 ? 1 : 0,
        ];
    }

    /**
     * read：管理员点开某会话即视为已读，未读数清零（工作台会话角标 / 侧边栏菜单角标）
     */
    public function read()
    {
        $customerId = trim((string)input('param.customer_id', ''));
        if ($customerId === '') {
            return json(dataReturn(-1, '参数不完整'));
        }

        // 只清自己名下这条接待关系的未读
        (new ChatNowService())->where('kefu_id', (string)intval($this->admin['id']))
            ->where('customer_id', $customerId)
            ->update(['unread' => 0]);

        return json(dataReturn(0, '已读'));
    }

    /**
     * unreadTotal：当前管理员名下所有会话的未读总数（侧边栏「首页/客服工作台」菜单角标）
     */
    public function unreadTotal()
    {
        $total = (new ChatNowService())->where('kefu_id', (string)intval($this->admin['id']))
            ->sum('unread');

        return json(dataReturn(0, 'success', ['total' => intval($total ?? 0)]));
    }

    // getLastMessage：取该访客最后一条消息内容（会话列表预览用）
    private function getLastMessage(string $customerId): string
    {
        $last = (new ChatLog())->where(function ($query) use ($customerId) {
            $query->where('from_id', $customerId)->whereOr('to_id', $customerId);
        })->order('id desc')->value('content');

        return (string)($last ?? '');
    }
}
