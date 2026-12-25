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

      <div v-if="error" class="pr-empty">加载失败，请稍后重试</div>
      <!-- 库存站风格卡片：每行 5 张，整卡可点进详情 -->
      <div v-else-if="list.length" class="pr-cards">
        <article v-for="p in list" :key="p.id" class="pr-card">
          <NuxtLink class="pr-card__link" :to="cardLink(p)" target="_blank">
            <div class="pr-card__user">
              <span class="pr-card__avatar"><img :src="AVATAR_URL" alt="" /></span>
              <span class="pr-card__name">{{ cardName(p) }}</span>
              <span class="pr-card__date">{{ cardDate(p) }}</span>
            </div>
            <div class="pr-card__info">
              <div v-for="(line, i) in cardLines(p)" :key="i" class="pr-card__line">{{ line }}</div>
            </div>
            <div class="pr-card__more">查看详情</div>
          </NuxtLink>
          <!-- 自己的求购给一个管理入口，放在右下角不挡住「查看详情」 -->
          <NuxtLink v-if="activeTab === 'purchase' && p.is_owner" class="pr-card__manage" to="/user/market/purchase">管理</NuxtLink>
        </article>
      </div>
      <div v-else class="pr-empty">{{ loading ? '加载中…' : (activeTab === 'supply' ? '暂无供应信息' : '暂无开放的求购需求') }}</div>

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
.pr-srh:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.pr-srh__icon {
  flex: 0 0 auto;
  width: 17px;
  height: 17px;
  color: var(--c-label);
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
}
.pr-srh__btn:hover {
  background: var(--c-accent-dark);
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

/* ---------- 卡片网格：库存站 actuals-list 风格，一排 5 张 ---------- */
.pr-cards {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 20px;
  padding-top: 20px;
}
.pr-card {
  position: relative;
  display: flex;
  min-width: 0;
  border: 1px solid #fff;
  border-radius: 3px;
  background: #fff;
  transition: all 0.1s linear;
}
/* 悬停整卡描边变蓝，与库存站一致 */
.pr-card:hover {
  border-color: #1652f0;
}
.pr-card__link {
  position: relative;
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
  padding: 24px;
  color: #666;
  text-decoration: none;
}
.pr-card__link:hover {
  color: #2e3341;
}
/* 顶部一行：头像 + 名称 + 时间 */
.pr-card__user {
  display: flex;
  align-items: center;
  height: 24px;
  margin-bottom: 20px;
  font-size: 12px;
  line-height: 24px;
}
.pr-card__avatar {
  flex: 0 0 24px;
  width: 24px;
  height: 24px;
  margin-right: 5px;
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
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  color: #666;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-card__date {
  flex: 0 0 auto;
  margin-left: 8px;
  color: #999;
  white-space: nowrap;
}
/* 正文：蓝色加粗，最多 8 行，超出裁掉 */
.pr-card__info {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 8;
  overflow: hidden;
  max-height: 144px;
  margin-bottom: 44px;
  color: #1652f0;
  font-size: 16px;
  font-weight: 700;
  line-height: 18px;
  word-break: break-all;
}
.pr-card__line {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
/* 底部居中「查看详情」胶囊：默认绿字浅边框，悬停整卡时蓝底白字 */
.pr-card__more {
  position: absolute;
  bottom: 24px;
  left: 50%;
  width: 100px;
  height: 30px;
  margin-left: -50px;
  border: 1px solid #e8ebef;
  border-radius: 15px;
  color: #2cb86a;
  font-size: 14px;
  line-height: 28px;
  text-align: center;
}
.pr-card:hover .pr-card__more {
  border-color: #1652f0;
  background: #1652f0;
  color: #fff;
}
/* 自己的求购在右下角补一个「管理」链接 */
.pr-card__manage {
  position: absolute;
  right: 24px;
  bottom: 24px;
  z-index: 2;
  color: var(--c-accent);
  font-size: 12px;
  line-height: 30px;
  text-decoration: none;
}
.pr-card__manage:hover {
  text-decoration: underline;
}
.pr-empty {
  margin-top: 20px;
  padding: 80px 0;
  border-radius: 3px;
  background: #fff;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
.pr-pager {
  display: flex;
  justify-content: center;
  margin-top: 24px;
}
@media (max-width: 1180px) {
  .pr-cards {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (max-width: 960px) {
  .pr-cards {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 720px) {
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
