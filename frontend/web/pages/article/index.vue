<template>
  <div class="ar-page">
    <div class="container ar-wrap">
      <!-- 页头：广告图铺满整个白框，栏目标题叠在图片上 -->
      <header class="ar-head">
        <img v-if="adImage" class="ar-head__bg" :src="adImage" alt="" @error="adFail = true" />
        <div class="ar-head__text">
          <h1 class="ar-head__title">新闻资讯</h1>
          <p class="ar-head__desc">行业动态、技术资料与企业消息，持续更新。</p>
        </div>
      </header>

      <!-- 分类标签：cid 的语义与旧版一致，0 表示全部 -->
      <nav class="ar-tabs" aria-label="资讯分类">
        <NuxtLink class="ar-tab" :class="{ 'is-active': !isAnn && cid === 0 }" to="/article">全部</NuxtLink>
        <!-- 商城公告：与行业新闻一样用查询参数做页内切换，不再跳独立页面 -->
        <NuxtLink class="ar-tab" :class="{ 'is-active': isAnn }" :to="{ path: '/article', query: { tab: 'announcements' } }">商城公告</NuxtLink>
        <NuxtLink
          v-for="c in clist"
          :key="c.id"
          class="ar-tab"
          :class="{ 'is-active': !isAnn && cid === c.id }"
          :to="`/article?cid=${c.id}`"
        >{{ c.name }}</NuxtLink>
      </nav>

      <div class="ar-layout" :class="{ 'is-single': isAnn }">
        <!-- 主栏：商城公告标签与资讯列表二选一，各自内部再分骨架/失败/空态/正常 -->
        <main class="ar-main">
          <!-- 商城公告：页内标签，数据走公告接口 -->
          <template v-if="isAnn">
            <div v-if="aloading" class="ar-skeleton">
              <div v-for="i in 5" :key="i" class="ar-ann-skeleton" />
            </div>

            <template v-else-if="afailed">
              <div class="ar-state">
                <p class="ar-state__title">公告暂时加载失败</p>
                <p class="ar-state__desc">请稍后刷新页面重试。</p>
                <button class="ar-state__btn" type="button" @click="void loadAnn()">重新加载</button>
              </div>
            </template>

            <template v-else-if="!alist.length">
              <div class="ar-state">
                <p class="ar-state__title">暂无公告</p>
                <p class="ar-state__desc">平台动态、系统维护与活动通知会在这里发布。</p>
              </div>
            </template>

            <template v-else>
              <!-- 公告列表：标题优先，日期右侧弱化 -->
              <div class="ar-annlist">
                <article v-for="a in alist" :key="a.id" class="ar-annitem">
                  <NuxtLink class="ar-annlink" :to="`/promo/announcements/${a.id}`">
                    <span class="ar-annmain">
                      <span class="ar-anntitle">
                        <em v-if="a.is_top" class="ar-badge">置顶</em>
                        <span class="ar-annname" :title="a.title">{{ a.title }}</span>
                      </span>
                      <span v-if="a.summary" class="ar-annsum">{{ a.summary }}</span>
                    </span>
                    <time class="ar-anndate">{{ dateOf(a.create_time) }}</time>
                  </NuxtLink>
                </article>
              </div>

              <nav v-if="annoLastPage > 1" class="ar-pager" aria-label="分页">
                <button class="ar-pager__btn" type="button" :disabled="page <= 1" @click="go(page - 1)">上一页</button>
                <NuxtLink
                  v-for="p in pageList"
                  :key="p"
                  class="ar-pager__num"
                  :class="{ 'is-active': p === page }"
                  :to="{ query: { ...route.query, page: p } }"
                >{{ p }}</NuxtLink>
                <button class="ar-pager__btn" type="button" :disabled="page >= annoLastPage" @click="go(page + 1)">下一页</button>
              </nav>
            </template>
          </template>

          <template v-else-if="loading">
            <div class="ar-skeleton">
              <div v-for="i in 5" :key="i" class="ar-skeleton__row">
                <div class="ar-skeleton__thumb"></div>
                <div class="ar-skeleton__lines">
                  <span></span>
                  <span></span>
                  <span></span>
                </div>
              </div>
            </div>
          </template>

          <template v-else-if="failed">
            <div class="ar-state">
              <p class="ar-state__title">资讯暂时加载失败</p>
              <p class="ar-state__desc">请稍后刷新页面重试。</p>
              <button class="ar-state__btn" type="button" @click="void load()">重新加载</button>
            </div>
          </template>

          <template v-else-if="!list.length">
            <div class="ar-state">
              <p class="ar-state__title">暂无相关资讯</p>
              <p class="ar-state__desc">换个分类或关键词看看。</p>
              <NuxtLink class="ar-state__btn" to="/article">查看全部资讯</NuxtLink>
            </div>
          </template>

          <template v-else>
            <!-- 资讯统一按单列词条展示：左侧封面，右侧标题、摘要与元信息 -->
            <div class="ar-list">
              <article v-for="l in list" :key="l.id" class="ar-entry">
                <NuxtLink class="ar-entry__pic" :to="`/article/${l.id}`">
                  <img :src="picOf(l)" :alt="l.title" loading="lazy" @error="markImgFail(l.id)" />
                </NuxtLink>
                <div class="ar-entry__body">
                  <div class="ar-entry__labels">
                    <span v-if="l.pos == 1" class="ar-badge">置顶</span>
                    <span v-if="cateName(l.cate_id)" class="ar-entry__cate">{{ cateName(l.cate_id) }}</span>
                  </div>
                  <h2 class="ar-entry__title">
                    <NuxtLink :to="`/article/${l.id}`">{{ l.title }}</NuxtLink>
                  </h2>
                  <p v-if="l.desc" class="ar-entry__desc">{{ l.desc }}</p>
                  <div class="ar-meta">
                    <time>{{ l.create_time }}</time>
                    <span>阅读 <span class="num">{{ l.views }}</span></span>
                  </div>
                </div>
              </article>
            </div>

            <!-- 分页：继续用 page 查询参数，保留 cid 与 word -->
            <nav v-if="lastPage > 1" class="ar-pager" aria-label="分页">
              <button class="ar-pager__btn" type="button" :disabled="page <= 1" @click="go(page - 1)">上一页</button>
              <NuxtLink
                v-for="p in pageList"
                :key="p"
                class="ar-pager__num"
                :class="{ 'is-active': p === page }"
                :to="{ query: { ...route.query, page: p } }"
              >{{ p }}</NuxtLink>
              <button class="ar-pager__btn" type="button" :disabled="page >= lastPage" @click="go(page + 1)">下一页</button>
            </nav>
          </template>
        </main>

        <!-- 侧栏：搜索、热门榜与最新发布，桌面端随页面滚动吸附；公告标签下隐藏 -->
        <aside v-if="!isAnn" class="ar-side">
          <section class="ar-search">
            <label class="ar-search__label" for="ar-search-input">站内搜索</label>
            <div class="ar-search__box" :class="{ 'is-focus': searchFocus }">
              <input
                id="ar-search-input"
                v-model="word"
                class="ar-search__input"
                type="text"
                placeholder="输入标题关键词"
                @focus="searchFocus = true"
                @blur="searchFocus = false"
                @keyup.enter="search"
              />
              <button class="ar-search__btn" type="button" @click="search">搜索</button>
            </div>
          </section>

          <section class="ar-sideblock">
            <h2 class="ar-sideblock__title">热门资讯</h2>
            <ol v-if="hlist.length" class="ar-rank">
              <li v-for="(s, i) in hlist.slice(0, 6)" :key="s.id" class="ar-rank__item">
                <span class="ar-rank__no" :class="{ 'is-top': i < 3 }">{{ i + 1 }}</span>
                <NuxtLink class="ar-rank__link" :to="`/article/${s.id}`" :title="s.title">{{ s.title }}</NuxtLink>
              </li>
            </ol>
            <p v-else class="ar-sideblock__empty">暂无数据</p>
          </section>

          <section class="ar-sideblock">
            <h2 class="ar-sideblock__title">最新发布</h2>
            <ol v-if="nlist.length" class="ar-latest">
              <li v-for="s in nlist.slice(0, 6)" :key="s.id" class="ar-latest__item">
                <NuxtLink class="ar-latest__link" :to="`/article/${s.id}`" :title="s.title">{{ s.title }}</NuxtLink>
              </li>
            </ol>
            <p v-else class="ar-sideblock__empty">暂无数据</p>
          </section>
        </aside>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 本页只用站点设计令牌与自有类名，不再加载旧主题 news.css / gong.css
