<?php
namespace  app\common\service;
use app\common\model\goods\Goods;
use app\common\model\goods\Journal;
use app\common\model\goods\GoodsCate;
use app\common\model\goods\JournalCate;
use app\common\model\seller\Seller;

class JournalService{

    public function getJournalList($limit,$cid ){

        $journalModel =  new Journal();
        $where[] = ['status','=',1];
        $where[] = ['sid','=',0];


        if($cid>0){
            $where[] =  ['cate_id', 'regexp', '\\b'.$cid.'\\b'];

        }

        $list =  $journalModel->where($where)->paginate(
            [
                'list_rows' => $limit,
                'query' => [
                    'cid' => $cid
                ],
            ]
        );

        $pager = $list->render();
        $goodsCate = new GoodsCate();
        $sname = $goodsCate->where(['id'=>$cid])->column('name,pid')[0];
        $iname= $sname;;





        if( $sname['pid'] != 0 ){
            $iname = $goodsCate->where(['id'=>$sname['pid']])->column('name,pid')[0];
            $ocount =$journalModel->where([ ['cate_id', 'regexp', '\\b'.$iname['pid'].'\\b'] ])->count();
        }

        if($cid>0){
            $u['pid']=$cid;
            $u['status']=1;
            $alllist = $goodsCate->getAllList($u, 'id,name,pid,amount', 'amount desc')['data'];
            $clist =  $alllist->toArray();
            if(!$clist){
                $pid = $goodsCate->findOne(['id'=>$cid],'pid')['data'];
                $pid =  $pid['pid'];

                $u['pid']=$pid;
                $u['status']=1;
                $alllist = $goodsCate->getAllList($u, 'id,name,pid,amount', 'amount desc')['data'];
                $clist =  $alllist->toArray();
            }

        }

        foreach ($clist as $k=>$v){
            $clist[$k]['count'] = $journalModel->where([ ['cate_id', 'regexp', '\\b'.$v['id'].'\\b'] ])->count();
        }
        foreach ($list as $k=>$v){
            $list[$k]['pic'] =  '/img_cache/220/'.$this->extractFileName($v['pic']).'.webp';

        }

        $cn = !$iname['name'] ? $sname['name']:$iname['name'];

        return dataReturn(0, 'success', [
            'list' => $list,
            'clist' => $clist,
            'pager'=>$pager,
            'cid'=>$cid,
            'name'=>$sname['name'],
            'oname'=>$cn,
            'ocount'=>$ocount??count($list),

        ]);

    }

    public function getJournalIndexList($limit,$cid ){


        $journalModel =  new Journal();
        $goodsCate = new JournalCate();
        $where[] = ['status','=',1];
        $where[] = ['sid','=',0];
        //  $where[] = ['is_recommend','=',1];
        if($cid>0){



            //$where[] = [ 'cate_id' , '=' , $cid ];
            $pid =  $goodsCate->where('id',$cid)->column('pid,name')[0];
            if($pid['pid'] > 0){
                $name = $goodsCate->where('id',$pid['pid'])->value('name') ;
            }else{
                $name =$pid['name'] ;
            }
            $pid =  $goodsCate->where('id',$cid)->column('pid,name')[0];

            if($pid['pid'] > 0 ){

                $u['pid']=$pid['pid'];
                $where[] =  ['cate_id', 'regexp', '\\b'.$cid.'\\b'];
                $ocount =$journalModel->where([ ['cate_id', 'regexp', '\\b'.$pid['pid'].'\\b'],['sid','=',0] ])->count();
                $list =  $journalModel->where($where)->order('ord desc,id desc')->paginate(
                    [
                        'list_rows' => $limit,
                        'query' => [
                            'cid' => $cid
                        ],
                    ]
                );
            }else{
                $u['pid']=$cid;
                $where[] =  ['cate_id', 'regexp', '\\b'.$cid.'\\b'];

                $list =  $journalModel->where($where)->order('ord desc,id desc')->paginate(
                    [
                        'list_rows' => $limit,
                        'query' => [
                            'cid' => $cid
                        ],
                    ]
                );

                $ocount = $journalModel->where($where)->count();
            }


            $u['status']=1;
            $alllist = $goodsCate->getAllList($u, 'id,name,pid', 'sort asc,id asc')['data'];

            $conlist =  $alllist->toArray();



            foreach ($conlist as $k=>$v){
                $conlist[$k]['count'] = $journalModel->where([ ['cate_id', 'regexp', '\\b'.$v['id'].'\\b'] ,['sid','=',0]])->count();
            }

        }else{
            $list =  $journalModel->where($where)->order('ord desc,id desc')->paginate(
                [
                    'list_rows' => $limit,
                    'query' => [
                        'cid' => $cid
                    ],
                ]
            );

        }
        foreach ($list as $k=>$v){
            $list[$k]['count'] = count(json_decode($v['address'], true));
        }




        $pager = $list->render();


        $u['status']=1;
        $u['pid']=0;
        $alllist = $goodsCate->getAllList($u, 'id,name,pid', 'sort asc,id asc')['data'];




        $cclist = $alllist->toArray();

        $zs = 0;
        foreach ($cclist as $k=>$v1){
            $cclist[$k]['count']  = $journalModel->where([ ['cate_id', 'regexp', '\\b'.$v1['id'].'\\b'] ,['sid','=',0]])->count();
            $zs += $cclist[$k]['count'];
        }



        $clist = $this->buildCategoryTree($cclist, 0);


        foreach ($list as $k=>$v){
            $list[$k]['pic'] =  '/img_cache/220/'.$this->extractFileName($v['pic']).'.webp';

        }




        return dataReturn(0, 'success', [
            'list' => $list,
            'clist' => $clist,
            'conlist' => $conlist??[],
            'pager'=>$pager,
            'cid'=>$cid,
            'name'=>$name??'',
            'ocount'=>$ocount??$list->total(),
            'zs'=>$zs

        ]);

    }






