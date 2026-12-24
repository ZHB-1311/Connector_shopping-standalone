<template>
  <DataTable :data="list" :loading="loading" :total="total" :page="page" :page-size="pageSize"
    @change="onPagerChange">
    <template #toolbar>
      <span class="title">营业执照审核</span>
      <el-tag v-if="prePass > 0" type="warning" effect="light">待审核 {{ prePass }}</el-tag>
      <div class="ops">
        <el-input v-model="filters.name" placeholder="用户昵称" clearable style="width:160px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="filters.status" placeholder="审核状态" clearable style="width:130px" @change="reload">
          <el-option v-for="s in statusOptions" :key="s.value" :label="s.label" :value="s.value" />
        </el-select>
        <el-date-picker v-model="filters.time" type="datetimerange" value-format="YYYY-MM-DD HH:mm:ss"
          range-separator="~" start-placeholder="提交开始" end-placeholder="提交结束" style="width:330px" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="resetFilters">重置</el-button>
      </div>
    </template>

    <el-table-column prop="id" label="ID" width="70" />
    <el-table-column label="类型" width="80">
      <template #default="{ row }">
        <el-tag :type="row.type === 2 ? 'primary' : 'info'" effect="plain">
          {{ row.type === 2 ? '企业' : '个人' }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="nickname" label="用户昵称" min-width="120" show-overflow-tooltip />
    <el-table-column prop="corpname" label="企业名称 / 姓名" min-width="160" show-overflow-tooltip>
      <template #default="{ row }">{{ row.corpname || '-' }}</template>
    </el-table-column>
    <el-table-column prop="regcode" label="信用代码 / 证件号" min-width="170" show-overflow-tooltip>
      <template #default="{ row }">{{ row.regcode || '-' }}</template>
    </el-table-column>
    <el-table-column label="证件图片" width="180">
      <template #default="{ row }">
        <div class="pics">
          <el-image v-if="row.license_image" :src="row.license_image" class="pic"
            :preview-src-list="picList(row)" :initial-index="0" fit="cover" preview-teleported />
          <el-image v-if="row.license_image1" :src="row.license_image1" class="pic"
            :preview-src-list="picList(row)" :initial-index="1" fit="cover" preview-teleported />
          <span v-if="!row.license_image && !row.license_image1" class="muted">无</span>
        </div>
      </template>
    </el-table-column>
    <el-table-column prop="status" label="状态" width="100">
      <template #default="{ row }">
        <el-tag :type="statusTag(row.status)">{{ statusLabel(row.status) }}</el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="note" label="备注" min-width="140" show-overflow-tooltip>
      <template #default="{ row }">{{ row.note || '-' }}</template>
    </el-table-column>
    <el-table-column prop="create_time" label="提交时间" width="170" />
    <el-table-column label="操作" min-width="200" fixed="right">
      <template #default="{ row }">
        <el-button link type="primary" @click="openDetail(row)">详情</el-button>
        <el-button v-if="row.status === 0" link type="success" @click="approve(row)">通过</el-button>
        <el-button v-if="row.status === 0" link type="warning" @click="reject(row)">拒绝</el-button>
        <el-button link type="danger" @click="remove(row)">删除</el-button>
      </template>
    </el-table-column>
  </DataTable>

  <el-dialog v-model="detailVisible" title="审核详情" width="720px">
    <el-descriptions :column="2" border>
      <el-descriptions-item label="用户昵称">{{ detail.nickname }}</el-descriptions-item>
      <el-descriptions-item label="用户ID">{{ detail.user_id }}</el-descriptions-item>
      <el-descriptions-item label="申请类型">{{ detail.type === 2 ? '企业' : '个人' }}</el-descriptions-item>
      <el-descriptions-item label="状态">{{ statusLabel(detail.status) }}</el-descriptions-item>
      <el-descriptions-item label="企业名称 / 姓名">{{ detail.corpname || '-' }}</el-descriptions-item>
      <el-descriptions-item label="信用代码 / 证件号">{{ detail.regcode || '-' }}</el-descriptions-item>
      <el-descriptions-item label="提交时间">{{ detail.create_time }}</el-descriptions-item>
      <el-descriptions-item label="更新时间">{{ detail.update_time || '-' }}</el-descriptions-item>
      <el-descriptions-item label="备注" :span="2">{{ detail.note || '-' }}</el-descriptions-item>
    </el-descriptions>
    <div class="detail-pics">
      <div v-if="detail.license_image" class="detail-pic">
        <div class="cap">{{ detail.type === 2 ? '营业执照' : '身份证正面' }}</div>
        <el-image :src="detail.license_image" :preview-src-list="picList(detail)" :initial-index="0"
          fit="contain" preview-teleported />
      </div>
      <div v-if="detail.license_image1" class="detail-pic">
        <div class="cap">身份证反面</div>
        <el-image :src="detail.license_image1" :preview-src-list="picList(detail)" :initial-index="1"
          fit="contain" preview-teleported />
      </div>
    </div>
    <template #footer>
      <el-button @click="detailVisible = false">关闭</el-button>
      <el-button v-if="detail.status === 0" type="success" @click="approve(detail, true)">通过</el-button>
      <el-button v-if="detail.status === 0" type="warning" @click="reject(detail, true)">拒绝</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import DataTable from '@/components/DataTable.vue'

const statusOptions = [
  { label: '待审核', value: 0 },
  { label: '已通过', value: 1 },
  { label: '已拒绝', value: 2 }
]

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const prePass = ref(0)
const filters = reactive({ name: '', status: '', time: [] })

const detailVisible = ref(false)
const detail = ref({})

function buildBody() {
  const body = new URLSearchParams()
  body.append('page', page.value)
  body.append('limit', pageSize.value)
  if (filters.name) body.append('name', filters.name)
  if (filters.status != null && filters.status !== '') body.append('status', filters.status)
  if (Array.isArray(filters.time) && filters.time.length === 2) {
    body.append('time[0]', filters.time[0])
    body.append('time[1]', filters.time[1])
  }
  return body
}

async function load() {
  loading.value = true
  try {
    const res = await request.post('/admin/quality/index', buildBody())
    list.value = pickList(res)
    total.value = pickTotal(res, list.value.length)
    prePass.value = Number(res?.prePass || 0)
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

function reload() { page.value = 1; load() }
function resetFilters() {
  filters.name = ''
  filters.status = ''
  filters.time = []
  reload()
}
function onPagerChange(p, s) {
  if (s) pageSize.value = s
  page.value = p
  load()
}

function picList(row) {
  return [row.license_image, row.license_image1].filter(Boolean)
}

function openDetail(row) {
  detail.value = { ...row }
  detailVisible.value = true
}

async function approve(row, fromDetail = false) {
  try { await ElMessageBox.confirm('确定通过该营业执照审核？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.post('/admin/quality/pass', { id: row.id, status: 1 })
    ElMessage.success('已通过')
    if (fromDetail) detailVisible.value = false
    load()
  } catch (e) {}
}

async function reject(row, fromDetail = false) {
  let reason = ''
  try {
    const r = await ElMessageBox.prompt('请输入拒绝原因', '拒绝审核', {
      type: 'warning',
      inputType: 'textarea',
      inputValidator: (v) => (v && v.trim() ? true : '请填写原因')
    })
    reason = r.value
  } catch (e) { return }
  try {
    await request.post('/admin/quality/pass', { id: row.id, status: 2, note: reason })
    ElMessage.success('已拒绝')
    if (fromDetail) detailVisible.value = false
    load()
  } catch (e) {}
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该审核记录？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/quality/delApply', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

function statusLabel(s) {
  return ({ 0: '待审核', 1: '已通过', 2: '已拒绝' })[s] || '未知'
}
function statusTag(s) {
  return s === 0 ? 'warning' : (s === 1 ? 'success' : 'danger')
}

onMounted(load)
</script>

<style scoped>
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.pics { display: flex; gap: 6px; }
.pic { width: 72px; height: 48px; border-radius: 4px; border: 1px solid #ebeef5; cursor: pointer; }
.muted { color: #c0c4cc; font-size: 12.5px; }
.detail-pics { display: flex; gap: 16px; margin-top: 16px; }
.detail-pic { flex: 1; }
.detail-pic .cap { font-size: 13.5px; color: #606266; margin-bottom: 6px; }
.detail-pic :deep(.el-image) { width: 100%; height: 200px; border: 1px solid #ebeef5; border-radius: 4px; }
/* row-ops：操作列按钮容器，flex 单行不换行，配合 min-width 让列随内容自动变宽 */
.row-ops { display: flex; align-items: center; flex-wrap: nowrap; gap: 10px; }
/* 覆盖 Element Plus 相邻按钮默认 margin-left:12px，间距统一交给 gap 控制 */
.row-ops :deep(.el-button + .el-button) { margin-left: 0; }
</style>
