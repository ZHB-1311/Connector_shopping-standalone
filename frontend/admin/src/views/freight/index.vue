<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">运费管理</span>
      <el-tag type="info" effect="plain">模板、运费券、补差统一入口</el-tag>
    </div>

    <el-tabs v-model="activeTab" @tab-change="onTabChange">
      <el-tab-pane label="运费模板" name="template">
        <freight-template-panel />
      </el-tab-pane>
      <el-tab-pane label="运费券" name="coupon">
        <freight-coupon-panel />
      </el-tab-pane>
      <el-tab-pane label="运费补差" name="adjust">
        <freight-adjust-panel />
      </el-tab-pane>
    </el-tabs>
  </el-card>
</template>

<script setup>
import { ref } from 'vue'
// 复用既有运费模板页，避免在同一功能上维护两套模板编辑逻辑
import FreightTemplatePanel from '@/views/shipping/index.vue'
// 运费券列表：在平台优惠券列表上展示与筛选运费券
import FreightCouponPanel from './components/CouponPanel.vue'
// 运费补差记录列表：只读聚合视图，新增/完成/取消仍在订单详情
import FreightAdjustPanel from './components/AdjustPanel.vue'

// 当前激活的页签：默认进入最常用的运费模板
const activeTab = ref('template')

// onTabChange：页签切换时触发；各面板自行加载数据，这里只保留后续扩展位
function onTabChange() {}
</script>

<style scoped>
.bar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}
.title {
  font-size: 16.5px;
  font-weight: 600;
}
</style>
