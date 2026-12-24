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
namespace app\admin\controller\user;

use app\admin\service\UserService;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserLabel;

class User extends Base
{
    /**
     * 获取列表
     */
    public function index(UserService $userService, UserLabel $labelModel)
    {
        $list = $userService->getList(input('param.'))['data'];
        $baseMap = $userService->buildBaseParam();
        $labelList = $labelModel->getAllList([], 'id value,name', 'id asc')['data'];

        // 检测分销功能是否开启
        $hasInstallAgent = false;
        if (hasInstalled('agent')) {
            $hasInstallAgent = event('CheckAgentAppoint')[0]['data'];
        }

        return jsonReturn(0, 'success', [
            'list' => $list,
            'base' => $baseMap,
            'label' => $labelList,
            'agent' => $hasInstallAgent
        ]);
    }

    /**
     * 添加
     */
    public function add(UserService $userService)
    {
        if (request()->isPost()) {

            return json($userService->addUser(input('post.')));
        }
    }

    /**
     * 编辑
     */
    public function edit(UserService $userService, UserModel $userModel)
    {
        if (request()->isPost()) {

            return json($userService->editUser(input('post.')));
        }

        $id = input('param.id');
        $userModel = new UserModel();

        return jsonReturn(0, 'success', [
            'info' => $userModel->findOne([
                'id' => $id
            ])['data']
        ]);
    }

    /**
     * 余额编辑
     */
    public function balance(UserService $userService)
    {
        return json($userService->changeBalance(input('post.')));
    }
    public function  search(UserService $userService){
        return  json($userService->getSearch(input('param.')));

    }

    /**
     * 删除用户
     */
    public function del(UserModel $userModel)
    {
        $id = intval(input('param.id', 0));
        if (!$id) {
            return jsonReturn(-1, '参数错误');
        }
        $userModel->where('id', $id)->delete();
        return jsonReturn(0, '删除成功');
    }
}
