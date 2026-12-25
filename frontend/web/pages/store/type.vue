<template>
  <div class="container bt-page">
    <!-- 页头 -->
    <header class="bt-head">
      <div class="bt-head__main">
        <h1 class="bt-head__title">连接器黄页</h1>
        <p class="bt-head__sub">汇聚全球优质连接器原厂品牌授权 · 优品现货 · 一站直采</p>
      </div>
      <!-- 页头统计：对齐品牌专区 .st-hero__stats 的三列数字，数据来自 /api/webHotBrand/index -->
      <ul class="bt-head__stats">
        <li><b class="num">{{ hotBrands.length }}</b><span>热门推荐</span></li>
        <li><b class="num">{{ letters.length }}</b><span>品牌分组</span></li>
        <li><b class="num">{{ totalNum }}</b><span>入住品牌</span></li>
      </ul>
    </header>

    <!-- 热门品牌：自动轮播，每页 30 个纯 logo；底部圆点只指示当前页（点一下也能跳页） -->
    <section v-if="!keyword.trim() && hotBrands.length" class="bt-hot" @mouseenter="hotPause" @mouseleave="hotPlay">
      <h2 class="bt-hot__ttl">热门推荐</h2>
      <div class="bt-hot__viewport">
        <div class="bt-hot__track" :style="{ transform: `translateX(-${hotPage * 100}%)` }">
          <div v-for="(pg, pi) in hotPagesList" :key="pi" class="bt-hot__page">
            <a
              v-for="b in pg"
              :key="b.id"
              class="bt-hot__card"
              :href="b.link || 'javascript:;'"
              :target="b.link ? '_blank' : undefined"
              rel="noopener noreferrer nofollow"
              :title="b.name"
            >
              <img v-if="b.logo" :src="b.logo" :alt="b.name" loading="lazy" />
              <em v-else>{{ initials(b.name) }}</em>
            </a>
          </div>
        </div>
      </div>
      <div v-if="hotPages > 1" class="bt-hot__dots">
        <span
          v-for="p in hotPages"
          :key="p"
          class="bt-hot__dot"
          :class="{ 'is-on': hotPage === p - 1 }"
          @click="hotPage = p - 1"
        />
      </div>
    </section>

    <!-- 字母导航 + 搜索：同一行，搜索框贴右；固定展示 A-Z 26 个字母，没数据的灰掉不可点 -->
    <div class="bt-bar">
      <nav class="bt-letters" aria-label="品牌首字母">
        <a
          v-for="l in allLetters"
          :key="l"
          href="javascript:;"
          class="bt-letters__item"
          :class="{ 'is-on': activeLetter === l && !kwActive, 'is-off': !(counts[l] > 0) }"
          @click="pickLetter(l)"
        >{{ l }}</a>
      </nav>
      <div class="bt-head__search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
        <input v-model="keyword" type="text" placeholder="搜索品牌名称 / 英文名" />
        <button v-if="keyword" type="button" aria-label="清空" @click="keyword = ''">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
        </button>
      </div>
    </div>

    <!-- 搜索态：单独一个结果分区，不做折叠、不分字母 -->
    <section v-if="kwActive" id="bt-list" class="bt-sec" style="--lc:#0a6fd6">
      <h2 class="bt-sec__ttl">
        <span class="bt-sec__letter">搜</span>
        <span class="bt-sec__count num">{{ searchTotal }}</span>
      </h2>
      <div class="bt-sec__grid">
        <a
          v-for="b in searchList"
          :key="b.id"
          class="bt-brand"
          :href="b.link ? b.link : undefined"
          :target="b.link ? '_blank' : undefined"
          rel="noopener noreferrer nofollow"
          :title="b.name"
          :class="{ 'is-nolink': !b.link }"
        >
          <!-- 圆点：有外链蓝点，没外链（link 为空）黄点 -->
          <span class="bt-brand__dot" :class="{ 'is-off': !b.link }" />
          <span class="bt-brand__name">{{ b.name }}</span>
        </a>
      </div>
    </section>

    <!-- 非搜索态：A-Z 26 个字母分区全部展示（有数据的字母才有内容），每个字母默认 10 行 -->
    <template v-if="!kwActive">
      <section
        v-for="l in navLetters"
        :id="`bt-${l}`"
        :key="l"
        v-show="sections[l] && sections[l].list.length"
        class="bt-sec"
        :style="{ '--lc': letterColor(l) }"
      >
        <h2 class="bt-sec__ttl">
          <span class="bt-sec__letter">{{ l }}</span>
          <span class="bt-sec__count num">{{ sections[l] ? sections[l].list_total : 0 }}</span>
        </h2>
        <!-- 网格：只渲染当前字母已加载的条目；折叠由「行数」截断 shownFor(l) -->
        <div class="bt-sec__grid" :ref="(el) => setGridRef(l, el)">
          <a
            v-for="b in shownFor(l)"
            :key="b.id"
            class="bt-brand"
            :href="b.link ? b.link : undefined"
            :target="b.link ? '_blank' : undefined"
            rel="noopener noreferrer nofollow"
            :title="b.name"
            :class="{ 'is-nolink': !b.link }"
          >
            <span class="bt-brand__dot" :class="{ 'is-off': !b.link }" />
            <span class="bt-brand__name">{{ b.name }}</span>
          </a>
        </div>
        <!-- 折叠操作条：左侧计数（+ 加载更多文字链接，还有未加载数据时才有）+ 右下角展开/收起箭头始终显示 -->
        <div class="bt-fold">
          <span class="bt-fold__tip">
            {{ loadingLetter[l] ? '加载中...' : shownFor(l).length >= sections[l].list_total ? `已显示全部 ${sections[l].list_total} 个` : `已显示 ${shownFor(l).length} / ${sections[l].list_total}` }}
          </span>
          <!-- 手动加载更多：低调的文字链接，每次点击追加一批 -->
          <button
            v-if="canLoadMore(l)"
            type="button"
            class="bt-more__btn"
            :disabled="loadingLetter[l]"
            @click="fetchMoreFor(l)"
          >{{ loadingLetter[l] ? '加载中...' : '加载更多' }}</button>
          <button
            type="button"
            class="bt-fold__btn"
            :class="{ 'is-up': expanded[l] }"
            :aria-label="expanded[l] ? '收起' : '展开'"
            :title="expanded[l] ? '收起' : '展开'"
            @click="toggleExpand(l)"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
        </div>
      </section>
    </template>

    <div v-if="!loading && kwActive && !searchList.length" class="bt-empty">
      <p>没有匹配的品牌，换个关键词试试</p>
    </div>
    <div v-if="!loading && !kwActive && !brandCount" class="bt-empty">
      <p>品牌数据准备中，请稍后再来看看</p>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('brand')
