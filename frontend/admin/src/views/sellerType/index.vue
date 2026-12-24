<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">商户类型</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="类型名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="类型名" min-width="180" show-overflow-tooltip />
      <el-table-column prop="is_ensure" label="保证金" width="120">
        <template #default="{ row }">
          <el-tag :type="row.is_ensure === 1 ? 'warning' : 'info'">{{ row.is_ensure === 1 ? '有' : '无' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="ensure_amount" label="保证金金额" width="140" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 商户类型'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="类型名称" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="是否有保证金" prop="is_ensure">
          <el-select v-model="form.is_ensure" style="width:100%">
            <el-option label="有" :value="1" />
            <el-option label="无" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="保证金金额" prop="ensure_amount">
          <el-input-number v-model="form.ensure_amount" :controls="false" :precision="2" style="width:100%" />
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
  { key: 'name', label: '类型名称', type: 'text', required: true },
  { key: 'is_ensure', label: '是否有保证金', type: 'select', required: true, default: 2 },
  { key: 'ensure_amount', label: '保证金金额', type: 'number', default: 0 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/sellerType/index',
  addUrl: '/admin/sellerType/add',
  editUrl: '/admin/sellerType/edit',
  delUrl: '/admin/sellerType/del',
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
