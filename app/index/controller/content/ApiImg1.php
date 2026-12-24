<?php
namespace app\index\controller\content;

use app\index\controller\Base;

class ApiImg extends Base
{
    // 配置项
    private $cacheDir = 'img_cache/'; // 使用相对路径（确保在入口文件同级）
    private $cacheTime = 604800; // 7天缓存
    private $maxWidth = 2000;
    private $maxHeight = 2000;
    private $maxFileSize = 5242880; // 5MB
    private $allowedDomains = []; // 白名单域名（本站域名自动放行，额外域名可用 .env 的 API_IMG_DOMAINS 追加）
    
     public function img()
    {
        try {
            ini_set('memory_limit', '512M');
            set_time_limit(30);
            
            $this->checkGdSupport();
            
            if ($cacheFile = $this->validateCacheFile(input('cache'))) {
                return $this->outputCache($cacheFile);
            }

            $this->ensureCacheDirectory();

            $params = $this->validateParams([
                'url' => urldecode(input('url', '')),
                'width' => min(max(intval(input('width', 225)), 10), $this->maxWidth),
                'quality' => 75,
                'format' => $this->getOutputFormat()
            ]);

            $cacheKey = $this->generateCacheKey($params);
            $cacheFile = $this->cacheDir . $cacheKey;

            // 添加缺失的checkValidCache方法调用
            if ($this->checkValidCache($cacheFile)) {
                return redirect('/img_cache/' . $cacheKey);
            }

            $imageContent = $this->fetchImage($params['url']);
            $processed = $this->processImage($imageContent, $params);

            $this->saveCache($cacheFile, $processed['content']);
            $this->outputImage($processed['content'], $processed['mime']);

        } catch (\Exception $e) {
            $this->handleError($e);
        }
    }

    /**
     * 检查缓存有效性 - 新增的方法
     */
    private function checkValidCache($cacheFile)
    {
        if (!file_exists($cacheFile)) {
            return false;
        }

        // 检查缓存是否过期
        if (time() - filemtime($cacheFile) > $this->cacheTime) {
            @unlink($cacheFile);
            return false;
        }

        // 检查缓存文件是否有效
        $content = @file_get_contents($cacheFile);
        if (!$content || strlen($content) < 100) {
            @unlink($cacheFile);
            return false;
        }

        return true;
    }


    /**
     * 检查GD库支持
     */
    private function checkGdSupport()
    {
        if (!extension_loaded('gd')) {
            throw new \Exception('GD library is not installed');
        }
        
        // 检查WebP支持
        if (!function_exists('imagewebp')) {
            throw new \Exception('WebP support is not enabled in GD');
        }
    }

    /**
     * 获取输出格式
     */
    private function getOutputFormat()
    {
        // 根据浏览器支持决定输出格式
        if (isset($_SERVER['HTTP_ACCEPT']) && 
            strpos($_SERVER['HTTP_ACCEPT'], 'image/webp') !== false) {
            return 'webp';
        }
        return 'jpeg'; // 默认回退到JPEG
    }

    /**
     * 验证缓存文件名
     */
    private function validateCacheFile($cacheFile)
    {
        if (empty($cacheFile)) return false;

        // 更严格的文件名验证
        if (!preg_match('/^[a-f0-9]{32}_\d+_\d+\.(webp|jpeg|png)$/i', $cacheFile)) {
            throw new \Exception('Invalid cache file name format');
        }

        $filePath = $this->cacheDir . $cacheFile;
        return is_readable($filePath) ? $filePath : false;
    }

    /**
     * 确保缓存目录存在
     */
    private function ensureCacheDirectory()
    {
        if (!is_dir($this->cacheDir)) {
            if (!mkdir($this->cacheDir, 0755, true)) {
                throw new \Exception('Failed to create cache directory');
            }
            // 创建防爬取的.htaccess
            file_put_contents($this->cacheDir . '.htaccess', "Order deny,allow\nDeny from all");
        }
        
        // 检查目录可写性
        if (!is_writable($this->cacheDir)) {
            throw new \Exception('Cache directory is not writable');
        }
    }

