<template>
  <div class="ph">
    <div class="ph__icon"><el-icon><Tools /></el-icon></div>
    <h3>{{ title }}</h3>
    <p>该模块正在按旧站样式升级，暂未开放。</p>
    <p class="ph__hint">当前已开放：首页预览、商品管理（含添加/编辑、产品导入导出）。</p>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { Tools } from '@element-plus/icons-vue'

const route = useRoute()
const title = computed(() => route.meta?.title || '模块建设中')
</script>

<style scoped>
.ph { min-height: calc(100vh - 160px); display: flex; flex-direction: column; align-items: center; justify-content: center; color: #909399; }
.ph__icon { width: 72px; height: 72px; border-radius: 50%; background: #ecf5ff; color: #409eff;
  display: flex; align-items: center; justify-content: center; font-size: 34px; margin-bottom: 14px; }
h3 { margin: 0 0 8px; color: #303133; font-size: 18px; }
p { margin: 4px 0; font-size: 13px; }
.ph__hint { color: #b0b3b8; }
</style>
