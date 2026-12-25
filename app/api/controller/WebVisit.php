<?php
// +----------------------------------------------------------------------
// | 网站访问记录：前台每次页面访问上报一次，按「用户/IP + 日期」聚合次数
// +----------------------------------------------------------------------
namespace app\api\controller;

use think\facade\Db;

class WebVisit extends WebBase
{
    /**
     * record：前台客户端路由切换后上报一次页面访问；未登录按 IP 记为游客，按天累加次数
     * 参数：path 访问的页面路径（可空）
     */
    public function record()
    {
        // 访问路径：只留前 255 字符，避免超长 URL 撑爆字段
        $path = (string) input('post.path', '');
        // 截断到字段长度上限
        $path = mb_substr($path, 0, 255);
        // 访问者用户ID：WebBase 已从 JWT 解析，0 表示游客
        $uid = intval($this->uid);
        // 访问IP：与其它业务表一致走 request()->ip()
        $ip = (string) request()->ip();
        // 浏览器 UA：压缩连续空白后截断到 500 字符
        $ua = (string) request()->header('user-agent', '');
        // 压缩空白，避免 UA 里换行撑乱字段
        $ua = preg_replace('/\s+/', ' ', $ua);
        // 截断到字段长度上限
        $ua = mb_substr((string) $ua, 0, 500);
        // 当天日期，作为按天聚合的维度
        $today = date('Y-m-d');
        // 当前时间字符串
        $now = date('Y-m-d H:i:s');

        try {
            // 查同一访问者当天是否已有记录：登录用户按 user_id+ip，游客 user_id=0 按 ip
            $row = Db::name('site_visit')
                ->where('user_id', $uid)
                ->where('ip', $ip)
                ->where('date', $today)
                ->field('id')
                ->find();
            // 已有记录就累加次数并更新最近访问页面/时间
            if ($row) {
                // 用 SQL 表达式自增，避免并发请求覆盖计数
                Db::name('site_visit')->where('id', $row['id'])->update([
                    // 访问次数加一
                    'count' => Db::raw('`count` + 1'),
                    // 最近访问的页面
                    'path' => $path,
                    // 最近浏览器标识
                    'user_agent' => $ua,
                    // 最近访问时间
                    'update_time' => $now,
                ]);
            } else {
                // 当天首次访问：插入一条新记录，count 记 1
                Db::name('site_visit')->insert([
                    'user_id' => $uid,
                    'ip' => $ip,
                    'date' => $today,
                    'path' => $path,
                    'user_agent' => $ua,
                    'count' => 1,
                    'create_time' => $now,
                    'update_time' => $now,
                ]);
            }
        } catch (\Throwable $e) {
            // 并发下唯一键冲突（两个请求同时首次插入）时退回累加，避免影响前台
            try {
                // 按唯一键更新次数与最近访问信息
                Db::name('site_visit')
                    ->where('user_id', $uid)
                    ->where('ip', $ip)
                    ->where('date', $today)
                    ->update([
                        // 次数加一
                        'count' => Db::raw('`count` + 1'),
                        // 最近访问的页面
                        'path' => $path,
                        // 最近访问时间
                        'update_time' => $now,
                    ]);
            } catch (\Throwable $e2) {
                // 记录失败不影响前台页面，直接忽略
            }
        }

        // 返回成功，前台无需等待结果
        return json(dataReturn(0, 'success'));
    }
}
