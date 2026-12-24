<?php
use app\merchant\controller\Base;
namespace app\merchant\controller\goods;

use think\facade\Request;
use think\Response;
use app\merchant\service\ImportService;
use think\facade\Filesystem;
use app\common\model\goods\Goods;



class Import  extends Base
{
    protected $service;
    protected $validate;

    public function __construct(ImportService $service)
    {

        $this->service = $service;



    }


    public function excel(){
        $headers =  getallheaders();
        $authHeader = '';

        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        }

        return $authHeader;
    }

    /**
     * 上传Excel文件
     * @return Response
     */
    public function uploadExcel()
    {

        $id = input('param.id',0);

        try {
            // 验证参数


            $file = Request::file('file');
            $userId = Request::middleware('user_id', 0);




            // 保存临时文件
            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);

            // 处理导入
            $result = $this->service->processExcelImport($filePath, $userId);

            return json([
                'code' => 0,
                'msg' => 'Excel解析成功',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return json([
                'code' => 500,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 上传关联文件
     * @return Response
     */

    public function uploadFiles()
    {
        try {
            $file = Request::file('file');
            if (!$file) {
                throw new Exception('请选择上传文件');
            }

            $importId = Request::post('import_id');
            $field = Request::post('field');
            $goodsId = Request::post('goods_id', 0);
            $originalUrl = Request::post('original_url', '');

            // 简单参数验证
            if (empty($field) || $goodsId <= 0) {
                throw new Exception('参数不完整');
            }

            // 处理非HTTP路径（如直接上传本地文件）
            if (!str_starts_with($originalUrl, 'http')) {
                $savePath = 'goods/' . date('Ym');
                $filename = Filesystem::disk('public')->putFile($savePath, $file);
                $fileUrl = '/storage/' . $filename;

                // 手动构建结果数组，模拟uploadFile的返回结构
                $result = [
                    'field_name' => $field,
                    'file_url' => $fileUrl,
                    'goods_id' => $goodsId
                ];

//                add_watermark($filename, [
//                    'watermark_text' => '版权所有 © 2023',
//                    'text_color' => '#FF0000',
//                    'position' => 'bottom-right',
//                    'text_size' => 40
//                ]);


               add_watermark($filename, [
                    'watermark_type' => 'image',
                    'watermark_image' =>  app()->getRootPath().'/public/statics/home/default/image/logo.png',
                    'position' => 'center',
                    'opacity' => 50
                ]);

                // 更新商品信息
                $goods = Goods::find($goodsId);
                if (!$goods) {
                    throw new Exception('商品不存在');
                }

                if ($field === 'slider_image') {
                    // 处理轮播图
                    $currentImages = json_decode($goods->slider_image, true) ?: [];
                    $currentImages[] = $fileUrl;
                    $goods->slider_image = json_encode(array_unique($currentImages));
                } else {
                    $goods->$field = $fileUrl;
                }

                if (!$goods->save()) {
                    throw new Exception('商品信息更新失败');
                }

                return json([
                    'code' => 0,
                    'msg' => '文件上传成功',
                    'data' => $result
                ]);
            }

            // HTTP文件走正常流程
            if (empty($importId)) {
                throw new Exception('导入ID不能为空');
            }

            $result = $this->service->uploadFile(
                $file,
                $importId,
                $field,
                $goodsId,
                $originalUrl
            );

            return json([
                'code' => 0,
                'msg' => '文件上传成功',
                'data' => $result
            ]);

        } catch (\Exception $e) {



            return json([
                'code' => -1,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }
    /**
     * 完成导入
     * @return Response
     */
    public function confirmImport()
    {
        try {
            $importId = Request::post('import_id');
            $userId = Request::middleware('user_id', 0);

            $result = $this->service->completeImport($importId);

            return json([
                'code' => 0,
                'msg' => '导入完成',
                'data' => [
                    'import_id' => $result['import_id'],
                    'success_count' => $result['success_count'],
                    'created_count' => $result['created_count'],
                    'updated_count' => $result['updated_count'],
                    'pending_files' => $result['pending_files'],
                    'task_id' => $result['task_id']
                ]
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 500,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }



    /**
     * 上传文件夹
     * @return Response
     */
    public function uploadFolder()
    {
        $file = request()->file('file');
        if (!$file) {
            return json(['code' => -1, 'msg' => '请上传文件']);
        }




        try {
            $userId = Request::middleware('user_id', 0);


            $saveName = Filesystem::putFile('temp', $file);
            $filePath = Filesystem::path($saveName);





            // 处理导入
            $result = $this->service->processFolderImport($filePath, $userId);

//            return json([
//                'code' => 0,
//                'msg' => '上传成功',
//                'data' => $result
//            ]);
            // 处理完成后返回
            return json([
                'code' => 0,
                'msg' => '处理完成',
                'data' => [
                    'import_id' => $result['import_id'],
                    'pending_files' => $result['pending_files'],
                    'status' => 'completed', // 明确返回状态
                    'success_count'=> $result['success_count'],
                    'processed' => true      // 添加处理完成标志
                ]
            ]);


        } catch (\Exception $e) {
            return json([
                'code' => -1,
                'msg' => $e->getMessage(),
                'data' => []
            ]);
        }
    }

    /**
     * 获取导入进度
     * @param string $importId 导入ID
     * @return array
     */
    public function getImportProgress(string $importId): array
    {
        $task = ImportTask::where('import_id', $importId)->find();
        if (!$task) {
            return ['status' => 'error', 'message' => '任务不存在'];
        }

        return [
            'status' => $task->status,
            'progress' => $task->getProgressPercentage(),
            'processed' => $task->success_count,
            'total' => $task->total_count,
            'details' => $task->pending_files
        ];
    }

}