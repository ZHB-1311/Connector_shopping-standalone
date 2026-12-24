<template>
  <div class="m-page">
    <!-- 状态页签 -->
    <div class="m-panel">
      <div class="m-status-tabs">
        <button v-for="t in tabs" :key="t.type" type="button" class="tab"
          :class="{ active: activeTab === t.type }" @click="onTab(t.type)">
          {{ t.label }}<span class="num">({{ countOf(t) }})</span>
        </button>
      </div>

      <div class="m-filter filter-row">
        <div class="field">
          <label>商品名称</label>
          <el-input v-model="filters.name" placeholder="商品名称" clearable style="width: 220px"
            @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <label>SKU</label>
          <el-input v-model="filters.sku" placeholder="SKU" clearable style="width: 220px"
            @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <label>商品分类</label>
          <el-tree-select v-model="filters.cate_id" :data="cateTree" node-key="id" check-strictly clearable
            :props="{ label: 'name', children: 'children' }" placeholder="请选择" style="width: 240px" />
        </div>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
      </div>
    </div>

    <!-- 操作条 -->
    <div class="m-panel list-panel">
      <div class="m-toolbar">
        <template v-if="isRecycle">
          <el-button type="primary" :disabled="!selection.length" @click="batch('recover')">批量恢复</el-button>
          <el-button type="danger" :disabled="!selection.length" @click="batch('delgoods')">批量彻底删除</el-button>
        </template>
        <template v-else>
          <el-button type="primary" :icon="Plus" @click="$router.push('/goods/add')">添加商品</el-button>
          <el-button :disabled="!selection.length" @click="batchShelf(1)">批量上架</el-button>
          <el-button :disabled="!selection.length" @click="batchShelf(2)">批量下架</el-button>
          <el-button :disabled="!selection.length" @click="batch('del')">批量删除</el-button>
        </template>
        <el-button class="m-btn-orange" :icon="Upload" @click="importVisible = true">产品导入</el-button>
        <el-button class="m-btn-orange" :icon="Download" :disabled="!selection.length" @click="openExport">产品导出</el-button>
        <span class="spacer" />
        <span v-if="selection.length" class="sel">已选 {{ selection.length }} 项</span>
        <el-button :icon="Refresh" @click="load">刷新</el-button>
      </div>

      <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 330px)"
        @selection-change="onSelect">
        <el-table-column type="selection" width="44" />
        <el-table-column prop="id" label="商品ID" width="80" />
        <el-table-column label="商品图" width="64" align="center">
          <template #default="{ row }">
            <el-image v-if="firstImg(row)" :src="firstImg(row)" class="m-thumb" fit="cover"
              :preview-src-list="imgList(row)" preview-teleported />
            <div v-else class="m-thumb thumb-ph"><el-icon><Picture /></el-icon></div>
          </template>
        </el-table-column>
        <el-table-column label="商品名称" min-width="150" show-overflow-tooltip>
          <template #default="{ row }">{{ row.name }}</template>
        </el-table-column>
        <el-table-column label="商品分类" width="100" show-overflow-tooltip>
          <template #default="{ row }">{{ row.cate || '未分类' }}</template>
        </el-table-column>
        <el-table-column prop="sku" label="SKU" width="150" show-overflow-tooltip />
        <el-table-column label="商品售价" width="86" align="right">
          <template #default="{ row }">{{ Number(row.price || 0).toFixed(3) }}</template>
        </el-table-column>
        <el-table-column prop="sales" label="销量" width="56" align="center" />
        <el-table-column label="库存" width="56" align="center">
          <template #default="{ row }">
            <span :class="{ 'stock-warn': Number(row.stock) < 10 }">{{ row.stock ?? 0 }}</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="70" align="center">
          <template #default="{ row }">
            <el-tag size="small" effect="plain" :type="statusType(row)">{{ statusText(row) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150" align="center" fixed="right">
          <template #default="{ row }">
            <template v-if="isRecycle">
              <el-button link type="primary" @click="rowAction('recover', row)">恢复</el-button>
              <el-button link type="danger" @click="rowAction('delgoods', row)">彻底删除</el-button>
            </template>
            <template v-else>
              <!-- 仅审核拒绝(status=3)的商品可重新提审，走已有的 /merchant/goods/submitGoods -->
              <el-button v-if="Number(row.status) === 3" link type="warning" @click="rowAction('submitGoods', row)">重新提审</el-button>
              <el-button link type="primary" @click="$router.push('/goods/edit?id=' + row.id)">编辑</el-button>
              <el-button link type="danger" @click="rowAction('del', row)">删除</el-button>
            </template>
          </template>
        </el-table-column>
        <template #empty>
          <el-empty description="暂无数据" :image-size="70" />
        </template>
      </el-table>

      <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
        :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10, 20, 50, 100]"
        @size-change="(s) => { pageSize = s; page = 1; load() }"
        @current-change="(p) => { page = p; load() }" />
    </div>

    <ImportFolderDialog v-model="importVisible" @success="load" />
    <ExportFolderDialog v-model="exportVisible" :ids="exportIds" />
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Refresh, Upload, Download, Picture } from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import ImportFolderDialog from './components/ImportFolderDialog.vue'
import ExportFolderDialog from './components/ExportFolderDialog.vue'

