<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">商城公告</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openEditor()">新增公告</el-button>
        <el-input
          v-model="keyword"
          placeholder="公告标题"
          clearable
          style="width: 220px"
          @keyup.enter="search"
          @clear="search"
        />
        <el-button type="primary" :icon="Search" @click="search">查询</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>
    </div>

    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="title" label="标题" min-width="320" show-overflow-tooltip />
      <el-table-column label="置顶" width="100">
        <template #default="{ row }">
          <el-tag v-if="row.is_top === 1" type="danger" effect="dark">已置顶</el-tag>
          <span v-else class="muted">—</span>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="发布时间" width="180" />
      <el-table-column prop="update_time" label="更新时间" width="180" />
      <el-table-column label="操作" width="220" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEditor(row)">编辑</el-button>
          <el-button link type="warning" @click="toggleTop(row)">
            {{ row.is_top === 1 ? '取消置顶' : '置顶' }}
          </el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无公告" :image-size="70" /></template>
    </el-table>

    <el-pagination
      class="pager"
      background
      layout="total, sizes, prev, pager, next"
      :total="total"
      :page-size="pageSize"
      :current-page="page"
      :page-sizes="[10, 20, 50]"
      @size-change="(s) => { pageSize = s; page = 1; load() }"
      @current-change="(p) => { page = p; load() }"
    />

    <AnnouncementEditor v-model="editorVisible" :row="editorRow" @saved="onSaved" />
  </el-card>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'
import AnnouncementEditor from './AnnouncementEditor.vue'

const list = ref([])
const total = ref(0)
const page = ref(1)
const pageSize = ref(10)
const keyword = ref('')
const loading = ref(false)

const editorVisible = ref(false)
const editorRow = ref(null)

async function load() {
  loading.value = true
  try {
    const d = await request.get('/admin/announcement/index', {
      params: { page: page.value, limit: pageSize.value, keyword: keyword.value }
    })
    list.value = d.list || []
    total.value = Number(d.total || 0)

    // 当前页被删空时回到上一页
    if (!list.value.length && page.value > 1) {
      page.value -= 1
      loading.value = false
      return load()
    }
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

function search() {
  page.value = 1
  load()
}

function openEditor(row = null) {
  editorRow.value = row
  editorVisible.value = true
}

function onSaved() {
  load()
}

async function toggleTop(row) {
  const next = row.is_top === 1 ? 0 : 1
  try {
    await request.post('/admin/announcement/top', { id: row.id, is_top: next })
    ElMessage.success(next === 1 ? '已置顶' : '已取消置顶')
    load()
  } catch {
    /* 拦截器已提示，保持原状态 */
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm('确定永久删除这条公告吗？删除后无法恢复。', '删除公告', {
      type: 'warning',
      confirmButtonText: '永久删除',
      cancelButtonText: '取消',
      confirmButtonClass: 'el-button--danger'
    })
  } catch {
    return
  }

  try {
    await request.post('/admin/announcement/del', { id: row.id })
    ElMessage.success('删除成功')
    load()
  } catch {
    /* 拦截器已提示 */
  }
}

onMounted(load)
</script>

<style scoped>
.bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 14px;
}
.title {
  color: #303133;
  font-size: 16.5px;
  font-weight: 600;
}
.ops {
  display: flex;
  align-items: center;
  gap: 8px;
}
.pager {
  margin-top: 14px;
  justify-content: flex-end;
}
.muted {
  color: #909399;
}
</style>
