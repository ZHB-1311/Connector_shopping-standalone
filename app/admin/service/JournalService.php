<?php

namespace app\admin\service;

use app\common\model\goods\GoodsCate;
use app\common\model\goods\Journal;
use app\common\service\ApiImgService;
use think\facade\Db;
use app\common\model\goods\JournalCate;

class JournalService
{

    public function getJournalList($param)
    {
        $name = isset($param['name']) ? trim($param['name']) : '';
        $limit = isset($param['limit']) ? $param['limit'] : 18;
        $cateId = $param['cate_id'] ?? [];
        if (!is_array($cateId)) {
            $cateId = array_filter(explode(',', (string)$cateId));
        }
        $cateId = array_values(array_filter($cateId));
        $goodsCateModel = new JournalCate();
        $journalModel = new Journal();

        $where = [];
        if (!empty($cateId)) {
            $where[] =  ['cate_id', 'regexp', '\\b'.implode(',',$cateId).'\\b'];
        }


        $where[] = ['id', '>', 0];
        $where[] = ['sid', '=', 0];
        if ($name) {
            $where[] = ['name', 'like', "%$name%"];
        }
        $list = $journalModel->where($where)->order('ord asc , id desc')->paginate($limit);
        $cate = $goodsCateModel->getAllList([
            'status' => 1
        ], 'id,pid,name', 'sort asc,id asc')['data']->toArray();

        $goodsCateModel = new JournalCate();
        foreach ($list as $k => $v) {
            $ids = json_decode($v->cate_id, true);
            $cateInfo = is_array($ids) && !empty($ids) ? $goodsCateModel->whereIn('id', $ids)->column('name') : [];
            $list[$k]->cate = implode(',', $cateInfo);
        }


        return dataReturn(0, 'success', [
            'list' => $list,
            'cate' => makeTree($cate),
        ]);

    }


    public function getJournal()
    {
        $goodsCateModel = new JournalCate();
        $cate = $goodsCateModel->getAllList([
            'status' => 1,

        ], 'id,pid,name', 'sort asc,id asc')['data']->toArray();

        return [
            'cate' => makeTree($cate),
        ];
    }

    public function getEditJournal(int $id)
    {
        $goodsCateModel = new JournalCate();
        $journalModel = new Journal();
        $cate = $goodsCateModel->getAllList([
            'status' => 1
        ], 'id,pid,name', 'sort asc,id asc')['data']->toArray();
        $info = $journalModel->findOne([
            'id' => $id
        ])['data'];

        $info->address = json_decode($info->address, true);
        $info->cate_id = json_decode($info->cate_id, true);
        $list = [
            'cate' => makeTree($cate),
            'info' => $info,
        ];

        return dataReturn(0, '', $list);
    }


