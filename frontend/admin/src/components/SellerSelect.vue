<template>
  <el-select
    :model-value="modelValue"
    filterable
    clearable
    :filter-method="filterMethod"
    placeholder="选择商家"
    :style="{ width }"
    popper-class="seller-select-popper"
    @update:model-value="$emit('update:modelValue', $event)"
    @visible-change="onVisible"
  >
    <el-option v-for="s in shown" :key="s.id" :label="s.name" :value="s.id">
      <span class="ss-name">{{ s.name }}</span>
      <span class="ss-code">{{ s.code || '--' }}</span>
    </el-option>
  </el-select>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import request from '@/utils/request'
import { pickList } from '@/utils/list'

// defineProps：新增 width 让调用方指定下拉宽度；默认仍是 180px，订单列表/日志弹窗/商品编辑器保持原样
defineProps({ modelValue: { type: [Number, String, null], default: '' }, width: { type: String, default: '180px' } })
defineEmits(['update:modelValue'])

const sellers = ref([])
const keyword = ref('')

// 商户名 + 简码都能搜到（默认 filterable 只按 label=商户名 匹配）
const shown = computed(() => {
  const kw = keyword.value.trim().toLowerCase()
  if (!kw) return sellers.value
  return sellers.value.filter(
    (s) =>
      String(s.name || '').toLowerCase().includes(kw) ||
      String(s.code || '').toLowerCase().includes(kw)
  )
})

function filterMethod(kw) {
  keyword.value = kw
}
// loadSellers：拉取全部商户候选；下拉打开或组件挂载时都会调用，保证新建商户后能看到
async function loadSellers() {
  // 用 try 包住，接口失败时清空候选，避免留下错误数据
  try {
    // 商户列表接口返回分页对象，pickList 把它拍平成数组
    const res = await request.get('/admin/seller/list')
    // 写回响应式数组，下拉选项随之更新
    sellers.value = pickList(res)
  } catch (e) {
    // 拉取失败时清空候选，避免出现上一次的错误数据
    sellers.value = []
  }
}

// onVisible：下拉展开/收起时触发；展开就重拉一次，收起只清关键字
function onVisible(open) {
  // 展开时重新拉商户，解决“新建商户后旧页面下拉看不到”的问题
  if (open) loadSellers()
  // 关闭下拉后清掉关键字，避免下次打开还带着上次的过滤结果
  if (!open) keyword.value = ''
}

// 首次挂载也拉一次，保证页面刚进来时下拉就有数据
onMounted(loadSellers)
</script>

<style>
/* 下拉里「商户名 …… 简码」两列 */
.seller-select-popper .el-select-dropdown__item {
  display: flex;
  align-items: center;
  gap: 12px;
}
.seller-select-popper .ss-name {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.seller-select-popper .ss-code {
  flex: none;
  min-width: 44px;
  text-align: right;
  color: #909399;
  font-size: 12.5px;
}
.seller-select-popper .el-select-dropdown__item.is-selected .ss-code,
.seller-select-popper .el-select-dropdown__item.hover .ss-code {
  color: #606266;
}
</style>
