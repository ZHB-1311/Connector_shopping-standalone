<template>
  <div class="container ct-page">
    <!-- 粘性导航条：面包屑 + 总数 + 搜索 -->
    <div class="ct-bar">
      <div class="ct-bar__inner">
        <nav class="ct-crumb">
          <NuxtLink to="/">首页</NuxtLink>
          <span class="ct-crumb__sep">/</span>
          <span class="ct-crumb__cur">全部产品</span>
        </nav>
        <!-- 顶部总数做成入口：点击进入 /cate/0「全部产品」页（走 /api/webCate/goods?id=0 列全部商品） -->
        <NuxtLink class="ct-bar__total" to="/cate/0" title="查看全部商品">
          <b class="num">{{ fmt(total) }}</b>
          <span>个连接器</span>
        </NuxtLink>
        <form class="ct-search" @submit.prevent="jumpToHit">
          <svg class="ct-search__ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <input v-model="search" type="text" maxlength="50" placeholder="搜索一级 / 二级分类 / 料号" />
          <button v-if="search" class="ct-search__clear" type="button" aria-label="清空" @click="search = ''">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
          <span class="ct-search__filter" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </span>
        </form>
      </div>
    </div>

    <div class="ct-body">
      <!-- 左侧：类目抽屉 -->
      <aside class="ct-side">
        <div class="ct-side__search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <input v-model="sideKw" type="text" placeholder="搜索分类或料号" />
        </div>

        <ul class="ct-nav">
          <li v-for="c in sideCates" :key="c.id" class="ct-nav__item">
            <a
              href="javascript:;"
              class="ct-nav__link"
              :class="{ 'is-active': activeId === c.id }"
              @click="scrollTo(c.id)"
            >
              <span class="ct-nav__ico" v-html="cateIcon(cateName(c.name))"></span>
              <span class="ct-nav__name" :title="cateName(c.name)">{{ cateName(c.name) }}</span>
              <span class="ct-nav__tag num">{{ fmt(c.amount) }}</span>
            </a>
          </li>
        </ul>
        <div v-if="!sideCates.length" class="ct-side__empty">没有匹配的分类</div>

      </aside>

      <!-- 右侧：分类矩阵 -->
      <main class="ct-main">
        <div v-if="loading" class="ct-grid">
          <div v-for="i in 4" :key="i" class="ct-card ct-card--skel">
            <span class="skeleton ct-skel-head" />
            <div class="ct-skel-pills">
              <span v-for="j in 5" :key="j" class="skeleton" />
            </div>
          </div>
        </div>

        <div v-else-if="filteredCates.length" class="ct-grid">
          <article
            v-for="c in filteredCates"
            :id="`k100${c.id}`"
            :key="c.id"
            class="ct-card"
            :class="{ 'is-active': activeId === c.id, 'is-hit': hitCateId === c.id }"
            :data-id="c.id"
          >
            <header class="ct-card__head">
              <span class="ct-card__ico" v-html="cateIcon(cateName(c.name))"></span>
              <NuxtLink class="ct-card__name" :to="`/cate/${c.id}`" :title="cateName(c.name)">{{ cateName(c.name) }}</NuxtLink>
              <span class="ct-card__cnt num">{{ fmt(c.amount) }}</span>
            </header>
            <!-- 二级分类：默认最多 8 行，超出时右下角出现展开/收起切换 -->
            <template v-if="c.children && c.children.length">
              <div
                class="ct-pills"
                :class="{ 'is-open': pillsOpen[c.id] }"
                :data-pills="c.id"
              >
                <NuxtLink
                  v-for="s in c.children"
                  :key="s.id"
                  :id="`k200${s.id}`"
                  class="ct-pill"
                  :class="{ 'is-hit': hitSubIds.has(s.id) }"
                  :to="`/cate/${s.id}`"
                  :title="s.name"
                >
                  <span class="ct-pill__name">{{ s.name }}</span>
                  <span class="ct-pill__cnt num">{{ fmt(s.amount) }}</span>
                </NuxtLink>
              </div>
              <button
                v-if="pillsMore[c.id]"
                class="ct-pills__toggle"
                type="button"
                @click="togglePills(c.id)"
              >
                {{ pillsOpen[c.id] ? '收起' : `展开全部 ${c.children.length} 个` }}
                <svg viewBox="0 0 24 24" aria-hidden="true" :class="{ 'is-up': pillsOpen[c.id] }">
                  <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </button>
            </template>
            <div v-else class="ct-card__empty">
              <NuxtLink class="ct-card__enter" :to="`/cate/${c.id}`">
                浏览该分类全部商品
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </NuxtLink>
            </div>
          </article>
        </div>

        <div v-else class="ct-empty">
          <span class="ct-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
          </span>
          <p>没有匹配的分类，换个关键词试试</p>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('goods_cate', 'index')
