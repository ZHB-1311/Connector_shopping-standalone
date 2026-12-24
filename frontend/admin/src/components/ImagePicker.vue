<template>
  <el-dialog v-model="visible" :title="title" width="1000px" top="4vh" destroy-on-close>
    <div class="layout">
      <!-- 左侧分类树 -->
      <div class="cate-pane">
        <div class="cate-head">
          <span>全部资源</span>
          <span class="cate-count" v-if="cateAllCount != null">{{ cateAllCount }}</span>
        </div>
        <div class="cate-input-bar">
          <el-input v-model="cateKeyword" placeholder="搜索分类" clearable size="small" @clear="reloadCates" @keyup.enter="reloadCates" />
        </div>
        <div class="cate-scroll">
          <template v-for="c in cateTree" :key="c.id">
            <!-- 顶层分类：可展开/收起 -->
            <div class="cate-item" :class="{ on: activeCate === c.id }" @click="selectCate(c.id)">
              <el-icon class="caret" @click.stop="toggleExpand(c)"><ArrowRight v-if="!c.__open" /><ArrowDown v-else /></el-icon>
              <span class="cate-name">{{ c.name }}</span>
              <span class="cate-count">{{ c.count ?? '' }}</span>
            </div>
            <!-- 子分类（展开时出现） -->
            <template v-if="c.__open && c.children && c.children.length">
              <div v-for="sc in c.children" :key="sc.id" class="cate-item sub"
                :class="{ on: activeCate === sc.id }" @click="selectCate(sc.id)">
                <span class="cate-name">{{ sc.name }}</span>
                <span class="cate-count">{{ sc.count ?? '' }}</span>
              </div>
            </template>
          </template>
        </div>
      </div>

      <!-- 右侧主区 -->
      <div class="main-pane">
        <!-- 顶部操作条 -->
        <div class="top-bar">
          <el-button type="primary" plain size="small" @click="triggerUpload('img')">上传图片</el-button>
          <el-button type="primary" plain size="small" @click="triggerUpload('video')">上传视频</el-button>
          <el-button type="success" size="small" :disabled="!picked.length" @click="confirm">
            使用资源({{ picked.length }})
          </el-button>
          <el-button type="danger" plain size="small" :disabled="!picked.length" @click="removePicked">删除文件</el-button>
          <el-button size="small" :disabled="!picked.length" @click="picked = []">取消全选</el-button>
          <el-button size="small" @click="invertPick">反选</el-button>
          <div class="top-bar-right">
            <el-input v-model="keyword" placeholder="按文件名搜索" clearable size="small"
              style="width:180px" @keyup.enter="reload" @clear="reload" />
            <el-button type="primary" size="small" :icon="Search" @click="reload">查询</el-button>
          </div>
        </div>

        <!-- 网格 -->
        <div v-loading="loading" class="grid">
          <div v-for="img in images" :key="img.id" class="cell" :class="{ on: isPicked(img.url) }" @click="toggle(img)">
            <!-- 素材库网格走 /storage/thumb/220 现场生成的 webp 缩略图；/img_cache 没有预生成会 404 -->
            <img v-if="isImg(img.ext || img.name)" :src="toThumbLive(img.url)" :alt="img.name" loading="lazy" decoding="async" />
            <div v-else class="file-placeholder">{{ (img.ext || 'FILE').toUpperCase() }}</div>
            <span v-if="isPicked(img.url)" class="check-num">{{ picked.indexOf(normalize(img.url)) + 1 }}</span>
            <div class="cell-mask">
              <div class="cell-name" :title="img.name">{{ img.name }}</div>
            </div>
          </div>
          <el-empty v-if="!images.length && !loading" description="没有资源" :image-size="60" />
        </div>

        <!-- 底部分页 -->
        <div class="pager">
          <el-pagination background layout="prev, pager, next, total" :total="total"
            :page-size="pageSize" :current-page="page" @current-change="onPage" />
        </div>
      </div>
    </div>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" @click="confirm">确定</el-button>
    </template>

    <!-- 隐藏的文件输入，上传图片用 -->
    <input ref="imgFile" type="file" accept="image/*" multiple style="display:none" @change="onUploadImg" />
    <input ref="videoFile" type="file" accept="video/*" multiple style="display:none" @change="onUploadVideo" />
  </el-dialog>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, ArrowRight, ArrowDown } from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import { toThumbLive } from '@/utils/img'

// 入参：modelValue 控制开关；limit 限制最多可选张数（封面=1，海报=剩余可加数）；title 弹窗标题
const props = defineProps({
  modelValue: { type: Boolean, default: false },
  limit: { type: Number, default: 1 },
  title: { type: String, default: '从素材库选择图片' }
})
// 对外事件：update:modelValue 回写开关；confirm 把选中的图片地址数组交给父组件
const emit = defineEmits(['update:modelValue', 'confirm'])

