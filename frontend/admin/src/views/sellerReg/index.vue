<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">黄页渠道申请</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="渠道名/电话" clearable style="width:220px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
        <el-button type="warning" @click="markAllRead" :disabled="!list.length">全部标记已读</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)"
      :row-class-name="rowClass">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="渠道名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="lxr" label="联系人" width="120" />
      <el-table-column prop="tel" label="电话" width="140" />
      <el-table-column prop="web" label="网址" min-width="200" show-overflow-tooltip>
        <template #default="{ row }">
          <el-link v-if="row.web" :href="row.web" target="_blank" type="primary">{{ row.web }}</el-link>
        </template>
      </el-table-column>
      <el-table-column prop="address" label="地址" min-width="240" show-overflow-tooltip />
      <el-table-column prop="is_read" label="已读" width="100">
        <template #default="{ row }">
          <el-tag :type="row.is_read === 1 ? 'success' : 'warning'" size="small">{{ row.is_read === 1 ? '已读' : '未读' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="ctime" label="申请时间" width="170" />
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button v-if="row.is_read !== 1" link type="primary" @click="markRead(row)">标为已读</el-button>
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
    const res = await request.post('/admin/seller/pageReg', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function rowClass({ row }) {
  return row.is_read === 1 ? '' : 'unread-row'
}

async function markRead(row) {
  try {
    await request.post('/admin/seller/markAsRead', { id: row.id })
    ElMessage.success('已标记')
    load()
  } catch (e) {}
}

async function markAllRead() {
  try { await ElMessageBox.confirm('将当前页全部标记为已读？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    for (const row of list.value) {
      if (row.is_read !== 1) {
        await request.post('/admin/seller/markAsRead', { id: row.id })
      }
    }
    ElMessage.success('已标记')
    load()
  } catch (e) {}
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该申请？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/seller/pagedel', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
<style>
.unread-row { background-color: #fdf6ec; }
</style>