useHead({ title: '商品分类-电子元器件之家' })

const CATES_CACHE_KEY = 'C:cates'
const { data } = await useAsyncData('cate-cates', async () => {
  const hit = cacheGet(CATES_CACHE_KEY)
  if (hit) return hit
  try {
    const r = await apiGet<any>('/api/webCate/cates', { id: 0 })
    cacheSet(CATES_CACHE_KEY, r)
    return r
  } catch {
    return { list: [], amount: 0 }
  }
})

const loading = computed(() => !data.value)

const cates = computed<any[]>(() =>
  (data.value?.list || []).filter(
    (c: any) => String(c?.name || '').trim() && !/默认分类/.test(String(c.name))
  )
)
const total = computed(() => Number(data.value?.amount || 0))

// 名称改写统一走公共 composable，规则与首页/分类页/商品详情一致
const cateName = useCateName()

const search = ref('')
const sideKw = ref('')

const filteredCates = computed(() => {
  const kw = search.value.trim().toLowerCase()
  if (!kw) return cates.value
  return cates.value.filter(
    (c) =>
      String(c.name || '').toLowerCase().includes(kw) ||
      (c.children || []).some((s: any) => String(s.name || '').toLowerCase().includes(kw))
  )
})

/* sideAll：按左侧搜索框关键词过滤分类（分类名或任一子分类名命中即保留），无关键词时返回全部分类 */
const sideAll = computed(() => {
  const kw = sideKw.value.trim().toLowerCase()
  if (!kw) return cates.value
  return cates.value.filter(
    (c) =>
      String(c.name || '').toLowerCase().includes(kw) ||
      (c.children || []).some((s: any) => String(s.name || '').toLowerCase().includes(kw))
  )
})
/* sideCates：左侧列表直接展示全部分类（已去掉折叠按钮，默认全部展开） */
const sideCates = computed(() => sideAll.value)

/* ---------- 搜索命中：二级分类高亮 + 滑动定位 ---------- */
// hitSubIds：本次搜索命中的二级分类 id 集合；模板里用它给胶囊加蓝色描边，让用户一眼看到是哪个二级分类命中
const hitSubIds = computed<Set<number>>(() => {
  // 关键词统一转小写去空格，和 filteredCates 保持同一口径，避免大小写不一致导致漏命中
  const kw = search.value.trim().toLowerCase()
  // 先准备空的 id 集合，没有命中时模板里 has() 一律为 false
  const ids = new Set<number>()
  // 没有关键词说明没在搜索，直接返回空集合
  if (!kw) return ids
  // 只遍历过滤后的卡片，保证遍历顺序和屏幕上看到的顺序一致
  for (const c of filteredCates.value) {
    // 逐个比对二级分类名，命中就记下它的 id
    for (const s of c.children || []) {
      // 二级分类名包含关键词即算命中（与原有过滤逻辑同规则）
      if (String(s.name || '').toLowerCase().includes(kw)) ids.add(Number(s.id))
    }
  }
  // 返回全部命中的二级分类 id 集合
  return ids
})

// firstHit：按页面从上到下的顺序找出第一个命中项，决定「滑动定位」滚到哪里；subId 为 0 表示命中的是一级分类名
const firstHit = computed<{ cateId: number; subId: number } | null>(() => {
  // 同样统一小写去空格
  const kw = search.value.trim().toLowerCase()
  // 没关键词就没有命中项，直接退出
  if (!kw) return null
  // 按显示顺序遍历卡片
  for (const c of filteredCates.value) {
    // 一级分类名命中：滚到整张卡片（subId 置 0 标记「命中的是一级」）
    if (String(c.name || '').toLowerCase().includes(kw)) return { cateId: Number(c.id), subId: 0 }
    // 再找这张卡片里第一个命中的二级分类
    const sub = (c.children || []).find((s: any) => String(s.name || '').toLowerCase().includes(kw))
    // 有命中的二级分类就滚到该胶囊
    if (sub) return { cateId: Number(c.id), subId: Number(sub.id) }
  }
  // 全部没命中
  return null
})

