<template>
  <el-card shadow="never" v-loading="loading">
    <template #header>
      <div class="card-header">{{ isEdit ? '编辑期刊' : '添加期刊' }}（当前期刊数：{{ form.address.length }}）</div>
    </template>

    <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
      <el-form-item label="海报管理">
        <!-- 提示改为悬停显示：外面套一层 span，保证按钮 disabled 时 tooltip 也能触发 -->
        <el-tooltip content="将同名海报移动到同名海报的最前面位置" placement="top">
          <span>
            <el-button type="primary" :loading="grouping" :disabled="!form.address.length" @click="groupSameNamePosters">
              {{ grouping ? '归类中...' : '同名归类' }}
            </el-button>
          </span>
        </el-tooltip>
        <!-- 添加海报：复用九宫格加号的 uploadPoster（含 200 张上限 / 多选 / 追加末尾） -->
        <el-upload :show-file-list="false" :multiple="true" :http-request="uploadPoster" accept="image/*" style="margin-left:12px">
          <el-button type="primary">添加海报</el-button>
        </el-upload>
      </el-form-item>

      <el-form-item label="期刊分类" prop="cate_id">
        <el-cascader v-model="form.cate_id" :options="cateTree" :props="cascaderProps"
          filterable clearable style="width:500px" />
      </el-form-item>

      <el-form-item label="期刊名称" prop="name">
        <el-input v-model="form.name" style="width:500px" />
      </el-form-item>

      <el-form-item label="描述">
        <el-input v-model="form.desc" type="textarea" :rows="2" style="width:500px" />
      </el-form-item>

      <el-form-item label="封面" prop="pic">
        <div v-if="form.pic" class="cover-box">
          <!-- 封面走 /storage/thumb/220 现场生成的 webp 缩略图，原图动辄几 MB -->
          <img :src="toThumbLive(form.pic)" alt="封面" decoding="async" />
          <!-- 更新封面同样是本地直传：el-upload 包住遮罩条，点一下就弹文件选择 -->
          <el-upload class="cover-update-upload" :show-file-list="false" :http-request="uploadCover" accept="image/*">
            <div class="cover-update">更新封面</div>
          </el-upload>
          <el-icon class="cover-del" @click="form.pic = ''"><Delete /></el-icon>
        </div>
        <el-upload v-else :show-file-list="false" :http-request="uploadCover" accept="image/*">
          <div class="add-tile"><el-icon><Plus /></el-icon></div>
        </el-upload>
      </el-form-item>

      <el-form-item label="海报">
        <div class="poster-wrap">
          <div v-for="(p, i) in form.address" :key="i" class="poster" draggable="true"
            @dragstart="onDragStart(i)" @dragover.prevent @drop="onDrop(i)">
            <!-- 海报九宫格走 /storage/thumb/220 现场生成的 webp 缩略图，原图动辄几 MB -->
            <img :src="toThumbLive(p.img)" :alt="p.txt" loading="lazy" decoding="async" @click="openPreview(p)" />
            <el-icon class="poster-del" @click="removePoster(i)"><Delete /></el-icon>
            <!-- 标题重复时输入框边框变红（is-dup），右侧出现警示图标，点开看重复位置。
                 注意：suffix 插槽必须常驻，图标用 v-if 控制——el-input 内部用 computed 判断 slots.suffix 存在性，
                 slots 非响应式，先无后有的话插槽区永远不会渲染出来 -->
            <el-input v-model="p.txt" placeholder="标题" :class="{ 'is-dup': isDupName(p) }">
              <template #suffix>
                <el-icon v-if="isDupName(p)" class="dup-icon" title="查看重复位置" @click.stop="showDupInfo(p)"><WarningFilled /></el-icon>
              </template>
            </el-input>
            <!-- 只在重复时出现，避免占位导致九宫格高度跳动过多 -->
            <div v-if="isDupName(p)" class="dup-tip">海报名重复</div>
            <div class="poster-ops">
              <el-button size="small" type="primary" :disabled="!isEdit" @click="openMove(i)">移动</el-button>
              <el-button size="small" type="primary" :disabled="!isEdit" @click="openCopy(i)">复制</el-button>
              <el-button size="small" type="primary" @click="removePoster(i)">删除</el-button>
            </div>
          </div>
          <!-- 海报改为本地直传：可多选，每张上传成功后追加到末尾 -->
          <el-upload :show-file-list="false" :multiple="true" :http-request="uploadPoster" accept="image/*">
            <div class="add-tile"><el-icon><Plus /></el-icon></div>
          </el-upload>
        </div>
      </el-form-item>

      <el-form-item label="排序">
        <el-input-number v-model="form.ord" :min="0" :max="9999" controls-position="right" style="width:200px" />
      </el-form-item>

      <el-form-item label="是否推荐">
        <el-radio-group v-model="form.is_recommend">
          <el-radio :value="1">是</el-radio>
          <el-radio :value="2">否</el-radio>
        </el-radio-group>
      </el-form-item>

      <el-form-item label="是否显示">
        <el-radio-group v-model="form.status">
          <el-radio :value="1">是</el-radio>
          <el-radio :value="2">否</el-radio>
        </el-radio-group>
      </el-form-item>

      <el-form-item label="seo标题">
        <el-input v-model="form.seo_title" style="width:500px" />
      </el-form-item>
      <el-form-item label="seo描述">
        <el-input v-model="form.seo_desc" style="width:500px" />
      </el-form-item>
      <el-form-item label="seo关键词">
        <el-input v-model="form.seo_keywords" style="width:500px" />
      </el-form-item>

      <el-form-item label="">
        <el-button type="primary" :loading="saving" @click="save">确 定</el-button>
      </el-form-item>
    </el-form>

    <el-dialog v-model="moveVisible" title="移动到其他期刊" width="500px">
      <el-select v-model="targetJid" filterable placeholder="请选择目标期刊" style="width:100%">
        <el-option v-for="j in otherJournals" :key="j.id" :label="`${j.name} (ID:${j.id}, 海报:${j.poster_count})`" :value="j.id" />
      </el-select>
      <template #footer>
        <el-button @click="moveVisible = false">取消</el-button>
        <el-button type="primary" :loading="moving" @click="confirmMove">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="copyVisible" title="复制到其他期刊" width="500px">
      <el-select v-model="targetJids" multiple filterable placeholder="请选择目标期刊" style="width:100%">
        <el-option v-for="j in otherJournals" :key="j.id" :label="`${j.name} (ID:${j.id}, 海报:${j.poster_count})`" :value="j.id" />
      </el-select>
      <template #footer>
        <el-button @click="copyVisible = false">取消</el-button>
        <el-button type="primary" :loading="copying" @click="confirmCopy">确定复制</el-button>
      </template>
    </el-dialog>

    <!-- 重名详情：点标题输入框右侧警示图标打开，列出该名称在所有期刊中的位置 -->
    <el-dialog v-model="dupDialogVisible" title="海报名重复" width="520px">
      <div class="dup-head">
        海报名「<b>{{ dupDialogName }}</b>」除本张外还有 {{ dupHits.length }} 处同名：
      </div>
      <ul class="dup-list">
        <li v-for="(h, i) in dupHits" :key="i">
          <span class="dup-journal">{{ h.journal }}（ID:{{ h.journalId }}）</span>
          <span class="dup-idx">第 {{ h.idx }} 张</span>
          <el-tag v-if="h.current" size="small" type="warning">本刊</el-tag>
        </li>
      </ul>
      <template #footer>
        <el-button type="primary" @click="dupDialogVisible = false">知道了</el-button>
      </template>
    </el-dialog>

    <!-- 图片放大预览：全屏遮罩灯箱。Teleport 到 body，保证 fixed 不受卡片/弹窗祖先影响 -->
    <Teleport to="body">
      <!-- wheel.prevent：滚轮在灯箱上不穿透到背后页面；click.self：点遮罩空白处关闭 -->
      <div v-if="previewVisible" class="img-viewer" @click.self="closePreview" @wheel.prevent.stop>
        <div class="img-viewer-head">
          <span class="img-viewer-title">{{ previewItem.txt }}</span>
          <span class="img-viewer-close" @click="closePreview">×</span>
        </div>
        <!-- 图片本身不响应点击关闭，避免看细节时误触 -->
        <img class="img-viewer-img" :src="previewItem.img" alt="" />
      </div>
    </Teleport>
  </el-card>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Delete, WarningFilled } from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList } from '@/utils/list'
