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
namespace app;

use think\facade\App;

class PluginBaseController extends BaseController
{
    public $admin;

    public function initialize()
    {
        $this->checkAuth();
    }

    /**
     * 权限检测
     */
    protected function checkAuth()
    {

    }

    /**
     * 获取插件配置
     * @return array
     */
    protected function getConfig() : array
    {
        $addonsPath = App::getRootPath() . 'addons';
        $addonsDir = scandir($addonsPath);
        $config = [];

        foreach ($addonsDir as $vo) {

            if ($vo == '..' || $vo == '.') {
                continue;
            }

            $configFile = $addonsPath . DS . $vo . DS . 'config.php';
            if (is_file($configFile)) {

                $tempArr = (array)include $configFile;
                if (empty($config)) {
                    $config = array_merge($config, $tempArr);
                } else {
                    foreach ($tempArr as $k => $v) {
                        if (isset($config[$k])) {
                            $config[$k] = array_merge($config[$k], $v);
                        } else {
                            $config[$k] = $v;
                        }
                    }
                }
            }
        }

        return $config;
    }
}