// 取当前路由，用于读取分类、页码和关键词参数
const route = useRoute()
// 取路由实例，用于切页与提交搜索
const router = useRouter()
// 是否处于「商城公告」标签：query.tab=announcements 表示页内切到公告，而不是跳独立页面
const isAnn = computed(() => route.query.tab === 'announcements')
// 当前分类，0 表示全部分类
const cid = computed(() => Number(route.query.cid || 0))
// 当前页码，缺省为第一页
const page = computed(() => Number(route.query.page || 1))
// 搜索框内容，与 word 查询参数双向同步
const word = ref(String(route.query.word || ''))
// 搜索框是否聚焦，焦点环画在容器上而不是 input 上
const searchFocus = ref(false)
// 列表是否正在加载，用于显示骨架屏
const loading = ref(false)
// 接口是否失败，用来区分加载失败和真的没有数据
const failed = ref(false)
// 占位封面图，接口没返回封面或图片 404 时使用
const noPic = '/statics/home/default/image/no-pic.jpg'
// 默认广告图，后台未配置广告位时使用
const defaultAd = '/statics/home/default/image/new.jpg'
// 分类列表，来自列表接口
const clist = ref<any[]>([])
// 当前页的资讯列表
const list = ref<any[]>([])
// 热门榜数据
const hlist = ref<any[]>([])
// 最新发布数据
const nlist = ref<any[]>([])
// 广告位数据，保留原有接口字段
const adv = ref<any[]>([])
// 总页数，决定分页器是否显示
const lastPage = ref(1)
// 公告列表数据，公告标签下使用
const alist = ref<any[]>([])
// 公告总页数，控制公告分页器是否出现
const annoLastPage = ref(1)
// 公告是否正在加载，用于显示骨架屏
const aloading = ref(false)
// 公告接口是否失败，区分加载失败和暂无公告
const afailed = ref(false)
// 广告图是否加载失败，失败后回退默认图
const adFail = ref(false)
// 每条资讯封面的失败标记，key 为文章 id
const imgFail = ref<Record<number, boolean>>({})
// 广告图地址优先取后台配置，失败后回退默认图
const adImage = computed(() => (!adFail.value && adv.value[0]?.pic) || defaultAd)
// 计算分页器上显示的页码，最多展示 7 个连续页码
const pageList = computed<number[]>(() => {
  // 公告标签用公告总页数，其余标签用资讯总页数；至少为 1 避免算出空数组
  const last = (isAnn.value ? annoLastPage.value : lastPage.value) || 1
  // 当前页码，接口可能返回超出范围的页码
  const cur = page.value
  // 先以当前页往前留 3 页，让当前页靠左显示
  let start = Math.max(1, cur - 3)
  // 结束页不能超过总页数
  const end = Math.min(last, start + 6)
  // 再以结束页反推起始页，靠近末页时保持 7 个页码宽度
  start = Math.max(1, end - 6)
  // 存放最终页码的数组
  const arr: number[] = []
  // 从起始页循环到结束页
  for (let i = start; i <= end; i++) {
    // 每轮把当前页码放进数组
    arr.push(i)
  }
  // 返回给分页器渲染
  return arr
})
// 根据分类 id 找到分类名，列表接口只返回 cate_id 不返回名称
function cateName(id: number): string {
  // 在分类表里查找同 id 的分类
  const c = clist.value.find((x: any) => Number(x.id) === Number(id))
  // 找不到时返回空串，模板用 v-if 隐藏标签
  return c?.name || ''
}
// 根据封面失败标记返回实际展示的图片地址
function picOf(item: any): string {
  // 这张图加载失败过，直接返回占位图
  if (imgFail.value[item.id]) return noPic
  // 正常情况用接口返回的封面图
  return item.img || noPic
}
// 图片 404 时记住失败状态，让模板换成占位图
function markImgFail(id: number) {
  // 写入响应式对象，触发对应图片重新计算地址
  imgFail.value[id] = true
}
// 加载列表数据，SSR 首屏与客户端切页共用同一套逻辑
async function load() {
  // 每次请求前打开骨架屏
  loading.value = true
  // 每次请求前清掉上次的失败提示
  failed.value = false
  // 调列表接口，参数与旧版完全一致
  try {
    // 请求资讯列表，cid 为 0 表示全部分类
    const d = await apiGet<any>('/api/article/index', { cid: cid.value, page: page.value, word: word.value })
    // 分类标签直接来自接口，保持筛选口径不变
    clist.value = d.clist || []
    // 分页数据藏在接口的 list.data 里
    list.value = d.list?.data || []
    // 总页数决定分页器是否出现
    lastPage.value = d.list?.last_page || 1
    // 热门榜取接口返回的前几条
    hlist.value = d.hlist || []
    // 最新发布取接口返回的前几条
    nlist.value = d.nlist || []
    // 广告位数据保留，供顶部通栏使用
    adv.value = d.adv || []
  } catch {
    // 接口异常时清空列表，避免展示上一次筛选的结果
    list.value = []
    // 标记失败态，模板显示加载失败而不是暂无数据
    failed.value = true
  } finally {
    // 无论成功失败都关闭骨架屏
    loading.value = false
  }
}
// dateOf：把接口返回的日期时间字符串截成 YYYY-MM-DD，公告列表只显示到天
function dateOf(v: any): string {
  // 先转字符串，防止接口返回 null/数字时截取出错
  const s = String(v || '')
  // 至少 10 位才算有效日期，否则返回空串不显示
  return s.length >= 10 ? s.slice(0, 10) : ''
}
// loadAnn：切到商城公告标签时加载公告列表；页码沿用 route.query.page，与公告独立页口径一致
async function loadAnn() {
  // 请求前打开骨架屏
  aloading.value = true
  // 请求前清掉上次的失败提示
  afailed.value = false
  try {
    // 公告接口每页 10 条
    const d = await apiGet<any>('/api/webAnnouncement/index', { page: page.value, pageSize: 10 })
    // 写回公告列表，接口没返回给空数组
    alist.value = d.list || []
    // 写回总页数，接口没给时按 1 页兜底
    annoLastPage.value = Number(d.total_pages || 1)
  } catch {
    // 失败时清空列表，避免展示上一次的旧数据
    alist.value = []
    // 标记失败态，模板显示重新加载按钮
    afailed.value = true
  } finally {
    // 无论成功失败都关闭骨架屏
    aloading.value = false
  }
}
// 切页时保留原有查询参数，只替换页码
function go(p: number) {
  // 当前生效的总页数：公告标签用公告总页数，其余用资讯总页数
  const last = (isAnn.value ? annoLastPage.value : lastPage.value) || 1
  // 越界页码直接忽略，防止接口返回空列表
  if (p < 1 || p > last) return
  // 用新页码生成路由，cid 与 word 从当前路由继承
  router.push({ query: { ...route.query, page: p } })
  // 切页后回到列表顶部，避免停在上一页底部
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}
// 提交搜索时清掉旧页码，从第一页开始展示结果
function search() {
  // 路径保持 /article，避免生成新路由
  router.push({
    // 查询里只放关键词，旧 page 参数自然被丢弃
    query: { word: word.value }
  })
}
// 页面标题沿用旧版，避免 SEO 波动
useHead({ title: '文章资讯 - 电子元器件之家' })
// SSR 首屏先拉资讯：分类标签（行业新闻等）和侧栏数据都要靠它，公告标签也要用它渲染顶部胶囊
await load()
// 首屏直接落在公告标签时再补拉公告列表
if (isAnn.value) await loadAnn()
// 路由查询变化后重新取数，覆盖标签切换、分类、搜索和分页
watch(
  // 只监听 query，避免 hash 变化触发多余请求
  () => route.query,
  () => {
    // 同步搜索框，防止浏览器后退时输入框与结果不一致
    word.value = String(route.query.word || '')
    // 公告标签切公告数据，其余标签切资讯数据
    if (isAnn.value) void loadAnn()
    else void load()
  }
)
</script>

