<?php

namespace app\merchant\service;

use app\common\model\goods\GoodsCate;
use app\common\model\goods\Journal;
use think\facade\Db;

class JournalService
{
    protected $sellerBase = [];

    public function __construct()
    {
        $this->sellerBase = getUserInfo(config('shop.jwt_mer_key'));



    }
    public function getJournalList($limit)
    {



        $journalModel = new Journal();
        $where[] = ['status', '=', 1];
        $where[] =['sid','=',$this->sellerBase['seller_id']];
        $list = $journalModel->where($where)->paginate($limit);




        return dataReturn(0, 'success', [
            'list' => $list,

        ]);



    }

    public function getJournal()
    {
        $goodsCateModel = new goodsCate();
        $cate = $goodsCateModel->getAllList([
            'status' => 1,

        ], 'id,pid,name', 'id asc')['data']->toArray();

        return [
            'cate' => makeTree($cate),
        ];
    }
    public function getEditJournal(int $id)
    {
        $goodsCateModel = new goodsCate();
        $journalModel = new Journal();
        $cate = $goodsCateModel->getAllList([
            'status' => 1,

        ], 'id,pid,name', 'id asc')['data']->toArray();
        $info = $journalModel->findOne([
            'id' => $id
        ])['data'];

        $info->address = json_decode($info->address,true);

       $list =  [
            'cate' => makeTree($cate),
            'info' =>$info,
        ];

        return dataReturn(0, '',$list);
    }


    public function addJournal(array $param, string $mode)
    {

        Db::startTrans();

        try {
            $param['sid'] =  $this->sellerBase['seller_id'];
            $res =  $this->dealBase($param, $mode);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (\Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }



        return dataReturn(0, '添加成功');





    }


    public function editJournal(array $param, string $mode)
    {

        Db::startTrans();

        try {
            $param['sid'] =  $this->sellerBase['seller_id'];
            $res =  $this->dealBase($param, $mode);


            if ($res['code'] != 0) {
                Db::rollback();
                return $res;
            }

            Db::commit();
        } catch (\Exception $e) {

            Db::rollback();
            return dataReturn(-1, $e->getMessage());
        }



        return dataReturn(0, '编辑成功');





    }

    private function dealBase(array $param, string $mode)
    {

        $journal = new Journal();


        foreach ($param['address'] as $key => $value) {
            if (is_string($value)) {
                // 字符串元素：直接转换格式
                $newArray[$key] = ['img' => $value, 'txt' => '', 'time' => time()];
            } elseif (is_array($value)) {
                // 数组元素处理
                if (!isset($value['txt'])) {
                    $value['txt'] = '';
                }
                if (!isset($value['time'])) {
                    $value['time'] = time();
                }
                $newArray[$key] = $value;
            } else {
                // 其他情况：保留原样
                $newArray[$key] = $value;
            }
        }

        $baseParam = [
            'name' => $param['name'],
            'cate_id' => $param['cate_id'],
            'desc1' => $param['desc'],
            'address'       => isset($newArray) ? json_encode($newArray) : '[]', // 防止未定义变量
            'pic'=>$param['pic'],
            'create_time' => now(),
            'seller_id' => $param['seller_id'],
            'seo_title' => $param['seo_title'],
            'seo_desc' => $param['seo_desc'],
            'seo_keywords' => $param['seo_keywords'],
            'ord' => $param['sort'],
            'is_recommend' => $param['is_recommend'],
            'status' => $param['status'],
            'sid'=>$param['sid']
        ];


        if ($mode == 'edit') {
            unset($baseParam['create_time']);
            $baseParam['update_time'] = now();
            $res =$journal->updateById($baseParam, $param['id']);

        }else{
            $res = $journal->insertOne($baseParam);



        }

        return $res;

    }


    public  function delJournal($id){

        $journal = new Journal();
        return $journal->delById($id);

    }

}
