<template>
  <el-card shadow="never">
    <!-- 顶部工具条：页面标题 + 标题搜索 + 新增 -->
    <div class="bar">
      <!-- 页面标题 -->
      <span class="title">宣传栏管理</span>
      <!-- 右侧操作区 -->
      <div class="ops">
        <!-- 新增按钮：打开空表单弹窗 -->
        <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
        <!-- 标题搜索框：回车/清空都触发重查 -->
        <el-input v-model="keyword" placeholder="按标题搜索" clearable style="width:200px"
          @keyup.enter="reload" @clear="reload" />
        <!-- 查询按钮 -->
        <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
        <!-- 刷新按钮 -->
        <el-button :icon="Refresh" @click="reload">刷新</el-button>
      </div>
    </div>

    <!-- 表格：展示 id / 首图缩略图 / 标题 / 描述 / 操作 -->
    <el-table v-loading="loading" :data="list" border stripe height="calc(100vh - 230px)">
      <!-- 主键 -->
      <el-table-column prop="id" label="ID" width="70" />
      <!-- 图片列：取首图做缩略图，点击可预览全部图片 -->
      <el-table-column label="图片" width="120">
        <template #default="{ row }">
          <!-- 有首图才渲染图片预览 -->
          <el-image v-if="parseImages(row.images)[0]" :src="parseImages(row.images)[0]"
            style="width:84px;height:63px" fit="cover"
            :preview-src-list="parseImages(row.images)" preview-teleported />
          <!-- 没有图片显示占位文字 -->
          <span v-else class="noimg">无图</span>
        </template>
      </el-table-column>
      <!-- 标题 -->
      <el-table-column prop="title" label="标题" min-width="180" show-overflow-tooltip />
      <!-- 描述 -->
      <el-table-column prop="description" label="描述" min-width="260" show-overflow-tooltip />
      <!-- 操作列：编辑 / 删除 -->
      <el-table-column label="操作" width="130" fixed="right">
        <template #default="{ row }">
          <!-- 编辑按钮：回填当前行到表单 -->
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <!-- 删除按钮：确认后删除该行 -->
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <!-- 空数据占位 -->
      <template #empty><el-empty description="暂无数据" :image-size="70" /></template>
    </el-table>

    <!-- 分页条 -->
    <el-pagination class="pager" background layout="total, sizes, prev, pager, next"
      :total="total" :page-size="pageSize" :current-page="page" :page-sizes="[10, 20, 50, 100]"
      @size-change="onSizeChange" @current-change="onPageChange" />

    <!-- 新增/编辑弹窗：标题、描述、多图上传 -->
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · 宣传栏'" width="620px" destroy-on-close>
      <!-- 表单：标题必填 -->
      <el-form ref="formRef" :model="form" label-width="90px" :rules="formRules">
        <!-- 标题 -->
        <el-form-item label="标题" prop="title">
          <el-input v-model="form.title" maxlength="200" show-word-limit placeholder="卡片标题" />
        </el-form-item>
        <!-- 描述：多行文本 -->
        <el-form-item label="描述" prop="description">
          <el-input v-model="form.description" type="textarea" :rows="3" placeholder="卡片描述，可空" />
        </el-form-item>
        <!-- 图片：通用多图上传组件，v-model 绑定 URL 数组 -->
        <el-form-item label="图片" prop="images">
          <ImageUploader v-model="form.images" :limit="9" />
        </el-form-item>
      </el-form>
      <!-- 弹窗底部按钮 -->
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">保存</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
// 图标：新增 / 查询 / 刷新
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
// 通用多图上传组件：v-model 绑定图片地址数组
import ImageUploader from '@/components/ImageUploader.vue'
// Vue 响应式基础方法
import { ref, reactive, computed } from 'vue'
// ElementPlus 消息与确认框
import { ElMessage, ElMessageBox } from 'element-plus'
// 统一请求封装：自动带 token、解包 { code, msg, data }
import request from '@/utils/request'
// 列表解析工具：兼容分页对象 { data:[...], total } 等形态
import { pickList, pickTotal } from '@/utils/list'

// parseImages：把后端返回的 images（JSON 字符串或数组）统一转成字符串数组；表格缩略图和表单回填共用
function parseImages(raw) {
  // 已经是数组时直接过滤空值返回
  if (Array.isArray(raw)) return raw.map((u) => String(u || '').trim()).filter(Boolean)
  // 字符串才尝试解析
  if (typeof raw === 'string' && raw) {
    // 解析失败时按空数组处理
    try {
      // 尝试按 JSON 解析
      const d = JSON.parse(raw)
      // 解析出数组时过滤空值返回
      if (Array.isArray(d)) return d.map((u) => String(u || '').trim()).filter(Boolean)
    } catch {
      // 非法 JSON：返回空数组
    }
  }
  // 其余情况一律空数组
  return []
}

