<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">积分订单</span>
      <div class="ops">
        <el-input v-model="query.order_no" placeholder="订单号" clearable style="width:190px"
          @keyup.enter="reload" @clear="reload" />
        <el-input v-model="query.username" placeholder="用户名" clearable style="width:150px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="resetAndReload">重置</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="order_no" label="订单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="name" label="商品" min-width="170" show-overflow-tooltip />
      <el-table-column prop="username" label="用户" min-width="110" show-overflow-tooltip />
      <el-table-column prop="integral" label="积分" width="80" />
      <el-table-column prop="num" label="数量" width="60" />
      <el-table-column prop="price" label="加价" width="80">
        <template #default="{ row }">¥{{ row.price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="兑换时间" width="165" />
      <el-table-column label="操作" width="180" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openDetail(row)">详情</el-button>
          <el-button link type="warning" v-if="row.status === 3" @click="openExpress(row)">发货</el-button>
          <el-button link type="success" v-if="row.status === 4" @click="complete(row)">完成</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <!-- 详情弹窗 -->
    <el-dialog v-model="detailVisible" title="订单详情" width="520px" destroy-on-close>
      <el-descriptions v-if="detail" :column="1" border size="small">
        <el-descriptions-item label="订单号">{{ detail.order_no }}</el-descriptions-item>
        <el-descriptions-item label="商品">{{ detail.name }}</el-descriptions-item>
        <el-descriptions-item label="用户">{{ detail.username }}（ID:{{ detail.user_id }}）</el-descriptions-item>
        <el-descriptions-item label="积分">{{ detail.integral }}</el-descriptions-item>
        <el-descriptions-item label="数量">{{ detail.num }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ detail.status_txt }}</el-descriptions-item>
        <el-descriptions-item label="收货人">
          {{ addr.name || '-' }}　{{ addr.phone || '-' }}
        </el-descriptions-item>
        <el-descriptions-item label="收货地址">{{ addrText || '-' }}</el-descriptions-item>
        <el-descriptions-item label="快递公司">{{ detail.delivery_name || '未发货' }}</el-descriptions-item>
        <el-descriptions-item label="快递单号">{{ detail.delivery_no || '-' }}</el-descriptions-item>
        <el-descriptions-item label="兑换时间">{{ detail.create_time }}</el-descriptions-item>
        <el-descriptions-item label="发货时间">{{ detail.delivery_time || '-' }}</el-descriptions-item>
        <el-descriptions-item label="收货时间">{{ detail.received_time || '-' }}</el-descriptions-item>
      </el-descriptions>
    </el-dialog>

    <!-- 发货弹窗 -->
    <el-dialog v-model="expressVisible" title="订单发货" width="440px" destroy-on-close>
      <el-form label-width="90px">
        <el-form-item label="快递公司">
          <el-select v-model="expressForm.delivery_name" filterable placeholder="选择快递公司" style="width:100%">
            <el-option v-for="ex in expressList" :key="ex.code" :label="ex.name" :value="ex.name" />
          </el-select>
        </el-form-item>
        <el-form-item label="快递单号">
          <el-input v-model="expressForm.delivery_no" placeholder="填写快递单号" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="shipWithoutExpress">无需物流</el-button>
        <el-button type="primary" :loading="shipping" @click="ship">确认发货</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const query = reactive({ order_no: '', username: '' })

// detailVisible/detail：详情弹窗开关与当前订单数据
const detailVisible = ref(false)
const detail = ref(null)
// expressVisible/expressForm/expressList：发货弹窗状态、表单与快递公司下拉数据
const expressVisible = ref(false)
const expressForm = reactive({ order_id: 0, delivery_name: '', delivery_no: '' })
const expressList = ref([])
const shipping = ref(false)

// statusMap：积分订单状态文案（与后端 config('order.order_status') 一致）
const statusMap = { 1: '待确认', 2: '待支付', 3: '待发货', 4: '待收货', 5: '部分发货', 6: '交易完成', 7: '已取消', 8: '已关闭', 9: '库存不足' }
// statusLabel/statusTag：列表状态列的文案与标签颜色
const statusLabel = (s) => statusMap[s] || '未知'
const statusTag = (s) => (s === 3 ? 'warning' : s === 4 ? 'primary' : s === 6 ? 'success' : 'info')

// addr/addrText：详情弹窗里从 address_info 快照取收货人与地址串
const addr = computed(() => (detail.value?.address_info) || {})
const addrText = computed(() => {
  const a = addr.value
  if (!a || !a.province) return ''
  return [a.province, a.city, a.county, a.detail].filter(Boolean).join(' ')
})

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (query.order_no) body.order_no = query.order_no
    if (query.username) body.username = query.username
    const res = await request.post('/addons/integral/admin.order/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }
function resetAndReload() { query.order_no = ''; query.username = ''; reload() }

// openDetail：打开详情弹窗并拉取订单数据（后端已把 address_info 反 JSON）；失败由拦截器提示
async function openDetail(row) {
  detail.value = null
  detailVisible.value = true
  try {
    const res = await request.get('/addons/integral/admin.order/detail', { params: { id: row.id } })
    detail.value = res?.id ? res : (res?.data || null)
  } catch (e) { /* 拦截器已提示 */ }
}

// openExpress：打开发货弹窗并拉取快递公司列表（SetExpress 启用项）
async function openExpress(row) {
  expressForm.order_id = row.id
  expressForm.delivery_name = ''
  expressForm.delivery_no = ''
  expressVisible.value = true
  if (expressList.value.length === 0) {
    try {
      const res = await request.get('/addons/integral/admin.order/express')
      expressList.value = Array.isArray(res) ? res : (res?.data || [])
    } catch (e) { expressList.value = [] }
  }
}

// ship：确认发货（type=1 需快递公司+单号），成功后刷新列表；失败由 request 拦截器统一提示
async function ship() {
  if (!expressForm.delivery_name || !expressForm.delivery_no) {
    ElMessage.warning('请选择快递公司并填写单号')
    return
  }
  shipping.value = true
  try {
    await request.post('/addons/integral/admin.order/express', {
      order_id: expressForm.order_id,
      type: 1,
      delivery_name: expressForm.delivery_name,
      delivery_code: (expressList.value.find(e => e.name === expressForm.delivery_name) || {}).code || '',
      delivery_no: expressForm.delivery_no
    })
    ElMessage.success('发货成功')
    expressVisible.value = false
    load()
  } catch (e) { /* 拦截器已提示 */ } finally { shipping.value = false }
}

// shipWithoutExpress：无需物流发货（type=2，后端会清空快递字段）
async function shipWithoutExpress() {
  shipping.value = true
  try {
    await request.post('/addons/integral/admin.order/express', {
      order_id: expressForm.order_id,
      type: 2
    })
    ElMessage.success('已标记发货')
    expressVisible.value = false
    load()
  } catch (e) { /* 拦截器已提示 */ } finally { shipping.value = false }
}

// complete：后台手动完成待收货订单（后端校验 status=4）
async function complete(row) {
  try {
    await ElMessageBox.confirm(`确认将订单 ${row.order_no} 标记为已完成？`, '完成订单', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.post('/addons/integral/admin.order/complete', { id: row.id })
    ElMessage.success('订单已完成')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
