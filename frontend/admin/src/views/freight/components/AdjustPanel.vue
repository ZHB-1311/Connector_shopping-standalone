<template>
  <div class="panel">
    <div class="panel-bar">
      <el-input v-model="orderId" placeholder="输入订单 ID 查看补差记录" clearable style="width: 240px"
        @keyup.enter="load" @clear="clear" />
      <el-button type="primary" :icon="Search" @click="load">查询</el-button>
      <span class="hint">新增/完成/取消补差仍在「订单管理 → 订单详情」里操作</span>
    </div>

    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 300px)">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="order_id" label="订单ID" width="90" />
      <el-table-column label="类型" width="80">
        <template #default="{ row }">{{ Number(row.adjust_type) === 2 ? '退还' : '补收' }}</template>
      </el-table-column>
      <el-table-column label="金额" width="100" align="right">
        <template #default="{ row }">¥{{ row.amount }}</template>
      </el-table-column>
      <el-table-column prop="reason" label="原因" min-width="140" show-overflow-tooltip />
      <el-table-column label="状态" width="90">
        <template #default="{ row }">{{ statusText(row.status) }}</template>
      </el-table-column>
      <el-table-column prop="pay_order_no" label="补差单号" min-width="160" show-overflow-tooltip />
      <el-table-column prop="operator_name" label="操作人" width="110" />
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <template #empty><el-empty description="请输入订单 ID 查询补差记录" :image-size="70" /></template>
    </el-table>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Search } from '@element-plus/icons-vue'
import request from '@/utils/request'

// 当前输入的订单 ID
const orderId = ref('')
// 补差记录列表
const list = ref([])
// 请求加载状态
const loading = ref(false)

// 状态映射：1 待处理 / 2 已完成 / 3 已取消
const statusMap = { 1: '待处理', 2: '已完成', 3: '已取消' }

// statusText：把补差状态数字转成可读文案
function statusText(s) {
  return statusMap[Number(s)] || s
}

// load：按订单 ID 查询运费补差记录（后端返回 data 数组）
async function load() {
  const id = Number(orderId.value || 0)
  if (!id) {
    list.value = []
    return
  }
  loading.value = true
  try {
    const d = await request.get('/admin/order/adjustFreightList', { params: { order_id: id } })
    list.value = Array.isArray(d) ? d : (d?.list || [])
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

// clear：清空输入与列表
function clear() {
  orderId.value = ''
  list.value = []
}
</script>

<style scoped>
.panel-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
.hint { margin-left: auto; font-size: 12px; color: #909399; }
</style>
