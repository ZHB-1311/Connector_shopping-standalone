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

use app\index\validate\SupplyValidate;
use app\common\model\goods\GoodsCate;
use app\common\model\info\CompanyLicense;
use app\common\model\seller\Seller;
use app\common\model\system\Purchase;
use app\common\model\system\Supply;
use app\common\model\system\WebsiteAdv;
use app\common\model\user\User;
use Exception;
use think\captcha\facade\Captcha;
use think\db\exception\DbException;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;

class SupplyService
{


    /**
     * 获取新闻公告
     */
    public function getNews()
    {

        try {
            $alist = Db::name('article')->alias('a')
                ->field('a.id, a.title')
                ->leftJoin('article_cate c', 'a.cate_id = c.id')
                ->where('a.status', 0)
                ->where('c.isc', 3)
                ->order('a.create_time DESC')
                ->limit(10)
                ->select();

            return json([
                'code' => 1,
                'data' => $alist,
                'msg' => 'success'
            ]);

        } catch (Exception $e) {

            return json([
                'code' => 0,
                'data' => [],
                'msg' => '获取失败'
            ]);
        }
    }

    /**
     * 高级搜索功能
     */
    public function advancedSearch(array $param)
    {
        $where = [['s.status', '=', 1]];

        // 关键词搜索
        if (!empty($param['keyword'])) {
            $keyword = trim($param['keyword']);
            $where[] = ['s.title|s.miaoshu|s.sku|s.brand', 'like', "%{$keyword}%"];
        }

        // 分类筛选
        if (!empty($param['category_id'])) {
            $where[] = ['s.cate_id', '=', $param['category_id']];
        }

        // 价格范围
        if (!empty($param['min_price'])) {
            $where[] = ['s.price', '>=', $param['min_price']];
        }
        if (!empty($param['max_price'])) {
            $where[] = ['s.price', '<=', $param['max_price']];
        }

        // 供应商等级
        if (!empty($param['supplier_levels'])) {
            $supplierLevels = is_array($param['supplier_levels']) ? $param['supplier_levels'] : explode(',', $param['supplier_levels']);
            $sellerIds = Seller::whereIn('level', $supplierLevels)->column('user_id');
            if (!empty($sellerIds)) {
                $where[] = ['s.uid', 'in', $sellerIds];
            }
        }

        // 地区筛选
        if (!empty($param['region'])) {
            $region = trim($param['region']);
            $where[] = ['s.province|s.city', 'like', "%{$region}%"];
        }

        // 库存状态
        if (!empty($param['stock_status'])) {
            $stockConditions = [];
            $stockStatus = is_array($param['stock_status']) ? $param['stock_status'] : explode(',', $param['stock_status']);

            if (in_array('in_stock', $stockStatus)) {
                $stockConditions[] = ['s.num', '>', 100];
            }
            if (in_array('shortage', $stockStatus)) {
                $stockConditions[] = ['s.num', 'between', [1, 100]];
            }
            if (in_array('out_of_stock', $stockStatus)) {
                $stockConditions[] = ['s.num', '=', 0];
            }

            if (!empty($stockConditions)) {
                $where[] = $stockConditions;
            }
        }

        // 交易方式
        if (!empty($param['trade_types'])) {
            $tradeTypes = is_array($param['trade_types']) ? $param['trade_types'] : explode(',', $param['trade_types']);

            // 这里需要根据实际数据库字段调整
            if (in_array('sample', $tradeTypes)) {
                $where[] = ['s.sample_support', '=', 1];
            }
            if (in_array('inspection', $tradeTypes)) {
                $where[] = ['s.inspection_support', '=', 1];
            }
        }

        // 排序
        $orderBy = 's.id DESC';
        if (!empty($param['sort_by'])) {
            switch ($param['sort_by']) {
                case 'price_asc':
                    $orderBy = 's.price ASC';
                    break;
                case 'price_desc':
                    $orderBy = 's.price DESC';
                    break;
                case 'sales':
                    $orderBy = 's.id ASC';
                    break;
                case 'new':
                    $orderBy = 's.creat_time DESC';
                    break;
                case 'stock':
                    $orderBy = 's.num DESC';
                    break;
            }
        }

        // 分页
        $page = $param['page'] ?? 1;
        $limit = $param['limit'] ?? 20;

        $query = Db::name('supply')->alias('s')
            ->field('s.*, se.name as supplier_name')
            ->leftJoin('seller se', 's.seller_id = se.id')
            ->where($where);

        $total = $query->count();
        $list = $query->order($orderBy)
            ->page($page, $limit)
            ->select();

        // 处理数据
        foreach ($list as &$item) {
            $item['pics'] = json_decode($item['pics'], true) ?? [];
            $item['pic'] = $item['pics'][0] ?? '';
            $item['stock_status'] = $this->getStockStatus($item['num']);
            $item['price_formatted'] = $item['price'] > 0 ? '¥' . $item['price'] : '面议';
            $item['supplier_badges'] = $this->getSupplierBadges($item);
            $item['miaoshu'] = mb_substr($item['miaoshu'], 0, 30, 'UTF-8');
        }

        // 统计有现货的数量
        $inStockCount = Db::name('supply')->alias('s')
            ->where($where)
            ->where('s.num', '>', 100)
            ->count();

        return [
            'total' => $total,
            'in_stock_count' => $inStockCount,
            'list' => $list,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * 获取库存状态
     */
    private function getStockStatus($quantity)
    {
        if ($quantity > 1000) return '充足';
        if ($quantity > 100) return '正常';
        if ($quantity > 0) return '紧张';
        return '缺货';
    }

    /**
     * 获取供应商徽章
     */
    private function getSupplierBadges($supplierData)
    {
        $badges = [];

        if (!empty($supplierData['supplier_level'])) {
            switch ($supplierData['supplier_level']) {
                case 'vip':
                    $badges[] = '金牌';
                    break;
                case 'verified':
                    $badges[] = '认证';
                    break;
                case 'new':
                    $badges[] = '新入驻';
                    break;
            }
        }

        // 基于响应时间
        if (isset($supplierData['avg_response_time']) && $supplierData['avg_response_time'] < 30) {
            $badges[] = '快速响应';
        }

        // 基于成交额
        if (isset($supplierData['total_sales']) && $supplierData['total_sales'] > 1000000) {
            $badges[] = '热销';
        }

        return $badges;
    }

    /**
     * 获取供应商排行榜数据
     */
    public function getSupplierRanking()
    {
        try {
            // 从缓存读取，提高性能
            $cacheKey = 'supplier_ranking_' . date('Ym');
            $ranking = Cache::get($cacheKey);

            if (!$ranking) {
                // 计算供应商排行榜（基于成交额、响应速度、信誉等）
                $monthStart = date('Y-m-01 00:00:00');
                $monthEnd = date('Y-m-t 23:59:59');

                $ranking = Db::name('seller')->alias('s')
                    ->field([
                        's.id',
                        's.name as supplier_name',
                        'COUNT(o.id) as transaction_count',
                        'COALESCE(SUM(o.order_price), 0) as total_revenue',
                        'COALESCE(AVG(CASE  WHEN TIMESTAMPDIFF(MINUTE, o.create_time, o.update_time) > 0 
                         THEN TIMESTAMPDIFF(MINUTE, o.create_time, o.update_time)  ELSE 30   END), 30) as avg_response_time',
                        'COALESCE(s.score, 0) as avg_rating'
                    ])
                    ->leftJoin('order o', "s.id = o.seller_id AND o.ctype = 1  AND o.create_time >= '{$monthStart}' 
        AND o.create_time <= '{$monthEnd}'")
                    ->where('s.status', 1)
                    ->group('s.id')
                    ->order('total_revenue DESC, avg_rating DESC')
                    ->limit(10)
                    ->select()->toArray();


                // 处理数据
                foreach ($ranking as &$item) {


                    // 计算信誉分数
                    $item['credibility'] = $this->calculateCredibilityScore($item);


                    // 确定徽章
                    $item['badges'] = $this->getSupplierBadges($item);

                    // 格式化数据
                    $item['total_revenue'] = $item['total_revenue'] ?? 0;
                    $item['avg_response_time'] = round($item['avg_response_time'] ?? 30);
                    $item['credibility'] = min(100, max(60, $item['credibility']));
                }
                // 缓存1小时
                Cache::set($cacheKey, $ranking, 3600);
            }

            return jsonReturn(1, 'success', $ranking);


        } catch (Exception $e) {
            // 返回模拟数据
            return $this->getMockSupplierRanking();
        }
    }

    /**
     * 计算信誉分数
     */
    private function calculateCredibilityScore($supplierData)
    {

        $score = 70; // 基础分

        // 基于成交额加分
        if ($supplierData['total_revenue'] > 1000000) $score += 20;
        elseif ($supplierData['total_revenue'] > 500000) $score += 15;
        elseif ($supplierData['total_revenue'] > 100000) $score += 10;

        // 基于响应速度加分
        if ($supplierData['avg_response_time'] < 15) $score += 15;
        elseif ($supplierData['avg_response_time'] < 30) $score += 10;
        elseif ($supplierData['avg_response_time'] < 60) $score += 5;

        // 基于评分加分
        if ($supplierData['avg_rating'] >= 4.8) $score += 15;
        elseif ($supplierData['avg_rating'] >= 4.5) $score += 10;
        elseif ($supplierData['avg_rating'] >= 4.0) $score += 5;

        return min(100, $score);
    }

    /**
     * 社区帖子列表
     */
    public function getCommunityPosts($param)
    {
        $page = $param['page'] ?? 1;
        $limit = $param['limit'] ?? 10;;

        try {
            $posts = Db::name('community_post')
                ->where('status', 1)
                ->order('is_top DESC, create_time DESC')
                ->page($page, $limit)
                ->select()->toArray();

            $total = Db::name('community_post')
                ->where('status', 1)
                ->count();

            // 获取回复数量
            foreach ($posts as &$post) {
                $post['reply_count'] = Db::name('community_reply')
                    ->where('post_id', $post['id'])
                    ->where('status', 1)
                    ->count();
                $post['nickname'] = Db::name('user')
                    ->where('id', $post['user_id'])
                    ->value('nickname');

            }


            return json([
                'code' => 1,
                'data' => [
                    'list' => $posts,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ],
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 发布社区帖子
     */
    public function createCommunityPost($param)
    {


        $userId = session('home_user_id') ?? 0;

        if (!$userId) {
            return json(['code' => 0, 'msg' => '请先登录']);
        }


        try {
            validate(SupplyValidate::class)->scene('community')->check($param);
        } catch (ValidateException $e) {

            //  return dataReturn(-1, $e->getError());
        }

        try {


            $tags = json_encode($param['tags']);
            $postId = Db::name('community_post')->insertGetId([
                'user_id' => $userId,
                'title' => $param['title'],
                'content' => $param['content'],
                'category' => $param['category'] ?? '',
                'tags' => $tags,
                'is_anonymous' => $param['is_anonymous'] ?? 0,
                'status' => 1,
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s')
            ]);

            return json([
                'code' => 1,
                'data' => ['post_id' => $postId],
                'msg' => '帖子发布成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '发布失败: ' . $e->getMessage()
            ]);
        }

    }

// 辅助方法

    public function getPostDetail($id)
    {
        if ($id <= 0) {
            return json(['code' => 0, 'msg' => '参数错误']);
        }

        try {
            // 获取帖子详情
            $post = Db::name('community_post')
                ->alias('p')
                ->field([
                    'p.*',
                    'u.nickname',
                    'u.avatar',
                ])
                ->leftJoin('user u', 'p.user_id = u.id')
                ->where('p.id', $id)
                ->where('p.status', 1)
                ->find();

            if (!$post) {
                return json(['code' => 0, 'msg' => '帖子不存在或已被删除']);
            }

            // 获取所有回复（包括无限级嵌套）
            $replies = Db::name('community_reply')
                ->alias('r')
                ->field([
                    'r.*',
                    'u.nickname',
                    'u.avatar',
                    'parent_u.nickname as parent_username',
                ])
                ->leftJoin('user u', 'r.user_id = u.id')
                ->leftJoin('user parent_u', 'r.user_id = parent_u.id')
                ->where('r.post_id', $id)
                ->where('r.status', 1)
                ->order('r.parent_id ASC, r.create_time ASC')
                ->select()->toArray();

            // 组织无限级回复结构
            $organizedReplies = $this->buildReplyTree($replies);

            // 处理标签
            if (!empty($post['tags'])) {
                $post['tags_array'] = explode(',', $post['tags']);
            } else {
                $post['tags_array'] = [];
            }

            // 处理内容
            $post['content_formatted'] = nl2br(htmlspecialchars($post['content']));

            // 增加浏览量
            Db::name('community_post')
                ->where('id', $id)
                ->inc('view_count')
                ->update();

            return json([
                'code' => 1,
                'data' => [
                    'post' => $post,
                    'replies' => $organizedReplies,
                    'reply_count' => count($replies)
                ],
                'msg' => '获取成功'
            ]);

        } catch (\Exception $e) {
            Log::error('获取帖子详情失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '获取失败，请稍后重试'
            ]);
        }
    }

    /**
     * 构建无限级回复树
     */
    private function buildReplyTree(array $replies, $parentId = 0, $depth = 0)
    {
        $tree = [];

        foreach ($replies as $reply) {
            // 跳过已被处理或深度过深的回复（防止无限递归）
            if ($depth > 10) { // 限制最大深度为10级
                continue;
            }

            if ($reply['parent_id'] == $parentId) {
                // 获取该回复的所有子回复（递归处理）
                $children = $this->buildReplyTree($replies, $reply['id'], $depth + 1);

                // 处理回复内容
                $reply['content_formatted'] = nl2br(htmlspecialchars($reply['content']));
                $reply['create_time_formatted'] = date('Y-m-d H:i', strtotime($reply['create_time']));
                $reply['depth'] = $depth; // 记录层级深度

                // 添加子回复
                $reply['children'] = $children;

                $tree[] = $reply;
            }
        }

        return $tree;
    }

    /**
     * 提交回复
     */
    public function submitReply($param)
    {


        // 验证参数
        if (empty($param['post_id']) || empty($param['content'])) {
            return json(['code' => 0, 'msg' => '参数不完整']);
        }

        try {
            $userId = session('home_user_id');
            if (!$userId) {
                return json(['code' => 0, 'msg' => '请先登录']);
            }

            // 检查帖子是否存在
            $post = Db::name('community_post')
                ->where('id', $param['post_id'])
                ->where('status', 1)
                ->find();

            if (!$post) {
                return json(['code' => 0, 'msg' => '帖子不存在或已被删除']);
            }

            // 验证内容长度
            $content = trim($param['content']);
            if (mb_strlen($content, 'UTF-8') < 5) {
                return json(['code' => 0, 'msg' => '回复内容至少5个字']);
            }
            if (mb_strlen($content, 'UTF-8') > 1000) {
                return json(['code' => 0, 'msg' => '回复内容不能超过1000字']);
            }

            Db::startTrans();

            try {
                // 插入回复
                $replyId = Db::name('community_reply')->insertGetId([
                    'post_id' => intval($param['post_id']),
                    'user_id' => $userId,
                    'content' => htmlspecialchars($content, ENT_QUOTES, 'UTF-8'),
                    'status' => 1,

                    'create_time' => date('Y-m-d H:i:s'),

                ]);

                // 更新帖子回复数
                Db::name('community_post')
                    ->where('id', $param['post_id'])
                    ->inc('reply_count')
                    ->update(['update_time' => date('Y-m-d H:i:s')]);

                // 获取回复者信息
                $replier = Db::name('user')
                    ->where('id', $userId)
                    ->field('nickname,   avatar')
                    ->find();

                // 通知帖主（如果不是自己回复自己）
                if ($post['user_id'] != $userId) {
//                    $this->sendReplyNotification(
//                        $post['user_id'],
//                        $replyId,
//                        $userId,
//                        $replier['username'] ?? '用户' . $userId,
//                        $post['title']
//                    );
                }

                Db::commit();

                return json([
                    'code' => 1,
                    'data' => [
                        'reply_id' => $replyId,
                        'reply_content' => $content,
                        'user_info' => [
                            'username' => $replier['nickname'] ?? '用户' . $userId,
                            'company_name' => $replier['company_name'] ?? '',
                            'avatar' => $replier['avatar'] ?? '/static/images/avatar.png'
                        ],
                        'create_time' => date('Y-m-d H:i:s')
                    ],
                    'msg' => '回复成功'
                ]);

            } catch (Exception $e) {
                Db::rollback();
                throw $e;
            }

        } catch (Exception $e) {

            return json([
                'code' => 0,
                'msg' => '回复失败，请稍后重试' . $e->getMessage()
            ]);
        }
    }

    /**
     * 回复回复（楼中楼回复）
     */
    public function replyToReply($param)
    {


        // 验证参数
        if (empty($param['parent_reply_id']) || empty($param['content'])) {
            return json(['code' => 0, 'msg' => '参数不完整']);
        }

        try {
            $userId = session('home_user_id');
            if (!$userId) {
                return json(['code' => 0, 'msg' => '请先登录']);
            }

            // 检查父级回复是否存在
            $parentReply = Db::name('community_reply')
                ->alias('r')
                ->field('r.*, p.user_id as post_user_id, p.title as post_title')
                ->leftJoin('community_post p', 'r.post_id = p.id')
                ->where('r.id', $param['parent_reply_id'])
                ->where('r.status', 1)
                ->find();

            if (!$parentReply) {
                return json(['code' => 0, 'msg' => '回复不存在或已被删除']);
            }

            // 检查回复深度（防止无限嵌套）
            $replyDepth = $this->calculateReplyDepth($parentReply['id']);
            if ($replyDepth >= 10) {
                return json(['code' => 0, 'msg' => '回复层级过深，无法继续回复']);
            }

            // 验证内容长度
            $content = trim($param['content']);
            if (mb_strlen($content, 'UTF-8') < 2) {
                return json(['code' => 0, 'msg' => '回复内容至少2个字']);
            }
            if (mb_strlen($content, 'UTF-8') > 500) {
                return json(['code' => 0, 'msg' => '回复内容不能超过500字']);
            }

            Db::startTrans();

            try {
                // 插入回复
                $replyId = Db::name('community_reply')->insertGetId([
                    'post_id' => $parentReply['post_id'],
                    'user_id' => $userId,
                    'parent_id' => intval($param['parent_reply_id']),
                    'content' => htmlspecialchars($content, ENT_QUOTES, 'UTF-8'),
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),

                ]);

                // 更新帖子回复数
                Db::name('community_post')
                    ->where('id', $parentReply['post_id'])
                    ->inc('reply_count')
                    ->update(['update_time' => date('Y-m-d H:i:s')]);

                // 获取回复者信息
                $replier = Db::name('user')
                    ->where('id', $userId)
                    ->field('nickname, avatar')
                    ->find();

                // 获取被回复者信息
                $repliedUser = Db::name('user')
                    ->where('id', $parentReply['user_id'])
                    ->field('nickname')
                    ->find();

                // 通知被回复的用户（如果不是自己回复自己）
                if ($parentReply['user_id'] != $userId) {
                    $this->sendReplyToReplyNotification(
                        $parentReply['user_id'],
                        $replyId,
                        $userId,
                        $replier['nickname'] ?? '用户' . $userId,
                        $repliedUser['nickname'] ?? '用户' . $parentReply['user_id'],
                        $content,
                        $parentReply['post_title']
                    );
                }

                // 通知帖子作者（如果帖子作者不是当前用户，且不是被回复的用户）
                if ($parentReply['post_user_id'] != $userId && $parentReply['post_user_id'] != $parentReply['user_id']) {
                    $this->sendPostAuthorNotification(
                        $parentReply['post_user_id'],
                        $replyId,
                        $userId,
                        $replier['nickname'] ?? '用户' . $userId,
                        $parentReply['post_title']
                    );
                }

                Db::commit();

                return json([
                    'code' => 1,
                    'data' => [
                        'reply_id' => $replyId,
                        'reply_content' => $content,
                        'parent_reply_id' => $param['parent_reply_id'],
                        'user_info' => [
                            'nickname' => $replier['nickname'] ?? '用户' . $userId,
                            'avatar' => $replier['avatar'] ?? '/static/images/avatar.png'
                        ],
                        'replied_user_info' => [
                            'nickname' => $repliedUser['nickname'] ?? '用户' . $parentReply['user_id']
                        ],
                        'create_time' => date('Y-m-d H:i:s'),
                        'depth' => $replyDepth + 1 // 回复的深度
                    ],
                    'msg' => '回复成功'
                ]);

            } catch (\Exception $e) {
                Db::rollback();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('回复回复失败: ' . $e->getMessage());
            return json([
                'code' => 0,
                'msg' => '回复失败，请稍后重试'
            ]);
        }
    }

    /**
     * 计算回复的深度
     */
    private function calculateReplyDepth($replyId, $maxDepth = 10)
    {
        $depth = 0;
        $currentId = $replyId;

        // 向上追溯父级回复，直到找到顶级回复或达到最大深度
        while ($depth < $maxDepth) {
            $reply = Db::name('community_reply')
                ->where('id', $currentId)
                ->field('parent_id')
                ->find();

            if (!$reply || $reply['parent_id'] == 0) {
                break;
            }

            $currentId = $reply['parent_id'];
            $depth++;
        }

        return $depth;
    }

    /**
     * 发送楼中楼回复通知
     */
    private function sendReplyToReplyNotification($targetUserId, $replyId, $replierId, $replierName, $repliedUserName, $content, $postTitle)
    {
        try {
            $contentPreview = mb_strlen($content) > 20
                ? mb_substr($content, 0, 20, 'UTF-8') . '...'
                : $content;

            $postTitlePreview = mb_strlen($postTitle) > 15
                ? mb_substr($postTitle, 0, 15, 'UTF-8') . '...'
                : $postTitle;

            Db::name('user_messages')->insert([
                'user_id' => $targetUserId,
                'title' => '有人回复了您的评论',
                'content' => "用户 {$replierName} 在帖子【{$postTitlePreview}】中回复了您：{$contentPreview}",
                'sender_id' => $replierId,
                'sender_name' => $replierName,
                'message_type' => 'reply',
                'priority' => 2,
                'extra_data' => json_encode([
                    'reply_id' => $replyId,
                    'replier_name' => $replierName,
                    'post_title' => $postTitle,
                    'is_reply_to_reply' => true
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('发送楼中楼回复通知失败: ' . $e->getMessage());
        }
    }

    /**
     * 发送给帖子作者的通知
     */
    private function sendPostAuthorNotification($postUserId, $replyId, $replierId, $replierName, $postTitle)
    {
        try {
            $postTitlePreview = mb_strlen($postTitle) > 15
                ? mb_substr($postTitle, 0, 15, 'UTF-8') . '...'
                : $postTitle;

            Db::name('user_messages')->insert([
                'user_id' => $postUserId,
                'title' => '您的帖子有新互动',
                'content' => "用户 {$replierName} 在您的帖子【{$postTitlePreview}】中进行了楼中楼回复",
                'sender_id' => $replierId,
                'sender_name' => $replierName,
                'message_type' => 'interaction',
                'priority' => 1,
                'extra_data' => json_encode([
                    'reply_id' => $replyId,
                    'replier_name' => $replierName,
                    'post_title' => $postTitle
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('发送帖子作者通知失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取通知消息
     */
    public function getNotifications()
    {
        $userId = session('home_user_id');


        if (!$userId) {
            return json(['code' => 0, 'data' => [], 'msg' => '请先登录']);
        }

        try {
            $notifications = Db::name('user_messages')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->order('created_at DESC')
                ->limit(20)
                ->select()->toArray();

            foreach ($notifications as $k => $v) {
                $notifications[$k]['unread'] = $v['is_read'] === 0 ? true : false;
            }


            // 标记为已读
//            Db::name('user_messages')
//                ->where('user_id', $userId)
//                ->where('is_read', 0)
//                ->update(['is_read' => 1, 'read_time' => date('Y-m-d H:i:s')]);

            return json([
                'code' => 1,
                'data' => $notifications,
                'msg' => '获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '获取失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * @param array $param
     * @param int $userId
     * @return array
     */
    public function saveData(array $param, int $userId)
    {


        if (empty($param['tel'])) {
            return dataReturn(-1, "手机号不能为空");
        }

        if ($userId <= 0) {
            if (empty($param['captcha']) || !Captcha::check($param['captcha'])) {
                return dataReturn(-2, "验证码错误");
            }
        }


        $supply = new Supply();


        $ip = request()->ip();
        $param['uid'] = $userId;
        $param['ip'] = $ip;
        //  $param['product'] = json_encode($temparray);
        $one = intval($param['cateid']);
        $two = intval($param['category_id']);
        $param['cate_id'] = $one;
        if (isset($param['imgs'])) {
            $param['pics'] = json_encode($param['imgs']);
        }


        if (isset($two) > 0) {
            $param['cid'] = json_encode([$one, $two]);
        } else {
            $param['cid'] = json_encode([$one]);
        }

        $user = new User();
        $uid = $userId > 0 ? $userId : session('home_user_id');
        $seller_id = $user->where(['id' => $uid])->value('seller_id');
        $param['seller_id'] = $seller_id;


        unset($param['category_id']);
        unset($param['captcha']);
        unset($param['file']);
        unset($param['imgs']);
        unset($param['cateid']);


        if (isset($param['id'])) {
            $param['status'] = 0;
            $res = $supply->updateById($param, $param['id']);

        } else {
            $param['creat_time'] = time();
            $param['up_time'] = time();
            $res = $supply->insert($param);


            // $goodsId = $res['data'];

        }

        return dataReturn(0, '添加成功');

    }

    /**
     * @param $param
     * @param $uid
     * @return array
     * @throws DbException
     */
    public function getList($param, $uid)
    {
        $limit = isset($param['limit']) ? $param['limit'] : 15;
        $cid = isset($param['cid']) ? $param['cid'] : 0;


        $supply = new Supply();

        if ($uid == 0) {
            $where = [];
            $where[] = ['status', '=', 1];
        } else {
            $where[] = ['uid', '=', $uid];
        }


        if (isset($param['cid']) > 0) {
            $where[] = ['cate_id', '=', $param['cid']];
        }


        $orderBy = 'id desc';
        $list = $supply->where($where)->order($orderBy)->paginate([
            'list_rows' => $limit,
            'query' => [
                'id' => @$param['id']
            ],
        ]);


        foreach ($list as $k => $v) {
            $list[$k]['name'] = mb_substr($v['name'], 0, 1, 'UTF-8');
            $list[$k]['pics'] = json_decode($v['pics'], true);
            $list[$k]['pic'] = @$v['pics'][0];
        }


        $count = count($list);
        $tsupply = $supply->field('id,pics,title,price')->where([
            ['ist', '=', 1],
            ['status', '=', 1]

        ])->limit(10)->select();

        foreach ($tsupply as $k => $v) {
            $tsupply[$k]['pics'] = json_decode($v['pics'], true);
            $tsupply[$k]['pic'] = @$v['pics'][0];
        }


        $goodsCate = new GoodsCate();

        $nsupply = [];
        $cinfo = [];

        //   if(  $cid > 0){

        $cinfo = $goodsCate->where([['id', '=', $cid]])->find();

        if ($cinfo) {
            $cinfo = $cinfo->toArray();
        } else {
            $cinfo['name'] = '全部';
        }

        $clist = $goodsCate->getAllList([
            ['pid', '=', $cid]
        ])['data'];


        $nsupply = $supply->field('id,title')->where([
            ['cate_id', '=', $cid],
            ['status', '=', 1]

        ])->limit(10)->select();


        //   }else{


        $alllist = $goodsCate->getAllList([
            'status' => 1,
        ], 'id,name,pid,amount,icon', 'amount desc')['data'];

        $cclist = $alllist->toArray();
        $clist = $this->buildCategoryTree($cclist, 0);
        //    }


        $websiteAdv = new WebsiteAdv();
        $gg1 = $websiteAdv->getAllList(['id' => 10], '*', 'id asc', 1)['data']->toArray()[0];
        $gg2 = $websiteAdv->getAllList(['id' => 11], '*', 'id asc', 1)['data']->toArray()[0];

        $withChildren = array();
        $withoutChildren = array();

        foreach ($clist as $category) {
            if (isset($category['children']) && is_array($category['children']) && !empty($category['children'])) {
                $withChildren[] = $category;
            } else {
                $withoutChildren[] = $category;
            }
        }
        $array = [];
        $array['id'] = 0;
        $array['name'] = '总类';
        $array['pid'] = 0;
        $array['icon'] = '/statics/home/default/image/product2.png';
        $array['children'] = $withoutChildren;


// 合并结果：有子类的分类在前，无子类的合并到最后一个元素
        $result = $withChildren;
        if (!empty($withoutChildren)) {
            $result[] = $array;
        }

        $lastElement = array_pop($result);
        array_unshift($result, $lastElement);


        //最新采购
        $plist = [];
        try {
            $purchase = new Purchase();
            $plist = $purchase->where(['status' => 1])->order('id desc')->limit(20)->select();
        } catch (\Throwable $e) {
            $plist = [];
        }

        foreach ($plist as $k => $v) {
            $remaining_time = strtotime($v['ctime']) - time();
            $days = floor($remaining_time / (60 * 60 * 24)); // 天数
            $hours = floor(($remaining_time % (60 * 60 * 24)) / (60 * 60)); // 小时数
            $minutes = floor(($remaining_time % (60 * 60)) / 60); // 分钟数
            $seconds = $remaining_time % 60; // 秒数
            if ($minutes > 0) {
                $plist[$k]['date'] = $minutes . '  分钟';
            }
            if ($hours > 0) {
                $plist[$k]['date'] = $hours . ' 小时';
            }
            if ($days > 0) {
                $plist[$k]['date'] = $days . '  天';
            }

            if ($v['product']) {

                $l = json_decode($v['product'], true);
                $nu = 0;
                foreach ($l as $ks => $vs) {

                    $nu += $vs['buynum'];

                }
                $plist[$k]['num'] = $nu;

            } else {
                $plist[$k]['num'] = '面议';
            }


        }


        return dataReturn(0, 'success', [
            'list' => $list,
            'plist' => $plist,
            'result' => $result,
            //  'cinfo' => $cinfo,
            //  'tsupply' => $tsupply,
            //  'nsupply' => $nsupply,
            'clist' => $clist,
            'pages' => $list->render(),
            'count' => $count,
            'gg1' => $gg1,
            'gg2' => $gg2,

        ]);
    }

    /**
     * @param $categories //分类数组
     * @param $parentId //父id
     * @return array
     *
     */

    private function buildCategoryTree($categories, $parentId)
    {
        $branch = [];

        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                $children = $this->buildCategoryTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }

    /**
     * @param $param
     * @param $uid
     * @return array
     */
    public function getInfo($param, $uid)
    {

        $supply = new Supply();
        $where[] = ['uid', '=', $uid];
        $where[] = ['id', '=', $param['id']];

        $info = $supply->findOne($where, '*');

        return $info['data'];

//        return dataReturn(0, 'success', [
//
//            'info' => $info,
//
//
//        ]);


    }

    public function getInfoOne($param)
    {

        $supply = new Supply();
        $goodsCateModel = new GoodsCate();
        $where[] = ['id', '=', $param['id']];
        $where[] = ['status', '=', 1];
        $info = $supply->findOne($where, '*')['data'];

        if (empty($info)) {
            abort(404, '信息不存在或已下架');
        }

        $info['pics'] = @json_decode($info['pics'], true);
        $info['pic'] = @$info['pics'][0];
        $uid = isset($info['uid']) ? $info['uid'] : 0;
        $seller_id = isset($info['seller_id']) ? $info['seller_id'] : 0;

        if (!$seller_id) {
            $seller_id = (new User())->where(['id' => $uid])->value('seller_id');
        }

        $sinfo = $seller_id ? (new Seller())->where(['id' => $seller_id])->find() : null;

        if (empty($sinfo)) {
            $sinfo = [];
        }
        $sinfo = array_merge([
            'name' => '',
            'type_id' => 1,
            'phone' => '',
            'address' => '',
            'desc' => '',
            'contacts' => '',
            'shop_logo' => '',
        ], (array)$sinfo);

        $sinfo['phone'] = isset($sinfo['phone']) ? substr($sinfo['phone'], 0, 3) . '*****' . substr($sinfo['phone'], -3) : '***';


        $goodsCateModel = new GoodsCate();


        //  $name = $goodsCateModel->findOne(['id' => $info['cate_id']], 'name')['data']->toArray();


        $info['tel'] = isset($info['tel']) ? substr($info['tel'], 0, 3) . '*****' . substr($info['tel'], -3) : '***';

        $infoname = $goodsCateModel->where(['id' => $info['cate_id']])->column('name');
        $info['catename'] = isset($infoname[0]) ? $infoname[0] : '';

        $lists = $supply->getAllList(['cate_id' => $info['cate_id']], '*', 'id desc', 10)['data'];

        foreach ($lists as $k => $v) {

            $lists[$k]['pics'] = json_decode($v['pics'], true);
            $lists[$k]['pic'] = @$v['pics'][0];
        }
        $cate = new GoodsCate();

        $slist = $supply->alias('s')
            ->field('ANY_VALUE(s.cate_id) as cate_id,c.id,c.name')
            ->join([$cate->getTable() => 'c'], 'c.id = s.cate_id')
            ->where(['s.status' => 1])->group('c.id')->select();
        $com = new CompanyLicense();
        $uinfo = $com->where(['user_id' => $uid])->find();

        if (isset($uinfo['phone'])) {


            $uinfo['phone'] = isset($uinfo['phone']) ? substr($uinfo['phone'], 0, 3) . '*****' . substr($uinfo['phone'], -3) : '***';
        }
        return dataReturn(0, 'success', [
            'slist' => $slist,
            'info' => $info,
            'lists' => $lists,
            'sinfo' => $sinfo,
            'uinfo' => $uinfo


        ]);


    }

    public function getCateList($param, $uid)
    {
        // 设置分页限制，默认15条
        $limit = isset($param['limit']) ? $param['limit'] : 16;
        // 获取分类ID参数，默认0
        $cid = isset($param['cid']) ? $param['cid'] : 0;
        // 获取上级分类ID参数，默认0
        $category_id = isset($param['category_id']) ? $param['category_id'] : 0;

        // 如果cid为'all'，重置为0表示全部
        if ($cid == 'all') {
            $cid = 0;
        }

        $supply = new Supply();

        // 构建查询条件
        // 如果没有用户ID，查询条件为空数组
        $where = $uid == 0 ? [] : [['uid', '=', $uid]];
        // 只查询状态为1（启用）的记录
        $where[] = ['status', '=', 1];

        /**
         * 分类筛选处理
         * 当cid>0时：
         * 1. 如果category_id=1（大类），则cate_id=1且cid字段是JSON数组包含当前cid值
         * 2. 否则正常按cate_id=cid查询
         */
        if ($cid > 0) {
            if ($category_id > 0) {
                // 大类特殊处理：cate_id固定为1，cid字段使用JSON搜索
                $js = json_encode([$category_id, $cid], JSON_NUMERIC_CHECK);
                $where[] = ['cid', '=', $js]; // JSON数组格式搜索
                $supply->whereRaw("JSON_CONTAINS(cid, '{$cid}')");
            } else {
                // 普通分类查询
                $where[] = ['cate_id', '=', $cid];
            }
        }

        // 设置排序规则（按ID倒序）
        $orderBy = 'id desc';

        // 执行分页查询
        $list = $supply->where($where)->order($orderBy)->paginate([
            'list_rows' => $limit,       // 每页数量
            'query' => [
                'id' => @$param['id']   // 保留原始查询参数
            ],
        ]);


        // 处理查询结果列表
        foreach ($list as $k => $v) {
            $list[$k]['name'] = mb_substr($v['name'], 0, 1, 'UTF-8'); // 名称只取第一个字
            $list[$k]['pics'] = json_decode($v['pics'], true);        // 解析图片JSON
            $list[$k]['pic'] = @$list[$k]['pics'][0];                 // 取第一张图片
        }
        $count = count($list); // 获取总数

        // 获取推荐商品（ist=1的精选商品）
        $tsupply = $supply->field('id,pics,title,price')->where([
            ['ist', '=', 1],    // 精选标识
            ['status', '=', 1]   // 启用状态
        ])->limit(10)->select();

        // 处理推荐商品的图片
        foreach ($tsupply as $k => $v) {
            $tsupply[$k]['pics'] = json_decode($v['pics'], true);
            $tsupply[$k]['pic'] = @$tsupply[$k]['pics'][0];
        }

        $goodsCate = new GoodsCate();
        $nsupply = []; // 初始化新品数组
        $cinfo = [];   // 初始化分类信息数组

        // 获取当前分类信息
        $cinfo = $goodsCate->where(['id' => $cid])->find();
        if ($cinfo) {
            $cinfo = $cinfo->toArray(); // 转换为数组
        } else {
            $cinfo['name'] = '全部'; // 默认分类名
        }

        // 如果cid为0（全部），设置pid为0
        if ($cid == 0) {
            $cinfo['pid'] = 0;
            $cinfo['id'] = 0;
        }

        // 判断当前分类是否有子分类
        $ct = $goodsCate->where(['pid' => $cid])->count();

        // 确定父级ID：如果有子分类用当前ID，否则用父级ID
        $ppid = $ct == 0 ? $cinfo['pid'] : $cinfo['id'];

        // 获取同级分类列表

        $clist = $goodsCate->getAllList([
            ['pid', '=', $ppid] // 按父级ID查询
        ],'*','sort asc')['data'];

        // 获取当前分类下的新品（限制10条）
        $nsupply = $supply->field('id,title')->where([
            ['cate_id', '=', $cid],
            ['status', '=', 1]
        ])->limit(10)->select();

        // 返回格式化结果
        return dataReturn(0, 'success', [
            'list' => $list,      // 主列表数据
            'cinfo' => $cinfo,    // 当前分类信息
            'tsupply' => $tsupply, // 推荐商品
            'nsupply' => $nsupply, // 新品推荐
            'clist' => $clist,     // 同级分类列表
            'pages' => $list->render(), // 分页HTML
            'count' => $count,    // 总数
        ]);
    }

    public function getCateView()
    {

        $supply = new Supply();
        $cate = new GoodsCate();
        $slist = $supply->alias('s')
            ->field('ANY_VALUE(s.cate_id) as cate_id,c.id,c.name')
            ->join([$cate->getTable() => 'c'], 'c.id = s.cate_id')
            ->where(['s.status' => 1])->group('c.id')->select();


        $usedCids = [];
        try {
            $usedCids = Db::name('purchase')
                ->field('DISTINCT JSON_EXTRACT(product, "$[*].cid") as cids')
                ->where(['status' => 1])
                ->select();
        } catch (\Throwable $e) {
            $usedCids = [];
        }


        $uniqueCids = [];

        foreach ($usedCids as $row) {
            $cids = json_decode($row['cids'], true);

            $uniqueCids = array_merge($uniqueCids, $cids);
        }
        $uniqueCids = array_unique($uniqueCids);


        $plist = Db::name('goods_cate')
            ->where('id', 'in', $uniqueCids)
            ->where('status', 1)
            ->select();


        return ['slist' => $slist, 'plist' => $plist];

    }

    public function byDel($p, $uid)
    {
        $supply = new Supply();
        return $supply->delByWhere(['uid' => $uid, 'id' => $p['id']]);

    }

    public function compareProducts($productIds)
    {


        if (count($productIds) < 2) {
            return json([
                'code' => 0,
                'msg' => '请至少选择2个产品进行对比'
            ]);
        }

        try {
            $products = Supply::whereIn('id', $productIds)
                ->where('status', 1)
                ->select();

            if (count($products) < 2) {
                return json([
                    'code' => 0,
                    'msg' => '找不到有效的产品'
                ]);
            }

            $comparisonData = [];
            $specifications = [];

            foreach ($products as $product) {
                $productData = $product->toArray();

                // 获取产品详细规格
                $specs = $this->getProductSpecifications($product->id);

                // 获取供应商信息
                //$supplier = User::find($product->uid);

                $seller = Seller::where('id', $product->seller_id)->find();

                // 获取风险评估数据
                $riskAssessment = $this->getSupplierRiskAssessment($product->uid);

                $comparisonData[] = [
                    'id' => $product->id,
                    'title' => $product->title,
                    'price' => $product->price,
                    'unit' => $product->unit,
                    'brand' => $product->brand,
                    'model' => $product->sku,
                    'specifications' => $specs,
                    'supplier' => [
                        'id' =>  $seller->id ?? 0,
                        'name' =>  $seller->name ?? ($seller->name ?? '未知'),
                        'level' => $seller->level ?? 'normal',
                        'location' => $product->province . $product->city
                    ],
                    'stock' => [
                        'quantity' => $product->num,
                        'status' => $product->num > 100 ? '充足' : ($product->num > 0 ? '紧张' : '缺货'),
                        'moq' => $product->minimum_order ?? 1
                    ],
                    'delivery' => [
                        'time' => $product->delivery_time ?? '3-5天',
                        'method' => $product->shipping_method ?? '快递'
                    ],
                    'sample' => [
                        'support' => $product->sample_support ?? 0,
                        'cost' => $product->sample_cost ?? '面议'
                    ],
                    'certifications' => '--',
                    'risk_assessment' => $riskAssessment,
                    'match_score' => $this->calculateMatchScore($product, input('post.requirements', []))
                ];
            }

            // 生成对比分析报告
            $analysis = $this->generateComparisonAnalysis($comparisonData);

            return json([
                'code' => 1,
                'data' => [
                    'products' => $comparisonData,
                    'analysis' => $analysis,
                    'summary' => $this->generateComparisonSummary($comparisonData)
                ],
                'msg' => '对比数据获取成功'
            ]);

        } catch (Exception $e) {
            return json([
                'code' => 0,
                'msg' => '对比失败: ' . $e->getMessage()
            ]);
        }

    }


    /**
     * 生成对比总结
     */
    private function generateComparisonSummary($products)
    {
        $count = count($products);
        $priceRange = $this->analyzePrices($products)['price_range'];

        return "共对比 {$count} 个产品，价格差异 {$priceRange}%。";
    }

    /**
     * 获取供应商风险评估
     */
    private function getSupplierRiskAssessment($supplierId)
    {
        $assessment = [
            'delivery' => $this->calculateDeliveryRate($supplierId),
            'quality' => $this->calculateQualityRate($supplierId),
            'price' => $this->calculatePriceStability($supplierId),
            'response' => $this->calculateResponseRate($supplierId)
        ];

        $overallRisk = $this->calculateOverallRisk($assessment);

        return [
            'indicators' => $assessment,
            'overall_risk' => $overallRisk,
            'risk_level' => $this->getRiskLevel($overallRisk),
            'recommendations' => $this->getRiskRecommendations($assessment)
        ];
    }

    /**
     * 计算交付率
     */
    private function calculateDeliveryRate($supplierId)
    {
        try {
            // 计算过去30天的交付成功率
            $startDate = date('Y-m-d', strtotime('-30 days'));

            $totalOrders = Db::name('order')
                ->where('seller_id', $supplierId)
                ->where('create_time', '>=', $startDate)
                ->whereIn('status', [3, 4]) // 已发货和已完成
                ->count();

            $completedOrders = Db::name('order')
                ->where('seller_id', $supplierId)
                ->where('create_time', '>=', $startDate)
                ->where('status', 4) // 已完成
                ->count();

            if ($totalOrders == 0) {
                return 95; // 默认交付率，如果没有订单记录
            }

            return round(($completedOrders / $totalOrders) * 100, 1);

        } catch (Exception $e) {
            Log::error('计算交付率失败: ' . $e->getMessage());
            return 90; // 默认值
        }
    }

    /**
     * 计算质量率
     */
    private function calculateQualityRate($supplierId)
    {
        try {
            // 获取退货/投诉率
            $complaints = Db::name('order_complaint')
                ->where('seller_id', $supplierId)
                ->where('create_time', '>=', date('Y-m-d', strtotime('-90 days')))
                ->count();

            $totalOrders = Db::name('order')
                ->where('seller_id', $supplierId)
                ->where('create_time', '>=', date('Y-m-d', strtotime('-90 days')))
                ->count();

            if ($totalOrders == 0) {
                return 98; // 默认质量率
            }

            $complaintRate = ($complaints / $totalOrders) * 100;
            return max(0, 100 - $complaintRate);

        } catch (Exception $e) {
            Log::error('计算质量率失败: ' . $e->getMessage());
            return 95; // 默认值
        }
    }

    /**
     * 计算价格稳定性
     */
    private function calculatePriceStability($supplierId)
    {
        try {
            // 获取最近3个月的价格波动情况
            $startDate = date('Y-m-d', strtotime('-3 months'));

            $prices = Db::name('supply')
                ->where('uid', $supplierId)
                ->where('up_time', '>=', $startDate)
                ->column('price');

            if (count($prices) < 2) {
                return 85; // 默认稳定性
            }

            // 计算价格波动率
            $average = array_sum($prices) / count($prices);
            $variance = 0;

            foreach ($prices as $price) {
                $variance += pow($price - $average, 2);
            }

            $stdDev = sqrt($variance / count($prices));
            $cv = ($average > 0) ? ($stdDev / $average) * 100 : 0;

            // 将波动率转换为稳定性分数
            if ($cv <= 5) return 100;
            if ($cv <= 10) return 90;
            if ($cv <= 15) return 80;
            if ($cv <= 20) return 70;
            return 60;

        } catch (Exception $e) {
            Log::error('计算价格稳定性失败: ' . $e->getMessage());
            return 80; // 默认值
        }
    }

    /**
     * 计算响应率
     */
    private function calculateResponseRate($supplierId)
    {
        try {
            // 获取询价响应情况
            $startDate = date('Y-m-d', strtotime('-30 days'));

            $totalQuotes = Db::name('quote_request')
                ->where('supplier_id', $supplierId)
                ->where('create_time', '>=', $startDate)
                ->count();

            $respondedQuotes = Db::name('quote_response')
                ->where('supplier_id', $supplierId)
                ->where('response_time', '>=', $startDate)
                ->count();

            if ($totalQuotes == 0) {
                return 90; // 默认响应率
            }

            return round(($respondedQuotes / $totalQuotes) * 100, 1);

        } catch (Exception $e) {
            Log::error('计算响应率失败: ' . $e->getMessage());
            return 85; // 默认值
        }
    }

    /**
     * 计算总体风险
     */
    private function calculateOverallRisk($assessment)
    {
        $weights = [
            'delivery' => 0.3,    // 交付率权重30%
            'quality' => 0.3,     // 质量率权重30%
            'price' => 0.2,       // 价格稳定性权重20%
            'response' => 0.2     // 响应率权重20%
        ];

        $overallScore = 0;
        foreach ($assessment as $key => $score) {
            $overallScore += $score * ($weights[$key] ?? 0.25);
        }

        return round($overallScore, 1);
    }

    /**
     * 获取风险等级
     */
    private function getRiskLevel($score)
    {
        if ($score >= 90) return '低风险';
        if ($score >= 80) return '中低风险';
        if ($score >= 70) return '中风险';
        if ($score >= 60) return '中高风险';
        return '高风险';
    }

    /**
     * 获取风险建议
     */
    private function getRiskRecommendations($assessment)
    {
        $recommendations = [];

        if ($assessment['delivery'] < 85) {
            $recommendations[] = '交付率较低，建议签订明确的交付条款';
        }

        if ($assessment['quality'] < 90) {
            $recommendations[] = '质量率有待提高，建议加强来料检验';
        }

        if ($assessment['price'] < 75) {
            $recommendations[] = '价格波动较大，建议锁定价格协议';
        }

        if ($assessment['response'] < 80) {
            $recommendations[] = '响应速度较慢，建议建立备用沟通渠道';
        }

        if (empty($recommendations)) {
            $recommendations[] = '供应商表现良好，建议保持合作关系';
        }

        return $recommendations;
    }



    /**
     * 获取产品规格
     */
    public function getProductSpecifications($productId)
    {
        // 从supply表中获取规格信息
        $product = Db::name('supply')
            ->where('id', $productId)
            ->field('sku as 型号, brand as 品牌,  chandi as 产地, miaoshu as 其他规格')
            ->find();

        if (!$product) {
            return $this->getDefaultSpecifications();
        }

        // 解析规格信息
        $specs = [];
        foreach ($product as $key => $value) {
            if (!empty($value)) {
                $specs[] = [
                    'name' => $this->getSpecName($key),
                    'value' => $value
                ];
            }
        }

        // 如果有额外的规格字段，可以解析JSON
        if (!empty($product['specifications'])) {
            $extraSpecs = json_decode($product['specifications'], true);
            if ($extraSpecs && is_array($extraSpecs)) {
                foreach ($extraSpecs as $name => $value) {
                    $specs[] = [
                        'name' => $name,
                        'value' => $value
                    ];
                }
            }
        }

        return !empty($specs) ? $specs : $this->getDefaultSpecifications();
    }

    private function getSpecName($key)
    {
        $map = [
            'sku' => '型号',
            'brand' => '品牌',
            'chandi' => '产地',
            'miaoshu' => '描述'

        ];

        return $map[$key] ?? $key;
    }

    private function getDefaultSpecifications()
    {
        return [
            ['name' => '品牌', 'value' => '待补充'],
            ['name' => '型号', 'value' => '待补充'],
            ['name' => '产地', 'value' => '待补充'],
            ['name' => '描述', 'value' => '--'],

        ];
    }



    /**
     * 计算匹配度分数
     */
    public function calculateMatchScore($product, $requirements = [])
    {
        $score = 70; // 基础分

        if (empty($requirements)) {
            return $score;
        }

        // 价格匹配
        if (!empty($requirements['budget']) && !empty($requirements['quantity'])) {
            $unitPrice = $product->price;
            $targetUnitPrice = $requirements['budget'] / $requirements['quantity'];

            if ($unitPrice > 0 && $targetUnitPrice > 0) {
                $priceDiff = abs($unitPrice - $targetUnitPrice) / $targetUnitPrice;
                if ($priceDiff <= 0.1) $score += 20;
                elseif ($priceDiff <= 0.2) $score += 10;
                elseif ($priceDiff <= 0.3) $score += 5;
            }
        }

        // 库存匹配
        if (!empty($requirements['quantity'])) {
            if ($product->num >= $requirements['quantity']) $score += 10;
            elseif ($product->num >= $requirements['quantity'] * 0.8) $score += 5;
        }

        // 供应商信誉加分
        $supplierScore = $this->getSupplierScore($product->uid);
        $score += $supplierScore * 0.2; // 信誉分占20%

        return min(100, $score);
    }

    /**
     * 获取供应商分数
     */
    private function getSupplierScore($supplierId)
    {
        $score = Db::name('supplier_score')
            ->where('supplier_id', $supplierId)
            ->value('total_score');

        return $score ?: 70;
    }

    //获取有内容的分类

    /**
     * 生成对比分析
     */
    public function generateComparisonAnalysis($products)
    {
        $analysis = [
            'price_analysis' => $this->analyzePrices($products),
            'spec_analysis' => $this->analyzeSpecifications($products),
            'supplier_analysis' => $this->analyzeSuppliers($products),
            'recommendations' => $this->generateRecommendations($products)
        ];

        return $analysis;
    }
    /**
     * 规格分析
     */
    private function analyzeSpecifications($products)
    {
        if (empty($products)) {
            return ['一致性' => 0, '差异点' => [], '建议' => '暂无规格数据'];
        }

        $allSpecs = [];
        $commonSpecs = [];
        $uniqueSpecs = [];

        // 收集所有规格
        foreach ($products as $index => $product) {
            $specs = $product['specifications'] ?? [];
            foreach ($specs as $spec) {
                $name = $spec['name'] ?? '';
                $value = $spec['value'] ?? '';
                if ($name) {
                    $allSpecs[$name][$index] = $value;
                }
            }
        }

        // 分析共同规格和差异点
        foreach ($allSpecs as $specName => $values) {
            $uniqueValues = array_unique($values);
            if (count($uniqueValues) === 1) {
                $commonSpecs[$specName] = reset($uniqueValues);
            } else {
                $uniqueSpecs[$specName] = $values;
            }
        }

        // 计算一致性比例
        $totalSpecs = count($allSpecs);
        $commonCount = count($commonSpecs);
        $consistency = $totalSpecs > 0 ? round(($commonCount / $totalSpecs) * 100, 1) : 0;

        // 识别关键差异
        $keyDifferences = [];
        $importantSpecs = ['品牌', '型号', '封装', '工作温度', '包装方式', '批次'];

        foreach ($importantSpecs as $spec) {
            if (isset($uniqueSpecs[$spec])) {
                $keyDifferences[$spec] = $uniqueSpecs[$spec];
            }
        }

        // 生成分析建议
        $suggestions = $this->generateSpecSuggestions($commonSpecs, $uniqueSpecs, $products);

        return [
            '一致性' => $consistency,
            '共同规格' => $commonSpecs,
            '差异规格' => $uniqueSpecs,
            '关键差异' => $keyDifferences,
            '建议' => $suggestions
        ];
    }

    /**
     * 生成规格建议
     */
    private function generateSpecSuggestions($commonSpecs, $uniqueSpecs, $products)
    {
        $suggestions = [];

        // 如果一致性高，建议批量采购
        if (count($commonSpecs) >= 3) {
            $suggestions[] = '产品规格高度一致，适合批量采购和统一管理';
        }

        // 检查关键差异
        $criticalSpecs = ['品牌', '封装', '工作温度'];
        foreach ($criticalSpecs as $spec) {
            if (isset($uniqueSpecs[$spec])) {
                $suggestions[] = "{$spec}存在差异，可能影响兼容性或性能";
            }
        }

        // 检查批次信息
        if (isset($uniqueSpecs['批次']) || isset($uniqueSpecs['生产日期'])) {
            $suggestions[] = '批次信息不统一，可能影响后续维护和追溯';
        }

        // 如果没有差异点
        if (empty($uniqueSpecs)) {
            $suggestions[] = '所有产品规格完全一致，可互换使用';
        }

        // 价格与规格的关系分析
        $priceAnalysis = $this->analyzePriceSpecRelation($products);
        if (!empty($priceAnalysis['suggestions'])) {
            $suggestions = array_merge($suggestions, $priceAnalysis['suggestions']);
        }

        return !empty($suggestions) ? $suggestions : ['请根据实际需求选择合适的规格'];
    }

    /**
     * 价格与规格的关系分析
     */
    private function analyzePriceSpecRelation($products)
    {
        if (count($products) < 2) {
            return ['suggestions' => []];
        }

        $priceSpecMap = [];
        foreach ($products as $product) {
            $price = is_numeric($product['price']) ? floatval($product['price']) : 0;
            $keySpecs = $this->extractKeySpecs($product['specifications'] ?? []);
            $priceSpecMap[] = [
                'price' => $price,
                'specs' => $keySpecs,
                'id' => $product['id'] ?? 0
            ];
        }

        $suggestions = [];

        // 按价格排序
        usort($priceSpecMap, function($a, $b) {
            return $a['price'] <=> $b['price'];
        });

        // 分析价格差异与规格的关系
        if (!empty($priceSpecMap)) {
            $lowest = $priceSpecMap[0];
            $highest = end($priceSpecMap);

            if ($lowest['price'] > 0 && $highest['price'] > 0) {
                $priceDiff = ($highest['price'] - $lowest['price']) / $lowest['price'] * 100;

                if ($priceDiff > 20) {
                    $specDiff = $this->compareSpecDifferences($lowest['specs'], $highest['specs']);
                    if (!empty($specDiff)) {
                        $suggestions[] = "价格差异" . round($priceDiff) . "%，主要规格差异：" . implode('、', $specDiff);
                    }
                }
            }
        }

        return ['suggestions' => $suggestions];
    }

    /**
     * 提取关键规格
     */
    private function extractKeySpecs($specs)
    {
        $keySpecs = [];
        $priority = ['品牌', '封装', '工作温度', '包装方式', '批次', '产地'];

        foreach ($specs as $spec) {
            $name = $spec['name'] ?? '';
            $value = $spec['value'] ?? '';
            if (in_array($name, $priority)) {
                $keySpecs[$name] = $value;
            }
        }

        return $keySpecs;
    }

    /**
     * 比较规格差异
     */
    private function compareSpecDifferences($specs1, $specs2)
    {
        $differences = [];

        foreach ($specs1 as $key => $value1) {
            if (isset($specs2[$key])) {
                $value2 = $specs2[$key];
                if ($value1 !== $value2) {
                    $differences[] = $key;
                }
            }
        }

        return $differences;
    }



    /**
     * 生成推荐
     */
    private function generateRecommendations($products)
    {
        if (empty($products)) {
            return '暂无推荐';
        }

        $priceAnalysis = $this->analyzePrices($products);
        $specAnalysis = $this->analyzeSpecifications($products);
        $supplierAnalysis = $this->analyzeSuppliers($products);

        $recommendations = [];

        // 价格推荐
        if ($priceAnalysis['best_value'] >= 0) {
            $bestProduct = $products[$priceAnalysis['best_value']];
            $recommendations[] = "价格最优：{$bestProduct['title']}，价格¥{$priceAnalysis['min_price']}";
        }

        // 规格一致性推荐
        if ($specAnalysis['一致性'] >= 80) {
            $recommendations[] = "规格一致性高（{$specAnalysis['一致性']}%），适合标准化采购";
        } elseif ($specAnalysis['一致性'] <= 50) {
            $recommendations[] = "规格差异较大，请确认技术兼容性";
        }

        // 供应商多样性推荐
        if ($supplierAnalysis['supplier_count'] > 1) {
            $recommendations[] = "来自{$supplierAnalysis['supplier_count']}个不同供应商，供应稳定性好";
        } else {
            $recommendations[] = "来自单一供应商，建议开发备用供应商";
        }

        // 风险推荐
        foreach ($products as $product) {
            $risk = $product['risk_assessment']['risk_level'] ?? '未知';
            if ($risk === '低风险') {
                $recommendations[] = "供应商{$product['supplier']['name']}风险评级为低风险，可靠性高";
            }
        }

        // 综合推荐
        if (!empty($recommendations)) {
            return implode('；', $recommendations);
        }

        return '请根据价格、规格和供应商情况综合评估';
    }
    /**
     * 价格分析（改进版）
     */
    private function analyzePrices($products)
    {
        $priceData = [];

        foreach ($products as $index => $product) {
            $price = $product['price'] ?? 0;
            $numericPrice = $this->parsePrice($price);

            $priceData[$index] = [
                'original' => $price,
                'numeric' => $numericPrice,
                'is_valid' => $numericPrice !== false && is_numeric($numericPrice)
            ];
        }

        // 过滤有效价格
        $validPrices = [];
        foreach ($priceData as $index => $data) {
            if ($data['is_valid']) {
                $validPrices[$index] = $data['numeric'];
            }
        }

        if (empty($validPrices)) {
            return $this->handleNoValidPrices($priceData);
        }

        $stats = $this->calculatePriceStatistics($validPrices);
        $analysis = $this->generatePriceAnalysis($stats, $priceData, $validPrices);

        return $analysis;
    }

    /**
     * 解析价格
     */
    private function parsePrice($price)
    {
        // 如果价格是数组，取第一个值
        if (is_array($price)) {
            $price = $price[0] ?? 0;
        }

        // 如果是对象，尝试转换为字符串
        if (is_object($price)) {
            $price = (string)$price;
        }

        // 处理字符串价格
        if (is_string($price)) {
            $price = trim($price);

            // 检查是否包含非数字关键字
            $nonNumericPatterns = [
                '/面议/i', '/议价/i', '/咨询/i', '/电询/i',
                '/negotiable/i', '/consult/i', '/call/i'
            ];

            foreach ($nonNumericPatterns as $pattern) {
                if (preg_match($pattern, $price)) {
                    return false;
                }
            }

            // 移除所有非数字字符（除了点和负号）
            $price = preg_replace('/[^\d.-]/', '', $price);

            // 如果为空或无效，返回false
            if ($price === '' || $price === '.') {
                return false;
            }
        }

        // 转换为浮点数
        $numericPrice = floatval($price);

        // 验证价格合理性
        if ($numericPrice < 0 || $numericPrice > 1000000000) { // 设置合理范围
            return false;
        }

        return $numericPrice;
    }

    /**
     * 计算价格统计
     */
    private function calculatePriceStatistics($prices)
    {
        $minPrice = min($prices);
        $maxPrice = max($prices);
        $avgPrice = array_sum($prices) / count($prices);

        // 安全计算价格范围
        $priceRange = 0;
        if ($minPrice > 0.01) { // 使用一个小的阈值避免浮点精度问题
            $range = $maxPrice - $minPrice;
            if ($range > 0) {
                $priceRange = ($range / $minPrice) * 100;

                // 限制最大范围
                if ($priceRange > 10000) {
                    $priceRange = 10000;
                }
            }
        } elseif ($maxPrice > 0) {
            // 如果最小价格接近0但最大价格大于0
            $priceRange = 100; // 表示价格差异很大
        }

        return [
            'min' => $minPrice,
            'max' => $maxPrice,
            'avg' => $avgPrice,
            'range_percent' => round($priceRange, 1),
            'count' => count($prices)
        ];
    }

    /**
     * 生成价格分析报告
     */
    private function generatePriceAnalysis($stats, $priceData, $validPrices)
    {
        $bestValueIndex = array_search($stats['min'], $validPrices);

        // 分析价格分布
        $priceDistribution = $this->analyzePriceDistribution($validPrices);

        // 确定价格区间
        $priceSegment = $this->determinePriceSegment($stats['avg']);

        return [
            'min_price' => $stats['min'],
            'max_price' => $stats['max'],
            'avg_price' => round($stats['avg'], 2),
            'price_range' => $stats['range_percent'],
            'best_value' => $bestValueIndex,
            'valid_count' => $stats['count'],
            'total_count' => count($priceData),
            'price_distribution' => $priceDistribution,
            'price_segment' => $priceSegment,
            'has_positive_price' => $stats['min'] > 0,
            'is_price_consistent' => $stats['range_percent'] < 20 // 价格差异小于20%为一致
        ];
    }

    /**
     * 分析价格分布
     */
    private function analyzePriceDistribution($prices)
    {
        if (empty($prices)) {
            return [];
        }

        $avg = array_sum($prices) / count($prices);
        $stdDev = $this->calculateStandardDeviation($prices, $avg);

        return [
            'average' => $avg,
            'standard_deviation' => $stdDev,
            'coefficient_variation' => $avg > 0 ? ($stdDev / $avg) * 100 : 0,
            'price_spread' => max($prices) - min($prices)
        ];
    }

    /**
     * 计算标准差
     */
    private function calculateStandardDeviation($numbers, $mean)
    {
        $variance = 0.0;
        foreach ($numbers as $number) {
            $variance += pow($number - $mean, 2);
        }

        return sqrt($variance / count($numbers));
    }

    /**
     * 确定价格区间
     */
    private function determinePriceSegment($avgPrice)
    {
        if ($avgPrice <= 0) return '未知';
        if ($avgPrice < 10) return '极低';
        if ($avgPrice < 100) return '低';
        if ($avgPrice < 1000) return '中等';
        if ($avgPrice < 10000) return '高';
        return '极高';
    }

    /**
     * 处理无有效价格的情况
     */
    private function handleNoValidPrices($priceData)
    {
        $priceTypes = [];
        foreach ($priceData as $data) {
            $original = $data['original'] ?? '';
            if (is_string($original)) {
                if (strpos($original, '面议') !== false) {
                    $priceTypes['negotiable'] = true;
                } elseif (strpos($original, '咨询') !== false) {
                    $priceTypes['consult'] = true;
                } else {
                    $priceTypes['other'] = true;
                }
            }
        }

        return [
            'min_price' => 0,
            'max_price' => 0,
            'avg_price' => 0,
            'price_range' => 0,
            'best_value' => -1,
            'valid_count' => 0,
            'total_count' => count($priceData),
            'price_types' => array_keys($priceTypes),
            'message' => '所有产品均为面议价格或价格无效'
        ];
    }

    /**
     * 供应商分析
     */
    private function analyzeSuppliers($products)
    {
        $suppliers = [];
        foreach ($products as $product) {
            $suppliers[] = [
                'id' => $product['supplier']['id'],
                'name' => $product['supplier']['name'],
                'level' => $product['supplier']['level'],
                'response_time' => $product['supplier']['response_time'] ?? '未知',
                'rating' => $product['supplier']['rating'] ?? 0
            ];
        }

        return [
            'supplier_count' => count(array_unique(array_column($suppliers, 'id'))),
            'highest_rated' => max(array_column($suppliers, 'rating')),
            'fastest_response' => min(array_column($suppliers, 'response_time', 'id'))
        ];
    }
}