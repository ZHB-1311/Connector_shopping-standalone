<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">拼团商品</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="商品名" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="商品名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="price" label="拼团价" width="100">
        <template #default="{ row }">¥{{ row.price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="group_num" label="成团人数" width="100" />
      <el-table-column prop="valid_time" label="有效期" width="100" />
      <el-table-column prop="sales" label="已拼" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="140" fixed="right">
        <template #default="{ row }">
          <el-button v-if="row.status === 1" link type="success" @click="check(row)">审核</el-button>
          <el-button v-if="row.status === 1" link type="warning" @click="unshelf(row)">下架</el-button>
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
    if (keyword.value) body.name = keyword.value
    const res = await request.post('/addons/groupon/admin.goods/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

const statusMap = { 1: '进行中', 2: '未开始', 3: '已结束' }
const statusLabel = (s) => statusMap[s] || '-'
const statusTag = (s) => (s === 1 ? 'success' : 'info')

async function check(row) {
  try { await ElMessageBox.confirm('确定审核通过该拼团商品？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/addons/groupon/admin.goods/check', { params: { id: row.id } })
    ElMessage.success('审核成功')
    load()
  } catch (e) {}
}

async function unshelf(row) {
  try { await ElMessageBox.confirm('确定下架该拼团商品？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/addons/groupon/admin.goods/unshelf', { params: { id: row.id } })
    ElMessage.success('下架成功')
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