// hitCateId：需要常亮蓝框的卡片 id，就是第一个命中所在的卡片，其他卡片不加框避免满屏蓝
const hitCateId = computed(() => firstHit.value?.cateId || 0)

/* ---------- 二级分类胶囊：默认最多 8 行 + 右下角展开/收起 ---------- */
// PILL_MAX_HEIGHT：8 行胶囊的总高度（每行 26px + 7 个 8px 行间距），必须与下面 CSS 的 max-height 一致
const PILL_MAX_HEIGHT = 264
// pillsOpen：按一级分类 id 记录该卡是否已展开，默认全收起
const pillsOpen = reactive<Record<string, boolean>>({})
// pillsMore：按一级分类 id 记录该卡是否超出 8 行，用来决定要不要显示右下角按钮
const pillsMore = reactive<Record<string, boolean>>({})

// measurePills：量每张卡的胶囊内容高度，超过 264px 就标记「有更多」；展开态也量，因为比的是固定阈值
function measurePills() {
  // 服务端没有 DOM，直接返回
  if (!import.meta.client) return
  // 遍历当前渲染出来的每个胶囊容器，data-pills 上挂着一级分类 id
  document.querySelectorAll<HTMLElement>('.ct-pills[data-pills]').forEach((el) => {
    // 取出这张卡对应的一级分类 id
    const id = el.dataset.pills || ''
    // 内容高度超过 8 行就说明还有分类没露出来，写进响应式对象让按钮出现
    pillsMore[id] = el.scrollHeight > PILL_MAX_HEIGHT
  })
}

// togglePills：点右下角按钮时翻转该卡的展开状态，按钮文案和胶囊区高度一起切换
function togglePills(id: number | string) {
  // 取反写入响应式对象，Vue 自动更新模板里的 class 和文字
  pillsOpen[id] = !pillsOpen[id]
}

// 搜索命中超出 8 行的二级分类时先自动展开该卡，否则 scrollToEl 定位不到被裁掉的胶囊
watch(firstHit, (h: { cateId: number; subId: number } | null) => {
  // 清空搜索后没有命中项，保留用户手动展开的状态不动
  if (!h) return
  // 只展开命中的那张卡，其它卡维持收起，避免满屏展开
  pillsOpen[h.cateId] = true
})

// 挂载后等 DOM 稳定再测量，并监听窗口缩放（列宽变了换行行数也会变）
onMounted(() => {
  // 等下一帧再量，避免拿到还没渲染完的空容器
  nextTick(measurePills)
  // 窗口尺寸变化时重新判断哪些卡需要展开按钮
  window.addEventListener('resize', measurePills)
})

// 离开页面移除监听，避免 Nuxt 页面复用后重复绑定
onBeforeUnmount(() => {
  // 只移除本页加的 resize 监听
  window.removeEventListener('resize', measurePills)
})

// scrollToEl：把指定 id 的元素平滑滚进视野，顶部留 96px 给粘性导航条，否则标题会被条子挡住
function scrollToEl(id: string) {
  // 服务端没有 DOM，直接返回
  if (!import.meta.client) return
  // 元素可能还没渲染出来（比如搜索瞬间列表正在更新），取不到就不滚
  const el = document.getElementById(id)
  // 没找到目标锚点直接退出，避免报错
  if (!el) return
  // 用「元素距文档顶部的位置 - 96」作为滚动目标，smooth 让滑动过程可见
  window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - 96, behavior: 'smooth' })
}

// jumpToHit：滚到第一个命中项（二级优先定位胶囊，否则定位卡片）并把左侧树高亮同步过去；回车提交与搜索防抖都会调它
function jumpToHit() {
  // 取当前第一个命中项
  const h = firstHit.value
  // 没命中就什么都不做，保持用户当前滚动位置
  if (!h) return
  // 有 subId 说明命中二级分类，定位胶囊锚点；否则定位卡片锚点
  scrollToEl(h.subId ? `k200${h.subId}` : `k100${h.cateId}`)
  // 左侧类目抽屉同步高亮到这张卡片对应的一级分类
  activeId.value = h.cateId
}