import { toThumbLive } from '@/utils/img'

// POSTER_LIMIT：单本期刊最多海报数，和旧站 slider_limit 一致
const POSTER_LIMIT = 200
// cascaderProps：分类级联配置。emitPath:false 让 v-model 直接是 [分类id,...]，和库里 cate_id 的存法一致
const cascaderProps = { multiple: true, checkStrictly: true, emitPath: false, label: 'name', value: 'id', children: 'children' }

const route = useRoute()
const router = useRouter()

// isEdit：带 id 是编辑，不带是新增
const isEdit = computed(() => !!route.query.id)

// loading：页面数据加载中
const loading = ref(false)
// saving：保存按钮 loading
const saving = ref(false)
// grouping：同名归类按钮 loading
const grouping = ref(false)
// formRef：表单实例，保存前做校验
const formRef = ref()
// cateTree：分类树，交给 el-cascader
const cateTree = ref([])

// emptyForm：表单默认值，新增和切换期刊时复用
function emptyForm() {
  // 返回一份全新的默认值对象，避免多处共享同一个引用
  return {
    // 编辑时来自路由 query.id，新增为 0
    id: Number(route.query.id) || 0,
    // 期刊名称
    name: '',
    // 分类 id 数组（和库里 cate_id 一致）
    cate_id: [],
    // 描述（入库字段叫 desc1）
    desc: '',
    // 封面地址
    pic: '',
    // 海报数组：[{img,txt}]
    address: [],
    // 排序值
    ord: 0,
    // 是否推荐：1 是 / 2 否
    is_recommend: 2,
    // 是否显示：1 是 / 2 否
    status: 1,
    // seo 三项
    seo_title: '',
    seo_desc: '',
    seo_keywords: ''
  }
}
// form：整页表单数据（reactive 保证海报数组改动能直接刷新界面）
const form = reactive(emptyForm())