    public function addJournal(array $param, string $mode)
    {

        Db::startTrans();

        try {

            $res = $this->dealBase($param, $mode);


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

    private function dealBase(array $param, string $mode)
    {

        $journal = new Journal();

        $addressInput = $param['address'] ?? [];
        if (!is_array($addressInput)) {
            $addressInput = [];
        }

        $newArray = [];
//        foreach ($param['address'] as $key => $value) {
//            if (is_string($value)) {
//                // 字符串元素：直接转换格式
//                $newArray[$key] = ['img' => $value, 'txt' => '','time'=>time()];
//            } elseif (is_array($value) && !isset($value['txt'])) {
//                // 数组元素缺少 txt：补充空值
//                $value['time'] = time();
//                $value['txt'] = '';
//                $newArray[$key] = $value;
//            } else {
//                // 其他情况（如已有 txt）：保留原样
//                $newArray[$key] = $value;
//            }
//        }

        foreach ($addressInput as $key => $value) {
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


        $cateIdInput = $param['cate_id'] ?? [];
        if (!is_array($cateIdInput)) {
            $cateIdInput = array_filter(explode(',', (string)$cateIdInput));
        }
        $cateIdInput = array_values(array_filter($cateIdInput));
        $picInput = $param['pic'] ?? '';
        if (is_array($picInput)) {
            $picInput = $picInput[0] ?? '';
        }

        $baseParam = [
            'name' => $param['name'] ?? '',  // 默认空字符串兜底
            'cate_id' => !empty($cateIdInput) ? json_encode($cateIdInput) : '',
            'desc1' => $param['desc'] ?? '',
            'address' => json_encode($newArray), // 防止未定义变量
            'pic' => $picInput,
            'create_time' => now(),
            'seller_id' => $param['seller_id'] ?? 0,
            'seo_title' => $param['seo_title'] ?? '',
            'seo_desc' => $param['seo_desc'] ?? '',
            'seo_keywords' => $param['seo_keywords'] ?? '',
            'ord' => $param['ord'] ?? 0,
            'is_recommend' => $param['is_recommend'] ?? 0,
            'status' => $param['status'] ?? 1,
        ];

        if ($mode == 'edit') {
            unset($baseParam['create_time']);
            $baseParam['update_time'] = now();
            $res = $journal->updateById($baseParam, $param['id']);

        } else {
            $res = $journal->insertOne($baseParam);


        }

        // 保存成功后确保该期刊的海报目录存在：public/storage/new_poster/<期刊名称>/
        if (($res['code'] ?? 0) == 0) {
            // 编辑用表单里的 id，新增用插入返回的主键
            $jid = $mode == 'edit' ? (int)($param['id'] ?? 0) : (int)($res['data'] ?? 0);
            // 目录名由期刊名清洗得到，改名后下次上传会落到新目录，旧文件仍可访问
            ensurePosterDir((string)($baseParam['name'] ?? ''), $jid);
        }

        return $res;

    }

    public function editJournal(array $param, string $mode)
    {

        Db::startTrans();

        try {

            $res = $this->dealBase($param, $mode);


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

    public function delJournal($id)
    {

        $journal = new Journal();
        return $journal->delById($id);

    }

    public function reachPic($param)
    {
        ini_set('memory_limit', '2024M');
        $journal = new Journal();
        $apiImg = new ApiImgService();

        try {
            if ($param['id'] == 'all') {
                $list = $journal->where(['isU' => 0])->select();

                foreach ($list as $v) {
                    // 处理address字段图片
                    $ves = json_decode($v['address'], true);
                    if ($ves) {
                        // 提取所有图片URL
                        $imageUrls = array_column($ves, 'img');
                        // 过滤空值
                        $imageUrls = array_filter($imageUrls);

                        if (!empty($imageUrls)) {
                            $apiImg->batchProcess($imageUrls, 220);
                        }
                    }

                    // 处理pic字段图片
                    if ($v['pic']) {
                        $apiImg->batchProcess([$v['pic']], 220);
                    }

                    $journal->updateById(['isU' => 1], $v['id']);
                }

                return dataReturn(0, '批量更新成功');
            } else {
                $ft = $journal->where(['id' => $param['id']])->find();
                if (!$ft) {
                    return dataReturn(1, '记录不存在');
                }

                // 处理address字段图片
                $ves = json_decode($ft['address'], true);
                if ($ves) {
                    // 提取所有图片URL
                    $imageUrls = array_column($ves, 'img');
                    // 过滤空值
                    $imageUrls = array_filter($imageUrls);

                    if (!empty($imageUrls)) {
                        $apiImg->batchProcess($imageUrls, 220);
                    }
                }

                // 处理pic字段图片
                if ($ft['pic']) {
                    $apiImg->batchProcess([$ft['pic']], 220);
                }

                $journal->updateById(['isU' => 1], $param['id']);
                return dataReturn(0, '更新成功');
            }
        } catch (\Exception $e) {
            return dataReturn(1, '处理出错: ' . $e->getMessage());
        }
    }


    public function cate()
    {

        $journalModel = new Journal();
        $where[] = ['id', '<>', 17];
        $where[]=['sid','=',0];
        $cate = $journalModel->field('id,name,address')->where($where)->order('ord asc , id desc')->select();

        foreach ($cate as $k => $v) {
            $cate[$k]['poster_count'] = count(json_decode($v['address'], true));

        }

        return dataReturn(0, '', $cate);
    }




    public function move($param)
    {
        $fromJournalId = $param['fromJournalId'];  // 当前期刊ID
        $toJournalId = $param['toJournalId'];     // 目标期刊ID
        $posterData = [
            'img' => $param['posterImg'],
            'posterTitle' => $param['posterTitle'] ?? ''
        ];

        // 开启事务
        Db::startTrans();

        try {

            $jou = new Journal();
            // 1. 从来源期刊移除海报
            $fromJournal = $jou->find($fromJournalId);
            $fromAddress = $fromJournal->address ? json_decode($fromJournal->address, true) : [];
            $newFromAddress = array_filter($fromAddress, function ($item) use ($posterData) {
                return $item['img'] !== $posterData['img'];
            });

            // 更新来源期刊
            $fromJournal->address = array_values($newFromAddress); // 重置索引
            //$fromJournal->save();
            $jou->where(['id' => $fromJournalId])->update(['address' => json_encode($fromJournal->address)]);

            // 2. 添加到目标期刊
            $toJournal = $jou->find($toJournalId);
            if (!$toJournal) {
                throw new \Exception('目标期刊不存在');
            }
            $toAddress = $toJournal->address ?: [];
            $toAddress = $toJournal->address ? json_decode($toJournal->address, true) : [];
            // 检查是否已存在相同图片
            foreach ($toAddress as $item) {
                if ($item['img'] === $posterData['img']) {
                    return [
                        'code' => -1,
                        'msg' => '该海报在移动源已存在！',
                        'data' => []
                    ];
                }
            }
            // 添加海报数据
            $toAddress[] = [
                'img' => $posterData['img'],
                'txt' => $posterData['posterTitle'] ?? '',
                'time' => time()
            ];

            $toJournal->address = json_encode($toAddress);
            $toJournal->save();



            // 提交事务
            Db::commit();

            return [
                'code' => 0,
                'msg' => '移动成功',
                'data' => [
                    'from_count' => count($newFromAddress),
                    'to_count' => count($toAddress)
                ]
            ];

        } catch (\Exception $e) {

            Db::rollback();
            throw $e;
        }


    }



    public function copy($param)
    {

        $toJournalIds = $param['toJournalIds'];     // 目标期刊ID
        $posterData = [
            'img' => $param['posterImg'],
            'posterTitle' => $param['posterTitle'] ?? ''
        ];

        // 开启事务
        Db::startTrans();

        try {

            $jou = new Journal();


            foreach($toJournalIds  as $k=>$toJournalId){


                // 2. 添加到目标期刊
                $toJournal = $jou->find($toJournalId);
                if (!$toJournal) {
                    throw new \Exception('目标期刊不存在');
                }
                $toAddress = $toJournal->address ?: [];
                $toAddress = $toJournal->address ? json_decode($toJournal->address, true) : [];
                // 检查是否已存在相同图片
                foreach ($toAddress as $item) {
                    if ($item['img'] === $posterData['img']) {
                        return [
                            'code' => -1,
                            'msg' => '该海报在移动源已存在！',
                            'data' => []
                        ];
                    }
                }
                // 添加海报数据
                $toAddress[] = [
                    'img' => $posterData['img'],
                    'txt' => $posterData['posterTitle'] ?? '',
                    'time' => time()
                ];

                $toJournal->address = json_encode($toAddress);
                $toJournal->save();
            }


            // 提交事务
            Db::commit();

            return [
                'code' => 0,
                'msg' => '移动成功',
                'data' => [

                    'to_count' => count($toAddress)
                ]
            ];

        } catch (\Exception $e) {

            Db::rollback();
            throw $e;
        }


    }


    /****/

    public function cateadd(array $param): array
    {



        // 检验完整性


        $goodsCateModel = new JournalCate();

//        $has = $goodsCateModel->checkUnique([
//            'name' => $param['name']
//        ])['data'];
//
//        // if (!empty($has)) {
//        //     return dataReturn(-2, '分类名已经存在');
//        // }

        if ($param['pid'] == 0) {
            $param['level'] = 1;
        } else {
            $parentInfo = $goodsCateModel->findOne([
                'id' => $param['pid']
            ], 'pid')['data'];

            if ($parentInfo['pid'] == 0) {
                $param['level'] = 2;
            } else {
                $param['level'] = 3;
            }
        }

        $param['create_time'] = now();


        return $goodsCateModel->insertOne($param);
    }


    public function cateedit(array $param): array
    {


        // 检验完整性

        unset($param['sortSaving']);
        unset($param['children']);
        unset($param['count']);
        $goodsCateModel = new JournalCate();




        // if (!empty($has)) {
        //     return dataReturn(-2, '分类名已经存在');
        // }

        // 处理子分类隐藏
        $goodsCateModel->updateByWhere([
            'status' => $param['status'],

        ], [
            'pid' => $param['id']
        ]);

        return $goodsCateModel->updateById($param, $param['id']);
    }

    /**
     * 删除商品分类
     * @param int $id
     * @return array
     */
    public function catedel(int $id): array
    {
        $journal = new Journal();
        // 查询是否有商品使用否则不让删
        $goodsCateModel = new JournalCate();
//        $goodsInfo = $goodsCateModel->findOne([
//            'cate_id' => $id,
//            'is_del' => 2
//        ], 'id')['data'];
//        if (!empty($goodsInfo)) {
//            return dataReturn(-1, '有商品在使用该分类，不可删除');
//        }


        $has = $goodsCateModel->findOne([
            'pid' => $id
        ], 'id')['data'];
        if (!empty($has)) {
            return dataReturn(-2, '该分类下有子分类，不可删除');
        }


        return $goodsCateModel->delById($id);
    }

    public function getCateJournal()
    {
        $goodsCateModel = new JournalCate();
        $cate = $goodsCateModel->getAllList([
            'status' => 1
        ], 'id,pid,name', 'sort asc,id asc')['data']->toArray();

        return [
            'cate' => makeTree($cate),
        ];
    }

    public function sortUpdate($array){
        $goodsCateModel = new JournalCate();
        $journal = new Journal();
        if($array['name']=='cate'){
            $goodsCateModel->updateById(['sort'=>$array['sort']],$array['id']);

        }
        if($array['name']=='journal'){
            $journal->updateById(['ord'=>$array['ord']],$array['id']);
        }
        return jsonReturn(0 ,'排序成功');
    }


}