// list：当前页列表数据
const list = ref([])
// loading：表格加载态
const loading = ref(false)
// total：总条数
const total = ref(0)
// page：当前页码
const page = ref(1)
// pageSize：每页条数
const pageSize = ref(20)
// keyword：标题搜索关键字
const keyword = ref('')

// dialogVisible：弹窗显隐
const dialogVisible = ref(false)
// editing：是否编辑态（决定弹窗标题和调新增还是编辑接口）
const editing = ref(false)
// saving：保存按钮加载态
const saving = ref(false)
// formRef：el-form 实例，保存前做校验
const formRef = ref()
// form：弹窗表单数据；images 是图片地址数组，交给 ImageUploader
const form = reactive({ id: 0, title: '', description: '', images: [] })

// formRules：标题必填；图片至少一张（前台卡片没图没意义）
const formRules = computed(() => ({
  // 标题不能为空
  title: [{ required: true, message: '请填写标题', trigger: 'blur' }],
  // 图片至少要上传一张（数组非空才通过）
  images: [{
    validator: (rule, value, callback) => {
      // 数组非空就通过
      if (Array.isArray(value) && value.length > 0) callback()
      // 空数组提示错误
      else callback(new Error('请至少上传一张图片'))
    },
    trigger: 'change'
  }]
}))

// load：按当前页码/关键字拉取宣传栏列表
async function load() {
  // 打开加载态
  loading.value = true
  // 组装请求体：分页参数 + 可选标题关键字
  const body = { page: page.value, limit: pageSize.value }
  // 有关键字才带，避免空串误匹配
  if (keyword.value) body.title = keyword.value
  try {
    // 列表接口：POST /admin/promo/index
    const res = await request.post('/admin/promo/index', body)
    // pickList 兼容分页对象里的 data 数组
    list.value = pickList(res)
    // pickTotal 取总条数，取不到时退回当前条数
    total.value = pickTotal(res) || 0
  } catch (e) {
    // 出错清空列表与总数
    list.value = []
    total.value = 0
  } finally {
    // 无论成败关加载态
    loading.value = false
  }
}

// reload：搜索/刷新时回到第一页重新拉取
function reload() {
  // 页码归 1
  page.value = 1
  // 重新拉列表
  load()
}

// onSizeChange：切每页条数时回到第一页
function onSizeChange(s) {
  // 更新每页条数
  pageSize.value = s
  // 回到第一页
  page.value = 1
  // 重新拉列表
  load()
}

// onPageChange：翻页时拉对应页
function onPageChange(p) {
  // 更新页码
  page.value = p
  // 重新拉列表
  load()
}

// openForm：打开新增/编辑弹窗；传 row 表示编辑，不传表示新增
function openForm(row) {
  // 标记是否编辑态
  editing.value = !!row
  // 先重置表单为默认值，避免残留上一条数据
  Object.assign(form, { id: 0, title: '', description: '', images: [] })
  // 编辑时把行数据回填：images 解析成数组给上传组件
  if (row) {
    // 记住主键
    form.id = row.id
    // 回填标题
    form.title = row.title || ''
    // 回填描述
    form.description = row.description || ''
    // 回填图片数组
    form.images = parseImages(row.images)
  }
  // 打开弹窗
  dialogVisible.value = true
}

// save：提交新增或编辑
async function save() {
  // 先跑表单校验，失败直接返回
  try { await formRef.value?.validate() } catch (e) { return }
  // 组装提交体：字段与后端 Promo::buildRow 白名单一致
  const payload = {
    // 标题
    title: form.title,
    // 描述
    description: form.description,
    // 图片地址数组（后端转 JSON 落库）
    images: form.images
  }
  // 编辑时带上主键
  if (editing.value) payload.id = form.id
  // 新增和编辑走不同接口
  const url = editing.value ? '/admin/promo/edit' : '/admin/promo/add'
  // 打开保存加载态
  saving.value = true
  try {
    // 提交保存
    await request.post(url, payload)
    // 成功提示
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    // 关弹窗
    dialogVisible.value = false
    // 刷新列表
    load()
  } catch (e) {
    // 拦截器已提示错误
  } finally {
    // 关闭保存加载态
    saving.value = false
  }
}

// remove：删除一条，带二次确认
async function remove(row) {
  // 没有 id 就不处理
  if (!row?.id) return
  // 先弹确认框，取消则中断
  try {
    await ElMessageBox.confirm('确定删除这条宣传内容？', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    // 删除接口用 GET ?id=
    await request.get('/admin/promo/del', { params: { id: row.id } })
    // 成功提示
    ElMessage.success('删除成功')
    // 删完刷新列表
    load()
  } catch (e) {
    // 拦截器已提示错误
  }
}

// 首次进入页面：拉第一页列表
load()
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.title { font-size: 16.5px; font-weight: 600; }
.ops { margin-left: auto; display: flex; gap: 8px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; }
.noimg { color: #c0c4cc; font-size: 12px; }
</style>
