<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">帮助中心</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border row-key="id"
      :tree-props="{ children: 'children' }" height="calc(100vh - 230px)">
      <el-table-column prop="title" label="标题" min-width="260" show-overflow-tooltip />
      <el-table-column prop="pid" label="类型" width="100">
        <template #default="{ row }">
          <el-tag :type="row.pid === 0 ? 'warning' : 'info'">{{ row.pid === 0 ? '分类' : '内容' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'info'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="update_time" label="更新时间" width="170" />
      <el-table-column label="操作" width="240" fixed="right">
        <template #default="{ row }">
          <el-button v-if="row.pid === 0" link type="primary" @click="openForm(null, row)">新增子项</el-button>
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <el-dialog v-model="dialogVisible" class="help-dialog" :title="(editing ? '编辑' : '新增') + ' · 帮助内容'"
      width="900px" top="5vh" destroy-on-close :close-on-click-modal="false">
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="上级分类" prop="pid">
          <el-select v-model="form.pid" style="width:100%" :disabled="editingHasChildren">
            <el-option label="顶级分类" :value="0" />
            <el-option v-for="g in parentOptions" :key="g.id" :label="g.title" :value="g.id" />
          </el-select>
          <p v-if="editingHasChildren" class="editor-hint">该分类下还有子项，不能移动到其它分类下。</p>
        </el-form-item>
        <el-form-item label="标题" prop="title">
          <el-input v-model="form.title" maxlength="155" show-word-limit />
        </el-form-item>
        <el-form-item label="内容" prop="content">
          <RichEditor v-model="form.content" :height="380" />
          <p class="editor-hint">一级分类可不填内容；子项一般填写正文，支持标题、加粗、列表、链接与图片。</p>
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="form.sort" :controls="false" style="width:100%" />
          <p class="editor-hint">数字越大越靠前。</p>
        </el-form-item>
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
// 导入响应式 API：列表、弹窗、表单状态与计算属性都要用
import { ref, reactive, computed, onMounted } from 'vue'
// 导入 Element Plus 的消息与确认框：保存成功提示、删除前确认
import { ElMessage, ElMessageBox } from 'element-plus'
// 导入图标：顶部新增和刷新按钮用
import { Plus, Refresh } from '@element-plus/icons-vue'
// 导入统一请求工具：自动带后台 token 并解包 {code,data}
import request from '@/utils/request'
// 导入现成富文本编辑器：和公告、新闻文章共用同一套组件
import RichEditor from '@/components/RichEditor.vue'

// 列表数据：后端返回两级树（一级分类带 children）
const list = ref([])
// 列表加载中标记：控制表格 loading 遮罩
const loading = ref(false)
// 弹窗是否显示
const dialogVisible = ref(false)
// 是否处于编辑状态：true 编辑、false 新增
const editing = ref(false)
// 保存中标记：防止重复点击提交
const saving = ref(false)
// 表单数据：字段与后端 /admin/help/add|edit 参数一一对应
const form = reactive({ id: 0, pid: 0, title: '', content: '', sort: 0, status: 1 })
// 表单实例：保存前调用 validate 做必填校验
const formRef = ref()
// 表单校验规则：标题必填，其余字段有默认值
const formRules = {
  title: [{ required: true, message: '请填写标题', trigger: ['blur', 'change'] }]
}

// 可选上级分类：只允许挂在顶级分类下，避免出现三级结构
const parentOptions = computed(() => {
  // 过滤掉当前正在编辑的记录，避免把自己选成自己的父级
  return list.value.filter((row) => row.id !== form.id)
})

// 正在编辑的分类是否已有子项：有子项时不允许再改上级，避免形成三级结构
const editingHasChildren = computed(() => {
  // 新增时不存在这个限制
  if (!editing.value) return false
  // 在树里找到当前编辑的一级分类
  const row = list.value.find((r) => r.id === form.id)
  // 有 children 就返回 true
  return !!row?.children?.length
})

// load：拉取帮助中心全部内容并按树形展示；谁触发=页面加载/刷新/保存删除后
async function load() {
  // 开始加载，显示遮罩
  loading.value = true
  try {
    // 列表接口返回树数组，直接用
    const res = await request.post('/admin/help/index')
    // 兼容直接数组和 {data:[]} 两种返回形态
    list.value = Array.isArray(res) ? res : (res?.data || [])
  } catch (e) {
    // 请求失败时清空列表，错误提示由请求拦截器统一弹出
    list.value = []
  } finally {
    // 无论成功失败都关闭加载状态
    loading.value = false
  }
}

// openForm：打开新增/编辑弹窗；row 为空表示新增，parent 传入时作为新内容的上级分类
function openForm(row, parent) {
  // 传了 row 就是编辑，否则是新增
  editing.value = !!row
  // 先给表单填默认值，避免残留上一次的内容
  form.id = row?.id || 0
  // 新增子项时默认挂到当前分类下，其余默认顶级
  form.pid = row ? row.pid : (parent?.id || 0)
  // 标题回填
  form.title = row?.title || ''
  // 正文回填，后端字段可能为 null，统一转空串给编辑器
  form.content = row?.content || ''
  // 排序回填
  form.sort = row?.sort ?? 0
  // 状态回填，默认启用
  form.status = row?.status ?? 1
  // 打开弹窗
  dialogVisible.value = true
}

// save：点保存时提交表单；新增走 add，编辑走 edit
async function save() {
  try {
    // 先做表单必填校验，不通过直接退出
    await formRef.value?.validate()
  } catch (e) {
    // 校验失败不提交
    return
  }
  // 开始保存，按钮显示 loading
  saving.value = true
  try {
    // 根据是否编辑选择接口地址
    const url = editing.value ? '/admin/help/edit' : '/admin/help/add'
    // 只提交后端需要的字段
    const body = { pid: form.pid, title: form.title, content: form.content, sort: form.sort, status: form.status }
    // 编辑时补上 id
    if (editing.value) body.id = form.id
    // 发请求保存
    await request.post(url, body)
    // 成功提示
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    // 关闭弹窗
    dialogVisible.value = false
    // 重新拉列表
    load()
  } catch (e) {
    // 失败提示由请求拦截器处理，这里不重复弹
  } finally {
    // 结束保存状态
    saving.value = false
  }
}

// remove：点删除时先确认再请求；有子项的分类后端会拦截并提示
async function remove(row) {
  try {
    // 二次确认，避免误删
    await ElMessageBox.confirm(`确定删除「${row.title}」？`, '提示', { type: 'warning' })
  } catch (e) {
    // 用户取消就什么都不做
    return
  }
  try {
    // 删除接口走 GET ?id=...
    await request.get('/admin/help/del', { params: { id: row.id } })
    // 成功提示
    ElMessage.success('删除成功')
    // 重新拉列表
    load()
  } catch (e) {
    // 失败提示由请求拦截器处理
  }
}

// 页面挂载后自动拉一次列表
onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
/* 弹窗内容区限高，内容多时在弹窗内滚动，避免按钮被顶出屏幕 */
.help-dialog :deep(.el-dialog__body) { padding-top: 8px; max-height: calc(100vh - 190px); overflow-y: auto; }
/* 字段下方的说明文字：弱化颜色，不抢正文注意力 */
.editor-hint { margin: 6px 0 2px; color: #909399; font-size: 12.5px; line-height: 1.5; }
</style>
