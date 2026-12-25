<?php
// +----------------------------------------------------------------------
// | 帮助中心模型：对应 sp_help 表，pid 自关联，0 表示一级分类
// +----------------------------------------------------------------------

namespace app\common\model\system;

use app\common\model\BaseModel;

class Help extends BaseModel
{
    // 表名由 TP 按类名推导为 sp_help，无需显式声明
}
