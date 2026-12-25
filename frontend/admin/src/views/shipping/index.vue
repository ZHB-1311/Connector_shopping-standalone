<template>
  <el-card shadow="never">
    <div class="bar">
      <span class="title">运费模板</span>
      <el-button type="primary" :loading="saving" @click="save">保存</el-button>
    </div>
    <el-table v-loading="loading" :data="list" border class="zone-tb">
      <el-table-column label="配送区" min-width="420">
        <template #default="{ row }">
          <span class="zone-name">{{ row.area_name }}</span>
        </template>
      </el-table-column>
      <el-table-column label="价格" width="180" align="center">
        <template #default="{ row }">
          <el-input-number v-model="row.price" :min="0" :precision="2" :controls="false" style="width:140px" />
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right" align="center">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <el-dialog v-model="editVisible" title="编辑配送区" width="720px" destroy-on-close>
      <el-form label-width="90px">
        <el-form-item label="配送地区">
          <el-select v-model="editForm.regionIds" multiple filterable collapse-tags collapse-tags-tooltip
            placeholder="选择地区（已有运费的地区不可选）" style="width:100%">
            <el-option v-for="a in areas" :key="a.id" :label="a.label" :value="a.id"
              :disabled="isAreaDisabled(a.id)" />
          </el-select>
          <div class="tip">灰色地区表示已配置运费，不能重复选择</div>
        </el-form-item>
        <el-form-item label="价格">
          <el-input-number v-model="editForm.price" :min="0" :precision="2" :controls="false" style="width:180px" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="editVisible = false">取消</el-button>
        <el-button type="primary" :loading="editSaving" @click="saveEdit">保存</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
// 引入 Vue 的 ref 与 reactive，定义可响应的列表和表单状态
import { ref, reactive } from 'vue'
// 引入 Element Plus 的确认框与消息提示，用于删除二次确认与成功提示
import { ElMessageBox, ElMessage } from 'element-plus'
// 引入统一请求封装，拦截器会自动透传接口 data 字段并提示错误
import request from '@/utils/request'

// 配送区价格列表：每行含 id、regions、area_name 与可编辑的 price
const list = ref([])
// 可选地区列表（省/市），供编辑弹窗重新选择配送区
const areas = ref([])
// 地区占用映射：地区 id -> 已配置它的配送区行 id，用于禁用已有运费的地区
const used = ref({})
// 列表加载中标记，控制表格 loading 遮罩
const loading = ref(false)
// 保存中标记，防止重复点击保存按钮
const saving = ref(false)
// 编辑弹窗开关
const editVisible = ref(false)
// 编辑弹窗保存中标记，防止连点重复提交
const editSaving = ref(false)
// 编辑表单：id 为当前行，regionIds 为选中的地区 id 列表，price 为价格
const editForm = reactive({ id: 0, regionIds: [], price: 0 })

// load：拉取配送区价格列表、可选地区与地区占用映射，供展示与编辑使用
async function load() {
  // 打开表格加载遮罩，避免用户点到还没回填的行
  loading.value = true
  // 用 try/finally 保证无论成功失败都关闭遮罩
  try {
    // 请求后台配送区列表，拦截器返回的 d 即接口 data 里的 { list, total, areas, used }
    const d = await request.get('/admin/shipping/index')
    // 把接口行转成页面结构，并把价格统一转成数字给 el-input-number
    list.value = (d?.list || []).map((r) => ({
      // 保留主键，保存时按 id 更新对应配送区
      id: r.id,
      // 原始地区 id 串，编辑弹窗回填用
      regions: r.regions || '',
      // 城市名称列表，如「广西壮族自治区，海南省」
      area_name: r.area_name || '',
      // 价格兜底为 0，避免空值导致输入框异常
      price: Number(r.price || 0)
    }))
    // 保存可选地区选项
    areas.value = d?.areas || []
    // 保存地区占用映射，用于判断某地区是否已有运费
    used.value = d?.used || {}
  } finally {
    // 请求结束（含报错）都关闭加载遮罩
    loading.value = false
  }
}

// save：点「保存」时把每行 id 与价格批量提交后端，成功后重新拉取以对齐数据库结果
async function save() {
  // 锁定保存按钮，防止连点重复提交
  saving.value = true
  // 用 try/finally 保证保存状态一定能复位
  try {
    // 只收集 id 和 price 两个字段，展示用文案不提交
    const rows = list.value.map((r) => ({
      // 配送区主键，后端据此更新对应行
      id: r.id,
      // 价格转数字兜底，空输入按 0 处理
      price: Number(r.price || 0)
    }))
    // 后端用 input('post.rows') 接收数组，请求封装会把普通对象转成表单，所以先序列化成 JSON 字符串
    await request.post('/admin/shipping/save', { rows: JSON.stringify(rows) })
    // 保存成功后重新拉取一次，确保页面显示的是数据库最新值
    await load()
  } finally {
    // 释放保存按钮
    saving.value = false
  }
}

// openEdit：点「编辑」时打开弹窗，并把当前行的地区 id 与价格回填到表单
function openEdit(row) {
  // 记录当前编辑行的主键，用于判断哪些地区属于本行可保留
  editForm.id = row.id
  // 把逗号分隔的地区 id 转成数字数组，供多选下拉回显
  editForm.regionIds = String(row.regions || '').split(',').map(Number).filter(Boolean)
  // 回填价格并转数字
  editForm.price = Number(row.price || 0)
  // 打开编辑弹窗
  editVisible.value = true
}

// isAreaDisabled：判断某地区是否已被其它配送区占用；本行自己的地区仍可选
function isAreaDisabled(id) {
  // 从占用映射里取该地区所属的行 id
  const owner = used.value[id]
  // 未占用返回 false；被其它行占用（owner 不等于当前行）则禁用置灰
  return owner !== undefined && Number(owner) !== Number(editForm.id)
}

// saveEdit：点编辑弹窗「保存」时提交新的地区列表与价格，成功后刷新列表
async function saveEdit() {
  // 未选择任何地区时直接提示，不提交
  if (!editForm.regionIds.length) return ElMessage.warning('请至少选择一个地区')
  // 锁定弹窗保存按钮，防止连点重复提交
  editSaving.value = true
  // 用 try/finally 保证保存状态一定能复位
  try {
    // 把选中的地区 id 拼成逗号分隔字符串提交，并带上当前行 id 与价格
    await request.post('/admin/shipping/edit', {
      // 当前编辑行主键
      id: editForm.id,
      // 逗号分隔的地区 id 列表
      regions: editForm.regionIds.join(','),
      // 价格转数字兜底
      price: Number(editForm.price || 0)
    })
    // 关闭编辑弹窗
    editVisible.value = false
    // 刷新列表，让新的地区名称和价格显示出来
    await load()
  } finally {
    // 释放弹窗保存按钮
    editSaving.value = false
  }
}

// remove：点「删除」时二次确认，确认后删除该配送区并刷新列表
async function remove(row) {
  // 弹确认框，避免误删；点取消时直接结束，不发删除请求
  try {
    await ElMessageBox.confirm(`确定删除「${row.area_name}」这条配送区吗？`, '提示', { type: 'warning' })
  } catch {
    return
  }
  // 调用后端删除接口，传当前行 id
  await request.post('/admin/shipping/del', { id: row.id })
  // 删除成功后刷新列表
  await load()
}

// 页面加载后立即拉取配送区价格列表
load()
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.bar .el-button { margin-left: auto; }
.zone-tb { width: 100%; }
.zone-name { color: #409eff; font-size: 13px; line-height: 1.7; }
.tip { margin-top: 6px; font-size: 12px; color: #909399; }
</style>