useHead({ title: '连接器黄页 - 电子元器件之家' })

// 品牌列表接口每页条数（非搜索结果）：默认 200，上限 500
const PAGE_SIZE = 200
// 每个字母首屏预取的条数：每字母先取 10 行的量（5 列 × 10 行 = 50），避免 26 个字母首屏拉太多
const GROUP_INIT = 50
// 顶部字母导航：固定 A-Z 26 个字母 + #（数字/中文开头品牌放最后）
const allLetters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('')
const navLetters = [...allLetters, '#']

// 首屏 SSR：一次拿回元信息（total/letters/counts/hot）+ 全部字母各自第一条分组
// 用 /api/webHotBrand/groups 一次请求拿 26 个字母各自前 50 条，不再按字母逐个请求 26 次
const { data, pending } = await useAsyncData('store-type', async () => {
  try {
    // 首屏拿 26 个字母各自前 50 条 + 元信息；groups 只认 A-Z/# 列表
    return await apiGet<any>('/api/webHotBrand/groups', {
      letters: navLetters.join(','),
      limit: GROUP_INIT
    })
  } catch {
    return {}
  }
})
// 再补一次元信息（total/letters/counts/hot），groups 接口不返回这些
const { data: metaData, pending: metaPending } = await useAsyncData('store-type-meta', async () => {
  try {
    return await apiGet<any>('/api/webHotBrand/index', { limit: 1 })
  } catch {
    return {}
  }
})

