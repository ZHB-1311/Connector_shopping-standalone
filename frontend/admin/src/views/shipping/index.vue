<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">运费模板</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="模板名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="运费模板名" min-width="180" show-overflow-tooltip />
      <el-table-column prop="type" label="计费方式" width="120">
        <template #default="{ row }">{{ ({ 1: '按重量', 2: '按件数', 3: '按体积' })[row.type] || row.type }}</template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="80" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 运费模板'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="运费模板名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="计费方式" prop="type">
          <el-select v-model="form.type" style="width:100%">
            <el-option label="按重量" :value="1" />
            <el-option label="按件数" :value="2" />
            <el-option label="按体积" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序值" prop="sort"><el-input-number v-model="form.sort" :controls="false" style="width:100%" /></el-form-item>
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
  { key: 'name', label: '运费模板名', type: 'text', required: true },
  { key: 'type', label: '计费方式', type: 'select', required: true, default: 1 },
  { key: 'sort', label: '排序值', type: 'number', required: true, default: 0 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/shipping/index',
  addUrl: '/admin/shipping/add',
  editUrl: '/admin/shipping/edit',
  delUrl: '/admin/shipping/del',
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
