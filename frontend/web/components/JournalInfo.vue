<template>
  <div class="jouinfo">
    <div class="container">
      <!-- 面包屑 -->
      <div class="jou-top">
        <template v-for="(c, i) in crumbs" :key="i">
          <span v-if="i > 0"> &gt; </span>
          <NuxtLink v-if="c.to && i < crumbs.length - 1" :to="c.to">{{ c.label }}</NuxtLink>
          <template v-else>{{ c.label }}</template>
        </template>
      </div>
      <div class="clear"></div>

      <!-- 期刊分类筛选 -->
      <nav class="journal-filter-nav" aria-label="期刊分类筛选">
        <h2 class="journal-title__text">期刊分类</h2>
        <div class="clear"></div>
        <div class="journal-filter-container">
          <ul class="journal-filter-list">
            <li class="journal-filter-item">
              <NuxtLink to="/journal" class="journal-filter-link" title="全部期刊">全部({{ zs }})</NuxtLink>
            </li>
            <li v-for="c in clist" :key="c.id" class="journal-filter-item">
              <NuxtLink :to="`/journal?cid=${c.id}`" class="journal-filter-link" :title="`${c.name}(${c.count})`">{{ c.name }} ({{ c.count }}) </NuxtLink>
            </li>
          </ul>
        </div>
      </nav>

      <template v-if="address.length">
        <!-- 图例 + 排序 -->
        <div class="sel-tit">
          <div class="tbbx">
            <span class="tv0">黑色：正常店铺</span> |
            <span class="tv1">绿色：即无店铺也无产品</span> |
            <span class="tv2">红色：无产品</span> |
            <span class="tv3">蓝色：无店铺</span>
          </div>
          <button class="sort-btn" type="button" @click="emit('sort')">
            <span>按时间排序 <i class="layui-icon icon-asc" :class="ord === 'old' ? 'layui-icon-up' : 'layui-icon-down'"></i> </span>
          </button>
        </div>
        <div class="title-desc"> {{ info?.desc1 }}</div>

        <!-- 左：公司名录 -->
        <div class="j_cate">
          <div class="j_cate_li">
            <a href="javascript:;"> <div class="title" :title="`${info?.name}(${address.length})`"> {{ info?.name }} ({{ address.length }}) </div> </a>
            <div class="search-b">
              <input v-model="cname" placeholder="输入公司名称查找" maxlength="50" class="inp" type="text" @keyup.enter="doSearch" />
              <span class="ant-input-suffix" @click="doSearch"> <i class="layui-icon">&#xe615;</i> </span>
            </div>
            <ul class="plist">
              <li v-for="(img, key) in filteredAddress" :key="key" style="text-indent: 0" :title="img.txt || img.img">
                <a
                  href="javascript:;"
                  :data-index="indexOf(img)"
                  :data-herf="img.img"
                  :class="stateClass(img)"
                  @click="openLightbox(indexOf(img))"
                  v-html="hl(img.txt || img.img)"
                ></a>
              </li>
            </ul>
          </div>
        </div>
        <div class="no-results" v-show="!filteredAddress.length">
          <i class="layui-icon layui-icon-face-cry" style="font-size: 48.5px; margin-bottom: 10px;"></i>
          <p>未找到相关公司</p>
        </div>

        <!-- 右：海报列表 -->
        <div class="jou-list" v-show="filteredAddress.length">
          <ul class="image-list">
            <li v-for="(l, key) in pagedAddress" :key="key">
              <div class="img-container img">
                <div class="loading-spinner"></div>
                <a :data-index="indexOf(l)" href="javascript:;" :data-herf="l.img" @click="openLightbox(indexOf(l))">
                  <img :src="l.oimg" :alt="l.txt" loading="lazy" />
                </a>
                <NuxtLink v-if="l.seller_id" target="_blank" class="store-a" :to="`/store/${l.seller_id}`">店铺</NuxtLink>
              </div>
              <div class="name">
                <!-- 公司名点一下就复制纯文本；进店铺仍走图片上的「店铺」按钮 -->
                <a href="javascript:;" class="copy-name" :class="stateClass(l)" :title="`点击复制：${l.txt}`" @click="copyText(l.txt)" v-html="hl(l.txt)"></a>
              </div>
            </li>
          </ul>

          <div class="pagination1" v-if="lastPage > 1">
            <a href="javascript:;" :class="{ disabled: page <= 1 }" @click="go(1)">首页</a>
            <a href="javascript:;" :class="{ disabled: page <= 1 }" @click="go(page - 1)">上一页</a>
            <a v-for="p in pageList" :key="p" href="javascript:;" :class="{ active: p === page }" @click="go(p)">{{ p }}</a>
            <a href="javascript:;" :class="{ disabled: page >= lastPage }" @click="go(page + 1)">下一页</a>
            <a href="javascript:;" :class="{ disabled: page >= lastPage }" @click="go(lastPage)">尾页</a>
          </div>
        </div>
      </template>
      <div v-else class="no-jres">
        <div class="no-box">
          <span>该期刊为空，请查看其它期刊</span>
        </div>
      </div>
      <div class="clear"></div>
    </div>

    <!-- 大图查看：复刻旧站 viewer（模糊背景 / 关闭按钮 / 缩放·1:1·旋转工具条 / 左右翻页） -->
    <div v-if="lightboxIdx >= 0" class="viewer-container" @click="lightboxIdx = -1" @wheel.prevent="lbWheel">
      <div class="viewer-canvas" @click="lightboxIdx = -1">
        <img
          ref="lbImgEl"
          :src="lbImg"
          alt=""
          class="viewer-move"
          :style="lbImgStyle"
          draggable="false"
          @click.stop
          @pointerdown.prevent="onDragStart"
        />
      </div>
      <!-- 底部整块阻止冒泡：在标题上拖选文字、松手时不会触发容器的关闭 -->
      <div class="viewer-footer" @click.stop>
        <!-- 右下角标题也点一下复制；复制的是 lbTitle，不含后面的 ( 3 / 36 ) -->
        <div class="viewer-title copy-name" :title="`点击复制：${lbTitle}`" @click.stop="copyText(lbTitle)">{{ lbTitle }} ( {{ lightboxIdx + 1 }} / {{ address.length }} )</div>
        <ul class="viewer-toolbar">
          <li class="viewer-prev" data-action="prev" title="上一张" @click.stop="lbGo(-1)">
            <svg viewBox="0 0 30 30"><path d="M20,3L8,15l12,12" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
          <li class="viewer-next" data-action="next" title="下一张" @click.stop="lbGo(1)">
            <svg viewBox="0 0 30 30"><path d="M10,27,22,15,10,3" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
          <li class="viewer-zoom-in" data-action="zoom-in" title="放大" @click.stop="lbZoom(1.1)">
            <svg viewBox="0 0 50 50"><path d="M24,33h0a9,9,0,0,1-9-9h0a9,9,0,0,1,9-9h0a9,9,0,0,1,9,9h0A9,9,0,0,1,24,33Zm5.92-2.08L34,35M21,24h6m-3-3v6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
          <li class="viewer-zoom-out" data-action="zoom-out" title="缩小" @click.stop="lbZoom(1 / 1.1)">
            <svg viewBox="0 0 50 50"><path d="M24,33h0a9,9,0,0,1-9-9h0a9,9,0,0,1,9-9h0a9,9,0,0,1,9,9h0A9,9,0,0,1,24,33Zm-3-9h6m7,11-4.08-4.08" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
          <li class="viewer-one-to-one" data-action="one-to-one" title="原始尺寸" @click.stop="lbOneToOne">
            <svg viewBox="0 0 50 50"><path d="M15,20V16a1,1,0,0,1,1-1h4m14,5V16a1,1,0,0,0-1-1H29M15,29v4a1,1,0,0,0,1,1h4m9,0h4a1,1,0,0,0,1-1V29" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /><rect x="21" y="21" width="7" height="7" rx="1" fill="currentColor" /></svg>
          </li>
          <li class="viewer-rotate-left" data-action="rotate-left" title="左旋转" @click.stop="lbRotate(-90)">
            <svg viewBox="0 0 50 50"><path d="M16.05,21.79a6.79,6.79,0,0,1,.85-2A9.06,9.06,0,0,1,24.83,15h0A9.34,9.34,0,0,1,34,24.5h0A9.34,9.34,0,0,1,24.83,34h0a9.15,9.15,0,0,1-8.72-6.52M15,18v4.42h4.28" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
          <li class="viewer-rotate-right" data-action="rotate-right" title="右旋转" @click.stop="lbRotate(90)">
            <svg viewBox="0 0 50 50"><path d="M32.89,27.48A9.15,9.15,0,0,1,24.17,34h0A9.34,9.34,0,0,1,15,24.5h0A9.34,9.34,0,0,1,24.17,15h0a9.06,9.06,0,0,1,7.93,4.75,6.79,6.79,0,0,1,.85,2m-3.23.67H34V18" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" /></svg>
          </li>
        </ul>
      </div>
      <div class="viewer-button viewer-close" data-action="mix" title="关闭" @click.stop="lightboxIdx = -1"></div>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  info: any
  crumbs: Array<{ label: string; to?: string }>
  ord: string
  clist: any[]
  zs: number
}>()
const emit = defineEmits<{ (e: 'sort'): void }>()

