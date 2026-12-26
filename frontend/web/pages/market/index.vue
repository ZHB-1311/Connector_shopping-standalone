<template>
  <div class="pr-page">
    <div class="pr-bar">
      <div class="container pr-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="pr-bar__sep">&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span class="pr-bar__sep">&gt;</span>
        <span class="pr-bar__cur">{{ activeTab === 'supply' ? '最新供应' : '求购需求' }}</span>
      </div>
    </div>

    <div class="container pr-wrap">
      <header class="pr-top">
        <!-- 页签：写进 URL 的 tab 参数，刷新和后退都能保持当前口径 -->
        <div class="pr-top__tabs">
          <button class="pr-top__tab" :class="{ 'is-on': activeTab === 'purchase' }" type="button" @click="switchTab('purchase')">
            求购需求 <span v-if="!loading && activeTab === 'purchase'" class="pr-top__badge">{{ total }}</span>
          </button>
          <button class="pr-top__tab" :class="{ 'is-on': activeTab === 'supply' }" type="button" @click="switchTab('supply')">
            最新供应 <span v-if="!loading && activeTab === 'supply'" class="pr-top__badge">{{ total }}</span>
          </button>
        </div>
        <form class="pr-srh" @submit.prevent="applyFilter">
          <svg class="pr-srh__icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8" />
            <path d="m15.5 15.5 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
          </svg>
          <input v-model.trim="form.keyword" class="pr-srh__input" type="text" :placeholder="activeTab === 'supply' ? '搜索供应标题 / 描述 / 型号 / 品牌' : '搜索标题 / 商品名 / 品牌 / 型号'" />
          <button class="pr-srh__btn" type="submit">搜索</button>
        </form>
        <NuxtLink v-if="activeTab === 'purchase'" class="pr-cta" to="/purchase/publish">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5v13M5.5 12h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          发布采购需求
        </NuxtLink>
        <NuxtLink v-else class="pr-cta" to="/purchase/publish?type=supply">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5v13M5.5 12h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          发布供应需求
        </NuxtLink>
      </header>

      <!-- 主体两栏：左侧 4 列商品风格卡片 + 右侧按发布时间排序的排行榜 -->
      <div class="pr-layout">
        <div class="pr-main">
          <div v-if="error" class="pr-empty">加载失败，请稍后重试</div>
          <!-- 商品卡片风格：上图下内容，每行 4 张，整卡可点进详情 -->
          <div v-else-if="list.length" class="pr-cards">
            <article v-for="p in list" :key="p.id" class="pr-card">
              <NuxtLink class="pr-card__link" :to="cardLink(p)" target="_blank">
                <!-- 上方图片区 -->
                <div class="pr-card__pic">
                  <img v-if="cardImage(p)" :src="cardImage(p)" :alt="cardLines(p)[0] || '供应求购图片'" loading="lazy" />
                  <span v-else class="pr-card__noimg">暂无图片</span>
                  <span class="pr-card__tag">{{ activeTab === 'supply' ? '供应' : '求购' }}</span>
                </div>
                <!-- 下方内容区 -->
                <div class="pr-card__bd">
                  <div class="pr-card__info">
                    <div v-for="(line, i) in cardLines(p)" :key="i" class="pr-card__line">{{ line }}</div>
                  </div>
                  <div class="pr-card__foot">
                    <span class="pr-card__user">
                      <span class="pr-card__avatar"><img :src="AVATAR_URL" alt="" /></span>
                      <span class="pr-card__name">{{ cardName(p) }}</span>
                    </span>
                    <span class="pr-card__date">{{ cardDate(p) }}</span>
                  </div>
                </div>
              </NuxtLink>
              <!-- 自己的求购给一个管理入口，放在右上角不挡住图片与文字 -->
              <NuxtLink v-if="activeTab === 'purchase' && p.is_owner" class="pr-card__manage" to="/user/market/purchase">管理</NuxtLink>
            </article>
          </div>
          <div v-else class="pr-empty">{{ loading ? '加载中…' : (activeTab === 'supply' ? '暂无供应信息' : '暂无开放的求购需求') }}</div>
        </div>

        <!-- 右侧排行榜：按发布时间倒序展示前 12 条 -->
        <aside class="pr-rank">
          <div class="pr-rank__hd">
            <h2 class="pr-rank__ttl">最新发布榜</h2>
            <span class="pr-rank__sub">{{ activeTab === 'supply' ? '供应' : '求购' }}</span>
          </div>
          <ol v-if="rankList.length" class="pr-rank__list">
            <li v-for="(item, idx) in rankList" :key="item.id" class="pr-rank__item">
              <NuxtLink class="pr-rank__link" :to="cardLink(item)" target="_blank">
                <span class="pr-rank__num" :class="{ 'is-top': idx < 3 }">{{ idx + 1 }}</span>
                <span class="pr-rank__thumb">
                  <img v-if="cardImage(item)" :src="cardImage(item)" :alt="cardLines(item)[0] || ''" loading="lazy" />
                  <span v-else class="pr-rank__noimg">无图</span>
                </span>
                <span class="pr-rank__meta">
                  <span class="pr-rank__name">{{ cardLines(item)[0] || item.title || '查看详情' }}</span>
                  <span class="pr-rank__date">{{ cardDate(item) }}</span>
                </span>
              </NuxtLink>
            </li>
          </ol>
          <div v-else class="pr-rank__empty">暂无排行数据</div>
        </aside>
      </div>

      <footer v-if="lastPage > 1" class="pr-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </div>
  </div>
