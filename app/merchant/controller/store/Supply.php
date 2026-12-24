<?php
namespace app\merchant\controller\store;

use app\merchant\service\SupplyService;

class Supply{


 public function index(SupplyService $supplyService){
        $param = input('param.');
        $res = $supplyService->getList($param,session('home_user_id'));


         return jsonReturn(0, 'success', [
             'list'=>$res['data']['list']
         ]);


    }
    /**
     * 供应
     * @param UserService $service
     * @return string
     */
    public function add(SupplyService $supplyService){

        if (request()->isPost()) {

            return json($supplyService->saveData(input('post.') ));
        }

        return jsonReturn(0, 'success', []);

    }



    public function edit(SupplyService $supplyService){


        if (request()->isPost()) {

            return json($supplyService->saveData(input('post.') ));
        }

        return json($supplyService->getInfo(input('param.')));

    }



    public function save(SupplyService $supplyService){

        if (request()->isPost()) {

            $res = $supplyService->saveData(input('post.'), session('home_user_id'));
            if ($res['code'] != 0) {
                return json($res);
            }

            return jsonReturn(0, "添加成功");

        }
    }

    /**
     * 删除商品
     */
    public function del(SupplyService $supplyService)
    {
        return json($supplyService->delSupply(input('post.id')));
    }




}

