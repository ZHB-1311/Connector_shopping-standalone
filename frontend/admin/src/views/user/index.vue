<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    @change="onPagerChange">
    <template #toolbar>
      <span class="title">用户管理</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增用户</el-button>
      </div>

      <div class="group-tabs">
        <button type="button" class="g-tab" :class="{ active: filters.group_id === '' }" @click="setGroup('')">
          全部用户
        </button>
        <button v-for="g in groups" :key="g.id" type="button" class="g-tab"
          :class="{ active: filters.group_id === g.id }" @click="setGroup(g.id)">
          {{ groupLabel(g) }}
        </button>
        <span class="g-hint">「管理员」分组可直接登录后台；「运维」分组不能登录后台，仅可在前台使用商品信息修改与海报/信息单</span>
      </div>

      <div class="filters">
        <el-input v-model="filters.nickname" placeholder="昵称（模糊）" clearable style="width:150px"
          @keyup.enter="reload" @clear="reload" />
        <el-input v-model="filters.phone" placeholder="手机号（精确）" clearable style="width:150px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="filters.source_id" placeholder="注册来源" clearable style="width:120px" @change="reload">
          <el-option v-for="(label, val) in sources" :key="val" :label="label" :value="Number(val)" />
        </el-select>
        <el-date-picker v-model="filters.register_time" type="datetimerange" value-format="YYYY-MM-DD HH:mm:ss"
          range-separator="~" start-placeholder="注册开始" end-placeholder="注册结束" style="width:330px" />
        <el-date-picker v-model="filters.last_visit_time" type="datetimerange" value-format="YYYY-MM-DD HH:mm:ss"
          range-separator="~" start-placeholder="访问开始" end-placeholder="访问结束" style="width:330px" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="resetFilters">重置</el-button>
      </div>
    </template>

    <el-table-column prop="id" label="ID" width="80" />
    <el-table-column prop="avatar" label="头像" width="70">
      <template #default="{ row }">
        <el-avatar v-if="row.avatar" :src="row.avatar" :size="32" />
        <el-avatar v-else :size="32"><el-icon><User /></el-icon></el-avatar>
      </template>
    </el-table-column>
    <el-table-column prop="nickname" label="昵称" min-width="140" show-overflow-tooltip />
    <el-table-column prop="username" label="用户名" width="120" show-overflow-tooltip>
      <template #default="{ row }">{{ row.username || '-' }}</template>
    </el-table-column>
    <el-table-column prop="phone" label="手机号" width="130" />
    <el-table-column prop="group_id" label="分组" width="110">
      <template #default="{ row }">
        <el-tag :type="groupTagType(row.group_id)" size="small">
          {{ groupName(row) }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="balance" label="余额" width="100">
      <template #default="{ row }">¥{{ row.balance || 0 }}</template>
    </el-table-column>
    <el-table-column prop="integral" label="积分" width="80" />
    <el-table-column prop="status" label="状态" width="90">
      <template #default="{ row }">
        <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '正常' : '禁用' }}</el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="register_time" label="注册时间" width="170" />
    <el-table-column label="操作" width="300" fixed="right">
      <template #default="{ row }">
        <el-button link type="primary" @click="openForm(row)">编辑</el-button>
        <el-button link type="warning" @click="openBalance(row)">修改余额</el-button>
        <el-button v-if="row.group_id !== 1" link type="danger" @click="setAdmin(row)">设为管理员</el-button>
        <el-button v-else link type="success" @click="unsetAdmin(row)">取消管理员</el-button>
        <el-button link :type="row.status === 1 ? 'danger' : 'success'" @click="toggleStatus(row)">
          {{ row.status === 1 ? '禁用' : '启用' }}
        </el-button>
      </template>
    </el-table-column>
  </DataTable>

  <FormDialog ref="formRef" v-model="dialogVisible" :editing="editing"
    :title="(editing ? '编辑' : '新增') + ' · 用户'" width="640px"
    :model="form" :fields="fields" :rules="formRules" :loading="saving" @submit="save" />

  <el-dialog v-model="balanceVisible" title="修改余额" width="440px">
    <el-form label-width="90px">
      <el-form-item label="当前余额">
        <span>¥{{ balanceForm.balance }}</span>
      </el-form-item>
      <el-form-item label="类型">
        <el-radio-group v-model="balanceForm.type">
          <el-radio :value="1">增加</el-radio>
          <el-radio :value="2">减少</el-radio>
        </el-radio-group>
      </el-form-item>
      <el-form-item label="金额">
        <el-input-number v-model="balanceForm.amount" :controls="false" :precision="2" :min="0.01" style="width:100%" />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="balanceVisible = false">取消</el-button>
      <el-button type="primary" :loading="balanceSaving" @click="submitBalance">确定</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Search, Refresh, User } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import DataTable from '@/components/DataTable.vue'
