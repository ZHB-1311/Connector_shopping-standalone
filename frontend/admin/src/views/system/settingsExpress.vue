<template>
  <SettingsPanel endpoint="/admin/system/express" title="物流查询配置" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'

const sections = [
  {
    key: 'express',
    label: '物流查询配置',
    labelWidth: '110px',
    fields: [
      { key: 'app_key', label: 'AppKey', width: 500 },
      { key: 'app_secret', label: 'AppSecret', type: 'password', width: 500 },
      { key: 'app_code', label: 'AppCode', width: 500 }
    ],
    tips: [
      '物流查询使用阿里云物流查询 API，您可以点击链接前往购买：' +
        '<a href="https://market.aliyun.com/products/57126001/cmapi021863.html" target="_blank" style="color:#f56c6c">' +
        'https://market.aliyun.com/products/57126001/cmapi021863.html</a>'
    ]
  }
]
</script>
