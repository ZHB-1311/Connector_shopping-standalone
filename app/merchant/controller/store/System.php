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
namespace app\merchant\controller\store;

use app\merchant\service\SystemService;

class System extends Base
{
    /**
     * 系统设置
     */
    public function index(SystemService $service)
    {
        if (request()->isPost()) {
            return json($service->saveInfo(input('post.')));
        }

        return json($service->index());
    }
    /**
     * 海报配置
     */
    public function poster(SystemService $systemService)
    {
        if (request()->isPost()) {

            $param = input('post.');
            if (isset($param['file'])) {
                unset($param['file']);
            }

            $systemService->saveSystem($param);
            return jsonReturn(0, '保存成功');
        }
        $data = $systemService->getPoster();

        return jsonReturn(0, 'success', [
            'poster' => $data['data'],

        ]);
    }
}