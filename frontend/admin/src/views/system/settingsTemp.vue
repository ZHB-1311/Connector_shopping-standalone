<template>
  <SettingsPanel endpoint="/admin/system/temp" title="站内信模板" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'

// 模板类型与 TempService::getHtml(1..7) 的调用点一一对应（旧后台同名 tab）。
// 保存为单条 upsert：{ type, title, content }。
const commonTips = ['{site_name} - 网站名称', '{current_date} - 当前日期']

const defs = [
  {
    type: 1, label: '新注册',
    tips: ['{site_name} - 网站名称', '{username} - 用户名', '{register_time} - 注册时间', '{current_date} - 当前日期']
  },
  {
    type: 2, label: '审核通知',
    tips: ['{audit_type} - 审核类型(实名认证/商家入驻等)', '{audit_result} - 审核结果(通过/不通过)',
      '{audit_remark} - 审核备注(可选)', '{audit_time} - 审核时间', '{site_name} - 网站名称']
  },
  {
    type: 3, label: '报价通知',
    tips: ['{product_name} - 产品名称', '{quote_price} - 报价金额', '{valid_date} - 报价有效期',
      '{supplier_name} - 供应商名称', '{quote_time} - 报价时间', '{site_name} - 网站名称']
  },
  {
    type: 4, label: '订单状态通知',
    tips: ['{order_sn} - 订单编号', '{order_status} - 订单状态', '{shipping_company} - 物流公司(可选)',
      '{shipping_no} - 物流单号(可选)', '{update_time} - 更新时间', '{site_name} - 网站名称']
  },
  {
    type: 5, label: '报价结果',
    tips: ['{product_name} - 报价单名', '{result} - 结果(通过/不通过)', '{remark} - 审核备注(可选)',
      '{time} - 审核时间', '{site_name} - 网站名称']
  },
  {
    type: 6, label: '询价通知',
    tips: ['{product_name} - 商品名', '{href} - 商品链接', '{tel} - 电话号码', '{num} - 采购数量',
      '{time} - 发送时间', '{site_name} - 网站名称']
  },
  {
    type: 7, label: '留言咨询',
    tips: ['{name} - 留言者姓名', '{content} - 咨询内容', '{href} - 商品链接', '{tel} - 电话号码',
      '{time} - 发送时间', '{site_name} - 网站名称']
  }
]

const sections = defs.map((d) => ({
  key: String(d.type),
  label: d.label,
  labelWidth: '80px',
  fields: [
    { key: 'title', label: '标题', width: 500 },
    { key: 'content', label: '内容', type: 'rich', height: 480 }
  ],
  tips: ['动态参数：', ...(d.tips || commonTips)],
  transformPayload: (form) => ({
    type: d.type,
    title: form.title || '',
    content: form.content || ''
  })
}))
</script>