</template>

<script setup lang="ts">
import { apiGet } from '~/composables/useApi'

// AVATAR_URL：卡片默认头像，指向 public/img 下的本地 svg，不依赖外部站点
const AVATAR_URL = '/img/avatar-default.svg'
// route：读取 URL 上的 page / tab / 搜索条件，保证刷新不丢状态
const route = useRoute()
// router：切换页签、翻页、搜索时改写 URL 参数
const router = useRouter()
// page：当前页码，从 URL 的 page 参数取，非法值兜底为 1
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
// list：当前页的数据列表
const list = ref<any[]>([])
// total：当前页签下的总条数
const total = ref(0)
// lastPage：总页数，用于分页组件
const lastPage = ref(1)
// loading：是否正在请求，控制「加载中…」和数字角标显示
const loading = ref(false)
// error：接口是否失败，失败时显示提示块
const error = ref(false)
// activeTab：当前页签，默认「求购需求」；URL 带 ?tab=supply 时为「最新供应」，刷新/后退都能保持状态
const activeTab = computed(() => (route.query.tab === 'supply' ? 'supply' : 'purchase'))

// form：搜索表单，初始值从 URL 参数回填
const form = reactive({
  // 关键词
  keyword: String(route.query.keyword || ''),
  // 分类 id
  cid: String(route.query.cid || ''),
  // 成色要求
  condition: String(route.query.condition || ''),
  // 预算下限
  budget_min: String(route.query.budget_min || ''),
  // 预算上限
  budget_max: String(route.query.budget_max || ''),
  // 起始日期
  date_from: String(route.query.date_from || ''),
  // 结束日期
  date_to: String(route.query.date_to || ''),
  // 排序方式，默认最新
  sort: String(route.query.sort || 'new')
})

