<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    @change="onPagerChange">
    <template #toolbar>
      <span class="title">信息单管理</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="商品名称 / SKU" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="type" placeholder="全部类型" clearable style="width:130px" @change="reload">
          <el-option label="信息单" :value="2" />
          <el-option label="类型3" :value="3" />
          <el-option label="类型4" :value="4" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </template>

    <el-table-column prop="id" label="ID" width="70" />
    <el-table-column prop="user_id" label="用户ID" width="90" />
    <el-table-column prop="title" label="商品名称" min-width="220" show-overflow-tooltip />
    <el-table-column prop="sku" label="SKU" width="150" show-overflow-tooltip />
    <el-table-column prop="price" label="单价" width="100" />
    <el-table-column prop="goods_num" label="数量" width="80" />
    <el-table-column prop="total_amount" label="金额" width="110" />
    <el-table-column prop="type" label="类型" width="90">
      <template #default="{ row }">
        <el-tag type="warning">{{ row.type === 2 ? '信息单' : '类型' + row.type }}</el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="create_time" label="创建时间" width="170" />
    <el-table-column label="操作" width="100" fixed="right">
      <template #default="{ row }">
        <el-button link type="danger" @click="remove(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>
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
const type = ref('')

async function load() {
  loading.value = true
  try {
    const d = await request.post('/admin/cart/index', {
      page: page.value, limit: pageSize.value, keyword: keyword.value, type: type.value
    })
    list.value = pickList(d)
    total.value = pickTotal(d)
  } finally {
    loading.value = false
  }
}
function reload() { page.value = 1; load() }
function onPagerChange(p, s) { page.value = p; pageSize.value = s; load() }
async function remove(row) {
  await ElMessageBox.confirm('确认删除该信息单？', '提示', { type: 'warning' })
  await request.post('/admin/cart/del', { id: row.id })
  ElMessage.success('删除成功')
  load()
}
load()
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
</style>