const address = computed<any[]>(() => props.info?.address || [])
const cname = ref('')
const appliedKw = ref('')
const page = ref(1)
const perPage = 40
const lightboxIdx = ref(-1)

const filteredAddress = computed<any[]>(() => {
  const k = appliedKw.value.trim().toLowerCase()
  if (!k) return address.value
  return address.value.filter((it) => String(it.txt || '').toLowerCase().includes(k))
})
const lastPage = computed(() => Math.max(1, Math.ceil(filteredAddress.value.length / perPage)))
const pagedAddress = computed<any[]>(() => {
  const start = (page.value - 1) * perPage
  return filteredAddress.value.slice(start, start + perPage)
})
const pageList = computed<number[]>(() => {
  const last = lastPage.value
  const cur = page.value
  let start = Math.max(1, cur - 4)
  const end = Math.min(last, start + 8)
  start = Math.max(1, end - 8)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

const lbImg = computed(() => String(address.value[lightboxIdx.value]?.img || ''))
const lbTitle = computed(() => {
  const it: any = address.value[lightboxIdx.value] || {}
  return [it.cate_name, it.txt || it.img].filter(Boolean).join('-')
})

/* 缩放 / 旋转 / 拖动（同旧站 viewer 能力） */
const lbImgEl = ref<HTMLImageElement | null>(null)
const lbScale = ref(1)
const lbAngle = ref(0)
const lbOffset = ref({ x: 0, y: 0 })
const lbImgStyle = computed(() => ({
  transform: `translate(${lbOffset.value.x}px, ${lbOffset.value.y}px) rotate(${lbAngle.value}deg) scale(${lbScale.value})`
}))
function lbTransformReset() {
  lbScale.value = 1
  lbAngle.value = 0
  lbOffset.value = { x: 0, y: 0 }
}
function lbZoom(factor: number) {
  lbScale.value = Math.min(5, Math.max(0.1, lbScale.value * factor))
}
/* 滚轮缩放（旧站 viewer 的 wheel 行为） */
function lbWheel(e: WheelEvent) {
  if (lightboxIdx.value < 0) return
  lbZoom(e.deltaY > 0 ? 1 / 1.1 : 1.1)
}
/* 原始尺寸：先按图片自身像素显示（1:1），再点一次回到适应窗口（旧站 viewer 的 one-to-one 是切换） */
function lbOneToOne() {
  const el = lbImgEl.value
  if (!el || !el.naturalWidth || !el.clientWidth) {
    lbScale.value = 1
    return
  }
  // clientWidth 不受 transform 影响，即“适应窗口”时的宽度
  lbScale.value = lbScale.value > 1.02 ? 1 : el.naturalWidth / el.clientWidth
  lbOffset.value = { x: 0, y: 0 }
}
function lbRotate(deg: number) {
  lbAngle.value += deg
}
function onDragStart(e: PointerEvent) {
  const startX = e.clientX
  const startY = e.clientY
  const orig = { ...lbOffset.value }
  const move = (ev: PointerEvent) => {
    lbOffset.value = { x: orig.x + ev.clientX - startX, y: orig.y + ev.clientY - startY }
  }
  const up = () => {
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', up)
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', up)
}

/* class=有店铺，class1=有产品；缺哪个标哪种颜色（与旧站类名一致） */
function stateClass(it: any): string {
  const cls: string[] = []
  if (!it?.class) cls.push('nourl')
  if (!it?.class1) cls.push('nogoods')
  if (!it?.class && !it?.class1) cls.push('nourlgoods')
  return cls.join(' ')
}
function indexOf(it: any): number {
  return address.value.indexOf(it)
}

function escapeHtml(s: string): string {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
}
/* 搜索命中高亮（同旧站黄色标记） */
function hl(text: any): string {
  const safe = escapeHtml(String(text ?? ''))
  const k = appliedKw.value.trim()
  if (!k) return safe
  const re = new RegExp(k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'gi')
  return safe.replace(re, (m) => `<span class="search-highlight">${m}</span>`)
}

// copyText：点公司名或大图右下角标题时把纯文本写进剪贴板，并弹统一的「复制成功」轻提示
async function copyText(text: any) {
  // 先转成字符串并剥掉高亮用的 HTML 标签，避免粘出 <span class="search-highlight">
  let val = String(text ?? '').replace(/<[^>]*>/g, '')
  // 还原尖括号实体，高亮里的 &lt;/&gt; 不能留在剪贴板
  val = val.replace(/&lt;/g, '<').replace(/&gt;/g, '>')
  // 还原 & 实体并去掉首尾空白，得到最终可粘贴的纯文本
  val = val.replace(/&amp;/g, '&').trim()
  // 空名字直接退出，避免误点弹出无意义提示
  if (!val) return
  // SSR 阶段没有剪贴板和 document，直接退出
  if (!import.meta.client) return
  // 先按失败算，只有真写成功才改成 true
  let ok = false
  // 优先用浏览器异步剪贴板 API（https 站点可用）
  try {
    // 只有存在 clipboard 且是安全上下文才调它，否则会直接抛错
    if (navigator.clipboard && window.isSecureContext) {
      // 等写入结束，成功才标记 ok
      await navigator.clipboard.writeText(val)
      // 写入成功，后面弹绿色成功提示
      ok = true
    }
  } catch {
    // 权限被拒等异常时保持 ok=false，交给下面的兼容方案
    ok = false
  }
  // 异步 API 没成功时，用隐藏 textarea + execCommand 兜底（老浏览器/非安全上下文）
  if (!ok) {
    // 再包一层 try，兜底失败也不要把异常抛到页面上
    try {
      // 建一个临时输入框供浏览器选中文字
      const ta = document.createElement('textarea')
      // 把要复制的纯文本放进去
      ta.value = val
      // 设为只读，避免移动端点临时框时弹输入法
      ta.setAttribute('readonly', '')
      // 固定定位到屏幕外，不让临时框撑开页面
      ta.style.position = 'fixed'
      // 继续移到视口上方，确保用户看不见
      ta.style.top = '-9999px'
      // 必须先挂到 DOM 才能被 select() 选中
      document.body.appendChild(ta)
      // 选中文本，execCommand 只复制选区
      ta.select()
      // 执行复制并拿到布尔结果
      ok = document.execCommand('copy')
      // 立刻移除临时节点，不留垃圾 DOM
      document.body.removeChild(ta)
    } catch {
      // 兜底也失败时保持失败态，提示用户手动复制
      ok = false
    }
  }
  // 成功用默认绿色轻提示，统一走 useToast（1.8 秒自动消失）
  if (ok) toast('复制成功')
  // 失败提示用户手动选择复制，避免以为没点上
  else toast('复制失败，请手动选择复制', 'error')
}

function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  page.value = p
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}
function doSearch() {
  appliedKw.value = cname.value.trim()
  page.value = 1
}
function openLightbox(idx: number) {
  if (idx >= 0 && idx < address.value.length) {
    lightboxIdx.value = idx
    lbTransformReset()
  }
}
function lbGo(d: number) {
  const n = address.value.length
  if (!n || lightboxIdx.value < 0) return
  lightboxIdx.value = ((lightboxIdx.value + d) % n + n) % n
  lbTransformReset()
}
function onLbKey(e: KeyboardEvent) {
  if (lightboxIdx.value < 0) return
  if (e.key === 'ArrowLeft') lbGo(-1)
  else if (e.key === 'ArrowRight') lbGo(1)
  else if (e.key === 'Escape') lightboxIdx.value = -1
}
onMounted(() => window.addEventListener('keydown', onLbKey))
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onLbKey)
  lockScroll(false)
})