    /**
     * 验证参数
     */
    private function validateParams($params)
    {
        // 验证URL格式和域名
        if (!filter_var($params['url'], FILTER_VALIDATE_URL)) {
            throw new \Exception('Invalid image URL');
        }
        
       

        // 验证宽度和高度
        if ($params['width'] > $this->maxWidth) {
            throw new \Exception("Width cannot exceed {$this->maxWidth}px");
        }

        return $params;
    }

    /**
     * 生成缓存键
     */
    private function generateCacheKey($params)
    {
        $ext = ($params['format'] === 'webp') ? 'webp' : 'jpg';
        return md5($params['url']) . '_' . $params['width'] . '_' . $params['quality'] . '.' . $ext;
    }

    /**
     * 获取图片内容
     */
  private function fetchImage($url, $retries = 3)
{
    // 验证URL安全性
    $parsed = parse_url($url);
    // 白名单始终放行本站域名（该代理主要服务站内图片缩放）；额外域名可用 .env 的 API_IMG_DOMAINS（逗号分隔）追加
    $allowed = $this->allowedDomains;
    $allowed[] = (string) request()->host();
    foreach (explode(',', (string) env('API_IMG_DOMAINS', '')) as $extraDomain) {
        if (trim($extraDomain) !== '') {
            $allowed[] = trim($extraDomain);
        }
    }
    if (!in_array($parsed['host'] ?? '', $allowed)) {
        throw new \Exception('Image source not allowed');
    }

    $options = [
        'http' => [
            'method' => 'GET',
            'timeout' => 15, // 增加超时时间
            'header' => "User-Agent: Mozilla/5.0\r\nAccept: image/webp,image/*,*/*;q=0.8\r\n"
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ];

    $context = stream_context_create($options);

    for ($i = 0; $i < $retries; $i++) {
        try {
            $content = @file_get_contents($url, false, $context);
            
            if ($content !== false) {
                // 更严格的图片验证
                if (!$this->validateImageContent($content)) {
                    throw new \Exception('Invalid image data received');
                }
                
                return $content;
            }
        } catch (\Exception $e) {
            if ($i === $retries - 1) {
                throw new \Exception("Failed to download image: " . $e->getMessage());
            }
            usleep(500000 * ($i + 1)); // 递增延迟
        }
    }

    throw new \Exception("Failed to download image after {$retries} attempts");
}
    /**
     * 验证图片内容
     */
    private function validateImageContent($content)
    {
        if (strlen($content) < 12) return false; // 最小文件头
        
        $size = getimagesizefromstring($content);
        if (!$size) return false;
        
        return in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP]);
    }
    
     /**
     * 输出缓存文件 - 新增的方法
     */
    private function outputCache($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('Cached file not found');
        }

        if (!is_readable($filePath)) {
            throw new \Exception('Cached file is not readable');
        }

        // 根据文件扩展名确定MIME类型
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        ];

        if (!isset($mimeTypes[$extension])) {
            throw new \Exception('Unsupported image format in cache');
        }

        $mime = $mimeTypes[$extension];
        $lastModified = filemtime($filePath);
        $etag = md5_file($filePath);
        $filesize = filesize($filePath);

        // 验证缓存文件有效性
        if ($filesize < 100) {
            unlink($filePath);
            throw new \Exception('Invalid cached file size');
        }

        // 设置HTTP头
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $filesize);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
        header('ETag: ' . $etag);
        header('Access-Control-Allow-Origin: *');

        // 处理缓存协商
        if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && 
            strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $lastModified) {
            header('HTTP/1.1 304 Not Modified');
            exit;
        }

        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && 
            trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
            header('HTTP/1.1 304 Not Modified');
            exit;
        }

        // 输出文件内容
        if (readfile($filePath) === false) {
            throw new \Exception('Failed to output cached file');
        }
        exit;
    }

    /**
     * 处理图片
     */
   private function processImage($content, $params)
{
    try {
        $src = @imagecreatefromstring($content);
        if (!$src) throw new \Exception('Failed to create image from string');

        // 获取原始尺寸
        $origWidth = imagesx($src);
        $origHeight = imagesy($src);
        
        if ($origWidth === false || $origHeight === false) {
            throw new \Exception('Invalid image dimensions');
        }

        // 计算新尺寸保持比例
        $ratio = $origWidth / $origHeight;
        $newWidth = min($params['width'], $this->maxWidth);
        $newHeight = (int)($newWidth / $ratio);
        
        if ($newHeight > $this->maxHeight) {
            $newHeight = $this->maxHeight;
            $newWidth = (int)($newHeight * $ratio);
        }

        // 创建目标图像
        $dst = @imagecreatetruecolor($newWidth, $newHeight);
        if (!$dst) throw new \Exception('Failed to create target image');

        // 设置图像处理选项
        $this->configureImageOptions($dst, $params['format']);

        // 高质量重采样
        if (!@imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight)) {
            throw new \Exception('Image resampling failed');
        }

        // 输出图像
        return $this->generateOutput($dst, $params['format'], $params['quality']);
        
    } finally {
        if (isset($src)) @imagedestroy($src);
        if (isset($dst)) @imagedestroy($dst);
    }
}
private function configureImageOptions($image, $format)
{
    if ($format !== 'jpeg') {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 255, 255, 255, 127);
        imagefill($image, 0, 0, $transparent);
    } else {
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $white);
    }
}

