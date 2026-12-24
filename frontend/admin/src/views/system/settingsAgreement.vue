<template>
  <SettingsPanel endpoint="/admin/system/agreement" title="用户协议" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'

// 与旧后台一致：三份协议各一个 tab，独立保存；接口按 { type, content } 单条 upsert。
// 前台 /agreement?type=1|2|3 用 v-html 渲染，所以这里用富文本编辑 HTML。
function agreementSection(key, label) {
  return {
    key,
    label,
    scalar: true,
    labelWidth: '80px',
    fields: [
      { key: 'content', label: '内容', type: 'rich', height: 520 }
    ],
    transformPayload: (form) => ({ type: Number(key), content: form.content })
  }
}

const sections = [
  agreementSection('1', '用户协议'),
  agreementSection('2', '隐私协议'),
  agreementSection('3', '商户入驻协议')
]
</script>