// loading：SSR 首屏请求是否还在进行，用于显示空态时机
const loading = computed(() => pending.value || metaPending.value)
// letters：有数据的字母列表（A-Z + #），来自接口元信息
const letters = computed<string[]>(() => metaData.value?.letters || [])
// counts：各字母条数，用于灰掉没数据的字母
const counts = computed<Record<string, number>>(() => metaData.value?.counts || {})
// keyword：搜索框关键字；必须在这里声明——模板顶部「热门推荐」的 v-if 会在 setup 执行到中途就读它，
// 放到后面会触发 TDZ（Cannot access 'keyword' before initialization）导致 SSR 500
const keyword = ref('')
// kwActive：是否处于搜索态（有关键字才显示搜索分区，否则显示 26 个字母分区）
const kwActive = computed<boolean>(() => !!keyword.value.trim())
// expanded：每个字母分区是否点过右下角「展开」（展开后显示全部已加载数据，收起只露 10 行）
const expanded = ref<Record<string, boolean>>({})
// activeLetter：字母导航当前高亮的字母（点击字母导航或页面滚动到某分区时更新）
const activeLetter = ref<string>('A')
// 收起状态下每个字母分区固定显示 10 行
const FOLD_ROWS = 10

// sections：26 个字母各自的品牌列表 + 总数 + 是否还有更多；从 groups 的返回初始化
const sections = ref<Record<string, { list: any[]; list_total: number; has_more: boolean }>>({})
// initSections：把 groups 接口返回的每组数据填进 sections（没有数据的字母给空结构），SSR 与客户端初始化都走这里
function initSections() {
  const g = data.value?.groups || {}
  const out: Record<string, { list: any[]; list_total: number; has_more: boolean }> = {}
  for (const l of navLetters) {
    const one = g[l]
    out[l] = {
      list: one?.list || [],
      list_total: Number(one?.list_total || 0),
      has_more: !!one?.has_more
    }
  }
  sections.value = out
}
// 首屏同步初始化一次（SSR 和客户端都能拿到 useAsyncData 的 data.value）
initSections()
// 数据变化时同步刷新一次（SSR payload 水合后确保内容一致）
watch(() => data.value?.groups, () => initSections())

// cols：每个字母分区网格每行的列数，按容器宽度和 240px 最小列宽推算（SSR 默认 5）
const cols = ref(5)
// gridEls：每个字母分区的网格 DOM，用来量列数
const gridEls: Record<string, HTMLElement | null> = {}
// loadingLetter：每个字母是否有请求在飞，防止滚动重复触发
const loadingLetter = ref<Record<string, boolean>>({})

// setGridRef：模板 v-for 里的 ref 回调，保存每个字母分区的网格元素
function setGridRef(l: string, el: any) {
  gridEls[l] = (el as HTMLElement) || null
}

// shownFor：当前字母分区实际渲染的品牌——
// 收起时只露 10 行；展开时显示【全部已加载】的数据（点「加载更多」新加载的数据也能立刻看到）
function shownFor(l: string): any[] {
  // 该字母分区数据不存在（还没初始化）时返回空
  const sec = sections.value[l]
  if (!sec) return []
  // 展开态：已加载多少就显示多少（包括每次「加载更多」追加的数据）
  if (expanded.value[l]) return sec.list
  // 收起态：只显示 10 行（行数 × 列数）的条数
  const cap = Math.max(1, FOLD_ROWS * cols.value)
  return sec.list.slice(0, cap)
}

// canLoadMore：该字母还有没加载完的数据（已加载条数 < 总数）→ 显示「加载更多」文字按钮
function canLoadMore(l: string): boolean {
  const sec = sections.value[l]
  // 没有数据或已加载完 → 不显示按钮
  if (!sec || sec.list_total <= 0) return false
  return sec.list.length < sec.list_total
}

