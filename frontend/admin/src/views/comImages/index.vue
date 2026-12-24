<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">素材库</span>
      <div class="ops">
        <el-select v-model="filterCateId" placeholder="按分类筛选" clearable style="width:180px" @change="reload">
          <el-option v-for="c in cates" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
        <el-input v-model="keyword" placeholder="文件名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
        <el-divider direction="vertical" />
        <el-select v-model="moveCateId" placeholder="移动到分类" style="width:180px">
          <el-option v-for="c in cates" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
        <el-button type="warning" @click="moveBatch" :disabled="!checked.length">移动</el-button>
        <el-button type="danger" :icon="Delete" @click="removeBatch" :disabled="!checked.length">批量删除</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)"
      @selection-change="onSelectionChange">
      <el-table-column type="selection" width="50" />
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="url" label="预览" width="120">
        <template #default="{ row }">
          <el-image v-if="isImg(row.ext)" :src="row.url" style="width:64px;height:64px" fit="cover"
            :preview-src-list="[row.url]" preview-teleported :preview-teleported="true" />
          <el-tag v-else size="small">{{ row.ext || 'file' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="name" label="文件名" min-width="220" show-overflow-tooltip />
      <el-table-column prop="ext" label="扩展名" width="100" />
      <el-table-column prop="folder" label="目录" min-width="160" show-overflow-tooltip />
      <el-table-column prop="cate_id" label="分类" width="120">
        <template #default="{ row }">{{ cateName(row.cate_id) }}</template>
      </el-table-column>
      <el-table-column prop="type" label="存储" width="90" />
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="120" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="copyUrl(row)">复制URL</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[20,40,80,200]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Delete } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(40)
const keyword = ref('')
const filterCateId = ref('')

const checked = ref([])
const moveCateId = ref('')
const cates = ref([])

const IMG_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']
function isImg(ext) {
  return IMG_EXTS.includes(String(ext || '').toLowerCase())
}
function cateName(id) {
  const c = cates.value.find((x) => x.id === id)
  return c ? c.name : (id || '-')
}

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.name = keyword.value
    if (filterCateId.value) body.cate_id = filterCateId.value
    const res = await request.post('/admin/comImages/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function onSelectionChange(rows) { checked.value = rows }

async function removeBatch() {
  if (!checked.value.length) return
  const ids = checked.value.map((r) => r.id).join(',')
  try { await ElMessageBox.confirm(`确定删除选中的 ${checked.value.length} 个文件？`, '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/comImages/del', { params: { ids } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

async function moveBatch() {
  if (!checked.value.length || !moveCateId.value) {
    ElMessage.warning('请选择目标分类和待移动文件')
    return
  }
  const ids = checked.value.map((r) => r.id)
  try {
    await request.post('/admin/comImages/edit', { ids, cate_id: moveCateId.value })
    ElMessage.success('已移动')
    load()
  } catch (e) {}
}

async function copyUrl(row) {
  try {
    if (navigator?.clipboard?.writeText) {
      await navigator.clipboard.writeText(row.url || '')
    } else {
      // 兜底：创建临时 textarea 触发复制
      const ta = document.createElement('textarea')
      ta.value = row.url || ''
      ta.style.position = 'fixed'
      ta.style.opacity = '0'
      document.body.appendChild(ta)
      ta.select()
      document.execCommand('copy')
      document.body.removeChild(ta)
    }
    ElMessage.success('已复制')
  } catch (e) { ElMessage.info(row.url || '') }
}

async function loadCates() {
  try {
    const res = await request.get('/admin/comImageCate/index', { params: { page: 1, limit: 200 } })
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    cates.value = arr
  } catch (e) { cates.value = [] }
}

onMounted(() => {
  load()
  loadCates()
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; align-items: center; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
