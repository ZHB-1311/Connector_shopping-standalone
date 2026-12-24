<template>
  <div class="seller-page">
    <el-card shadow="never" class="list-card">
      <!-- ===== 状态统计 ===== -->
      <div class="stats">
        <el-button-group>
          <el-button :type="statusType(0)" @click="checkSeller(0)">
            全部<span class="stats-num">{{ sellerNum.total }}</span>
          </el-button>
          <el-button :type="statusType(1)" @click="checkSeller(1)">
            正常商户<span class="stats-num">{{ sellerNum.com }}</span>
          </el-button>
          <el-button :type="statusType(3)" @click="checkSeller(3)">
            虚拟商户<span class="stats-num">{{ sellerNum.com1 }}</span>
          </el-button>
          <el-button :type="statusType(2)" @click="checkSeller(2)">
            禁用商户<span class="stats-num">{{ sellerNum.close }}</span>
          </el-button>
        </el-button-group>
        <span class="stats-total">共 <b>{{ total }}</b> 条记录</span>
      </div>

      <el-divider class="thin" />

      <!-- ===== 搜索 ===== -->
      <el-form :model="searchForm" inline class="search-form" @submit.prevent>
        <el-form-item label="商户名">
          <el-input v-model="searchForm.name" placeholder="请输入商户名" clearable style="width: 180px" @keyup.enter="onSubmit" />
        </el-form-item>
        <el-form-item label="控制属性">
          <el-select v-model="searchForm.is_con" placeholder="请选择" clearable style="width: 140px">
            <el-option label="半控制" :value="0" />
            <el-option label="完全控制" :value="1" />
            <el-option label="不控制" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="推荐">
          <el-select v-model="searchForm.isT" placeholder="请选择" clearable style="width: 120px">
            <el-option label="推荐" :value="1" />
            <el-option label="不推荐" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item label="显示">
          <el-select v-model="searchForm.open" placeholder="请选择" clearable style="width: 120px">
            <el-option label="显示" :value="0" />
            <el-option label="不显示" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item label="真实">
          <el-select v-model="searchForm.is_xn" placeholder="请选择" clearable style="width: 120px">
            <el-option label="真实" :value="0" />
            <el-option label="虚拟" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="onSubmit">查询</el-button>
          <el-button :icon="Refresh" @click="resetSearch">重置</el-button>
        </el-form-item>

        <!-- 简码统计也是筛选条件，与上面的商户名/控制属性/推荐/显示/真实 放在一起 -->
        <el-form-item v-if="Object.keys(codeList).length" label="简码统计" class="code-form-item">
          <div class="code-filter">
            <div class="code-filter__head">
              <span class="code-sub">各首字母最新简码（点击字母筛选）</span>
              <el-tag v-if="searchForm.code_letter" type="warning" closable size="small" @close="clearLetterFilter">
                当前筛选：{{ searchForm.code_letter }} 开头的商户
              </el-tag>
              <el-button class="code-refresh" link type="primary" :icon="Refresh" @click="refreshCodeList">
                刷新
              </el-button>
            </div>
            <div class="code-grid">
              <button
                v-for="(item, letter) in sortedCodeList"
                :key="letter"
                type="button"
                class="code-item"
                :class="{ 'is-active': searchForm.code_letter === letter }"
                :title="item.number > 0 ? `${letter} 开头最早简码 ${item.code}（${item.number} 家）` : `${letter} 开头暂无商户`"
                @click="filterByLetter(letter)"
              >
                <span class="code-letter">{{ letter }}</span>
                <span class="code-value" :class="{ 'has-data': item.number > 0 }">{{ item.number > 0 ? item.code : '--' }}</span>
                <span v-if="item.number > 0" class="code-number">{{ item.number }}</span>
              </button>
            </div>
          </div>
        </el-form-item>
      </el-form>

      <el-divider class="thin" />

      <!-- ===== 操作栏 ===== -->
        <div class="action-bar">
          <el-button type="primary" :icon="Plus" @click="openAdd">添加商户</el-button>
          <el-button type="warning" :icon="Upload" @click="openImport">批量导入</el-button>
          <el-button :icon="Download" :disabled="!selection.length" :loading="exporting" @click="exportSellers">批量导出</el-button>
          <span v-if="selection.length" class="sel-tip">已选 {{ selection.length }} 家</span>
        <el-button :type="searchForm.type === 1 ? 'success' : 'default'" :icon="Sort" @click="sortByCode">
          按简码排序
          <el-icon v-if="searchForm.type === 1" class="sort-ico">
            <ArrowDown v-if="searchForm.sort_order === 'desc'" />
            <ArrowUp v-else />
          </el-icon>
        </el-button>
        <el-button :type="searchForm.type === 2 ? 'success' : 'default'" :icon="Sort" @click="sortByTime">
          按更新时间排序
          <el-icon v-if="searchForm.type === 2" class="sort-ico">
            <ArrowDown v-if="searchForm.sort_order === 'desc'" />
            <ArrowUp v-else />
          </el-icon>
        </el-button>
      </div>

      <el-alert
        title="提示：店铺选择显示，则出现在热销品牌中，并展示复杂店铺"
        type="info"
        :closable="false"
        show-icon
        class="hint"
      />
      <el-alert
        title="提示：半控制：主站会同步店铺的商品。完全控制：为主后台管理的店铺不复制店铺商品。不控制：主后台不管理也不复制店铺商品"
        type="info"
        :closable="false"
        show-icon
        class="hint"
      />

      <!-- ===== 表格 ===== -->
     <el-table
        v-loading="loading"
        :data="list"
        border
        stripe
        highlight-current-row
        row-key="id"
        :row-class-name="rowClassName"
        height="calc(100vh - 430px)"
        class="seller-table"
        @selection-change="onSelect"
      >
        <el-table-column type="selection" width="46" align="center" />
        <el-table-column type="index" label="序号" width="60" align="center" />
        <el-table-column prop="id" label="ID" width="70" align="center" />
        <el-table-column prop="code" label="简码" width="120" align="center">
          <template #default="{ row }">
            <el-tag size="small" type="primary" effect="plain">{{ row.code }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="商户名称" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            <a class="seller-link" :href="`/store/${row.id}`" target="_blank" rel="noopener">
              <el-icon><Shop /></el-icon>
              {{ row.name }}
            </a>
          </template>
        </el-table-column>
        <el-table-column prop="is_con" label="控制属性" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="conTag(row.is_con)" size="small">{{ conLabel(row.is_con) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="type_name" label="商户类型" width="110" align="center" />
        <el-table-column prop="open" label="是否显示" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.open == 1 ? 'danger' : 'success'" size="small">{{ row.open == 1 ? '不显示' : '显示' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="is_xn" label="是否虚拟" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.is_xn == 1 ? 'danger' : 'success'" size="small">{{ row.is_xn == 1 ? '虚拟' : '真实' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="isT" label="是否推荐" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.isT == 1 ? 'success' : 'info'" size="small">{{ row.isT == 1 ? '推荐' : '不推荐' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="contacts" label="联系人" width="100" align="center" />
        <el-table-column prop="phone" label="联系电话" width="130" align="center" />
        <el-table-column label="经营类型" width="90" align="center">
          <template #default="{ row }">
            <el-tag :type="row.apply_type == 1 ? 'success' : 'danger'" size="small">{{ row.apply_type == 1 ? '个人' : '企业' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="create_time" label="入驻时间" width="165" align="center" />
        <el-table-column prop="update_time" label="更新时间" width="165" align="center" />
        <el-table-column label="状态" width="80" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status == 1 ? 'success' : 'danger'" size="small">{{ row.status == 1 ? '正常' : '禁用' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right" align="center">
          <template #default="{ row }">
            <el-button link type="primary" :icon="User" @click="loginSeller(row)">登录</el-button>
            <el-button link type="primary" :icon="Edit" @click="openEdit(row)">编辑</el-button>
            <el-button link type="danger" :icon="Delete" @click="remove(row)">删除</el-button>
          </template>
        </el-table-column>
        <template #empty>
          <el-empty description="暂无商户" :image-size="70" />
        </template>
      </el-table>

      <el-pagination
        class="pager"
        background
        layout="total, sizes, prev, pager, next"
        :total="total"
        :page-size="searchForm.limit"
        :current-page="searchForm.page"
        :page-sizes="[100, 50, 30,15]"
        @size-change="onSizeChange"
        @current-change="onPageChange"
      />
    </el-card>

    <EditDrawer ref="editRef" :type-list="typeList" :cate-list="cateList" @success="onSaved" />
    <ViewDrawer ref="viewRef" />
    <ImportDialog ref="importRef" @success="onSaved" />
    <AddDialog ref="addRef" :type-list="typeList" @success="onSaved" />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  DocumentCopy, Refresh, Search, Plus, Upload,Download,Sort, ArrowUp, ArrowDown,
  Shop, User, Edit, View, Delete
} from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import EditDrawer from './components/EditDrawer.vue'
import ViewDrawer from './components/ViewDrawer.vue'
import ImportDialog from './components/ImportDialog.vue'
import AddDialog from './components/AddDialog.vue'


const selection = ref([])
const exporting = ref(false)
const list = ref([])
const loading = ref(false)
const total = ref(0)
const codeList = ref({})
const sellerNum = reactive({ total: 0, com: 0, com1: 0, close: 0 })
const typeList = ref([])
const cateList = ref([])

const editRef = ref()
const viewRef = ref()
const importRef = ref()
const addRef = ref()

function defaultSearch() {
  return {
    name: '',
    apply_type: '',
    cate_id: '',
    type_id: '',
    status: 1,
    limit: 100,
    page: 1,
    isT: '',
    open: '',
    is_xn: '',
    is_con: '',
    type: 0,
    sort_field: 'code',
    sort_order: 'asc',
    code_letter: ''
  }
}
const searchForm = reactive(defaultSearch())

const sortedCodeList = computed(() => {
  const keys = Object.keys(codeList.value).sort()
  const out = {}
  for (const k of keys) out[k] = codeList.value[k]
  return out
})

async function load() {
  loading.value = true
  try {
    const res = await request.get('/admin/seller/index', { params: { ...searchForm } })
    // 分页对象已被 request 拦截器拍平成 { list:[...], total }，total 是 list 的兄弟字段，
    // 必须把整个 res 交给 pickTotal；传 res.list 只会拿到数组，total 退化成当前页条数 → 永远只有 1 页。
    list.value = pickList(res)
    total.value = pickTotal(res, list.value.length)
    cateList.value = res?.cate || []
    typeList.value = res?.type || []
    Object.assign(sellerNum, res?.sellerNum || {})
    codeList.value = res?.codelist || {}
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

// loadOptions：只重拉商户类型/经营类目下拉，不碰当前列表和分页，避免打开弹窗时表格闪一下
async function loadOptions() {
  // 用 try 包住，拉取失败时保留旧选项，不影响继续打开弹窗
  try {
    // 复用商户列表接口，limit=1 只为拿到接口下发的 type/cate，不用于渲染列表
    const res = await request.get('/admin/seller/index', { params: { ...searchForm, page: 1, limit: 1 } })
    // 经营类目下拉同步为最新数据；当前添加表单没用到，先保持父页数据一致
    cateList.value = res?.cate || []
    // 商户类型下拉同步为最新数据；这一步就是修复“新建类型后回来没有”的关键
    typeList.value = res?.type || []
  } catch (e) {
    // 静默失败：保留旧下拉，用户仍可继续填写其它字段
    /* ignore */
  }
}

function reload() {
  searchForm.page = 1
  load()
}
function onSubmit() {
  searchForm.page = 1
  searchForm.type = 0
  load()
}
function resetSearch() {
  Object.assign(searchForm, defaultSearch())
  load()
}
function refreshCodeList() {
  searchForm.code_letter = ''
  searchForm.type = 0
  load()
  ElMessage.success('刷新成功')
}
function filterByLetter(letter) {
  if (searchForm.code_letter !== letter) {
    searchForm.code_letter = letter
    searchForm.type = 3
  } else {
    searchForm.code_letter = ''
    searchForm.type = 0
  }
  searchForm.page = 1
  load()
}
function clearLetterFilter() {
  searchForm.code_letter = ''
  searchForm.type = 0
  searchForm.page = 1
  load()
}
function checkSeller(status) {
  searchForm.status = status
  searchForm.code_letter = ''
  searchForm.type = 0
  searchForm.page = 1
  load()
}
function sortByCode() {
  if (searchForm.type !== 1) {
    searchForm.sort_field = 'code'
    searchForm.sort_order = 'asc'
  } else {
    searchForm.sort_order = searchForm.sort_order === 'asc' ? 'desc' : 'asc'
  }
  searchForm.type = 1
  searchForm.page = 1
  load()
}
function sortByTime() {
  if (searchForm.type !== 2) {
    searchForm.sort_field = 'update_time'
    searchForm.sort_order = 'desc'
  } else {
    searchForm.sort_order = searchForm.sort_order === 'desc' ? 'asc' : 'desc'
  }
  searchForm.type = 2
  searchForm.page = 1
  load()
}
function onPageChange(p) {
  searchForm.page = p
  load()
}
function onSizeChange(s) {
  searchForm.limit = s
  searchForm.page = 1
  load()
}

function statusType(s) {
  return searchForm.status === s ? 'primary' : 'default'
}
function conLabel(v) {
  return { 0: '半控制', 1: '完全控制', 2: '不控制' }[v] ?? '-'
}
function conTag(v) {
  return v == 0 ? 'success' : (v == 1 ? 'info' : 'warning')
}
function rowClassName({ row }) {
  return row.status === 2 ? 'row-disabled' : ''
}

async function openAdd() {
  // 打开添加商户弹窗前先刷新下拉选项，确保刚建的商户类型能看到
  await loadOptions()
  // 选项就绪后再打开弹窗，AddDialog 消费到的是最新的 typeList
  addRef.value?.open()
}
async function openEdit(row) {
  // 打开编辑商户抽屉前同样刷新下拉，避免类型列表停留在页面刚进入时的快照
  await loadOptions()
  // 再打开抽屉并回填当前商户行
  editRef.value?.open(row)
}
function openView(row) {
  viewRef.value?.open(row)
}
function openImport() {
  importRef.value?.open()
}
function onSaved() {
  load()
}
function onSelect(rows) {
  selection.value = rows || []
}

// 先内联，阶段 6 抽到 utils/download.js
function saveBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

function timeStamp() {
  const d = new Date()
  const p = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}

async function exportSellers() {
  const ids = selection.value.map((r) => r.id).join(',')
  if (!ids) {
    ElMessage.warning('请先勾选要导出的商户')
    return
  }
  exporting.value = true
  try {
    const blob = await request.post(
      '/admin/seller/export',
      { ids },
      { responseType: 'blob', timeout: 120000 }
    )
    if (!blob || !blob.size) {
      ElMessage.error('导出失败：文件为空')
      return
    }
    // 后端校验失败时返回 JSON（HTTP 200 + blob），需要自己解析文案
    if (blob.type && blob.type.indexOf('application/json') !== -1) {
      const text = await blob.text()
      let msg = '导出失败'
      try { msg = JSON.parse(text).msg || msg } catch (e) { /* 非 JSON，保持默认文案 */ }
      ElMessage.error(msg)
      return
    }
    saveBlob(blob, `商户信息_${timeStamp()}.xlsx`)
    ElMessage.success(`已导出 ${selection.value.length} 家商户`)
  } catch (e) {
    /* 拦截器已提示 */
  } finally {
    exporting.value = false
  }
}
async function loginSeller(row) {
  try {
    const res = await request.post('/admin/seller/login', { seller_id: row.id })
    if (!res?.token) return ElMessage.error('登录失败')
    localStorage.setItem('admin_token', res.token)
    localStorage.setItem('admin_name', res.userInfo?.userName || row.name)
    localStorage.setItem('admin_menu', JSON.stringify(res.menu || []))
    ElMessage.success('登录成功，正在打开商户后台')
    window.open('/merchant/index.html', '_blank')
  } catch (e) { /* 拦截器已提示 */ }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`确定删除商户「${row.name}」吗？删除后不可恢复。`, '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/admin/seller/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

onMounted(load)
</script>

<style scoped>
.seller-page {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
/* 简码统计：并入筛选表单后的紧凑样式 */
.search-form :deep(.code-form-item) {
  flex: 1 1 100%;
  margin-right: 0;
}
.search-form :deep(.code-form-item .el-form-item__content) {
  flex: 1;
  min-width: 0;
}
.code-filter {
  width: 100%;
}
.code-filter__head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}
.code-sub {
  color: var(--el-text-color-secondary);
  font-size: 13px;
}
.code-refresh {
  margin-left: auto;
}
.code-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(64px, 1fr));
  gap: 6px;
}
.code-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1px;
  padding: 5px 4px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  background: var(--el-fill-color-blank);
  cursor: pointer;
  transition: all 0.2s ease-in-out;
}
.code-item:hover {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}
.code-item.is-active {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary);
}
.code-letter {
  color: var(--el-text-color-secondary);
  font-size: 12.5px;
  font-weight: 700;
}
.code-value {
  color: var(--el-text-color-placeholder);
  font-family: 'JetBrains Mono', monospace;
  font-size: 12.5px;
}
.code-value.has-data {
  color: var(--el-text-color-primary);
}
.code-number {
  color: var(--el-color-primary);
  font-size: 11.5px;
}
.code-item.is-active .code-letter,
.code-item.is-active .code-value,
.code-item.is-active .code-number {
  color: #fff;
}
.list-card :deep(.el-card__body) {
  padding: 16px 20px 18px;
}
.stats {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.stats-num {
  margin-left: 6px;
  font-weight: 700;
}
.stats-total {
  color: var(--el-text-color-secondary);
  font-size: 13.5px;
}
.stats-total b {
  color: var(--el-color-primary);
}
.thin {
  margin: 14px 0;
}
.search-form {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
}
.search-form :deep(.el-form-item) {
  margin-bottom: 8px;
  margin-right: 14px;
}
.action-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}
.sort-ico {
  margin-left: 4px;
}
.hint {
  margin-bottom: 8px;
}
.seller-table :deep(.row-disabled) {
  opacity: 0.5;
}
.seller-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--el-color-primary);
  text-decoration: none;
}
.seller-link:hover {
  text-decoration: underline;
}
.pager {
  margin-top: 14px;
  display: flex;
  justify-content: flex-end;
}
.sel-tip {
  font-size: 13.5px;
  color: var(--el-text-color-regular);
}
</style>