    public function getInfo($id,$order='new'){
        $journalModel = new Journal();

        $info = $journalModel->findOne([
            'id' => $id
        ])['data'];

        $cat =json_decode($info->cate_id,true);

        if(isset($cat[1])){
            $catn = JournalCate::field('id,name')->where(['id'=>$cat[0]])->find();
        }else if(isset($cat[0])){
            $catn = JournalCate::field('id,name')->where(['id'=>$cat[0]])->find();
        }else{
            $catn = ['name'=>'全部','id'=>0];
        }


        $addressArray = @json_decode($info->address, true);




        // 过滤掉没有 'time' 键的元素
        $filteredArray = array_filter($addressArray, function($item) {
            return isset($item['time']);
        });




        if ($order === 'old') {

            usort($filteredArray, function($a, $b) {
                return $a['time'] - $b['time'];
            });
        }
        if ($order === 'new'){

            usort($filteredArray, function($a, $b) {
                return $b['time'] - $a['time'];
            });
        }



        $seller = new Seller();
        $goods = new Goods();

        foreach ($filteredArray as $k => &$v) {
            $v['oimg'] = '/img_cache/220/' . $this->extractFileName($v['img']) . '.webp';

           // $seller_id =  $seller->where('name',$v['txt'])->value('id');
           $seller_id =  $seller->where('name', 'like', $v['txt'] . '%')->value('id');

            $filteredArray[$k]['class'] = $seller_id;
            if($seller_id){
                $filteredArray[$k]['seller_id'] =$seller_id;
                $filteredArray[$k]['class1'] = $goods->where('seller_id',$seller_id)->count();
            }else{
                $filteredArray[$k]['class1'] ='';
                $filteredArray[$k]['seller_id'] ='';
            }



        }

        $info['address'] =$filteredArray;


//        foreach ($addressArray as $k => &$v) {
//            $v['oimg'] = '/img_cache/220/' . $this->extractFileName($v['img']) . '.webp';
//        }
//
//
//        $info->address = $addressArray;
        $goodsCate = new JournalCate();
        $u['status']=1;
        $u['pid']=0;
        $alllist = $goodsCate->getAllList($u, 'id,name,pid', 'sort asc,id asc')['data'];
        $cclist = $alllist->toArray();
        $zs = 0;
        foreach ($cclist as $k=>$v1){
            $cclist[$k]['count']  = $journalModel->where([ ['cate_id', 'regexp', '\\b'.$v1['id'].'\\b'] ,['sid','=',0]])->count();
            $zs += $cclist[$k]['count'];
        }
        $clist = $this->buildCategoryTree($cclist, 0);



        return ['info'=>$info,'cate'=>$catn, 'clist' => $clist,'zs'=>$zs];
    }

    /**
     * @param $categories //分类数组
     * @param $parentId //父id
     * @return array
     *
     */

