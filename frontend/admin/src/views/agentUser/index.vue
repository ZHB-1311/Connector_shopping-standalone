<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">分销员</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="搜索关键词" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="user_id" label="用户ID" width="100" />
      <el-table-column prop="realname" label="姓名" width="120" />
      <el-table-column prop="phone" label="手机号" width="130" />
      <el-table-column prop="level_name" label="等级" width="120" />
      <el-table-column prop="commission" label="总佣金" width="110">
        <template #default="{ row }">¥{{ row.commission || 0 }}</template>
      </el-table-column>
      <el-table-column prop="total_amount" label="分销总额" width="120">
        <template #default="{ row }">¥{{ row.total_amount || 0 }}</template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="加入时间" width="170" />
      <el-table-column label="操作" width="100" fixed="right">
        <template #default="{ row }">
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.keyword = keyword.value
    const res = await request.post('/addons/agent/admin.agentUser/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

const statusMap = { 1: '正常', 0: '冻结' }
const statusLabel = (s) => statusMap[s] ?? '-'
const statusTag = (s) => (s === 1 ? 'success' : 'info')

async function remove(row) {
  if (row?.id === undefined) return
  try {
    await ElMessageBox.confirm('确定删除该分销员？', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/addons/agent/admin.agentUser/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) { /* ignore */ }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