<style scoped>
/* ---------- 页面骨架 ---------- */
.ar-page {
  padding-bottom: 56px;
  background: var(--c-bg);
  color: var(--c-ink-2);
}
.ar-wrap {
  padding-top: 24px;
}

/* ---------- 页头 ---------- */
.ar-head {
  position: relative;
  isolation: isolate;
  display: flex;
  align-items: center;
  min-height: 132px;
  overflow: hidden;
  padding: 22px 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ar-head__bg {
  position: absolute;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ar-head::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, rgba(11, 31, 51, 0.62) 0%, rgba(11, 31, 51, 0.32) 30%, rgba(11, 31, 51, 0) 62%);
  pointer-events: none;
}
.ar-head__text {
  position: relative;
  z-index: 1;
}
.ar-head__title {
  margin: 0 0 8px;
  color: var(--c-card);
  font-size: var(--fs-xl);
  font-weight: 700;
  line-height: 1.3;
  letter-spacing: -0.02em;
  text-shadow: 0 2px 10px rgba(11, 31, 51, 0.5);
}
.ar-head__desc {
  margin: 0;
  color: var(--c-dark-ink);
  font-size: var(--fs-sm);
  line-height: 1.6;
  text-shadow: 0 1px 6px rgba(11, 31, 51, 0.55);
}

