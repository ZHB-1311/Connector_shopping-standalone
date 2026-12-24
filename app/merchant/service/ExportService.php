<?php


namespace app\merchant\service;

    use think\facade\Cache;
    use think\facade\Filesystem;
    use think\facade\Db;
    use think\facade\Log;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ExportService
{
    // 任务状态常量
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * 创建导出任务
     */
    public function createTask($goodsIds)
    {
        $taskId = uniqid('export_');


        Cache::set('export_task_' . $taskId, [
            'status' => self::STATUS_PENDING,
            'progress' => 0,
            'total' => count(explode(',',$goodsIds)),
            'processed' => 0,
            'message' => '等待开始',
            'result' => null
        ], 3600); // 1小时有效期

        return $taskId;
    }

    /**
     * 更新任务状态
     */
    public function updateTask($taskId, $data)
    {
        $task = Cache::get('export_task_' . $taskId, []);
        $task = array_merge($task, $data);
        Cache::set('export_task_' . $taskId, $task, 3600);
    }

    /**
     * 获取任务状态
     */
    public function getTaskStatus($taskId)
    {
        return Cache::get('export_task_' . $taskId, [
            'status' => self::STATUS_FAILED,
            'progress' => 0,
            'message' => '任务不存在或已过期'
        ]);
    }

    /**
     * 执行导出任务
     */
    public function executeTask($taskId, $goodsIds)
    {

       
        
        
        
        // 判断是否安装了Swoole且运行在CLI模式
    if (extension_loaded('swoole') && php_sapi_name() === 'cli') {
        // CLI模式下使用协程异步执行
        \Swoole\Coroutine::create(function() use ($taskId, $goodsIds) {
            $this->doExecuteTask($taskId, $goodsIds);
        });
    } else {
        // Web环境下降级为同步执行
        $this->doExecuteTask($taskId, $goodsIds);
    }
        
        
        
    }

    private function doExecuteTask($taskId, $goodsIds)
    {
        try {
            $this->updateTask($taskId, [
                'status' => self::STATUS_PROCESSING,
                'message' => '准备导出数据...'
            ]);

            // 原有执行逻辑（生成Excel、收集文件等）
            $tempDir = Filesystem::disk('public')->path('temp/' . uniqid());
            $tempDir = Filesystem::disk('public')->path('temp/' . uniqid());
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // 1. 生成Excel (20%权重)
            $this->updateTask($taskId, ['message' => '正在生成Excel文件...']);
            $excelFile = $this->generateExcel($goodsIds, $tempDir, $taskId);
            $this->updateTask($taskId, ['progress' => 20]);

            // 2. 收集文件 (60%权重)
            $this->updateTask($taskId, ['message' => '正在收集商品附件...']);
            $files = $this->collectFiles($goodsIds, $tempDir, $taskId);
            $this->updateTask($taskId, ['progress' => 80]);

            // 3. 创建ZIP (20%权重)
            $this->updateTask($taskId, ['message' => '正在打包压缩文件...']);
            $zipFile = $this->createZip($tempDir, $files, $excelFile, $taskId);

            // 完成
            $this->updateTask($taskId, [
                'status' => self::STATUS_COMPLETED,
                'progress' => 100,
                'message' => '导出完成',
                'result' => [
                    'url' => config('filesystem.disks.public.url') . '/temp/' . basename($tempDir) . '.zip'
                ]
            ]);

        } catch (\Exception $e) {
            $this->updateTask($taskId, [
                'status' => self::STATUS_FAILED,
                'message' => '导出失败: ' . $e->getMessage()
            ]);
        }
    }


    private function generateExcel($goodsIds, $tempDir, $taskId)
    {
        // 将goodsIds转换为原方法需要的格式
        $param = ['id' => $goodsIds];

        // 添加任务进度更新
        $this->updateTask($taskId, [
            'message' => '正在生成Excel文件...',
            'progress' => 10
        ]);
        // 原导出Excel逻辑（路径改为临时目录）
        $filename = 'goods_export_' . date('YmdHis') . '.xlsx';
        $filePath = $tempDir . '/' . $filename;

        // 2. 查询数据（包含完整字段）
        $data = Db::name('goods')
            ->field('*')
            ->whereIn('id', $param['id'])
            ->order('id', 'desc')
            ->select()
            ->toArray();


        if (empty($data)) {
            return json(['code' => 404, 'msg' => '没有可导出的数据']);
        }

        // 3. 创建 Spreadsheet 对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 4. 设置标题行（严格对应模板）
        $headers = [
            'SKU 唯一(一定要唯一)', '供应商ID', '产品名', '商品副标题', '产品原料号',
            '分类ID(格式 大类|子类)', '单位', '产品多图', '销量', '点击量', '收藏数',
            '基本价', '产量', '交期', '生产周期', '库存', '最小起订量', '重量 KG',
            '体积 m³', '是否上架 1:是 2:否 3:违规下架', '是否热门 1:是 2:否',
            '是否推荐 1:是 2:否', '是否新品 1:是 2:否', '是否删除 1:是 2:否',
            'seo标题', 'seo关键词', 'seo描述', '状态 1:待审核 2:审核通过 3:审核拒绝',
            '创建时间 格式 2024/12/16 10:07:00', '更新时间', '品牌ID', '绑定的属性id',
            '产品logo', 'PDF工程图', 'PDF产品图', '2D图', '3D图', 'SGS图', '承诺书',
            '价格区间', '替代料 名称用||间隔 如|sku0001|sku00002|', '备注',
            '材质', '是否品牌', '是否线材', '多PIN'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // 5. 填充数据
        $row = 2;
        foreach ($data as $item) {
            // 特殊字段处理
            $processed = [
                $item['sku'],
                $item['seller_id'],
                $item['name'],
                $item['sub_name'],
                $item['osku'],
                $this->formatCategory($item['cate_id'], $item['cate_pid']),
                $item['unit'],
                $this->formatImages($item['slider_image']),
                $item['sales'],
                $item['views'],
                $item['collects'],
                $this->formatPrice($item['price']),
                $item['cost_price'],
                $item['original_price'],
                $item['spu'],
                $item['stock'],
                $item['moq'],
                $item['weight'],
                $item['volume'],
                $item['is_show'],
                $item['is_hot'],
                $item['is_recommend'],
                $item['is_new'],
                $item['is_del'],
                $item['seo_title'],
                $item['seo_keywords'],
                $item['seo_desc'],
                $item['status'],
                $this->formatDateTime($item['create_time']),
                $this->formatDateTime($item['update_time']),
                $item['brand_id'],
                $item['gid'],
                $this->formatFileUrl($item['logoimg']),
                $this->formatFileUrl($item['epdf']),
                $this->formatFileUrl($item['ppdf']),
                $this->formatFileUrl($item['img2d']),
                $this->formatFileUrl($item['img3d']),
                $this->formatFileUrl($item['sgsimg']),
                $this->formatFileUrl($item['comimg']),
                $this->formatPriceRange($item['listprice']),
                $this->formatRsku($item['rsku']),
                $item['beizhu'],
                $item['caizhi'],
                $item['isbrand'],
                $item['isxian'],
                $this->formatPin($item['pin'])
            ];

            // 逐列处理保证格式
            $col = 'A';
            foreach ($processed as $value) {
                $sheet->setCellValueExplicit($col . $row, $value, DataType::TYPE_STRING);
                $col++;
            }
            $row++;
        }


        // 6. 设置列格式
        $this->setColumnFormats($sheet, $row);

        // 7. 保存文件
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);


        $this->updateTask($taskId, [
            'progress' => 20
        ]);

        return $filename;
    }

    private function collectFiles($goodsIds, $tempDir)
    {
        $files = [];
        $goodsList = Db::name('goods')
            ->whereIn('id', $goodsIds)
            ->field('id,logoimg,epdf,ppdf,img2d,img3d,sgsimg,comimg,slider_image')
            ->select();

        foreach ($goodsList as $goods) {
            foreach ([
                         'logoimg', 'epdf', 'ppdf',
                         'img2d', 'img3d', 'sgsimg', 'comimg'
                     ] as $field) {
                if (empty($goods[$field])) continue;

                // 获取原始相对路径（示例：files/20250314/filename.jpg）
                $relativePath = ltrim(str_replace('/storage/', '', $goods[$field]), '/');

                // 构建完整源路径
                $sourcePath = Filesystem::disk('public')->path($relativePath);

                if (!file_exists($sourcePath)) {
                    Log::error("文件不存在: {$sourcePath}");
                    continue;
                }

                // 在临时目录创建相同目录结构
                $destPath = $tempDir . '/' . $relativePath;
                $destDir = dirname($destPath);

                if (!is_dir($destDir)) {
                    mkdir($destDir, 0755, true); // 递归创建目录
                }

                if (!copy($sourcePath, $destPath)) {
                    Log::error("文件复制失败: {$sourcePath} => {$destPath}");
                    continue;
                }
                // 记录相对路径用于ZIP打包
                $files[] = [
                    'local_path' => $destPath,
                    'zip_path' => $relativePath // 保持原始目录结构
                ];

                if (!empty($goods['slider_image'])) {
                    $sliderImages = json_decode($goods['slider_image'], true);
                    foreach ($sliderImages as $index => $imageUrl) {
                        $this->processSliderImage($imageUrl, $tempDir, $files, $index + 1);
                    }
                }


            }
        }


        return $files;
    }



    private function processSliderImage($imageUrl, $tempDir, &$files)
    {
        try {
            // 解析URL路径（示例：http://www.qd.com/storage/local/20241120/xxx.jpg）
            $parsedUrl = parse_url($imageUrl);
            $urlPath = ltrim($parsedUrl['path'], '/');

            // 转换URL路径为存储路径（去除/storage前缀）
            $relativePath = preg_replace('/^storage\//', '', $urlPath);

            $sourcePath = Filesystem::disk('public')->path($relativePath);
            $destPath = $tempDir . '/slider_images/' . $relativePath;

            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            $fileInfo = [
                'source' => $sourcePath,
                'dest' => $destPath,
                'zip_path' => str_replace($tempDir . '/', '', $destPath),

            ];

            if (copy($sourcePath, $destPath)) {

                $files[] = $fileInfo;

            }

            return $files;

        } catch (\Exception $e) {
            Log::error("处理轮播图失败：{$imageUrl}，错误：" . $e->getMessage());
        }
    }


    private function createZip($tempDir, $files, $excelFile)
    {


        $zip = new \ZipArchive();
        $zipPath = $tempDir . '.zip';

        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            throw new \Exception('无法创建ZIP文件');
        }


        foreach ($files as $file) {
            // 按原始目录结构添加到ZIP
            if (isset($file['dest'])) {
                $zip->addFile($file['dest'], $file['zip_path']);
            } else {
                $zip->addFile($file['local_path'], $file['zip_path']);
            }
        }

        $zip->addFile($tempDir . '/' . $excelFile, $excelFile);

        // 添加目录空文件夹（可选）
        $this->addEmptyDirs($zip, $tempDir);

        $zip->close();
        return $zipPath;
    }

    private function addEmptyDirs($zip, $path, $parent = '')
    {
        $dirs = array_filter(glob($path . '/*'), 'is_dir');
        foreach ($dirs as $dir) {
            $dirName = $parent . basename($dir) . '/';
            $zip->addEmptyDir($dirName);
            $this->addEmptyDirs($zip, $dir, $dirName);
        }
    }

    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) return;

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->deleteDirectory("$dir/$file") : unlink("$dir/$file");
        }
        rmdir($dir);
    }

    private function formatCategory($cateId, $catePid = 0)
    {
        if (empty($cateId) && empty($catePid)) {
            return '';
        }
        return "{$cateId}|{$catePid}";
    }

    private function formatImages($json)
    {
        $images = json_decode($json, true) ?: [];
        return '["' . implode('","', $images) . '"]'; // 保持数组格式
    }

    private function formatPrice($value)
    {
        return number_format($value, 2, '.', '');
    }

    private function formatDateTime($value)
    {
        return date('Y/m/d H:i:s', strtotime($value));
    }

    private function formatFileUrl($path)
    {
        return $path ? $path : '';
    }

    private function formatPriceRange($json)
    {
        $data = json_decode($json, true) ?: [];
        $result = [];
        foreach ($data as $item) {
            $result[] = "{$item['num']}:{$item['price']}";
        }
        return implode(';', $result);
    }

    private function formatRsku($json)
    {
        $data = json_decode($json, true) ?: [];
        return '|' . implode('|', $data) . '|';
    }

    private function formatPin($json)
    {
        $data = json_decode($json, true) ?: [];
        $result = [];
        foreach ($data as $item) {
            $attrs = [];
            foreach ($item['attr'] as $attr) {
                $attrs[] = "{$attr['num']}={$attr['price']}";
            }
            $result[] = "{$item['name']}:{$item['no']}(" . implode(',', $attrs) . ")";
        }
        return implode(';', $result);
    }

    private function setColumnFormats($sheet, $row)
    {
        // 设置日期列格式
        $sheet->getStyle('Y2:Z' . ($row - 1))
            ->getNumberFormat()
            ->setFormatCode('yyyy/mm/dd hh:mm:ss');

        // 设置数值列格式
        $sheet->getStyle('L2:L' . ($row - 1))
            ->getNumberFormat()
            ->setFormatCode(NumberFormat::FORMAT_NUMBER_00);

        // 设置自动列宽
        foreach (range('A', 'AZ') as $col) {
            $sheet->getColumnDimension($col)
                ->setAutoSize(true);
        }


    }






}