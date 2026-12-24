<template>
  <SettingsPanel endpoint="/admin/system/poster" title="海报设置" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'

// 图片走旧站同款 uploadPoster（存 /storage/poster），其余文本字段按旧后台字段顺序
const sections = [
  {
    key: 'poster',
    label: '海报设置',
    labelWidth: '200px',
    fields: [
      {
        key: 'poser_tpl', label: '海报模板', type: 'select', width: 300,
        options: [{ label: '模板一', value: '1' }, { label: '模板二', value: '2' }]
      },
      { key: 'poser_title', label: '海报名称', width: 500 },
      { key: 'poser_name', label: '公司名称', width: 500 },
      { key: 'poser_logo', label: '公司LOGO', type: 'image', endpoint: '/admin/attachment/uploadPoster', tip: '上传图片', hint: '建议使用 PNG 透明背景' },
      { key: 'poser_title1', label: '海报小标题', width: 800 },
      { key: 'poser_wechat1', label: '联系人一微信二维码', type: 'image', endpoint: '/admin/attachment/uploadPoster', tip: '上传图片' },
      { key: 'poser_lianxi1', label: '联系人一信息', type: 'textarea', rows: 3, width: 500 },
      { key: 'poser_wechat2', label: '联系人二微信二维码', type: 'image', endpoint: '/admin/attachment/uploadPoster', tip: '上传图片' },
      { key: 'poser_lianxi2', label: '联系人二信息', type: 'textarea', rows: 3, width: 500 },
      { key: 'poser_shop', label: '店铺微信二维码', type: 'image', endpoint: '/admin/attachment/uploadPoster', tip: '上传图片' },
      { key: 'poser_shopname', label: '店铺名', width: 500 },
      { key: 'poser_address', label: '公司地址', width: 500 },
      { key: 'poser_email', label: '公司Email', width: 500 },
      { key: 'poser_tel', label: '公司电话', width: 500 },
      { key: 'poser_fax', label: '公司传真', width: 500 },
      { key: 'poser_title2', label: '公司标题二', width: 500 },
      { key: 'poser_auth', label: '公司认证图', type: 'image', endpoint: '/admin/attachment/uploadPoster', tip: '上传图片' }
    ]
  }
]
</script>
