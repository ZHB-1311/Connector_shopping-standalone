<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">城市管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-select v-model="level" style="width:140px" @change="reload">
          <el-option label="全部层级" :value="0" />
          <el-option label="省级" :value="1" />
          <el-option label="市级" :value="2" />
          <el-option label="区/县级" :value="3" />
        </el-select>
        <el-select v-model="pid" style="width:200px" filterable clearable placeholder="按上级筛选" @change="reload">
          <el-option v-for="p in parents" :key="p.id" :label="p.name" :value="p.id" />
        </el-select>
        <el-input v-model="keyword" placeholder="城市名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="城市名" min-width="160" />
      <el-table-column prop="shortname" label="简称" width="120" />
      <el-table-column prop="level" label="层级" width="100">
        <template #default="{ row }">{{ ['', '省', '市', '区/县'][row.level] || row.level }}</template>
      </el-table-column>
      <el-table-column prop="longitude" label="经度" width="120" />
      <el-table-column prop="latitude" label="纬度" width="120" />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="is_show" label="显示" width="90">
        <template #default="{ row }">
          <el-tag :type="row.is_show === 1 ? 'success' : 'info'">{{ row.is_show === 1 ? '显示' : '隐藏' }}</el-tag>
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
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 城市'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="上级" prop="pid">
          <el-select v-model="form.pid" style="width:100%" filterable>
            <el-option label="顶级(省)" :value="0" />
            <el-option v-for="p in parents" :key="p.id" :label="p.name" :value="p.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="城市名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="简称" prop="shortname"><el-input v-model="form.shortname" /></el-form-item>
        <el-form-item label="层级" prop="level">
          <el-select v-model="form.level" style="width:100%">
            <el-option label="省" :value="1" />
            <el-option label="市" :value="2" />
            <el-option label="区/县" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="经度" prop="longitude"><el-input v-model="form.longitude" /></el-form-item>
        <el-form-item label="纬度" prop="latitude"><el-input v-model="form.latitude" /></el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="是否显示" prop="is_show">
          <el-select v-model="form.is_show" style="width:100%">
            <el-option label="显示" :value="1" />
            <el-option label="隐藏" :value="0" />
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
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const level = ref(0)
const pid = ref(0)

const parents = ref([])
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const formFields = [
  { key: 'pid', label: '上级', default: 0 },
  { key: 'name', label: '城市名', required: true },
  { key: 'shortname', label: '简称', default: '' },
  { key: 'level', label: '层级', default: 1 },
  { key: 'longitude', label: '经度', default: '' },
  { key: 'latitude', label: '纬度', default: '' },
  { key: 'sort', label: '排序', default: 0 },
  { key: 'is_show', label: '是否显示', default: 1 }
]

const formRules = {
  name: [{ required: true, message: '请填写城市名', trigger: 'blur' }]
}

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value, pid: pid.value || 0, level: level.value || 0 }
    if (keyword.value) body.name = keyword.value
    const res = await request.post('/admin/city/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function fillForm(row) {
  const d = {}
  for (const f of formFields) d[f.key] = (row && row[f.key] !== undefined) ? row[f.key] : (f.default !== undefined ? f.default : '')
  if (row?.id !== undefined) d.id = row.id
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, d)
}

function openForm(row) {
  editing.value = !!row
  fillForm(row || {})
  dialogVisible.value = true
}

async function save() {
  try { await formRef.value?.validate() } catch (e) { return }
  saving.value = true
  try {
    const url = editing.value ? '/admin/city/edit' : '/admin/city/add'
    await request.post(url, { ...form })
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    dialogVisible.value = false
    load()
    loadParents()
  } catch (e) {} finally { saving.value = false }
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该城市？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/city/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
    loadParents()
  } catch (e) {}
}

async function loadParents() {
  try {
    // 取所有上级（省+市）
    const res = await request.post('/admin/city/index', { pid: 0, level: 0, page: 1, limit: 9999 })
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    parents.value = arr
  } catch (e) { parents.value = [] }
}

onMounted(() => {
  load()
  loadParents()
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
