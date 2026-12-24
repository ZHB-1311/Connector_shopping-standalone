<template>
  <div>
    <el-card shadow="never">
      <template #header>仪表盘</template>
      <p>欢迎使用 {{ config.APP_NAME }} 管理后台。</p>
      <p>这是自建后台骨架的占位首页。后续在此接入 /admin/index 的数据统计卡片。</p>
    </el-card>
  </div>
</template>

<script setup>
import { appConfig } from '@/config'
const config = appConfig
</script>