// toggleExpand：点右下角展开/收起箭头时切换该字母的展开态（只改显示，不自动加载数据）
function toggleExpand(l: string) {
  // 翻转该字母的展开态：收起 10 行 / 展开显示全部已加载数据
  expanded.value = { ...expanded.value, [l]: !expanded.value[l] }
}

// fetchMoreFor：给某个字母分区加载下一批（按 offset 追加，每批 200 条），点「加载更多」时调用
async function fetchMoreFor(l: string) {
  // 该字母正在请求就跳过（防连点）；已没有更多数据也跳过
  if (loadingLetter.value[l]) return
  const sec = sections.value[l]
  if (!sec || sec.list.length >= sec.list_total) return
  // 从已加载条数之后接着取（offset 偏移，不依赖固定页大小）
  const offset = sec.list.length
  // 标记该字母请求中
  loadingLetter.value = { ...loadingLetter.value, [l]: true }
  try {
    // 取该字母下一批；失败按空结果处理
    const res = await apiGet<any>('/api/webHotBrand/letterPage', {
      letter: l,
      offset,
      limit: PAGE_SIZE
    }).catch(() => null)
    // 拿到结果后合并到该字母分区：追加到已加载列表后面
    const cur = sections.value[l] || { list: [], list_total: 0, has_more: false }
    const append = res?.list || []
    sections.value = {
      ...sections.value,
      [l]: {
        list: cur.list.concat(append),
        list_total: Number(res?.list_total ?? cur.list_total),
        has_more: !!res?.has_more
      }
    }
    // 加载更多后如果该分区是收起的，自动展开到 30 行让用户看到新内容
    if (!expanded.value[l] && append.length) {
      expanded.value = { ...expanded.value, [l]: true }
    }
  } finally {
    // 请求结束，放开该字母的 loading 锁
    loadingLetter.value = { ...loadingLetter.value, [l]: false }
  }
}

// updateCols：按网格容器宽度和 240px 最小列宽推算每行几列（26 个分区取第一个有宽度的容器即可）
function updateCols() {
  // 只在浏览器端量 DOM
  if (!import.meta.client) return
  // 按顺序找第一个有宽度的网格容器，量出列数
  for (const l of navLetters) {
    const el = gridEls[l]
    if (!el || !el.clientWidth) continue
    // auto-fill minmax(240px,1fr) 的列数 = (宽度 + gap) / (240 + gap) 向下取整
    cols.value = Math.max(1, Math.floor((el.clientWidth + 14) / (240 + 14)))
    return
  }
}

// 客户端挂载：量列数、绑窗口 resize（列数变化时重新换算显示行数）、绑滚动只同步导航高亮；数据加载只由按钮点击触发
onMounted(() => {
  updateCols()
  // 滚动事件节流：每 120ms 最多同步一次高亮字母
  let last = 0
  const onScroll = () => {
    const now = Date.now()
    if (now - last < 120) return
    last = now
    syncActiveLetter()
  }
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('resize', updateCols)
  // 卸载时解绑，避免内存泄漏
  onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll)
    window.removeEventListener('resize', updateCols)
  })
})

// pickLetter：点字母导航时滚到对应字母分区（该字母没有数据时直接忽略）
function pickLetter(l: string) {
  // 没数据的字母灰掉了，这里再兜一层防止误触发
  if (!(counts.value[l] > 0)) return
  // 记录高亮字母，导航样式随之变化
  activeLetter.value = l
  // 浏览器的滚动行为
  if (import.meta.client) {
    // 清掉搜索关键字，回到字母分区
    if (keyword.value) keyword.value = ''
    // 滚到对应分区顶部，留出吸顶导航的高度
    const el = document.getElementById(`bt-${l}`)
    if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - 120, behavior: 'smooth' })
  }
}

// syncActiveLetter：滚动时把高亮字母同步到当前视口所在的字母分区
function syncActiveLetter() {
  if (!import.meta.client || kwActive.value) return
  let target = ''
  let lastTop = -Infinity
  for (const l of navLetters) {
    const el = document.getElementById(`bt-${l}`)
    if (!el || !el.offsetParent) continue
    const top = el.getBoundingClientRect().top
    if (top - 120 <= 0 && top > lastTop) {
      lastTop = top
      target = l
    }
  }
  if (target && target !== activeLetter.value) activeLetter.value = target
}

