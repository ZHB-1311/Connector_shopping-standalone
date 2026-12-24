<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">管理员管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="登录名/昵称" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="avatar" label="头像" width="80">
        <template #default="{ row }">
          <el-avatar v-if="row.avatar" :src="row.avatar" :size="32" />
        </template>
      </el-table-column>
      <el-table-column prop="name" label="登录名" min-width="140" show-overflow-tooltip />
      <el-table-column prop="nickname" label="昵称" min-width="140" show-overflow-tooltip />
      <el-table-column prop="role_id" label="角色" width="140">
        <template #default="{ row }">{{ roleName(row.role_id) }}</template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '正常' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="last_login_time" label="最近登录" width="170" />
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)" :disabled="row.id === 1">编辑</el-button>
          <el-button link type="danger" @click="remove(row)" :disabled="row.id === 1">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 管理员'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="登录名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="昵称" prop="nickname"><el-input v-model="form.nickname" /></el-form-item>
        <el-form-item v-if="!editing" label="密码" prop="password"><el-input v-model="form.password" type="password" show-password /></el-form-item>
        <el-form-item label="头像" prop="avatar"><el-input v-model="form.avatar" placeholder="头像URL" /></el-form-item>
        <el-form-item label="所属角色" prop="role_id">
          <el-select v-model="form.role_id" style="width:100%" placeholder="选择角色">
            <el-option v-for="r in roles" :key="r.id" :label="r.name" :value="r.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="正常" :value="1" />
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
import { ref, onMounted } from 'vue'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { useCrudPage } from '@/composables/useCrudPage'
import request from '@/utils/request'

const fields = [
  { key: 'name', label: '登录名', type: 'text', required: true },
  { key: 'nickname', label: '昵称', type: 'text', required: true },
  { key: 'password', label: '密码', type: 'text', required: true },
  { key: 'avatar', label: '头像', type: 'text', required: true },
  { key: 'role_id', label: '所属角色', type: 'number', required: true, default: 0 },
  { key: 'status', label: '状态', type: 'select', required: true, default: 1 }
]

const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save, remove
} = useCrudPage({
  listUrl: '/admin/admin/index',
  addUrl: '/admin/admin/add',
  editUrl: '/admin/admin/edit',
  delUrl: '/admin/admin/del',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields,
  omitOnEdit: ['password']   // 编辑时不提交密码（后端 edit 场景也不校验密码）
})

const roles = ref([])
function roleName(id) {
  const r = roles.value.find((x) => x.id === id)
  return r ? r.name : (id === 1 ? '超级管理员' : id)
}
onMounted(async () => {
  load()
  try {
    // 后端 add/edit 的 GET 分支返回可选角色列表
    const res = await request.get('/admin/admin/add')
    roles.value = Array.isArray(res) ? res : (res?.data || [])
  } catch (e) { /* ignore */ }
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
