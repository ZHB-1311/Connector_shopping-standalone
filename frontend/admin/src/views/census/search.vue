<template>
  <DataTable ref="tableRef" :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    height="calc(100vh - 250px)" empty-text="暂无搜索记录" @selection-change="onSelect" @change="onPagerChange" @sort-change="onSortChange">
    <template #toolbar>
      <div class="sr-head">
        <span class="sr-title">搜索记录</span>
        <span class="sr-count">共 {{ total }} 条</span>
        <div class="sr-actions">
          <el-button type="danger" plain :icon="Delete" :disabled="!selection.length" @click="removeRows()">删除选中</el-button>
          <el-button type="success" plain :icon="Download" :loading="exporting" @click="openExportDialog">导出 Excel</el-button>
        </div>
      </div>
      <div class="sr-filters">
        <el-date-picker v-model="filters.time" type="daterange" value-format="YYYY-MM-DD" class="sr-date"
          range-separator="至" start-placeholder="开始" end-placeholder="结束" />
        <el-input v-model="filters.word" placeholder="搜索词（模糊）" clearable style="width:140px"
          @keyup.enter="reload" @clear="reload" />
        <el-radio-group v-model="filters.data_type" @change="reload">
          <el-radio-button :value="0">全部</el-radio-button>
          <el-radio-button :value="1">商品数据</el-radio-button>
          <el-radio-button :value="2">商户数据</el-radio-button>
        </el-radio-group>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="resetFilters">重置</el-button>
      </div>
    </template>

    <el-table-column type="selection" width="46" />
    <el-table-column prop="id" label="ID" width="80" />
    <el-table-column prop="word" label="搜索词" min-width="180" show-overflow-tooltip />
    <el-table-column prop="num" label="搜索次数" width="120" align="center" sortable="custom" label-class-name="sr-num-head" />
    <el-table-column prop="user_id" label="用户ID" min-width="100" />
    <el-table-column prop="create_time" label="创建时间" min-width="160" />
    <el-table-column label="数据类型" min-width="100" align="center">
      <template #default="{ row }">
        <el-tag :type="Number(row.data_type) === 2 ? 'warning' : 'primary'" effect="plain" size="small">
          {{ Number(row.data_type) === 2 ? '商户数据' : '商品数据' }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column label="搜索结果" min-width="100" align="center">
      <template #default="{ row }">
        <el-tag :type="Number(row.has_result) === 1 ? 'success' : 'info'" effect="plain" size="small">
          {{ Number(row.has_result) === 1 ? '有' : '无' }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column label="操作" width="90" fixed="right">
      <template #default="{ row }">
        <el-button link type="danger" size="small" @click="removeRows(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>

  <!-- 导出弹窗：用户点「导出 Excel」后在这里临时设定筛选条件，不影响列表自身的查询条件 -->
  <el-dialog v-model="exportDialogVisible" title="筛选并导出 Excel" width="520px" :close-on-click-modal="false" destroy-on-close>
    <el-form :model="exportFilters" label-width="90px">
      <el-form-item label="数据类型">
        <el-select v-model="exportFilters.dataType" placeholder="全部">
          <el-option label="全部" value="" />
          <el-option label="商品数据" value="1" />
          <el-option label="商户数据" value="2" />
        </el-select>
      </el-form-item>
      <el-form-item label="搜索结果">
        <el-select v-model="exportFilters.hasResult" placeholder="全部">
          <el-option label="全部" value="" />
          <el-option label="有结果" value="1" />
          <el-option label="无结果" value="0" />
        </el-select>
      </el-form-item>
      <el-form-item label="搜索次数">
        <div class="sr-num-range">
          <el-input-number v-model="exportFilters.numMin" :min="0" :precision="0" :controls="false" placeholder="最少" />
          <span>至</span>
          <el-input-number v-model="exportFilters.numMax" :min="0" :precision="0" :controls="false" placeholder="最多" />
        </div>
      </el-form-item>
      <el-form-item label="创建时间">
        <el-date-picker v-model="exportFilters.time" type="daterange" value-format="YYYY-MM-DD"
          range-separator="至" start-placeholder="开始" end-placeholder="结束" style="width:100%" />
      </el-form-item>
      <el-form-item label="搜索词">
        <el-input v-model="exportFilters.word" placeholder="留空导出全部" clearable />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="exportDialogVisible = false" :disabled="exporting">取消</el-button>
      <el-button type="primary" :icon="Download" :loading="exporting" @click="exportRows">开始导出</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { Search, Refresh, Delete, Download } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import DataTable from '@/components/DataTable.vue'

const tableRef = ref()
const loading = ref(false)
const exporting = ref(false)
const list = ref([])
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const selection = ref([])
// filters：列表筛选条件；data_type 0=全部 1=商品数据 2=商户数据
const filters = reactive({ time: [], word: '', data_type: 0 })
const exportDialogVisible = ref(false)
const exportFilters = reactive({ time: [], word: '', dataType: '', hasResult: '', numMin: undefined, numMax: undefined })
const sortState = ref({ prop: '', order: '' })

// buildFilterParams：把时间与关键词整理成筛选参数，列表与导出共用
function buildFilterParams() {
  const params = {}
  const word = String(filters.word || '').trim()
  if (word) params.word = word
  // 数据类型：只有选了商品(1)或商户(2)才下发，0（全部）不传
  if (Number(filters.data_type) === 1 || Number(filters.data_type) === 2) params.data_type = Number(filters.data_type)
  if (Array.isArray(filters.time) && filters.time.length === 2 && filters.time[0] && filters.time[1]) {
  params.time = filters.time
  }
  return params
}

// buildExportParams：把导出弹窗里的条件整理成后端参数；空值不下发，校验失败返回 null 让调用方中止
function buildExportParams() {
  // 先建空对象，后面只放确实填了的条件，避免空串被后端当成筛选值
  const params = {}
  // 搜索词可能是 null，先统一转字符串再去首尾空格
  const word = String(exportFilters.word || '').trim()
  // 只有非空搜索词才下发给后端，空串代表不按词筛选
  if (word) params.word = word
  // 数据类型：空串代表全部；明确选了 1 或 2 才下发
  if (exportFilters.dataType === '1' || exportFilters.dataType === '2') params.data_type = exportFilters.dataType
  // 日期组件可能被清空成 null，这里先兜成数组防止后面取下标报错
  const t = Array.isArray(exportFilters.time) ? exportFilters.time : []
  // 必须同时有起止两天才下发，否则后端拿半截数组没有意义
  if (t.length === 2 && t[0] && t[1]) params.time = [t[0], t[1]]
  // 有/无结果：空字符串代表「全部」，只有明确的 1 或 0 才下发
  if (exportFilters.hasResult === '1' || exportFilters.hasResult === '0') params.has_result = exportFilters.hasResult
  // 次数下限：undefined、null、空串都视为没填；Number 兜底后再夹紧到 0，避免负数
  if (exportFilters.numMin !== undefined && exportFilters.numMin !== null && exportFilters.numMin !== '') {
    params.num_min = Math.max(0, Number(exportFilters.numMin) || 0)
  }
  // 次数上限：同上，空值不下发，防止把「未填」误当成 0 次
  if (exportFilters.numMax !== undefined && exportFilters.numMax !== null && exportFilters.numMax !== '') {
    params.num_max = Math.max(0, Number(exportFilters.numMax) || 0)
  }
  // 下限大于上限时后端必然查不到，先在前端拦住并提示，省一次无意义请求
  if (params.num_min !== undefined && params.num_max !== undefined && params.num_min > params.num_max) {
    ElMessage.warning('搜索次数的最小值不能大于最大值')
    return null
  }
  // 校验通过，把整理好的参数交给导出请求
  return params
}

// openExportDialog：点工具栏「导出 Excel」时打开弹窗，并用列表当前条件预填，省得用户重复输入
function openExportDialog() {
  // 时间数组要复制一份，避免弹窗里改动直接改到列表的筛选条件
  exportFilters.time = Array.isArray(filters.time) ? [...filters.time] : []
  // 搜索词同样从列表带过来，用户可以接着改或清空
  exportFilters.word = String(filters.word || '')
  // 数据类型从列表筛选带过来：0（全部）转成空串
  exportFilters.dataType = Number(filters.data_type) === 1 || Number(filters.data_type) === 2 ? String(filters.data_type) : ''
  // 每次打开都把「有/无」重置为全部，避免上次的选择悄悄生效
  exportFilters.hasResult = ''
  // 次数下限每次打开都清空，保证弹窗是干净的默认态
  exportFilters.numMin = undefined
  // 次数上限每次打开都清空，和下限保持成对
  exportFilters.numMax = undefined
  // 最后才显示弹窗，确保用户看到的是已经重置好的表单
  exportDialogVisible.value = true
}

// buildParams：在筛选参数上补分页和搜索次数排序，供列表接口使用
function buildParams() {
  // 先带上原有筛选与分页参数，避免改排序时丢掉时间/搜索词
  const params = { ...buildFilterParams(), page: page.value, limit: pageSize.value }
  // 只有点过「搜索次数」表头且当前有排序方向时才下发排序参数
  if (sortState.value.prop === 'num' && (sortState.value.order === 'ascending' || sortState.value.order === 'descending')) {
    // Element Plus 的 ascending/descending 转成后端认识的 asc/desc，白名单值不会带来 SQL 注入风险
    params.num_order = sortState.value.order === 'ascending' ? 'asc' : 'desc'
  }
  // 返回最终参数给列表请求
  return params
}

// onSortChange：点「搜索次数」表头箭头时触发，记录排序方向并回到第 1 页重新加载
function onSortChange({ prop, order }) {
  // Element Plus 第三次点击会取消排序，order 变成 null，这里清空状态让列表回到默认顺序
  sortState.value = { prop: prop || '', order: order || '' }
  // 换排序必须回到第 1 页，否则停在第 5 页看到的是新排序的第 5 页，容易误以为排序没生效
  page.value = 1
  // 带上新的排序参数重新拉列表
  loadRecords()
}

// loadRecords：拉取搜索记录明细分页；首次进入、查询、重置、翻页、删除后都会触发
async function loadRecords() {
  loading.value = true
  try {
    const res = await request.get('/addons/census/admin.census/index', { params: buildParams() })
    list.value = Array.isArray(res?.list) ? res.list : []
    total.value = Number(res?.total) || 0
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

// reload：点「查询」或清空搜索词时触发，回到第 1 页重新加载
function reload() {
  page.value = 1
  loadRecords()
}

// resetFilters：点「重置」时清空时间与关键词，并重新加载
function resetFilters() {
  filters.time = []
  filters.word = ''
  filters.data_type = 0
  reload()
}

// onPagerChange：DataTable 翻页或改每页条数时触发，更新页码后重新加载
function onPagerChange(p, size) {
  page.value = p
  pageSize.value = size
  loadRecords()
}

// onSelect：表格勾选变化时由 DataTable 透传的 el-table 事件触发，记录当前选中的行
function onSelect(rows) {
  selection.value = rows || []
}

// removeRows：点行内「删除」或「删除选中」时触发，二次确认后按 id 删除并刷新列表
async function removeRows(row) {
  const ids = row ? [row.id] : selection.value.map((r) => r.id)
  if (!ids.length) return
  try {
    await ElMessageBox.confirm(`确定删除选中的 ${ids.length} 条搜索记录？删除后不可恢复。`, '删除确认', {
      type: 'warning',
      confirmButtonText: '删除',
      cancelButtonText: '取消'
    })
  } catch (e) {
    return
  }
  try {
    await request.post('/addons/census/admin.census/remove', { ids: ids.join(',') })
    ElMessage.success(`已删除 ${ids.length} 条`)
    selection.value = []
    tableRef.value?.clearSelection()
    loadRecords()
  } catch (e) {
    /* 拦截器已提示 */
  }
}

// saveBlob：把后端返回的 xlsx 二进制流保存为本地文件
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

// timeStamp：生成导出文件名用的时间戳
function timeStamp() {
  const d = new Date()
  const p = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}

// exportRows：点弹窗「开始导出」时按弹窗条件导出全部命中记录，保存为 xlsx
async function exportRows() {
  // 先整理弹窗参数；返回 null 说明次数区间填反了，直接中止
  const params = buildExportParams()
  // 参数校验没过就不要发请求，也不动 loading 状态
  if (!params) return
  // 打开按钮 loading，防止用户连点重复导出
  exporting.value = true
  try {
    // 调后端导出接口；responseType blob 才能拿到二进制文件而不是 JSON
    const blob = await request.get('/addons/census/admin.census/export', {
      // 把弹窗筛选条件作为 query 参数传给后端
      params,
      // 声明按二进制流接收，axios 不会尝试解析
      responseType: 'blob',
      // 最多两万行生成 xlsx 可能慢，超时放宽到两分钟
      timeout: 120000
    })
    // 后端可能返回空文件流，先挡掉并提示，避免下载一个坏文件
    if (!blob || !blob.size) {
      ElMessage.error('导出失败：文件为空')
      return
    }
    // 如果后端报错，返回的其实是 JSON 格式的 blob，需要读出来显示后端 msg
    if (blob.type && blob.type.indexOf('application/json') !== -1) {
      // 把 blob 读成文本再尝试解析成 JSON
      const text = await blob.text()
      // 默认错误文案，解析成功就换成后端给的 msg
      let msg = '导出失败'
      // 解析失败说明不是预期 JSON，保持默认文案即可
      try { msg = JSON.parse(text).msg || msg } catch (e) { /* 非 JSON，保持默认文案 */ }
      // 把最终错误提示给用户
      ElMessage.error(msg)
      return
    }
    // 正常文件流：按「搜索记录_时间戳.xlsx」保存到本地
    saveBlob(blob, `搜索记录_${timeStamp()}.xlsx`)
    // 只有真的下载成功才关闭弹窗，失败时保留条件方便用户改了重试
    exportDialogVisible.value = false
    // 成功提示
    ElMessage.success('导出成功')
  } catch (e) {
    /* 拦截器已提示 */
  } finally {
    // 无论成功失败都关掉 loading，按钮恢复可点
    exporting.value = false
  }
}

onMounted(loadRecords)
</script>

<style scoped>
.sr-head { display: flex; align-items: center; gap: 12px; width: 100%; }
.sr-title { font-size: 16px; font-weight: 600; color: #303133; }
.sr-count { font-size: 12.5px; color: #909399; }
.sr-actions { margin-left: auto; display: flex; align-items: center; gap: 8px; }
.sr-filters { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; width: 100%; }
/* 导出弹窗里的次数区间：两个数字框加中间的「至」横向排开 */
.sr-num-range { display: flex; align-items: center; gap: 8px; width: 100%; }
.sr-num-range :deep(.el-input-number) { width: 100%; }
/* 搜索次数表头：固定图标在文字后面，并留 4px 间距，避免窄列把图标挤到字上 */
.sr-num-head :deep(.cell) {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  white-space: nowrap;
  padding: 0 6px;
}
/* 强制日期范围框宽度：Element Plus 用 CSS 变量控制宽度，内联 style 不生效，需 !important 覆盖 */
.sr-filters :deep(.el-date-editor.sr-date) {
  width: 120px !important;
  flex: 0 0 120px;
  overflow: hidden;
}
.sr-filters :deep(.sr-date .el-range-input) { width: 26px; font-size: 12px; }
.sr-filters :deep(.sr-date .el-range-separator) { padding: 0 2px; font-size: 12px; }
</style>
