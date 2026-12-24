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
      <div v-else-if="list.length" class="pr-cards">
        <article v-for="p in list" :key="p.id" class="pr-card">
          <div class="pr-card__top">
            <div class="pr-card__id">
              <span class="pr-card__tag">{{ activeTab === 'supply' ? '现货供应' : '匿名采购' }}</span>
              <strong>{{ activeTab === 'supply' ? (p.supplier_name || p.name || '供应商') : p.publisher_display_name }}</strong>
            </div>
            <p class="pr-card__region">{{ activeTab === 'supply' ? '发货地' : '收货地' }}：{{ activeTab === 'supply' ? supplyRegion(p) : (p.region_text || '按 IP 属地') }}</p>
          </div>
          <div class="pr-card__body">
            <h3 class="pr-card__ttl">
              <NuxtLink :to="activeTab === 'supply' ? `/supply/${p.id}` : `/purchase/${p.id}`" :title="p.title">{{ p.title }}</NuxtLink>
            </h3>
            <template v-if="activeTab === 'supply'">
              <p class="pr-card__line">供应数量：<span>{{ supplyQty(p) }}</span></p>
              <p class="pr-card__line">供应单价：<span>{{ Number(p.price) > 0 ? `¥${p.price}/${p.unit || '件'}` : '面议' }}</span></p>
            </template>
            <template v-else>
              <p class="pr-card__line">采购总量：<span>{{ p.qty_text || '面议' }}</span></p>
              <p class="pr-card__line">目标单价：<span>{{ p.unitprice_text || p.budget_text || '面议' }}</span></p>
            </template>
          </div>
          <div class="pr-card__foot">
            <p class="pr-card__date">发布时间：{{ fmtCardDate(p.creat_time) }}</p>
            <span v-if="activeTab === 'purchase' && p.deadline_days !== null && p.deadline_days !== undefined" class="pr-card__state" :class="{ 'is-expired': p.deadline_expired }">{{ p.deadline_text }}</span>
            <span v-else-if="activeTab === 'supply'" class="pr-card__state">有效期至：{{ (p.ctime || '').slice(0, 10) || '长期' }}</span>
            <NuxtLink v-else-if="activeTab === 'purchase' && p.is_owner" class="pr-card__state is-link" to="/user/market/purchase">管理</NuxtLink>
            <NuxtLink v-else-if="activeTab === 'purchase'" class="pr-card__state is-link" :to="`/purchase/${p.id}`">立即联系</NuxtLink>
            <NuxtLink v-else class="pr-card__state is-link" :to="`/supply/${p.id}`">查看详情</NuxtLink>
          </div>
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

const route = useRoute()
const router = useRouter()
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(false)
const error = ref(false)
// activeTab：当前页签，默认「求购需求」；URL 带 ?tab=supply 时为「最新供应」，刷新/后退都能保持状态
const activeTab = computed(() => (route.query.tab === 'supply' ? 'supply' : 'purchase'))

