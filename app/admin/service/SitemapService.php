<?php

namespace app\admin\service;

use app\common\model\system\SystemSitemap;
use app\common\model\system\Article;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\Goods;
use think\facade\Db;
use think\facade\Request;

class SitemapService
{
    protected $model;

    public function __construct()
    {
        $this->model = new SystemSitemap();
    }

    /**
     * 获取站点地图列表
     * @param array $params
     * @return array
     */
    public function getList(array $params): array
    {
        try {
            $page = $params['page'] ?? 1;
            $limit = $params['limit'] ?? 15;

            $where = [];

            // 搜索条件
            if (!empty($params['site_name'])) {
                $where[] = ['site_name', 'like', '%' . $params['site_name'] . '%'];
            }

            if (!empty($params['status'])) {
                $where[] = ['status', '=', $params['status']];
            }

            // 查询数据
            $count = $this->model->where($where)->count();
            $list = $this->model->where($where)
                ->page($page)
                ->limit($limit)
                ->order('id', 'desc')
                ->select();

            // 格式化数据
            $data = [];
            foreach ($list as $item) {
                $urlCount = $this->getUrlCount($item->include_pages, $item->recent_days);

                $data[] = [
                    'id' => $item->id,
                    'site_name' => $item->site_name,
                    'site_url' => $item->site_url,
                    'sitemap_type' => $item->sitemap_type,
                    'change_freq' => $item->change_freq,
                    'priority' => $item->priority,
                    'include_pages' => $item->include_pages,
                    'recent_days' => $item->recent_days,
                    'url_count' => $urlCount,
                    'file_size' => $item->file_size ? $this->formatFileSize($item->file_size) : '0B',
                    'status' => $item->status,
                    'remark' => $item->remark,
                    'last_generate_time' => $item->last_generate_time,
                    'create_time' => $item->create_time
                ];
            }

            return [
                'code' => 0,
                'msg' => 'success',
                'count' => $count,
                'data' => $data
            ];
        } catch (\Exception $e) {
            return [
                'code' => 1,
                'msg' => '获取列表失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 添加站点地图
     * @param array $data
     * @return array
     */
    public function addSiteMap(array $data): array
    {
        try {
            // 验证数据
            if (empty($data['site_name'])) {
                return ['code' => 1, 'msg' => '站点名称不能为空'];
            }

            if (empty($data['site_url'])) {
                return ['code' => 1, 'msg' => '站点地址不能为空'];
            }

            // 检查站点URL格式
            $siteUrl = $data['site_url'];
            if (!preg_match('/^(https?:\/\/)/', $siteUrl)) {
                $siteUrl = 'https://' . $siteUrl;
                $data['site_url'] = $siteUrl;
            }

            // 检查站点是否已存在
            $exist = $this->model->where('site_url', $siteUrl)->find();
            if ($exist) {
                return ['code' => 1, 'msg' => '该站点已存在'];
            }

            // 设置默认值
            $data['sitemap_type'] = 1; // 百度主要支持标准地图
            $data['change_freq'] = $data['change_freq'] ?? 'daily';
            $data['priority'] = $data['priority'] ?? 0.8;
            $data['include_pages'] = is_array($data['include_pages']) ? implode(',', $data['include_pages']) : $data['include_pages'];
            $data['recent_days'] = $data['recent_days'] ?? 30;
            $data['status'] = $data['status'] ?? 2; // 默认未生成
            $data['create_time'] = date('Y-m-d H:i:s');

            // 保存数据
            $result = $this->model->save($data);

            if ($result) {
                return ['code' => 0, 'msg' => '添加成功', 'data' => ['id' => $this->model->id]];
            } else {
                return ['code' => 1, 'msg' => '添加失败'];
            }
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '添加失败: ' . $e->getMessage()];
        }
    }

    /**
     * 编辑站点地图
     * @param array $data
     * @return array
     */
    public function editSiteMap(array $data): array
    {
        try {
            if (empty($data['id'])) {
                return ['code' => 1, 'msg' => 'ID不能为空'];
            }

            $id = $data['id'];
            unset($data['id']);

            // 检查记录是否存在
            $sitemap = $this->model->find($id);
            if (!$sitemap) {
                return ['code' => 1, 'msg' => '记录不存在'];
            }

            // 检查站点URL格式
            if (!empty($data['site_url'])) {
                $siteUrl = $data['site_url'];
                if (!preg_match('/^(https?:\/\/)/', $siteUrl)) {
                    $siteUrl = 'https://' . $siteUrl;
                    $data['site_url'] = $siteUrl;
                }

                // 检查站点是否已存在（排除自己）
                $exist = $this->model->where('site_url', $siteUrl)
                    ->where('id', '<>', $id)
                    ->find();
                if ($exist) {
                    return ['code' => 1, 'msg' => '该站点已存在'];
                }
            }

            // 处理包含页面
            if (isset($data['include_pages']) && is_array($data['include_pages'])) {
                $data['include_pages'] = implode(',', $data['include_pages']);
            }

            // 如果是已生成状态，修改后重置为未生成
            if ($sitemap->status == 1) {
                $data['status'] = 2;
                $data['file_size'] = 0;
            }

            // 更新数据
            $result = $this->model->where('id', $id)->update($data);

            if ($result !== false) {
                return ['code' => 0, 'msg' => '编辑成功'];
            } else {
                return ['code' => 1, 'msg' => '编辑失败'];
            }
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '编辑失败: ' . $e->getMessage()];
        }
    }

    /**
     * 删除站点地图
     * @param array $data
     * @return array
     */
    public function del(array $data): array
    {
        try {
            if (empty($data['id'])) {
                return ['code' => 1, 'msg' => 'ID不能为空'];
            }

            $id = $data['id'];

            // 检查记录是否存在
            $sitemap = $this->model->find($id);
            if (!$sitemap) {
                return ['code' => 1, 'msg' => '记录不存在'];
            }

            // 删除生成的XML文件
            $this->deleteSitemapFile($sitemap);

            // 删除数据库记录
            $result = $this->model->where('id', $id)->delete();

            if ($result) {
                return ['code' => 0, 'msg' => '删除成功'];
            } else {
                return ['code' => 1, 'msg' => '删除失败'];
            }
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '删除失败: ' . $e->getMessage()];
        }
    }

