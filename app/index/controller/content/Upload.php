<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
namespace app\index\controller\content;

use app\BaseController;
use think\facade\Filesystem;
use app\common\service\ExcleService;
use app\common\service\BomService;
use utils\SparkTools;

class Upload extends BaseController
{
    // 上传图片
    public function img()
    {
        $file = request()->file('file');


         $lay = input('param.lay',0);




        // 上传到本地服务器
        try {

            $imageConf = config('images');
            $extMap = explode('|', $imageConf['ext']);
            $mineMap = explode(',', $imageConf['acceptMime']);

            // 检测文件类型
            $mine = $file->getMime();
            if (!in_array($mine, $mineMap)) {
                return json(['code' => -2, 'data' => [], 'msg' => '只支持上传jpg|png|bmp|jpeg|gif类型图片']);
            }

            // 检测文件后缀
            $ext = $file->getOriginalExtension();
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '只支持上传jpg|png|bmp|jpeg|gif类型图片']);
            }
           if($lay == 1){
               $home = 'supply/'.session('home_user_id');
           }else{
               $home = 'home';
           }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile($home, $file);

            $url = request()->domain() . '/storage/' . $saveName;
            $url = str_replace('\\', '/', $url);

            // 检测图片的合法性
            if (!checkIllegal($url)) {
                unlink(app()->getRootPath() . 'public/storage/' . $saveName);
                return json(['code' => -4, 'data' => [], 'msg' => '错误的图片类型']);
            }

            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }
        } catch (\Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }
       if ($lay==1){
           return json(['code' => 0, 'data' => ['src' => $url], 'msg' => '上传成功']);
       }else{
           return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
       }

    }
    // 上传图片
    public function fileExcel()
    {
        $file = request()->file('file');
        // 上传到本地服务器
        try {

            $imageConf = config('images');
            $extMap = explode('|', $imageConf['excel_ext']);


            // 检测文件类型
            $mine = $file->getMime();
           //原文件名
            $oname =  $file->getOriginalName() ;




            // 检测文件后缀
            $ext = $file->getOriginalExtension();

            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '只支持上传jpg|png|bmp|jpeg|gif类型图片']);
            }

            // 存到本地
            $saveName = Filesystem::disk('public')->putFile('bom', $file);




            $url = request()->domain() . '/storage/' . $saveName;
            $url = str_replace('\\', '/', $url);

            // 检测excel的合法性
            if (!checkIllegal($url)) {
                unlink(app()->getRootPath() . 'public/storage/' . $saveName);
                return json(['code' => -4, 'data' => [], 'msg' => '错误的图片类型']);
            }

            $encode = $imageConf['encode'];
            $url = app()->getRootPath() . 'public/storage/' . $saveName;

            $bomService = new BomService();
            $bh = $bomService->bomTemp($oname,$url);
            $url = $bh;

        } catch (\Exception $e) {

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }

        return json(['code' => 0, 'data' => ['url' => $url], 'msg' => '上传成功']);
    }

    // 上传图片
    public function file()
    {
        $file = request()->file('file');


        $lay = input('param.lay',0);




        // 上传到本地服务器
    
        try {
 
            $imageConf = config('images');
            $extMap = explode('|', $imageConf['files']);
          


            // 检测文件后缀
            $ext = $file->getOriginalExtension();
            if (!in_array($ext, $extMap)) {
                return json(['code' => -3, 'data' => [], 'msg' => '只支持上传xlsx|csv|xls|mp4|jpg|png|bmp|jpeg|gif|pdf|zip|docx|doc类型']);
            }
            if($lay == 1){
                $home = 'supply/'.session('home_user_id');
            }else{
                $home = 'home';
            }

            $size =  formatBytes($file->getSize()) ;
            $oname =  $file->getOriginalName();



            // 存到本地
            $saveName = Filesystem::disk('public')->putFile($home, $file);

            $url = request()->domain() . '/storage/' . $saveName;
            $url = str_replace('\\', '/', $url);

            // 检测图片的合法性
            if (!checkIllegal($url)) {
                unlink(app()->getRootPath() . 'public/storage/' . $saveName);
                return json(['code' => -4, 'data' => [], 'msg' => '错误的图片类型']);
            }

            $storeWay = getConfByType('store')['store_way'];
            if ($storeWay != 'local') {
                $url = SparkTools::storeOSS($storeWay, $file, $saveName);
            }
            
            
        } catch (\Exception $e) {
       

            return json(['code' => -1, 'data' => [], 'msg' => $e->getMessage()]);
        }
        if ($lay==1){
            return json(['code' => 0, 'data' => ['src' => $url], 'msg' => '上传成功']);
        }else{
            return json(['code' => 0, 'data' => ['url' => $url,'name'=>$oname,'size'=>$size,'type'=>$ext], 'msg' => '上传成功']);
        }

    }
}