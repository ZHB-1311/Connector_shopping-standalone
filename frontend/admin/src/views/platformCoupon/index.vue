<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">平台优惠券</span>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <el-input v-model="keyword" placeholder="优惠券名" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 250px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="券名" min-width="160" show-overflow-tooltip />
      <el-table-column prop="type" label="类型" width="90">
        <template #default="{ row }">{{ typeLabel(row.type) }}</template>
      </el-table-column>
      <el-table-column label="面额/折扣" width="120">
        <template #default="{ row }">
          <span v-if="row.type == 2">{{ (Number(row.discount) * 10).toFixed(1) }}折</span>
          <span v-else>¥{{ row.amount }}</span>
        </template>
      </el-table-column>
      <el-table-column label="门槛" width="110">
        <template #default="{ row }">{{ row.is_threshold == 1 ? '满¥' + row.threshold_amount : '无门槛' }}</template>
      </el-table-column>
      <el-table-column label="总量/已领/已用" width="130">
        <template #default="{ row }">{{ row.total_num }}/{{ row.received_num }}/{{ row.used_num }}</template>
      </el-table-column>
      <el-table-column label="有效期" min-width="190">
        <template #default="{ row }">
          <span v-if="row.validity_type == 1">{{ row.start_time }} ~ {{ row.end_time }}</span>
          <span v-else>领后 {{ row.receive_useful_day }} 天</span>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusTag(row.status)" size="small">{{ statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="170" fixed="right" class-name="ops-cell">
        <template #default="{ row }">
          <el-button link type="primary" @click="onEdit(row)">编辑</el-button>
          <el-button link type="warning" @click="close(row)">作废</el-button>
          <el-button link type="danger" @click="del(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />
    <el-dialog v-model="dialogVisible" :title="editing ? '编辑 · 平台优惠券' : '新增 · 平台优惠券'" width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="120px" :rules="formRules">
        <el-form-item label="券名" prop="name"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="类型" prop="type">
          <el-select v-model="form.type" style="width:100%">
            <el-option label="满减" :value="1" />
            <el-option label="折扣" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="运费券">
          <el-switch v-model="form.is_freight" :active-value="1" :inactive-value="0" active-text="仅抵扣运费" />
          <div class="hint">运费券由平台承担，不进入商户结算；仅能抵扣本单运费，不找零</div>
        </el-form-item>
        <el-form-item v-if="form.is_freight == 1" label="运费券最高抵扣(元)">
          <el-input-number v-model="form.max_freight_discount" :controls="false" :precision="2" :min="0" style="width:100%" />
          <div class="hint">0 = 按面额，不封顶</div>
        </el-form-item>
        <el-form-item v-if="form.is_freight == 1" label="限定快递">
          <el-select v-model="form.freight_carrier" style="width:100%">
            <el-option label="不限快递" value="" />
            <el-option label="默认快递" value="default" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.is_freight == 1" label="单笔最多张数">
          <el-input-number v-model="form.freight_max_num" :controls="false" :precision="0" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item v-if="form.type == 1" label="面额(元)" prop="amount">
          <el-input-number v-model="form.amount" :controls="false" :precision="2" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item v-if="form.type == 2" label="折扣(折)">
          <el-input-number v-model="form.discount" :controls="false" :precision="1" :min="0" :max="10" style="width:100%" />
          <div class="hint">9 表示 9 折（存储 0.9）</div>
        </el-form-item>
        <el-form-item v-if="form.type == 2" label="优惠封顶(元)">
          <el-input-number v-model="form.max_discount_amount" :controls="false" :precision="2" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item label="有门槛">
          <el-select v-model="form.is_threshold" style="width:100%">
            <el-option label="有门槛" :value="1" />
            <el-option label="无门槛" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.is_threshold == 1" label="门槛金额(元)">
          <el-input-number v-model="form.threshold_amount" :controls="false" :precision="2" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item label="限量">
          <el-select v-model="form.is_limit_num" style="width:100%">
            <el-option label="限量" :value="1" />
            <el-option label="不限量" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.is_limit_num == 1" label="发放总量">
          <el-input-number v-model="form.total_num" :controls="false" :min="0" style="width:100%" />
        </el-form-item>
        <el-form-item label="每人限领">
          <el-input-number v-model="form.max_receive_num" :controls="false" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item label="有效期类型">
          <el-select v-model="form.validity_type" style="width:100%">
            <el-option label="固定区间" :value="1" />
            <el-option label="领后N天" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.validity_type == 1" label="起止时间">
          <div style="display:flex;align-items:center;gap:8px;width:100%">
            <el-date-picker v-model="startTime" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="开始时间" style="flex:1" />
            <span style="color:#909399">至</span>
            <el-date-picker v-model="endTime" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" placeholder="结束时间" style="flex:1" />
          </div>
        </el-form-item>
        <el-form-item v-if="form.validity_type == 2" label="领后有效天数">
          <el-input-number v-model="form.receive_useful_day" :controls="false" :min="1" style="width:100%" />
        </el-form-item>
        <el-form-item label="商家承担比例(%)">
          <el-input-number v-model="form.share_percent" :controls="false" :min="0" :max="100" style="width:100%" />
        </el-form-item>
        <el-form-item label="说明">
          <el-input v-model="form.description" type="textarea" :rows="2" />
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
// 引入 vue 的 ref/watch，用于起止时间的两个独立选择器
import { ref, watch, nextTick } from 'vue'
// 引入 Element Plus 的消息提示与确认弹窗
import { ElMessage, ElMessageBox } from 'element-plus'
// 引入页面用到的图标
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
// 引入通用列表/增改 composable（负责拉列表、分页、弹窗、保存、删除）
import { useCrudPage } from '@/composables/useCrudPage'
// 引入封装好的请求工具
import request from '@/utils/request'

