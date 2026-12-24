<template>
  <el-card shadow="never" class="deco">
    <!-- 顶部展示位切换：顺序按运营习惯排（轮播图最前），label 用 tabLabel 拼上条数 -->
    <el-tabs v-model="activePosition" class="deco-tabs" @tab-change="onTabChange">
      <el-tab-pane :name="4" :label="tabLabel(4)" />
      <el-tab-pane :name="3" :label="tabLabel(3)" />
      <el-tab-pane :name="2" :label="tabLabel(2)" />
      <el-tab-pane :name="1" :label="tabLabel(1)" />
    </el-tabs>

    <!-- 工具条：搜索 + 刷新 + 新增 -->
    <div class="bar">
      <el-input v-model="keyword" placeholder="按名称搜索" clearable style="width:220px"
        @keyup.enter="reload" @clear="reload" />
      <!-- 类型筛选：只在「热门品牌/合作品牌」页签出现，选完立即重查 -->
      <el-select v-if="activePosition === 3" v-model="brandTypeFilter" style="width:150px" @change="reload">
        <el-option label="全部类型" :value="0" />
        <el-option label="热门品牌" :value="1" />
        <el-option label="合作品牌" :value="2" />
      </el-select>
      <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
      <el-button :icon="Refresh" @click="reload">刷新</el-button>
      <el-button type="primary" :icon="Plus" @click="openForm()">新增</el-button>
    </div>

    <!-- 卡片网格：每个展示位下的 logo/图片以卡片预览，支持拖动排序与一键置顶 -->
    <div v-loading="loading" class="grid">
      <div
        v-for="(row, i) in list"
        :key="row.id"
        class="card"
        draggable="true"
        @dragstart="onDragStart(i)"
        @dragover.prevent
        @drop="onDrop(i)"
      >
        <span class="grip" title="拖动排序">⠿</span>
        <!-- 图片预览；没图时给占位，避免卡片塌陷 -->
        <el-image v-if="row.pic_url" :src="row.pic_url" fit="contain" class="thumb"
          :preview-src-list="[row.pic_url]" preview-teleported />
        <div v-else class="thumb thumb--empty">无图</div>
        <div class="name" :title="row.name">{{ row.name || '(未命名)' }}</div>
        <!-- 名称下的小字：当前排位，品牌页签再拼上类型；纯文字不叠图，避免被误认成按钮 -->
        <div class="meta">第 {{ i + 1 }} 位<span v-if="row.position === 3"> · {{ row.brand_type === 2 ? '合作品牌' : '热门品牌' }}</span></div>
        <!-- 卡片底部操作：置顶 + 启停开关 + 编辑 + 删除 -->
        <div class="ops">
          <el-button link type="primary" @click="toTop(i)">置顶</el-button>
          <el-switch v-model="row.status" :active-value="1" :inactive-value="0"
            @change="(v) => toggleStatus(row, v)" />
          <el-button link type="primary" @click="openForm(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </div>
      </div>
      <div v-if="!loading && !list.length" class="empty">暂无数据，点击「新增」添加</div>
    </div>

    <!-- 新增/编辑弹窗：图片用 ImageUploader 上传，比轮播页的纯 URL 输入框更友好 -->
    <el-dialog v-model="dialogVisible" :title="(editing ? '编辑' : '新增') + ' · ' + posLabel"
      width="560px" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="110px" :rules="formRules">
        <el-form-item label="名称/描述" prop="name">
          <el-input v-model="form.name" placeholder="展示名称或备注，可空" />
        </el-form-item>
        <el-form-item label="图片/Logo" prop="picList">
          <!-- ImageUploader 输出字符串数组，这里限制最多 1 张，绑定到 form.picList -->
          <ImageUploader v-model="form.picList" :limit="1" />
        </el-form-item>
        <el-form-item label="跳转链接">
          <el-input v-model="form.target_url" placeholder="点击卡片跳转的 URL，可空" />
        </el-form-item>
        <!-- 品牌类型：仅「热门品牌/合作品牌」页签的新增/编辑需要选 -->
        <el-form-item v-if="form.position === 3" label="品牌类型">
          <el-select v-model="form.brand_type" style="width:100%">
            <el-option label="热门品牌" :value="1" />
            <el-option label="合作品牌" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.position === 4" label="端">
          <el-select v-model="form.sub_position" style="width:100%">
            <el-option label="PC" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="启用">
          <el-switch v-model="form.status" :active-value="1" :inactive-value="0" />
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
// Plus/Search/Refresh：ElementPlus 图标，用于按钮
import { Plus, Search, Refresh } from '@element-plus/icons-vue'
// ImageUploader：通用图片上传组件，v-model 绑定 URL 数组
import ImageUploader from '@/components/ImageUploader.vue'
import { ref, reactive, computed, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import request from '@/utils/request'
// pickList/pickTotal：通用列表解析工具，兼容 [..] / {data:[..],total} / {list:{data:[..]}} 多种分页形态
// （本页后端 paginate 直接返回分页对象，手写 res.data.list 取不到，必须用这个）
import { pickList, pickTotal } from '@/utils/list'

// POS_NAMES：position 数字 → 页签名；页签顺序已改为 4/3/2/1，名字与前台页面对齐
const POS_NAMES = { 1: '品牌专区', 2: '热销品牌', 3: '热门品牌/合作品牌', 4: '首页轮播图' }
// counts：每个展示位的条数（页签括号角标用），键是 position
const counts = ref({})
// tabLabel：页签显示名 = 中文名 + 该展示位条数；条数还没拉到时只显示中文名
function tabLabel(pos) {
  // 取当前展示位的条数，没拉到是 undefined
  const n = counts.value[pos]
  // 拉到了拼「名 (条数)」，没拉到只显示名字，避免闪 undefined
  return n === undefined ? POS_NAMES[pos] : `${POS_NAMES[pos]} (${n})`
}
// posLabel：弹窗标题用的当前页签名（沿用统一名字表）
const posLabel = computed(() => POS_NAMES[activePosition.value] || String(activePosition.value))

// activePosition：当前选中的展示位（1/2/3/4），切 Tab 即切它；默认 4 与新页签顺序第一位一致
const activePosition = ref(4)
// list：当前展示位下的卡片数据
const list = ref([])
// loading：网格加载态
const loading = ref(false)
// keyword：名称搜索关键字
const keyword = ref('')
// brandTypeFilter：pos3 页签的类型筛选值，0=全部 1=热门品牌 2=合作品牌
const brandTypeFilter = ref(0)
// dragFrom：拖拽开始时记录的源下标，drop 时据此重排
const dragFrom = ref(-1)

// dialogVisible：弹窗显隐
const dialogVisible = ref(false)
// editing：是否为编辑态（控制标题与提交接口）
const editing = ref(false)
// saving：保存按钮 loading
const saving = ref(false)
// formRef：表单实例，用于校验
const formRef = ref()
// form：弹窗表单数据，picList 专门给 ImageUploader 用（数组）
const form = reactive({ id: 0, position: 1, sub_position: 2, name: '', picList: [], target_url: '', sort: 0, brand_type: 1, status: 1 })

// formRules：名称/图片必填、排序必填；图片校验 picList（上传组件的数组），与后端 pic_url 必填对齐
const formRules = computed(() => ({
  // 名称不能为空，否则前台卡片标题是空的
  name: [{ required: true, message: '请填写名称/描述', trigger: 'blur' }],
  // picList 为空数组即没有图片，提前拦住，免得提交后被后端打回
  picList: [{ required: true, message: '请上传图片/Logo', trigger: 'change' }]
  // 排序值已收进后端自动化（新增自动排最后），运营不再填写，无需校验
}))

// onTabChange：点 Tab 切换展示位后立即重载列表
function onTabChange(name) {
  // el-tabs 的 name 可能是字符串，统一转数字
  activePosition.value = Number(name)
  reload()
}

// loadSeq：列表请求序号；快速切页签时旧请求的响应可能晚于新请求到达，
// 只有序号等于当前值的响应才允许上屏，否则丢弃（修复「切页签后显示上一个页签数据」的竞态）
let loadSeq = 0

// load：拉取当前展示位数据（不分页，卡片墙全量展示，最多 200 条）
async function load() {
  // 打开加载态
  loading.value = true
  // 记下本次请求的序号：每发起一次就 +1，后来者更大
  const seq = ++loadSeq
  try {
    // 请求体带 position / name / 分页参数
    const body = { position: activePosition.value, page: 1, limit: 200 }
    // 有关键字才带上，避免空串误匹配
    if (keyword.value) body.name = keyword.value
    // 只在品牌页签且选了具体类型时才传，0（全部）不传，减少后端判断
    if (activePosition.value === 3 && brandTypeFilter.value) body.brand_type = brandTypeFilter.value
    // 列表接口返回 { code, data:分页对象 }，拦截器已剥掉外层，这里用 pickList 统一取值
    const res = await request.post('/admin/decoration/index', body)
    // 响应回来时用户若已切走（序号对不上），说明这是过期响应，直接丢弃
    if (seq !== loadSeq) return
    // pickList 能吃下分页对象里的 data 数组，取不到就兜底空数组
    list.value = pickList(res)
    // 没带任何筛选条件时，顺手把本页签真实总数写进角标；带筛选时不覆盖，避免页签条数被搜小
    if (!keyword.value && !(activePosition.value === 3 && brandTypeFilter.value)) {
      counts.value[activePosition.value] = pickTotal(res)
    }
  } catch (e) {
    // 过期的失败响应同样丢弃，不清空当前页签的数据
    if (seq !== loadSeq) return
    // 出错清空，避免展示旧数据
    list.value = []
  } finally {
    // 只有最新一次请求才关加载态；过期请求不关，避免提前关掉新请求的 loading
    if (seq === loadSeq) loading.value = false
  }
}

// reload：切 Tab/查询/刷新时回到第一页并重新拉取
function reload() {
  load()
}

// openForm：打开新增/编辑弹窗，row 为空即新增
function openForm(row) {
  // 标记是否编辑态
  editing.value = !!row
  // 先清空旧值，避免响应式残留
  Object.assign(form, { id: 0, position: activePosition.value, sub_position: 2, name: '', picList: [], target_url: '', sort: 0, brand_type: 1, status: 1 })
  // 编辑时把行数据填回表单，图片拆成数组给上传组件
  if (row) {
    form.id = row.id
    form.position = row.position
    form.sub_position = row.sub_position ?? 2
    form.name = row.name || ''
    form.picList = row.pic_url ? [row.pic_url] : []
    form.target_url = row.target_url || ''
    form.sort = row.sort ?? 0
    // 品牌类型回填，旧数据没有该字段时兜底热门品牌
    form.brand_type = row.brand_type === 2 ? 2 : 1
    form.status = row.status ?? 1
  }
  // 弹出弹窗
  dialogVisible.value = true
}

// save：提交新增/编辑
async function save() {
  // 先跑表单校验，没过就停
  try { await formRef.value?.validate() } catch (e) { return }
  // 把图片数组转成字符串（只取第一张）
  const picUrl = Array.isArray(form.picList) && form.picList[0] ? form.picList[0] : ''
  // 组装提交体
  const payload = {
    position: form.position,
    sub_position: form.position === 4 ? form.sub_position : 2,
    name: form.name,
    pic_url: picUrl,
    target_url: form.target_url,
    // 新增/编辑都不再让运营填排序：新增传 0 由后端自动排最后，编辑沿用原值
    sort: Number(form.sort || 0),
    // 品牌类型只在 pos3 有意义，其它位固定传 1，避免脏值
    brand_type: form.position === 3 ? Number(form.brand_type || 1) : 1,
    status: form.status
  }
  // 编辑时带上主键
  if (editing.value) payload.id = form.id
  // 新增加编辑接口分开
  const url = editing.value ? '/admin/decoration/edit' : '/admin/decoration/add'
  saving.value = true
  try {
    // 提交并提示
    await request.post(url, payload)
    ElMessage.success(editing.value ? '保存成功' : '新增成功')
    // 关弹窗并刷新列表
    dialogVisible.value = false
    load()
    // 新增/删除会改变总数，重拉四个页签的条数角标
    loadCounts()
  } catch (e) { /* 拦截器已提示 */ } finally {
    saving.value = false
  }
}

// remove：删除一条，带二次确认
async function remove(row) {
  // 没 id 直接返回
  if (row?.id === undefined) return
  try {
    // 弹确认框，取消就中断
    await ElMessageBox.confirm('确定删除该条？', '提示', { type: 'warning' })
  } catch (e) { return }
  try {
    // 删除走 GET ?id=..
    await request.get('/admin/decoration/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
    // 删除会改变总数，重拉四个页签的条数角标
    loadCounts()
  } catch (e) { /* ignore */ }
}

// toggleStatus：卡片上的启停开关，直接改这一条的 status
async function toggleStatus(row, val) {
  try {
    // 编辑接口有必填校验（position/name/pic_url/sort），只发 id+status 会被拒，所以整行回传
    await request.post('/admin/decoration/edit', { ...row, status: val })
    ElMessage.success(val ? '已启用' : '已停用')
  } catch (e) {
    // 失败把开关拨回原值
    row.status = val ? 0 : 1
  }
}

// onDragStart：记录被拖卡片的下标
function onDragStart(i) {
  dragFrom.value = i
}

// onDrop：拖到目标位置时，把源卡片插入到目标位置并保存新顺序
async function onDrop(i) {
  // 没有起点或丢到原地就忽略
  if (dragFrom.value < 0 || dragFrom.value === i) return
  // 复制一份数组做移动
  const next = list.value.slice()
  // 先取出源元素，再 splice 到目标位置
  const [moved] = next.splice(dragFrom.value, 1)
  next.splice(i, 0, moved)
  // 乐观更新界面
  list.value = next
  dragFrom.value = -1
  // 把新顺序的 id 数组发给后端保存
  const ids = next.map((r) => r.id)
  try {
    await request.post('/admin/decoration/saveSort', { ids })
    ElMessage.success('排序已保存')
  } catch (e) {
    // 失败回滚重新拉取
    load()
  }
}

// toTop：运营点「置顶」时把该卡片移到第一位并保存新顺序；失败就重拉真实顺序
async function toTop(i) {
  // 已经是第一位就不用动，避免多发一次请求
  if (i <= 0) return
  // 复制一份再改，不直接动原数组
  const next = list.value.slice()
  // 先取出要置顶的卡片
  const [moved] = next.splice(i, 1)
  // 插到数组头，即「第 1 位」
  next.unshift(moved)
  // 界面立即更新，不等后端
  list.value = next
  // 把新顺序的 id 列表发给后端落库
  const ids = next.map((r) => r.id)
  try {
    // 复用拖拽排序的保存接口，逻辑完全一致
    await request.post('/admin/decoration/saveSort', { ids })
    ElMessage.success('已置顶')
  } catch (e) {
    // 保存失败就重新拉取，让序号回到真实顺序
    load()
  }
}

// loadCounts：并行拉四个展示位的条数（limit=1 只要 total），给页签角标用
async function loadCounts() {
  // 四个请求一起发，单个失败兜底为 0，不阻塞页面
  const results = await Promise.all(
    [1, 2, 3, 4].map((pos) =>
      request.post('/admin/decoration/index', { position: pos, page: 1, limit: 1 })
        .then((res) => pickTotal(res))
        .catch(() => 0)
    )
  )
  // 按位置写回计数表，页签 label 是响应式的会自动更新
  ;[1, 2, 3, 4].forEach((pos, idx) => { counts.value[pos] = results[idx] })
}

// 首次进入：拉列表 + 拉四个页签的条数角标
load()
loadCounts()
</script>

<style scoped>
.deco { min-height: calc(100vh - 120px); }
.bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 6px 0 16px; }
/* 网格固定一行 7 张（与前台热门轮播一排 7 个一致）；窄屏按档位降列 */
.grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 14px; }
@media (max-width: 1280px) { .grid { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
@media (max-width: 1024px) { .grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 768px) { .grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.card { position: relative; border: 1px solid #ebeef5; border-radius: 10px; padding: 10px;
  background: #fff; display: flex; flex-direction: column; gap: 8px; cursor: grab; }
.card:active { cursor: grabbing; }
.grip { position: absolute; top: 6px; right: 8px; color: #c0c4cc; font-size: 16px; user-select: none; }
.thumb { width: 100%; height: 90px; border-radius: 6px; background: #f5f7fa; }
.thumb--empty { display: flex; align-items: center; justify-content: center; color: #c0c4cc; font-size: 12px; }
.name { font-size: 13px; color: #303133; text-align: center;
  overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ops { display: flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: wrap; }
/* 卡片名下的小字：排位（品牌页签还带类型），纯文字不叠在图上 */
.meta { text-align: center; font-size: 12px; color: #909399; }
.empty { grid-column: 1 / -1; text-align: center; color: #909399; padding: 40px 0; }
</style>
