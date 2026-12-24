<template>
  <el-card shadow="never">
    <div v-if="$slots.toolbar" class="bar">
      <slot name="toolbar" />
    </div>
    <el-table ref="tableRef" v-loading="loading" :data="data" :border="border" :stripe="stripe"
      :height="height" v-bind="$attrs">
      <slot />
      <template #empty>
        <slot name="empty">
          <el-empty :description="emptyText" :image-size="70" />
        </slot>
      </template>
    </el-table>
    <el-pagination v-if="showPager" class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="pageSizes"
      @size-change="onSize" @current-change="onCurrent" />
  </el-card>
</template>

<script setup>
import { ref } from 'vue'

// inheritAttrs:false + el-table 上的 v-bind="$attrs"，让父级可直接透传
// el-table 事件（如 @selection-change）与属性，便于多选/批量操作复用。
defineOptions({ inheritAttrs: false })

const props = defineProps({
  data: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  total: { type: Number, default: 0 },
  page: { type: Number, default: 1 },
  pageSize: { type: Number, default: 20 },
  pageSizes: { type: Array, default: () => [10, 20, 50, 100] },
  height: { type: String, default: 'calc(100vh - 230px)' },
  border: { type: Boolean, default: true },
  stripe: { type: Boolean, default: true },
  showPager: { type: Boolean, default: true },
  emptyText: { type: String, default: '暂无数据' }
})
const emit = defineEmits(['change'])

const tableRef = ref()

// 供父级调用：清空多选（批量操作后刷新列表时使用）
function clearSelection() { tableRef.value?.clearSelection() }
defineExpose({ table: tableRef, clearSelection })

// 统一分页事件：无论翻页还是改每页条数，都回调 (page, pageSize)
function onCurrent(p) { emit('change', p, props.pageSize) }
function onSize(s) { emit('change', 1, s) }
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
