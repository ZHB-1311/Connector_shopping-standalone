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

use app\admin\controller\Base;
namespace app\admin\controller\system;
use app\common\model\goods\Poster;
use app\common\model\system\ComImages;
use app\common\model\goods\Goods;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\GoodsRuleTpl;
use Exception;
use think\facade\App;
use think\facade\Filesystem;
use think\response\Json;
use utils\SparkTools;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Font;
use think\facade\Db;

class Attachment extends Base
{
    /**
     * 资源管理中的上传图片
     */
    public function upload()
    {
        $file = request()->file('file');
        $cateId = input('param.cate_id', 0);

        // 上传到本地服务器
        try {

            $imageConf = config('images');
            // 图片/附件：除图片外还放行 config/images.php 的 files 白名单
            // （PDF、CAD/3D 工程图、压缩包、Office），后缀比较不区分大小写
            $extMap = array_map('strtolower', explode('|', $imageConf['ext']));
            if (!empty($imageConf['files'])) {
                $extMap = array_unique(array_merge($extMap, array_map('strtolower', explode('|', $imageConf['files']))));
            }
            $mineMap = explode(',', $imageConf['acceptMime']);

            // 检测文件类型
            // $mine = $file->getMime();
            // if (!in_array($mine, $mineMap)) {
            //     return json(['code' => -2, 'data' => [], 'msg' => '上传图片类型有误']);
            // }

            // 检测文件后缀
            $ext = strtolower($file->getOriginalExtension());
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '不支持的文件类型：' . $ext]);
            }

            $imageModel = new ComImages();
            $has = $imageModel->checkImageExist($file->hash());
            if ($has['code'] != 0) {
                return json($has);
            }

            // 存到本地
           // $saveName = Filesystem::disk('public')->putFile('local', $file);
           $originalName =$file->getOriginalName();
              $saveName = Filesystem::disk('public')->putFileAs('files'. DS . date('Ymd', time()), $file,  $originalName);
            $url = request()->domain() . DS . 'storage' . DS . $saveName;
            $url = str_replace('\\', '/', $url);
            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }

            // 存储入库
            $sourceId = $imageModel->insertGetId([
                'cate_id' => $cateId,
                'name' => $file->getOriginalName(),
                'sha1' => $file->hash(),
                'url' => $url,
                'path' => app()->getRootPath() . 'public' . DS . 'storage' . DS . $saveName,
                'ext' => $ext,
                'folder' => 'local' . DS . date('Ymd'),
                'type' => $storeWay,
                'create_time' => date('Y-m-d H:i:s')
            ]);

            // 添加水印
            // Image::water(app()->getRootPath() . 'public/storage/' . $saveName);
        } catch (Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }

    /**
     * 删除图片
     */
    public function del()
    {
        if (request()->isAjax()) {

            $sourceId = input('param.id');
            $path = input('param.path');

            $imageModel = new ComImages();
            $res = $imageModel->delById($sourceId);

            @unlink($path);

            return json($res);
        }
    }

    /**
     * 上传 商品video
     * TODO 后面扩展成分片上传
     */
    public function uploadFile()
    {
        set_time_limit(0);
        $file = request()->file('file');

        // 上传到本地服务器
        try {

            $extMap = array_map('strtolower', explode('|', config('images.video_ext')));

            // 检测文件后缀（统一转小写，避免 .MP4 之类绕过）
            $ext = strtolower($file->getOriginalExtension());
            if (!in_array($ext, $extMap, true)) {
                return json(['code' => -3, 'data' => [], 'msg' => '上传视频类型有误']);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('video', $file);
            $url = request()->domain() . DS . 'storage' . DS . $saveName;
            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }

        } catch (Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }

    /**
     * 上传其他资源
     * @return Json
     */
    public function uploadOtherFile()
    {
        set_time_limit(0);
        $file = request()->file('file');
        // 上传到本地服务器
        try {

            // 只允许压缩包/文档类，防止 .php/.phtml/.phar 等脚本写进 storage
            $ext = strtolower($file->getOriginalExtension());
            $allowExt = ['zip', 'rar', '7z', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];
            if (!in_array($ext, $allowExt, true)) {
                return json(['code' => -3, 'data' => [], 'msg' => '不支持的文件类型：' . $ext]);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('other', $file);

        } catch (Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => [
            'url' => App::getRootPath() . 'public' . DS . 'storage' . DS . $saveName,
            'name' => rtrim($file->getOriginalName(), '.zip')
        ], 'msg' => '上传成功']);
    }


    /**
     * 资源管理中的上传文件
     */
    public function uploadAllFile()
    {
        $file = request()->file('file');
        // 上传到本地服务器
        try {

            // 资源管理上传：只放行图片/文档/压缩包，防止脚本文件落到 storage
            $ext = strtolower($file->getOriginalExtension());
            $allowExt = ['zip', 'rar', '7z', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
            if (!in_array($ext, $allowExt, true)) {
                return json(['code' => -3, 'data' => [], 'msg' => '不支持的文件类型：' . $ext]);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('files', $file);

            $url = DS . 'storage' . DS . $saveName;

            $url = str_replace('\\', '/', $url);


        } catch (Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }
    
    
    /**
     * 资源管理中的上传文件
     */
      public function uploadAllFile1()
    {
        $file = request()->file('file');

        // 上传到本地服务器
        try {
            // 与 uploadAllFile 一致：只放行图片/文档/压缩包，避免脚本文件落盘
            $ext = strtolower($file->getOriginalExtension());
            $allowExt = ['zip', 'rar', '7z', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
            if (!in_array($ext, $allowExt, true)) {
                return json(['code' => -3, 'data' => [], 'msg' => '不支持的文件类型：' . $ext]);
            }

            // 获取原文件名
            $originalName = $file->getOriginalName();

            // 使用原名上传文件
            $saveName = Filesystem::disk('public')->putFileAs('files'. DS . date('Ymd', time()), $file,  $originalName);



            $url = DS . 'storage' . DS . $saveName;
            $url = str_replace('\\', '/', $url);

        } catch (Exception $e) {
            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }


    public function uploadPoster()
    {
        $file = request()->file('file');
        // 上传到本地服务器
        try {
            $imageConf = config('images');
            $mineMap = explode(',', $imageConf['acceptMime']);
            // 检测文件类型
            $mine = $file->getMime();
            if (!in_array($mine, $mineMap)) {
                return json(['code' => -2, 'data' => [], 'msg' => '上传图片类型有误']);
            }


            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('poster', $file);

            $url = DS . 'storage' . DS . $saveName;

            $url = str_replace('\\', '/', $url);


        } catch (Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }


    /**
     * 期刊海报/封面直传本地（素材库停用后的专用入口）
     * 落盘 public/storage/new_poster/<期刊名称>/<原文件名>，同名自动加 _1/_2 后缀，绝不覆盖已有海报；
     * 不写 sp_com_images，只返回可直接存进 sp_journal.address 的相对地址 /storage/new_poster/...
     */
    public function uploadPosterLocal()
    {
        $file = request()->file('file');
        if (!$file) {
            return json(['code' => -1, 'data' => [], 'msg' => '请选择要上传的图片']);
        }

        try {
            // 只放行图片后缀（config/images.php 的 ext），避免上传可执行文件
            $extMap = array_map('strtolower', explode('|', config('images.ext')));
            $ext = strtolower($file->getOriginalExtension());
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '只支持图片：' . $ext]);
            }

            // 用原文件名保存，线上文件名和运营上传时的名字一致，方便按名字找人
            $base = pathinfo($file->getOriginalName(), PATHINFO_FILENAME);
            // 去掉路径分隔符与文件名非法字符，防止拼出 ../ 越出目录
            $base = preg_replace('/[\\\\\\/\\:*?"<>|\x00-\x1f]+/u', '_', $base);
            // 中文名被过滤成空串时用时间戳兜底
            if ($base === '') {
                $base = md5(microtime(true));
            }

            // 按期刊分目录：传了 jid 就以库里的期刊名为准，没保存过的新期刊用前端传的 jname
            $jid = (int)input('param.jid', 0);
            $jname = (string)input('param.jname', '');
            if ($jid > 0) {
                // 查库拿名字，避免前端表单改名后与目录不一致
                $row = Db::name('journal')->where('id', $jid)->field('name')->find();
                if (!empty($row['name'])) {
                    $jname = (string)$row['name'];
                }
            }
            // 目录名清洗 + 确保目录存在（期刊名可能含特殊字符）
            $folder = ensurePosterDir($jname, $jid);
            $dir = 'new_poster' . DS . $folder;
            $absDir = app()->getRootPath() . 'public' . DS . 'storage' . DS . 'new_poster' . DS . $folder;

            // 同名不覆盖：依次尝试 a.jpg、a_1.jpg、a_2.jpg
            $filename = $base . '.' . $ext;
            $i = 1;
            while (is_file($absDir . DS . $filename)) {
                $filename = $base . '_' . $i . '.' . $ext;
                $i++;
            }

            $saveName = Filesystem::disk('public')->putFileAs($dir, $file, $filename);
            // 返回 /storage/new_poster/... 相对地址，和水印/缩略图服务、sp_journal.address 口径一致
            $url = str_replace(DS, '/', DS . 'storage' . DS . $saveName);

            return json(['code' => 0, 'data' => ['url' => $url, 'name' => $filename], 'msg' => '上传成功']);
        } catch (Exception $e) {
            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }
    }


    public function uploadImg()
    {

        $modelFile = app()->getRootPath() . 'public' . DS . 'storage' . DS . 'poster';
        $base64String = input('param.canvasData', '');
        $type = input('param.type', 1);
        $id = input('param.id', 1);
        $pname = input('param.name', '');
        $note = input('param.note', '');

        $ofile = $modelFile . DS . 'poster.jpg';
        $name = md5(microtime(true));

        $nfile = $modelFile . DS . 'files' . DS . date('Ymd', time());

        if (!is_dir($nfile)) {
            mk_dir($nfile);
        }

        $saveName = $nfile . DS . $name . '.jpg';

        copy($ofile, $saveName);
        $dname = DS . 'storage' . DS . 'poster' . DS . 'files' . DS . date('Ymd', time()) . DS . $name . '.jpg';

        list($t, $data) = explode(';', $base64String);
        list(, $data) = explode(',', $data);
        $data = base64_decode($data);

        file_put_contents($saveName, $data);


        if ($type == 1) {
            $cate_id = $id;

        }

        if ($type == 2) {
            $seller_id = $id;
        }
        $poster = new Poster();
        $pams = [
            'name' => $pname,
            'cate_id' => isset($cate_id) ? $cate_id : 0,
            'desc1' => $name,
            'pic' => $dname,
            'create_time' => now(),
            'update_time' => now(),
            'seller_id' => isset($seller_id) ? $seller_id : 0,
            'seo_title' => $pname,
            'seo_desc' => $pname,
            'seo_keywords' => $pname,
            'ord' => 1,
            'sha1' => sha1($saveName),
            'is_recommend' => 1,
            'note' => $note,
            'status' => 1,
            'type' => $type,
            'sid' => 0,
        ];


        $poster->insertOne($pams);

        $comi = [
            'seller_id' => 0,
            'cate_id' => 14,
            'name' => $pname,
            'sha1' => sha1($saveName),
            'url' => request()->domain() . $dname,
            'path' => $saveName,
            'ext' => 'jpeg',
            'folder' => 'poster' . DS . 'files' . DS . date('Ymd', time()),
            'type' => 'poster',
            'create_time' => now(),
        ];
        $comImages = new ComImages();
        $comImages->insertOne($comi);


    }
/*
    public function uploadAllExcel()
    {
        $modelFile = app()->getRootPath() . 'public' . DS;
        $file = request()->file('file');
        $saveName = Filesystem::disk('public')->putFile('excel', $file);
        $url = $modelFile . DS . 'storage' . DS . $saveName;
        // echo  $url =$modelFile. str_replace('\\', '/', $url);
        $reader = IOFactory::createReaderForFile($url);
        $PHPExcel = $reader->load($url);
        $sheet = $PHPExcel->getActiveSheet();
        $array = [];


        $goodsCate = new GoodsCate();
        $data = [];

        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            foreach ($cellIterator as $k => $cell) {
                if ($cell->getRow() > 1) {
                    if ($cell->getRow() == 2) {
                        $data[$k] = trim($cell->getValue());
                    }


                    //   if ($k == 'D') {
                    $array[$data[$k]][] = $cell->getValue();
                    //   print_r($cell->getValue());
                    //   }
                }

            }
        }

        $keys = array_keys($array);
        $rows = array_map(null, ...array_values($array));
        array_shift($rows); // 移除首行（如需保留标题行则删除此行）

        $result = array_map(
            function ($row) use ($keys) {
                // 将 null 转换为空字符串
                $processedRow = array_map(
                    fn($value) => $value ?? '',
                    $row
                );
                return array_combine($keys, $processedRow);
            },
            $rows
        );
        foreach ($result as $k => $v) {
            $goods = new Goods();
            $rule = new GoodsRule();


            $isid = $goods->where(['sku' => $v['sku']])->find();

            if ($isid) { //更新
                //  $goods->where( ['sku'=>$v['sku'] ] )->save($v);
            } else { //新增
              //   $img = $v['slider_image'];
                $catid = $v['cate_id'];
                $ca = explode('|', $catid);
                if (!isset($ca[1])) {
                    $ca[1] = 0;
                }

                unset($v['cate_id']);
                $v['cat_id'] = $ca[0];

               $goods->save($v);

                 $goods_id =  $goods->id;
                 $goodsCateRelation = new GoodsCateRelation();
                 $catearray['goods_id'] = $goods_id;
                 $catearray['cate_id'] = $ca[0];
                 $catearray['cate_pid'] = $ca[1];
                 $catearray['create_time'] =  date('Y-m-d H:i:s');
                 $catearray['seller_id'] = $v['seller_id'];
                 $goodsCateRelation->save($catearray);

//              if($ca[1]>0){
//                     $catearray1['goods_id'] = $goods_id;
//                     $catearray1['cate_id'] = $ca[0];
//                     $catearray1['cate_pid'] = 0;
//                     $catearray1['create_time'] =  date('Y-m-d H:i:s');
//                     $catearray1['seller_id'] = $v['seller_id'];
//                     $goodsCateRelation->save($catearray1);
//                }




                $ruela['seller_id'] = $v['seller_id'];
                $ruela['cid'] = $ca[0];
                $ruela['brand_id']=$v['brand_is'];
                $ruela['goods_id']=$goods_id;
                $rule->save($ruela);


            }

        }


        @unlink($url);
        return json(['code' => 0, 'msg' => '添加成功']);

    }  */

    public function uploadAllExcel()
    {
        try {
            $file = request()->file('file');
            if (!$file) {
                throw new \Exception('请选择上传文件');
            }

            // 保存文件
            $saveName = Filesystem::disk('public')->putFile('excel', $file);
            $filePath = app()->getRootPath() . 'public/storage/' . $saveName;

            $reader = IOFactory::createReaderForFile($filePath);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();

            Db::startTrans();

            // 获取有效字段名（第二行）
            $fieldNames = [];
            foreach ($sheet->getRowIterator(2) as $row) { // 从第二行开始
                foreach ($row->getCellIterator() as $cell) {
                    $fieldNames[] = trim($cell->getValue());
                }
                break; // 只取第二行字段名
            }

            // 验证必要字段是否存在
            $requiredFields = ['sku', 'seller_id'];
            foreach ($requiredFields as $field) {
                if (!in_array($field, $fieldNames)) {
                    throw new \Exception("缺少必要字段: {$field}");
                }
            }

            // 处理数据行（从第三行开始）
            foreach ($sheet->getRowIterator(3) as $row) {

                $rowData = [];
                $cellIndex = 0; // 显式追踪列索引

                foreach ($row->getCellIterator() as $cell) {
                    $fieldName = $fieldNames[$cellIndex] ?? null;
                    if ($fieldName) {
                        $rowData[$fieldName] = $cell->getFormattedValue();
                    }
                    $cellIndex++;
                }

                // 关键检查：确保sku存在
//                if (!isset($rowData['sku']) || empty($rowData['sku'])) {
//                    throw new \Exception("第{$row->getRowIndex()}行缺少sku值");
//                }




                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);

                // 构建数据字典
                foreach ($cellIterator as $index => $cell) {
                    $fieldName = $fieldNames[$index] ?? null;
                    if ($fieldName) {
                        $rowData[$fieldName] = $cell->getFormattedValue();
                    }
                }

                // 基础数据清洗
                $dbData = $this->processBaseData($rowData);

                // === 商品主表操作 ===
                $goods = Goods::where('sku', $dbData['sku'])->find();

                if ($goods) {
                    // 存在则更新
                    $goods->save($dbData);
                } else {
                    // 不存在则创建
                    $goods = new Goods();
                    $goods->save($dbData);
                }





                // === 处理分类关联 ===
                $this->processCategoryRelation(
                    $goods->id,
                    $dbData['seller_id'],
                    $this->parseCategory($dbData['cate_id'] ?? '')
                );

                // === 处理商品规则 ===
                $cateInfo = $this->parseCategory($dbData['cate_id'] ?? '');
                $this->processGoodsRule(
                    $goods->id,
                    $dbData['seller_id'],
                    $cateInfo['main'], // 从分类信息中获取主分类ID
                    $dbData['brand_id'] ?? 0
                );
            }

            Db::commit();
            return json(['code' => 0, 'msg' => '导入成功']);
        } catch (\Exception $e) {
            Db::rollback();
            return json(['code' => 500, 'msg' => '导入失败: '.$e->getMessage()]);
        } finally {
            @unlink($filePath);
        }
    }



    /**
     * 处理基础数据
     */
    private function processBaseData(array $rowData): array
    {
        // 处理JSON字段
        $jsonFields = ['slider_image', 'listprice', 'pin', 'rsku'];
        foreach ($jsonFields as $field) {
            if (!empty($rowData[$field])) {
                $rowData[$field] = $this->parseJsonField($rowData[$field], $field);
            }
        }

        // 处理数值类型
        $intFields = ['seller_id', 'sales', 'views', 'collects', 'stock', 'moq',
            'is_show', 'is_hot', 'is_recommend', 'is_new', 'is_del',
            'status', 'brand_id', 'gid', 'isbrand', 'isxian'];
        foreach ($intFields as $field) {
            $rowData[$field] = intval($rowData[$field] ?? 0);
        }

        // 处理浮点类型
        $floatFields = ['price', 'weight', 'volume'];
        foreach ($floatFields as $field) {
            $rowData[$field] = floatval($rowData[$field] ?? 0);
        }

        // 处理日期字段
        foreach (['create_time', 'update_time'] as $field) {
            if (!empty($rowData[$field])) {
                $rowData[$field] = $this->parseExcelDate($rowData[$field]);
            }
        }

        return $rowData;
    }

    /**
     * 解析分类信息（格式：主分类ID|子分类ID）
     */
    private function parseCategory(string $cateStr): array
    {
        $parts = explode('|', $cateStr);
        return [
            'main' => intval($parts[0] ?? 0),
            'sub'  => intval($parts[1] ?? 0)
        ];
    }

    /**
     * 处理分类关联关系
     */
    private function processCategoryRelation(int $goodsId, int $sellerId, array $cateInfo): void
    {
        // $cateInfo['main']=一级，$cateInfo['sub']=二级
        // 组装分类结构后统一生成 主末级/主一级/全量(cate_ids JSON)
        $main = (int) ($cateInfo['main'] ?? 0);
        $sub = (int) ($cateInfo['sub'] ?? 0);
        $cate = buildGoodsCateIds($sub > 0 ? [[$main, $sub]] : [[$main]]);

        if ($cate['cate_id'] > 0) {
            Goods::where('id', $goodsId)->update([
                'cate_id' => $cate['cate_id'],
                'cate_pid' => $cate['cate_pid'],
                'cate_ids' => $cate['cate_ids'],
            ]);
        }
    }

    /**
     * 处理商品规格规则
     */
    private function processGoodsRule(int $goodsId, int $sellerId, int $cateId, int $brandId): void
    {
        // sp_goods_rule 表已删除（原表为空壳，规则数据并入 sp_goods.skus），此处不再写库，保留方法签名以兼容调用方
    }

    private function getRuleTemplate(int $cateId): string
    {
        $template = GoodsRuleTpl::whereRaw("FIND_IN_SET(?, REPLACE(cid, '*', ''))", [$cateId])
            ->find();

        return $template ? json_encode($template->toArray()) : '[]';
    }

    /**
     * 解析JSON字段
     */
    private function parseJsonField(string $value, string $fieldName): string
    {
        try {
            $data = json_decode($value, true);

            // 特殊处理slider_image字段
            if ($fieldName === 'slider_image') {
                return json_encode(array_map(function($item) {
                    return str_replace('\\', '/', trim($item));
                }, $data));
            }

            return json_encode($data, JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode([]);
        }
    }

    /**
     * 解析Excel日期
     */
    private function parseExcelDate($value): string
    {
        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d H:i:s');
            } catch (\Exception $e) {
                return date('Y-m-d H:i:s');
            }
        }
        return date('Y-m-d H:i:s', strtotime($value));
    }



}