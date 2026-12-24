<template>
  <SettingsForm endpoint="/addons/agent/admin.agent/setting" title="分销设置" :schema="schema" :groupLabel="groupLabel" />
</template>

<script setup>
import SettingsForm from '../system/_SettingsForm.vue'

const schema = {
  basic: [
    { key: 'is_open', label: '开启分销', component: 'el-select', props: { options: [{ label: '开启', value: 1 }, { label: '关闭', value: 0 }] } },
    { key: 'become_type', label: '成为分销员条件', component: 'el-select', props: { options: [{ label: '申请', value: 1 }, { label: '自动', value: 2 }, { label: '购买商品', value: 3 }] } },
    { key: 'settle_type', label: '结算方式', component: 'el-select', props: { options: [{ label: '一级', value: 1 }, { label: '二级', value: 2 }, { label: '三级', value: 3 }] } },
    { key: 'withdraw_min', label: '最低提现金额', component: 'el-input-number', props: { min: 0, step: 0.01, style: 'width:200px' } },
    { key: 'withdraw_fee', label: '提现手续费率', component: 'el-input-number', props: { min: 0, max: 1, step: 0.01, style: 'width:200px' }, hint: '0=不收手续费, 0.01=1%' }
  ],
  commission: [
    { key: 'level1_rate', label: '一级佣金比例', component: 'el-input-number', props: { min: 0, max: 1, step: 0.01, style: 'width:200px' }, hint: '如0.1表示10%' },
    { key: 'level2_rate', label: '二级佣金比例', component: 'el-input-number', props: { min: 0, max: 1, step: 0.01, style: 'width:200px' } },
    { key: 'level3_rate', label: '三级佣金比例', component: 'el-input-number', props: { min: 0, max: 1, step: 0.01, style: 'width:200px' } },
    { key: 'self_buy', label: '自购返佣', component: 'el-select', props: { options: [{ label: '是', value: 1 }, { label: '否', value: 0 }] } }
  ]
}
const groupLabel = { basic: '基础设置', commission: '佣金设置' }
</script>
