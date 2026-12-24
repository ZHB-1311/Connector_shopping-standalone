<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">入驻申请</span>
      <div class="ops">
        <el-input v-model="keyword" placeholder="商户名/电话" clearable style="width:220px"
          @keyup.enter="reload" @clear="reload" />
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="seller_name" label="申请商户名" min-width="200" show-overflow-tooltip />
      <el-table-column prop="contacts" label="联系人" width="120" />
      <el-table-column prop="phone" label="电话" width="140" />
      <el-table-column prop="apply_type" label="申请类型" width="100">
        <template #default="{ row }">{{ row.apply_type === 1 ? '个人' : '企业' }}</template>
      </el-table-column>
      <el-table-column prop="cate_id" label="分类" width="100" />
      <el-table-column prop="business_pic" label="营业执照" width="100">
        <template #default="{ row }">
          <el-image v-if="row.business_pic" :src="row.business_pic" style="width:40px;height:40px" fit="cover" :preview-src-list="[row.business_pic]" preview-teleported />
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="applyStatusTag(row.status)">{{ applyStatusLabel(row.status) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="create_time" label="申请时间" width="170" />
      <el-table-column label="操作" width="240" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="viewDetail(row)">详情</el-button>
          <el-button v-if="row.status === 1" link type="success" @click="openPass(row)">通过</el-button>
          <el-button v-if="row.status === 1" link type="warning" @click="reject(row)">拒绝</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10,20,50,100]"
      @size-change="(s)=>{pageSize=s; page=1; load()}" @current-change="(p)=>{page=p; load()}" />

    <el-dialog v-model="detailVisible" title="入驻申请详情" width="640px" destroy-on-close>
      <el-descriptions v-if="current" :column="2" border>
        <el-descriptions-item label="ID">{{ current.id }}</el-descriptions-item>
        <el-descriptions-item label="申请时间">{{ current.create_time }}</el-descriptions-item>
        <el-descriptions-item label="商户名">{{ current.seller_name }}</el-descriptions-item>
        <el-descriptions-item label="联系人">{{ current.contacts }}</el-descriptions-item>
        <el-descriptions-item label="电话">{{ current.phone }}</el-descriptions-item>
        <el-descriptions-item label="类型">{{ current.apply_type === 1 ? '个人' : '企业' }}</el-descriptions-item>
        <el-descriptions-item label="分类ID">{{ current.cate_id }}</el-descriptions-item>
        <el-descriptions-item label="类型ID">{{ current.type_id }}</el-descriptions-item>
        <el-descriptions-item label="状态">{{ applyStatusLabel(current.status) }}</el-descriptions-item>
        <el-descriptions-item label="初始账号">{{ current.init_account }}</el-descriptions-item>
        <el-descriptions-item label="身份证正面" :span="2">
          <el-image v-if="current.id_card_front" :src="current.id_card_front" style="width:120px;height:80px" fit="cover" :preview-src-list="[current.id_card_front]" preview-teleported />
        </el-descriptions-item>
        <el-descriptions-item label="身份证背面" :span="2">
          <el-image v-if="current.id_card_back" :src="current.id_card_back" style="width:120px;height:80px" fit="cover" :preview-src-list="[current.id_card_back]" preview-teleported />
        </el-descriptions-item>
        <el-descriptions-item label="营业执照" :span="2">
          <el-image v-if="current.business_pic" :src="current.business_pic" style="width:160px;height:100px" fit="cover" :preview-src-list="[current.business_pic]" preview-teleported />
        </el-descriptions-item>
        <el-descriptions-item label="付款凭证" :span="2">
          <el-image v-if="current.payment_pic" :src="current.payment_pic" style="width:160px;height:100px" fit="cover" :preview-src-list="[current.payment_pic]" preview-teleported />
        </el-descriptions-item>
        <el-descriptions-item label="备注" :span="2">{{ current.remark }}</el-descriptions-item>
      </el-descriptions>
    </el-dialog>

    <!-- 审核通过弹窗：建档必需信息（简码全库唯一、初始账号密码），后端缺一拒绝 -->
    <el-dialog v-model="passVisible" title="审核通过 · 建立商户" width="520px" destroy-on-close>
      <el-form label-width="110px">
        <el-form-item label="商户名">
          <span>{{ passForm.seller_name }}</span>
        </el-form-item>
        <el-form-item label="简码" required>
          <el-input v-model="passForm.code" maxlength="20" placeholder="如 PC6，全库唯一，必填" />
        </el-form-item>
        <el-form-item label="初始账号" required>
          <el-input v-model="passForm.account" placeholder="商户后台登录账号，必填（未填时跟随简码）" />
        </el-form-item>
        <el-form-item label="初始密码" required>
          <div class="pwd-row">
            <el-input v-model="passForm.password" placeholder="必填" />
            <el-button @click="passForm.password = genPwd()">随机生成</el-button>
          </div>
        </el-form-item>
        <el-form-item v-if="passForm.is_ensure === 1" label="打款凭据" required>
          <el-input v-model="passForm.payment_pic" placeholder="该申请需保证金，请填打款凭据图片地址" />
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="passForm.remark" type="textarea" :rows="2" placeholder="选填，会写入申请记录的审核意见" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="passVisible = false">取消</el-button>
        <el-button type="primary" :loading="passing" @click="submitPass">确认通过并建档</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import request from '@/utils/request'

const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const keyword = ref('')

const detailVisible = ref(false)
const current = ref(null)

async function load() {
  loading.value = true
  try {
    const body = { page: page.value, limit: pageSize.value }
    if (keyword.value) body.keyword = keyword.value
    const res = await request.post('/admin/seller/apply', body)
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

const passVisible = ref(false)
const passing = ref(false)
const passForm = reactive({ id: 0, seller_name: '', code: '', account: '', password: '', remark: '', payment_pic: '', is_ensure: 2 })

// genPwd：生成 8 位随机密码（去掉易混淆字符的大小写字母+数字）
function genPwd() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'
  let s = ''
  for (let i = 0; i < 8; i++) s += chars[Math.floor(Math.random() * chars.length)]
  return s
}

// openPass：打开审核弹窗，初始密码随机生成、初始账号跟随简码自动填充
function openPass(row) {
  passForm.id = row.id
  passForm.seller_name = row.seller_name
  passForm.code = ''
  passForm.account = ''
  passForm.password = genPwd()
  passForm.remark = ''
  passForm.payment_pic = ''
  passForm.is_ensure = row.is_ensure
  passVisible.value = true
}

// 简码输入时，初始账号为空则自动跟随（已手动填过则不打扰）
watch(() => passForm.code, (v) => {
  if (v && passVisible.value && !passForm.account) passForm.account = v
})

// submitPass：校验必填后提交通过（status=2 + makeSeller=1 触发后端建档）
async function submitPass() {
  if (!passForm.code.trim()) return ElMessage.warning('请填写简码')
  if (!passForm.account.trim()) return ElMessage.warning('请填写初始账号')
  if (!passForm.password) return ElMessage.warning('请填写初始密码')
  if (passForm.is_ensure === 1 && !passForm.payment_pic.trim()) return ElMessage.warning('该申请需要保证金，请填写打款凭据')
  passing.value = true
  try {
    await request.post('/admin/seller/pass', {
      id: passForm.id,
      status: 2,
      makeSeller: 1,
      code: passForm.code.trim(),
      account: passForm.account.trim(),
      password: passForm.password,
      remark: passForm.remark,
      payment_pic: passForm.payment_pic.trim()
    })
    ElMessage.success('已通过并建档')
    passVisible.value = false
    load()
  } catch (e) {} finally { passing.value = false }
}

// reject：拒绝必须填理由（后端同样必填校验）
async function reject(row) {
  let remark = ''
  try {
    const res = await ElMessageBox.prompt('请填写拒绝理由', '拒绝申请', {
      confirmButtonText: '确定拒绝',
      cancelButtonText: '取消',
      inputPlaceholder: '拒绝理由（必填）',
      inputValidator: (v) => (v && v.trim() ? true : '拒绝理由不能为空')
    })
    remark = res.value.trim()
  } catch (e) { return }
  try {
    await request.post('/admin/seller/pass', { id: row.id, status: 3, remark })
    ElMessage.success('已拒绝')
    load()
  } catch (e) {}
}

async function remove(row) {
  try { await ElMessageBox.confirm('确定删除该申请？', '提示', { type: 'warning' }) } catch (e) { return }
  try {
    await request.get('/admin/seller/delApply', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {}
}

function applyStatusLabel(s) {
  return ({ 1: '待审核', 2: '已通过', 3: '已拒绝' })[s] || s
}
function applyStatusTag(s) {
  return s === 1 ? 'warning' : (s === 2 ? 'success' : 'info')
}

onMounted(load)
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.pwd-row { display: flex; gap: 8px; width: 100%; }
</style>
