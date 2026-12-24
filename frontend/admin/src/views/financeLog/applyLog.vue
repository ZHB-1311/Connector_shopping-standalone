<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">佣金提现申请</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="提现单号/分销员ID" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="filterStatus" placeholder="状态" clearable style="width:140px" @change="reload">
          <el-option label="申请中" :value="1" />
          <el-option label="已打款" :value="2" />
          <el-option label="已拒绝" :value="3" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="order_no" label="提现单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="user_id" label="分销员ID" width="100" />
      <el-table-column prop="amount" label="提现金额" width="120">
        <template #default="{ row }">¥{{ row.amount || 0 }}</template>
      </el-table-column>
      <el-table-column prop="bank_name" label="银行" min-width="140" show-overflow-tooltip />
      <el-table-column prop="bank_no" label="卡号" min-width="160" show-overflow-tooltip />
      <el-table-column prop="bank_sub_name" label="开户行" min-width="180" show-overflow-tooltip />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="remark" label="备注" min-width="200" show-overflow-tooltip />
      <el-table-column prop="create_time" label="申请时间" width="170" />
      <el-table-column prop="update_time" label="处理时间" width="170" />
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

// 注意：此屏的 auth 是 addons/agent/admin.agent/applyLog，走分销插件接口。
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
    // 分销插件接口路径
    const res = await request.post('/addons/agent/admin.agent/applyLog', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function statusLabel(s) {
  return ({ 1: '申请中', 2: '已打款', 3: '已拒绝' })[s] || s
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
