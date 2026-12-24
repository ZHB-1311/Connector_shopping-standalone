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
namespace addons\wechat;

use app\common\model\system\AdminNode;
use plugins\Addons;
use utils\SqlTool;

class Plugin extends Addons
{
    // 事件注册
    public static function hooks()
    {
        return [
            'wechat' => [

            ]
        ];
    }

    /**
     * 插件安装方法
     * @return array
     */
    public static function install(): array
    {
        // 写菜单
        $adminNodeModel = new AdminNode();
        $menu = self::getMenu();

        // 菜单最多三级
        foreach ($menu as $vo) {
            $pid = $adminNodeModel->insertOne(makeMenuItem($vo['pid'], 'wechat', $vo['name'], $vo['path'], $vo['icon'], $vo['is_menu'], $vo['sort']))['data'];
            if (isset($vo['child']) && !empty($vo['child'])) {

                foreach ($vo['child'] as $vo1) {
                    $pid2 = $adminNodeModel->insertOne(makeMenuItem($pid, 'wechat', $vo1['name'], $vo1['path'], $vo1['icon'], $vo1['is_menu'], $vo1['sort']))['data'];
                    if (isset($vo1['child']) && !empty($vo1['child'])) {

                        foreach ($vo1['child'] as $vo2) {
                            $adminNodeModel->insertOne(makeMenuItem($pid2, 'wechat', $vo2['name'], $vo2['path'], $vo2['icon'], $vo2['is_menu'], $vo2['sort']))['data'];
                        }
                    }
                }
            }
        }

        return SqlTool::query(__DIR__ . DS . 'data' . DS . 'install.sql');
    }

    /**
     * 插件卸载方法
     * @return array
     */
    public static function uninstall(): array
    {
        return SqlTool::query(__DIR__ . DS . 'data' . DS . 'uninstall.sql');
    }

    /**
     * 插件升级方法
     * @return array
     */
    public static function update(): array
    {
        return SqlTool::query(__DIR__ . DS . 'data' . DS . 'update.sql');
    }

    /**
     * 获取插件名称
     * @return array
     */
    public static function getInfo(): array
    {
        return [
            'name' => 'wechat',
            'title' => '微信公众号',
            'icon' => 'el-icon-mobile',
            'description' => '包含：公众号菜单、关键词回复、图文管理、公众号配置',
            'author' => 'NickBai',
            'home_page' => 'https://sparkshop.cn',
            'version' => '1.0.1'
        ];
    }

    /**
     * 获取菜单
     * @return array
     */
    private static function getMenu(): array
    {
        return [
            [
                "pid" => 105,
                "name" => "微信公众号",
                "path" => "#",
                "icon" => "el-icon-monitor",
                "is_menu" => 2,
                "child" => [
                    [
                        "name" => "基础配置",
                        "path" => "addons/wechat/admin.index/index",
                        "icon" => "",
                        "is_menu" => 2
                    ],
                    [
                        "name" => "菜单管理",
                        "path" => "addons/wechat/admin.index/menu",
                        "icon" => "",
                        "is_menu" => 2
                    ],
                    [
                        "name" => "自动回复",
                        "path" => "addons/wechat/admin.reply/index",
                        "icon" => "",
                        "is_menu" => 2,
                        "child" => [
                            [
                                "name" => "关键字列表",
                                "path" => "addons/wechat/admin.reply/keyword",
                                "icon" => "",
                                "is_menu" => 1
                            ],
                            [
                                "name" => "添加关键字",
                                "path" => "addons/wechat/admin.reply/add",
                                "icon" => "",
                                "is_menu" => 1
                            ],
                            [
                                "name" => "编辑关键字",
                                "path" => "addons/wechat/admin.reply/edit",
                                "icon" => "",
                                "is_menu" => 1
                            ],
                            [
                                "name" => "删除关键字",
                                "path" => "addons/wechat/admin.reply/del",
                                "icon" => "",
                                "is_menu" => 1
                            ]
                        ]
                    ],
                    [
                        "name" => "图文管理",
                        "path" => "addons/wechat/admin.imageText/index",
                        "icon" => "",
                        "is_menu" => 2,
                        "child" => [
                            [
                                "name" => "新增",
                                "path" => "addons/wechat/admin.imageText/add",
                                "icon" => "",
                                "is_menu" => 1
                            ],
                            [
                                "name" => "编辑",
                                "path" => "addons/wechat/admin.imageText/edit",
                                "icon" => "",
                                "is_menu" => 1
                            ],
                            [
                                "name" => "删除",
                                "path" => "addons/wechat/admin.imageText/del",
                                "icon" => "",
                                "is_menu" => 1
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }
}