// rules：只强校验期刊名称和分类；海报允许为空（旧站 address 规则因没有 prop 实际没生效）
const rules = {
  // 名称必填
  name: [{ required: true, message: '请输入期刊名称', trigger: 'blur' }],
  // 分类至少选一个
  cate_id: [{ required: true, type: 'array', message: '请选择期刊分类', trigger: 'change' }]
}

// load：编辑取详情 + 分类树，新增只取分类树
async function load() {
  // 重新进入时先清空旧数据，避免切换期刊后残留上一本的海报
  Object.assign(form, emptyForm())
  // 清掉上一次的分类树
  cateTree.value = []
  // 打开遮罩
  loading.value = true
  try {
    // 编辑和新增走的接口不同
    if (isEdit.value) {
      // GET /admin/journal/edit?id= 返回 { info, cate }
      const res = await request.get('/admin/journal/edit', { params: { id: route.query.id } })
      // 详情取不到就按空对象处理，避免整页报错
      const info = res?.info || {}
      // 分类树给级联用
      cateTree.value = res?.cate || []
      // address 里可能是纯字符串（老数据）或 {img,txt,time}
      const addr = Array.isArray(info.address) ? info.address : []
      // 逐字段回填，缺省值兜底
      Object.assign(form, {
        // id 以接口返回为准，拿不到再用路由参数
        id: Number(info.id || route.query.id),
        // 名称
        name: info.name || '',
        // 分类 id 数组
        cate_id: Array.isArray(info.cate_id) ? info.cate_id : [],
        // 描述（后端字段 desc1）
        desc: info.desc1 || '',
        // 封面
        pic: info.pic || '',
        // 海报：字符串老数据转成对象
        address: addr.map((x) => (typeof x === 'string'
          ? { img: x, txt: '' }
          : { img: x.img || '', txt: x.txt || '', time: x.time })),
        // 排序
        ord: Number(info.ord ?? 0),
        // 是否推荐
        is_recommend: Number(info.is_recommend ?? 2),
        // 是否显示
        status: Number(info.status ?? 1),
        // seo 三项
        seo_title: info.seo_title || '',
        seo_desc: info.seo_desc || '',
        seo_keywords: info.seo_keywords || ''
      })
    } else {
      // 新增：GET /admin/journal/add 只返回 { cate }
      const res = await request.get('/admin/journal/add')
      // 分类树
      cateTree.value = res?.cate || []
    }
  } catch (e) {
    // 拦截器已弹提示，这里只保证页面可用
  } finally {
    // 关掉遮罩
    loading.value = false
  }
}

// ---------- 上传（本地直传，素材库已停用） ----------
// uploader：正在上传的张数，用于海报总数上限的计算，避免并发上传时超限
const uploading = ref(0)

// uploadFile：把单张图片推到 /admin/attachment/uploadPosterLocal，成功返回 /storage/new_poster/... 相对地址
async function uploadFile(file) {
  // 用 FormData 传文件，axios 会自动带 multipart 边界
  const fd = new FormData()
  // 后端 request()->file('file') 取这个字段
  fd.append('file', file)
  // 带上期刊 id：后端以此为准查库里的期刊名，按名字分目录（new_poster/<期刊名>/）
  fd.append('jid', String(form.id || 0))
  // 新增期刊还没 id，用表单里填的名称先建目录
  fd.append('jname', form.name || '')
  // 接口返回 { url, name }，url 直接可存进 sp_journal.address
  const res = await request.post('/admin/attachment/uploadPosterLocal', fd)
  // 取不到 url 就当失败，别把空串写进表单
  if (!res?.url) throw new Error('上传返回缺少地址')
  // 返回相对地址给调用方
  return res.url
}

