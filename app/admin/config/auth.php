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

return [

    // 节点级鉴权是否强制拦截（false=影子模式，仅记录不拦截）
    'node_enforce' => false,

    // 权限跳过
    'skip_auth' => [
        'index/index' => 1,
        'index/home' => 1,
        'index/myApp' => 1,
        'attachment/uploadOtherFile' => 1,
        'attachment/uploadFile' => 1,
        'attachment/upload' => 1,
        'attachment/uploadPosterLocal' => 1,
        'index/password' => 1,
        // 缓存设置：在「存储配置」页签内，登录后的管理员/运营即可使用
        'system/cacheInfo' => 1,
        'system/clearCache' => 1,
        'system/clearCateCache' => 1
    ],

    // 系统表不允许自动修改
    'sys_table' => [
        'admin_node' => 1,
        //'admin_role' => 1,
        'admin_user' => 1,
        //'com_images' => 1,
    ]
];