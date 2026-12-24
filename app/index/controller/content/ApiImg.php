<?php
use app\index\controller\Base;
namespace app\index\controller\content;

class ApiImg extends Base
{
    // 配置项
    private $baseCacheDir = 'img_cache/'; // 缓存基础目录
    private $defaultWidth = 200;          // 默认缩略图宽度
    private $defaultQuality = 80;         // 默认图片质量

    public function img()
    {
        try {
            // 获取并验证参数
            $imageUrl = urldecode(input('url', ''));
            $width = intval(input('width', $this->defaultWidth));
            
            // 从URL中提取文件名（不带扩展名）
            $fileName = $this->extractFileName($imageUrl);
            
            // 确定缓存目录和路径
            $cacheDir = $this->baseCacheDir . $width . '/';
            $cacheFile = $cacheDir . $fileName . '.webp'; // 统一使用webp格式
            
    
            
            // 检查缓存是否存在
            if (file_exists($cacheFile)) {
                return $this->outputImage($cacheFile);
            }
      
 
            // 确保缓存目录存在
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0755, true);
            }
            
            // 获取原始图片
            $imageContent = $this->fetchImage($imageUrl);
            
            // 生成缩略图
            $processed = $this->processImage($imageContent, [
                'width' => $width,
                'quality' => $this->defaultQuality,
                'format' => 'webp'
            ]);
            
            // 保存缩略图
            file_put_contents($cacheFile, $processed['content']);
            
            // 输出图片
            return $this->outputImage($cacheFile);
            
        } catch (\Exception $e) {
          
            return $this->handleError($e);
        }
    }

    /**
     * 商品图/PDF 实时水印
     *
     * 入口由 public/.htaccess 把 /storage/watermark_image_cache/ 下磁盘不存在的请求
     * 重写到这里（PATH_INFO=wmimg）。相对路径从 **原始 REQUEST_URI** 取——
     * 不能走查询串：路径含空格/非 ASCII 时 Apache 会因改写后的查询串含空格报
     * AH10411 并直接 403。命中缓存直接输出，否则现场合成后输出。
     * 见 app/service/WatermarkService.php。
     */
    public function watermark()
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (($q = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $q);
        }
        $prefix = \app\common\service\WatermarkService::CACHE_URL_PREFIX . '/';
        $rel = '';
        if (stripos($uri, $prefix) === 0) {
            // 路径里的 `+` 是字面量（RFC 3986 sub-delim），只能用 rawurldecode：
            // urldecode 会把它解成空格，SKU 含 `+` 的商品（如 HYC-14-F10+S4P）会找不到源图 → 404。
            $rel = rawurldecode(substr($uri, strlen($prefix)));
        }
        if ($rel === '') {
            $rel = (string) input('wm_p', '');
        }
        // 后台「水印设置」已关闭该类（图片 / PDF）水印：请求水印缓存地址时 302 回原图，
        // 不再现合成、不再写缓存；已存在的缓存文件保留，重新开启时立即可用。
        $isPdf = strtolower(pathinfo($rel, PATHINFO_EXTENSION)) === 'pdf';
        if (!\app\common\service\WatermarkService::switchOpen($isPdf ? 'pdf' : 'image')) {
            $srcUrl = \app\common\service\WatermarkService::sourceUrlFor($rel);
            if ($srcUrl !== '') {
                header('Location: ' . $srcUrl, true, 302);
                exit;
            }
        }
        \app\common\service\WatermarkService::serve($rel);
    }

    /**
     * 商品列表缩略图
     *
     * 与 watermark() 同样的口径：路径从原始 REQUEST_URI 取（relative path 含空格/非 ASCII
     * 时不能走查询串，否则 Apache AH10411 → 403），/storage/thumb/ 之后的部分即
     * 「<宽>/<原相对路径>.webp」。见 app/service/ThumbService.php。
     */
    public function thumb()
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (($q = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $q);
        }
        $prefix = \app\common\service\ThumbService::URL_PREFIX . '/';
        $rel = '';
        if (stripos($uri, $prefix) === 0) {
            $rel = rawurldecode(substr($uri, strlen($prefix)));
        }
        \app\common\service\ThumbService::serve($rel);
    }

    /**
     * 从URL中提取文件名（不带扩展名）
     */
    private function extractFileName($url)
    {
        // 解析URL路径
        $path = parse_url($url, PHP_URL_PATH);
        
        // 获取文件名部分
        $baseName = basename($path);
        
        // 去除扩展名
        $fileName = pathinfo($baseName, PATHINFO_FILENAME);
        
        // 验证文件名格式（确保安全）
        if (!preg_match('/^[a-f0-9]{32}$/i', $fileName)) {
            throw new \Exception('Invalid file name format');
        }
        
        return $fileName;
    }

    /**
     * 获取远程图片内容
     */