const form = reactive({
  keyword: String(route.query.keyword || ''),
  cid: String(route.query.cid || ''),
  condition: String(route.query.condition || ''),
  budget_min: String(route.query.budget_min || ''),
  budget_max: String(route.query.budget_max || ''),
  date_from: String(route.query.date_from || ''),
  date_to: String(route.query.date_to || ''),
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
function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  router.push({ query: { ...route.query, page: p } })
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
// supplyRegion：把供应的省/市拼成发货地；缺省市时用详细地址兜底
function supplyRegion(p: any) {
  // 只取有值的省、市字段
  const parts = [p.province, p.city].filter(Boolean)
  // 有省市就拼接展示
  if (parts.length) return parts.join(' ')
  // 否则退回到地址字段，再不然显示按 IP 属地
  return p.address || '按 IP 属地'
}
// supplyQty：把供应数量与单位拼成展示文案；数量为 0 显示面议
function supplyQty(p: any) {
  // 数量大于 0 才拼单位
  if (Number(p.num) > 0) return `${p.num}${p.unit || '件'}`
  // 无有效数量返回面议
  return '面议'
}
// fmtSupplyDate：供应表 creat_time 是日期字符串，求购表是秒级时间戳，这里两种都兼容
function fmtSupplyDate(v: any) {
  // 纯数字按原时间戳格式化函数处理
  if (/^\d+$/.test(String(v || ''))) return fmtDate(v)
  // 日期字符串直接截取 YYYY-MM-DD
  return String(v || '').slice(0, 10)
}
// fmtCardDate：卡片发布时间统一显示成「YYYY年MM月DD日」，兼容时间戳与日期字符串
function fmtCardDate(v: any) {
  // 纯数字说明是秒级时间戳
  if (/^\d+$/.test(String(v || ''))) {
    // 用时间戳构造日期对象
    const d = new Date(Number(v) * 1000)
    // 取年份
    const y = d.getFullYear()
    // 取月份并补零
    const m = String(d.getMonth() + 1).padStart(2, '0')
    // 取日期并补零
    const day = String(d.getDate()).padStart(2, '0')
    // 拼成中文日期
    return `${y}年${m}月${day}日`
  }
  // 日期字符串先截取 YYYY-MM-DD
  const s = String(v || '').slice(0, 10)
  // 按短横线拆成年月日
  const [y, m, day] = s.split('-')
  // 三段齐全才返回中文日期，否则留空
  return y && m && day ? `${y}年${m}月${day}日` : ''
}

function conditionText(c: any) {
  return { 1: '全新', 2: '二手', 3: '不限' }[Number(c)] || '不限'
}
function budgetText(p: any) {
  const min = p.budget_min
  const max = p.budget_max
  if (min == null && max == null) return '预算面议'
  if (min != null && max != null) return `¥${min}–${max}`
  if (min != null) return `≥¥${min}`
  return `≤¥${max}`
}
function fmtDate(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const d = new Date(n * 1000)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
function relTime(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const diff = Math.max(0, Math.floor(Date.now() / 1000) - n)
  if (diff < 3600) return `${Math.max(1, Math.floor(diff / 60))} 分钟前`
  if (diff < 86400) return `${Math.floor(diff / 3600)} 小时前`
  return `${Math.floor(diff / 86400)} 天前`
}

// useHead：标题跟随页签变化，供应页签显示「最新供应」
useHead({
  // 用 computed 让标题随 activeTab 自动更新
  title: computed(() => (activeTab.value === 'supply' ? '最新供应 - 供应求购 | 电子元器件之家' : '求购需求 - 供应求购 | 电子元器件之家')),
  // 列表页不进搜索索引
  meta: [{ name: 'robots', content: 'noindex,follow' }]
})
await load()
watch(() => route.query, load)
</script>

<style scoped>
.pr-page {
  padding-bottom: 40px;
  background: var(--c-bg);
}
.pr-bar {
  background: var(--c-card);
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
/* ---------- Hero ---------- */
.pr-hero {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 36px;
  margin-bottom: 16px;
  padding: 30px 34px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background:
    radial-gradient(120% 180% at 100% 0%, rgba(10, 111, 214, 0.13), transparent 58%),
    linear-gradient(135deg, var(--c-card) 30%, var(--c-accent-soft));
  box-shadow: var(--sh-soft);
}
.pr-hero::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 5px;
  background: linear-gradient(180deg, var(--c-accent), var(--c-accent-dark));
}
.pr-hero__main {
  flex: 1 1 420px;
  min-width: 0;
}
.pr-hero__eyebrow {
  margin: 0 0 8px;
  color: var(--c-accent);
  font-family: var(--font-mono);
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.2em;
}
.pr-hero__ttl {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-xl);
  font-weight: 800;
  letter-spacing: -0.01em;
}
.pr-hero__badge {
  padding: 3px 12px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: 12.5px;
  font-weight: 600;
  letter-spacing: 0;
}
.pr-hero__sub {
  margin: 0;
  max-width: 620px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
  line-height: 1.7;
}
.pr-hero__side {
  display: flex;
  flex: 0 1 420px;
  flex-direction: column;
  gap: 12px;
  min-width: 300px;
}
.pr-srh {
  display: flex;
  align-items: center;
  height: 46px;
  padding: 0 4px 0 14px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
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
  height: 36px;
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
.pr-hero__acts {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.pr-cta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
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
.pr-cta--ghost {
  border: 1px solid var(--c-line);
  background: var(--c-card);
  color: var(--c-ink-2);
}
.pr-cta--ghost:hover {
  border-color: var(--c-accent);
  background: var(--c-card);
  color: var(--c-accent);
}

/* ---------- 筛选区 ---------- */
.pr-tools {
  margin-bottom: 16px;
  padding: 18px 22px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pr-tools__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.pr-tools__ttl {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.pr-tools__ttl::before {
  content: '';
  width: 3px;
  height: 15px;
  border-radius: 2px;
  background: var(--c-accent);
}
.pr-tools__toggle {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-accent);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
}
.pr-tools__toggle:hover {
  background: var(--c-accent-soft);
}
.pr-tools__toggle svg {
  width: 14px;
  height: 14px;
  transition: transform 0.2s ease;
}
.pr-tools__toggle svg.is-up {
  transform: rotate(180deg);
}
.pr-cates {
  display: flex;
  flex-wrap: nowrap;
  gap: 8px;
  margin-top: 12px;
  padding-bottom: 4px;
  overflow-x: auto;
  scrollbar-width: thin;
}
.pr-cates:not(.is-open) {
  padding-right: 56px;
}
.pr-cates.is-open {
  flex-wrap: wrap;
  overflow-x: visible;
}
.pr-cates::-webkit-scrollbar {
  height: 5px;
}
.pr-cates::-webkit-scrollbar-thumb {
  border-radius: 3px;
  background: var(--c-line);
}
.pr-chip {
  flex: 0 0 auto;
  padding: 6px 15px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-bg);
  color: var(--c-muted);
  font-family: inherit;
  font-size: var(--fs-xs);
  white-space: nowrap;
  cursor: pointer;
  transition: var(--ease);
}
.pr-chip:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.pr-chip.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.pr-filters {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 14px 18px;
  margin-top: 14px;
  padding-top: 16px;
  border-top: 1px dashed var(--c-line);
}
.pr-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}
.pr-field--wide {
  grid-column: span 2;
}
.pr-field__lb {
  color: var(--c-label);
  font-size: 12.5px;
  letter-spacing: 0.02em;
}
.pr-field select,
.pr-field input {
  width: 100%;
  height: 38px;
  padding: 0 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  outline: none;
  background: var(--c-card);
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: var(--fs-xs);
}
.pr-field select {
  cursor: pointer;
}
.pr-field select:focus,
.pr-field input:focus {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.08);
}
.pr-range {
  display: flex;
  align-items: center;
  gap: 8px;
}
.pr-range input {
  flex: 1 1 0;
  min-width: 0;
}
.pr-range__sep {
  flex: 0 0 auto;
  color: var(--c-label);
}
.pr-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-top: 14px;
  padding-top: 14px;
  border-top: 1px solid var(--c-line);
}
.pr-count {
  margin: 0;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.pr-count b {
  color: var(--c-accent-dark);
}
.pr-toolbar__right {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-right: 56px;
}
.pr-sort {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--c-label);
  font-size: 12.5px;
}
.pr-sort select {
  height: 34px;
  padding: 0 28px 0 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  outline: none;
  background: var(--c-card);
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
}
.pr-sort select:focus {
  border-color: var(--c-accent);
}
.pr-reset {
  height: 34px;
  padding: 0 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
  transition: var(--ease);
}
.pr-reset:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
/* 横向图文列表（Card Grid → List Layout） */
.pr-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.pr-row {
  display: flex;
  align-items: stretch;
  gap: 18px;
  padding: 16px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  transition: var(--ease);
}
.pr-row:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
}
.pr-row__media {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 150px;
  height: 112px;
  overflow: hidden;
  border: 1px solid var(--c-line-2);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  text-decoration: none;
}
.pr-row__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.25s ease;
}
.pr-row:hover .pr-row__media img {
  transform: scale(1.04);
}
.pr-row__noimg {
  color: var(--c-label);
  font-size: 12.5px;
}
.pr-row__main {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}
.pr-row__hd {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}
.pr-row__ttl {
  margin: 0;
  min-width: 0;
  font-size: 16.5px;
  font-weight: 700;
  line-height: 1.45;
}
.pr-row__ttl a {
  display: block;
  overflow: hidden;
  color: var(--c-ink);
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-row__ttl a:hover {
  color: var(--c-accent);
}
.pr-row__date {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12.5px;
  white-space: nowrap;
}
.pr-row__product {
  margin: 0;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 13.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-row__tags {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.pr-tag {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 12.5px;
  white-space: nowrap;
}
.pr-tag.is-source {
  background: var(--c-green-soft);
  color: var(--c-green);
  font-weight: 600;
}
.pr-tag--budget {
  background: rgba(233, 51, 35, 0.08);
  color: var(--c-hot);
  font-weight: 600;
}
.pr-row__desc {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.6;
}
.pr-row__ft {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: auto;
  padding-top: 8px;
  border-top: 1px dashed var(--c-line-2);
}
.pr-buyer {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--c-muted);
  font-size: 13px;
}
.pr-buyer__tag {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-label);
  font-size: 11.5px;
}
.pr-row__manage {
  margin-left: auto;
  color: var(--c-accent);
  font-size: 13px;
  text-decoration: none;
}
.pr-row__manage:hover {
  text-decoration: underline;
}
.pr-row__side {
  display: flex;
  align-items: flex-end;
  flex: 0 0 150px;
  flex-direction: column;
  justify-content: center;
  gap: 6px;
  padding-left: 18px;
  border-left: 1px dashed var(--c-line-2);
  text-align: right;
}
.pr-side__label {
  color: var(--c-label);
  font-size: 12px;
}
.pr-side__budget {
  color: var(--c-price);
  font-size: 17.5px;
  font-weight: 800;
  line-height: 1.2;
  word-break: break-all;
}
.pr-row__btn {
  display: inline-block;
  margin-top: 4px;
  padding: 8px 24px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: 13.5px;
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease);
}
.pr-row__btn:hover {
  background: var(--c-accent-dark);
}
.pr-row__btn.is-manage {
  border: 1px solid var(--c-line);
  background: transparent;
  color: var(--c-muted);
}
.pr-empty {
  padding: 80px 0;
  border: 1px solid var(--c-line);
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
@media (max-width: 900px) {
  .pr-hero {
    flex-direction: column;
    align-items: stretch;
    gap: 22px;
    padding: 24px;
  }
  .pr-hero__main {
    flex: 0 0 auto;
  }
  .pr-hero__side {
    flex: 0 0 auto;
    min-width: 0;
  }
  .pr-field--wide {
    grid-column: span 1;
  }
  .pr-row {
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px;
  }
  .pr-row__media {
    flex-basis: 112px;
    height: 88px;
  }
  .pr-row__main {
    flex: 1 1 200px;
  }
  .pr-row__side {
    flex: 1 1 100%;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0 0;
    border-left: 0;
    border-top: 1px dashed var(--c-line-2);
    text-align: left;
  }
  .pr-side__label {
    display: none;
  }
  .pr-row__btn {
    margin-top: 0;
  }
}
@media (max-width: 640px) {
  .pr-hero {
    padding: 20px 18px;
  }
  .pr-hero__ttl {
    flex-wrap: wrap;
    font-size: var(--fs-lg);
  }
  .pr-tools {
    padding: 16px 14px 14px;
  }
  .pr-toolbar__right {
    width: 100%;
    justify-content: space-between;
    padding-right: 0;
  }
  .pr-row__ttl a {
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }
  .pr-row__date {
    display: none;
  }
}
.pr-row__items {
  margin: 0 0 8px;
  padding: 0;
  list-style: none;
}
.pr-row__items li {
  display: flex;
  gap: 10px;
  align-items: baseline;
  color: var(--c-ink);
  font-size: 13.5px;
  line-height: 1.9;
}
.pr-row__item-model {
  color: var(--c-accent);
  font-weight: 600;
  word-break: break-all;
}
.pr-row__item-qty {
  color: var(--c-muted);
  white-space: nowrap;
}
.pr-row__item-more {
  color: var(--c-muted);
  font-size: 12.5px;
}
</style>

<style scoped>
/* 顶部压成一行：标题 + 搜索 + 发布 */
.pr-top { display: flex; align-items: center; gap: 16px; margin-bottom: 14px; padding: 13px 18px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft); }
.pr-top__tabs { display: flex; align-items: center; gap: 6px; flex: 0 0 auto; }
.pr-top__tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 0; border-radius: var(--r-pill); background: transparent; color: var(--c-muted); font-family: inherit; font-size: var(--fs-lg); font-weight: 800; white-space: nowrap; cursor: pointer; transition: var(--ease); }
.pr-top__tab:hover { color: var(--c-accent); }
.pr-top__tab.is-on { background: var(--c-accent-soft); color: var(--c-accent-dark); }
.pr-top__badge { padding: 2px 10px; border-radius: var(--r-pill); background: var(--c-card); color: var(--c-accent-dark); font-size: 12.5px; font-weight: 600; }
.pr-top .pr-srh { flex: 1 1 auto; max-width: 560px; height: 40px; margin-left: auto; border: 1px solid var(--c-line) !important; border-radius: var(--r-pill) !important; padding: 0 4px 0 14px !important; background: var(--c-card) !important; }
.pr-top .pr-srh__input { border: 0 !important; outline: none !important; box-shadow: none !important; height: 100% !important; padding: 0 10px !important; background: transparent !important; }
.pr-top .pr-srh__btn { height: 32px !important; }
.pr-top .pr-cta { flex: 0 0 auto; height: 40px; }
@media (max-width: 860px) {
  .pr-top { flex-wrap: wrap; }
  .pr-top .pr-srh { max-width: none; margin-left: 0; order: 3; flex-basis: 100%; }
}