// load：按当前页签取数；求购走 /api/webPurchase/index，供应走 /api/webSupply/search（只有它支持关键词）
async function load() {
  // 打开加载态，页面显示「加载中…」并隐藏数字角标
  loading.value = true
  // 每次请求前把错误标记复位
  error.value = false
  // 用 try/catch 兜住接口异常，避免整页白屏
  try {
    // 两个接口共用分页参数，limit 20 与原页面一致
    const params: any = { page: page.value, limit: 20 }
    // 供应页签：搜索词和分类映射到搜索接口的参数名
    if (activeTab.value === 'supply') {
      // 关键词非空才传，命中范围是 标题/描述/型号/品牌
      if (form.keyword) params.keyword = form.keyword
      // 页面统一用 cid，搜索接口认的是 category_id
      if (form.cid) params.category_id = form.cid
      // search 接口返回扁平的 total / list / pages
      const d: any = await apiGet('/api/webSupply/search', params)
      // 列表可能是数组或分页对象，两种结构都兼容
      list.value = Array.isArray(d.list) ? d.list : (d.list?.data || [])
      // 总数取 total
      total.value = Number(d.total || 0)
      // 末页取 pages（不是 last_page）
      lastPage.value = Number(d.pages || 1)
    } else {
      // 求购页签沿用原筛选字段
      for (const [k, v] of Object.entries(form)) {
        // 空值不传给后端
        if (v !== '') params[k] = v
      }
      // 求购接口返回扁平的 list / total / last_page
      const d: any = await apiGet('/api/webPurchase/index', params)
      // 写入求购列表
      list.value = d.list || []
      // 写入求购总数
      total.value = Number(d.total || 0)
      // 写入求购末页
      lastPage.value = d.last_page || 1
    }
  } catch {
    // 请求失败显示错误块并清空旧数据
    error.value = true
    // 清空列表
    list.value = []
  } finally {
    // 无论成功失败都关闭加载态
    loading.value = false
  }
}