// fields：声明表单字段，useCrudPage 用它生成默认值、校验规则、提交字段
// 注意 use_type 固定全场(1)，不在此列出，由后端强制写入，前端无法改归属
const fields = [
  { key: 'name', label: '券名', type: 'text', required: true },
  { key: 'type', label: '类型', type: 'select', required: true, default: 1 },
  { key: 'is_freight', label: '运费券', type: 'number', default: 0 },
  { key: 'max_freight_discount', label: '运费券最高抵扣', type: 'number', default: 0 },
  { key: 'freight_carrier', label: '限定快递', type: 'text', default: '' },
  { key: 'freight_max_num', label: '单笔最多张数', type: 'number', default: 1 },
  { key: 'amount', label: '面额', type: 'number', default: 0 },
  { key: 'discount', label: '折扣', type: 'number', default: 0 },
  { key: 'max_discount_amount', label: '优惠封顶', type: 'number', default: 0 },
  { key: 'is_threshold', label: '有门槛', type: 'select', default: 2 },
  { key: 'threshold_amount', label: '门槛金额', type: 'number', default: 0 },
  { key: 'is_limit_num', label: '限量', type: 'select', default: 2 },
  { key: 'total_num', label: '发放总量', type: 'number', default: 0 },
  { key: 'max_receive_num', label: '每人限领', type: 'number', default: 1 },
  { key: 'validity_type', label: '有效期类型', type: 'select', default: 1 },
  { key: 'datetime_range', label: '起止时间', type: 'daterange' },
  { key: 'receive_useful_day', label: '领后天数', type: 'number', default: 0 },
  { key: 'share_percent', label: '商家承担比例', type: 'number', default: 100 },
  { key: 'description', label: '说明', type: 'text' },
  { key: 'sort', label: '排序', type: 'number', default: 0 },
]

// 解构 composable 返回的状态与方法（editing 区分新增/编辑，save 自动选 add/edit 接口）
const {
  list, loading, total, page, pageSize, keyword,
  dialogVisible, editing, saving, form, formRef, formRules,
  load, reload, openForm, save
} = useCrudPage({
  listUrl: '/addons/coupon/admin.platform/index',
  addUrl: '/addons/coupon/admin.platform/add',
  editUrl: '/addons/coupon/admin.platform/edit',
  delUrl: '/addons/coupon/admin.platform/close',
  delMethod: 'query',
  searchKey: 'name',
  formFields: fields
})