// uploadCover：上传封面——覆盖式，成功一张就替换 form.pic
async function uploadCover({ file }) {
  // 失败由 request 拦截器弹提示，这里只负责成功分支
  try {
    // 直传拿到地址
    const url = await uploadFile(file)
    // 覆盖旧封面
    form.pic = url
    // 提示成功，避免运营以为没反应
    ElMessage.success('封面上传成功')
  } catch (e) {
    // 已提示，吞掉异常保持页面可用
  }
}

// uploadPoster：上传海报——el-upload 多选时每张各调一次，成功一张追加一张
async function uploadPoster({ file }) {
  // 已有张数 + 正在上传的张数 达到上限就拒绝，避免多选时一次性超限
  if (form.address.length + uploading.value >= POSTER_LIMIT) {
    ElMessage.warning(`最多只能添加 ${POSTER_LIMIT} 张海报`)
    return
  }
  // 占一个名额再开始传
  uploading.value += 1
  try {
    // 直传拿到地址
    const url = await uploadFile(file)
    // 追加到海报末尾，标题留空由运营填
    form.address.push({ img: url, txt: '' })
  } catch (e) {
    // 单张失败不影响其它张
  } finally {
    // 释放名额
    uploading.value -= 1
  }
}

// ---------- 海报排序 / 删除 ----------
// dragIndex：正在被拖动的海报下标，-1 表示没有拖动
const dragIndex = ref(-1)
// onDragStart：开始拖动时记住源下标
function onDragStart(i) {
  // 记下被拖的是第几张
  dragIndex.value = i
}
// onDrop：松手时把源海报插到目标位置，完成拖动排序
function onDrop(i) {
  // 取出源下标
  const from = dragIndex.value
  // 立刻复位，避免下次误用
  dragIndex.value = -1
  // 原地放下或不合法就什么都不做
  if (from < 0 || from === i) return
  // splice 取出再插入，数组顺序就是海报顺序
  const [item] = form.address.splice(from, 1)
  // 插到目标位置
  form.address.splice(i, 0, item)
}

// removePoster：删除某张海报，先确认再 splice（和旧站一样有二次确认）
async function removePoster(i) {
  // 二次确认，避免误删
  try {
    await ElMessageBox.confirm('是否删除该海报?', '提示', { type: 'warning' })
  } catch (e) {
    // 点了取消就直接返回
    return
  }
  // 确认后删除
  form.address.splice(i, 1)
}

// ---------- 海报名重复检查 ----------
// dupNames：把所有非空标题统计一遍，出现次数 >1 的收进 Set，供输入框实时判红
const dupNames = computed(() => {
  // cnt：标题 → 出现次数
  const cnt = new Map()
  // 遍历当前所有海报
  form.address.forEach((p) => {
    // 去首尾空格后比较，避免「A 」和「A」被判成不同名
    const t = (p.txt || '').trim()
    // 空标题不参与重复判断（还没填不算重名）
    if (!t) return
    // 累加计数
    cnt.set(t, (cnt.get(t) || 0) + 1)
  })
  // dup：只保留出现次数 >1 的标题
  const dup = new Set()
  // 逐条筛选
  cnt.forEach((n, k) => {
    // 出现两次及以上才算重复
    if (n > 1) dup.add(k)
  })
  // 返回集合，模板里用 isDupName 判断
  return dup
})

// isDupName：某张海报的标题是否重复（空标题永远不重复），供模板绑 class 与提示文案
function isDupName(p) {
  // 同样先 trim 再查 dupNames
  const t = (p.txt || '').trim()
  // 空标题直接返回 false，避免还没填就一片红
  return !!t && dupNames.value.has(t)
}

// journalIndex：平台全部期刊（address 已解析成数组），懒加载一次；移动/复制下拉与重名查询共用
const journalIndex = ref([])
// journalIndexLoaded：是否已拉过，避免重复请求
const journalIndexLoaded = ref(false)

// ensureJournalIndex：拉全量期刊列表并把 address 解析成数组（列表接口没有 json_decode）
async function ensureJournalIndex() {
  // 已加载过就直接返回
  if (journalIndexLoaded.value) return
  try {
    // limit 放大到 500，覆盖全部平台期刊
    const res = await request.get('/admin/journal/index', { params: { page: 1, limit: 500 } })
    // 逐条规范化：id 转数字、address 转数组
    journalIndex.value = pickList(res).map((j) => {
      // raw：address 可能是 JSON 字符串，也可能已经是数组
      let raw = []
      try {
        // 字符串走 JSON.parse，数组直接用
        raw = Array.isArray(j.address) ? j.address : JSON.parse(j.address || '[]')
      } catch (e) {
        // 脏数据兜底成空数组，不能让整页崩
        raw = []
      }
      // 统一结构，后面按 id/name/address 使用
      return { id: Number(j.id), name: j.name || '', address: Array.isArray(raw) ? raw : [] }
    })
    // 标记已加载，后续不再请求
    journalIndexLoaded.value = true
  } catch (e) {
    // 失败保持空数组，调用方会提示
    journalIndex.value = []
  }
}

