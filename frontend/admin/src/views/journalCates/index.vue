<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">期刊分类</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border row-key="id"
      :tree-props="{ children: 'children' }" default-expand-all height="calc(100vh - 230px)">
      <el-table-column prop="name" label="分类名" min-width="220" show-overflow-tooltip />
      <el-table-column prop="level" label="层级" width="100">
        <template #default="{ row }">{{ ['', '一级', '二级', '三级'][row.level] || row.level }}</template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="90" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 期刊分类'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="上级分类" prop="pid">
          <el-select v-model="form.pid" style="width:100%" filterable>
            <el-option label="顶级" :value="0" />
            <el-option v-for="n in flatNodes" :key="n.id" :label="n.name" :value="n.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="分类名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="层级" prop="level">
          <el-select v-model="form.level" style="width:100%">
            <el-option label="一级" :value="1" />
            <el-option label="二级" :value="2" />
            <el-option label="三级" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="排序" prop="sort"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="状态" prop="status">
          <el-select v-model="form.status" style="width:100%">
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="SEO标题" prop="seo_title"><el-input v-model="form.seo_title" /></el-form-item>
        <el-form-item label="SEO关键词" prop="seo_key"><el-input v-model="form.seo_key" /></el-form-item>
        <el-form-item label="SEO描述" prop="seo_desc"><el-input v-model="form.seo_desc" /></el-form-item>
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
const loading = ref(false)
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = reactive({})
const formRef = ref()

const formFields = [
  { key: 'pid', label: '上级分类', default: 0 },
  { key: 'name', label: '分类名', required: true },
  { key: 'level', label: '层级', default: 1 },
  { key: 'sort', label: '排序', default: 0 },
  { key: 'status', label: '状态', default: 1 },
  { key: 'seo_title', label: 'SEO标题', default: '' },
  { key: 'seo_key', label: 'SEO关键词', default: '' },
  { key: 'seo_desc', label: 'SEO描述', default: '' }
]

const formRules = {
  name: [{ required: true, message: '请填写分类名', trigger: 'blur' }]
}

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
    const res = await request.post('/admin/journal/cates', { page: 1, limit: 9999 })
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
    // 后端分类接口是 cateadd / cateedit（操作 sp_journal_cate）；
    // 早期误用 /admin/journal/{add,edit} 会写到 sp_journal（期刊表），故不做任何回退。
    const url = editing.value ? '/admin/journal/cateedit' : '/admin/journal/cateadd'
    await request.post(url, { ...form })
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    dialogVisible.value = false
    load()
  } catch (e) { /* 拦截器已提示 */ } finally { saving.value = false }
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该分类？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    // 后端删除分类接口是 catedel（删 sp_journal_cate）；
    // 早期误用 /admin/journal/del 实际删的是 sp_journal 里同 id 的期刊行（分类却还在，故“删除成功但没删掉”）。
    await request.get('/admin/journal/catedel', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
</style>
