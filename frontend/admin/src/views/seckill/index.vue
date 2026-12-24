<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">秒杀商品</span>
      <el-radio-group v-model="tabType" @change="reload">
        <el-radio-button :value="0">全部</el-radio-button>
        <el-radio-button :value="4">待审核</el-radio-button>
        <el-radio-button :value="2">进行中</el-radio-button>
        <el-radio-button :value="3">已结束</el-radio-button>
        <el-radio-button :value="5">已拒绝</el-radio-button>
        <el-radio-button :value="6">已下架</el-radio-button>
      </el-radio-group>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openAdd">新增秒杀活动</el-button>
        <el-input v-model="keyword" placeholder="商品名" clearable style="width:180px"
          @keyup.enter="reload" @clear="reload" />
        <el-button :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>

    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 260px)">
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column label="商品" min-width="220">
        <template #default="{ row }">
          <div class="goods-cell">
            <el-image v-if="row.pic" :src="row.pic" fit="cover" class="goods-pic" :preview-src-list="[row.pic]" preview-teleported />
            <span class="goods-name">{{ row.name }}</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="场次" width="130">
        <template #default="{ row }">{{ timeLabel(row.seckill_time_id) }}</template>
      </el-table-column>
      <el-table-column label="活动时间" width="300">
        <template #default="{ row }">{{ row.start_time }} ~ {{ row.end_time }}</template>
      </el-table-column>
      <el-table-column label="秒杀价" width="90">
        <template #default="{ row }">¥{{ row.seckill_price }}</template>
      </el-table-column>
      <el-table-column label="库存/销量" width="100">
        <template #default="{ row }">{{ row.stock }} / {{ row.sales || 0 }}</template>
      </el-table-column>
      <el-table-column label="审核" width="90">
        <template #default="{ row }">
          <el-tag :type="checkTag(row.check_status)" size="small">{{ checkLabel(row.check_status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="上架" width="90">
        <template #default="{ row }">
          <el-tag :type="showTag(row.is_show)" size="small">{{ showLabel(row.is_show) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 2 ? 'success' : 'info'" size="small">{{ row.status_txt || statusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="230" fixed="right">
        <template #default="{ row }">
          <el-button v-if="Number(row.check_status) === 1" link type="warning" @click="approve(row)">审核</el-button>
          <el-button v-if="Number(row.is_show) === 1" link type="warning" @click="unshelf(row)">下架</el-button>
          <el-button v-if="Number(row.is_show) === 1" link type="danger" @click="close(row)">强制关闭</el-button>
          <el-button v-if="Number(row.is_show) === 3 || Number(row.check_status) === 3" link type="primary" @click="reopen(row)">打开</el-button>
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无秒杀活动" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page"
      @current-change="(p)=>{page=p; load()}" />

    <!-- 新增/编辑活动 -->
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 秒杀活动'" width="560px" destroy-on-close>
      <el-alert v-if="editing" type="warning" :closable="false" show-icon style="margin-bottom:12px"
        title="编辑保存后活动会变为「待审核」，需重新审核通过才会上架展示。" />
      <el-form ref="formRef" :model="form" label-width="100px" :rules="formRules">
        <el-form-item label="选择商品" prop="goods_id">
          <el-button :disabled="editing" @click="openPicker">{{ form.goods_id ? '重新选择' : '选择商品' }}</el-button>
          <span v-if="form.goods_id" class="picked">{{ form.name }}（原价 ¥{{ form.goods_price }}，库存 {{ form.goods_stock }}）</span>
        </el-form-item>
        <el-form-item label="活动名称" prop="name">
          <el-input v-model="form.name" maxlength="50" />
        </el-form-item>
        <el-form-item label="秒杀场次" prop="seckill_time_id">
          <el-select v-model="form.seckill_time_id" style="width:100%" placeholder="请先在「秒杀配置」里建时段">
            <el-option v-for="t in timeList" :key="t.id" :value="t.id" :label="timeOptionLabel(t)" />
          </el-select>
        </el-form-item>
        <el-form-item label="活动时间" prop="activity_time">
          <el-date-picker v-model="form.activity_time" type="datetimerange"
            value-format="YYYY-MM-DD HH:mm:ss" start-placeholder="开始时间" end-placeholder="结束时间" style="width:100%" />
        </el-form-item>
        <el-form-item label="秒杀价" prop="seckill_price">
          <el-input-number v-model="form.seckill_price" :controls="false" :precision="2" :min="0" style="width:160px" />
          <span class="tip">原价 ¥{{ form.goods_price }}</span>
        </el-form-item>
        <el-form-item label="限量库存" prop="stock">
          <el-input-number v-model="form.stock" :controls="false" :min="0" :max="Number(form.goods_stock) || 0" style="width:160px" />
          <span class="tip">不得大于商品库存 {{ form.goods_stock }}</span>
        </el-form-item>
        <el-form-item label="单次限购" prop="once_buy_num">
          <el-input-number v-model="form.once_buy_num" :controls="false" :min="1" style="width:160px" />
        </el-form-item>
        <el-form-item label="限购总量" prop="total_buy_num">
          <el-input-number v-model="form.total_buy_num" :controls="false" :min="1" style="width:160px" />
        </el-form-item>
        <el-form-item v-if="editing" label="上架状态" prop="is_show">
          <el-switch v-model="form.is_show" :active-value="1" :inactive-value="2" active-text="上架" inactive-text="下架" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>

    <!-- 选商品弹窗 -->
    <el-dialog v-model="pickerVisible" title="选择商品" width="680px" destroy-on-close>
      <div class="picker-bar">
        <el-input v-model="pickerKeyword" placeholder="商品名" clearable style="width:220px"
          @keyup.enter="loadGoods" @clear="loadGoods" />
        <el-button type="primary" :icon="Search" @click="loadGoods">查询</el-button>
      </div>
      <el-table v-loading="pickerLoading" :data="goodsList" border stripe max-height="420"
        highlight-current-row @current-change="(g)=>{ pickedGoods = g }">
        <el-table-column label="图片" width="70">
          <template #default="{ row }">
            <el-image v-if="goodsPic(row)" :src="goodsPic(row)" fit="cover" class="goods-pic" />
          </template>
        </el-table-column>
        <el-table-column prop="name" label="商品名" min-width="200" show-overflow-tooltip />
        <el-table-column label="售价" width="100">
          <template #default="{ row }">¥{{ row.price ?? row.goods_price ?? 0 }}</template>
        </el-table-column>
        <el-table-column prop="stock" label="库存" width="80" />
      </el-table>
      <template #footer>
        <el-button @click="pickerVisible = false">取消</el-button>
        <el-button type="primary" :disabled="!pickedGoods" @click="confirmPick">确定</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { onMounted, ref, reactive } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const ADD_URL = '/addons/seckill/admin.seckill/add'
const EDIT_URL = '/addons/seckill/admin.seckill/edit'
const DEL_URL = '/addons/seckill/admin.seckill/del'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')
const tabType = ref(0)
const timeList = ref([])

// statusLabel：把活动状态数字转成文案（后端一般带 status_txt，此处兜底）
const statusLabel = (s) => ({ 1: '未开启', 2: '进行中', 3: '已结束' }[Number(s)] || '-')
// checkLabel / checkTag：审核状态文案与标签颜色
const checkLabel = (s) => ({ 1: '待审核', 2: '已通过', 3: '已拒绝' }[Number(s)] || '-')
const checkTag = (s) => ({ 1: 'warning', 2: 'success', 3: 'danger' }[Number(s)] || 'info')
// showLabel / showTag：上架状态文案与标签颜色（1 上架 2 下架 3 关闭）
const showLabel = (s) => ({ 1: '已上架', 2: '未上架', 3: '已关闭' }[Number(s)] || '-')
const showTag = (s) => ({ 1: 'success', 2: 'info', 3: 'danger' }[Number(s)] || 'info')

// timeLabel：把场次 id 转成「名称 HH:00-HH:00」展示文本
const timeLabel = (id) => {
  const t = timeList.value.find((v) => Number(v.id) === Number(id))
  return t ? timeOptionLabel(t) : `场次#${id}`
}

// timeOptionLabel：生成场次下拉项/单元格共用的展示文本（表无 name 字段，直接用时间范围）
const timeOptionLabel = (t) =>
  `${String(t.start_hour).padStart(2, '0')}:00-${String(Number(t.start_hour) + Number(t.continue_hour)).padStart(2, '0')}:00`

// loadTimes：拉取启用中的秒杀场次，用于表格展示与表单下拉（须先于列表）
async function loadTimes() {
  try {
    const res = await request.get(ADD_URL)
    timeList.value = res?.seckill_time || []
  } catch (e) { timeList.value = [] }
}

// load：拉取活动列表；tabType 为 0 时不过滤，其余作为 type 传给后端筛选
async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.name = keyword.value
    if (tabType.value) body.type = tabType.value
    const res = await request.get('/addons/seckill/admin.seckill/index', { params: body })
    list.value = res?.data || res?.list || []
    total.value = Number(res?.total || 0)
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

// reload：回到第一页重新拉取
function reload() { page.value = 1; load() }

/* ---------------- 新增/编辑 ---------------- */
const dialogVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const formRef = ref()
const form = reactive({})

// resetForm：清空表单到新增初始值（goods_rule 固定 1=单规格）
function resetForm() {
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, {
    id: 0, goods_id: 0, name: '', desc: '', goods_rule: 1,
    goods_price: 0, goods_stock: 0, pic: '',
    seckill_time_id: null, activity_time: null,
    seckill_price: 0, stock: 0,
    once_buy_num: 1, total_buy_num: 1, is_show: 1
  })
}

// formRules：表单校验规则（总限购不得小于单次限购由后端二次校验）
const formRules = {
  goods_id: [{ required: true, message: '请选择商品', trigger: 'change' }],
  name: [{ required: true, message: '请填写活动名称', trigger: 'blur' }],
  seckill_time_id: [{ required: true, message: '请选择秒杀场次', trigger: 'change' }],
  activity_time: [{ required: true, message: '请选择活动时间', trigger: 'change' }]
}

// openAdd：打开新增弹窗并预载场次
async function openAdd() {
  editing.value = false
  resetForm()
  await loadTimes()
  dialogVisible.value = true
}

// openEdit：打开编辑弹窗；活动主信息取自行数据，规格库存等取 buildEditParam（GET edit）
async function openEdit(row) {
  editing.value = true
  resetForm()
  await loadTimes()
  Object.assign(form, {
    id: row.id,
    goods_id: row.goods_id,
    name: row.name,
    desc: row.desc || '',
    goods_rule: row.goods_rule || 1,
    goods_price: row.original_price || 0,
    seckill_time_id: row.seckill_time_id,
    activity_time: [row.start_time, row.end_time],
    seckill_price: row.seckill_price || 0,
    stock: row.stock || 0,
    once_buy_num: row.once_buy_num || 1,
    total_buy_num: row.total_buy_num || 1,
    is_show: Number(row.is_show) === 1 ? 1 : 2
  })
  try {
    const res = await request.get(EDIT_URL, { params: { activity_id: row.id } })
    const g = (res?.jsonInfo || [])[0]
    if (g) {
      form.goods_stock = Number(g.goods_stock || 0)
      if (g.goods_price) form.goods_price = g.goods_price
      if (g.image) form.pic = g.image
    }
  } catch (e) { /* 缺库存时后端校验会提示 */ }
  dialogVisible.value = true
}

// save：校验后提交；activity_time 必须以数组形式（activity_time[0]/[1]）提交给 TP
async function save() {//异步函数
  try { await formRef.value?.validate() } catch (e) { return }//try...catch...finally，防崩溃保护罩
  if (Number(form.total_buy_num) < Number(form.once_buy_num)) {
    ElMessage.error('限购总量不得小于单次限购')
    return
  }
  saving.value = true
  try {
    const p = new URLSearchParams()
    const put = (k, v) => p.append(k, v)
    if (editing.value) put('id', form.id)
    put('goods_id', form.goods_id)
    put('name', form.name)
    put('desc', form.desc || form.name)
    put('goods_rule', 1)
    put('goods_price', form.goods_price)
    put('seckill_price', form.seckill_price)
    put('stock', form.stock)
    put('goods_stock', form.goods_stock)
    put('activity_time[0]', form.activity_time?.[0] || '')
    put('activity_time[1]', form.activity_time?.[1] || '')
    put('seckill_time_id', form.seckill_time_id)
    put('total_buy_num', form.total_buy_num)
    put('once_buy_num', form.once_buy_num)
    put('pic', form.pic || '')
    if (editing.value) put('is_show', form.is_show)
    await request.post(editing.value ? EDIT_URL : ADD_URL, p)
    ElMessage.success(editing.value ? '保存成功，活动已转为待审核' : '新增成功')
    dialogVisible.value = false
    load()
  } catch (e) { /* 拦截器已提示 */ } finally {
    saving.value = false
  }
}

/* ---------------- 选商品 ---------------- */
const pickerVisible = ref(false)
const pickerLoading = ref(false)
const pickerKeyword = ref('')
const goodsList = ref([])
const pickedGoods = ref(null)

// goodsPic：兼容 slider_image 为 JSON 字符串或数组两种形态，取第一张
function goodsPic(g) {
  const s = g?.slider_image
  if (Array.isArray(s)) return s[0] || ''
  if (typeof s === 'string' && s) { try { return JSON.parse(s)[0] || '' } catch (e) { return '' } }
  return ''
}

// openPicker：打开选商品弹窗并加载第一页商品
function openPicker() {
  pickedGoods.value = null
  pickerKeyword.value = ''
  pickerVisible.value = true
  loadGoods()
}

// loadGoods：按名称搜索商品（/admin/goods/index，一次取 50 条）
async function loadGoods() {
  pickerLoading.value = true
  try {
    const body = { page: 1, limit: 50 }
    if (pickerKeyword.value) body.name = pickerKeyword.value
    const res = await request.post('/admin/goods/index', body)
    goodsList.value = res?.list || res?.data || []
  } catch (e) {
    goodsList.value = []
  } finally {
    pickerLoading.value = false
  }
}

// confirmPick：把选中商品回填进表单（商品名/原价/库存/主图）
function confirmPick() {
  const g = pickedGoods.value
  if (!g) return
  form.goods_id = g.id
  form.name = g.name
  form.goods_price = Number(g.price ?? g.goods_price ?? 0)
  form.goods_stock = Number(g.stock ?? 0)
  form.pic = goodsPic(g)
  pickerVisible.value = false
}

/* ---------------- 状态操作 ---------------- */
// approve：审核入口；通过直接确认（自动上架），拒绝需填原因
async function approve(row) {
  try {
    await ElMessageBox.confirm(`通过后「${row.name}」将自动上架。确认通过审核？`, '审核通过', { type: 'success' })
  } catch (e) { return }
  await request.post('/addons/seckill/admin.seckill/check', { id: row.id, status: 1 })
  ElMessage.success('审核通过')
  load()
}

// unshelf：强制下架（is_show=2）
async function unshelf(row) {
  try { await ElMessageBox.confirm(`确定下架「${row.name}」？`, '提示', { type: 'warning' }) } catch (e) { return }
  await request.post('/addons/seckill/admin.seckill/unshelf', { id: row.id })
  ElMessage.success('已下架')
  load()
}

// close：强制关闭（is_show=3，前台彻底不可见）
async function close(row) {
  try { await ElMessageBox.confirm(`确定强制关闭「${row.name}」？关闭后需「打开」重新走审核。`, '警告', { type: 'warning' }) } catch (e) { return }
  await request.post('/addons/seckill/admin.seckill/close', { id: row.id })
  ElMessage.success('已关闭')
  load()
}

// reopen：把被关闭/被拒绝的活动恢复为待审核初始态
async function reopen(row) {
  try { await ElMessageBox.confirm('打开后活动将重置为「未开启 + 待审核」，需重新审核。确认？', '提示', { type: 'warning' }) } catch (e) { return }
  await request.post('/addons/seckill/admin.seckill/open', { id: row.id })
  ElMessage.success('已打开')
  load()
}

// remove：删除活动及其规格数据（后端同时清 Redis 库存 key）
async function remove(row) {
  try { await ElMessageBox.confirm(`确定删除「${row.name}」？该操作不可恢复。`, '警告', { type: 'warning' }) } catch (e) { return }
  await request.get(DEL_URL, { params: { id: row.id } })
  ElMessage.success('删除成功')
  load()
}

onMounted(() => { loadTimes(); load() })
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.goods-cell { display: flex; align-items: center; gap: 8px; }
.goods-pic { width: 40px; height: 40px; border-radius: 4px; flex: none; }
.goods-name { line-height: 1.4; }
.picked { margin-left: 10px; color: #67c23a; font-size: 13px; }
.tip { margin-left: 10px; color: #909399; font-size: 12px; }
.picker-bar { display: flex; gap: 8px; margin-bottom: 12px; }
</style>
