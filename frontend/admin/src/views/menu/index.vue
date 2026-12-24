<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">菜单管理</span>
      <div class="ops">
        <!-- showDisabled 开关：勾上时后端只返回 status=2（禁用）菜单，单独成列便于查找恢复，不混进正常列表 -->
        <el-checkbox v-model="showDisabled" @change="load" border size="small">仅看已禁用</el-checkbox>
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border row-key="id"
      :tree-props="{ children: 'children' }" height="calc(100vh - 230px)">
      <el-table-column prop="name" label="菜单名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="auth" label="权限" min-width="160" show-overflow-tooltip />
      <el-table-column prop="path" label="路径" min-width="160" show-overflow-tooltip />
      <el-table-column prop="component" label="组件" min-width="160" show-overflow-tooltip />
      <el-table-column prop="is_menu" label="菜单项" width="90">
        <template #default="{ row }">{{ row.is_menu === 2 ? '是' : '否' }}</template>
      </el-table-column>
      <el-table-column prop="hidden" label="显示" width="80">
        <template #default="{ row }">
          <el-tag :type="row.hidden === 2 ? 'success' : 'info'">{{ row.hidden === 2 ? '显示' : '隐藏' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="80">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '正常' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 菜单'" width="600px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="上级菜单" prop="pid">
          <el-select v-model="form.pid" style="width:100%" filterable>
            <el-option label="顶级" :value="0" />
            <el-option v-for="n in flatNodes" :key="n.id" :label="n.name" :value="n.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="菜单类型" prop="type"><el-input v-model="form.type" placeholder="如 system" /></el-form-item>
        <el-form-item label="菜单名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="路径" prop="path"><el-input v-model="form.path" placeholder="如 /role/index" /></el-form-item>
        <el-form-item label="图标" prop="icon"><el-input v-model="form.icon" /></el-form-item>
        <el-form-item label="权限" prop="auth"><el-input v-model="form.auth" placeholder="如 role/index" /></el-form-item>
        <el-form-item label="组件" prop="component"><el-input v-model="form.component" /></el-form-item>
        <el-form-item label="是否菜单" prop="is_menu">
          <el-select v-model="form.is_menu" style="width:100%">
            <el-option label="是" :value="2" />
            <el-option label="否" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item label="是否隐藏" prop="hidden">
          <el-select v-model="form.hidden" style="width:100%">
            <el-option label="显示" :value="2" />
            <el-option label="隐藏" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :controls="false" style="width:100%" /></el-form-item>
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
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
// showDisabled：是否只看被禁用（status=2）的菜单；默认 false 让列表只显示正常项，勾上才单独列出禁用项
const showDisabled = ref(false)
const loading = ref(false)
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const formFields = [
  { key: 'pid', label: '上级菜单', default: 0 },
  { key: 'type', label: '菜单类型', default: 'system' },
  { key: 'name', label: '菜单名', required: true },
  { key: 'path', label: '路径' },
  { key: 'icon', label: '图标' },
  { key: 'auth', label: '权限' },
  { key: 'component', label: '组件' },
  { key: 'is_menu', label: '是否菜单', default: 2 },
  { key: 'hidden', label: '是否隐藏', default: 2 },
  { key: 'sort', label: '排序', default: 0 },
  { key: 'status', label: '状态', default: 1 }
]

const formRules = {
  name: [{ required: true, message: '请填写菜单名', trigger: 'blur' }]
}

// 把树拍平成一份「可选作上级」的节点清单
const flatNodes = computed(() => {
  const out = []
  const walk = (nodes) => {
    for (const n of nodes || []) {
      out.push({ id: n.id, name: n.name })
      if (n.children?.length) walk(n.children)
    }
  }
  walk(list.value)
  return out
})

async function load() {
  loading.value = true
  try {
    // showDisabled 勾上时只查 status=2（禁用），不混入正常列表，方便单独查找恢复
    const res = await request.post('/admin/menu/index', { mode: showDisabled.value ? 'disabled' : 'normal' })
    // getMenuTree 直接返回树数组（dataReturn 的 data）
    list.value = Array.isArray(res) ? res : (res?.data || [])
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
    const url = editing.value ? '/admin/menu/edit' : '/admin/menu/add'
    await request.post(url, { ...form })
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    dialogVisible.value = false
    load()
  } catch (e) {} finally { saving.value = false }
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该菜单？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/menu/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
</style>
