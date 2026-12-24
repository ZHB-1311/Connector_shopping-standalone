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

namespace addons\chat\controller\index;

use addons\chat\model\ChatLog;
use addons\chat\service\CustomerService;
use app\BaseController;
use app\common\model\goods\Goods;
use app\common\model\system\Customer;
use app\common\model\user\User;

class Index extends BaseController
{
    // resolveCustomerId：聊天身份解析（index 与 unread 共用同一口径）——
    // 只认当前登录 JWT（cookie token / Authorization 头），没有则回退游客 cookie guest_id。
    // 不能读老 PHP 会话：它是浏览器级残留，切号/退出后不更新会串聊天记录（2026-11-07 实测踩坑）
    private function resolveCustomerId(): string
    {
        // 先按 PC 端 JWT 解析
        $jwtUser = getJWT((string)cookie('token'));
        if (empty($jwtUser) || empty($jwtUser['id'])) {
            $jwtUser = getJWT(getHeaderToken());
        }
        // 管理员的 JWT 也走同一密钥，其 id 同样是 sp_user，作为访客身份无副作用
        if (!empty($jwtUser['id'])) {
            return (string)intval($jwtUser['id']);
        }

        // 游客：读 cookie 里的持久游客 id（没有则返回空串，由调用方决定是否新建）
        $guestId = (string)cookie('guest_id');
        return $guestId !== '' ? $guestId : '';
    }

    /**
     * unread：站点客服角标用——统计「客服发给我、且晚于客户端已读水位」的消息数。
     * 已读水位由聊天页维护在 localStorage（格式 身份:最大已读消息id），随 cid 一起带来；
     * cid 与服务端解析出的身份不一致（切过账号）时直接返回 0，避免把别人的消息算进来
     */
    public function unread()
    {
        $cid = trim((string)input('param.cid', ''));
        $after = intval(input('param.after', 0));

        // 服务端按同一口径解析当前身份
        $myId = $this->resolveCustomerId();

        // 没有身份（从未聊过）或客户端水位身份对不上：都视为无未读
        if ($myId === '' || $cid !== $myId) {
            return json(dataReturn(0, 'success', ['count' => 0]));
        }

        // 「发给我」的消息：to_id=我；只数已读水位之后新增的
        $count = (new ChatLog())->where('to_id', $myId)
            ->where('id', '>', $after)
            ->count('id');

        return json(dataReturn(0, 'success', ['count' => intval($count)]));
    }

    public function index()
    {
        if (request()->isAjax()) {

            // 获取用户信息，允许游客访问。
        // 身份只认当前登录态（PC 端 JWT），口径与 resolveCustomerId 完全一致
        $userInfo = [];
        $customerId = $this->resolveCustomerId();
        if ($customerId !== '' && is_numeric($customerId)) {
            $userInfo = [
                'id' => intval($customerId),
                'name' => '',
                'avatar' => '',
            ];
        } elseif ($customerId !== '') {
            // 游客（已有持久 cookie）
            $userInfo = [
                'id' => $customerId,
                'name' => '游客_'.substr(md5($customerId), 0, 6),
                'avatar' => '/statics/images/avatar.png',
            ];
        }

        // 名字/头像兜底：会话里可能只有 id，统一用 sp_user 的昵称补齐，避免显示成空白
        if (!empty($userInfo['id']) && is_numeric($userInfo['id'])
            && (empty($userInfo['name']) || empty($userInfo['avatar']))) {
            $u = (new User())->where('id', intval($userInfo['id']))->find();
            if ($u) {
                $userInfo['name'] = empty($userInfo['name']) ? ($u->nickname ?: ('用户' . $u->id)) : $userInfo['name'];
                $userInfo['avatar'] = !empty($userInfo['avatar']) ? $userInfo['avatar'] : ($u->avatar ?: '/statics/images/avatar.png');
            }
        }

        // 游客信息 - 首次访问生成持久游客ID写入cookie（30天）
        if (empty($userInfo) || empty($userInfo['id'])) {
             $guestId = cookie('guest_id');
            if (empty($guestId)) {
                $guestId = 'guest_'.md5(uniqid().mt_rand(1000,9999).'_'.session_id());
                cookie('guest_id', $guestId, 30*24*3600); // 保存30天
            }

            $userInfo = [
                'id' => $guestId,
                'name' => '游客_'.substr(md5($guestId), 0, 6),
                'avatar' => '/statics/images/avatar.png',

            ];
        }

            // if (empty($userInfo)) {
            //     return jsonReturn(203, '重新登陆');
            // }

            $goodsId = input('param.goods_id', 0);

            if ($goodsId == 0) {
                $goodsInfo = '';
            } else {
                $goodsInfo = (new Goods())->findOne(['id' => $goodsId], 'name,price,slider_image as img,seller_id')['data'];
                $goodsInfo['img'] = json_decode($goodsInfo['img'], true)[0];
            }

            // 热门推荐
            $goodsList = (new Goods())->getLimitList([
                ['id', '<>', $goodsId],
                ['is_del', '=', 2],
                ['is_show', '=', 1]
            ], 2, 'id,name,price,slider_image as img', 'sales desc')['data'];

            foreach ($goodsList as $key => $vo) {
                $goodsList[$key]['img'] = json_decode($vo['img'], true)[0];
            }
            
                    //客服
        $customer = new Customer();
        $cus = $customer->order('ord1 desc')->select();
        
        
 

            return jsonReturn(0, 'success', [
                'userInfo' => $userInfo,
                'server_time' => time(),
                'goodsInfo' => $goodsInfo,
                'hotSales' => $goodsList,
                'cus'=>$cus
            ]);
        }

        return fetch('', [
            'port' => config('chat.ws_port'),
            'goodsId' =>  input('param.goods_id', 0)
        ]);
    }

public function getChatLog()
{
    $customerId = input('param.customer_id');
    $limit = input('param.limit', 15);
    
    // 如果是游客，使用cookie中的guest_id
    if (empty($customerId) || strpos($customerId, 'guest_') === 0) {
        $customerId = cookie('guest_id');
        if (empty($customerId)) {
            // 如果既没有传入customer_id也没有cookie，返回空记录
            return json([
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'data' => [],
                    'total' => 0,
                    'last_page' => 1
                ]
            ]);
        }
    }

    $customerService = new CustomerService();
    return json($customerService->getChatLog([
        'limit' => $limit,
        'customerId' => $customerId
    ]));
}
}