// dupDialogVisible / dupDialogName / dupHits：重名详情弹窗的开关、查的标题、命中列表
const dupDialogVisible = ref(false)
const dupDialogName = ref('')
const dupHits = ref([])

// showDupInfo：点输入框右侧警示图标，列出该海报名除本张以外的所有重名位置
async function showDupInfo(p) {
  // 取当前标题（trim 后再查，和判重口径一致）
  const name = (p.txt || '').trim()
  // 空标题没什么可查的
  if (!name) return
  // 记下查询的标题，弹窗标题用
  dupDialogName.value = name
  // 当前这张海报的下标：结果里要把自己排除，只展示「和谁重复」
  const curIdx = form.address.indexOf(p)
  // 先把全量期刊索引准备好（首次点击会慢一下）
  await ensureJournalIndex()
  // hits：命中的位置列表
  const hits = []
  // 本刊以页面当前顺序为准（可能还有未保存的改动）
  form.address.forEach((x, i) => {
    // 跳过当前这张自己，重复列表只列「其它位置」
    if (i === curIdx) return
    // 标题相同即命中，记录第几张
    if ((x.txt || '').trim() === name) hits.push({ journal: form.name || '本刊', journalId: form.id, idx: i + 1, current: true })
  })
  // 其它期刊用服务端已保存的数据
  journalIndex.value.forEach((j) => {
    // 跳过本刊，避免和上面重复
    if (j.id === Number(form.id)) return
    // 逐张比对
    j.address.forEach((x, i) => {
      // 老数据可能是纯字符串（没有标题），跳过
      const t = typeof x === 'string' ? '' : (x && x.txt) || ''
      // 命中就记录期刊名与第几张
      if (t.trim() === name) hits.push({ journal: j.name, journalId: j.id, idx: i + 1, current: false })
    })
  })
  // 写入结果并打开弹窗
  dupHits.value = hits
  dupDialogVisible.value = true
}

// ---------- 同名归类 ----------
// baseName：把标题归一化成「基名」——去掉末尾的序号数字，如「华宝林 1」和「华宝林 2」算同名
function baseName(t) {
  // 先去掉首尾空白
  const s = String(t || '').trim()
  // 拆成「主体 + 可选的尾部数字」
  const m = s.match(/^(.*?)(\s*\d+)?$/)
  // 理论上一定匹配，兜底直接返回原串
  return m ? m[1].trim() : s
}

// groupSameNamePosters：点「同名归类」——把同名海报聚拢，并整体前移到该名字最早出现的位置
function groupSameNamePosters() {
  // 没有海报就直接结束
  if (!form.address.length) {
    ElMessage.warning('没有海报可进行归类')
    return
  }
  // 按钮进入 loading
  grouping.value = true
  try {
    // groups：基名 → [{poster,index}]，index 用来还原顺序
    const groups = new Map()
    // 遍历海报，按基名分组
    form.address.forEach((p, i) => {
      // 空标题统一按「未命名」归类
      const raw = p.txt ? p.txt.trim() : '未命名'
      // 取同名判断用的基名
      const key = baseName(raw)
      // 第一次见到该基名先建空数组
      if (!groups.has(key)) groups.set(key, [])
      // 海报和原下标一起入组
      groups.get(key).push({ poster: p, index: i })
    })
    // dupKeys：只处理真正重复（>=2 张）的基名
    const dupKeys = Array.from(groups.entries()).filter(([, arr]) => arr.length > 1).map(([k]) => k)
    // 没有重复就提示退出，不改原顺序
    if (!dupKeys.length) {
      ElMessage.info('没有发现同名海报，无需归类')
      return
    }
    // plans：每个重复组的「最早下标 + 组内成员」，按最早下标升序
    const plans = dupKeys.map((k) => {
      // 组内最小下标就是这个组该落到的新位置
      const firstIndex = Math.min(...groups.get(k).map((x) => x.index))
      // 返回该组的处理计划
      return { name: k, firstIndex, items: groups.get(k) }
    }).sort((a, b) => a.firstIndex - b.firstIndex)

    // next：先复制一份原数组，后面在副本上删/插
    let next = [...form.address]
    // 从后往前处理，先动后面的组，不会打乱前面组已记下的 firstIndex
    for (let i = plans.length - 1; i >= 0; i--) {
      // 当前要处理的组
      const plan = plans[i]
      // 组内按原下标排序，保持组内相对顺序
      plan.items.sort((a, b) => a.index - b.index)
      // 先把这一组全部移除，避免重复插入
      next = next.filter((p) => baseName(p.txt ? p.txt.trim() : '未命名') !== plan.name)
      // 再整体插回最早出现的位置，实现同名聚拢并前移
      next.splice(plan.firstIndex, 0, ...plan.items.map((x) => x.poster))
    }
    // 写回响应式数组，界面立刻重排
    form.address = next
    // 告诉用户处理了多少个同名分组
    ElMessage.success(`已完成同名海报归类，共处理 ${plans.length} 个同名分组`)
  } catch (e) {
    // 兜底：结构异常只提示，不改动原数据
    ElMessage.error('归类操作失败')
  } finally {
    // 无论成败都要放开按钮
    grouping.value = false
  }
}