const route = useRoute()
const router = useRouter()

const tabs = [
  { label: '销售中', type: 2, countKey: 'sellNum' },
  { label: '仓库中', type: 3, countKey: 'storeNum' },
  { label: '预警中', type: 4, countKey: 'warningNum' },
  { label: '回收站中', type: 5, countKey: 'delNum' },
  { label: '待审核', type: 6, countKey: 'checkNum' },
  { label: '审核未通过', type: 7, countKey: 'denyNum' }
]

const activeTab = ref(Number(route.query.tab) || 2)
const filters = reactive({ name: '', sku: '', cate_id: '' })
const list = ref([])
const cateTree = ref([])
const goodsNum = ref({})
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const loading = ref(false)
const selection = ref([])
const importVisible = ref(false)
const exportVisible = ref(false)
const exportIds = ref('')

const isRecycle = computed(() => activeTab.value === 5)

function countOf(t) { return Number(goodsNum.value?.[t.countKey] || 0) }

function onTab(type) {
  if (activeTab.value === type) return
  activeTab.value = type
  page.value = 1
  selection.value = []
  router.replace({ query: { ...route.query, tab: type } })
  load()
}

const imgCache = new WeakMap()
function imgList(row) {
  if (!row || typeof row !== 'object') return []
  if (imgCache.has(row)) return imgCache.get(row)
  const v = row.slider_image || row.sliderImage
  let out = []
  if (Array.isArray(v)) out = v.filter(Boolean)
  else if (typeof v === 'string' && v) {
    try { const p = JSON.parse(v); out = Array.isArray(p) ? p.filter(Boolean) : [] } catch (e) { out = v.split(',').filter(Boolean) }
  }
  const logo = String(row.logoimg || '').trim()
  if (logo && !out.includes(logo)) out = [logo, ...out]
  imgCache.set(row, out)
  return out
}
function firstImg(row) { return imgList(row)[0] || '' }

function statusText(row) {
  if (Number(row.status) === 1) return '待审核'
  if (Number(row.status) === 3) return '未通过'
  return Number(row.is_show) === 1 ? '上架' : '下架'
}
function statusType(row) {
  if (Number(row.status) === 1) return 'warning'
  if (Number(row.status) === 3) return 'danger'
  return Number(row.is_show) === 1 ? 'success' : 'info'
}

async function load() {
  loading.value = true
  try {
    const body = {
      page: page.value,
      limit: pageSize.value,
      tab_type: activeTab.value,
      name: filters.name || '',
      sku: filters.sku || '',
      cate_id: filters.cate_id || ''
    }
    const res = await request.post('/merchant/goods/index', body)
    list.value = pickList(res)
    total.value = pickTotal(res, 0)
    goodsNum.value = res?.goodsNum || {}
    if (Array.isArray(res?.cate)) cateTree.value = res.cate
    selection.value = []
  } catch (e) {
    list.value = []
    total.value = 0
  } finally { loading.value = false }
}
function reload() { page.value = 1; load() }
function onSelect(rows) { selection.value = rows || [] }
function ids() { return selection.value.map((r) => r.id).join(',') }

async function batchShelf(isShow) {
  if (!selection.value.length) return
  const label = isShow === 1 ? '上架' : '下架'
  await ElMessageBox.confirm(`确定将选中的 ${selection.value.length} 个商品${label}？`, '提示', { type: 'warning' })
  try {
    await request.post('/merchant/goods/shelf', { ids: ids(), is_show: isShow })
    ElMessage.success(`已${label}`)
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

async function batch(kind) {
  if (!selection.value.length) return
  await ElMessageBox.confirm(confirmText(kind, selection.value.length), '提示', {
    type: kind === 'del' ? 'warning' : 'error'
  })
  try {
    await request.post(`/merchant/goods/${kind}`, { id: ids() })
    ElMessage.success('操作成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

function confirmText(kind, n) {
  if (kind === 'del') return `确定把选中的 ${n} 个商品移入回收站？`
  if (kind === 'recover') return `确定恢复选中的 ${n} 个商品？`
  if (kind === 'delgoods') return `确定彻底删除选中的 ${n} 个商品？图片与资料文件会一并删除，不可恢复。`
  // 重新提审是正向操作，给明确文案，避免弹「确定执行？」让用户不知道提交后会发生什么
  if (kind === 'submitGoods') return '确定重新提交审核？运营通过后商品将重新上架。'
  return '确定执行？'
}

async function rowAction(kind, row) {
  await ElMessageBox.confirm(confirmText(kind, 1), '提示', { type: kind === 'del' ? 'warning' : 'error' })
  try {
    await request.post(`/merchant/goods/${kind}`, { id: row.id })
    ElMessage.success('操作成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

function openExport() {
  if (!selection.value.length) return
  exportIds.value = ids()
  exportVisible.value = true
}

watch(() => route.query.tab, (v) => {
  const n = Number(v)
  if (n && n !== activeTab.value) { activeTab.value = n; page.value = 1; load() }
})

onMounted(load)
</script>

<style scoped>
.filter-row { margin-top: 12px; }
.list-panel { padding-top: 12px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.thumb-ph { display: inline-flex; align-items: center; justify-content: center; color: #c0c4cc; }
.stock-warn { color: #e6a23c; }
</style>
