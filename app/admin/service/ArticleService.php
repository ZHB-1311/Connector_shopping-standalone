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
namespace app\admin\service;

use app\admin\validate\ArticleValidate;
use app\common\model\system\Article;
use app\common\model\system\ArticleCate;
use think\db\exception\DbException;
use think\exception\ValidateException;
use think\response\Json;

class ArticleService
{
    /**
     * 获取文章列表
     * @param array $param
     * @return array
     * @throws DbException
     */
    public function getList(array $param): array
    {
        $limit = $param['limit'];
        $title = $param['title'];
        $cate_id =  $param['cate_id']??0;

        $where = ['seller_id'=>0];

        if($cate_id>0){
            $where[] = ['cate_id', '=', $cate_id];
        }

        if (!empty($title)) {
            $where[] = ['title', 'like', '%' . $title . '%'];
        }


        $articleModel = new Article();
        $list = $articleModel->with('cateInfo')->where($where)->order('pos desc , sort desc , id desc')->paginate($limit);

        return dataReturn(0, 'success', $list);
    }

    /**
     * 拖拽保存排序：用本页顺序替换全局顺序后整体重排 sort，保证跨页相对顺序稳定
     */
    public function saveSort(array $ids, int $cateId, int $page, int $limit): array
    {
        // 参数不完整就不处理，避免误写全表
        if (empty($ids) || $cateId <= 0 || $page < 1 || $limit < 1) {
            return dataReturn(-1, '参数错误');
        }
        $model = new Article();
        // 查出本分类当前完整顺序（与后台列表同序）
        $all = $model->where('seller_id', 0)->where('cate_id', $cateId)
            ->order('pos desc , sort desc , id desc')->column('id');
        // 算出本页在全局的起始位置
        $offset = ($page - 1) * $limit;
        // 用本页新顺序替换对应区间
        array_splice($all, $offset, count($ids), array_map('intval', $ids));
        // 开启事务，整批要么全成功要么全回滚
        $model->startTrans();
        try {
            // 越靠前 sort 越大，与 ORDER BY sort desc 一致
            $n = count($all);
            foreach ($all as $i => $id) {
                $model->where('id', (int)$id)->update(['sort' => $n - $i, 'update_time' => time()]);
            }
            $model->commit();
        } catch (\Exception $e) {
            // 任一条失败就整体回滚，不留半截顺序
            $model->rollback();
            return dataReturn(-1, '排序保存失败');
        }
        return dataReturn(0, '排序已保存');
    }

    /**
     * 置顶 / 取消置顶：pos 保持 0/1，不动 sort
     */
    public function setTop(int $id, int $pos): array
    {
        // 只接受 0 和 1，避免脏值
        if (!in_array($pos, [0, 1], true)) return dataReturn(-1, '参数错误');
        $model = new Article();
        // 只操作平台文章，避免误改商户文章
        $row = $model->where('id', $id)->where('seller_id', 0)->find();
        if (!$row) return dataReturn(-1, '文章不存在');
        // 更新置顶标记
        $model->where('id', $id)->update(['pos' => $pos, 'update_time' => time()]);
        return dataReturn(0, $pos ? '已置顶' : '已取消置顶');
    }

    /**
     * 添加文章
     * @param array $param
     * @return array
     */
    public function addArticle(array $param): array
    {


        // 检验完整性
        try {
            validate(ArticleValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }

        $articleModel = new Article();
        $has = $articleModel->checkUnique([
            'title' => $param['title']
        ])['data'];

        if (!empty($has)) {
            return dataReturn(-2, '文章标题已经存在');
        }
        unset($param['inputVisible']) ;
        $param['create_time'] = now();
        $param['update_time'] = now();
        $param['tag']=json_encode($param['tag']);
        return $articleModel->insertOne($param);
    }

    /**
     * 编辑文章
     * @param array $param
     * @return array
     */
    public function editArticle(array $param): array
    {
        // 检验完整性
        try {
            validate(ArticleValidate::class)->check($param);
        } catch (ValidateException $e) {
            return dataReturn(-1, $e->getError());
        }




        $articleModel = new Article();

        $where[] = ['id', '<>', $param['id']];
        $where[] = ['title', '=', $param['title']];
        $has = $articleModel->checkUnique($where)['data'];
        unset($param['inputVisible']);

        if (!empty($has)) {
            return dataReturn(-2, '文章标题已经存在');
        }
        $param['update_time'] = now();


        $param['tag']=json_encode($param['tag']);


        return $articleModel->updateById($param, $param['id']);
    }

    public function getCate(){
        $cate = new ArticleCate();
        $data =  $cate->select();
        return dataReturn(0,'success',$data);

    }
}