// ---------- 移动 / 复制 ----------
// otherJournals：可选的其它期刊（排除当前这本）
const otherJournals = ref([])
// moveVisible / targetJid / moving：移动弹窗状态
const moveVisible = ref(false)
const targetJid = ref('')
const moving = ref(false)
// moveIndex：要移动的海报下标
const moveIndex = ref(-1)
// copyVisible / targetJids / copying：复制弹窗状态（复制支持多选目标）
const copyVisible = ref(false)
const targetJids = ref([])
const copying = ref(false)
// copyIndex：要复制的海报下标
const copyIndex = ref(-1)

// loadOtherJournals：拉平台期刊列表做目标下拉；只拉一次，避免反复请求
async function loadOtherJournals() {
  // 已经有数据就不再请求
  if (otherJournals.value.length) return
  // 先确保全量期刊索引已加载（同时给重名查询复用）
  await ensureJournalIndex()
  // 排除当前正在编辑的这本，并带上海报数给下拉 label 用
  otherJournals.value = journalIndex.value
    .filter((j) => j.id !== Number(form.id))
    .map((j) => ({ id: j.id, name: j.name, poster_count: j.address.length }))
}

// openMove：点海报「移动」——选目标期刊后把这 1 张移过去
async function openMove(i) {
  // 记下要移动的是第几张
  moveIndex.value = i
  // 重置上次选的目标
  targetJid.value = ''
  // 拉目标下拉数据
  await loadOtherJournals()
  // 没有其它期刊就没必要开弹窗
  if (!otherJournals.value.length) {
    ElMessage.warning('没有其他期刊可供选择')
    return
  }
  // 打开移动弹窗
  moveVisible.value = true
}

// openCopy：点海报「复制」——可多选目标期刊
async function openCopy(i) {
  // 记下要复制的是第几张
  copyIndex.value = i
  // 重置上次选的目标
  targetJids.value = []
  // 拉目标下拉数据
  await loadOtherJournals()
  // 同上
  if (!otherJournals.value.length) {
    ElMessage.warning('没有其他期刊可供选择')
    return
  }
  // 打开复制弹窗
  copyVisible.value = true
}

// confirmMove：先静默保存一次保证服务端下标与页面一致，再调 posterMove
async function confirmMove() {
  // 必须选目标期刊
  if (!targetJid.value) {
    ElMessage.warning('请选择目标期刊')
    return
  }
  // 按钮 loading，防重复点
  moving.value = true
  try {
    // posterMove 按 idx 定位，所以必须先把页面顺序落库，否则可能移错海报
    const ok = await saveSilent()
    // 保存失败就中止移动
    if (!ok) {
      ElMessage.error('保存失败，未执行移动')
      return
    }
    // 后端接口：jid=源期刊、idx=海报下标、target_jid=目标期刊
    await request.post('/admin/journal/posterMove', { jid: form.id, idx: moveIndex.value, target_jid: targetJid.value })
    // 成功提示
    ElMessage.success('移动成功')
    // 本地同步删除，标题里的期刊数立即减少
    form.address.splice(moveIndex.value, 1)
    // 关闭弹窗
    moveVisible.value = false
  } catch (e) {
    // 拦截器已提示
  } finally {
    // 释放按钮
    moving.value = false
  }
}

// confirmCopy：同移动，但目标可以多个，后端一次只接一个目标所以循环调用
async function confirmCopy() {
  // 至少选一个目标
  if (!targetJids.value.length) {
    ElMessage.warning('请至少选择一个目标期刊')
    return
  }
  // 按钮 loading
  copying.value = true
  try {
    // 同样先落库，保证 idx 有效
    const ok = await saveSilent()
    // 保存失败就中止
    if (!ok) {
      ElMessage.error('保存失败，未执行复制')
      return
    }
    // 逐个目标复制
    for (const tid of targetJids.value) {
      // posterCopy 不改变源期刊，所以循环里 idx 始终不变
      await request.post('/admin/journal/posterCopy', { jid: form.id, idx: copyIndex.value, target_jid: tid })
    }
    // 成功提示
    ElMessage.success(`已成功复制到 ${targetJids.value.length} 个期刊`)
    // 关闭弹窗
    copyVisible.value = false
  } catch (e) {
    // 拦截器已提示
  } finally {
    // 释放按钮
    copying.value = false
  }
}