/* ---------- 分类标签 ---------- */
.ar-tabs {
  display: flex;
  gap: 8px;
  margin: 20px 0 22px;
  padding-bottom: 4px;
  overflow-x: auto;
  scrollbar-width: none;
  white-space: nowrap;
}
.ar-tabs::-webkit-scrollbar {
  display: none;
}
.ar-tab {
  flex: 0 0 auto;
  padding: 8px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: var(--fs-sm);
  text-decoration: none;
  transition: var(--ease);
}
.ar-tab:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ar-tab.is-active {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: var(--c-card);
  font-weight: 600;
}

/* ---------- 两栏布局 ---------- */
.ar-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 24px;
  align-items: start;
}
/* 公告标签没有侧栏，切回单列避免右侧留空 */
.ar-layout.is-single {
  grid-template-columns: minmax(0, 1fr);
}
.ar-main {
  min-width: 0;
}

/* ---------- 单列词条列表 ---------- */
.ar-list {
  padding: 0 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ar-entry {
  display: grid;
  grid-template-columns: 168px minmax(0, 1fr);
  gap: 20px;
  padding: 20px 0;
  border-bottom: 1px solid var(--c-line-2);
}
.ar-entry:last-child {
  border-bottom: 0;
}
.ar-entry__pic {
  display: block;
  overflow: hidden;
  aspect-ratio: 16 / 10;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
}
.ar-entry__pic img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.35s ease;
}
.ar-entry:hover .ar-entry__pic img {
  transform: scale(1.03);
}
.ar-entry__body {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  min-width: 0;
}
.ar-entry__labels {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 8px;
}
.ar-badge {
  padding: 2px 10px;
  border-radius: var(--r-xs);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: var(--fs-xs);
  font-weight: 600;
}
.ar-entry__cate {
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.ar-entry__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
  line-height: 1.5;
}
.ar-entry__title a,
.ar-rank__link,
.ar-latest__link {
  color: inherit;
  text-decoration: none;
  transition: color 0.2s ease;
}
.ar-entry__title a:hover,
.ar-rank__link:hover,
.ar-latest__link:hover {
  color: var(--c-accent);
}
.ar-entry__desc {
  display: -webkit-box;
  overflow: hidden;
  margin: 0 0 12px;
  color: var(--c-muted);
  font-size: var(--fs-sm);
  line-height: 1.7;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
}
.ar-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: auto;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.ar-meta .num {
  font-variant-numeric: tabular-nums;
}

