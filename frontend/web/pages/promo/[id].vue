<template>
  <!-- 空态：id 非法或内容不存在 -->
  <div v-if="!info" class="pmx-empty">
    <p>该宣传内容不存在或已删除</p>
    <NuxtLink to="/promo">返回宣传栏</NuxtLink>
  </div>

  <div v-else class="pmx-page">
    <!-- 面包屑 -->
    <div class="pmx-bar">
      <div class="container pmx-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/promo">宣传栏</NuxtLink>
        <span>&gt;</span>
        <span class="pmx-bar__cur">宣传详情</span>
      </div>
    </div>

    <div class="container pmx-wrap">
      <!-- 标题 -->
      <header class="pmx-head">
        <h1 class="pmx-head__ttl">{{ info.title || '宣传详情' }}</h1>
      </header>

      <!-- 图片区：一排 3 张，图在格子内完整显示不裁切 -->
      <section v-if="images.length" class="pmx-card">
        <div class="pmx-grid">
          <!-- 每张小图：点击打开大图层 -->
          <button v-for="(src, i) in images" :key="i" type="button" class="pmx-pic" @click="openLightbox(i)">
            <img :src="src" :alt="`${info.title} 图${i + 1}`" loading="lazy" decoding="async">
          </button>
        </div>
      </section>
      <!-- 没有图片时的占位 -->
      <section v-else class="pmx-card">
        <p class="pmx-none">暂无图片</p>
      </section>

      <!-- 描述：没有描述就不渲染这块 -->
      <section v-if="info.description" class="pmx-card">
        <h2 class="pmx-card__ttl">详细介绍</h2>
        <p class="pmx-desc">{{ info.description }}</p>
      </section>

      <!-- 返回列表 -->
      <p class="pmx-back">
        <NuxtLink to="/promo">← 返回宣传栏</NuxtLink>
      </p>
    </div>

    <!-- 大图层：挂到 body 上盖住全屏；点背景关闭，点图本身不关（阻止冒泡） -->
    <Teleport to="body">
      <div v-if="lbIndex >= 0" class="pmx-lb" @click.self="closeLightbox" @wheel.prevent>
        <!-- 关闭按钮 -->
        <button type="button" class="pmx-lb__close" aria-label="关闭" @click="closeLightbox">×</button>
        <!-- 多图时才显示上一张 / 下一张 -->
        <template v-if="images.length > 1">
          <button type="button" class="pmx-lb__nav pmx-lb__nav--prev" aria-label="上一张" @click.stop="lbPrev">‹</button>
          <button type="button" class="pmx-lb__nav pmx-lb__nav--next" aria-label="下一张" @click.stop="lbNext">›</button>
        </template>
        <!-- 大图本体：最大撑到视口的 90%，保持原比例不裁切 -->
        <img class="pmx-lb__img" :src="images[lbIndex]" :alt="`${info.title} 图${lbIndex + 1}`" @click.stop>
        <!-- 页码角标 -->
        <span class="pmx-lb__count">{{ lbIndex + 1 }} / {{ images.length }}</span>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
// route：用来取地址栏里的 id
const route = useRoute()
// id：路由参数是字符串，转成数字
const id = computed(() => Number(route.params.id))
// info：详情数据，加载失败或不存在为 null（模板据此显示空态）
const info = ref<any>(null)

// images：把接口的 images 统一成非空字符串数组，模板直接 v-for
const images = computed<string[]>(() => {
  // 取原始值，可能为空
  const raw = info.value?.images
  // 是数组就逐项转字符串去空白并过滤空值
  if (Array.isArray(raw)) {
    return raw.map((u: any) => String(u || '').trim()).filter(Boolean)
  }
  // 其余情况返回空数组
  return []
})

// load：页面进入时请求详情接口；失败或不存在时把 info 置 null 显示空态
async function load() {
  try {
    // 请求单条详情，图片为原图
    info.value = await apiGet('/api/webPromo/detail', { id: id.value })
  } catch {
    // 接口报错（含「不存在」）统一走空态
    info.value = null
  }
}

