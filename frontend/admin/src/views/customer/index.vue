<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">客户案例</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="客户名称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="img" label="Logo" width="90">
        <template #default="{ row }">
          <el-image v-if="row.img" :src="row.img" style="width:48px;height:48px" fit="cover" :preview-src-list="[row.img]" preview-teleported />
        </template>
      </el-table-column>
      <el-table-column prop="name" label="客户名称" min-width="180" show-overflow-tooltip />
      <el-table-column prop="cont" label="描述" min-width="240" show-overflow-tooltip />
      <el-table-column prop="url" label="链接" min-width="180" show-overflow-tooltip>
        <template #default="{ row }">
          <el-link v-if="row.url" :href="row.url" target="_blank" type="primary">{{ row.url }}</el-link>
        </template>
      </el-table-column>
      <el-table-column prop="type" label="类型" width="100">
        <template #default="{ row }">{{ row.type === 1 ? '图片' : '文字' }}</template>
      </el-table-column>
      <el-table-column prop="ord1" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 客户案例'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="客户名称" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="描述" prop="cont"><el-input v-model="form.cont" type="textarea" :rows="3" /></el-form-item>
        <el-form-item label="Logo URL" prop="img"><el-input v-model="form.img" placeholder="图片URL" /></el-form-item>
        <el-form-item label="链接" prop="url"><el-input v-model="form.url" placeholder="http(s)://" /></el-form-item>
        <el-form-item label="类型" prop="type">
          <el-select v-model="form.type" style="width:100%">
            <el-option label="图片" :value="1" />
            <el-option label="文字" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序" prop="ord1"><el-input-number v-model="form.ord1" :min="0" /></el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="2" />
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
  { key: 'name', label: '客户名称', type: 'text', required: true },
  { key: 'cont', label: '描述', type: 'text', required: true },
  { key: 'img', label: 'Logo URL', type: 'text', required: true },
  { key: 'url', label: '链接', type: 'text', required: true },
  { key: 'type', label: '类型', type: 'number', required: true, default: 1 },
  { key: 'ord1', label: '排序', type: 'number', required: true, default: 0 },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/customer/index',
  addUrl: '/admin/customer/add',
  editUrl: '/admin/customer/edit',
  delUrl: '/admin/customer/del',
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