// applyFilter：点搜索时提交表单；保留当前页签，搜索后回到第 1 页
function applyFilter() {
  // 先准备空 query，只放非空筛选条件
  const query: any = {}
  // 遍历表单字段拼 URL 参数
  for (const [k, v] of Object.entries(form)) {
    // 空值和默认的 sort=new 都不进 URL
    if (v !== '' && !(k === 'sort' && v === 'new')) query[k] = v
  }
  // 搜索强制回到第一页
  query.page = 1
  // 供应页签要带上 tab，否则搜索后被打回求购
  if (activeTab.value === 'supply') query.tab = 'supply'
  // 跳回本页，watch(route.query) 会自动重新取数
  router.push({ path: '/market', query })
}
// resetFilter：清空筛选；保留当前页签
function resetFilter() {
  // 搜索词清空
  form.keyword = ''
  // 分类清空
  form.cid = ''
  // 成色清空
  form.condition = ''
  // 预算下限清空
  form.budget_min = ''
  // 预算上限清空
  form.budget_max = ''
  // 起始日期清空
  form.date_from = ''
  // 结束日期清空
  form.date_to = ''
  // 排序恢复默认「最新」
  form.sort = 'new'
  // 供应页签只保留 tab=supply，求购页签回到无参地址
  router.push({ path: '/market', query: activeTab.value === 'supply' ? { tab: 'supply' } : {} })
}
// go：点分页时翻页；越界直接忽略，翻完滚回顶部
function go(p: number) {
  // 页码小于 1 或超过末页都不处理
  if (p < 1 || p > lastPage.value) return
  // 把新页码写进 URL，保留其它参数
  router.push({ query: { ...route.query, page: p } })
  // 只在浏览器端滚到顶部，SSR 没有 window
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

// switchTab：点顶部页签时切换口径；写进 URL 便于刷新/后退，并重置到第 1 页
function switchTab(tab: 'purchase' | 'supply') {
  // 点当前页签直接返回，避免无意义刷新
  if (tab === activeTab.value) return
  // 复制现有查询参数，保留搜索词等条件
  const query: any = { ...route.query }
  // 切换后回到第一页
  query.page = 1
  // 供应页签写入 tab=supply
  if (tab === 'supply') query.tab = 'supply'
  // 求购页签删掉可能残留的 tab，保证默认口径
  else delete query.tab
  // 跳回本页，由 watch(route.query) 触发重新取数
  router.push({ path: '/market', query })
}

// cardImage：取卡片封面图；兼容求购 image、供应 pic，以及 pics 为数组或 JSON 字符串的情况
function cardImage(p: any): string {
  // 优先取求购的 image，其次取供应的 pic
  const direct = String(p?.image || p?.pic || '').trim()
  // 有直接字段就直接返回
  if (direct) return direct
  // 如果 pics 本身是 JSON 字符串（如 '["https://..."]'），先解析成数组
  let pics = p?.pics
  // 仅当 pics 是非空字符串时尝试 JSON.parse
  if (typeof pics === 'string' && pics.trim()) {
    // 解析失败时按单张路径兜底
    try {
      // 把 JSON 字符串转成数组或字符串
      pics = JSON.parse(pics)
    } catch {
      // 不是 JSON 就直接当图片地址返回
      return pics.trim()
    }
  }
  // 如果是数组，取第一个非空元素
  if (Array.isArray(pics)) return String(pics[0] || '').trim()
  // 其它情况返回空串，模板显示「暂无图片」
  return ''
}
// parseTime：把时间戳或日期字符串统一转成毫秒数字，供排行榜按发布时间排序
function parseTime(v: any): number {
  // 纯数字按秒级时间戳处理，乘以 1000 转毫秒
  if (/^\d+$/.test(String(v || ''))) return Number(v) * 1000
  // 日期字符串转时间戳，非法值兜底为 0
  const ms = Date.parse(String(v || ''))
  // 如果解析失败（NaN）就返回 0，避免排序异常
  return Number.isNaN(ms) ? 0 : ms
}
// rankList：右侧排行榜数据，基于当前页列表按发布时间倒序取前 12 条
const rankList = computed(() => {
  // 先浅拷贝一份，避免 sort 直接修改原列表影响主网格顺序
  return [...list.value]
    // 按发布时间从新到旧排序
    .sort((a, b) => parseTime(b.creat_time) - parseTime(a.creat_time))
    // 最多展示 12 条
    .slice(0, 12)
})

// cardLink：整卡点击跳转地址；供应去 /supply/:id，求购去 /purchase/:id
function cardLink(p: any) {
  // 供应页签拼供应详情
  if (activeTab.value === 'supply') return `/supply/${p.id}`
  // 求购页签拼求购详情
  return `/purchase/${p.id}`
}
// cardName：卡片左上角发布者名称；供应取供应商名，求购取脱敏后的发布者名
function cardName(p: any) {
  // 供应页签优先供应商名称，再退联系人，最后兜底「供应商」
  if (activeTab.value === 'supply') return p.supplier_name || p.name || '供应商'
  // 求购页签用后端算好的脱敏名称
  return p.publisher_display_name || '采购员'
}
// cardDate：卡片右上角时间；求购是秒级时间戳转「xx 分钟前」，供应是日期字符串直接截取
function cardDate(p: any) {
  // 取发布时间字段，两张表都叫 creat_time
  const v = p.creat_time
  // 纯数字按秒级时间戳转相对时间
  if (/^\d+$/.test(String(v || ''))) return relTime(v)
  // 日期字符串取前 10 位 YYYY-MM-DD
  return String(v || '').slice(0, 10)
}
// cardLines：卡片正文逐行文本；求购按明细拼「型号 数量 备注」，供应拼标题 / 型号数量 / 品牌 / 价格
function cardLines(p: any): string[] {
  // 收集最终要展示的每一行
  const lines: string[] = []
  // 供应页签：内容更偏商品信息
  if (activeTab.value === 'supply') {
    // 第一行放供应标题
    if (p.title) lines.push(String(p.title))
    // 数量大于 0 才拼单位，否则留空
    const qty = Number(p.num) > 0 ? `${p.num}${p.unit || '个'}` : ''
    // 型号和数量都有值时拼成「型号  数量」一行
    if (p.sku || qty) lines.push([p.sku, qty].filter(Boolean).join('  '))
    // 有品牌就单独一行展示
    if (p.brand) lines.push(String(p.brand))
    // 有价格显示单价，否则显示面议
    lines.push(Number(p.price) > 0 ? `单价 ¥${p.price}/${p.unit || '件'}` : '价格面议')
    // 供应内容拼完返回
    return lines
  }
  // 求购页签：优先用后端给的 items 明细列表
  const items = Array.isArray(p.items) ? p.items : []
  // 逐条明细拼一行
  for (const it of items) {
    // 数量大于 0 才拼数字和单位
    const qty = Number(it.qty) > 0 ? `${it.qty}${it.unit || p.unit || '个'}` : ''
    // 型号、数量、备注按顺序拼，空值过滤掉
    const parts = [it.model, qty, it.remark].filter(Boolean)
    // 有内容才加进行数组
    if (parts.length) lines.push(parts.join('  '))
  }
  // 没有明细结构（老数据 product 为空）时，用型号 + 数量兜底
  if (!lines.length) {
    // 数量文本为「面议」时不拼进型号行，保持和卡片其它行一致
    const qty = p.qty_text && p.qty_text !== '面议' ? p.qty_text : ''
    // 型号（没有就用商品名）+ 数量，空值过滤
    const parts = [p.model || p.product_name, qty].filter(Boolean)
    // 有型号/商品名就拼成一行
    if (parts.length) lines.push(parts.join('  '))
    // 都没有但标题非空时，用标题占一行，避免正文空白
    else if (p.title) lines.push(String(p.title))
  }
  // 仍然没有内容就用标题兜底，避免卡片正文空白
  if (!lines.length && p.title) lines.push(String(p.title))
  // 返回最终的正文行
  return lines
}
// relTime：把秒级时间戳转成「xx 分钟前 / 小时前 / 天前」，对应库存站卡片右上角的时间样式
function relTime(ts: any) {
  // 转数字，非法值返回空串
  const n = Number(ts)
  // 没有有效时间戳就不显示
  if (!n) return ''
  // 用当前时间减发布时间得到秒差，负数按 0 处理
  const diff = Math.max(0, Math.floor(Date.now() / 1000) - n)
  // 1 小时内显示分钟，至少显示 1 分钟前
  if (diff < 3600) return `${Math.max(1, Math.floor(diff / 60))} 分钟前`
  // 1 天内显示小时
  if (diff < 86400) return `${Math.floor(diff / 3600)} 小时前`
  // 超过 1 天显示天数
  return `${Math.floor(diff / 86400)} 天前`
}

// useHead：标题跟随页签变化，供应页签显示「最新供应」
useHead({
  // 用 computed 让标题随 activeTab 自动更新
  title: computed(() => (activeTab.value === 'supply' ? '最新供应 - 供应求购 | 电子元器件之家' : '求购需求 - 供应求购 | 电子元器件之家')),
  // 列表页不进搜索索引
  meta: [{ name: 'robots', content: 'noindex,follow' }]
})
// 首次进入页面先取一次数
await load()
// 路由 query 变化（翻页、切页签、搜索）时重新取数
watch(() => route.query, load)
</script>

<style scoped>
/* 页面底色对齐库存站：整块浅灰 #f6f6f6，让白色卡片浮出来 */
.pr-page {
  padding-bottom: 40px;
  background: #f6f6f6;
}
.pr-bar {
  background: #fff;
  border-bottom: 1px solid var(--c-line);
}
.pr-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.pr-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.pr-bar__in a:hover {
  color: var(--c-accent);
}
.pr-bar__cur {
  color: var(--c-muted);
}
.pr-wrap {
  padding-top: 16px;
}

/* ---------- 顶部条：页签 + 搜索 + 发布 ---------- */
.pr-top {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 0;
  padding: 13px 18px;
  border: 0;
  border-radius: 3px;
  background: #fff;
  box-shadow: none;
}
.pr-top__tabs {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
}
.pr-top__tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  border: 0;
  border-radius: var(--r-pill);
  background: transparent;
  color: var(--c-muted);
  font-family: inherit;
  font-size: var(--fs-lg);
  font-weight: 800;
  white-space: nowrap;
  cursor: pointer;
  transition: var(--ease);
}
.pr-top__tab:hover {
  color: var(--c-accent);
}
.pr-top__tab.is-on {
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
}
.pr-top__badge {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-accent-dark);
  font-size: 12.5px;
  font-weight: 600;
}
.pr-srh {
  display: flex;
  align-items: center;
  flex: 1 1 auto;
  max-width: 560px;
  height: 40px;
  margin-left: auto;
  padding: 0 4px 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: var(--ease);
}
/* 聚焦态统一做在胶囊容器上：主色描边 + 柔和外环 */
.pr-srh:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.14);
}
/* 聚焦时放大镜图标同步高亮 */
.pr-srh:focus-within .pr-srh__icon {
  color: var(--c-accent);
}
.pr-srh__icon {
  flex: 0 0 auto;
  width: 17px;
  height: 17px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.pr-srh__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 10px;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--c-ink);
  font-family: inherit;
  font-size: var(--fs-xs);
}
/* 压掉全站 main.css 与 token-bridge.css 的 input 焦点框，避免胶囊内套方框 */
.pr-srh .pr-srh__input:focus,
.pr-srh .pr-srh__input:focus-visible {
  outline: none;
  box-shadow: none;
}
.pr-srh__btn {
  flex: 0 0 auto;
  height: 32px;
  padding: 0 20px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: var(--fs-xs);
  font-weight: 600;
  cursor: pointer;
  outline: none;
  transition: background-color 0.18s ease, transform 0.12s ease, box-shadow 0.18s ease;
}
.pr-srh__btn:hover {
  background: var(--c-accent-dark);
}
/* 按下时轻微缩放，松开回弹 */
.pr-srh__btn:active {
  transform: scale(0.96);
}
/* 点击后键盘/鼠标焦点态：只给柔和内白光晕，不画突兀外框 */
.pr-srh .pr-srh__btn:focus,
.pr-srh .pr-srh__btn:focus-visible {
  outline: none;
  box-shadow: inset 0 0 0 2px rgba(255, 255, 255, 0.35);
}
.pr-cta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
  height: 40px;
  padding: 0 20px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: var(--fs-xs);
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease);
}
.pr-cta svg {
  width: 14px;
  height: 14px;
}
.pr-cta:hover {
  background: var(--c-accent-dark);
  transform: translateY(-1px);
}
@media (max-width: 860px) {
  .pr-top {
    flex-wrap: wrap;
  }
  .pr-top .pr-srh {
    max-width: none;
    margin-left: 0;
    order: 3;
    flex-basis: 100%;
  }
}