    /**
     * 预览站点地图XML
     * @param array $data
     * @return array
     */
    public function preview(array $data): array
    {
        try {
            if (empty($data['id'])) {
                return ['code' => 1, 'msg' => 'ID不能为空'];
            }

            $id = $data['id'];
            $sitemap = $this->model->find($id);

            if (!$sitemap) {
                return ['code' => 1, 'msg' => '记录不存在'];
            }

            // 生成XML内容
            $xmlContent = $this->generateSitemapXml($sitemap);

            return [
                'code' => 0,
                'msg' => 'success',
                'data' => [
                    'xml_content' => $xmlContent,
                    'url_count' => $this->getUrlCount($sitemap->include_pages, $sitemap->recent_days)
                ]
            ];
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '预览失败: ' . $e->getMessage()];
        }
    }

    /**
     * 生成站点地图（针对百度优化）
     * @param array $data
     * @return array
     */
    public function generate(array $data): array
    {
        try {
            if (empty($data['id'])) {
                return ['code' => 1, 'msg' => 'ID不能为空'];
            }

            $id = $data['id'];
            $sitemap = $this->model->find($id);

            if (!$sitemap) {
                return ['code' => 1, 'msg' => '记录不存在'];
            }

            // 生成XML内容
            $xmlContent = $this->generateSitemapXml($sitemap);

            // 验证XML格式
            if (!$this->validateXml($xmlContent)) {
                return ['code' => 1, 'msg' => '生成的XML格式不正确'];
            }

            // 保存到文件
            $savePath = $this->getSitemapSavePath($sitemap);
            $result = file_put_contents($savePath, $xmlContent);

            if ($result === false) {
                return ['code' => 1, 'msg' => '文件保存失败'];
            }

            // 同时生成robots.txt文件引用（可选）
            $this->updateRobotsTxt($sitemap);

            // 更新数据库记录
            $updateData = [
                'file_size' => filesize($savePath),
                'last_generate_time' => date('Y-m-d H:i:s'),
                'status' => 1
            ];

            $this->model->where('id', $id)->update($updateData);

            return [
                'code' => 0,
                'msg' => '生成成功',
                'data' => [
                    'file_size' => $this->formatFileSize($updateData['file_size']),
                    'last_generate_time' => $updateData['last_generate_time'],
                    'file_url' => $this->getSitemapUrl($sitemap)
                ]
            ];
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '生成失败: ' . $e->getMessage()];
        }
    }

    /**
     * 下载站点地图文件
     * @param array $data
     * @return void
     */
    public function download(array $data)
    {
        try {
            if (empty($data['id'])) {
                return json(['code' => 1, 'msg' => 'ID不能为空']);
            }

            $id = $data['id'];
            $sitemap = $this->model->find($id);

            if (!$sitemap) {
                return json(['code' => 1, 'msg' => '记录不存在']);
            }

            $filePath = $this->getSitemapSavePath($sitemap);

            if (!file_exists($filePath)) {
                return json(['code' => 1, 'msg' => '文件不存在，请先生成站点地图']);
            }

            // 设置下载头信息
            header('Content-Type: application/xml');
            header('Content-Disposition: attachment; filename="' . $this->getSitemapFilename($sitemap) . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');

            readfile($filePath);
            exit;
        } catch (\Exception $e) {
            return json(['code' => 1, 'msg' => '下载失败: ' . $e->getMessage()]);
        }
    }

    /**
     * 批量生成站点地图
     * @param array $data
     * @return array
     */
    public function batchGenerate(array $data): array
    {
        try {
            if (empty($data['ids']) || !is_array($data['ids'])) {
                return ['code' => 1, 'msg' => '请选择要生成的站点'];
            }

            $successCount = 0;
            $failCount = 0;
            $failMsgs = [];

            foreach ($data['ids'] as $id) {
                $result = $this->generate(['id' => $id]);
                if ($result['code'] == 0) {
                    $successCount++;
                } else {
                    $failCount++;
                    $failMsgs[] = "ID {$id}: " . $result['msg'];
                }
            }

            $msg = "批量生成完成，成功: {$successCount}个，失败: {$failCount}个";
            if (!empty($failMsgs)) {
                $msg .= "<br>失败详情：" . implode('; ', $failMsgs);
            }

            return [
                'code' => 0,
                'msg' => $msg,
                'data' => [
                    'success' => $successCount,
                    'fail' => $failCount
                ]
            ];
        } catch (\Exception $e) {
            return ['code' => 1, 'msg' => '批量生成失败: ' . $e->getMessage()];
        }
    }

    /**
     * 批量下载站点地图
     * @param array $data
     * @return void
     */
    public function batchDownload(array $data)
    {
        try {
            if (empty($data['ids']) || !is_array($data['ids'])) {
                return json(['code' => 1, 'msg' => '请选择要下载的站点']);
            }

            // 创建临时目录
            $tempDir = runtime_path() . 'temp/sitemaps/' . date('YmdHis') . '/';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            $zip = new \ZipArchive();
            $zipFile = $tempDir . 'sitemaps.zip';

            if ($zip->open($zipFile, \ZipArchive::CREATE) !== true) {
                return json(['code' => 1, 'msg' => '创建压缩包失败']);
            }

            $addedFiles = 0;

            foreach ($data['ids'] as $id) {
                $sitemap = $this->model->find($id);
                if (!$sitemap || $sitemap->status != 1) {
                    continue;
                }

                $filePath = $this->getSitemapSavePath($sitemap);
                if (file_exists($filePath)) {
                    $filename = $this->getSitemapFilename($sitemap);
                    $zip->addFile($filePath, $filename);
                    $addedFiles++;
                }
            }

            $zip->close();

            if ($addedFiles === 0) {
                return json(['code' => 1, 'msg' => '没有可下载的文件']);
            }

            // 下载压缩包
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="sitemaps_' . date('YmdHis') . '.zip"');
            header('Content-Length: ' . filesize($zipFile));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');

            readfile($zipFile);

            // 清理临时文件
            unlink($zipFile);
            @rmdir($tempDir);

            exit;
        } catch (\Exception $e) {
            return json(['code' => 1, 'msg' => '批量下载失败: ' . $e->getMessage()]);
        }
    }

    /**
     * 生成针对百度优化的站点地图XML
     * @param object $sitemap
     * @return string
     */
    private function generateSitemapXml($sitemap): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        // 获取URL列表
        $urls = $this->getBaiduUrls($sitemap);

        foreach ($urls as $url) {
            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($url['loc'], ENT_QUOTES, 'UTF-8') . '</loc>' . PHP_EOL;
            $xml .= '    <lastmod>' . $url['lastmod'] . '</lastmod>' . PHP_EOL;
            $xml .= '    <changefreq>' . $url['changefreq'] . '</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $url['priority'] . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        $xml .= '</urlset>';

        return $xml;
    }

    /**
     * 获取百度SEO优化的URL列表
     * @param object $sitemap
     * @return array
     */
    private function getBaiduUrls($sitemap): array
    {
        $urls = [];
        $siteUrl = rtrim($sitemap->site_url, '/');
        $includePages = explode(',', $sitemap->include_pages);


        $recentDays = $sitemap->recent_days;

        // 首页 - 最高优先级
        if (in_array('home', $includePages)) {
            $urls[] = [
                'loc' => $siteUrl . '/',
                'lastmod' => date('Y-m-d'),
                'changefreq' => 'daily',
                'priority' => '1.0'
            ];
        }

        // 栏目页
        if (in_array('分类页', $includePages)) {
            $categories = GoodsCate::where('status', 1)
                ->field('id,   name, update_time')
                ->order('sort desc, id desc')
                ->select();

            foreach ($categories as $category) {
                $url = $siteUrl . '/cate/'.$category->id ;
                $urls[] = [
                    'loc' => $url,
                    'lastmod' =>  $category->update_time ,
                    'changefreq' => 'daily',
                    'priority' => '0.8'
                ];
            }
        }

        // 文章页 - 百度特别关注的内容页
        if (in_array('文章页', $includePages)) {
            $timeCondition = date('Y-m-d H:i:s', strtotime("-{$recentDays} days"));

            $articles = Article::where('status', 0)

                ->field('id, title , create_time, update_time')
                ->order('id desc')
                ->select();



            foreach ($articles as $article) {
                $url = $siteUrl . '/article/detail/?id=' .  $article->id ;
                $updateTime = $article->update_time ?: $article->create_time;

                // 根据文章发布时间设置优先级（越新优先级越高）
                $daysAgo = floor((time() - strtotime($article->create_time)) / (60 * 60 * 24));
                $priority = $daysAgo <= 7 ? '0.9' : ($daysAgo <= 30 ? '0.8' : '0.7');

                $urls[] = [
                    'loc' => $url,
                    'lastmod' => date('Y-m-d', strtotime($updateTime)),
                    'changefreq' => $daysAgo <= 30 ? 'weekly' : 'monthly',
                    'priority' => $priority
                ];
            }
        }

        // 产品页
        if (in_array('产品页', $includePages)) {
            $products = Goods::where('status', 2)
                ->field('id, name, update_time')
                ->order('sort desc, id desc')
                ->select();

            foreach ($products as $product) {
                $url = $siteUrl . '/goods/' . $product->id.'.html' ;
                $urls[] = [
                    'loc' => $url,
                    'lastmod' => date('Y-m-d', strtotime($product->update_time)),
                    'changefreq' => 'daily',
                    'priority' => '0.7'
                ];
            }
        }

//        // 标签页
//        if (in_array('自定义页面', $includePages)) {
//            $tags = Db::name('content_tag')
//                ->where('status', 1)
//                ->field('id, name, update_time')
//                ->order('count desc, id desc')
//                ->limit(100) // 限制标签数量
//                ->select();
//
//            foreach ($tags as $tag) {
//                $url = $siteUrl . '/tag/' . $tag['id'];
//                $urls[] = [
//                    'loc' => $url,
//                    'lastmod' => date('Y-m-d', strtotime($tag['update_time'])),
//                    'changefreq' => 'monthly',
//                    'priority' => '0.6'
//                ];
//            }
//        }
//
//        // 自定义页面
//        if (in_array('custom', $includePages)) {
//            $customPages = [
//                ['url' => '/about', 'name' => '关于我们'],
//                ['url' => '/contact', 'name' => '联系我们'],
//                ['url' => '/sitemap', 'name' => '站点地图'],
//                ['url' => '/privacy', 'name' => '隐私政策'],
//            ];
//
//            foreach ($customPages as $page) {
//                $urls[] = [
//                    'loc' => $siteUrl . $page['url'],
//                    'lastmod' => date('Y-m-d'),
//                    'changefreq' => 'monthly',
//                    'priority' => '0.5'
//                ];
//            }
//        }

        return $urls;
    }

    /**
     * 获取URL数量
     * @param string $includePages
     * @param int $recentDays
     * @return int
     */
    private function getUrlCount(string $includePages, int $recentDays): int
    {
        $count = 0;
        $includeArray = explode(',', $includePages);

        // 首页
        if (in_array('home', $includeArray)) {
            $count++;
        }

        // 栏目数量
        if (in_array('category', $includeArray)) {
            $count += Category::where('status', 1)->count();
        }

        // 文章数量（最近N天）
        if (in_array('article', $includeArray)) {
            $timeCondition = date('Y-m-d H:i:s', strtotime("-{$recentDays} days"));
            $count += Article::where('status', 1)
                ->where('create_time', '>=', $timeCondition)
                ->count();
        }

        // 产品数量
        if (in_array('product', $includeArray)) {
            $count += Product::where('status', 1)->count();
        }

        // 标签数量
        if (in_array('tag', $includeArray)) {
            $count += Db::name('content_tag')
                ->where('status', 1)
                ->count();
            if ($count > 100) $count = 100; // 限制100个标签
        }

        // 自定义页面
        if (in_array('custom', $includeArray)) {
            $count += 4; // 4个固定页面
        }

        return $count;
    }

    /**
     * 获取站点地图保存路径
     * @param object $sitemap
     * @return string
     */
    private function getSitemapSavePath($sitemap): string
    {
        $filename = $this->getSitemapFilename($sitemap);
        $saveDir = public_path() . 'sitemap/'; // 放在public/sitemap目录下

        if (!is_dir($saveDir)) {
            mkdir($saveDir, 0755, true);
        }

        return $saveDir . $filename;
    }

    /**
     * 获取站点地图访问URL
     * @param object $sitemap
     * @return string
     */
    private function getSitemapUrl($sitemap): string
    {
        $filename = $this->getSitemapFilename($sitemap);
        $siteUrl = rtrim($sitemap->site_url, '/');
        return $siteUrl . '/sitemap/' . $filename;
    }

    /**
     * 获取站点地图文件名
     * @param object $sitemap
     * @return string
     */
    private function getSitemapFilename($sitemap): string
    {
        // 百度推荐使用sitemap.xml作为主地图文件名
        $domain = parse_url($sitemap->site_url, PHP_URL_HOST);
        $domain = str_replace(['.', 'www.'], ['_', ''], $domain);

        // 如果这是主要站点地图，使用sitemap.xml
        if ($this->isPrimarySitemap($sitemap->id)) {
            return 'sitemap.xml';
        }

        return $domain . '_sitemap_' . date('Ym') . '.xml';
    }

    /**
     * 删除站点地图文件
     * @param object $sitemap
     * @return void
     */
    private function deleteSitemapFile($sitemap): void
    {
        $filePath = $this->getSitemapSavePath($sitemap);
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * 更新robots.txt文件
     * @param object $sitemap
     * @return void
     */
    private function updateRobotsTxt($sitemap): void
    {
        $robotsPath = public_path() . 'robots.txt';
        $sitemapUrl = $this->getSitemapUrl($sitemap);

        if (file_exists($robotsPath)) {
            $content = file_get_contents($robotsPath);

            // 检查是否已包含sitemap指令
            if (strpos($content, 'Sitemap:') === false) {
                $content .= "\n\n# Sitemap\nSitemap: {$sitemapUrl}";
                file_put_contents($robotsPath, $content);
            }
        } else {
            // 创建robots.txt文件
            $content = "User-agent: *\nAllow: /\n\n# Sitemap\nSitemap: {$sitemapUrl}";
            file_put_contents($robotsPath, $content);
        }
    }

    /**
     * 检查是否为主要站点地图
     * @param int $id
     * @return bool
     */
    private function isPrimarySitemap(int $id): bool
    {
        // 检查是否有其他站点地图
        $count = $this->model->count();
        return $count == 1 || $id == $this->model->min('id');
    }

    /**
     * 验证XML格式
     * @param string $xml
     * @return bool
     */
    private function validateXml(string $xml): bool
    {
        libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml);
        $errors = libxml_get_errors();
        libxml_clear_errors();

        return $doc !== false && empty($errors);
    }

    /**
     * 格式化文件大小
     * @param int $bytes
     * @return string
     */
    private function formatFileSize(int $bytes): string
    {
        if ($bytes == 0) return '0B';

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes, 1024));

        return round($bytes / pow(1024, $i), 2) . $units[$i];
    }

    /**
     * 获取百度站长平台提交URL（可选功能）
     * @param object $sitemap
     * @return array
     */
    public function getBaiduSubmitUrl($sitemap): array
    {
        $sitemapUrl = $this->getSitemapUrl($sitemap);

        // 百度站长平台提交接口（需要token）
        $baiduSubmitUrl = "http://data.zz.baidu.com/urls?site={$sitemap->site_url}&token=40MwbEfqTe222K73";

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => [
                'sitemap_url' => $sitemapUrl,
                'baidu_submit_url' => $baiduSubmitUrl,
                'instruction' => '将sitemap_url提交到百度站长平台'
            ]
        ];
    }
}