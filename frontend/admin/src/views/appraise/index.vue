<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">商品评价</span>
      <div class="ops">
        <el-select v-model="filterType" placeholder="评价类型" clearable style="width:140px" @change="reload">
          <el-option label="全部" :value="''" />
          <el-option label="好评" :value="1" />
          <el-option label="中评" :value="2" />
          <el-option label="差评" :value="3" />
          <el-option label="有图" :value="4" />
        </el-select>
        <el-input v-model="keyword" placeholder="搜索关键词" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="goods_name" label="商品名" min-width="160" show-overflow-tooltip />
      <el-table-column prop="user_id" label="用户ID" width="100" />
      <el-table-column prop="user_name" label="用户名" width="120" />
      <el-table-column prop="content" label="评价内容" min-width="200" show-overflow-tooltip />
      <el-table-column prop="score" label="评分" width="80">
        <template #default="{ row }">
          <el-rate v-model="row.score" disabled />
        </template>
      </el-table-column>
      <el-table-column prop="images" label="晒图" width="120">
        <template #default="{ row }">
          <template v-if="imageList(row.images).length">
            <el-image :src="imageList(row.images)[0]" :preview-src-list="imageList(row.images)" fit="cover" style="width:40px;height:40px" />
          </template>
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="评价时间" width="170" />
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
const filterType = ref('')

function imageList(raw) {
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  return String(raw).split(',').filter(Boolean)
}

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.keyword = keyword.value
    if (filterType.value !== '') body.type = filterType.value
    const res = await request.post('/admin/appraise/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

async function remove(row) {
  if (row?.id === undefined) return
  try {
    await ElMessageBox.confirm('确定删除该评价？', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/admin/appraise/del', { params: { id: row.id } })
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
