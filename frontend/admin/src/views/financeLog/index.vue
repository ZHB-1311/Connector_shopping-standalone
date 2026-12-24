<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">余额充值记录</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="充值单号/用户名" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="filterStatus" placeholder="状态" clearable style="width:140px" @change="reload">
          <el-option label="待支付" :value="1" />
          <el-option label="已支付" :value="2" />
          <el-option label="失败" :value="3" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="recharge_no" label="充值单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="pay_no" label="支付单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="user_id" label="用户ID" width="90" />
      <el-table-column prop="username" label="用户名" min-width="140" show-overflow-tooltip />
      <el-table-column prop="amount" label="金额" width="120">
        <template #default="{ row }">¥{{ row.amount || 0 }}</template>
      </el-table-column>
      <el-table-column prop="pay_way" label="支付方式" width="120">
        <template #default="{ row }">{{ payWayLabel(row.pay_way) }}</template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="third_no" label="三方单号" min-width="160" show-overflow-tooltip />
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column prop="update_time" label="更新时间" width="170" />
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const filterStatus = ref('')

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.keyword = keyword.value
    if (filterStatus.value) body.status = filterStatus.value
    const res = await request.post('/admin/financeLog/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function payWayLabel(w) {
  return ({ 1: '余额', 2: '微信', 3: '支付宝' })[w] || w || '-'
}
function statusLabel(s) {
  return ({ 1: '待支付', 2: '已支付', 3: '失败' })[s] || s
}
function statusTag(s) {
  return s === 2 ? 'success' : (s === 1 ? 'warning' : 'info')
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