// —— 搜索态：服务端按关键字搜索，结果不折叠 ——
// searchList：搜索结果列表
const searchList = ref<any[]>([])
// searchTotal：搜索结果总条数
const searchTotal = ref<number>(0)
// searchLoading：搜索请求进行中
const searchLoading = ref(false)
// searchSeq：搜索请求序号，快速打字时丢弃过期响应
let searchSeq = 0
// searchTimer：搜索防抖定时器
let searchTimer: ReturnType<typeof setTimeout> | null = null

// doSearch：按关键字向后端搜索品牌（只搜 name），结果覆盖 searchList
async function doSearch(kw: string) {
  const seq = ++searchSeq
  searchLoading.value = true
  try {
    const res = await apiGet<any>('/api/webHotBrand/index', { keyword: kw, limit: 500 }).catch(() => null)
    // 过期响应丢弃
    if (seq !== searchSeq) return
    searchList.value = res?.list || []
    searchTotal.value = Number(res?.list_total || 0)
  } finally {
    if (seq === searchSeq) searchLoading.value = false
  }
}

// 监听关键字变化：清空回到字母分区；非空则防抖 300ms 走服务端搜索
watch(keyword, (v) => {
  // 先清掉上一次的定时器，防止旧关键字触发搜索
  if (searchTimer) {
    clearTimeout(searchTimer)
    searchTimer = null
  }
  // 关键字为空：清掉搜索态结果
  const kw = v.trim()
  if (!kw) {
    searchList.value = []
    searchTotal.value = 0
    return
  }
  // 防抖 300ms 后请求搜索接口
  searchTimer = setTimeout(() => doSearch(kw), 300)
})

// 离开页面时清掉未触发的搜索定时器，防止定时器泄漏
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
})

// 装修块后台数据（position=2=热门推荐）：优先用它覆盖，没有再回退接口 hot
const { data: decoHot } = await useAsyncData('store-type-deco', async () => {
  try {
    return await apiGet<any>('/api/webDecoration/index?position=2')
  } catch {
    return { list: [] }
  }
})
// 热门推荐：优先后台「Logo墙管理」的 position=2 数据；为空才回退 /api/webHotBrand 的 hot
const hotBrands = computed<any[]>(() => {
  const deco = decoHot.value?.list || []
  if (deco.length) {
    // 把装修块字段映射成模板要的 {id,name,link,logo}；链接去空格，空串由模板兜底成不可点
    return deco.map((d: any) => ({
      // 装修行 id，仅作 v-for key
      id: d.id,
      // 品牌名，用于 title/首字母兜底
      name: d.name,
      // 点击跳转链接，可能为空
      link: String(d.target_url || '').trim(),
      // logo 图地址，加载失败时模板显示首字母
      logo: d.pic_url
    }))
  }
  return metaData.value?.hot || []
})

// totalNum：页头「收录品牌」总数——优先取接口 total，旧接口没该字段时按字母分组累加兜底
const totalNum = computed<number>(() => {
  // 把接口总数转成数字，接口异常或字段缺失时按 0 处理，避免模板显示 undefined
  const t = Number(metaData.value?.total || 0)
  // 大于 0 说明是新接口，直接返回，不必再遍历全量品牌分组数据
  if (t > 0) {
    // 后端统计值原样交给模板展示，导入新品牌后会自动变化
    return t
  }
  // 兜底：把 counts 各字母条数累加成总数，新接口缺 total 时也能显示
  return Object.values(counts.value).reduce((n, c) => n + Number(c || 0), 0)
})

// brandCount：各字母分区已载入条数之和，用于判断是否显示空态
const brandCount = computed<number>(() =>
  navLetters.reduce((n, l) => n + (sections.value[l]?.list_total || 0), 0)
)

