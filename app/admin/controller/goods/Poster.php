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
namespace app\admin\controller\goods;


use app\admin\service\PosterService;
use think\facade\View;

class Poster extends Base


{
    /**
     * 获取列表
     */
    public function index(PosterService $posterService)
    {


        $list = $posterService->getPosterList(input('get.'));

        return jsonReturn(0, 'success',  $list['data']  );
    }

    public function add(PosterService $posterService){
        if (request()->isPost()) {

            return json($posterService->addPoster(input('post.'), 'add'));
        }

        return jsonReturn(0, 'success', $posterService->getPoster());

    }

    /**
     * 编辑
     */
    public function edit(posterService $posterService)
    {
        if (request()->isPost()) {

            return json($posterService->editPoster(input('post.'), 'edit'));
        }

        return json($posterService->getEditPoster(input('param.id')));
    }


    /**
     * 删除
     */
    public function del(PosterService $posterService)
    {
        return json($posterService->delPoster(input('param.id')));
    }


    public function ajaxposter(PosterService $posterService){

        $type = input('param.type');

        if($type == 1){
            $cateid = input('param.cate_id');
            $id = $cateid['0'];

        }else{
            $id = input('param.id');
        }

        return json($posterService->getPosterType($id,$type));


    }

    public function poster(PosterService $posterService){


        $type = input('param.type');
        $id = input('param.id');
        $page =input('param.page',1);
        $limit =input('param.limit',63);

       if($type != 3){
           if(is_array($id)){
               $id = $id[0];
           }

       }



        return json($posterService->getPosterType($id,$type,$page,$limit));
   }

    public function getInfoCate(PosterService $posterService){
        $id = input('param.id');
        $limit = input('param.limit',63);
       if( count($id) >1 ){
           $id = $id[1];
       }
        return json($posterService->getCate($id,$limit));

    }

    public function getInfoSeller(PosterService $posterService){
        $id = input('param.id');
        $limit = input('param.limit',56);

        return json($posterService->getSeller($id,$limit));

    }


    public function getproduct(PosterService $posterService){
          $page = input('param.page');
          $limit = input('param.pageSize');
          $sku = input('param.sku','');

        return json(  $posterService->getProducts($page,$limit,$sku) );

    }

    public function batchSave()
    {
        $params = input('post.');
        $files = request()->file('files');

        if (empty($files)) {
            return json(['code' => -1, 'msg' => '没有上传文件']);
        }

        $posterService = new PosterService();
        $result = $posterService->batchSavePoster($params, $files);

        return json($result);
    }






}
