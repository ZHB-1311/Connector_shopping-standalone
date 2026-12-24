<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">分销等级</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="等级名称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="等级名称" min-width="140" show-overflow-tooltip />
      <el-table-column prop="level" label="等级值" width="80" />
      <el-table-column prop="commission" label="佣金比例" width="100">
        <template #default="{ row }">{{ row.commission || 0 }}%</template>
      </el-table-column>
      <el-table-column prop="upgrade" label="升级条件" width="120" />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '启用' : '停用' }}</el-tag>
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 分销等级'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="等级名称" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="等级值" prop="level"><el-input-number v-model="form.level" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="佣金比例" prop="commission"><el-input-number v-model="form.commission" :controls="false" :precision="2" :min="0" :max="100" style="width:100%" /></el-form-item>
        <el-form-item label="升级条件" prop="upgrade"><el-input-number v-model="form.upgrade" :controls="false" :min="0" style="width:100%" /></el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :controls="false" style="width:100%" /></el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="0" />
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
  { key: 'name', label: '等级名称', type: 'text', required: true },
  { key: 'level', label: '等级值', type: 'number', required: true, default: 1 },
  { key: 'commission', label: '佣金比例', type: 'number', required: true, default: 0 },
  { key: 'upgrade', label: '升级条件', type: 'number', default: 0 },
  { key: 'sort', label: '排序', type: 'number', default: 0 },
  { key: 'status', label: '状态', type: 'select', default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/addons/agent/admin.agentLevel/index',
  addUrl: '/addons/agent/admin.agentLevel/add',
  editUrl: '/addons/agent/admin.agentLevel/edit',
  delUrl: '/addons/agent/admin.agentLevel/del',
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
