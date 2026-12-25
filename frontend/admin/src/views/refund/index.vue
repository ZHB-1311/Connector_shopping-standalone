<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">售后订单</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="订单号/退款单号" clearable style="width:240px"
          @keyup.enter="reload" @clear="reload" />
        <el-select v-model="filterStatus" placeholder="退款状态" clearable style="width:140px" @change="reload">
          <el-option label="申请中" :value="2" />
          <el-option label="已同意" :value="3" />
          <el-option label="已退款" :value="4" />
          <el-option label="已拒绝" :value="5" />
        </el-select>
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="refund_order_no" label="退款单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="order_no" label="原订单号" min-width="180" show-overflow-tooltip />
      <el-table-column prop="user_name" label="用户" min-width="120" show-overflow-tooltip />
      <el-table-column prop="refund_num" label="退货数" width="80" />
      <el-table-column prop="refund_price" label="退款金额" width="110">
        <template #default="{ row }">¥{{ row.refund_price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="refunded_price" label="已退" width="110">
        <template #default="{ row }">¥{{ row.refunded_price || 0 }}</template>
      </el-table-column>
      <el-table-column prop="refund_type" label="类型" width="100">
        <template #default="{ row }">{{ row.refund_type === 1 ? '仅退款' : '退货退款' }}</template>
      </el-table-column>
      <el-table-column prop="step" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="stepTag(row.step)">{{ stepLabel(row.step) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="apply_refund_reason" label="申请原因" min-width="200" show-overflow-tooltip />
      <el-table-column prop="refunded_time" label="退款时间" width="170" />
      <el-table-column label="操作" width="240" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="viewDetail(row)">详情</el-button>
          <template v-if="canAudit(row)">
            <el-button link type="success" @click="approve(row)">
              {{ Number(row.refund_type) === 2 && Number(row.step) === 2 ? '同意退货' : '同意退款' }}
            </el-button>
            <el-button link type="danger" @click="reject(row)">拒绝</el-button>
          </template>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <el-dialog v-model="detailVisible" title="退款详情" width="760px" destroy-on-close>
      <el-descriptions v-if="current" :column="2" border>
        <el-descriptions-item label="退款单号">{{ current.refund_order_no }}</el-descriptions-item>
        <el-descriptions-item label="原订单号">{{ current.order_no }}</el-descriptions-item>
        <el-descriptions-item label="用户">{{ current.user_name }}</el-descriptions-item>
        <el-descriptions-item label="退款类型">{{ current.refund_type === 1 ? '仅退款' : '退货退款' }}</el-descriptions-item>
        <el-descriptions-item label="退货数">{{ current.refund_num }}</el-descriptions-item>
        <el-descriptions-item label="退款金额">¥{{ current.refund_price }}</el-descriptions-item>
        <el-descriptions-item label="已退金额">¥{{ current.refunded_price }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ stepLabel(current.step) }}</el-descriptions-item>
        <el-descriptions-item label="申请原因" :span="2">{{ current.apply_refund_reason }}</el-descriptions-item>
        <el-descriptions-item label="备注" :span="2">{{ current.remark }}</el-descriptions-item>
        <el-descriptions-item label="退款图片" :span="2">
          <template v-if="current.refund_img">
            <el-image v-for="(u, i) in String(current.refund_img).split(',')" :key="i" :src="u" style="width:80px;height:80px;margin:2px" fit="cover" :preview-src-list="String(current.refund_img).split(',')" preview-teleported />
          </template>
          <span v-else style="color:#909399">无</span>
        </el-descriptions-item>
        <el-descriptions-item label="退款快递" :span="2">{{ current.refund_express }} {{ current.refund_express_name }}</el-descriptions-item>
        <el-descriptions-item label="申请时间">{{ current.apply_refund_data }}</el-descriptions-item>
        <el-descriptions-item label="退款时间">{{ current.refunded_time }}</el-descriptions-item>
      </el-descriptions>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const filterStatus = ref('')

const detailVisible = ref(false)
const current = ref(null)

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.keyword = keyword.value
    if (filterStatus.value) body.step = filterStatus.value
    const res = await request.post('/admin/refund/index', body)
    const arr = Array.isArray(res) ? res : (res?.data || res?.list || res?.rows || [])
    list.value = arr
    total.value = res?.total || res?.count || arr.length
  } catch (e) { list.value = [] } finally { loading.value = false }
}

function reload() { page.value = 1; load() }

function viewDetail(row) {
  current.value = row
  detailVisible.value = true
}

// canAudit：仅「待审批(status=1)」的退款单可审核，避免对已处理单据重复操作
function canAudit(row) {
  // 后端 refund_pass：1=待审批，2=通过，3=拒绝，4=已取消
  return Number(row.status) === 1
}

// approve：同意退款；退货退款的「平台确认」环节先同意退货，其余直接同意并原路退款
async function approve(row) {
  // 退货退款且处于平台确认(step=2)时先走退货审核
  const isReturnConfirm = Number(row.refund_type) === 2 && Number(row.step) === 2
  // 二次确认，避免误点把钱退出去
  try {
    // 按环节给出不同的确认文案
    await ElMessageBox.confirm(
      `确认${isReturnConfirm ? '同意退货' : '同意退款'} ${row.order_no}，退款 ¥${row.refund_price || 0}？`,
      '退款审核', { type: 'warning', confirmButtonText: '确认同意', cancelButtonText: '再想想' }
    )
  } catch (e) { return }
  try {
    // 同意退货只推进环节，等用户寄回后再审金额
    if (isReturnConfirm) {
      await request.post('/admin/refund/checkRefundGoods', { id: row.id, status: 1 })
      ElMessage.success('已同意退货，等待用户寄回')
    } else {
      // 同意退款走 checkRefundMoney，由后端执行原路退款
      await request.post('/admin/refund/checkRefundMoney', { id: row.id, status: 1 })
      ElMessage.success('已同意退款')
    }
    // 审核后刷新列表
    load()
  } catch (e) { /* 失败提示已统一处理 */ }
}

// reject：拒绝退款申请，需填写拒绝原因
async function reject(row) {
  // 收集拒绝原因，后端要求非空
  let reason = ''
  try {
    // 弹出输入框让运营填写原因
    const input = await ElMessageBox.prompt('请输入拒绝原因（将展示给用户）', '拒绝退款', {
      confirmButtonText: '确认拒绝', cancelButtonText: '取消', inputPlaceholder: '如：商品已发货且无质量问题'
    })
    // 读取输入并去除首尾空格
    reason = (input.value || '').trim()
    // 原因为空时中止
    if (!reason) { ElMessage.warning('请填写拒绝原因'); return }
  } catch (e) { return }
  try {
    // status=0 表示拒绝，refund_reason 为拒绝原因
    await request.post('/admin/refund/checkRefundMoney', { id: row.id, status: 0, refund_reason: reason })
    // 提示结果并刷新列表
    ElMessage.success('已拒绝退款')
    load()
  } catch (e) { /* 失败提示已统一处理 */ }
}

function stepLabel(s) {
  return ({ 2: '申请中', 3: '已同意', 4: '已退款', 5: '已拒绝' })[s] || s
}
function stepTag(s) {
  return ({ 2: 'warning', 3: 'primary', 4: 'success', 5: 'info' })[s] || 'info'
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
</style>
