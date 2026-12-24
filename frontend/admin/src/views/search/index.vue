<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">热搜管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="关键词" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="word" label="热搜词" min-width="220" show-overflow-tooltip />
      <el-table-column prop="url" label="跳转链接" min-width="240" show-overflow-tooltip>
        <template #default="{ row }">
          <el-link v-if="row.url" :href="row.url" target="_blank" type="primary">{{ row.url }}</el-link>
          <span v-else style="color:#909399">-</span>
        </template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="100" />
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 热搜词'" width="520px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="热搜词" prop="word"><el-input v-model="form.word" /></el-form-item>
        <el-form-item label="跳转链接" prop="url"><el-input v-model="form.url" placeholder="http(s)://" /></el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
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
  { key: 'word', label: '热搜词', type: 'text', required: true },
  { key: 'url', label: '跳转链接', type: 'text', required: true, default: '' },
  { key: 'sort', label: '排序', type: 'number', required: true, default: 0 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  // 后端控制器类名为 HotSearch，但菜单 auth=search/index 是错误路由；
  // 实际可用接口为 /admin/hotSearch/index。
  listUrl: '/admin/hotSearch/index',
  addUrl: '/admin/hotSearch/add',
  editUrl: '/admin/hotSearch/edit',
  delUrl: '/admin/hotSearch/del',
  delMethod: 'query',
  searchKey: 'word',
  formFields: fields
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