    private function buildCategoryTree($categories, $parentId)
    {
        $branch = [];

        foreach ($categories as $category) {
            if ($category['pid'] == $parentId) {
                $children = $this->buildCategoryTree($categories, $category['id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }

    // private function extractFileName($url)
    // {
    //     $path = parse_url($url, PHP_URL_PATH);
    //     $baseName = basename($path);
    //     return pathinfo($baseName, PATHINFO_FILENAME);
    // }
    
    /**
 * 从URL提取带路径的文件名（不带扩展名）
 * 
 * 例如：
 * https://www.example.com/storage/files/20260728/1.png
 * 返回：storage/files/20260728/1
 */
private function extractFileName($url)
{
    $path = parse_url($url, PHP_URL_PATH);
    
    // 去掉开头的 /
    $path = ltrim($path, '/');
    
    // 去掉扩展名（保留完整路径）
    $pathInfo = pathinfo($path);
    
    // 根目录文件（如 /image.png）
    if ($pathInfo['dirname'] === '.') {
        return $pathInfo['filename'];
    }
    
    // 带目录的文件
    return $pathInfo['dirname'] . '/' . $pathInfo['filename'];
}


    public function getJournalAllList(){

        $journalModel =  new Journal();
        $where[] = ['status','=',1];
        $where[] = ['sid','=',0];

        $list =  $journalModel->where($where)->select();






        foreach ($list as $k=>$v){
            $list[$k]['pic'] =  '/img_cache/220/'.$this->extractFileName($v['pic']).'.webp';

        }

        return dataReturn(0, 'success', [
            'list' => $list,


        ]);

    }


    public function getAllInfo($order = 'new')
    {
        $journalModel = new Journal();
        $seller = new Seller();
        $goods = new Goods();

        $where = [
            ['status', '=', 1],
            ['sid', '=', 0]
        ];

        // 一次性获取所有需要的seller和goods数据
        $sellerNames = $journalModel->where($where)->column('address');

        // 提取所有txt名称
        $allNames = [];
        foreach ($sellerNames as $addressJson) {
            $addressArray = json_decode($addressJson, true) ?: [];
            foreach ($addressArray as $item) {
                if (isset($item['txt'])) {
                    $allNames[] = $item['txt'];
                }
            }
        }

        $allNames = array_unique($allNames);

        // 批量查询seller信息
        $sellerData = $seller->whereIn('name', $allNames)
            ->field('id,name')
            ->select()
            ->column('id', 'name');

        // 批量查询goods数量
        $sellerIds = array_values($sellerData);
        $goodsCounts = [];
        if (!empty($sellerIds)) {
            $goodsData = $goods->whereIn('seller_id', $sellerIds)
                ->field('seller_id,COUNT(*) as count')
                ->group('seller_id')
                ->select();

            foreach ($goodsData as $item) {
                $goodsCounts[$item['seller_id']] = $item['count'];
            }
        }

        // 处理期刊数据
        $list = $journalModel->where($where)->select();
        $addressArray = [];

        foreach ($list as $journal) {
            $items = json_decode($journal['address'], true) ?: [];

            // 给每个item添加cate_name字段
            foreach ($items as &$item) {
                $item['cate_name'] = $journal['name'];
            }
            unset($item);

            $addressArray = array_merge($addressArray, $items);
        }

        // 过滤和排序
        $filteredArray = array_filter($addressArray, function($item) {
            return isset($item['time']);
        });




        $sortOrder = $order === 'old' ? SORT_ASC : SORT_DESC;
        array_multisort(array_column($filteredArray, 'time'), $sortOrder, $filteredArray);

        // 处理图片和关联数据
        foreach ($filteredArray as &$item) {
            $item['oimg'] = '/img_cache/220/' . $this->extractFileName($item['img']) . '.webp';

            $sellerId = $sellerData[$item['txt']] ?? null;
            $item['class'] = $sellerId;
            $item['seller_id'] = $sellerId;
            $item['class1'] = $sellerId ? ($goodsCounts[$sellerId] ?? 0) : '';
            $item['cate_name']=$item['cate_name'];
        }

        $info = [
            'address' => $filteredArray,
            'name' => '全部海报',
            'desc1' => ''
        ];

        // 分类数据（可以缓存）
        $cachedClist = cache('journal_clist');
        if (!$cachedClist) {
            $goodsCate = new JournalCate();
            $u = ['status' => 1, 'pid' => 0];
            $alllist = $goodsCate->getAllList($u, 'id,name,pid', 'sort asc,id asc')['data'];
            $cclist = $alllist->toArray();

            $zs = 0;
            foreach ($cclist as &$v1) {
                $count = $journalModel->where([
                    ['cate_id', 'regexp', '\\b'.$v1['id'].'\\b'],
                    ['sid', '=', 0]
                ])->cache(true, 300)->count(); // 缓存5分钟

                $v1['count'] = $count;
                $zs += $count;
            }

            $clist = $this->buildCategoryTree($cclist, 0);
            $cachedClist = ['clist' => $clist, 'zs' => $zs];
            cache('journal_clist', $cachedClist, 300); // 缓存5分钟
        }

        return [
            'info' => $info,
            'clist' => $cachedClist['clist'],
            'zs' => $cachedClist['zs']
        ];
    }
}
