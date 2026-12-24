<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">站点地图</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="站点名称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="site_name" label="站点名称" min-width="160" show-overflow-tooltip />
      <el-table-column prop="site_url" label="站点URL" min-width="240" show-overflow-tooltip>
        <template #default="{ row }">
          <el-link v-if="row.site_url" :href="row.site_url" target="_blank" type="primary">{{ row.site_url }}</el-link>
        </template>
      </el-table-column>
      <el-table-column prop="sitemap_type" label="类型" width="100">
        <template #default="{ row }">{{ row.sitemap_type === 1 ? 'XML' : 'HTML' }}</template>
      </el-table-column>
      <el-table-column prop="change_freq" label="更新频率" width="100" />
      <el-table-column prop="priority" label="优先级" width="90" />
      <el-table-column prop="recent_days" label="近N天" width="90" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="last_generate_time" label="最近生成时间" width="170" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 站点地图'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="站点名称" prop="site_name"><el-input v-model="form.site_name" /></el-form-item>
        <el-form-item label="站点URL" prop="site_url"><el-input v-model="form.site_url" placeholder="http(s)://" /></el-form-item>
        <el-form-item label="类型" prop="sitemap_type">
          <el-select v-model="form.sitemap_type" style="width:100%">
            <el-option label="XML" :value="1" />
            <el-option label="HTML" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="更新频率" prop="change_freq">
          <el-select v-model="form.change_freq" style="width:100%">
            <el-option label="always" value="always" />
            <el-option label="hourly" value="hourly" />
            <el-option label="daily" value="daily" />
            <el-option label="weekly" value="weekly" />
            <el-option label="monthly" value="monthly" />
            <el-option label="yearly" value="yearly" />
            <el-option label="never" value="never" />
          </el-select>
        </el-form-item>
        <el-form-item label="优先级" prop="priority"><el-input-number v-model="form.priority" :min="0" :max="1" :step="0.1" /></el-form-item>
        <el-form-item label="包含页面" prop="include_pages"><el-input v-model="form.include_pages" placeholder="页面路径，逗号分隔" /></el-form-item>
        <el-form-item label="最近N天" prop="recent_days"><el-input-number v-model="form.recent_days" :min="0" /></el-form-item>
        <el-form-item label="备注" prop="remark"><el-input v-model="form.remark" type="textarea" :rows="2" /></el-form-item>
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
  { key: 'site_name', label: '站点名称', type: 'text', required: true },
  { key: 'site_url', label: '站点URL', type: 'text', required: true },
  { key: 'sitemap_type', label: '类型', type: 'number', required: true, default: 1 },
  { key: 'change_freq', label: '更新频率', type: 'text', required: true, default: 'daily' },
  { key: 'priority', label: '优先级', type: 'text', required: true, default: '0.8' },
  { key: 'include_pages', label: '包含页面', type: 'text', required: true, default: '' },
  { key: 'recent_days', label: '最近N天', type: 'number', required: true, default: 30 },
  { key: 'remark', label: '备注', type: 'text', required: true, default: '' },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/sitemap/index',
  addUrl: '/admin/sitemap/add',
  editUrl: '/admin/sitemap/edit',
  delUrl: '/admin/sitemap/del',
  delMethod: 'query',
  searchKey: 'site_name',
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
