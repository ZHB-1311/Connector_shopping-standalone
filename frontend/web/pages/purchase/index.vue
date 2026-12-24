<template>
  <div class="pr-page">
    <div class="pr-bar">
      <div class="container pr-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="pr-bar__sep">&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span class="pr-bar__sep">&gt;</span>
        <span class="pr-bar__cur">求购需求</span>
      </div>
    </div>

    <div class="container pr-wrap">
      <header class="pr-top">
        <h1 class="pr-top__ttl">求购需求 <span v-if="!loading" class="pr-top__badge">{{ total }}</span></h1>
        <form class="pr-srh" @submit.prevent="applyFilter">
          <svg class="pr-srh__icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8" />
            <path d="m15.5 15.5 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
          </svg>
          <input v-model.trim="form.keyword" class="pr-srh__input" type="text" placeholder="搜索标题 / 商品名 / 品牌 / 型号" />
          <button class="pr-srh__btn" type="submit">搜索</button>
        </form>
        <NuxtLink class="pr-cta" to="/purchase/publish">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5v13M5.5 12h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          发布采购需求
        </NuxtLink>
      </header>

      <div v-if="error" class="pr-empty">加载失败，请稍后重试</div>
      <ul v-else-if="list.length" class="pr-list">
        <li v-for="p in list" :key="p.id" class="pr-row">
          <div class="pr-row__buyer">
            <span class="pr-tag is-source">匿名采购</span>
            <strong>{{ p.publisher_display_name }}</strong>
            <span class="pr-row__region">收货地：{{ p.region_text || '按 IP 属地' }}</span>
          </div>

          <div class="pr-row__main">
            <h3 class="pr-row__ttl">
              <NuxtLink :to="`/purchase/${p.id}`" :title="p.title">{{ p.title }}</NuxtLink>
              <span class="pr-row__flag">求购</span>
            </h3>
            <p class="pr-row__line">采购总量：<span>{{ p.qty_text || '面议' }}</span></p>
            <p class="pr-row__line">目标单价：<span>{{ p.unitprice_text || p.budget_text || '面议' }}</span></p>
          </div>

          <div class="pr-row__date">发布时间：{{ fmtDate(p.creat_time) }}</div>

          <div class="pr-row__side">
            <span v-if="p.deadline_days !== null && p.deadline_days !== undefined" class="pr-row__deadline" :class="{ 'is-expired': p.deadline_expired }">
              {{ p.deadline_text }}
            </span>
            <NuxtLink v-if="p.is_owner" class="pr-row__btn is-manage" to="/user/market/purchase">管理</NuxtLink>
            <NuxtLink v-else class="pr-row__btn" :to="`/purchase/${p.id}`">立即联系</NuxtLink>
          </div>
        </li>
      </ul>
      <div v-else class="pr-empty">{{ loading ? '加载中…' : '暂无开放的求购需求' }}</div>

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

async function load() {
  loading.value = true
  error.value = false
  try {
    const params: any = { page: page.value, limit: 20 }
    for (const [k, v] of Object.entries(form)) {
      if (v !== '') params[k] = v
    }
    const d: any = await apiGet('/api/webPurchase/index', params)
    list.value = d.list || []
    total.value = Number(d.total || 0)
    lastPage.value = d.last_page || 1
  } catch {
    error.value = true
    list.value = []
  } finally {
    loading.value = false
  }
}

function applyFilter() {
  const query: any = {}
  for (const [k, v] of Object.entries(form)) {
    if (v !== '' && !(k === 'sort' && v === 'new')) query[k] = v
  }
  query.page = 1
  router.push({ path: '/purchase', query })
}
function resetFilter() {
  form.keyword = ''
  form.cid = ''
  form.condition = ''
  form.budget_min = ''
  form.budget_max = ''
  form.date_from = ''
  form.date_to = ''
  form.sort = 'new'
  router.push({ path: '/purchase' })
}
function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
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

useHead({
  title: '求购需求 - 供应求购 | 电子元器件之家',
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
.pr-top__ttl { flex: 0 0 auto; margin: 0; color: var(--c-ink); font-size: var(--fs-lg); font-weight: 800; white-space: nowrap; }
.pr-top__badge { padding: 2px 10px; border-radius: var(--r-pill); background: var(--c-accent-soft); color: var(--c-accent-dark); font-size: 12.5px; font-weight: 600; }
.pr-top .pr-srh { flex: 1 1 auto; max-width: 560px; height: 40px; margin-left: auto; border: 1px solid var(--c-line) !important; border-radius: var(--r-pill) !important; padding: 0 4px 0 14px !important; background: var(--c-card) !important; }
.pr-top .pr-srh__input { border: 0 !important; outline: none !important; box-shadow: none !important; height: 100% !important; padding: 0 10px !important; background: transparent !important; }
.pr-top .pr-srh__btn { height: 32px !important; }
.pr-top .pr-cta { flex: 0 0 auto; height: 40px; }
@media (max-width: 860px) {
  .pr-top { flex-wrap: wrap; }
  .pr-top .pr-srh { max-width: none; margin-left: 0; order: 3; flex-basis: 100%; }
}

/* 截图对齐：四栏式采购行，覆盖上面旧版图片卡布局 */
.pr-list .pr-row {
  display: grid;
  grid-template-columns: 168px minmax(0, 1fr) 152px 176px;
  gap: 16px;
  align-items: center;
  padding: 14px 18px;
}
.pr-list .pr-row__buyer { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; min-width: 0; }
.pr-list .pr-row__buyer strong { color: var(--c-ink-2); font-size: 13.5px; font-weight: 600; }
.pr-list .pr-row__region { color: var(--c-label); font-size: 12.5px; }
.pr-list .pr-row__main { gap: 6px; }
.pr-list .pr-row__ttl { display: flex; align-items: center; gap: 8px; font-size: 15px; }
.pr-list .pr-row__ttl a { display: inline; }
.pr-list .pr-row__flag { flex: 0 0 auto; padding: 1px 7px; border-radius: var(--r-xs); background: var(--c-hot-soft); color: var(--c-hot); font-size: 11px; font-weight: 600; }
.pr-list .pr-row__line { margin: 0; color: var(--c-muted); font-size: 13px; }
.pr-list .pr-row__line span { color: var(--c-ink-2); }
.pr-list .pr-row__date { color: var(--c-label); font-size: 12.5px; text-align: center; white-space: nowrap; }
.pr-list .pr-row__side { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; padding-left: 16px; border-left: 1px dashed var(--c-line-2); }
.pr-list .pr-row__deadline { color: var(--c-hot); font-size: 12.5px; }
.pr-list .pr-row__deadline.is-expired { color: var(--c-label); }
.pr-list .pr-row__btn { width: 132px; margin-top: 0; text-align: center; }
@media (max-width: 900px) {
  .pr-list .pr-row { grid-template-columns: minmax(0, 1fr) 150px; }
  .pr-list .pr-row__buyer { grid-column: 1 / -1; flex-direction: row; align-items: center; flex-wrap: wrap; }
  .pr-list .pr-row__date { display: none; }
}
@media (max-width: 560px) {
  .pr-list .pr-row { grid-template-columns: minmax(0, 1fr); gap: 10px; }
  .pr-list .pr-row__side { align-items: flex-start; padding: 10px 0 0; border-left: 0; border-top: 1px dashed var(--c-line-2); }
  .pr-list .pr-row__btn { width: 100%; }
}
</style>