// —— 热门轮播：每页 21 个（7 列 × 3 行），与一排 7 个的网格匹配，页高不变 ——
const HOT_PER_PAGE = 21
const hotPage = ref(0)
const hotPages = computed(() => Math.max(1, Math.ceil(hotBrands.value.length / HOT_PER_PAGE)))
// hotPagesList：把热门品牌按每页 18 个切成数组，轨道一次渲染一屏
const hotPagesList = computed<any[][]>(() => {
  const out: any[][] = []
  for (let i = 0; i < hotBrands.value.length; i += HOT_PER_PAGE) out.push(hotBrands.value.slice(i, i + HOT_PER_PAGE))
  return out
})
// hotGo：翻到下一页（step=1）或上一页（step=-1），到末尾绕回第一页
function hotGo(step: number) {
  const n = hotPages.value
  hotPage.value = (hotPage.value + step + n) % n
}
// hotPlay：启动自动轮播（每 4 秒翻一页）；已启动或只有一页时直接返回
function hotPlay() {
  if (hotTimer || hotPages.value < 2) return
  hotTimer = setInterval(() => hotGo(1), 4000)
}
// hotPause：清掉自动轮播定时器（鼠标移入暂停、组件卸载时调用）
function hotPause() {
  if (hotTimer) {
    clearInterval(hotTimer)
    hotTimer = null
  }
}
let hotTimer: ReturnType<typeof setInterval> | null = null
onMounted(hotPlay)
onBeforeUnmount(hotPause)

// initials：取公司名前两个字符做角标，万一某条没有图时兜底
function initials(name: string): string {
  const s = String(name || '').trim()
  return s ? s.slice(0, 2).toUpperCase() : '?'
}
/* 按首字母给分区/品牌上色，区分不同字母（对齐 test 站的颜色区分） */
const LETTER_COLORS = [
  '#0a6fd6', '#12b76a', '#f79009', '#7c5cd6', '#e5484d',
  '#0ea5b7', '#d946ef', '#f43f5e', '#2563eb', '#65a30d'
]
// letterColor：按字母在 navLetters 中的位置取一个主题色，非法字母兜底第一个颜色
function letterColor(l: string): string {
  // 在 navLetters 里找不到（如搜索态）按第一色处理
  const i = navLetters.indexOf(l)
  // 取模防止越界
  return LETTER_COLORS[(i < 0 ? 0 : i) % LETTER_COLORS.length]
}
</script>

<style scoped>
.bt-page {
  padding-top: 18px;
  padding-bottom: 40px;
}