// ---------- 海报大图预览（全屏灯箱） ----------
// previewVisible / previewItem：灯箱开关与当前看图
const previewVisible = ref(false)
const previewItem = ref({ img: '', txt: '' })

// openPreview：点海报缩略图打开大图灯箱；用原图而不是缩略图，放大后能看清细节
function openPreview(p) {
  // 记录当前看的是哪张（txt 用于标题栏）
  previewItem.value = { img: p.img, txt: p.txt || '' }
  // 打开灯箱
  previewVisible.value = true
}

// closePreview：关闭灯箱（×、点遮罩、ESC 都走这里，统一收口）
function closePreview() {
  // 关掉灯箱
  previewVisible.value = false
}

// onViewerKey：灯箱打开时监听键盘，按 ESC 关闭
function onViewerKey(e) {
  // 只处理 Esc 一个键
  if (e.key === 'Escape') closePreview()
}

// 灯箱开关时锁/放 body 滚动：解决「放大后滚轮还会滚动背后页面」的问题
watch(previewVisible, (v) => {
  // 打开：锁住页面滚动，并挂上 ESC 监听
  if (v) {
    // overflow:hidden 后背后的编辑页不再跟随滚轮滚动
    document.body.style.overflow = 'hidden'
    // 绑定键盘监听
    window.addEventListener('keydown', onViewerKey)
    return
  }
  // 关闭：恢复滚动，解绑键盘监听
  document.body.style.overflow = ''
  // 解绑键盘监听
  window.removeEventListener('keydown', onViewerKey)
})

// ---------- 提交 ----------
// buildUsp：把 {name, address:[{img,txt}]} 展开成 PHP 能识别的 address[0][img]=... 形式
function buildUsp(obj) {
  // 用 URLSearchParams 保证 axios 不把它当普通对象再转一次
  const usp = new URLSearchParams()
  // append：递归展开对象/数组，prefix 是当前层的键前缀
  const append = (o, prefix) => {
    // 逐个键值对处理
    for (const [k, v] of Object.entries(o)) {
      // 拼出这一层完整的键名
      const key = prefix ? `${prefix}[${k}]` : k
      // 数组：每个元素单独一项
      if (Array.isArray(v)) {
        // 遍历下标，PHP 端按下标还原海报顺序
        v.forEach((item, idx) => {
          // 对象元素继续递归成 key[idx][子键]
          if (item && typeof item === 'object') append(item, `${key}[${idx}]`)
          // 标量直接写 key[idx]=值
          else usp.append(`${key}[${idx}]`, item == null ? '' : item)
        })
      } else if (v && typeof v === 'object') {
        // 普通对象继续往下展开
        append(v, key)
      } else {
        // 标量：null/undefined 统一成空串，别拼出 "null"
        usp.append(key, v == null ? '' : v)
      }
    }
  }
  // 从根层开始展开
  append(obj, '')
  // 返回表单体，直接交给 axios
  return usp
}

// buildPayload：整理接口字段（描述在库里叫 desc1，入参叫 desc）
function buildPayload() {
  // 只取接口需要的字段，避免把内部状态带上
  return {
    name: form.name,
    cate_id: form.cate_id || [],
    desc: form.desc,
    pic: form.pic,
    ord: form.ord,
    is_recommend: form.is_recommend,
    status: form.status,
    seo_title: form.seo_title,
    seo_desc: form.seo_desc,
    seo_keywords: form.seo_keywords,
    address: form.address
  }
}

// saveSilent：静默保存，给移动/复制用；成功返回 true
async function saveSilent() {
  // 新增还没 id，服务端没有可定位的海报，直接失败
  if (!isEdit.value) return false
  try {
    // 编辑必须带 id
    const data = buildPayload()
    // 补上 id，后端按 id 更新
    data.id = form.id
    // 直接提交，成功即 true
    await request.post('/admin/journal/edit', buildUsp(data))
    // 保存成功
    return true
  } catch (e) {
    // 失败交给调用方提示
    return false
  }
}

