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
namespace app\admin\controller\system;

use app\admin\service\PluginService;
use think\facade\View;

class Plugin extends Base
{
    public function initialize()
    {
        $config = config('shop');

        $this->checkAuth();

        View::assign([
            'title' => $config['title'],
            'is_debug' => $config['is_open_debug']
        ]);
    }

    /**
     * 应用中心
     */
    public function index(PluginService $pluginService)
    {
        if (request()->isAjax()) {

            return json($pluginService->getAppList(input('param.')));
        }

        return View::fetch();
    }

    /**
     * 创建应用
     */
    public function create(PluginService $pluginService)
    {
        // 创建插件已停用：历史实现会把 name 原样拼进 PHP 模板，存在代码注入风险
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 卸载插件
     */
    public function uninstall(PluginService $pluginService)
    {
        // 卸载插件已停用（会执行插件目录里的 uninstall 代码）
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 安装插件
     */
    public function install(PluginService $pluginService)
    {
        // 安装插件已停用（会 call_user_func 执行插件目录里的 install 代码）
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 删除插件
     */
    public function del(PluginService $pluginService)
    {
        // 删除插件已停用（会递归删除 addons 目录，历史 name 未做路径校验）
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 上传插件
     */
    public function import(PluginService $pluginService)
    {
        // 上传插件已停用：历史实现会把 zip 直接解压到 addons/{name}，name 与包内路径都未校验
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 打包
     */
    public function pack(PluginService $pluginService)
    {
        // 插件打包已停用（name 未做路径校验）
        return json(dataReturn(-1, '应用中心已停用'));
    }

    /**
     * 制作升级包
     */
    public function update(PluginService $pluginService)
    {
        // 制作升级包已停用（name 未做路径校验）
        return json(dataReturn(-1, '应用中心已停用'));
    }
}