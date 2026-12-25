<?php
// +----------------------------------------------------------------------
// | 帮助中心后台校验：标题必填，其余字段做基础类型/取值范围校验
// +----------------------------------------------------------------------

namespace app\admin\validate;

use think\Validate;

class HelpValidate extends Validate
{
    protected $rule = [
        'title|标题' => 'require|max:155',
        'pid|上级分类' => 'number',
        'sort|排序' => 'number',
        'status|状态' => 'in:1,2',
    ];
}
