<?php
namespace app\admin\service;

use think\facade\Cache;
use think\facade\Filesystem;
use think\facade\Db;
use think\facade\Log;
use app\common\model\seller\Seller;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ExportService
{
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    // 列映射配置（与导入格式一致）
    protected $columnMap = [
        'sku' => 'A',          // A列: SKU 唯一
        'seller_id' => 'B',     // B列: 供应商ID
        'name' => 'C',          // C列: 产品名称
        'cate_str' => 'D',      // D列: 分类(大类|子类)
        'price' => 'E',         // E列: 未税/含税单价
        'original_price' => 'F', // F列: 交期
        'moq' => 'G',          // G列: 最小起订量
        'bzs' => 'H',          // H列: 最小包装数量
        'bzdw' => 'I',         // I列: 包装单位
        'epdf' => 'J',         // J列: PDF图纸
        'img2d' => 'K',        // K列: CAD图纸
        'img3d' => 'L'         // L列: 3D图纸
    ];

    public function createTask($goodsIds)
    {
        $taskId = uniqid('export_');

        Cache::set('export_task_' . $taskId, [
            'status' => self::STATUS_PENDING,
            'progress' => 0,
            'total' => count(explode(',', $goodsIds)),
            'processed' => 0,
            'message' => '等待开始',
            'result' => null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ], 3600);

        return $taskId;
    }

    public function updateTask($taskId, $data)
    {
        $task = Cache::get('export_task_' . $taskId, []);
        $data['updated_at'] = date('Y-m-d H:i:s');
        $task = array_merge($task, $data);
        Cache::set('export_task_' . $taskId, $task, 3600);
    }

    public function getTaskStatus($taskId)
    {
        return Cache::get('export_task_' . $taskId, [
            'status' => self::STATUS_FAILED,
            'progress' => 0,
            'message' => '任务不存在或已过期',
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function executeTask($taskId, $goodsIds)
    {

        if (extension_loaded('swoole') && function_exists('swoole_coroutine')) {

            \Swoole\Coroutine::create(function() use ($taskId, $goodsIds) {
                $this->doExecuteTask($taskId, $goodsIds);
            });
        } else {
            $this->doExecuteTask($taskId, $goodsIds);
        }
    }

    public function doExecuteTask($taskId, $goodsIds)
    {
        ini_set('memory_limit', '2024M');
        ini_set('mysql.connect_timeout', 300);
        ini_set('default_socket_timeout', 300);

        try {
            $this->updateTask($taskId, [
                'status' => self::STATUS_PROCESSING,
                'message' => '准备导出数据...',
                'progress' => 5
            ]);

            $tempDir = Filesystem::disk('public')->path('temp/' . uniqid());
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // 1. 生成Excel (30%权重)
            $this->updateTask($taskId, [
                'message' => '正在生成Excel文件...',
                'progress' => 10
            ]);
            $excelFile = $this->generateExcel($goodsIds, $tempDir, $taskId);
            $this->updateTask($taskId, ['progress' => 30]);

            // 2. 收集文件 (50%权重)
            $this->updateTask($taskId, [
                'message' => '正在收集商品附件...',
                'progress' => 40
            ]);
            $files = $this->collectFiles($goodsIds, $tempDir, $taskId);
            $this->updateTask($taskId, ['progress' => 80]);

            // 3. 创建ZIP (20%权重)
            $this->updateTask($taskId, [
                'message' => '正在打包压缩文件...',
                'progress' => 85
            ]);
            $zipFile = $this->createZip($tempDir, $files, $excelFile, $taskId);

            // 完成
            $this->updateTask($taskId, [
                'status' => self::STATUS_COMPLETED,
                'progress' => 100,
                'message' => '导出完成',
                'result' => [
                    'url' => config('filesystem.disks.public.url') . '/temp/' . basename($tempDir) . '.zip',
                    'file_path' => $zipFile,
                    'file_size' => filesize($zipFile)
                ]
            ]);

        } catch (\Exception $e) {
            $this->updateTask($taskId, [
                'status' => self::STATUS_FAILED,
                'message' => '导出失败: ' . $e->getMessage(),
                'error' => [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]
            ]);

            // 清理临时文件
            if (isset($tempDir)) {
                $this->deleteDirectory($tempDir);
            }

            throw $e;
        }
    }



    private function generateExcel($goodsIds, $tempDir, $taskId)
    {
        $seller = new Seller();
        $param = ['id' => $goodsIds];
        $filename = 'goods_export_' . date('YmdHis') . '.xlsx';
        $filePath = $tempDir . '/' . $filename;

        // 查询数据
        $data = Db::name('goods')
            ->field('*')
            ->whereIn('id', $param['id'])
            ->order('id', 'desc')
            ->select()
            ->toArray();

        if (empty($data)) {
            throw new \Exception('没有可导出的数据');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置标题行（严格匹配导入格式）
        $headers = [
            'SKU（产品料号）(必填)',
            '供应商ID',
            '产品名称',
            '分类(大类|子类）',
            '未税/含税单价（元）',
            '交期',
            '最小起订量',
            '最小包装数量',
            '包装单位',
            'PDF图纸',
            'CAD图纸',
            '3D图纸'
        ];

        // 按照列映射顺序设置标题
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }

        // 填充数据
        $row = 2;
        foreach ($data as $item) {
            // 获取分类信息
            $category = $this->formatCategory($item['id']);

            $sid = $seller->where('id',$item['seller_id'])->value('code');

            // 按照列映射顺序填充数据
            $sheet->setCellValueExplicit('A' . $row, $item['sku'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B' . $row, $sid, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C' . $row, $item['name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D' . $row, $category, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $row, $this->formatPrice($item['price']), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('F' . $row, $item['original_price'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G' . $row, $item['moq'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('H' . $row, $item['bzs'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('I' . $row, $item['bzdw'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('J' . $row, $item['epdf'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('K' . $row, $item['img2d'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('L' . $row, $item['img3d'], DataType::TYPE_STRING);
            $sheet->getRowDimension($row)->setRowHeight(26);

            $row++;

            // 更新进度
            if ($row % 10 === 0) {
                $progress = min(30, 10 + (($row / count($data)) * 20));
                $this->updateTask($taskId, ['progress' => $progress]);
            }
        }
        $sheet->getRowDimension(1)->setRowHeight(46);
        // 设置列宽
        $sheet->getColumnDimension('A')->setWidth(30); // SKU
        $sheet->getColumnDimension('B')->setWidth(15); // 供应商ID
        $sheet->getColumnDimension('C')->setWidth(35); // 产品名称
        $sheet->getColumnDimension('D')->setWidth(18); // 分类
        $sheet->getColumnDimension('E')->setWidth(15); // 未税/含税单价
        $sheet->getColumnDimension('F')->setWidth(15); // 交期
        $sheet->getColumnDimension('G')->setWidth(12); // 最小起订量
        $sheet->getColumnDimension('H')->setWidth(12); // 最小包装数量
        $sheet->getColumnDimension('I')->setWidth(12); // 包装单位
        $sheet->getColumnDimension('J')->setWidth(30); // PDF图纸
        $sheet->getColumnDimension('K')->setWidth(30); // CAD图纸
        $sheet->getColumnDimension('L')->setWidth(30); // 3D图纸




        $sheet->getStyle('A1:L1')->applyFromArray([
            'font' => [
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 16,
                'name' => 'Arial',

            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F497D']
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ]);


        // 保存文件
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $filename;
    }

    private function collectFiles($goodsIds, $tempDir, $taskId)
    {
        $files = [];
        $goodsList = Db::name('goods')
            ->whereIn('id', $goodsIds)
            ->field('id,sku,ppdf,img2d,img3d,sgsimg,comimg,slider_image')
            ->select();

        $total = count($goodsList);
        $processed = 0;

        foreach ($goodsList as $goods) {
            // 为每个商品创建单独目录
            $goodsDir = $tempDir . '/' . $goods['sku'];
            if (!is_dir($goodsDir)) {
                mkdir($goodsDir, 0755, true);
            }

            // 处理单个文件字段
            foreach ([ 'ppdf', 'img2d', 'img3d', 'sgsimg', 'comimg'] as $field) {
                if (!empty($goods[$field])) {
                    $relativePath = ltrim(str_replace('/storage/', '', $goods[$field]), '/');
                    $sourcePath = Filesystem::disk('public')->path($relativePath);

                    if (file_exists($sourcePath)) {
                        $destPath = $goodsDir . '/' . basename($relativePath);
                        if (copy($sourcePath, $destPath)) {
                            $files[] = [
                                'local_path' => $destPath,
                                'zip_path' => $goods['sku'] . '/' .basename($relativePath)
                            ];
                        }
                    }
                }
            }

            // 处理轮播图
//            if (!empty($goods['slider_image'])) {
//                $sliderImages = json_decode($goods['slider_image'], true) ?: [];
//                foreach ($sliderImages as $index => $imageUrl) {
//                    $relativePath = ltrim(str_replace('/storage/', '', $imageUrl), '/');
//                    $sourcePath = Filesystem::disk('public')->path($relativePath);
//
//                    if (file_exists($sourcePath)) {
//                        $destPath = $goodsDir . '/slider_' . ($index + 1) . '.' . pathinfo($relativePath, PATHINFO_EXTENSION);
//                        if (copy($sourcePath, $destPath)) {
//                            $files[] = [
//                                'local_path' => $destPath,
//                                'zip_path' => $goods['sku'] . '/slider_' . ($index + 1) . '.' . pathinfo($relativePath, PATHINFO_EXTENSION)
//                            ];
//                        }
//                    }
//                }
//            }


            if (!empty($goods['slider_image'])) {
                $sliderImages = json_decode($goods['slider_image'], true) ?: [];
                foreach ($sliderImages as $index => $imageUrl) {
                    // 处理不同类型的图片URL
                    $relativePath = $this->normalizeImagePath($imageUrl);

                    if ($relativePath) {
                        $sourcePath = Filesystem::disk('public')->path($relativePath);

                        if (file_exists($sourcePath)) {
                            $ext = pathinfo($relativePath, PATHINFO_EXTENSION) ?: 'jpg';
                            $destPath = $goodsDir . '/slider_' . ($index + 1) . '.' . $ext;

                            if (copy($sourcePath, $destPath)) {
                                $files[] = [
                                    'local_path' => $destPath,
                                    'zip_path' => $goods['sku'] . '/slider_' . ($index + 1) . '.' . $ext
                                ];
                            }
                        }
                    }
                }
            }

            $processed++;
            $progress = min(80, 40 + (($processed / $total) * 40));
            $this->updateTask($taskId, ['progress' => $progress]);
        }

        return $files;
    }

    /**
     * 规范化图片路径
     * 支持多种格式：
     * 1. /storage/local/20260106/1497591c5c83ebfc3a9dde782eca573f.JPG
     * 2. http://example.com/storage/local/20260105/21224cc42e9e9bbd10a9d15831b57f11.JPG
     * 3. https://test.example.com/storage/local/xxxx
     * 4. //www.example.com/storage/local/xxxx (协议相对URL)
     *
     * @param string $imageUrl
     * @return string|null 返回相对于storage/public的路径
     */

    private function normalizeImagePath($imageUrl)
{
    if (empty($imageUrl)) {
        return null;
    }

    // 清理URL
    $imageUrl = trim($imageUrl);
    
    // 移除JSON转义
    $imageUrl = stripslashes($imageUrl);
    
    // 使用正则移除域名部分（任何站点域名都剥掉，只留 /storage/... 相对路径）
    $imageUrl = preg_replace('#^https?://[^/]+#i', '', $imageUrl);
    
    // 移除/storage/前缀
    if (strpos($imageUrl, '/storage/') === 0) {
        return ltrim(substr($imageUrl, strlen('/storage/')), '/');
    }
    
    return ltrim($imageUrl, '/');
}


    private function createZip($tempDir, $files, $excelFile, $taskId)
    {
        $zip = new \ZipArchive();
        $zipPath = $tempDir . '.zip';

        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            throw new \Exception('无法创建ZIP文件');
        }

        // 添加Excel文件
        $zip->addFile($tempDir . '/' . $excelFile, $excelFile);

        // 添加其他文件
        foreach ($files as $file) {
            $zip->addFile($file['local_path'], $file['zip_path']);
        }

        $zip->close();

        // 清理临时文件
        $this->deleteDirectory($tempDir);

        return $zipPath;
    }

    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }



    private function formatCategory($goodsId)
    {
        // 分类已合并进 sp_goods：cate_pid=一级(大类)，cate_id=末级(子类)
        $goods = Db::name('goods')
            ->where('id', $goodsId)
            ->field('cate_id,cate_pid')
            ->find();

        if (empty($goods)) {
            return '';
        }

        return "{$goods['cate_pid']}|{$goods['cate_id']}";
    }

    private function formatPrice($value)
    {
        return number_format($value, 2, '.', '');
    }
}