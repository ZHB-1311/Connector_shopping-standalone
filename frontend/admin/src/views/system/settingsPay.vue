<template>
  <SettingsPanel endpoint="/admin/system/pay" title="支付配置" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'

const onOff = [
  { label: '开启', value: 1 },
  { label: '关闭', value: 2 }
]

const sections = [
  {
    key: 'wechat',
    label: '微信支付',
    labelWidth: '150px',
    fields: [
      { key: 'wechat_pay_open', label: '是否开启', type: 'radio', valueType: 'number', options: onOff },
      { key: 'wechat_pay_appId', label: 'APP的AppID', width: 500 },
      { key: 'wechat_pay_app_id', label: '公众号AppID', width: 500 },
      { key: 'wechat_pay_mchid', label: '商户ID(Mchid)', width: 500 },
      { key: 'wechat_pay_key', label: 'APIv2密钥(Key)', width: 500 },
      {
        key: 'wechat_pay_cert', label: '微信支付证书', type: 'file',
        accept: '.pem,.p12,.crt,.cer,.key,.txt,.zip', tip: '上传证书',
        endpoint: '/admin/attachment/uploadOtherFile'
      },
      {
        key: 'wechat_pay_pem', label: '微信支付证书密钥', type: 'file',
        accept: '.pem,.p12,.crt,.cer,.key,.txt,.zip', tip: '上传密钥',
        endpoint: '/admin/attachment/uploadOtherFile'
      }
    ]
  },
  {
    key: 'alipay',
    label: '支付宝支付',
    labelWidth: '130px',
    fields: [
      { key: 'alipay_open', label: '是否开启', type: 'radio', valueType: 'number', options: onOff },
      { key: 'alipay_app_id', label: '支付应用Appid', width: 500 },
      { key: 'alipay_private_key', label: '支付宝应用私钥', type: 'textarea', rows: 7, width: 700 },
      { key: 'alipay_public_key', label: '支付宝公钥', type: 'textarea', rows: 7, width: 700 }
    ]
  },
  {
    key: 'balance',
    label: '余额支付',
    labelWidth: '130px',
    fields: [
      { key: 'balance_open', label: '是否开启', type: 'radio', valueType: 'number', options: onOff }
    ]
  }
]
</script>
