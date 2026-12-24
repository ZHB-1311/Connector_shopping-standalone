<template>
  <router-view />
</template>
<script setup>
// 应用挂载后拉一次分页设置，后续各列表分页条直接读全局缓存
import { onMounted } from 'vue'
import { loadPageSetting } from '@/composables/usePageSetting'
onMounted(loadPageSetting)
</script>
