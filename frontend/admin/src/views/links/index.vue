<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">友链管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="友链标题" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="友链标题" min-width="160" show-overflow-tooltip />
      <el-table-column prop="url" label="友链地址" min-width="200" show-overflow-tooltip />
      <el-table-column prop="target" label="打开方式" width="110">
        <template #default="{ row }">{{ row.target === 1 ? '新页面' : '本页面' }}</template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 友链'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="友链标题" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="友链地址" prop="url"><el-input v-model="form.url" placeholder="https://" /></el-form-item>
        <el-form-item label="打开方式" prop="target">
          <el-select v-model="form.target" style="width:100%">
            <el-option label="新页面" :value="1" />
            <el-option label="本页面" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="2" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'

const fields = [
  { key: 'name', label: '友链标题', type: 'text', required: true },
  { key: 'url', label: '友链地址', type: 'text', required: true },
  { key: 'target', label: '打开方式', type: 'select', required: true, default: 1 },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/links/index',
  addUrl: '/admin/links/add',
  editUrl: '/admin/links/edit',
  delUrl: '/admin/links/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