// 搜索停顿 300ms 后再定位：边打字边滚会一直抖动，体验很差
let hitTimer: ReturnType<typeof setTimeout> | null = null
watch(search, () => {
  // 先把上一次等待中的定时器清掉，保证只有最后一次输入生效
  if (hitTimer) clearTimeout(hitTimer)
  // 重新计时，300ms 内没有再输入才真正执行定位
  hitTimer = setTimeout(() => {
    // 置空，避免组件卸载后残留
    hitTimer = null
    // 执行滑动定位
    jumpToHit()
  }, 300)
})

// resetAll：清空本页所有筛选与定位状态并滚回顶部；由导航「产品目录」派发的 cates:reset 事件触发
function resetAll() {
  // 清空右上角搜索框
  search.value = ''
  // 清空左侧抽屉的搜索框
  sideKw.value = ''
  // 清掉左侧高亮
  activeId.value = 0
  // 点导航「产品目录」重置时，清掉每张卡的展开状态回到默认 8 行
  Object.keys(pillsOpen).forEach((k) => delete pillsOpen[k])
  // 滚回页面顶部（服务端没有 window，判断一下）
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

// 页面挂载后监听导航派发的重置事件
onMounted(() => window.addEventListener('cates:reset', resetAll))
// 离开页面时移除，避免重复注册（Nuxt 页面切换会复用组件实例）
onBeforeUnmount(() => window.removeEventListener('cates:reset', resetAll))

/* ---------- 线性图标 ---------- */
const ICONS = {
  chip: '<svg viewBox="0 0 24 24"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9.5 3v3.5M14.5 3v3.5M9.5 17.5V21M14.5 17.5V21M3 9.5h3.5M3 14.5h3.5M17.5 9.5H21M17.5 14.5H21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  usb: '<svg viewBox="0 0 24 24"><rect x="3" y="9" width="13" height="6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16 10.5h3.4A1.6 1.6 0 0 1 21 12.1v.8a1.6 1.6 0 0 1-1.6 1.6H16" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
  card: '<svg viewBox="0 0 24 24"><path d="M7 3h10a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9.6 6h4.8v4H9.6z" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
  display: '<svg viewBox="0 0 24 24"><rect x="2.5" y="6.5" width="19" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7 10v3M10 10v3M14 10v3M17 10v3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  net: '<svg viewBox="0 0 24 24"><rect x="4" y="8" width="16" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 8V5.4M12 8V5.4M16 8V5.4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  cable: '<svg viewBox="0 0 24 24"><path d="M6.5 7h6.8a3.5 3.5 0 0 1 0 7H9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="3" y="4.6" width="3.6" height="4.8" rx="1" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
  audio: '<svg viewBox="0 0 24 24"><path d="M5 13.2v-1.2a7 7 0 0 1 14 0v1.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="3" y="12.6" width="4" height="6.6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/><rect x="17" y="12.6" width="4" height="6.6" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
  pin: '<svg viewBox="0 0 24 24"><rect x="4" y="9.6" width="16" height="4.8" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 9.6V5.6M11 9.6V5.6M14.5 9.6V5.6M18 9.6V5.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  dsub: '<svg viewBox="0 0 24 24"><path d="M4.2 8.6h15.6A1.6 1.6 0 0 1 21.4 10.2v3.6a1.6 1.6 0 0 1-1.6 1.6H4.2a1.6 1.6 0 0 1-1.6-1.6v-3.6A1.6 1.6 0 0 1 4.2 8.6Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="7.4" cy="12" r="1.1" fill="currentColor"/><circle cx="12" cy="12" r="1.1" fill="currentColor"/><circle cx="16.6" cy="12" r="1.1" fill="currentColor"/></svg>',
  power: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="7.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 3.2v4.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
  battery: '<svg viewBox="0 0 24 24"><rect x="2.6" y="7" width="17" height="10" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M21.4 10.6v2.8" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>',
  switch: '<svg viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="8" rx="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="15.4" cy="12" r="2.4" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
  hdd: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="16.6" cy="15" r="1.6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
  rf: '<svg viewBox="0 0 24 24"><path d="M12 21v-8.4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M6 9.6a7 7 0 0 1 12 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="12" cy="14.4" r="1.4" fill="currentColor"/></svg>'
}
const ICON_RULES: [RegExp, keyof typeof ICONS][] = [
  [/TYPE\s*-?\s*C|USB|MICRO|MINI|LIGHTNING|雷电/i, 'usb'],
  [/卡座|SIM|TF|SD|记忆|卡槽/i, 'card'],
  [/HDMI|高清|VGA|DVI|DISPLAY|视频/i, 'display'],
  [/网络|网口|RJ45|水晶|LAN/i, 'net'],
  [/FPC|FFC|排线|线束|线材|连接线|CABLE/i, 'cable'],
  [/耳机|音频|AUDIO|JACK|3\.5/i, 'audio'],
  [/wafer|排针|排母|针座|PIN|插针/i, 'pin'],
  [/D-?SUB|DSUB|DB\d|航空/i, 'dsub'],
  [/DC|电源|POWER/i, 'power'],
  [/BAT|电池|纽扣/i, 'battery'],
  [/开关|按键|轻触|拨动/i, 'switch'],
  [/SATA|硬盘/i, 'hdd'],
  [/SMA|BNC|射频|天线|RF|同轴/i, 'rf']
]
function cateIcon(name: string): string {
  const s = String(name || '')
  for (const [re, key] of ICON_RULES) if (re.test(s)) return ICONS[key]
  return ICONS.chip
}

/* ---------- 滚动定位 + 滚动监听高亮 ---------- */
const activeId = ref<number>(0)
let spy: IntersectionObserver | null = null
// spyLockUntil：点击定位后的「滚动锁」截止时间戳；锁住期间滚动监听不许改高亮，防止平滑滚动途中高亮被沿途卡片一路抢走
let spyLockUntil = 0
// inBand：当前落在观察带内的卡片集合；每次回调先维护它，高亮永远取「带内最靠上」的那张
const inBand = new Set<Element>()

// scrollTo：点左侧分类时立即高亮该项，并把右侧对应卡片平滑滚到粘性导航条下方（96px 是导航条高度）
function scrollTo(id: number) {
  // 先立即高亮点击项，不等滚动结束
  activeId.value = id
  // 服务端没有 window，直接返回
  if (!import.meta.client) return
  // 上锁 800ms：平滑滚动期间忽略滚动监听的高亮改写，到点自动解锁
  spyLockUntil = Date.now() + 800
  // 找右侧卡片锚点（id 规则在模板 :id="`k100${c.id}`" 处定义）
  const el = document.getElementById(`k100${id}`)
  // 目标位置 = 卡片顶边距文档顶部的高度 - 96px，smooth 平滑滚动过去
  if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - 96, behavior: 'smooth' })
}

