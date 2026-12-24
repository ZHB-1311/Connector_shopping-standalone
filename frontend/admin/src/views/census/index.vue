<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">商品统计</span>
      <div class="ops">
        <el-date-picker v-model="date" type="date" placeholder="选择日期" value-format="YYYY-MM-DD"
          clearable style="width:180px" @change="load" />
        <el-button type="primary" :icon="Search" @click="load">查询</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>
    </div>
    <el-row :gutter="12" class="cards">
      <el-col :span="6">
        <el-card shadow="hover" class="stat">
          <div class="stat-num">{{ stats.total || 0 }}</div>
          <div class="stat-label">商品总数</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card shadow="hover" class="stat">
          <div class="stat-num success">{{ stats.online || 0 }}</div>
          <div class="stat-label">上架中</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card shadow="hover" class="stat">
          <div class="stat-num info">{{ stats.offline || 0 }}</div>
          <div class="stat-label">已下架</div>
        </el-card>
      </el-col>
      <el-col :span="6">
        <el-card shadow="hover" class="stat">
          <div class="stat-num warning">{{ stats.today || 0 }}</div>
          <div class="stat-label">今日新增</div>
        </el-card>
      </el-col>
    </el-row>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 380px)" style="margin-top:16px">
      <el-table-column label="排名" width="80" type="index" :index="(i)=>i+1" />
      <el-table-column prop="name" label="商品名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="sales" label="销量" width="100" />
      <el-table-column prop="views" label="浏览量" width="100" />
      <el-table-column prop="stock" label="库存" width="100" />
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const date = ref('')
const stats = ref({ total: 0, online: 0, offline: 0, today: 0 })

async function load() {
  loading.value = true
  try {
    const body = {}
    if (date.value) body.date = date.value
    const res = await request.get('/addons/census/admin.census/goods', { params: body })
    const data = res || {}
    stats.value = {
      total: data.total || data.stats?.total || 0,
      online: data.online || data.stats?.online || 0,
      offline: data.offline || data.stats?.offline || 0,
      today: data.today || data.stats?.today || 0
    }
    list.value = Array.isArray(data.list) ? data.list : (Array.isArray(data.rank) ? data.rank : (Array.isArray(data.rows) ? data.rows : (Array.isArray(data.data) ? data.data : [])))
  } catch (e) { list.value = []; stats.value = { total: 0, online: 0, offline: 0, today: 0 } } finally { loading.value = false }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.cards { margin-bottom: 8px; }
.stat { text-align: center; }
.stat-num { font-size: 28.5px; font-weight: 700; color: #303133; }
.stat-num.success { color: #67c23a; }
.stat-num.info { color: #909399; }
.stat-num.warning { color: #e6a23c; }
.stat-label { font-size: 13.5px; color: #909399; margin-top: 4px; }
</style>
