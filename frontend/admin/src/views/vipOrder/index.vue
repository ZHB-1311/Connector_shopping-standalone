<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">会员记录</span>
      <div class="ops">
        <el-input v-model="username" placeholder="用户名(精确)" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="status" placeholder="状态" clearable style="width:140px">
          <el-option label="待支付" :value="1" />
          <el-option label="已支付" :value="2" />
          <el-option label="支付失败" :value="3" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="order_no" label="订单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="user_id" label="用户ID" width="90" />
      <el-table-column prop="username" label="用户名" min-width="120" />
      <el-table-column prop="card_name" label="会员卡" min-width="120" />
      <el-table-column prop="price" label="金额" width="100">
        <template #default="{ row }">¥{{ row.price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="duration" label="时长/天" width="90" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="开通时间" width="170" />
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
// username:用户名筛选(后端按精确匹配查询)
const username = ref('')
// status:订单状态筛选,1 待支付 2 已支付 3 支付失败
const status = ref('')

async function load() {
  loading.value = true
  try {
    // 组装查询参数;后端支持 username/status/time 筛选
    const body = { page: page.value, limit: pageSize.value }
    if (username.value) body.username = username.value
    if (status.value) body.status = status.value
    const res = await request.post('/addons/vip/admin.order/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

// 状态文案与标签色:与 sp_vip_order.status 注释一致(1 待支付 2 已支付 3 支付失败)
const statusMap = { 1: '待支付', 2: '已支付', 3: '支付失败' }
const statusLabel = (s) => statusMap[s] ?? '-'
const statusTag = (s) => (s === 2 ? 'success' : (s === 3 ? 'danger' : 'info'))

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
