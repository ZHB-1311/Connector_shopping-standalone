<?php

namespace app\common\service;

class ApiImgService
{
    // 配置项
    private $baseCacheDir = 'img_cache/'; // 缓存基础目录
    private $defaultQuality = 80;         // 默认图片质量

    /**
     * 图片处理入口
     */
    public function img()
    {
        try {
            // 获取参数
            $imageUrl = urldecode(input('url', ''));
            $width = intval(input('width', 220)); // 默认宽度220

            // 验证URL
            if (empty($imageUrl)) {
                throw new \Exception('Image URL is required');
            }

            // 基于路径生成缓存文件名
            $cacheFileName = $this->getCacheFileNameByPath($imageUrl);

            // 构建缓存路径
            $cachePath = $this->getCachePath($cacheFileName, $width);

            // 检查缓存是否存在
            if (file_exists($cachePath)) {
                return $this->outputImage($cachePath);
            }

            // 确保缓存目录存在
            $this->ensureCacheDir($width);

            // 获取原始图片并生成缩略图
            $this->generateThumbnail($imageUrl, $cachePath, $width);

            // 输出生成的缩略图
            return $this->outputImage($cachePath);

        } catch (\Exception $e) {
            return $this->handleError($e);
        }
    }

    /**
     * 基于URL路径生成缓存文件名
     * 保留路径结构，避免同名冲突
     * 
     * 例如：https://www.example.com/storage/files/20260728/1.png
     * 生成：storage/files/20260728/1.webp
     */
    private function getCacheFileNameByPath($url)
    {
        // 解析URL，获取路径部分
        $path = parse_url($url, PHP_URL_PATH);
        
        // 移除开头的斜杠
        $path = ltrim($path, '/');
        
        // 获取路径信息
        $pathInfo = pathinfo($path);
        $dirname = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        
        // 如果路径是根目录（如 /image.jpg），dirname 会是 .
        if ($dirname === '.') {
            return $filename;
        }
        
        // 保留目录结构 + 文件名，替换扩展名为 webp
        return $dirname . '/' . $filename;
    }

    /**
     * 公开方法：供外部调用，根据URL获取缓存文件名
     */
    public function getCacheFileName($url)
    {
        return $this->getCacheFileNameByPath($url);
    }

    /**
     * 获取缓存文件路径
     */
    private function getCachePath($relativePath, $width)
    {
        return $this->baseCacheDir . $width . '/' . $relativePath . '.webp';
    }

    /**
     * 确保缓存目录存在（包含子目录）
     */
    private function ensureCacheDir($width)
    {
        $dir = $this->baseCacheDir . $width . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * 确保缓存文件的目录存在（包含完整路径）
     */
    private function ensureCacheFileDir($cachePath)
    {
        $dir = dirname($cachePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * 生成缩略图并保存
     */
    private function generateThumbnail($imageUrl, $cachePath, $width)
    {
        // 确保缓存文件的目录存在
        $this->ensureCacheFileDir($cachePath);
        
        // 获取原始图片
        $imageContent = $this->fetchImage($imageUrl);

        // 处理图片
        $src = imagecreatefromstring($imageContent);
        if (!$src) throw new \Exception('Failed to create image from string');

        // 获取原始尺寸
        $origWidth = imagesx($src);
        $origHeight = imagesy($src);

        // 如果原图宽度小于目标宽度，保持原尺寸
        if ($origWidth < $width) {
            $width = $origWidth;
        }

        // 计算新高度保持比例
        $newHeight = (int)($origHeight * ($width / $origWidth));

        // 创建目标图像
        $dst = imagecreatetruecolor($width, $newHeight);

        // 处理透明度（WebP也支持透明度）
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefill($dst, 0, 0, $transparent);

        // 高质量缩放
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $newHeight, $origWidth, $origHeight);

        // 保存为WebP格式
        if (!imagewebp($dst, $cachePath, $this->defaultQuality)) {
            throw new \Exception('Failed to save WebP image');
        }

        // 释放资源
        imagedestroy($src);
        imagedestroy($dst);
    }

    /**
     * 获取远程图片内容
     */
    private function fetchImage($url)
    {
        // 使用cURL提高获取成功率
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        
        $content = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($content === false || $httpCode !== 200) {
            throw new \Exception('Failed to fetch image from URL: HTTP ' . $httpCode);
        }
        
        return $content;
    }

    /**
     * 输出图片
     */
    private function outputImage($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception('Image file not found');
        }

        $mime = 'image/webp';
        $fileSize = filesize($filePath);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $fileSize);
        header('Cache-Control: public, max-age=31536000');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        
        readfile($filePath);
        exit;
    }

    /**
     * 错误处理
     */
    private function handleError($e)
    {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'error' => $e->getMessage(),
            'status' => 'error'
        ]);
        exit;
    }

    /**
     * 批量处理图片
     */
    public function batchProcess($imageUrls, $width = 220)
    {
        $results = [];

        foreach ($imageUrls as $url) {
            try {
                $cacheFileName = $this->getCacheFileNameByPath($url);
                $cachePath = $this->getCachePath($cacheFileName, $width);

                // 如果已存在则跳过
                if (file_exists($cachePath)) {
                    $results[$url] = 'exists';
                    continue;
                }

                // 生成缩略图
                $this->generateThumbnail($url, $cachePath, $width);
                $results[$url] = 'generated';

            } catch (\Exception $e) {
                $results[$url] = 'failed: ' . $e->getMessage();
            }
        }

        return $results;
    }
}