private function fetchImage($url) {
    // 验证是否允许的域名
    $domain = parse_url($url, PHP_URL_HOST);
    if (!in_array($domain, $this->allowedDomains)) {
        throw new \Exception('Domain not allowed');
    }
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,  // 10秒超时
            'header' => "User-Agent: Mozilla/5.0\r\n"
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    $content = @file_get_contents($url, false, $context);
    if ($content === false) {
        $error = error_get_last();
        throw new \Exception('Download failed: ' . ($error['message'] ?? 'Unknown error'));
    }
    
    // 验证图片内容
    if (strlen($content) > $this->maxFileSize) {
        throw new \Exception('File size exceeds limit');
    }
    
    if (!@getimagesizefromstring($content)) {
        throw new \Exception('Invalid image data');
    }
    
    return $content;
}

    /**
     * 处理图片生成缩略图
     */
    private function processImage($content, $params)
    {
        
     //   $src = imagecreatefromstring($content);
 
        // 尝试用GD打开
        $src = @imagecreatefromstring($content);
        if (!$src) {
            // 尝试用Imagick作为备用方案
            if (extension_loaded('imagick')) {
                return $this->processWithImagick($content, $params);
            }
            throw new \Exception('Failed to create image resource');
        }
      //  if (!$src) throw new \Exception('Failed to create image from string');
        
        // 获取原始尺寸
        $origWidth = imagesx($src);
        $origHeight = imagesy($src);
        
        // 计算新高度保持比例
        $newWidth = $params['width'];
        $newHeight = (int)($origHeight * ($newWidth / $origWidth));
        
        // 创建目标图像
        $dst = imagecreatetruecolor($newWidth, $newHeight);
        
        // 处理透明度（如果是PNG/GIF）
        if ($params['format'] !== 'jpeg') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefill($dst, 0, 0, $transparent);
        }
        
        // 高质量缩放
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
        
        // 输出图像
        ob_start();
        switch ($params['format']) {
            case 'webp':
                imagewebp($dst, null, $params['quality']);
                $mime = 'image/webp';
                break;
            case 'png':
                imagepng($dst, null, 9);
                $mime = 'image/png';
                break;
            default: // jpeg
                imagejpeg($dst, null, $params['quality']);
                $mime = 'image/jpeg';
        }
        
        $content = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);
        
        return [
            'content' => $content,
            'mime' => $mime
        ];
    }

    /**
     * 输出图片
     */
    private function outputImage($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('Image file not found');
        }
        
        $mime = mime_content_type($filePath);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    /**
     * 错误处理
     */
private function handleError(\Exception $e) {
    // 记录完整错误信息
    $log = [
        'time' => date('Y-m-d H:i:s'),
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'request' => [
            'url' => $_SERVER['REQUEST_URI'] ?? '',
            'params' => $_GET,
            'server' => $_SERVER
        ]
    ];
    
    file_put_contents(
        $this->cacheDir . 'error_log_' . date('Y-m-d') . '.log',
        json_encode($log, JSON_PRETTY_PRINT) . PHP_EOL,
        FILE_APPEND
    );
    
    // 返回1x1透明像素避免前端显示破损图片
    header('Content-Type: image/png');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    exit;
}

    /**
     * 批量生成缩略图（供后端调用）
     */
    public function batchGenerate($imageUrls)
    {
        $results = [];
        
        foreach ($imageUrls as $url) {
            try {
                $fileName = $this->extractFileName($url);
                $cacheDir = $this->baseCacheDir . $this->defaultWidth . '/';
                $cacheFile = $cacheDir . $fileName . '.webp';
                
                // 如果已存在则跳过
                if (file_exists($cacheFile)) {
                    $results[$url] = 'exists';
                    continue;
                }
                
                // 确保目录存在
                if (!is_dir($cacheDir)) {
                    mkdir($cacheDir, 0755, true);
                }
                
                // 处理图片
                $imageContent = $this->fetchImage($url);
                $processed = $this->processImage($imageContent, [
                    'width' => $this->defaultWidth,
                    'quality' => $this->defaultQuality,
                    'format' => 'webp'
                ]);
                
                // 保存文件
                file_put_contents($cacheFile, $processed['content']);
                $results[$url] = 'generated';
                
            } catch (\Exception $e) {
                $results[$url] = 'failed: ' . $e->getMessage();
            }
        }
        
        return $results;
    }
}