private function generateOutput($image, $format, $quality)
{
    ob_start();
    try {
        switch ($format) {
            case 'webp':
                if (!imagewebp($image, null, $quality)) throw new \Exception('WebP conversion failed');
                $mime = 'image/webp';
                break;
            case 'png':
                if (!imagepng($image, null, min(9, (int)(100 - $quality) / 10))) throw new \Exception('PNG conversion failed');
                $mime = 'image/png';
                break;
            default: // jpeg
                if (!imagejpeg($image, null, $quality)) throw new \Exception('JPEG conversion failed');
                $mime = 'image/jpeg';
        }
        
        $content = ob_get_clean();
        return [
            'content' => $content,
            'mime' => $mime
        ];
    } catch (\Exception $e) {
        ob_end_clean();
        throw $e;
    }
}

    /**
     * 保存缓存
     */
    private function saveCache($filePath, $content)
    {
        $tmpFile = tempnam($this->cacheDir, 'tmp_');
        if (file_put_contents($tmpFile, $content) === false) {
            @unlink($tmpFile);
            throw new \Exception('Failed to write temporary file');
        }

        // 验证缓存文件
        if (!$this->validateImageContent(file_get_contents($tmpFile))) {
            @unlink($tmpFile);
            throw new \Exception('Invalid image data in cache');
        }

        if (!rename($tmpFile, $filePath)) {
            @unlink($tmpFile);
            throw new \Exception('Failed to save cache file');
        }

        chmod($filePath, 0644);
    }

    /**
     * 输出图片
     */
    private function outputImage($content, $mime)
    {
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        header('Access-Control-Allow-Origin: *');
        echo $content;
        exit;
    }

    /**
     * 错误处理
     */
  private function getFallbackImage($error)
{
    // 使用base64编码的透明1x1像素图片
    $transparent = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
    
    // 或者使用错误提示图片
    $message = urlencode(substr($error, 0, 50));
    return "https://via.placeholder.com/300x200.png?text=Error:{$message}";
}

// 在handleError方法中使用
private function handleError($e)
{
    $errorDetails = [
        'time' => date('Y-m-d H:i:s'),
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'request' => [
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'params' => $_GET,
            'referer' => $_SERVER['HTTP_REFERER'] ?? ''
        ]
    ];
    
    $logFile = $this->cacheDir . 'error_log_' . date('Y-m-d') . '.log';
    file_put_contents($logFile, json_encode($errorDetails, JSON_PRETTY_PRINT) . PHP_EOL, FILE_APPEND);
    
    // 返回透明1x1像素图片避免破坏页面布局
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    exit;
}
}