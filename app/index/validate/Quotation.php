<?php
namespace app\index\validate;

use think\Validate;

class Quotation extends Validate
{
    protected $rule = [
        'quotation_no' => 'require|max:50',
        'supplier_name' => 'require|max:100',
        'supplier_contact' => 'require|max:50',
        'supplier_phone' => 'require|max:20',
        'supplier_email' => 'require|email|max:100',
        'products' => 'require|array|min:1',
        'products.*.product_name' => 'require|max:100',
        'products.*.quantity' => 'require|integer|gt:0',
        'products.*.unit_price' => 'require|float|gt:0',
        'tax' => 'require|in:0,1',
        'freight' => 'require|in:0,1',
        'payment_terms' => 'require|max:100',
        'valid_until' => 'require|date',
        'delivery_days' => 'require|integer|gt:0'
    ];

    protected $message = [
        'quotation_no.require' => '报价编号不能为空',
        'supplier_name.require' => '公司名称不能为空',
        'supplier_contact.require' => '联系人不能为空',
        'supplier_phone.require' => '联系电话不能为空',
        'supplier_email.require' => '电子邮箱不能为空',
        'supplier_email.email' => '电子邮箱格式不正确',
        'products.require' => '至少需要一个产品',
        'products.*.product_name.require' => '产品名称不能为空',
        'products.*.quantity.require' => '产品数量不能为空',
        'products.*.quantity.gt' => '产品数量必须大于0',
        'products.*.unit_price.require' => '产品单价不能为空',
        'products.*.unit_price.gt' => '产品单价必须大于0',
        'tax.require' => '请选择是否含税',
        'freight.require' => '请选择是否含运费',
        'payment_terms.require' => '请选择付款方式',
        'valid_until.require' => '请选择有效期',
        'delivery_days.require' => '请填写交货周期',
        'delivery_days.gt' => '交货周期必须大于0'
    ];
}