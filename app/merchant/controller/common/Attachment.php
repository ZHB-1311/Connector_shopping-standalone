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
use app\merchant\controller\Base;
namespace app\merchant\controller\common;

use app\admin\controller\Base;
use app\common\model\goods\Poster;
use app\common\model\system\ComImages;
use think\facade\App;
use think\facade\Filesystem;
use utils\SparkTools;

class Attachment extends Base
{
    protected $sellerBase;

    public function initialize()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));






    }

    /**
     * 资源管理中的上传图片
     */
    public function upload()
    {
        $file = request()->file('file');
        $cateId = input('param.cate_id', 0);


        // 上传到本地服务器
        try {

            $imageConf = config('images2');
            // 图片 + 商品资料附件（PDF/CAD/3D/Office/压缩包）统一白名单
            $extMap = array_map('strtolower', explode('|', $imageConf['ext']));
            if (!empty($imageConf['files'])) {
                $extMap = array_unique(array_merge($extMap, array_map('strtolower', explode('|', $imageConf['files']))));
            }

            // 检测文件后缀（不再按 MIME 卡：PDF/CAD 等非图片资料的 MIME 不固定）
            $ext = strtolower($file->getOriginalExtension());
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '不支持的文件类型：' . $ext]);
            }

            $imageModel = new ComImages();
            $has = $imageModel->checkImageExist($file->hash(),$this->sellerBase['seller_id']);
            if ($has['code'] != 0) {
                return json($has);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('local', $file);
            $url = request()->domain() . DS . 'storage' . DS . $saveName;
            $url = str_replace('\\', '/', $url);
            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }

            // 存储入库
            $sourceId = $imageModel->insertGetId([
                'seller_id' => $this->sellerBase['seller_id'],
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
           //   Image::water(app()->getRootPath() . 'public/storage/' . $saveName);
        } catch (\Exception $e) {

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
            $res = $imageModel->delByWhere([
                'id' => $sourceId,
                'seller_id' => $this->sellerBase['seller_id'],
            ]);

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

            $extMap = explode('|', config('images.video_ext'));

            // 检测文件后缀
            $ext = $file->getOriginalExtension();
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '上传视频类型有误']);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('video', $file);
            $url = request()->domain() . DS . 'storage' . DS . $saveName;
            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }

        } catch (\Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }

    /**
     * 上传其他资源
     */
    public function uploadOtherFile()
    {
        set_time_limit(0);
        $file = request()->file('file');
        // 上传到本地服务器
        try {

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('other', $file);

        } catch (\Exception $e) {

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

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('files', $file);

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
        $dname =   DS . 'storage' . DS . 'poster' . DS . 'files' . DS . date('Ymd', time()) . DS . $name . '.jpg';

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
            'sid' =>  $this->sellerBase['seller_id'],
        ];


        $poster->insertOne($pams);

        $comi = [
            'seller_id' =>  $this->sellerBase['seller_id'],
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
}