<template>
  <div class="panel">
    <div class="panel-bar">
      <el-button type="primary" :icon="Plus" @click="openForm()">新增运费券</el-button>
      <el-input v-model="keyword" placeholder="运费券名称" clearable style="width: 220px"
        @keyup.enter="reload" @clear="reload" />
      <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
      <el-button :icon="Refresh" @click="reload">刷新</el-button>
    </div>

    <el-table v-loading="loading" :data="freightList" border stripe height="calc(100vh - 300px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="券名" min-width="160" show-overflow-tooltip />
      <el-table-column label="面额" width="100" align="right">
        <template #default="{ row }">¥{{ row.amount }}</template>
      </el-table-column>
      <el-table-column label="最高抵扣" width="110" align="right">
        <template #default="{ row }">{{ Number(row.max_freight_discount) > 0 ? '¥' + row.max_freight_discount : '不封顶' }}</template>
      </el-table-column>
      <el-table-column label="门槛" width="120">
        <template #default="{ row }">{{ Number(row.is_threshold) === 1 ? '满¥' + row.threshold_amount : '无门槛' }}</template>
      </el-table-column>
      <el-table-column prop="freight_carrier" label="限定快递" width="110">
        <template #default="{ row }">{{ row.freight_carrier || '不限' }}</template>
      </el-table-column>
      <el-table-column prop="freight_max_num" label="单笔张数" width="90" align="right" />
      <el-table-column label="总量/已领/已用" width="140">
        <template #default="{ row }">{{ row.total_num }}/{{ row.received_num }}/{{ row.used_num }}</template>
      </el-table-column>
      <el-table-column label="有效期" min-width="180">
        <template #default="{ row }">
          <span v-if="Number(row.validity_type) === 1">{{ row.start_time }} ~ {{ row.end_time }}</span>
          <span v-else>领后 {{ row.receive_useful_day }} 天</span>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="90">
        <template #default="{ row }"><el-tag :type="Number(row.status) === 1 ? 'success' : 'info'" size="small">{{ statusText(row.status) }}</el-tag></template>
      </el-table-column>
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button v-if="Number(row.status) === 1" link type="warning" @click="close(row)">作废</el-button>
          <el-button v-if="Number(row.status) === 2" link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无运费券" :image-size="70" /></template>
    </el-table>

    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <!-- 新增/编辑运费券：字段与平台优惠券一致，且强制是运费券 -->
    <el-dialog v-model="dialogVisible" :title="editing ? '编辑 · 运费券' : '新增 · 运费券'" width="520px" destroy-on-close>
      <el-form :model="form" label-width="120px">
        <el-form-item label="券名">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item label="面额(元)">
          <el-input-number v-model="form.amount" :controls="false" :precision="2" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item label="最高抵扣(元)">
          <el-input-number v-model="form.max_freight_discount" :controls="false" :precision="2" :min="0" style="width:100%" />
          <div class="tip">0 = 按面额，不封顶</div>
        </el-form-item>
        <el-form-item label="有限额门槛">
          <el-select v-model="form.is_threshold" style="width:100%">
            <el-option label="有门槛" :value="1" />
            <el-option label="无门槛" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="Number(form.is_threshold) === 1" label="门槛金额(元)">
          <el-input-number v-model="form.threshold_amount" :controls="false" :precision="2" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item label="限定快递">
          <el-select v-model="form.freight_carrier" style="width:100%">
            <el-option label="不限快递" value="" />
            <el-option label="默认快递" value="default" />
          </el-select>
        </el-form-item>
        <el-form-item label="单笔最多张数">
          <el-input-number v-model="form.freight_max_num" :controls="false" :precision="0" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item label="每人限领">
          <el-input-number v-model="form.max_receive_num" :controls="false" :precision="0" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item label="限量">
          <el-select v-model="form.is_limit_num" style="width:100%">
            <el-option label="不限量" :value="2" />
            <el-option label="限量" :value="1" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="Number(form.is_limit_num) === 1" label="发放总量">
          <el-input-number v-model="form.total_num" :controls="false" :precision="0" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item label="有效期类型">
          <el-select v-model="form.validity_type" style="width:100%">
            <el-option label="固定区间" :value="1" />
            <el-option label="领后N天" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="Number(form.validity_type) === 1" label="起止时间">
          <div style="display:flex;align-items:center;gap:8px;width:100%">
            <el-date-picker v-model="startTime" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="开始时间" style="flex:1" />
            <span style="color:#909399">至</span>
            <el-date-picker v-model="endTime" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="结束时间" style="flex:1" />
          </div>
        </el-form-item>
        <el-form-item v-if="Number(form.validity_type) === 2" label="领后有效天数">
          <el-input-number v-model="form.receive_useful_day" :controls="false" :precision="0" :min="1" style="width:100%" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
import { useCrudPage } from '@/composables/useCrudPage'

// 状态映射，与平台优惠券口径一致
const statusMap = { 1: '进行中', 2: '已作废', 3: '已过期', 4: '已领完' }