onMounted(async () => {
  // 老浏览器没有 IntersectionObserver 就放弃「滚动跟随高亮」，只保留点击高亮
  if (!('IntersectionObserver' in window)) return
  spy = new IntersectionObserver(
    (entries) => {
      // 第一步：无论是否锁着都先维护带内集合——进带加入、出带移除，保证解锁后数据是新鲜的
      for (const e of entries) {
        // isIntersecting=true 表示这张卡与观察带（视口 96px~30% 高的横带）相交
        if (e.isIntersecting) inBand.add(e.target)
        // 出带就从集合删掉，避免已滚过的卡片残留
        else inBand.delete(e.target)
      }
      // 第二步：滚动锁生效中（点击定位后的 800ms 内）不改高亮，直接结束本次回调
      if (Date.now() < spyLockUntil) return
      // 第三步：从「当前带内所有卡片」实时量出最靠上的那张；不能只看本批回调，一次回调往往只带部分卡片
      let topEl: Element | null = null
      // 用 Infinity 起步，任何真实 top 都比它小
      let topVal = Infinity
      for (const el of inBand) {
        // 现场量这张卡顶边距视口顶的距离，不能用缓存旧值（滚动后会失真）
        const t = el.getBoundingClientRect().top
        // 谁更靠上（top 更小）谁当候选
        if (t < topVal) {
          topVal = t
          topEl = el
        }
      }
      // 带内有卡片才更新高亮；全空（快速滚过空档）则维持上一次的高亮
      if (topEl) activeId.value = Number((topEl as HTMLElement).dataset.id || 0)
    },
    { rootMargin: '-96px 0px -70% 0px', threshold: 0 }
  )
  // 等卡片 DOM 渲染完再开始观察
  await nextTick()
  observeCards()
})
onBeforeUnmount(() => spy?.disconnect())