/* 卡片网格：四列，按截图还原浅灰头带、左对齐正文与右下状态 */
.pr-cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.pr-card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  min-height: 282px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.pr-card__top {
  padding: 14px 16px 12px;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-bg);
}
.pr-card__id {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.pr-card__tag {
  flex: 0 0 auto;
  padding: 3px 9px;
  border-radius: var(--r-xs);
  background: var(--c-line-2);
  color: var(--c-ink-2);
  font-size: 12px;
}
.pr-card__id strong {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 700;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-card__region {
  overflow: hidden;
  margin: 14px 0 0;
  color: var(--c-muted);
  font-size: 12.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pr-card__body {
  flex: 1 1 auto;
  padding: 16px 16px 8px;
}
.pr-card__ttl {
  margin: 0 0 18px;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.5;
}
.pr-card__ttl a {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-ink);
  text-decoration: none;
}
.pr-card__ttl a:hover {
  color: var(--c-accent);
}
.pr-card__line {
  margin: 0 0 10px;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 1.7;
}
.pr-card__line span {
  color: var(--c-ink-2);
}
.pr-card__foot {
  padding: 0 16px 14px;
  text-align: right;
}
.pr-card__date {
  margin: 0 0 8px;
  color: var(--c-label);
  font-size: 12.5px;
}
.pr-card__state {
  color: var(--c-hot);
  font-size: 12.5px;
}
.pr-card__state.is-expired {
  color: var(--c-hot);
}
.pr-card__state.is-link {
  color: var(--c-accent);
  text-decoration: none;
}
.pr-card__state.is-link:hover {
  text-decoration: underline;
}
@media (max-width: 1180px) {
  .pr-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .pr-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
  .pr-cards { grid-template-columns: minmax(0, 1fr); }
}
</style>