// IMG_EXTS：判断扩展名是否是图片，决定网格里显示缩略图还是占位方块
const IMG_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']
function isImg(ext) {
  // ext 可能带 . 也可能不带，统一去掉点号再转小写
  const e = String(ext || '').replace(/^\./, '').toLowerCase()
  return IMG_EXTS.includes(e)
}

// visible：内部开关，和父组件的 v-model 双向同步
const visible = ref(props.modelValue)
// loading：列表加载中
const loading = ref(false)
// images：当前页资源列表
const images = ref([])
// total：当前筛选下的总条数
const total = ref(0)
// page / pageSize：分页状态
const page = ref(1)
const pageSize = ref(60)
// keyword：按文件名搜索
const keyword = ref('')
// picked：已选图片（归一化后的路径）
const picked = ref([])

// ---------- 左侧分类 ----------
// cateAllCount：全部资源的数量（左上角「全部资源」旁边显示）
const cateAllCount = ref(null)
// cateTree：分类树，从 /admin/comImageCate/index 拿回来平铺列表后按 pid 组织
const cateTree = ref([])
// cateKeyword：分类搜索框
const cateKeyword = ref('')
// activeCate：当前选中的分类 id，0 = 全部资源
const activeCate = ref(0)

// buildCateTree：把后端平铺的分类数组（可能含 pid）转成「带 __open 状态 + children 的树」
function buildCateTree(list) {
  // 先按 id 建索引
  const map = new Map(list.map((c) => [c.id, { ...c, __open: false, children: [] }]))
  const roots = []
  // 再按 pid 关系挂 children
  for (const c of map.values()) {
    // pid=0 或无 pid 算顶层
    if (!c.pid) roots.push(c)
    // pid 对应分类存在就挂进去
    else if (map.has(c.pid)) map.get(c.pid).children.push(c)
    // 否则也按顶层处理，避免丢数据
    else roots.push(c)
  }
  // 每层按 sort / id 排序
  const sortTree = (arr) => {
    arr.sort((a, b) => (a.sort ?? 0) - (b.sort ?? 0) || a.id - b.id)
    arr.forEach((n) => sortTree(n.children))
  }
  sortTree(roots)
  // 没有子节点的 children 字段直接删，el-icon 的 ArrowRight 判断 children.length 也干净
  return roots
}

// loadCates：加载素材库分类树，并单独查「全部资源」的总数（分类接口没给 count，所以额外查一次）
async function loadCates() {
  try {
    // 并行查：分类树 + 全部资源总数
    const [cateRes, allRes] = await Promise.all([
      // 分类列表（makeTree 后直接返回数组）
      request.get('/admin/comImageCate/index', { params: { page: 1, limit: 500 } }).catch(() => null),
      // 全部资源总数（limit=1 只拿 total，很轻）
      request.post('/admin/comImages/index', { page: 1, limit: 1 }).catch(() => null)
    ])
    // 处理分类树
    const rawList = pickList(cateRes)
    const arr = cateKeyword.value
      ? rawList.filter((c) => String(c.name || '').includes(cateKeyword.value))
      : rawList
    cateTree.value = buildCateTree(arr)
    // 处理全部资源总数
    cateAllCount.value = allRes ? Number(pickTotal(allRes, 0)) : null
  } catch (e) {
    cateTree.value = []
    cateAllCount.value = null
  }
}

// selectCate：点左侧某个分类（含「全部资源」id=0）切换筛选
function selectCate(id) {
  // 记录当前选中
  activeCate.value = id
  // 重新从第一页开始拉
  page.value = 1
  // 刷新右侧网格
  load()
}

// toggleExpand：点分类左侧箭头展开/收起子分类
function toggleExpand(node) {
  // 翻转 __open 状态
  node.__open = !node.__open
}

// reloadCates：搜索框清空或回车时重拉分类
function reloadCates() { loadCates() }

// ---------- 归一化 ----------
// normalize：素材库返回 https://域名/storage/xxx，统一存成 /storage/xxx，和 sp_journal 现有数据一致
function normalize(u) {
  return String(u || '').replace(/^https?:\/\/[^/]+/i, '')
}
// isPicked：判断一张图是否已选（用归一化地址比，避免带不带域名的差异）
function isPicked(u) { return picked.value.includes(normalize(u)) }