/* ---------- 主体两栏：左 4 列卡片 + 右排行榜 ---------- */
.pr-layout {
  display: flex;
  align-items: flex-start;
  gap: 20px;
  padding-top: 20px;
}
.pr-main {
  flex: 1 1 auto;
  min-width: 0;
}
/* 卡片网格：每行 4 张，参考商品卡片视觉 */
.pr-cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}
.pr-card {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  transition: var(--ease);
}
.pr-card:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.pr-card__link {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
  color: inherit;
  text-decoration: none;
}
/* 上方图片区 */
.pr-card__pic {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1 / 0.78;
  padding: 10px;
  border-bottom: 1px solid var(--c-line-soft, #f0f2f5);
  background: #fff;
  overflow: hidden;
}
.pr-card__pic img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  transition: transform 0.25s ease;
}
.pr-card:hover .pr-card__pic img {
  transform: scale(1.04);
}
.pr-card__noimg {
  color: var(--c-label);
  font-size: 12.5px;
}
.pr-card__tag {
  position: absolute;
  top: 8px;
  left: 8px;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
  font-size: 11px;
  font-weight: 600;
}
/* 下方内容区 */
.pr-card__bd {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  padding: 12px 14px;
}
.pr-card__info {
  margin-bottom: 12px;
  color: var(--c-ink);
  font-size: 13.5px;
  line-height: 1.5;
  word-break: break-all;
}
.pr-card__line {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-card__line:first-child {
  margin-bottom: 2px;
  font-size: 14.5px;
  font-weight: 700;
  color: var(--c-ink);
}
/* 底部：发布者 + 发布时间 */
.pr-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: auto;
  padding-top: 10px;
  border-top: 1px dashed var(--c-line);
  font-size: 12px;
  color: var(--c-muted);
}
.pr-card__user {
  display: flex;
  align-items: center;
  min-width: 0;
}
.pr-card__avatar {
  flex: 0 0 20px;
  width: 20px;
  height: 20px;
  margin-right: 6px;
  overflow: hidden;
  border-radius: 50%;
}
.pr-card__avatar img {
  display: block;
  width: 100%;
  height: 100%;
  border-radius: 50%;
}
.pr-card__name {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-card__date {
  flex: 0 0 auto;
  color: var(--c-label);
  white-space: nowrap;
}
/* 自己的求购在右上角补一个「管理」入口 */
.pr-card__manage {
  position: absolute;
  top: 8px;
  right: 8px;
  z-index: 2;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid var(--c-line);
  color: var(--c-accent);
  font-size: 12px;
  text-decoration: none;
}
.pr-card__manage:hover {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}

/* ---------- 右侧排行榜（按发布时间倒序） ---------- */
.pr-rank {
  flex: 0 0 280px;
  width: 280px;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pr-rank__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 10px;
  margin-bottom: 10px;
  border-bottom: 1px solid var(--c-line);
}
.pr-rank__ttl {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: var(--c-ink);
}
.pr-rank__sub {
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
  font-size: 11.5px;
  font-weight: 600;
}
.pr-rank__list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.pr-rank__item + .pr-rank__item {
  border-top: 1px dashed var(--c-line);
}
.pr-rank__link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  color: inherit;
  text-decoration: none;
}
.pr-rank__link:hover .pr-rank__name {
  color: var(--c-accent);
}
.pr-rank__num {
  flex: 0 0 20px;
  height: 20px;
  border-radius: 4px;
  background: var(--c-bg, #f3f4f6);
  color: var(--c-muted);
  font-size: 12px;
  font-weight: 700;
  line-height: 20px;
  text-align: center;
}
.pr-rank__num.is-top {
  background: var(--c-accent);
  color: #fff;
}
.pr-rank__thumb {
  flex: 0 0 40px;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--c-line);
  border-radius: 4px;
  background: #fff;
  overflow: hidden;
}
.pr-rank__thumb img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.pr-rank__noimg {
  font-size: 11px;
  color: var(--c-label);
}
.pr-rank__meta {
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.pr-rank__name {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  font-size: 13px;
  font-weight: 600;
  color: var(--c-ink);
  transition: color 0.15s ease;
}
.pr-rank__date {
  font-size: 11.5px;
  color: var(--c-label);
}
.pr-rank__empty {
  padding: 28px 0;
  text-align: center;
  font-size: 13px;
  color: var(--c-label);
}

.pr-empty {
  padding: 80px 0;
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
.pr-pager {
  display: flex;
  justify-content: center;
  margin-top: 24px;
}
@media (max-width: 1280px) {
  .pr-cards {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 1024px) {
  .pr-layout {
    flex-direction: column;
  }
  .pr-rank {
    flex: none;
    width: 100%;
  }
}
@media (max-width: 760px) {
  .pr-cards {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 480px) {
  .pr-cards {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
