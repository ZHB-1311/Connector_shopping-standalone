<?php
// +----------------------------------------------------------------------
// | Logo墙管理校验器：新增/编辑时校验必填项（图片与名称必填，链接选填）
// +----------------------------------------------------------------------
namespace app\admin\validate;

use think\Validate;

class DecorationValidate extends Validate
{
    protected $rule = [
        'position|展示位'   => 'require|in:1,2,3,4',
        'name|名称/描述'    => 'require',
        'pic_url|图片地址'  => 'require',
        'sort|排序值'       => 'require',
    ];
}