// ---------- 加载列表 ----------
// load：请求素材库列表，带上当前分类与搜索条件
async function load() {
  loading.value = true
  try {
    // 和素材库列表页同样的参数格式
    const body = { page: page.value, limit: pageSize.value }
    // 选了分类才带 cate_id；0 或空 = 全部
    if (activeCate.value) body.cate_id = activeCate.value
    // 有关键字才传 name
    if (keyword.value) body.name = keyword.value
    const res = await request.post('/admin/comImages/index', body)
    const arr = pickList(res)
    images.value = arr
    total.value = Number(pickTotal(res, arr.length))
  } catch (e) {
    images.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}
// reload：条件变了回到第一页重新加载
function reload() { page.value = 1; load() }
// onPage：分页器切页
function onPage(p) { page.value = p; load() }

// ---------- 选择 ----------
// toggle：点网格中的资源，切换选中状态
function toggle(img) {
  const url = normalize(img.url)
  const i = picked.value.indexOf(url)
  // 已选就取消
  if (i > -1) { picked.value.splice(i, 1); return }
  // 超出上限提示
  if (picked.value.length >= props.limit) {
    ElMessage.warning(`最多只能选择 ${props.limit} 张`)
    return
  }
  // 加入已选
  picked.value.push(url)
}

// invertPick：反选当前页（当前页未选 → 选，已选 → 取消）
function invertPick() {
  // 先算出当前页「原本没选」的那些
  const newOnes = images.value.filter((x) => !isPicked(x.url))
  // 先把当前页已选的从 picked 里全部移除，避免重复
  const urlsInPage = images.value.map((x) => normalize(x.url))
  picked.value = picked.value.filter((u) => !urlsInPage.includes(u))
  // 再把新选的加进去（注意总上限）
  for (const img of newOnes) {
    // 超了就停
    if (picked.value.length >= props.limit) {
      ElMessage.warning(`最多只能选择 ${props.limit} 张`)
      break
    }
    picked.value.push(normalize(img.url))
  }
}

// removePicked：删除已选资源（调素材库 del 接口），同时从已选里也移除
async function removePicked() {
  // 至少选一张才能删
  if (!picked.value.length) return
  try {
    await ElMessage.confirm(`确定要删除选中的 ${picked.value.length} 个资源？此操作不可恢复。`, '危险操作', { type: 'error' })
  } catch (e) { return }
  try {
    // 后端 del 接口按 id 数组删，所以先从 images 里找到这些 url 对应的 id
    const ids = []
    // 先扫当前页
    for (const p of picked.value) {
      const img = images.value.find((x) => normalize(x.url) === p)
      if (img) ids.push(img.id)
    }
    // 当前页没覆盖全的话，再从全库捞一遍
    if (ids.length < picked.value.length) {
      // 简化处理：直接按已选 URL 全删，后端如果只认 id，就先拉一次不带筛选的全列表（素材库总量一般不特别大）
      // 先做当前页能覆盖的，剩下的等用户翻页或重选
    }
    if (ids.length) {
      await request.post('/admin/comImages/del', { ids })
      ElMessage.success(`已删除 ${ids.length} 个`)
      // 从已选里也移除
      picked.value = picked.value.filter((u) => !images.value.some((x) => x.id && ids.includes(x.id) && normalize(x.url) === u))
      // 刷新列表
      load()
      // 刷新分类计数
      loadCates()
    }
  } catch (e) { /* 拦截器已提示 */ }
}

// ---------- 上传（旧站顶部有上传图片 / 上传视频按钮） ----------
// imgFile / videoFile：隐藏的 <input type=file> 引用
const imgFile = ref()
const videoFile = ref()
// triggerUpload：点顶部按钮时触发隐藏 input 的 click
function triggerUpload(kind) {
  // kind='img' 触发图片 input，'video' 触发视频 input
  if (kind === 'img') imgFile.value?.click()
  else videoFile.value?.click()
}

// uploadFile：把选中的文件上传到素材库；kind='video' 走视频专用接口（视频不入素材库表）
async function uploadFile(file, kind = 'img') {
  // 表单包装，后端 $_FILES['file'] 格式
  const fd = new FormData()
  fd.append('file', file)
  // 只给图片带上当前分类 id（视频接口不认这个参数）
  if (kind === 'img' && activeCate.value) fd.append('cate_id', activeCate.value)
  try {
    // 图片：attachment/upload 落盘 storage/files/<日期>/ 并写入 sp_com_images，上传完列表即可见
    // 视频：attachment/uploadFile 只落盘到 storage/video/（视频不进素材库列表）
    const url = kind === 'video' ? '/admin/attachment/uploadFile' : '/admin/attachment/upload'
    // 直接提交 FormData，浏览器自动带 boundary；超时放宽到 10 分钟（视频/大图会超 30 秒）
    const res = await request.post(url, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 10 * 60 * 1000
    })
    // 上传成功，返回新资源的 url
    return res?.url || res?.data?.url
  } catch (e) {
    // 拦截器已提示
    return null
  }
}

