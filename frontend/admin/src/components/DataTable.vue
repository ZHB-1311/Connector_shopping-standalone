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
      :total="total" :page-size="effectivePageSize" :current-page="page" :page-sizes="effectivePageSizes"
      @size-change="onSize" @current-change="onCurrent" />
  </el-card>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { pageSetting } from '@/composables/usePageSetting'

// 当前路由，形如 /goods/index → 配置键 page_admin_goods_index
const route = useRoute()

// effectivePageSize：优先用后台配置的分页条数，没配就用页面传入的 pageSize
const effectivePageSize = computed(() => {
  // 去掉开头斜杠再切成段
  const segs = String(route.path || '').replace(/^\//, '').split('/').filter(Boolean)
  // 至少要有「控制器/方法」两段才可能命中配置
  if (segs.length < 2) return props.pageSize
  // 拼出与后端一致的配置键
  const key = 'page_admin_' + segs[0] + '_' + segs[segs.length - 1]
  // 取全局缓存里的值并转数字
  const n = Number(pageSetting[key])
  // 合法就用配置值，否则退回页面原值
  return Number.isInteger(n) && n >= 5 && n <= 1000 ? n : props.pageSize
})

// moduleKey：当前后台路由对应的配置键，商品列表得到 page_admin_goods_index
function moduleKey() {
  // 去掉开头斜杠再切成段
  const segs = String(route.path || '').replace(/^\//, '').split('/').filter(Boolean)
  // 不足两段说明不是标准列表路由，返回空字符串
  if (segs.length < 2) return ''
  // 拼出与后端一致的前缀
  return 'page_admin_' + segs[0] + '_' + segs[segs.length - 1]
}

// effectivePageSizes：优先用该模块自己的档位，没配过才用组件默认档位
const effectivePageSizes = computed(() => {
  // 取名如 page_admin_goods_index_options
  const key = moduleKey() + '_options'
  // 后台配过该模块档位就只用这份，避免所有页面共用一套
  const configured = key && Array.isArray(pageSetting[key]) ? pageSetting[key] : []
  const base = configured.length ? configured : (props.pageSizes || [])
  // 始终带上当前生效值，避免选中值不在列表里
  return Array.from(new Set([...base, effectivePageSize.value])).sort((a, b) => a - b)
})

// inheritAttrs:false + el-table 上的 v-bind="$attrs"，让父级可直接透传
// el-table 事件（如 @selection-change）与属性，便于多选/批量操作复用。
defineOptions({ inheritAttrs: false })

const props = defineProps({
  data: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  total: { type: Number, default: 0 },
  page: { type: Number, default: 1 },
  pageSize: { type: Number, default: 20 },
  // pageSizes：可选每页条数；商品列表每行约 12 个组件，100 行会让主线程卡住，上限砍到 50
  pageSizes: { type: Array, default: () => [10, 20, 50] },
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
function onCurrent(p) { emit('change', p, effectivePageSize.value) }
function onSize(s) { emit('change', 1, s) }
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