// observeCards：把右侧全部卡片重新交给滚动监听；先清空带内集合，防止列表重渲染后残留旧节点
function observeCards() {
  // 服务端或监听器未初始化时直接返回
  if (!import.meta.client || !spy) return
  // 停掉旧的观察（搜索过滤重渲染时 DOM 全是新节点）
  spy.disconnect()
  // 清空带内集合，旧节点引用一并释放
  inBand.clear()
  // 重新观察当前所有带 data-id 的卡片
  document.querySelectorAll('.ct-card[data-id]').forEach((el) => spy!.observe(el))
}
watch(filteredCates, async () => {
  await nextTick()
  observeCards()
  // 过滤后卡片是全新 DOM，重新量一次哪些卡有第 9 行以后的分类
  measurePills()
})

function fmt(n: any) {
  return Number(n || 0).toLocaleString()
}
</script>

<style scoped>
.ct-page {
  padding-top: 18px;
}

/* ---------- 粘性导航条 ---------- */
.ct-bar {
  position: sticky;
  top: 0;
  z-index: 20;
  margin-bottom: 16px;
  padding: 12px 20px;
  border-radius: var(--r-md);
  background: rgba(255, 255, 255, 0.92);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  backdrop-filter: saturate(1.6) blur(10px);
}
.ct-bar__inner {
  display: flex;
  align-items: center;
  gap: 20px;
}
.ct-crumb {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
  font-size: 13.5px;
}
.ct-crumb a {
  color: var(--c-label);
  text-decoration: none;
}
.ct-crumb a:hover {
  color: var(--c-accent);
}
.ct-crumb__sep {
  color: var(--c-line);
}
.ct-crumb__cur {
  color: var(--c-ink-2);
  font-weight: 600;
}
.ct-bar__total {
  display: flex;
  align-items: baseline;
  gap: 5px;
  flex: 1 1 auto;
  color: var(--c-label);
  font-size: 13.5px;
  /* NuxtLink 渲染成 <a>：去掉默认下划线，悬停整组变主色提示可点 */
  text-decoration: none;
  cursor: pointer;
}
.ct-bar__total b {
  color: var(--c-ink);
  font-size: 19.5px;
  font-weight: 700;
  transition: color 0.2s ease;
}
.ct-bar__total:hover b,
.ct-bar__total:hover span {
  color: var(--c-accent);
}
.ct-search {
  position: relative;
  display: flex;
  align-items: center;
  flex: 0 0 auto;
  width: 320px;
  height: 40px;
  padding: 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-bg);
  transition: var(--ease, all 0.2s ease-in-out);
}
/* 同 store/type 页：hover 淡蓝、聚焦转主色 + 4px 外环 */
.ct-search:hover {
  border-color: #bcd6f0;
}
.ct-search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.ct-search:focus-within .ct-search__ico {
  color: var(--c-accent);
}
.ct-search__ico {
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
}
.ct-search input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 8px;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: 14px;
}
/* 焦点环只留容器，输入框自身清掉全局 outline 与 3px 淡蓝 box-shadow */
.ct-search input:focus,
.ct-search input:focus-visible {
  outline: none;
  box-shadow: none;
}
.ct-search__clear,
.ct-search__filter {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 22px;
  height: 22px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--c-label);
  cursor: pointer;
}
.ct-search__clear svg,
.ct-search__filter svg {
  width: 14px;
  height: 14px;
}
.ct-search__clear:hover {
  background: var(--c-line);
  color: var(--c-muted);
}
.ct-search__filter {
  border-left: 1px solid var(--c-line);
  border-radius: 0;
  margin-left: 4px;
  padding-left: 8px;
  width: auto;
  color: var(--c-label);
}

/* ---------- 主体两栏 ---------- */
.ct-body {
  display: grid;
  grid-template-columns: 248px minmax(0, 1fr);
  gap: 18px;
  align-items: start;
}

