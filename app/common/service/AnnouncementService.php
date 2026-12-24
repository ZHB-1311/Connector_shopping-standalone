<?php
// +----------------------------------------------------------------------
// | 商城公告：前台展示 + 后台管理共用业务层
// +----------------------------------------------------------------------

namespace app\common\service;

use think\facade\Db;
use think\facade\Log;

class AnnouncementService
{
    /** 前台默认每页条数 */
    public const PAGE_SIZE = 10;
    /** 分页技术上限 */
    public const MAX_PAGE_SIZE = 50;
    /** 正文单次技术上限（10MB，非业务字符限制） */
    public const MAX_CONTENT_BYTES = 10485760;

    /* ============================ 前台 ============================ */

    /**
     * 公告列表：置顶优先，其余按发布时间倒序，同时间按 ID 倒序
     */
    public static function publicList(array $param = []): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $pageSize = intval($param['pageSize'] ?? ($param['page_size'] ?? self::PAGE_SIZE));
        if ($pageSize <= 0) {
            $pageSize = self::PAGE_SIZE;
        }
        if ($pageSize > self::MAX_PAGE_SIZE) {
            $pageSize = self::MAX_PAGE_SIZE;
        }

        try {
            $total = (int) Db::name('announcement')->count();
            $rows = Db::name('announcement')
                ->order('is_top', 'desc')
                ->order('create_time', 'desc')
                ->order('id', 'desc')
                ->page($page, $pageSize)
                ->fieldRaw('id,title,is_top,create_time,LEFT(content, 600) AS excerpt')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            return self::fail('公告加载失败，请稍后重试', $e);
        }

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => intval($row['id']),
                'title' => (string) $row['title'],
                'is_top' => intval($row['is_top']),
                'create_time' => (string) $row['create_time'],
                'summary' => self::excerpt($row['excerpt'] ?? ''),
            ];
        }

        return dataReturn(0, 'success', [
            'list' => $list,
            'page' => $page,
            'page_size' => $pageSize,
            'total' => $total,
            'total_pages' => $pageSize > 0 ? (int) ceil($total / $pageSize) : 0,
        ]);
    }

    /**
     * 公告详情
     */
    public static function publicDetail(int $id): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }

        try {
            $row = Db::name('announcement')
                ->where('id', $id)
                ->field('id,title,content,is_top,create_time')
                ->find();
        } catch (\Throwable $e) {
            return self::fail('公告加载失败，请稍后重试', $e);
        }

        if (!$row) {
            return dataReturn(-1, '公告不存在或已删除');
        }

        return dataReturn(0, 'success', [
            'id' => intval($row['id']),
            'title' => (string) $row['title'],
            // 读取时再清洗一次：防止历史/直写库内容绕过保存时的过滤（公告正文不展示图片）
            'content' => HtmlSanitizer::clean((string) $row['content']),
            'is_top' => intval($row['is_top']),
            'create_time' => (string) $row['create_time'],
        ]);
    }

    /* ============================ 后台 ============================ */

    /**
     * 后台列表（带标题搜索）
     */
    public static function adminList(array $param = []): array
    {
        $page = max(1, intval($param['page'] ?? 1));
        $limit = intval($param['limit'] ?? self::PAGE_SIZE);
        if ($limit <= 0) {
            $limit = self::PAGE_SIZE;
        }
        if ($limit > 100) {
            $limit = 100;
        }
        $keyword = trim((string) ($param['keyword'] ?? $param['title'] ?? ''));

        $query = function () use ($keyword) {
            $q = Db::name('announcement');
            if ($keyword !== '') {
                $q->whereLike('title', '%' . $keyword . '%');
            }

            return $q;
        };

        try {
            $total = (int) $query()->count();
            $rows = $query()
                ->order('is_top', 'desc')
                ->order('create_time', 'desc')
                ->order('id', 'desc')
                ->page($page, $limit)
                ->field('id,title,is_top,create_time,update_time')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            return self::fail('公告列表加载失败', $e);
        }

        foreach ($rows as $k => $row) {
            $rows[$k]['id'] = intval($row['id']);
            $rows[$k]['is_top'] = intval($row['is_top']);
        }

        return dataReturn(0, 'success', [
            'list' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => $limit > 0 ? (int) ceil($total / $limit) : 1,
        ]);
    }

    /**
     * 后台读取单条（编辑回填）
     */
    public static function adminDetail(int $id): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }

        try {
            $row = Db::name('announcement')
                ->where('id', $id)
                ->field('id,title,content,is_top,create_time,update_time')
                ->find();
        } catch (\Throwable $e) {
            return self::fail('公告加载失败，请稍后重试', $e);
        }
        if (!$row) {
            return dataReturn(-1, '公告不存在或已删除');
        }
        $row['id'] = intval($row['id']);
        $row['is_top'] = intval($row['is_top']);
        $row['content'] = HtmlSanitizer::clean((string) $row['content']);

        return dataReturn(0, 'success', $row);
    }

    /**
     * 新增并立即发布
     */
    public static function create(array $param): array
    {
        $title = self::normalizeTitle($param['title'] ?? '');
        if ($title === '') {
            return dataReturn(-1, '公告标题不能为空');
        }
        $content = self::normalizeContent($param['content'] ?? '');
        if ($content === false) {
            return dataReturn(-1, '正文内容过大，请精简后再提交');
        }

        $now = now();
        try {
            $id = Db::name('announcement')->insertGetId([
                'title' => $title,
                'content' => $content,
                'is_top' => 0,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        } catch (\Throwable $e) {
            return self::fail('公告发布失败，请稍后重试', $e);
        }

        return dataReturn(0, '发布成功', ['id' => intval($id)]);
    }

    /**
     * 修改公告：保留首次发布时间，只更新 update_time
     */
    public static function update(int $id, array $param): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }
        $title = self::normalizeTitle($param['title'] ?? '');
        if ($title === '') {
            return dataReturn(-1, '公告标题不能为空');
        }
        $content = self::normalizeContent($param['content'] ?? '');
        if ($content === false) {
            return dataReturn(-1, '正文内容过大，请精简后再提交');
        }

        try {
            $exists = Db::name('announcement')->where('id', $id)->value('id');
            if (!$exists) {
                return dataReturn(-1, '公告不存在或已删除');
            }
            Db::name('announcement')->where('id', $id)->update([
                'title' => $title,
                'content' => $content,
                'update_time' => now(),
            ]);
        } catch (\Throwable $e) {
            return self::fail('公告保存失败，请稍后重试', $e);
        }

        return dataReturn(0, '保存成功');
    }

    /**
     * 物理删除
     */
    public static function delete(int $id): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }

        try {
            $affected = Db::name('announcement')->where('id', $id)->delete();
        } catch (\Throwable $e) {
            return self::fail('公告删除失败，请稍后重试', $e);
        }
        if ($affected <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }

        return dataReturn(0, '删除成功');
    }

    /**
     * 置顶 / 取消置顶
     */
    public static function setTop(int $id, int $isTop): array
    {
        if ($id <= 0) {
            return dataReturn(-1, '公告不存在或已删除');
        }
        $isTop = $isTop === 1 ? 1 : 0;

        try {
            $affected = Db::name('announcement')->where('id', $id)->update([
                'is_top' => $isTop,
                'update_time' => now(),
            ]);
        } catch (\Throwable $e) {
            return self::fail('操作失败，请稍后重试', $e);
        }
        if ($affected <= 0) {
            return dataReturn(-1, '公告不存在或状态未变化');
        }

        return dataReturn(0, $isTop === 1 ? '已置顶' : '已取消置顶');
    }

    /* ============================ 工具 ============================ */

    private static function normalizeTitle($title): string
    {
        $title = is_string($title) ? trim($title) : '';
        if ($title === '') {
            return '';
        }
        // 标题为纯文本：折叠换行与连续空白，避免列表撑破
        return preg_replace('/\s+/u', ' ', $title) ?? $title;
    }

    /**
     * @return string|false 清洗后的 HTML；超技术上限返回 false
     */
    private static function normalizeContent($content)
    {
        $content = is_string($content) ? $content : '';
        if (strlen($content) > self::MAX_CONTENT_BYTES) {
            return false;
        }

        return HtmlSanitizer::clean($content);
    }

    /**
     * 列表摘要：富文本 → 纯文本，最多 80 字
     */
    private static function excerpt($html): string
    {
        $text = strip_tags((string) $html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        return mb_strlen($text, 'UTF-8') > 80 ? mb_substr($text, 0, 80, 'UTF-8') . '…' : $text;
    }

    private static function fail(string $msg, \Throwable $e = null): array
    {
        if ($e) {
            Log::record('[announcement] ' . $e->getMessage(), 'error');
        }

        return dataReturn(-1, $msg);
    }
}
