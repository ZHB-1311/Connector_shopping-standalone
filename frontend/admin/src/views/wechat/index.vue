<template>
  <SettingsForm endpoint="/addons/wechat/admin.index/index" title="微信基础配置" :schema="schema" :groupLabel="groupLabel" />
</template>

<script setup>
import SettingsForm from '../system/_SettingsForm.vue'

const schema = {
  mp: [
    { key: 'app_id', label: 'AppID', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'app_secret', label: 'AppSecret', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'token', label: 'Token', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'encoding_aes_key', label: 'EncodingAESKey', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' }, hint: '兼容模式的安全模式下需配置' }
  ],
  pay: [
    { key: 'mch_id', label: '商户号', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'mch_key', label: '商户密钥', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'cert_path', label: '证书路径', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' }, hint: '绝对路径' },
    { key: 'cert_pem', label: 'cert.pem', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } },
    { key: 'key_pem', label: 'key.pem', component: 'el-input', props: { type: 'text', style: 'width:100%;max-width:480px' } }
  ]
}
const groupLabel = { mp: '公众号配置', pay: '支付配置' }
</script>