/* ---------- 商城公告列表（页内标签） ---------- */
.ar-annlist {
  padding: 0 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ar-annitem + .ar-annitem {
  border-top: 1px dashed var(--c-line-2);
}
.ar-annlink {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 18px 0;
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
.ar-annmain {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}
.ar-anntitle {
  display: flex;
  align-items: center;
  gap: 7px;
  min-width: 0;
}
.ar-anntitle .ar-badge {
  flex: 0 0 auto;
  font-style: normal;
}
.ar-annname {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.5;
  white-space: nowrap;
  text-overflow: ellipsis;
  transition: var(--ease);
}
.ar-annlink:hover .ar-annname {
  color: var(--c-accent);
}
.ar-annsum {
  overflow: hidden;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 1.6;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ar-anndate {
  flex: 0 0 auto;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12px;
}
.ar-ann-skeleton {
  height: 58px;
  border-radius: var(--r-xs);
  background: linear-gradient(100deg, var(--c-line-2) 20%, var(--c-bg) 42%, var(--c-line-2) 64%);
  background-size: 220% 100%;
  animation: ar-shimmer 1.4s ease-in-out infinite;
}
.ar-ann-skeleton + .ar-ann-skeleton {
  margin-top: 10px;
}

/* ---------- 分页 ---------- */
.ar-pager {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 8px;
  margin-top: 28px;
}
.ar-pager__btn,
.ar-pager__num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 38px;
  height: 38px;
  padding: 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: var(--fs-xs);
  text-decoration: none;
  transition: var(--ease);
}
.ar-pager__btn:not(:disabled):hover,
.ar-pager__num:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ar-pager__btn:disabled {
  color: var(--c-label);
  cursor: not-allowed;
}
.ar-pager__num.is-active {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: var(--c-card);
  font-weight: 600;
}

/* ---------- 侧栏 ---------- */
.ar-side {
  position: sticky;
  top: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}
.ar-search {
  padding: 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.ar-search__label {
  display: block;
  margin-bottom: 10px;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 600;
}
.ar-search__box {
  display: flex;
  align-items: center;
  gap: 6px;
  height: 42px;
  padding: 0 4px 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.ar-search__box.is-focus {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.12);
}
.ar-search__box .ar-search__input:focus,
.ar-search__box .ar-search__input:focus-visible {
  outline: none;
  box-shadow: none;
}
.ar-search__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  border: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
}
.ar-search__input::placeholder {
  color: var(--c-label);
}
.ar-search__btn {
  flex: 0 0 auto;
  height: 34px;
  padding: 0 16px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: var(--c-card);
  font-size: var(--fs-xs);
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s ease;
}
.ar-search__btn:hover {
  background: var(--c-accent-dark);
}
.ar-sideblock {
  padding: 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.ar-sideblock__title {
  margin: 0 0 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.ar-sideblock__empty {
  margin: 0;
  color: var(--c-label);
  font-size: var(--fs-xs);
  text-align: center;
}
.ar-rank,
.ar-latest {
  margin: 0;
  padding: 0;
  list-style: none;
}
.ar-rank__item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 7px 0;
}
.ar-rank__no {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 22px;
  height: 22px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-family: var(--font-mono);
  font-size: var(--fs-xs);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  line-height: 1;
}
.ar-rank__no.is-top {
  background: linear-gradient(135deg, var(--c-price-soft), var(--c-warn-soft));
  color: var(--c-price);
  font-weight: 700;
}
.ar-rank__link,
.ar-latest__link {
  display: -webkit-box;
  overflow: hidden;
  font-size: var(--fs-xs);
  line-height: 1.6;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
}
.ar-latest__item {
  padding: 7px 0;
}

/* ---------- 骨架与空态 ---------- */
.ar-skeleton {
  padding: 0 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
}
.ar-skeleton__row {
  display: grid;
  grid-template-columns: 168px minmax(0, 1fr);
  gap: 20px;
  padding: 20px 0;
  border-bottom: 1px solid var(--c-line-2);
}
.ar-skeleton__row:last-child {
  border-bottom: 0;
}
.ar-skeleton__thumb,
.ar-skeleton__lines span {
  border-radius: var(--r-xs);
  background: linear-gradient(100deg, var(--c-line-2) 20%, var(--c-bg) 42%, var(--c-line-2) 64%);
  background-size: 220% 100%;
  animation: ar-shimmer 1.4s ease-in-out infinite;
}
.ar-skeleton__thumb {
  aspect-ratio: 16 / 10;
  border-radius: var(--r-sm);
}
.ar-skeleton__lines {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 12px;
}
.ar-skeleton__lines span {
  display: block;
  height: 14px;
}
.ar-skeleton__lines span:first-child {
  width: 62%;
  height: 20px;
}
.ar-skeleton__lines span:last-child {
  width: 32%;
}
@keyframes ar-shimmer {
  from { background-position: 120% 0; }
  to { background-position: -100% 0; }
}
.ar-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 80px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  text-align: center;
}
.ar-state__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.ar-state__desc {
  margin: 0 0 22px;
  color: var(--c-muted);
  font-size: var(--fs-sm);
}
.ar-state__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 38px;
  padding: 0 24px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: var(--c-card);
  font-size: var(--fs-sm);
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.2s ease;
}
.ar-state__btn:hover {
  background: var(--c-accent-dark);
}

/* ---------- 响应式 ---------- */
@media (max-width: 1080px) {
  .ar-layout {
    grid-template-columns: minmax(0, 1fr);
  }
  .ar-side {
    position: static;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .ar-wrap {
    padding-top: 16px;
  }
  .ar-head {
    min-height: 104px;
    padding: 18px;
  }
  .ar-head::after {
    background: linear-gradient(90deg, rgba(11, 31, 51, 0.68) 0%, rgba(11, 31, 51, 0.42) 58%, rgba(11, 31, 51, 0.05) 100%);
  }
  .ar-list,
  .ar-skeleton,
  .ar-annlist {
    padding: 0 14px;
  }
  .ar-annlink {
    gap: 10px;
    padding: 14px 0;
  }
  .ar-annname {
    font-size: 14px;
  }
  .ar-annsum {
    display: none;
  }
  .ar-entry,
  .ar-skeleton__row {
    grid-template-columns: 104px minmax(0, 1fr);
    gap: 12px;
    padding: 14px 0;
  }
  .ar-entry__title {
    font-size: var(--fs-sm);
  }
  .ar-entry__desc {
    margin-bottom: 8px;
  }
  .ar-meta {
    gap: 10px;
  }
  .ar-side {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (prefers-reduced-motion: reduce) {
  .ar-entry__pic img {
    transition: none;
  }
  .ar-ann-skeleton {
    animation: none;
  }
  .ar-skeleton__thumb,
  .ar-skeleton__lines span {
    animation: none;
  }
}
</style>
