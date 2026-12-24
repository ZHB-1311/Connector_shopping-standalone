<?php
// +----------------------------------------------------------------------
// | SparkShop 坚持做优秀的商城系统
// +----------------------------------------------------------------------
// | Copyright (c) 2022~2099 http://sparkshop.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: NickBai
// +----------------------------------------------------------------------
namespace app\index\validate;

use think\Validate;

class ApplyValidate extends Validate
{
    protected $rule = [
        'seller_name|商户名称' => 'require|max:55',
        'contacts|联系人名' => 'require|max:55',
        'phone|联系人手机号' => 'require|mobile',
        'cate_id|经营类目' => 'require',
       // 'type_id|商户类型' => 'require',
        'apply_type|经营类型' => 'require'
    ];
}