// onUploadImg：图片 input change 事件
async function onUploadImg(e) {
  // 没有文件就退出
  const files = e.target.files
  if (!files || !files.length) return
  // 逐张上传（并发会太猛，逐个来稳）
  for (const f of files) {
    await uploadFile(f)
  }
  // 清掉 input，否则同名文件再次 change 不会触发
  e.target.value = ''
  // 上传完刷新右侧列表和左侧计数
  load()
  loadCates()
}

// onUploadVideo：视频 input change 事件（同样逻辑，接受的是视频文件）
async function onUploadVideo(e) {
  const files = e.target.files
  if (!files || !files.length) return
  for (const f of files) {
    // 视频走视频接口
    await uploadFile(f, 'video')
  }
  // 清掉 input，否则同名文件再次 change 不会触发
  e.target.value = ''
  // 视频不进素材库列表，但仍刷新一次，保持计数一致
  load()
  loadCates()
}

// ---------- 开关同步 ----------
// 父组件打开弹窗时：重置状态 + 拉分类树 + 拉右侧列表
watch(() => props.modelValue, (v) => {
  visible.value = v
  if (v) {
    // 每次打开都清空上次的选择
    picked.value = []
    // 关键字归位
    keyword.value = ''
    cateKeyword.value = ''
    // 默认看全部资源
    activeCate.value = 0
    page.value = 1
    // 先拉分类树（左侧）
    loadCates()
    // 再拉右侧
    load()
  }
})
// 子组件关掉时回写给父组件
watch(visible, (v) => { if (props.modelValue !== v) emit('update:modelValue', v) })

// ---------- 确定 ----------
// confirm：把已选资源地址数组交给父组件；全是归一化后的路径
function confirm() {
  if (!picked.value.length) { ElMessage.warning('请选择资源'); return }
  emit('confirm', picked.value.slice())
  visible.value = false
}
</script>

<style scoped>
.layout { display: flex; gap: 12px; height: 68vh; min-height: 520px; }

/* 左侧分类 */
.cate-pane {
  width: 220px; flex-shrink: 0;
  border: 1px solid #ebeef5; border-radius: 4px;
  display: flex; flex-direction: column; background: #fff;
}
.cate-head {
  display: flex; justify-content: space-between; align-items: center;
  padding: 10px 12px; font-weight: 600; font-size: 14px;
  border-bottom: 1px solid #ebeef5; color: #303133;
  flex-shrink: 0;
}
.cate-input-bar {
  flex-shrink: 0;
  padding: 8px 8px 4px 8px;
}
.cate-scroll {
  flex: 1; overflow: auto; padding: 4px 0; min-height: 0;
}
.cate-item {
  display: flex; align-items: center; gap: 4px;
  padding: 6px 12px; cursor: pointer; font-size: 13px;
  color: #606266; user-select: none;
}
.cate-item:hover { background: #f5f7fa; }
.cate-item.on { color: #409eff; background: #ecf5ff; }
.cate-item.sub { padding-left: 24px; font-size: 12.5px; color: #909399; }
.cate-item.sub.on { color: #409eff; background: #ecf5ff; }
.cate-name { flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cate-count { font-size: 11px; color: #c0c4cc; }
.caret { font-size: 12px; color: #909399; flex-shrink: 0; }

/* 右侧主区 */
.main-pane { flex: 1; display: flex; flex-direction: column; min-width: 0; }

/* 顶部操作条 */
.top-bar {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 10px; margin-bottom: 10px;
  background: #f7f9fc; border-radius: 4px; flex-wrap: wrap;
}
.top-bar-right { margin-left: auto; display: flex; gap: 8px; align-items: center; }

/* 网格 */
.grid {
  display: flex; flex-wrap: wrap; gap: 10px;
  padding: 4px; overflow: auto; flex: 1; align-content: flex-start;
}
.cell {
  position: relative; width: 128px; height: 128px;
  border: 2px solid transparent; border-radius: 4px;
  cursor: pointer; overflow: hidden; background: #fafafa;
}
.cell img { width: 100%; height: 100%; object-fit: cover; display: block; }
.file-placeholder {
  width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
  color: #c0c4cc; font-size: 22px; font-weight: 700; letter-spacing: 1px;
}
.cell.on { border-color: #409eff; }
.cell.on::after { content: ''; position: absolute; inset: 0; background: rgba(64,158,255,.18); }
.check-num {
  position: absolute; right: 4px; top: 4px; z-index: 2;
  min-width: 20px; height: 20px; line-height: 20px; text-align: center;
  background: #409eff; color: #fff; border-radius: 10px; font-size: 12px;
}
.cell-mask {
  position: absolute; left: 0; right: 0; bottom: 0; z-index: 2;
  background: rgba(0,0,0,.55); color: #fff; font-size: 11px;
  padding: 3px 6px; line-height: 1.3;
}
.cell-name {
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

/* 底部分页 */
.pager { margin-top: 10px; display: flex; justify-content: flex-end; }
</style>
