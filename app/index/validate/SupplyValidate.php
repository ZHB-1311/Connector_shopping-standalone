<?php


namespace app\index\validate;

use think\Validate;


class SupplyValidate  extends Validate
{
    protected $rule = [
        'keyword' => 'max:100',
        'category_id' => 'integer',
        'min_price' => 'float|>=:0',
        'max_price' => 'float|>=:min_price',
        'budget' => 'require|float|gt:0',
        'quantity' => 'require|integer|gt:0',
        'product_type' => 'require',
        'target_price' => 'require|float|gt:0',
        'negotiation_type' => 'require|in:email,phone,online',
        'product_id' => 'require|integer',
        'supplier_id' => 'require|integer',
        'purpose' => 'require|max:500',
        'contact_info' => 'require|max:100',
        'contact_name' => 'require|max:20',
        'contact_phone' => 'require|mobile',
        'contact_email' => 'email',
        'title' => 'require|max:100',
        'content' => 'require|min:10',
        'category' => 'require|max:20'
    ];

    protected $message = [
        'keyword.max' => '搜索关键词不能超过100个字符',
        'min_price.float' => '最低价格必须是数字',
        'max_price.float' => '最高价格必须是数字',
        'max_price.>=' => '最高价格不能低于最低价格',
        'budget.require' => '预算金额不能为空',
        'budget.float' => '预算金额必须是数字',
        'budget.gt' => '预算金额必须大于0',
        'quantity.require' => '采购数量不能为空',
        'quantity.integer' => '采购数量必须是整数',
        'quantity.gt' => '采购数量必须大于0',
        'product_type.require' => '请选择产品类型',
        'target_price.require' => '目标价格不能为空',
        'target_price.float' => '目标价格必须是数字',
        'target_price.gt' => '目标价格必须大于0',
        'negotiation_type.in' => '议价类型不正确',
        'product_id.require' => '请选择产品',
        'supplier_id.require' => '请选择供应商',
        'purpose.require' => '请填写申请原因',
        'purpose.max' => '申请原因不能超过500字',
        'contact_info.require' => '联系方式不能为空',
        'contact_info.max' => '联系方式不能超过100字',
        'contact_name.require' => '联系人不能为空',
        'contact_name.max' => '联系人姓名不能超过20字',
        'contact_phone.require' => '联系电话不能为空',
        'contact_phone.mobile' => '请输入有效的手机号码',
        'contact_email.email' => '邮箱格式不正确',
        'title.require' => '标题不能为空',
        'title.max' => '标题不能超过100字',
        'content.require' => '内容不能为空',
        'content.min' => '内容不能少于10字',
        'category.require' => '请选择分类',
        'category.max' => '分类名称不能超过20字'
    ];
    protected $scene = [
        'search' => ['keyword', 'category_id', 'min_price', 'max_price'],
        'analyze' => ['budget', 'quantity', 'product_type'],
        'negotiation' => ['target_price', 'quantity', 'negotiation_type'],
        'sample' => ['product_id', 'supplier_id', 'quantity', 'purpose', 'contact_info'],
        'quote' => ['product_id', 'contact_name', 'contact_phone'],
        'community' => ['title', 'content', 'category']
    ];
}