import FormDialog from '@/components/FormDialog.vue'

const ADMIN_GROUP_ID = 1

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const groups = ref([])
const sources = ref({})
const hasAgent = ref(false)

const filters = reactive({
  nickname: '',
  phone: '',
  group_id: '',
  source_id: '',
  register_time: [],
  last_visit_time: []
})

// 仅「昵称 / 用户名 / 密码 / 手机号」必填，其余选填
const fields = [
  { key: 'nickname', label: '昵称', type: 'text', required: true },
  { key: 'username', label: '用户名', type: 'text', required: true, placeholder: '用于后台登录' },
  { key: 'password', label: '密码', type: 'password', required: true, hideOnEdit: false, placeholder: '留空则不修改' },
  { key: 'phone', label: '手机号', type: 'text', required: true },
  { key: 'email', label: '邮箱', type: 'text', placeholder: '选填' },
  { key: 'avatar', label: '头像', type: 'text', placeholder: '选填，图片URL' },
  { key: 'sex', label: '性别', type: 'select', default: 0,
    options: [{ label: '未知', value: 0 }, { label: '男', value: 1 }, { label: '女', value: 2 }] },
  { key: 'real_name', label: '真实姓名', type: 'text', placeholder: '选填' },
  { key: 'group_id', label: '分组', type: 'select', default: 4,
    options: () => groups.value.map((g) => ({ label: groupLabel(g), value: g.id })) },
  { key: 'balance', label: '余额', type: 'number', default: 0, min: 0, precision: 2 },
  { key: 'integral', label: '积分', type: 'number', default: 0, min: 0 },
  { key: 'status', label: '状态', type: 'select', default: 1,
    options: [{ label: '正常', value: 1 }, { label: '禁用', value: 2 }] }
]

const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const formRules = computed(() => {
  // 编辑态不做任何必填校验：只看不改也能保存
  if (editing.value) return {}
  const r = {}
  for (const f of fields) {
    if (f.required) r[f.key] = [{ required: true, message: `请填写${f.label}`, trigger: ['blur', 'change'] }]
  }
  return r
})

function groupLabel(g) {
  const id = typeof g === 'object' ? g.id : g
  const name = typeof g === 'object' ? g.name : ''
  if (id === 1) return '管理员'
  if (id === 2) return '运维'
  if (id === 3) return 'VIP'
  if (id === 4) return '用户'
  return name || ('分组' + id)
}

function defaults() {
  const d = {}
  for (const f of fields) {
    if (f.default !== undefined) d[f.key] = f.default
    else if (f.type === 'number') d[f.key] = 0
    else d[f.key] = ''
  }
  return d
}

function openForm(row) {
  editing.value = !!row
  const d = defaults()
  if (row) {
    for (const f of fields) {
      // 密码不回填哈希：编辑时留空即不修改
      if (f.key === 'password') { d[f.key] = ''; continue }
      if (row[f.key] !== undefined && row[f.key] !== null) d[f.key] = row[f.key]
    }
    d.id = row.id
  }
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, d)
  dialogVisible.value = true
}

function buildBody() {
  const body = new URLSearchParams()
  body.append('page', page.value)
  body.append('limit', pageSize.value)
  if (filters.nickname) body.append('nickname', filters.nickname)
  if (filters.phone) body.append('phone', filters.phone)
  if (filters.group_id != null && filters.group_id !== '') body.append('group_id', filters.group_id)
  if (filters.source_id != null && filters.source_id !== '') body.append('source_id', filters.source_id)
  if (Array.isArray(filters.register_time) && filters.register_time.length === 2) {
    body.append('register_time[0]', filters.register_time[0])
    body.append('register_time[1]', filters.register_time[1])
  }
  if (Array.isArray(filters.last_visit_time) && filters.last_visit_time.length === 2) {
    body.append('last_visit_time[0]', filters.last_visit_time[0])
    body.append('last_visit_time[1]', filters.last_visit_time[1])
  }
  return body
}

