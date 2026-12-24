<template>
  <div class="journal-page">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" @submit.prevent>
        <el-form-item label="期刊名称">
          <el-input v-model="query.name" placeholder="期刊名称" clearable style="width:200px" @keyup.enter="reload" />
        </el-form-item>
        <el-form-item label="期刊分类">
          <el-select v-model="query.cate_id" placeholder="全部" clearable filterable style="width:200px">
            <el-option v-for="c in cateOptions" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button type="primary" :icon="Plus" @click="goEdit()">添加期刊</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize" @change="onPagerChange">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column label="封面" width="80">
        <template #default="{ row }">
          <el-image v-if="row.pic" :src="coverSrc(row)" style="width:48px;height:48px" fit="cover" :preview-src-list="[row.pic]" preview-teleported lazy @error="onCoverErr(row)" />
          <span v-else style="color:#c0c4cc">-</span>
        </template>
      </el-table-column>
      <el-table-column label="期刊名" min-width="220" show-overflow-tooltip>
        <template #default="{ row }">
          <a :href="frontUrl(row)" target="_blank" :class="{ pool: row.name === '期刊池' }">{{ row.name }}</a>
        </template>
      </el-table-column>
      <el-table-column prop="cate" label="期刊分类" min-width="160" show-overflow-tooltip />
      <el-table-column prop="desc1" label="描述" min-width="160" show-overflow-tooltip />
      <el-table-column label="排序" width="110">
        <template #default="{ row }">
          <el-input-number :model-value="row.ord" :controls="false" :min="0" size="small"
            style="width:80px" @change="(v) => updateSort(row, v)" />
        </template>
      </el-table-column>
      <el-table-column label="是否推荐" width="100">
        <template #default="{ row }">
          <el-tag v-if="row.is_recommend === 1" type="warning" size="small">推荐</el-tag>
          <span v-else style="color:#909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="是否显示" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="添加时间" width="170" />
      <el-table-column label="操作" width="140" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="goEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </DataTable>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import { toThumb } from '@/utils/img'
import DataTable from '@/components/DataTable.vue'

// FRONT：期刊前台链接前缀；用相对路径，切到哪个域名就在哪个域名打开（新站路由为 /journal/{id}）
const FRONT = '/journal/'
// frontUrl：拼出期刊详情页地址，后台列表点击标题时新窗口打开
function frontUrl(row) { return FRONT + row.id }

// coverSrc：封面展示用 220px 缩略图；缩略图缺失时回退原图，避免裂图
const coverFailed = new Set()
function coverSrc(row) { return coverFailed.has(row.id) ? row.pic : toThumb(row.pic) }
function onCoverErr(row) { coverFailed.add(row.id) }

const router = useRouter()
const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const query = reactive({ name: '', cate_id: '' })
const cateOptions = ref([])

// goEdit：点「添加期刊」不带 id、点行内「编辑」带 id，统一跳到整页编辑器
function goEdit(row) {
  // 有行数据就带 id 走编辑，没有就进新增
  router.push({ path: '/journal/edit', query: row ? { id: row.id } : {} })
}

async function load() {
  loading.value = true
  try {
    const params = { page: page.value, limit: pageSize.value }
    if (query.name) params.name = query.name
    if (query.cate_id !== '' && query.cate_id != null) params.cate_id = [query.cate_id]
    const res = await request.get('/admin/journal/index', { params })
    list.value = pickList(res)
    total.value = Number(pickTotal(res, 0))
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}
function reload() { page.value = 1; load() }
function reset() { query.name = ''; query.cate_id = ''; reload() }
function onPagerChange(p, s) { if (s) pageSize.value = s; page.value = p; load() }

async function loadCates() {
  try {
    const res = await request.get('/admin/journal/cates', { params: { page: 1, limit: 500 } })
    cateOptions.value = pickList(res)
  } catch (e) {
    cateOptions.value = []
  }
}

async function remove(row) {
  try { await ElMessageBox.confirm('此操作将永久删除该期刊, 是否继续?', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/journal/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) { /* ignore */ }
}

async function updateSort(row, ord) {
  if (ord == null || ord === row.ord) return
  try {
    await request.post('/admin/journal/cateSortUpdate', { name: 'journal', id: row.id, ord })
    ElMessage.success('排序已更新')
    load()
  } catch (e) { /* ignore */ }
}

onMounted(() => {
  loadCates()
  load()
})
</script>

<style scoped>
.journal-page { display: flex; flex-direction: column; gap: 12px; }
.filter-card :deep(.el-card__body) { padding-bottom: 6px; }
.filter-card :deep(.el-form-item) { margin-bottom: 12px; margin-right: 12px; }
.journal-page a { color: #409eff; text-decoration: none; }
.journal-page a:hover { text-decoration: underline; }
.journal-page a.pool { color: #f56c6c; }
</style>
