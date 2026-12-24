<?php

use app\index\controller\Base;
namespace app\index\controller\goods;


use app\common\service\JournalService;
use app\common\service\ExcleService;
use think\facade\View;

class Journal extends Base
{

    public function index(JournalService  $journalService)
    {

        $cid = input('param.cid')? input('param.cid') :0;

        $list =  $journalService->getJournalIndexList(30,$cid);
        View::assign('list',$list['data']);
        View::assign('clist',$list['data']['clist']);
        View::assign('conlist',$list['data']['conlist']);
        View::assign('cid',$list['data']['cid']);
        View::assign('name',$list['data']['name']);
        View::assign('ocount',$list['data']['ocount']);
        View::assign('zs',$list['data']['zs']);

        return View::fetch();

    }

    public function cate( JournalService  $journalService )
    {
        $cid = input('param.cid')? input('param.cid') :0;
        $list =  $journalService->getJournalList(30,$cid);
        View::assign('list',$list['data']);
        View::assign('clist',$list['data']['clist']);
        View::assign('cid',$list['data']['cid']);
        View::assign('name',$list['data']['name']);
        View::assign('iname',$list['data']['oname']);
        View::assign('ocount',$list['data']['ocount']);
        return View::fetch();

    }

    public function info(JournalService  $journalService){
        $id = input('param.id');
        $info = $journalService->getInfo($id,input('param.ord'));
        View::assign([
            'info'=>$info['info'],
            'cate'=>$info['cate'],
             'clist'=>$info['clist'],
            'zs'=>$info['zs']
        ]);
        return View::fetch();

    }

    public function all(JournalService  $journalService){


        $info = $journalService->getAllInfo(input('param.ord'));

        View::assign([
            'info'=>$info['info'],
            'cate'=>['id'=>0],
            'clist'=>$info['clist'],
            'zs'=>$info['zs']
        ]);

        return View::fetch('journal/info');

    }

    public function testSortingConsistency()
    {
        // 模拟数据
        $testData = [
            ['time' => 1625097600, 'img' => 'image1.jpg'],
            ['time' => 1625097601, 'img' => 'image2.jpg'],
            ['time' => 1625097602, 'img' => 'image3.jpg'], // 相同时间
            ['time' => 1625097603, 'img' => 'image4.jpg']
        ];

        // 测试新到旧排序
        $resultNew = $this->sortTestHelper($testData, 'new');
        print_r($resultNew);

        // 测试旧到新排序
        $resultOld = $this->sortTestHelper($testData, 'old');
        print_r($resultOld);
    }

    private function sortTestHelper($data, $order)
    {
        if ($order === 'old') {
            usort($data, function($a, $b) {
                return $a['time'] - $b['time'];
            });
        } else {
            usort($data, function($a, $b) {
                return $b['time'] - $a['time'];
            });
        }
        return $data;
    }






}