/* ---------- 左侧类目抽屉 ---------- */
.ct-side {
  position: sticky;
  top: 76px;
  padding: 14px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-side__search {
  display: flex;
  align-items: center;
  gap: 7px;
  height: 36px;
  padding: 0 11px;
  margin-bottom: 10px;
  border-radius: var(--r-pill);
  background: var(--c-bg);
  transition: background 0.2s ease, box-shadow 0.2s ease;
}
.ct-side__search svg {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-label);
}
.ct-side__search input {
  flex: 1 1 auto;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  font-size: 13.5px;
}
/* 侧栏搜索是「无边框灰底」样式，聚焦用内描边 + 外环表达，避免加 border 引起 1px 抖动 */
.ct-side__search:focus-within {
  background: #fff;
  box-shadow: inset 0 0 0 1px var(--c-accent), 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.ct-side__search:focus-within svg {
  color: var(--c-accent);
}
.ct-side__search input:focus,
.ct-side__search input:focus-visible {
  outline: none;
  box-shadow: none;
}
.ct-nav {
  margin: 0;
  padding: 0;
  list-style: none;
  max-height: calc(100vh - 232px);
  min-height: 320px;
  overflow-y: auto;
  overscroll-behavior: contain;
}
.ct-nav::-webkit-scrollbar {
  width: 5px;
}
.ct-nav::-webkit-scrollbar-thumb {
  border-radius: var(--r-xs);
  background: var(--c-line);
}
.ct-nav__link {
  position: relative;
  display: flex;
  align-items: center;
  gap: 9px;
  height: 38px;
  padding: 0 9px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 14.5px;
  -webkit-font-smoothing: antialiased;   /* 与首页分类一致：灰度抗锯齿，笔画更细 */
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-nav__link::before {
  content: '';
  position: absolute;
  left: 0;
  top: 9px;
  bottom: 9px;
  width: 3px;
  border-radius: 0 var(--r-xs) var(--r-xs) 0;
  background: transparent;
  transition: background 0.2s ease;
}
.ct-nav__link:hover {
  background: var(--c-bg);
  font-weight: 600;
}
.ct-nav__link.is-active {
  background: var(--c-blue-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.ct-nav__link.is-active::before {
  background: var(--c-accent);
}
.ct-nav__ico {
  display: inline-flex;
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
}
.ct-nav__link.is-active .ct-nav__ico,
.ct-nav__link:hover .ct-nav__ico {
  color: var(--c-accent);
}
.ct-nav__ico :deep(svg) {
  width: 100%;
  height: 100%;
  display: block;
}
.ct-nav__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  /* 拉丁字母/数字也走中文字体，TYPE C/HDMI/FPC 不用 Segoe UI 的西文字形 */
  font-family: 'Microsoft YaHei', 'PingFang SC', 'Hiragino Sans GB', sans-serif;
}
.ct-nav__tag {
  flex: 0 0 auto;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: var(--fs-xs);
  line-height: 1.5;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-nav__link:hover .ct-nav__tag {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-nav__link.is-active .ct-nav__tag {
  background: #fff;
  color: var(--c-accent);
}
.ct-side__empty {
  padding: 18px 0;
  color: var(--c-label);
  font-size: 13px;
  text-align: center;
}
.ct-side__more {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  width: 100%;
  height: 34px;
  margin-top: 8px;
  border: 0;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-side__more:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-side__more svg {
  width: 12px;
  height: 12px;
  transition: transform 0.24s ease;
}
.ct-side__more svg.is-open {
  transform: rotate(180deg);
}

/* ---------- 右侧分类矩阵 ---------- */
.ct-main {
  min-width: 0;
}
.ct-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
  gap: 16px;
}
.ct-card {
  padding: 18px 20px 20px;
  border: 1px solid transparent;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  transition: box-shadow 0.24s ease, transform 0.24s ease, border-color 0.24s ease;
}
.ct-card:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover, 0 12px 32px rgba(0, 0, 0, 0.08));
  transform: translateY(-2px);
}
/* 左侧类目抽屉选中/定位到的卡片：常亮蓝色边框（对齐首页卡片悬浮提示） */
.ct-card.is-active {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 1px var(--c-accent-soft), var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
/* 搜索命中的卡片：蓝色描边 + 4px 淡蓝光晕；比 .is-active 更明显，命中后一直亮着 */
.ct-card.is-hit {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.14), var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-card__head {
  display: flex;
  align-items: center;
  gap: 9px;
  padding-bottom: 13px;
  margin-bottom: 14px;
  border-bottom: 1px solid var(--c-line);
}
.ct-card__ico {
  display: inline-flex;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  color: var(--c-accent);
}
.ct-card__ico :deep(svg) {
  width: 100%;
  height: 100%;
  display: block;
}
.ct-card__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ct-card__name:hover {
  color: var(--c-accent);
}
.ct-card__cnt {
  flex: 0 0 auto;
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.7;
}
.ct-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  /* 默认只露 8 行：每行 26px + 7 个 8px 行间距 = 264px，超出的裁掉交给右下角按钮展开 */
  max-height: 264px;
  overflow: hidden;
}
/* 展开态取消限高，露出剩下的二级分类 */
.ct-pills.is-open {
  max-height: none;
}
.ct-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  /* 固定 26px 高，保证 8 行正好 264px，不会切半行 */
  height: 26px;
  padding: 0 12px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-pill__cnt {
  color: var(--c-label);
  font-size: 11.5px;
}
.ct-pill:hover {
  background: var(--c-accent);
  color: #fff;
  transform: translateY(-1px);
}
.ct-pill:hover .ct-pill__cnt {
  color: rgba(255, 255, 255, 0.82);
}
/* 搜索命中的二级分类胶囊：用 inset 阴影画蓝边，不占盒模型所以不会引起 1px 抖动 */
.ct-pill.is-hit {
  background: var(--c-accent-soft);
  color: var(--c-accent);
  box-shadow: inset 0 0 0 1px var(--c-accent), 0 0 0 3px rgba(10, 111, 214, 0.12);
}
.ct-pill.is-hit .ct-pill__cnt {
  color: var(--c-accent);
}
/* 命中项也要保留 hover 反馈：悬停时仍变成实心蓝底白字 */
.ct-pill.is-hit:hover {
  background: var(--c-accent);
  color: #fff;
}
.ct-pill.is-hit:hover .ct-pill__cnt {
  color: rgba(255, 255, 255, 0.82);
}
/* 卡片右下角的展开/收起按钮：只有内容超过 8 行时才由 JS 渲染出来 */
.ct-pills__toggle {
  display: flex;
  align-items: center;
  gap: 4px;
  margin: 8px 0 0 auto;
  padding: 2px 0;
  border: 0;
  background: transparent;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 12.5px;
  cursor: pointer;
}
.ct-pills__toggle:hover {
  text-decoration: underline;
}
.ct-pills__toggle svg {
  width: 12px;
  height: 12px;
  transition: transform 0.2s ease;
}
.ct-pills__toggle svg.is-up {
  transform: rotate(180deg);
}
.ct-card__empty {
  color: var(--c-label);
  font-size: 13px;
}
.ct-card__enter {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--c-accent);
  font-size: 13.5px;
  text-decoration: none;
}
.ct-card__enter svg {
  width: 13px;
  height: 13px;
  transition: transform 0.2s ease;
}
.ct-card__enter:hover svg {
  transform: translateX(3px);
}
.ct-card--skel {
  pointer-events: none;
}
.ct-skel-head {
  display: block;
  width: 42%;
  height: 20px;
  margin-bottom: 16px;
}
.ct-skel-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.ct-skel-pills span {
  width: 82px;
  height: 26px;
  border-radius: var(--r-pill);
}
.ct-empty {
  padding: 90px 0;
  color: var(--c-label);
  text-align: center;
}
.ct-empty__ico {
  display: inline-flex;
  width: 44px;
  height: 44px;
  margin-bottom: 12px;
  color: var(--c-line);
}
.ct-empty__ico svg {
  width: 100%;
  height: 100%;
}
.ct-empty p {
  margin: 0;
  font-size: 14.5px;
}

@media (max-width: 1200px) {
  .ct-body {
    grid-template-columns: minmax(0, 1fr);
  }
  .ct-side {
    position: static;
  }
  .ct-nav {
    max-height: 320px;
  }
  .ct-bar__inner {
    flex-wrap: wrap;
  }
  .ct-search {
    width: 100%;
  }
}
</style>
