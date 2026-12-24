<template>
  <SettingsForm endpoint="/addons/integral/admin.index/set" title="积分设置" :schema="schema" />
</template>

<script setup>
import SettingsForm from '../system/_SettingsForm.vue'

// 积分设置：按后端 getConfByType('integral') 的真实 key 声明扁平字段；
// 只提交本页 4 个 key，避免 set 接口把签到的 sign_day_table / continuous_reward 写成字符串
const schema = {
  __flat: true,
  fields: [
    { key: 'exchange_open', label: '积分兑换开关', component: 'el-select', props: { options: [{ label: '开启', value: '1' }, { label: '关闭', value: '0' }] }, hint: '关闭后前台兑换接口直接拒绝' },
    { key: 'deduction_ratio', label: '积分抵现比例', component: 'el-input-number', props: { min: 0, step: 0.01, style: 'width:200px' }, hint: 'X 积分抵 1 元；购物积分抵扣链路当前未启用' },
    { key: 'deduction_limit', label: '积分抵扣上限', component: 'el-input-number', props: { min: -1, step: 1, style: 'width:200px' }, hint: '-1 表示不限制' },
    { key: 'order_send_integral', label: '下单赠送积分', component: 'el-input-number', props: { min: 0, step: 1, style: 'width:200px' } }
  ]
}
</script>
