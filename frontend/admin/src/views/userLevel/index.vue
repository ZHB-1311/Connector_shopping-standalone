<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">用户等级</span>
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
      <el-table-column prop="title" label="等级名称" min-width="140" show-overflow-tooltip />
      <el-table-column prop="level" label="等级值" width="90" />
      <el-table-column prop="discount" label="折扣" width="90" />
      <el-table-column prop="experience" label="经验值" width="100" />
      <el-table-column prop="icon" label="图标" width="90">
        <template #default="{ row }">
          <el-image v-if="row.icon" :src="row.icon" style="width:40px;height:40px" fit="cover" />
        </template>
      </el-table-column>
      <el-table-column prop="status" label="显示" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="remark" label="说明" min-width="160" show-overflow-tooltip />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 用户等级'" width="600px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="等级名称" prop="title"><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="等级值" prop="level"><el-input-number v-model="form.level" :controls="false" style="width:100%" /></el-form-item>
        <el-form-item label="享受折扣" prop="discount"><el-input-number v-model="form.discount" :controls="false" :precision="2" :min="1" :max="100" style="width:100%" /></el-form-item>
        <el-form-item label="经验值" prop="experience"><el-input-number v-model="form.experience" :controls="false" style="width:100%" /></el-form-item>
        <el-form-item label="图标" prop="icon"><el-input v-model="form.icon" placeholder="图标URL" /></el-form-item>
        <el-form-item label="背景图" prop="card_bg"><el-input v-model="form.card_bg" placeholder="会员卡背景URL" /></el-form-item>
        <el-form-item label="是否显示" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="等级说明" prop="remark"><el-input v-model="form.remark" type="textarea" :rows="2" /></el-form-item>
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
  { key: 'title', label: '等级名称', type: 'text', required: true },
  { key: 'level', label: '等级值', type: 'number', required: true, default: 0 },
  { key: 'discount', label: '享受折扣', type: 'number', default: 100 },
  { key: 'experience', label: '经验值', type: 'number', required: true, default: 0 },
  { key: 'icon', label: '图标', type: 'text', required: true },
  { key: 'card_bg', label: '背景图', type: 'text' },
  { key: 'status', label: '是否显示', type: 'select', required: true, default: 1 },
  { key: 'remark', label: '等级说明', type: 'textarea', required: true }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/userLevel/index',
  addUrl: '/admin/userLevel/add',
  editUrl: '/admin/userLevel/edit',
  delUrl: '/admin/userLevel/del',
  delMethod: 'query',
  searchKey: 'title',
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
