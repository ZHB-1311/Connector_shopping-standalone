// 通用列表+增删改机制（逻辑壳）。每屏 SFC 自行写表格列与表单项，本文件只负责：
// 列表拉取/分页/搜索、新增编辑弹窗状态、保存、删除（query/body/ids 三种 del 方式）。
//
// 设计目的：让每个后台叶子页都有「独立 .vue 源码」可读可改，而非落到通用壳。
// 与 views/dynamic/ListPage.vue 的区别：本 composable 只提供状态与方法，
// 模板（表格列、表单字段）由各屏 SFC 显式书写，便于按业务定制。
//
// delMethod:
//   'query' → 删除走 GET {delUrl}?id=.. （后端 input('param.id')，express 同款）
//   'body'  → 删除走 POST {delUrl} 且 body 带 id （后端 input('post.id')，purchase/supply）
//   'ids'   → 删除走 GET {delUrl}?ids=.. （后端 input('param.ids')，comImages 批量）
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'

// 兼容多种后端返回结构，统一抽成 { rows, total }。
function normalize(payload) {
  if (payload == null) return { rows: [], total: null }
  if (Array.isArray(payload)) return { rows: payload, total: null }
  if (typeof payload !== 'object') return { rows: [], total: null }
  // 直接形态
  if (Array.isArray(payload.rows)) return { rows: payload.rows, total: payload.total ?? payload.count ?? null }
  if (Array.isArray(payload.list)) return { rows: payload.list, total: payload.total ?? payload.count ?? null }
  if (Array.isArray(payload.items)) return { rows: payload.items, total: payload.total ?? payload.count ?? null }
  if (Array.isArray(payload.data)) return { rows: payload.data, total: payload.total ?? payload.count ?? payload.data?.total ?? null }
  // data 嵌套形态（TP paginate: {total,per_page,current_page,data:[...]}）
  const d = payload.data
  if (d && typeof d === 'object') {
    if (Array.isArray(d.data)) return { rows: d.data, total: d.total ?? payload.total ?? payload.count ?? null }
    if (Array.isArray(d.rows)) return { rows: d.rows, total: d.total ?? payload.total ?? null }
    if (Array.isArray(d.list)) return { rows: d.list, total: d.total ?? payload.total ?? null }
    if (Array.isArray(d.items)) return { rows: d.items, total: d.total ?? payload.total ?? null }
  }
  // sitemap 形态：{count, data:[...]}
  if (Array.isArray(payload.data) === false && payload.count != null && Array.isArray(d)) {
    return { rows: d, total: payload.count }
  }
  return { rows: [], total: null }
}

export function useCrudPage(config) {
  const {
    listUrl, addUrl, editUrl, delUrl,
    delMethod = 'query',
    listMethod = 'post', // 列表请求方式：多数控制器收 POST；addons 系控制器只收 GET
    searchKey = 'name',
    formFields = [],
    omitOnEdit = [],   // 编辑时不提交的字段 key（如 password）
    extraParams = {},  // 列表请求固定附加参数（如只查运费券 is_freight=1）
    autoLoad = true
  } = config
  const omitOnEditSet = new Set(omitOnEdit)

  const list = ref([])
  const loading = ref(false)
  const total = ref(0)
  const page = ref(1)
  const pageSize = ref(20)
  const keyword = ref('')

  const dialogVisible = ref(false)
  const editing = ref(false)
  const saving = ref(false)
  const form = reactive({})
  const formRef = ref()

  function defaults() {
    const d = {}
    for (const f of formFields) {
      if (f.default !== undefined) d[f.key] = f.default
      else if (f.type === 'switch') d[f.key] = f.inactiveValue ?? 0
      else if (f.type === 'number') d[f.key] = 0
      // 日期区间选择器必须给数组，否则 el-date-picker(datetimerange) 点开时内部报错
      else if (f.type === 'daterange') d[f.key] = []
      else d[f.key] = ''
    }
    return d
  }

  function fillForm(row) {
    const d = defaults()
    for (const f of formFields) {
      if (row && row[f.key] !== undefined) d[f.key] = row[f.key]
    }
    if (row && row.id !== undefined) d.id = row.id
    // 清空旧值再赋，避免响应式残留
    for (const k of Object.keys(form)) delete form[k]
    Object.assign(form, d)
  }

  async function load() {
    if (!listUrl) return
    loading.value = true
    try {
      const body = { page: page.value, limit: pageSize.value, ...extraParams }
      if (keyword.value) body[searchKey] = keyword.value
      const res = listMethod === 'get'
        ? await request.get(listUrl, { params: body })
        : await request.post(listUrl, body)
      const { rows, total: t } = normalize(res)
      list.value = rows || []
      total.value = t != null ? Number(t) : 0
    } catch (e) {
      list.value = []
      total.value = 0
    } finally {
      loading.value = false
    }
  }

  function reload() { page.value = 1; load() }

  function openForm(row) {
    editing.value = !!row
    fillForm(row || {})
    dialogVisible.value = true
  }

  const formRules = computed(() => {
    const r = {}
    for (const f of formFields) {
      if (f.required) {
        r[f.key] = [{ required: true, message: `请填写${f.label}`, trigger: ['blur', 'change'] }]
      }
    }
    return r
  })

  async function save() {
    try { await formRef.value?.validate() } catch (e) { return }
    saving.value = true
    try {
      const url = editing.value ? editUrl : addUrl
      // 仅提交登记字段 + id（编辑时）；omitOnEdit 中的字段编辑时不提交
      const clean = {}
      for (const f of formFields) {
        if (editing.value && omitOnEditSet.has(f.key)) continue
        clean[f.key] = form[f.key]
      }
      if (editing.value) clean.id = form.id
      await request.post(url, clean)
      ElMessage.success(editing.value ? '保存成功' : '新增成功')
      dialogVisible.value = false
      load()
    } catch (e) { /* 拦截器已提示 */ } finally {
      saving.value = false
    }
  }

  async function remove(row) {
    const id = row?.id
    if (id === undefined) return
    try {
      await ElMessageBox.confirm('确定删除该条数据？', '提示', { type: 'warning' })
    } catch (e) { return }
    try {
      if (delMethod === 'body') {
        await request.post(delUrl, { id })
      } else if (delMethod === 'ids') {
        await request.get(delUrl, { params: { ids: id } })
      } else {
        await request.get(delUrl, { params: { id } })
      }
      ElMessage.success('删除成功')
      load()
    } catch (e) { /* ignore */ }
  }

  if (autoLoad) onMounted(load)

  return {
    list, loading, total, page, pageSize, keyword,
    dialogVisible, editing, saving, form, formRef, formRules,
    load, reload, openForm, save, remove,
    fillForm
  }
}

export { normalize }