// statusText：把券状态数字转成可读文案
function statusText(s) {
  return statusMap[Number(s)] || s
}

// 列表状态：复用通用列表拉取平台券，接口已支持传 is_freight=1 精确筛运费券
const { list, loading, total, page, pageSize, keyword, load, reload } = useCrudPage({
  listUrl: '/addons/coupon/admin.platform/index',
  listMethod: 'get',
  searchKey: 'name',
  extraParams: { is_freight: 1 },
  autoLoad: false
})

// 前端再兜底过滤一次，兼容后端未升级时也只看运费券
const freightList = computed(() => (list.value || []).filter((r) => Number(r.is_freight) === 1))

// 弹窗、表单与保存状态
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
// 固定区间的起止时间（后端按 datetime_range 接收）
const startTime = ref('')
const endTime = ref('')
// 表单对象：字段与平台优惠券接口一致
const form = reactive({
  id: 0,
  name: '',
  amount: 0,
  max_freight_discount: 0,
  is_threshold: 2,
  threshold_amount: 0,
  freight_carrier: '',
  freight_max_num: 1,
  max_receive_num: 1,
  is_limit_num: 2,
  total_num: 0,
  validity_type: 1,
  receive_useful_day: 1
})

// resetForm：重置为新增默认值
function resetForm() {
  form.id = 0
  form.name = ''
  form.amount = 0
  form.max_freight_discount = 0
  form.is_threshold = 2
  form.threshold_amount = 0
  form.freight_carrier = ''
  form.freight_max_num = 1
  form.max_receive_num = 1
  form.is_limit_num = 2
  form.total_num = 0
  form.validity_type = 1
  form.receive_useful_day = 1
  startTime.value = ''
  endTime.value = ''
}

// openForm：打开新增/编辑弹窗；编辑时回填券字段
function openForm(row) {
  resetForm()
  if (row) {
    editing.value = true
    form.id = row.id
    form.name = row.name || ''
    form.amount = Number(row.amount || 0)
    form.max_freight_discount = Number(row.max_freight_discount || 0)
    form.is_threshold = Number(row.is_threshold || 2)
    form.threshold_amount = Number(row.threshold_amount || 0)
    form.freight_carrier = row.freight_carrier || ''
    form.freight_max_num = Number(row.freight_max_num || 1)
    form.max_receive_num = Number(row.max_receive_num || 1)
    form.is_limit_num = Number(row.is_limit_num || 2)
    form.total_num = Number(row.total_num || 0)
    form.validity_type = Number(row.validity_type || 1)
    form.receive_useful_day = Number(row.receive_useful_day || 1)
    startTime.value = row.start_time || ''
    endTime.value = row.end_time || ''
  } else {
    editing.value = false
  }
  dialogVisible.value = true
}

// save：提交新增/编辑；运费券强制 type=1（满减）、is_freight=1、share_percent=0（平台承担）
async function save() {
  if (!form.name) {
    ElMessage.warning('请填写券名')
    return
  }
  if (!Number(form.amount)) {
    ElMessage.warning('请填写面额')
    return
  }
  const payload = {
    name: form.name,
    type: 1,
    amount: form.amount,
    max_freight_discount: form.max_freight_discount,
    is_threshold: form.is_threshold,
    threshold_amount: form.threshold_amount,
    freight_carrier: form.freight_carrier,
    freight_max_num: form.freight_max_num,
    max_receive_num: form.max_receive_num,
    is_limit_num: form.is_limit_num,
    total_num: form.total_num,
    validity_type: form.validity_type,
    receive_useful_day: form.receive_useful_day,
    is_freight: 1,
    share_percent: 0
  }
  // 固定区间：拼 [起,止] 给后端 normalizeDatetimeRange
  if (Number(form.validity_type) === 1) {
    payload.datetime_range = (startTime.value && endTime.value) ? [startTime.value, endTime.value] : []
  }
  if (editing.value) payload.id = form.id
  saving.value = true
  try {
    await request.post(editing.value ? '/addons/coupon/admin.platform/edit' : '/addons/coupon/admin.platform/add', payload)
    ElMessage.success('已保存')
    dialogVisible.value = false
    await reload()
  } finally {
    saving.value = false
  }
}

// close：作废运费券（只改状态，不物理删除）
async function close(row) {
  await ElMessageBox.confirm(`确认作废「${row.name}」？`, '提示', { type: 'warning' })
  await request.get('/addons/coupon/admin.platform/close', { params: { id: row.id } })
  await reload()
}

// remove：删除已作废的运费券（平台券接口会级联清理关联表）
async function remove(row) {
  await ElMessageBox.confirm(`确认删除「${row.name}」？仅已作废券可删`, '提示', { type: 'warning' })
  await request.get('/addons/coupon/admin.platform/delete', { params: { id: row.id } })
  await reload()
}

onMounted(load)
</script>

<style scoped>
.panel-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.tip { font-size: 12px; color: #909399; }
</style>