// save：点「确定」——校验后按新增/编辑提交，成功后回列表页
async function save() {
  // 校验失败直接返回，不提交
  try {
    await formRef.value?.validate()
  } catch (e) {
    return
  }
  // 保存中，防重复提交
  saving.value = true
  try {
    // 组装字段
    const data = buildPayload()
    // 编辑补 id
    if (isEdit.value) data.id = form.id
    // 提交到对应接口
    await request.post(isEdit.value ? '/admin/journal/edit' : '/admin/journal/add', buildUsp(data))
    // 成功提示
    ElMessage.success(isEdit.value ? '编辑成功' : '添加成功')
    // 旧站是关掉当前标签页，这里用回列表页达到同样效果
    router.push('/journal/index')
  } catch (e) {
    // 拦截器已提示
  } finally {
    // 释放按钮
    saving.value = false
  }
}

// 路由 query.id 变化时重新加载，避免同一个页面里切换期刊后仍是旧数据
watch(() => route.query.id, () => { load() })

// 组件卸载时兜底清理：恢复正常滚动（灯箱开着就离页时，body 会被永久锁住）
onUnmounted(() => {
  // 只在锁着的时候恢复，避免影响其他页面
  document.body.style.overflow = ''
  // 解绑可能在的键盘监听
  window.removeEventListener('keydown', onViewerKey)
})

// 进入页面就加载
onMounted(load)
</script>

<style scoped>
.card-header { font-size: 16px; font-weight: 600; }

.cover-box { position: relative; width: 280px; height: 380px; border: 1px solid #dcdfe6; border-radius: 4px; overflow: hidden; }
.cover-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
.cover-update { position: absolute; left: 0; right: 0; bottom: 0; height: 32px; line-height: 32px;
  text-align: center; color: #fff; background: rgba(0, 0, 0, .5); cursor: pointer; }
/* 更新封面的 el-upload 容器：铺在封面底部，点击即弹本地文件选择 */
.cover-update-upload { position: absolute; left: 0; right: 0; bottom: 0; z-index: 2; }
.cover-del { position: absolute; right: 6px; top: 6px; color: #fff; background: rgba(0, 0, 0, .5);
  border-radius: 50%; padding: 4px; cursor: pointer; }

.add-tile { width: 280px; height: 380px; border: 1px dashed #dcdfe6; border-radius: 4px;
  display: flex; align-items: center; justify-content: center; color: #909399; font-size: 30px; cursor: pointer; }
.add-tile:hover { border-color: #409eff; color: #409eff; }

.poster-wrap { display: flex; flex-wrap: wrap; gap: 16px; }
.poster { position: relative; width: 280px; }
.poster > img { width: 280px; height: 380px; object-fit: cover; border: 1px solid #dcdfe6;
  border-radius: 4px; display: block; cursor: zoom-in; }
.poster-del { position: absolute; right: 6px; top: 6px; color: #fff; background: rgba(0, 0, 0, .5);
  border-radius: 50%; padding: 4px; cursor: pointer; }
.poster :deep(.el-input) { margin-top: 8px; }
/* 标题重复：输入框边框由蓝变红（优先级高于 Element 的 hover/focus 蓝色） */
.poster :deep(.is-dup .el-input__wrapper) { box-shadow: 0 0 0 1px #f56c6c inset; }
/* 重名提示文字 */
.dup-tip { margin-top: 4px; color: #f56c6c; font-size: 12px; line-height: 1.4; }
/* 重名警示图标：输入框右侧，点开看重名位置 */
.dup-icon { color: #f56c6c; cursor: pointer; font-size: 15px; }
.dup-icon:hover { color: #c45656; }
/* 重名详情弹窗 */
.dup-head { margin-bottom: 10px; color: #303133; font-size: 13px; }
.dup-list { list-style: none; padding: 0; margin: 0; max-height: 320px; overflow: auto; }
.dup-list li { display: flex; align-items: center; gap: 10px; padding: 6px 8px; border-radius: 4px; font-size: 13px; }
.dup-list li:nth-child(odd) { background: #fafafa; }
.dup-journal { flex: 1; color: #303133; }
.dup-idx { color: #909399; }
.poster-ops { margin-top: 8px; display: flex; gap: 6px; }

/* 图片放大灯箱：全屏遮罩 + 居中大图 */
.img-viewer { position: fixed; inset: 0; z-index: 3000; background: rgba(0, 0, 0, .72);
  display: flex; align-items: center; justify-content: center; }
.img-viewer-head { position: absolute; top: 0; left: 0; right: 0; z-index: 1;
  display: flex; align-items: center; justify-content: space-between; gap: 16px;
  padding: 12px 18px; color: #fff; font-size: 14px; }
.img-viewer-title { max-width: 80vw; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.img-viewer-close { font-size: 26px; line-height: 1; cursor: pointer; opacity: .85; }
.img-viewer-close:hover { opacity: 1; }
.img-viewer-img { max-width: 92vw; max-height: 84vh; object-fit: contain; display: block;
  box-shadow: 0 8px 32px rgba(0, 0, 0, .5); }
</style>