async function load() {
  loading.value = true
  try {
    const res = await request.post('/admin/user/index', buildBody())
    list.value = pickList(res)
    total.value = pickTotal(res, list.value.length)
    if (res?.base) {
      groups.value = res.base.group || []
      sources.value = res.base.source || {}
    }
    if (res?.agent !== undefined) hasAgent.value = !!res.agent
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function reload() { page.value = 1; load() }
function setGroup(id) {
  filters.group_id = id
  reload()
}
function resetFilters() {
  filters.nickname = ''
  filters.phone = ''
  filters.group_id = ''
  filters.source_id = ''
  filters.register_time = []
  filters.last_visit_time = []
  reload()
}
function onPagerChange(p, s) {
  if (s) pageSize.value = s
  page.value = p
  load()
}

function groupName(row) {
  if (row.group_id) return groupLabel({ id: row.group_id, name: row.group_v2?.name })
  return '-'
}

function groupTagType(id) {
  if (id === 1) return 'danger'
  if (id === 2) return 'warning'
  if (id === 3) return 'success'
  return 'info'
}

async function save() {
  try { await formRef.value?.validate() } catch (e) { return }
  saving.value = true
  try {
    const payload = {}
    for (const f of fields) {
      if (editing.value && f.hideOnEdit) continue
      // 编辑时密码留空则不改密码
      if (editing.value && f.key === 'password' && !form[f.key]) continue
      payload[f.key] = form[f.key]
    }
    if (editing.value) payload.id = form.id
    await request.post(editing.value ? '/admin/user/edit' : '/admin/user/add', payload)
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    dialogVisible.value = false
    load()
  } catch (e) { /* 拦截器已提示 */ } finally {
    saving.value = false
  }
}

// 设为/取消管理员：管理员 = group_id=1，可直接登录后台
async function changeGroup(row, groupId, tip) {
  try { await ElMessageBox.confirm(tip, '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/admin/user/edit', {
      id: row.id,
      nickname: row.nickname,
      phone: row.phone,
      status: row.status,
      group_id: groupId
    })
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

async function setAdmin(row) {
  if (!row.username || !row.password) {
    ElMessage.warning('该用户缺少用户名或密码，请先编辑补齐后再设为管理员')
    openForm(row)
    return
  }
  await changeGroup(row, ADMIN_GROUP_ID, `确定将「${row.nickname}」设为管理员？设为管理员后可用其用户名/手机号登录后台。`)
}

async function unsetAdmin(row) {
  await changeGroup(row, 4, `确定取消「${row.nickname}」的管理员身份？将变为普通用户。`)
}

const balanceVisible = ref(false)
const balanceSaving = ref(false)
const balanceForm = ref({ user_id: 0, balance: 0, type: 1, amount: 0 })
function openBalance(row) {
  balanceForm.value = { user_id: row.id, balance: row.balance || 0, type: 1, amount: 0 }
  balanceVisible.value = true
}
async function submitBalance() {
  const { user_id, type, amount } = balanceForm.value
  if (!amount || amount <= 0) return ElMessage.warning('请输入金额')
  balanceSaving.value = true
  try {
    await request.post('/admin/user/balance', { user_id, type, balance: amount })
    ElMessage.success('操作成功')
    balanceVisible.value = false
    load()
  } catch (e) {} finally { balanceSaving.value = false }
}

async function setAgent(row) {
  try { await ElMessageBox.confirm('确定将该用户设置为分销员？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/addons/agent/admin.agentUser/set', { user_id: row.id })
    ElMessage.success('设置成功')
  } catch (e) {}
}

async function toggleStatus(row) {
  const status = row.status === 1 ? 2 : 1
  try {
    await request.post('/admin/user/edit', {
      id: row.id,
      nickname: row.nickname,
      phone: row.phone,
      status
    })
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

onMounted(load)
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.group-tabs { width: 100%; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 2px; }
.g-tab { padding: 5px 14px; font-size: 13.5px; color: #606266; background: #f4f4f5;
  border: 1px solid #e4e7ed; border-radius: 999px; cursor: pointer; transition: all .15s; }
.g-tab:hover { color: #409eff; border-color: #409eff; }
.g-tab.active { color: #fff; background: #409eff; border-color: #409eff; }
.g-hint { margin-left: 6px; font-size: 12.5px; color: #909399; }
.filters { width: 100%; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
</style>
