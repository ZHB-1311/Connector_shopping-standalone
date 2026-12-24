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

use PHPSocketIO\SocketIO;
use Workerman\MySQL\Connection;
use Workerman\Timer;
use Workerman\Worker;

class ChatServer
{
    // chat_log 允许落库的字段白名单：客户端多传的键会让 insert 直接报错
    private static array $logFields = ['from_id', 'from_name', 'from_avatar', 'to_id', 'to_name', 'to_avatar', 'content', 'msg_type'];

    public static function start()
    {
        if (config('chat.open_ssl')) {
            $context = config('chat.context');
            if (config('chat.is_self_ssl')) {
                $context['ssl']['allow_self_signed'] = true;
            }

            // PHPSocketIO服务（wss）
            $io = new SocketIO(config('chat.ws_port'), $context);
        } else {
            // PHPSocketIO服务
            $io = new SocketIO(config('chat.ws_port'));

        }

        $io->on('workerStart', function() use ($io) {

            global $onlineKeFu, $onlineCustomer, $serviceMap;

            // socket 进程不走 TP 的 Db 层，直接用 workerman 自带 mysql 连接
            $db = new Connection(env('database.hostname'),
                env('database.hostport', 3306), env('database.username'), env('database.password', ''),
                env('database.database', ''), env('database.CHARSET'));

            // 10分钟一次，清理内存里已断开的客服（在线状态只存内存，进程重启即全部下线）
            // 旧版会顺带写 sp_seller_user.online_status，该表已停用，只清内存
            Timer::add(10 * 60, function () use (&$onlineKeFu) {
                // $onlineKeFu 是二维结构 [分组][code] => 客服信息，逐层清理
                foreach (array_keys($onlineKeFu) as $sellerKey) {
                    // 非数组的层直接跳过（无数据）
                    if (!is_array($onlineKeFu[$sellerKey])) {
                        continue;
                    }
                    // 这一层为空就整层删掉，避免残留空数组
                    if (empty($onlineKeFu[$sellerKey])) {
                        unset($onlineKeFu[$sellerKey]);
                    }
                }
            });

            // 5分钟一次，把「访客已掉线但服务日志还没关」的记录收尾（当天 status=1 的）
            Timer::add(5 * 60, function () use ($db, &$onlineCustomer, &$serviceMap) {
                $list = $db->select('id,customer_id,start_time')->from(env('database.prefix') . 'chat_service_log')
                    ->where('status = 1 and start_time > "' . date('Y-m-d') . '"')->query();

                if (empty($list)) {
                    return;
                }

                foreach ($list as $vo) {
                    // 访客仍在线（socket 断开清理没来得及跑）的跳过
                    if (isset($onlineCustomer[$vo['customer_id']])) {
                        continue;
                    }

                    $chatTime = max(0, time() - strtotime($vo['start_time']));
                    $db->query('UPDATE `' . env('database.prefix') . 'chat_service_log` SET `status` = 2,`end_time` = "'
                        . date('Y-m-d H:i:s') . '",`chat_time` = ' . $chatTime . ' WHERE `id` = ' . intval($vo['id']));

                    // 顺带把访客档案置为离线，避免「当前会话」长期挂着
                    $db->query('UPDATE `' . env('database.prefix') . 'chat_customer` SET `online_status` = 0 WHERE `customer_id` = "'
                        . addslashes($vo['customer_id']) . '"');

                    unset($onlineCustomer[$vo['customer_id']]);
                    if (isset($serviceMap[$vo['customer_id']])) {
                        unset($serviceMap[$vo['customer_id']]);
                    }
                }
            });

            $io->on('connection', function ($socket) use ($io, $db, &$onlineKeFu, &$onlineCustomer, &$serviceMap) {

                // ===== 客服登录 =====
                // KEFU_LOGIN：后台工作台连上 socket 后调用。只认 sp_user 里 group_id=1（管理员分组）
                // 且状态正常的账号（新站管理员统一存 sp_user，不再有 sp_admin_user 表）；
                // 校验通过后以管理员 code 作为房间名加入，访客消息按该房间推送
                $socket->on('KEFU_LOGIN', function ($msg) use ($socket, $io, $db, &$onlineKeFu, &$serviceMap) {
                    $data = json_decode(urldecode($msg), true);
                    $id = intval($data['id'] ?? 0);
                    if ($id <= 0) {
                        return;
                    }

                    $adminInfo = $db->select('id,code,nickname as name,avatar,group_id,status')
                        ->from(env('database.prefix') . 'user')
                        ->where('id=' . $id . ' AND group_id=1 AND status=1')
                        ->row();

                    if (empty($adminInfo)) {
                        return;
                    }

                    $code = self::kefuCode($adminInfo);
                    // 兜底码必须写回条目本身：后续消息 to_id、服务日志 kefu_code 都取自这里，
                    // 不写回的话 sp_user.code 为空的管理员（如测试账号）会让推送目标变成空串
                    $adminInfo['code'] = $code;

                    $onlineKeFu['admin'][$code] = array_merge($adminInfo, [
                        'seller_id' => 'admin',
                        'online_status' => 1,
                    ]);

                    $socket->join($code);
                    $socket->uid = $code;
                    $socket->seller_id = 'admin';
                    $socket->identity = 'KF';

                    // 把「无客服在线期间」兜底给 system_kefu（kefu_id='0'）的访客改派给刚上线的客服：
                    // 否则先于客服到来的访客永远进不了任何人的「当前会话」（2026-11-07 用户实测踩坑）
                    $pending = $db->select('id,customer_id,service_log_id')
                        ->from(env('database.prefix') . 'chat_now_service')
                        ->where("kefu_id='0'")->query();

                    foreach ($pending as $pv) {
                        // 接待关系改派到本客服
                        $db->update(env('database.prefix') . 'chat_now_service')->cols([
                            'kefu_id' => (string)intval($adminInfo['id']),
                        ])->where('id=' . intval($pv['id']))->query();

                        // 服务日志同步改 kefu_code，保证「历史会话」也归到本客服名下
                        if (intval($pv['service_log_id']) > 0) {
                            $db->update(env('database.prefix') . 'chat_service_log')->cols([
                                'kefu_code' => $code,
                                'kefu_name' => (string)$adminInfo['name'],
                            ])->where('id=' . intval($pv['service_log_id']))->query();
                        }

                        // 内存分配表同步，后续 C2S 按新客服投递
                        $serviceMap[$pv['customer_id']] = $code;

                        // 访客端头部实时换成真实客服；工作台立刻刷新列表（新会话出现）
                        $io->to($pv['customer_id'])->emit('LOGIN_SUCCESS', $onlineKeFu['admin'][$code]);
                        $io->to($code)->emit('CUSTOMER_IN', ['customer_id' => $pv['customer_id']]);
                    }

                    $socket->emit('LOGIN_SUCCESS', $onlineKeFu['admin'][$code]);
                });

                // ===== 访客登录 =====
                // CUSTOMER_LOGIN：访客聊天页连上后调用。登记访客档案/接待关系/服务日志，
                // 并让访客 socket 加入以其 customer_id 命名的房间（客服回复按房间秒推）；
                // 旧版漏了 join/uid，导致回复推送落空、断开清理不生效，这里补齐
                $socket->on('CUSTOMER_LOGIN', function ($msg) use ($socket, $io, $db, &$onlineKeFu, &$onlineCustomer, &$serviceMap) {
                    $data = json_decode(urldecode($msg), true);
                    $customerId = trim((string)($data['customer_id'] ?? ''));
                    if ($customerId === '') {
                        return;
                    }

                    // 取第一个在线客服；全员不在线时用「系统客服」兜底（消息照常落库）
                    $nowOnlineKeFu = $onlineKeFu['admin'] ?? [];
                    $kefuInfo = !empty($nowOnlineKeFu) ? reset($nowOnlineKeFu) : self::defaultKefu();

                    $ip = $socket->conn->remoteAddress;
                    if (!empty($ip)) {
                        $ip = explode(':', $ip)[0];
                    }

                    // 登记访客档案 + 接待关系 + 服务日志（Events 里实现）
                    $kefuInfo = Events::customerLogin($ip, $db, $data, $socket, $kefuInfo);

                    $data['online_status'] = 1;
                    $onlineCustomer[$customerId] = $data;
                    $serviceMap[$customerId] = $kefuInfo['code'];
                    $socket->uid = $customerId;
                    $socket->identity = 'CUSTOMER';
                    $socket->join($customerId);

                    // 通知客服房间：新访客进来（工作台刷新列表/提示）
                    $io->to($kefuInfo['code'])->emit('CUSTOMER_IN', $data);

                    // 把分配到的客服信息回给访客（页面据此显示客服名/头像）
                    $socket->emit('LOGIN_SUCCESS', $kefuInfo);
                });

                // ===== 访客 → 客服 =====
                // C2S：访客发消息。收件客服按登录时的分配（serviceMap）解析，
                // 不再硬编码 to_id=system_kefu（旧站推送落空的根因），落库后推给客服房间
                $socket->on('C2S', function ($msg) use ($socket, $io, $db, &$onlineKeFu, &$serviceMap) {
                    $data = json_decode(urldecode($msg), true);
                    $fromId = trim((string)($data['from_id'] ?? ''));
                    if ($fromId === '' || !isset($data['content'])) {
                        return;
                    }

                    // 优先用登录时分配的客服；该客服不在内存（掉线/兜底码）时改取第一个在线客服
                    $kefuCode = trim((string)($serviceMap[$fromId] ?? ''));
                    $kefu = $onlineKeFu['admin'][$kefuCode] ?? null;
                    if ($kefu === null) {
                        $nowOnlineKeFu = $onlineKeFu['admin'] ?? [];
                        $kefu = !empty($nowOnlineKeFu) ? reset($nowOnlineKeFu) : null;
                    }

                    $row = self::filterLogFields($data);
                    // 收件客服兜底：码为空（异常情况）一律落 system_kefu，避免 to_id 空串导致推送丢失
                    $row['to_id'] = (($kefu['code'] ?? '') !== '') ? $kefu['code'] : 'system_kefu';
                    $row['to_name'] = $kefu['name'] ?? '系统客服';
                    $row['to_avatar'] = (($kefu['avatar'] ?? '') !== '') ? $kefu['avatar'] : '/statics/images/logo.png';
                    $row['seller_id'] = 1;
                    $row['create_time'] = date('Y-m-d H:i:s');

                    $db->insert(env('database.prefix') . 'chat_log')->cols($row)->query();

                    // 取回自增 id 附在推送里：访客端据此维护「已读水位」，站点客服角标才能精确计数
                    $idRow = $db->query('SELECT LAST_INSERT_ID() AS id');
                    $row['id'] = intval($idRow[0]['id'] ?? 0);

                    // 客服侧未读 +1（工作台会话角标 / 侧边栏菜单角标的数据源）
                    $db->query('UPDATE `' . env('database.prefix') . 'chat_now_service` SET `unread` = `unread` + 1 WHERE `customer_id` = "'
                        . addslashes($fromId) . '"');

                    // 分配关系同步回内存，后续消息与断开通知都用它
                    $serviceMap[$fromId] = $row['to_id'];

                    $row['time'] = date('Y-m-d H:i', strtotime($row['create_time']));
                    $io->to($row['to_id'])->emit('CHAT', $row);
                    $socket->emit('SEND_SUCCESS');
                });

                // ===== 客服 → 访客 =====
                // S2C：管理员回复。统一以「系统客服」名义展示（访客页气泡渲染依赖 from_name），
                // 落库后按访客房间秒推（访客已在 CUSTOMER_LOGIN 时 join 自己的房间）
                $socket->on('S2C', function ($msg) use ($socket, $io, $db) {
                    $data = json_decode(urldecode($msg), true);
                    $toId = trim((string)($data['to_id'] ?? ''));
                    if ($toId === '' || !isset($data['content'])) {
                        return;
                    }

                    $row = self::filterLogFields($data);
                    // from_id 兜底用当前客服的房间码（=socket->uid），防止客户端传空
                    if (($row['from_id'] ?? '') === '' && !empty($socket->uid)) {
                        $row['from_id'] = $socket->uid;
                    }
                    $row['from_name'] = '系统客服';
                    $row['from_avatar'] = '/statics/images/logo.png';
                    $row['seller_id'] = 1;
                    $row['create_time'] = date('Y-m-d H:i:s');

                    $db->insert(env('database.prefix') . 'chat_log')->cols($row)->query();

                    // 同上：附带自增 id，访客端收推送即可更新已读水位
                    $idRow = $db->query('SELECT LAST_INSERT_ID() AS id');
                    $row['id'] = intval($idRow[0]['id'] ?? 0);

                    $row['time'] = date('Y-m-d H:i', strtotime($row['create_time']));
                    $io->to($row['to_id'])->emit('CHAT', $row);
                    $socket->emit('SEND_SUCCESS');
                });

                // ===== 断开清理 =====
                // disconnect：客服只清内存；访客要删接待关系、关闭服务日志、置离线并通知客服。
                // 旧版用 `$socket->identity = 'KF'`（赋值当判断）且访客未设 uid，两头都修掉
                $socket->on('disconnect', function () use ($socket, $io, $db, &$onlineKeFu, &$onlineCustomer, &$serviceMap) {
                    $uid = $socket->uid ?? null;
                    if ($uid === null) {
                        return;
                    }

                    // 客服断开：清内存即可（在线状态本来就只存内存）
                    if (($socket->identity ?? '') === 'KF') {
                        $socket->leave($uid);
                        if (isset($onlineKeFu[$socket->seller_id ?? 'admin'][$uid])) {
                            unset($onlineKeFu[$socket->seller_id ?? 'admin'][$uid]);
                        }
                        return;
                    }

                    // 访客断开
                    $socket->leave($uid);
                    unset($onlineCustomer[$uid]);

                    $kefuCode = trim((string)($serviceMap[$uid] ?? ''));
                    unset($serviceMap[$uid]);

                    if ($kefuCode !== '') {
                        $io->to($kefuCode)->emit('CUSTOMER_OUT', $uid);
                    }

                    // 删当前接待关系，并关闭对应服务日志（补结束时间/时长/状态）
                    $info = $db->select('id,service_log_id')->from(env('database.prefix') . 'chat_now_service')
                        ->where("customer_id='" . addslashes($uid) . "'")->row();
                    if (!empty($info)) {
                        $db->delete(env('database.prefix') . 'chat_now_service')->where('id=' . intval($info['id']))->query();

                        $logId = intval($info['service_log_id']);
                        if ($logId > 0) {
                            $logInfo = $db->select('start_time')->from(env('database.prefix') . 'chat_service_log')
                                ->where('id=' . $logId)->row();
                            if (!empty($logInfo['start_time'])) {
                                $db->update(env('database.prefix') . 'chat_service_log')->cols([
                                    'end_time' => date('Y-m-d H:i:s'),
                                    'chat_time' => max(0, time() - strtotime($logInfo['start_time'])),
                                    'status' => 2,
                                ])->where('id=' . $logId)->query();
                            }
                        }
                    }

                    // 访客档案置离线
                    $db->update(env('database.prefix') . 'chat_customer')->cols(['online_status' => 0])
                        ->where('customer_id="' . addslashes($uid) . '"')->query();
                });
            });
        });

        Worker::runAll();
    }

    // defaultKefu：全员不在线时的兜底客服信息；消息照常落库，客服上线后由轮询补看
    private static function defaultKefu(): array
    {
        return [
            'id' => 0,
            'code' => 'system_kefu',
            'name' => '系统客服',
            'avatar' => '/statics/images/logo.png',
            'seller_id' => 'admin',
        ];
    }

    // kefuCode：管理员在 socket 里的唯一标识（房间名/消息 from_id）；sp_user.code 为空时用 kefu+id 兜底，
    // 规则必须与 HTTP 侧 addons/chat/controller/admin/Index.php::kefu() 保持一致
    private static function kefuCode(array $adminInfo): string
    {
        $code = trim((string)($adminInfo['code'] ?? ''));
        return $code !== '' ? $code : 'kefu' . intval($adminInfo['id']);
    }

    // filterLogFields：只保留 chat_log 表字段，防止客户端多传的键让 insert 报错
    private static function filterLogFields(array $data): array
    {
        $row = [];
        foreach (self::$logFields as $field) {
            if (isset($data[$field])) {
                $row[$field] = $data[$field];
            }
        }
        return $row;
    }
}