/* 大图打开时锁住页面滚动（旧站 viewer.js 会给 html 加 viewer-open/overflow:hidden）：
   否则页面滚动条会占掉视口高度，图片适配区域变小 */
function lockScroll(on: boolean) {
  document.documentElement.style.overflow = on ? 'hidden' : ''
  if (document.body) document.body.style.overflow = on ? 'hidden' : ''
}
watch(lightboxIdx, (v) => {
  if (import.meta.client) lockScroll(v >= 0)
})

/* 数据刷新（期刊切换/排序切换）后重置交互状态 */
watch(() => props.info, () => {
  page.value = 1
  lightboxIdx.value = -1
  cname.value = ''
  appliedKw.value = ''
})
</script>

<style scoped>
/* 未找到相关公司提示（旧站 info.html 内联样式） */
.no-results {
  text-align: center;
  padding: 40px 0;
  color: #999;
  width: 100%;
  float: left;
}
.no-results p {
  margin: 0;
}
/* 搜索高亮 */
.search-highlight {
  background-color: yellow;
  font-weight: bold;
}
/* 可点复制的文本：只改鼠标样式，颜色仍由原有状态类控制 */
.copy-name {
  cursor: pointer;
}
/* 选中项 */
.redc {
  font-size: 16.5px;
  font-weight: bold;
}