// pageTitle：页面标题用 computed，等数据回来后才取得到真实标题
const pageTitle = computed(() => `${info.value?.title || '宣传详情'} - 宣传栏 | 电子元器件之家`)
// 设置标题；宣传内容不进搜索引擎
useHead({
  title: pageTitle,
  meta: [{ name: 'robots', content: 'noindex,follow' }]
})

// lbIndex：大图层当前显示第几张；-1 表示图层关闭
const lbIndex = ref(-1)

// lbScrollTop：打开大图层那一刻的页面滚动位置；关闭时用来滚回去（此时 body 是固定定位，scrollY 读到的是 0，必须提前存）
let lbScrollTop = 0

// lbBodyLock：大图层打开时锁住页面滚动；打开传 true、关闭传 false，只在浏览器端执行
function lbBodyLock(on: boolean) {
  // SSR 阶段没有 document，直接跳过
  if (!import.meta.client) return
  // 分支：打开还是关闭
  if (on) {
    // 先记住当前滚动位置
    lbScrollTop = window.scrollY
    // body 固定定位并顶到之前的滚动位置，页面就滚不动也不会跳到顶部
    document.body.style.position = 'fixed'
    document.body.style.top = `-${lbScrollTop}px`
    document.body.style.overflow = 'hidden'
  } else {
    // 清掉固定定位，页面恢复可滚动
    document.body.style.position = ''
    document.body.style.top = ''
    document.body.style.overflow = ''
    // 滚回打开前的位置
    window.scrollTo(0, lbScrollTop)
  }
}

// openLightbox：点某张小图时打开大图层，显示第 i 张（i 从 0 开始）；并锁住页面滚动
function openLightbox(i: number) {
  // 记录要显示的下标，模板据此显示对应大图
  lbIndex.value = i
  // 打开图层时锁滚动
  lbBodyLock(true)
}

// closeLightbox：点关闭按钮或点背景时关闭大图层；恢复页面滚动
function closeLightbox() {
  // -1 表示关闭，模板据此不渲染图层
  lbIndex.value = -1
  // 关闭后恢复滚动
  lbBodyLock(false)
}

// lbPrev：大图层里点「上一张」，到头回到最后一张
function lbPrev() {
  // 取图片总数
  const n = images.value.length
  // 没有图就不处理，避免取余出 NaN
  if (!n) return
  // 下标减 1，小于 0 时绕到最后一张
  lbIndex.value = (lbIndex.value - 1 + n) % n
}

// lbNext：大图层里点「下一张」，到尾回到第一张
function lbNext() {
  // 取图片总数
  const n = images.value.length
  // 没有图就不处理
  if (!n) return
  // 下标加 1 并对总数取余，实现循环
  lbIndex.value = (lbIndex.value + 1) % n
}

// onLbKey：浏览器里按键盘时触发；图层打开着才响应：Esc 关闭、← 上一张、→ 下一张
function onLbKey(e: KeyboardEvent) {
  // 图层没打开就不处理
  if (lbIndex.value < 0) return
  // 根据按键分发
  if (e.key === 'Escape') {
    // Esc：关闭
    closeLightbox()
  } else if (e.key === 'ArrowLeft') {
    // 左方向键：上一张
    lbPrev()
  } else if (e.key === 'ArrowRight') {
    // 右方向键：下一张
    lbNext()
  }
}

// 浏览器端挂键盘监听，组件卸载时自动移除
onMounted(() => window.addEventListener('keydown', onLbKey))
// 组件卸载前手动移除监听，并确保滚动锁被解开（防止图层开着时跳走页面）
onBeforeUnmount(() => {
  // 移除键盘监听
  window.removeEventListener('keydown', onLbKey)
  // 图层还开着就先关掉，顺带解锁滚动
  if (lbIndex.value >= 0) closeLightbox()
})

