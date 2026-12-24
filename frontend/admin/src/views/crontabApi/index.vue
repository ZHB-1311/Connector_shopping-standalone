<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">定时任务</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增任务</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
        <el-button type="success" @click="reloadServer" :loading="reloading">重启服务</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="title" label="任务名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="exec" label="执行方式" width="120">
        <template #default="{ row }">{{ execLabel(row.exec) }}</template>
      </el-table-column>
      <el-table-column prop="url" label="目标URL" min-width="280" show-overflow-tooltip />
      <el-table-column prop="frequency" label="频率表达式" min-width="180" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '运行' : '停止' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="180" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="primary" @click="viewFlow(row)">日志</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 定时任务'" width="640px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="任务名" prop="title"><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="执行方式" prop="exec">
          <el-select v-model="form.exec" style="width:100%">
            <el-option label="GET请求" value="1" />
            <el-option label="POST请求" value="2" />
            <el-option label="命令行" value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="目标URL" prop="url"><el-input v-model="form.url" placeholder="http(s)://" /></el-form-item>
        <el-form-item label="频率类型" prop="freq_type">
          <el-select v-model="form.freq_type" style="width:100%">
            <el-option label="每N秒" :value="1" />
            <el-option label="每N分钟" :value="2" />
            <el-option label="每N小时" :value="3" />
            <el-option label="每N天" :value="4" />
            <el-option label="每天定时" :value="5" />
            <el-option label="每周定时" :value="6" />
            <el-option label="每月定时" :value="7" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="[1,5,6,7].includes(form.freq_type)" label="秒(0-59)" prop="second">
          <el-input-number v-model="form.second" :min="0" :max="59" />
        </el-form-item>
        <el-form-item v-if="[5,6,7].includes(form.freq_type)" label="分(0-59)" prop="minute">
          <el-input-number v-model="form.minute" :min="0" :max="59" />
        </el-form-item>
        <el-form-item v-if="[5,6,7].includes(form.freq_type)" label="时(0-23)" prop="hour">
          <el-input-number v-model="form.hour" :min="0" :max="23" />
        </el-form-item>
        <el-form-item v-if="[1].includes(form.freq_type)" label="间隔秒数" prop="second">
          <el-input-number v-model="form.second" :min="1" />
        </el-form-item>
        <el-form-item v-if="[2].includes(form.freq_type)" label="间隔分钟数" prop="minute">
          <el-input-number v-model="form.minute" :min="1" />
        </el-form-item>
        <el-form-item v-if="[3].includes(form.freq_type)" label="间隔小时数" prop="hour">
          <el-input-number v-model="form.hour" :min="1" />
        </el-form-item>
        <el-form-item v-if="[4].includes(form.freq_type)" label="间隔天数" prop="day">
          <el-input-number v-model="form.day" :min="1" />
        </el-form-item>
        <el-form-item v-if="[6].includes(form.freq_type)" label="星期(0-6,0=周日)" prop="week">
          <el-input-number v-model="form.week" :min="0" :max="6" />
        </el-form-item>
        <el-form-item v-if="[7].includes(form.freq_type)" label="日期(1-31)" prop="day">
          <el-input-number v-model="form.day" :min="1" :max="31" />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="运行" :value="1" />
            <el-option label="停止" :value="0" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="flowVisible" title="执行日志" width="760px" destroy-on-close>
      <el-table v-loading="flowLoading" :data="flowList" border stripe max-height="460">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="title" label="任务名" min-width="160" show-overflow-tooltip />
        <el-table-column prop="code" label="返回码" width="100" />
        <el-table-column prop="info" label="信息" min-width="200" show-overflow-tooltip />
        <el-table-column prop="create_time" label="执行时间" width="170" />
      </el-table>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)

const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const reloading = ref(false)
const flowVisible = ref(false)
const flowLoading = ref(false)
const flowList = ref([])

const formFields = [
  { key: 'title', label: '任务名', default: '' },
  { key: 'exec', label: '执行方式', default: '1' },
  { key: 'url', label: '目标URL', default: '' },
  { key: 'freq_type', label: '频率类型', default: 1 },
  { key: 'second', label: '秒', default: 0 },
  { key: 'minute', label: '分', default: 0 },
  { key: 'hour', label: '时', default: 0 },
  { key: 'day', label: '日', default: 1 },
  { key: 'week', label: '周', default: 0 },
  { key: 'status', label: '状态', default: 1 }
]

const formRules = {
  title: [{ required: true, message: '请填写任务名', trigger: 'blur' }],
  url: [{ required: true, message: '请填写目标URL', trigger: 'blur' }]
}

const execMap = { '1': 'GET请求', '2': 'POST请求', '3': '命令行' }
const execLabel = (v) => execMap[String(v)] || v || '-'

async function load() {
  loading.value = true
  try {
    const res = await request.get('/admin/crontabApi/index', { params: { page: page.value, limit: pageSize.value } })
    const arr = Array.isArray(res) ? res : (res?.data?.list || res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.data?.count || res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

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
    const url = editing.value ? '/admin/crontabApi/edit' : '/admin/crontabApi/add'
    const payload = {
      title: form.title,
      exec: form.exec,
      url: form.url,
      status: form.status,
      frequency: {
        type: Number(form.freq_type),
        second: Number(form.second) || 0,
        minute: Number(form.minute) || 0,
        hour: Number(form.hour) || 0,
        day: Number(form.day) || 1,
        week: Number(form.week) || 0
      }
    }
    if (editing.value) payload.id = form.id
    await request.post(url, payload)
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    dialogVisible.value = false
    load()
  } catch (e) {} finally { saving.value = false }
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该任务？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/admin/crontabApi/del', { id: row.id })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

async function reloadServer() {
  reloading.value = true
  try {
    await request.post('/admin/crontabApi/reload', {})
    ElMessage.success('已重启')
  } catch (e) {} finally { reloading.value = false }
}

async function viewFlow(row) {
  flowVisible.value = true
  flowLoading.value = true
  try {
    const res = await request.get('/admin/crontabApi/flow', { params: { id: row.id, page: 1, limit: 50 } })
    const arr = Array.isArray(res) ? res : (res?.data?.list || res?.data || res?.list || [])
    flowList.value = arr
  } catch (e) { flowList.value = [] } finally { flowLoading.value = false }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