// 起止时间：用两个独立「日期时间」选择器绑定字符串，避免 datetimerange 数组在某些环境点不开
const startTime = ref('')
const endTime = ref('')
// syncDatetimeRange：把两个独立选择器的值同步到 form.datetime_range（只认字符串，空值/非字符串一律给空数组）
watch([startTime, endTime], () => {
  // 两边都是非空字符串才拼成 [起,止]，否则给空数组让后端报「请选择有效起止时间」
  const ok = typeof startTime.value === 'string' && startTime.value && typeof endTime.value === 'string' && endTime.value
  // 写回响应式表单，save() 里按 formFields 取 form.datetime_range 提交
  form.datetime_range = ok ? [startTime.value, endTime.value] : []
})
// onDialogClosed：弹窗真正关闭后才清空时间，避免下次新增带上次残留。
// 必须是 async + nextTick：onEdit 是「先 openForm 打开(触发此 watch)」再赋值(第 206-207 行)，
// 若同步清空会排在赋值之前，把刚回显的时间又清掉（这就是编辑时日期框永远空的原因）
watch(dialogVisible, async (v) => {
  // 只有关闭时才需要清空
  if (v) return
  // 等本轮同步代码（含 onEdit 的赋值）跑完
  await nextTick()
  // 此时仍是关闭态才清，期间又被打开（连点编辑）就不清
  if (!dialogVisible.value) {
    // 清开始时间
    startTime.value = ''
    // 清结束时间
    endTime.value = ''
  }
})

// typeMap：1满减 2折扣，用于列表类型列展示
const typeMap = { 1: '满减', 2: '折扣' }
const typeLabel = (t) => typeMap[t] || '-'

// statusMap：sp_coupon.status 含义
const statusMap = { 1: '进行中', 2: '停用', 3: '过期', 4: '已领完' }
// statusTag：把状态映射成 el-tag 的颜色
const statusTag = (s) => ({ 1: 'success', 2: 'info', 3: 'warning', 4: 'danger' }[s] || 'info')
const statusLabel = (s) => statusMap[s] || '-'

// onEdit：点「编辑」打开弹窗，并把后端小数折扣换算回「折」、把起止时间拼回日期区间供回显
function onEdit(row) {
  // 先把列表行数据填进表单（openForm 同步执行，结束后 form 已含行数据）
  openForm(row)
  // 后端 discount 存的是 0.9，界面要显示 9 折 → 乘以 10
  form.discount = Number(row.discount) * 10
  // 固定区间券：把 start_time/end_time 拼成 [起,止] 给日期区间选择器回显
  // 0000-00-00 这类无效日期会让日期面板解析失败，遇到时留空数组，让用户重新选择
  if (row.validity_type == 1 && row.start_time && String(row.start_time).indexOf('0000') !== 0) {
    startTime.value = row.start_time
    endTime.value = row.end_time
  } else {
    startTime.value = ''
    endTime.value = ''
  }
}

// close：作废优惠券，走 close 接口（GET ?id=）
async function close(row) {
  if (row?.id === undefined) return
  try {
    await ElMessageBox.confirm('确定作废该优惠券？', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/addons/coupon/admin.platform/close', { params: { id: row.id } })
    ElMessage.success('作废成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}

// del：删除优惠券，走 delete 接口（GET ?id=）；仅已作废的券后端才允许删
async function del(row) {
  if (row?.id === undefined) return
  try {
    await ElMessageBox.confirm('确定删除该优惠券？删除后不可恢复，仅已作废的券可删。', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    await request.get('/addons/coupon/admin.platform/delete', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) { /* 拦截器已提示 */ }
}
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.hint { font-size: 12px; color: #999; line-height: 1.4; margin-top: 4px; }
/* ops-cell：三个操作按钮强制同行，防止「删除」被挤到第二行 */
:deep(.ops-cell .cell) { white-space: nowrap; }
/* 缩小按钮默认间距，避免为了放下三个按钮把列拉得过宽 */
:deep(.ops-cell .el-button + .el-button) { margin-left: 6px; }
</style>