// 首屏就拿到数据，SSR 直接出内容
await load()
</script>

<style scoped>
.pmx-page {
  padding-bottom: 44px;
  background: var(--c-bg);
}
/* ---------- 面包屑 ---------- */
.pmx-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.pmx-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.pmx-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.pmx-bar__in a:hover {
  color: var(--c-accent);
}
.pmx-bar__cur {
  color: var(--c-muted);
}
.pmx-wrap {
  padding-top: 16px;
}
/* ---------- 标题 ---------- */
.pmx-head {
  margin-bottom: 14px;
  padding: 20px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pmx-head__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 24px;
  font-weight: 800;
  line-height: 1.45;
}
/* ---------- 卡片 ---------- */
.pmx-card {
  margin-bottom: 14px;
  padding: 18px 24px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pmx-card__ttl {
  margin: 0 0 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
/* 图片网格：一排 3 张，窄屏降为 2 张 / 1 张 */
.pmx-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}
/* 每格固定 4:3，图在格内完整显示（contain，不裁切），留白部分用浅底填充；做成按钮以便点击放大 */
.pmx-pic {
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 4 / 3;
  padding: 6px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  cursor: zoom-in;
  transition: border-color 0.18s ease;
}
.pmx-pic:hover {
  border-color: var(--c-accent);
}
.pmx-pic img {
  display: block;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.pmx-none {
  margin: 0;
  padding: 40px 0;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}
.pmx-desc {
  margin: 0;
  color: var(--c-ink-2);
  font-size: 15px;
  line-height: 1.9;
  white-space: pre-wrap;
  word-break: break-word;
}
.pmx-back {
  margin: 0;
  font-size: 14px;
}
.pmx-back a {
  color: var(--c-accent);
  text-decoration: none;
}
.pmx-back a:hover {
  text-decoration: underline;
}
/* ---------- 大图层（Teleport 到 body，元素仍带本组件的 scoped 属性，样式照常生效） ---------- */
.pmx-lb {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(11, 31, 51, 0.82);
}
/* 大图：最大撑到视口的 90%，保持原比例不裁切 */
.pmx-lb__img {
  max-width: 90vw;
  max-height: 90vh;
  object-fit: contain;
  border-radius: var(--r-sm);
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.4);
  cursor: zoom-out;
}
.pmx-lb__close {
  position: absolute;
  top: 16px;
  right: 20px;
  z-index: 2;
  border: 0;
  background: transparent;
  color: #fff;
  font-size: 40px;
  line-height: 1;
  cursor: pointer;
}
.pmx-lb__nav {
  position: absolute;
  top: 50%;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
  font-size: 30px;
  line-height: 1;
  cursor: pointer;
  transform: translateY(-50%);
  transition: background 0.18s ease;
}
.pmx-lb__nav:hover {
  background: rgba(255, 255, 255, 0.35);
}
.pmx-lb__nav--prev {
  left: 20px;
}
.pmx-lb__nav--next {
  right: 20px;
}
.pmx-lb__count {
  position: absolute;
  bottom: 20px;
  left: 50%;
  padding: 2px 12px;
  border-radius: var(--r-pill);
  background: rgba(0, 0, 0, 0.5);
  color: #fff;
  font-size: 13px;
  line-height: 20px;
  transform: translateX(-50%);
}
/* ---------- 空态 ---------- */
.pmx-empty {
  max-width: 720px;
  margin: 60px auto;
  padding: 60px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-muted);
  text-align: center;
}
.pmx-empty a {
  display: inline-block;
  margin-top: 14px;
  padding: 8px 22px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  text-decoration: none;
}
@media (max-width: 760px) {
  .pmx-head {
    padding: 16px;
  }
  .pmx-head__ttl {
    font-size: 20px;
  }
  .pmx-card {
    padding: 14px 16px 18px;
  }
  .pmx-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 480px) {
  .pmx-grid {
    grid-template-columns: 1fr;
  }
}
</style>