/* 页头 */
.bt-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  padding: 6px 2px 20px;
}
/* 页头统计数字：沿用品牌专区的三列排版，但本页是浅底，数字改主色、分隔线用浅灰 */
.bt-head__stats {
  display: flex;
  align-items: stretch;
  margin: 0;
  padding: 0;
  list-style: none;
}
.bt-head__stats li {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 0 18px;
  border-left: 1px solid var(--c-line);
}
.bt-head__stats li:first-child {
  padding-left: 0;
  border-left: 0;
}
.bt-head__stats b {
  color: var(--c-accent);
  font-family: var(--font-mono);
  font-size: 24.5px;
  font-weight: 700;
  line-height: 1.1;
}
.bt-head__stats span {
  color: var(--c-label);
  font-size: 12.5px;
}
.bt-head__title {
  margin: 0;
  color: var(--c-ink);
  font-size: 26.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.bt-head__sub {
  margin: 8px 0 0;
  color: var(--c-label);
  font-size: 14px;
}
.bt-head__search {
  position: relative;
  display: flex;
  align-items: center;
  flex: 0 0 232px;
  width: 232px;
  height: 36px;
  padding: 0 12px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.bt-head__search:hover {
  border-color: #bcd6f0;
}
/* 聚焦态交给胶囊容器：边框转主色 + 4px 外环（与 AppHeader 的 .hd-search、分类页 .ct-search 同一套写法） */
.bt-head__search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.bt-head__search:focus-within svg {
  color: var(--c-accent);
}
.bt-head__search svg {
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
}
.bt-head__search input {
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
/* 输入框自身要清掉全局焦点环：main.css 的 .site input:focus-visible{outline:2px} 与
   token-bridge.css 的 .site input:focus{box-shadow:0 0 0 3px 淡蓝}，
   否则会在胶囊内部画出一圈贴边方框，正好顶到右侧清空按钮。
   本文件是 <style scoped>，选择器自带 [data-v-*]，特异性 (0,3,1) 压得过全局的 (0,2,1) */
.bt-head__search input:focus,
.bt-head__search input:focus-visible {
  outline: none;
  box-shadow: none;
}
.bt-head__search button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  cursor: pointer;
}
.bt-head__search button svg {
  width: 12px;
  height: 12px;
}

/* 热门推荐 */
.bt-hot {
  padding: 18px 20px 20px;
  margin-bottom: 18px;
  border-radius: var(--r-md);
  background: linear-gradient(135deg, #f3f8ff, #eef4ff);
  border: 1px solid var(--c-accent-soft);
}
.bt-hot__ttl {
  margin: 0 0 14px;
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
/* 热门轮播：每页 30 个 logo，桌面 10 列 × 3 行，窄屏 5 列 × 6 行 */
/* 上下左右各留 4px，避免卡片 hover 上浮时被裁掉 */
.bt-hot__viewport {
  overflow: hidden;
  padding: 4px;
  margin: -4px;
}
.bt-hot__track {
  display: flex;
  transition: transform 0.45s var(--ease, ease);
}
.bt-hot__page {
  display: grid;
  flex: 0 0 100%;
  /* 一排 7 个（轮播每页 7 列 × 3 行 = 21 个） */
  grid-template-columns: repeat(7, minmax(0, 1fr));
  grid-auto-rows: 104px;
  gap: 10px;
}
.bt-hot__card {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3px;
  border-radius: var(--r-sm);
  background: #fff;
  text-decoration: none;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
/* 用 width/height 100% 撑满卡片：max-width/max-height 只能缩小原图，小 logo 不会被放大 */
.bt-hot__card img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.bt-hot__card em {
  color: var(--c-accent);
  font-size: 14px;
  font-style: normal;
  font-weight: 700;
}
.bt-hot__card:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 24px rgba(10, 111, 214, 0.16);
}
.bt-hot__dots {
  display: flex;
  justify-content: center;
  gap: 6px;
  margin-top: 14px;
}
/* 圆点是 span，必须 inline-block 才吃宽高（button 默认就不是 inline） */
.bt-hot__dot {
  display: inline-block;
  width: 6px;
  height: 6px;
  padding: 0;
  border: 0;
  border-radius: 3px;
  background: var(--c-line);
  cursor: pointer;
  transition: width 0.2s ease, background 0.2s ease;
}
.bt-hot__dot.is-on {
  width: 18px;
  background: var(--c-accent);
}

/* 字母导航 + 搜索外壳：独占一行；吸顶、白底、阴影从 .bt-letters 移到这里，
   否则内层 nav 吸顶时会脱离外壳背景，滚动中搜索框与白底错位 */
.bt-bar {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px 12px;
  margin-bottom: 18px;
  border-radius: var(--r-md);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  backdrop-filter: saturate(1.6) blur(10px);
}
/* 字母排布：吃满剩余宽度；容器不够宽时字母自动换行，不会挤扁右侧搜索框 */
.bt-letters {
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.bt-letters__item {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.18s ease, color 0.18s ease;
}
.bt-letters__item:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.bt-letters__item.is-on {
  background: var(--c-accent);
  color: #fff;
}
.bt-letters__item.is-off {
  opacity: 0.35;
  pointer-events: none;
}

/* 品牌分区 */
.bt-sec {
  padding: 18px 20px 20px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
}
.bt-sec__ttl {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0 0 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
}
.bt-sec__letter {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: var(--r-sm);
  background: color-mix(in srgb, var(--lc, var(--c-accent)) 14%, #fff);
  color: var(--lc, var(--c-accent));
  font-size: 16.5px;
  font-weight: 800;
}
.bt-sec__count {
  color: var(--c-label);
  font-size: 13px;
}
.bt-sec__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 6px 14px;
}
.bt-brand {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 10px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 14px;
  text-decoration: none;
  transition: background 0.18s ease, color 0.18s ease;
}
/* 折叠操作条：右下角展开/收起箭头 + 左侧已显示计数 */
.bt-fold {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  padding: 14px 0 2px;
}
.bt-fold--all {
  justify-content: center;
}
.bt-fold__tip {
  color: var(--c-label);
  font-size: 13px;
}
/* 手动加载更多：低调的文字链接，不带边框，点击追加一批；请求中置灰 */
.bt-more__btn {
  padding: 0;
  border: 0;
  background: none;
  color: var(--c-accent);
  font-size: 13px;
  cursor: pointer;
  text-decoration: underline;
  text-underline-offset: 3px;
  transition: color 0.18s ease;
}
.bt-more__btn:hover:not(:disabled) {
  color: var(--c-accent);
  opacity: 0.8;
}
.bt-more__btn:disabled {
  color: var(--c-label);
  cursor: default;
  text-decoration: none;
}
.bt-fold__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  padding: 0;
  border: 1.5px solid var(--c-line);
  border-radius: 50%;
  background: #fff;
  color: var(--c-accent);
  cursor: pointer;
  transition: border-color 0.18s ease, background 0.18s ease, transform 0.2s ease;
}
.bt-fold__btn svg {
  width: 16px;
  height: 16px;
  transition: transform 0.2s ease;
}
.bt-fold__btn.is-up svg {
  transform: rotate(180deg);
}
.bt-fold__btn:hover {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
}
.bt-brand__dot {
  flex: 0 0 auto;
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--lc, var(--c-accent));
  opacity: 0.85;
}
/* 无外链品牌：link 为空时圆点改黄色，提醒该品牌暂无官网 */
.bt-brand__dot.is-off {
  background: #f5a623;
}
/* 无外链品牌：不给可点击的手型，避免用户点了没反应；href 也不渲染 */
.bt-brand.is-nolink {
  cursor: default;
}
.bt-brand.is-nolink:hover {
  background: transparent;
  color: var(--c-muted);
}
.bt-brand:hover {
  background: color-mix(in srgb, var(--lc, var(--c-accent)) 10%, #fff);
  color: var(--lc, var(--c-accent));
}
/* 公司名最长 59 字符（含中文括号），单行省略，避免把 minmax(240px) 的网格撑变形 */
.bt-brand__name {
  flex: 0 1 auto;
  min-width: 0;
  overflow: hidden;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.bt-brand__en {
  overflow: hidden;
  color: var(--c-label);
  font-size: 12.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.bt-brand:hover .bt-brand__en {
  color: inherit;
}
.bt-brand__num {
  margin-left: auto;
  padding: 0 8px;
  border-radius: var(--r-pill);
  background: color-mix(in srgb, var(--lc, var(--c-accent)) 12%, #fff);
  color: var(--lc, var(--c-accent));
  font-size: 11.5px;
  line-height: 1.7;
}
.bt-empty {
  padding: 60px 0;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}

@media (max-width: 760px) {
  /* 窄屏：搜索框掉到字母条下一行、占满整宽 */
  .bt-bar {
    flex-wrap: wrap;
  }
  .bt-head__search {
    flex: 1 1 100%;
    width: 100%;
  }
  /* 窄屏：统计条单独占一行，三项均分，避免和标题/搜索框挤在一起 */
  .bt-head__stats {
    width: 100%;
    justify-content: space-between;
  }
  .bt-head__stats li {
    padding: 0 12px;
  }
  .bt-head__title {
    font-size: 22.5px;
  }
  .bt-sec__grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .bt-letters__item {
    width: 26px;
    height: 26px;
    font-size: 13px;
  }
  .bt-hot__page {
    /* 窄屏降列：7 列的一半取 3 列 */
    grid-template-columns: repeat(3, minmax(0, 1fr));
    grid-auto-rows: 80px;
    gap: 8px;
  }
}
</style>