/* ---------- 大图查看：复刻旧站 viewer ---------- */
.viewer-container {
  position: fixed;
  inset: 0;
  z-index: 999999999;
  background: rgba(0, 0, 0, 0.5);
  -webkit-backdrop-filter: blur(10px);
  backdrop-filter: blur(10px);
  overflow: hidden;
}
.viewer-canvas {
  position: absolute;
  top: 0;
  right: 0;
  left: 0;
  /* 让出底部工具条高度：图标放大后工具条变高，适配区域也要跟着抬高 */
  bottom: 76px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.viewer-canvas img {
  /* 与旧站 viewer.js 一致：按适配区域缩放，且不超过图片原始像素 */
  max-width: 100%;
  max-height: 100%;
  user-select: none;
  cursor: move;
}
.viewer-footer {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
}
.viewer-title {
  position: fixed;
  right: 10px;
  bottom: 5px;
  max-width: 86%;
  height: 50px;
  padding: 0 10px;
  overflow: hidden;
  background: rgba(0, 0, 0, 0.7);
  color: #ccc;
  font-size: 20.5px;
  line-height: 50px;
  white-space: nowrap;
  text-overflow: ellipsis;
  border-radius: 15px;
  /* 右下角标题允许手动拖选，且点击时显示手型 */
  user-select: text;
  cursor: pointer;
}
/* 选中右下角标题文字时用蓝底白字，和列表命中高亮一致，让选区一眼可见 */
.viewer-title::selection {
  background: var(--c-accent);
  color: #fff;
}
.viewer-toolbar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 320px;
  margin: 0 auto 8px;
  padding: 0 10px;
  list-style: none;
  background: rgba(0, 0, 0, 0.62);
  border-radius: var(--r-md);
}
.viewer-toolbar li {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 56px;
  background: none;
  color: #fff;
  opacity: 0.85;
  cursor: pointer;
}
.viewer-toolbar li:hover {
  opacity: 1;
}
.viewer-toolbar li svg {
  width: 44px;
  height: 44px;
}
/* 左右翻页按钮固定在两侧（旧站 journal.css 规则），图标同步放大 */
.viewer-toolbar li.viewer-prev,
.viewer-toolbar li.viewer-next {
  position: fixed;
  top: 44%;
  width: 80px;
  height: 80px;
  background: #656565;
  border-radius: 50%;
  opacity: 1;
  line-height: 80px;
}
.viewer-toolbar li.viewer-prev {
  left: 15%;
}
.viewer-toolbar li.viewer-next {
  right: 15%;
}
.viewer-toolbar li.viewer-prev svg,
.viewer-toolbar li.viewer-next svg {
  width: 48px;
  height: 48px;
}
.viewer-toolbar li.viewer-prev:hover,
.viewer-toolbar li.viewer-next:hover {
  background: #ccc;
  color: #333;
}
/* 右上角关闭按钮（旧站蓝色圆钮） */
.viewer-button.viewer-close {
  position: absolute;
  top: 20px;
  right: 20px;
  width: 40px;
  height: 40px;
  background-color: rgba(0, 56, 204, 0.56);
  border-radius: 50%;
  cursor: pointer;
}
.viewer-button.viewer-close:hover {
  background-color: #000;
}
.viewer-button.viewer-close::before {
  content: '×';
  position: absolute;
  inset: 0;
  color: #fff;
  font-size: 26.5px;
  line-height: 40px;
  text-align: center;
}
</style>
