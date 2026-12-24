<template>
  <SettingsPanel endpoint="/admin/system/store" title="存储配置" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'
// CacheSettings：缓存设置面板；自带勾选、二次确认、清理后自动刷新
import CacheSettings from './CacheSettings.vue'

const sections = [
  {
    key: 'store',
    label: '默认开启引擎',
    labelWidth: '120px',
    fields: [
      {
        key: 'store_way', label: '默认引擎', type: 'radio',
        options: [
          { label: 'local（本地）', value: 'local' },
          { label: 'aliyun（阿里云OSS）', value: 'aliyun' },
          { label: 'qcloud（腾讯云COS）', value: 'qcloud' },
          { label: 'qiniu（七牛云KODO）', value: 'qiniu' }
        ]
      }
    ]
  },
  {
    key: 'aliyun',
    label: '阿里云OSS',
    labelWidth: '170px',
    fields: [
      { key: 'oss_domain', label: '空间域名 Domain', width: 700 },
      { key: 'accesskey_id', label: 'AccessKey ID', width: 700 },
      { key: 'accesskey_secret', label: 'AccessKey Secret', type: 'password', width: 700 },
      { key: 'bucket', label: 'Bucket', width: 700 },
      { key: 'endpoint', label: 'Endpoint', width: 700 }
    ]
  },
  {
    key: 'qcloud',
    label: '腾讯云COS',
    labelWidth: '170px',
    fields: [
      { key: 'tencent_appid', label: '腾讯云APPID', width: 700 },
      { key: 'tencent_domain', label: '空间域名 Domain', width: 700 },
      { key: 'secret_id', label: 'SecretId', width: 700 },
      { key: 'secret_key', label: 'SecretKey', type: 'password', width: 700 },
      { key: 'tencent_bucket', label: '存储桶名称', width: 700 },
      { key: 'tencent_endpoint', label: '所属地域', width: 700 }
    ]
  },
  {
    key: 'qiniu',
    label: '七牛云KODO',
    labelWidth: '170px',
    fields: [
      { key: 'qiniu_domain', label: '空间域名 Domain', width: 700 },
      { key: 'accesskey', label: 'accessKey', width: 700 },
      { key: 'secretkey', label: 'secretKey', type: 'password', width: 700 },
      { key: 'qiniu_bucket', label: '空间名称', width: 700 },
      { key: 'qiniu_endpoint', label: '存储区域', width: 700 }
    ]
  }
]

// 缓存设置（2026-12-10）：列出项目全部可清理缓存（接口缓存/水印/缩略图/模板/opcache 等），
// 勾选后两次确认再清理；清理完成自动 bump 分类版本号并刷新体积。
sections.push({
  // key 只用于页签标识；component 段不走通用表单，不会提交到 /admin/system/store
  key: 'cache',
  // 页签标题
  label: '缓存设置',
  // 自定义面板组件
  component: CacheSettings
})
</script>
