<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    @change="onPagerChange">
    <template #toolbar>
      <span class="title">BOM配单</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="文件名 / BOM编号" clearable style="width:220px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </template>

    <el-table-column prop="id" label="ID" width="70" />
    <el-table-column prop="bh" label="BOM编号" min-width="200" show-overflow-tooltip />
    <el-table-column prop="name" label="文件名" min-width="200" show-overflow-tooltip />
    <el-table-column prop="uid" label="用户ID" width="90" />
    <el-table-column prop="create_time" label="上传时间" width="180" />
    <el-table-column label="操作" width="160" fixed="right">
      <template #default="{ row }">
        <el-button link type="primary" @click="openDetail(row)">明细</el-button>
        <el-button link type="danger" @click="remove(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>

  <el-dialog v-model="detailVisible" title="BOM 配单明细" width="1000px">
    <el-descriptions :column="2" border style="margin-bottom: 12px">
      <el-descriptions-item label="BOM编号">{{ info?.bh }}</el-descriptions-item>
      <el-descriptions-item label="文件名">{{ info?.name }}</el-descriptions-item>
    </el-descriptions>
    <el-table :data="lines" border stripe max-height="460">
      <el-table-column type="index" label="#" width="60" />
      <el-table-column prop="arr" label="需求型号" min-width="150" show-overflow-tooltip />
      <el-table-column prop="brand" label="需求品牌" width="110" show-overflow-tooltip />
      <el-table-column prop="num" label="需求数量" width="90" />
      <el-table-column prop="sku" label="匹配SKU" min-width="140" show-overflow-tooltip />
      <el-table-column prop="brandname" label="品牌" width="140" show-overflow-tooltip />
      <el-table-column prop="price" label="单价" width="90" />
      <el-table-column prop="stock" label="库存" width="80" />
    </el-table>
    <el-empty v-if="!lines.length" description="暂无匹配明细" />
  </el-dialog>
</template>

<script setup>
import { ref } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import DataTable from '@/components/DataTable.vue'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const detailVisible = ref(false)
const info = ref(null)
const lines = ref([])

async function load() {
  loading.value = true
  try {
    const d = await request.post('/admin/bom/index', { page: page.value, limit: pageSize.value, keyword: keyword.value })
    list.value = pickList(d)
    total.value = pickTotal(d)
  } finally {
    loading.value = false
  }
}
function reload() { page.value = 1; load() }
function onPagerChange(p, s) { page.value = p; pageSize.value = s; load() }
async function openDetail(row) {
  const d = await request.get('/admin/bom/detail', { params: { id: row.id } })
  info.value = d?.info || null
  lines.value = d?.lines || []
  detailVisible.value = true
}
async function remove(row) {
  await ElMessageBox.confirm('确认删除该 BOM 记录？', '提示', { type: 'warning' })
  await request.post('/admin/bom/del', { id: row.id })
  ElMessage.success('删除成功')
  load()
}
load()
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
</style>
