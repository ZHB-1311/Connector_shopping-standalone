<template>
  <div class="cl-page">
    <div class="cl-bar">
      <div class="container cl-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="cl-bar__sep">&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span class="cl-bar__sep">&gt;</span>
        <span class="cl-bar__cur">清仓甩卖</span>
      </div>
    </div>

    <div class="container">
      <header class="cl-hero">
        <div class="cl-hero__main">
          <p class="cl-hero__eyebrow">CLEARANCE SALE</p>
          <h1 class="cl-hero__ttl">
            清仓甩卖
            <span v-if="!loading" class="cl-hero__badge">共 {{ total }} 件</span>
          </h1>
          <p class="cl-hero__sub">平台自营库存清仓 · 价格全局生效 · 数量有限</p>
        </div>
        <div class="cl-hero__side">
          <div class="cl-hero__acts">
            <div v-if="lowestText" class="cl-stat">
              <span>最低折扣</span>
              <b>{{ lowestText }}</b>
            </div>
            <NuxtLink class="cl-cta cl-cta--ghost" to="/market">返回供应求购</NuxtLink>
          </div>
        </div>
      </header>

      <CateBrowser
        ref="cateBrowser"
        v-model="form.cate_id"
        :categories="cates"
        tone="hot"
        placeholder="搜索分类名称"
        @change="applyFilter"
      />

      <section class="cl-tools">
        <div class="cl-tools__hd">
          <h2 class="cl-tools__ttl">筛选商品</h2>
          <span class="cl-tools__hint">按关键词、库存、价格与促销状态缩小范围</span>
        </div>

        <KeywordSearch
          v-model="form.keyword"
          class="cl-search"
          tone="hot"
          placeholder="搜索商品名称 / 料号"
          @search="applyFilter"
        />

        <div class="cl-filters">
          <label class="cl-field">
            <span class="cl-field__lb">库存</span>
            <select v-model="form.stock" @change="applyFilter">
              <option value="">全部库存</option>
              <option value="in">有货</option>
              <option value="out">已售罄</option>
            </select>
          </label>
          <div class="cl-field">
            <span class="cl-field__lb">价格区间</span>
            <span class="cl-range">
              <input v-model="form.price_min" type="number" min="0" placeholder="最低价" @change="applyFilter" />
              <span class="cl-range__sep">—</span>
              <input v-model="form.price_max" type="number" min="0" placeholder="最高价" @change="applyFilter" />
            </span>
          </div>
          <label class="cl-field cl-field--check">
            <span class="cl-field__lb">促销</span>
            <span class="cl-check">
              <input v-model="form.featured" type="checkbox" :true-value="1" :false-value="0" @change="applyFilter" />
              <span class="cl-check__txt">仅看精选</span>
            </span>
          </label>
        </div>

        <div class="cl-toolbar">
          <p class="cl-count"><template v-if="loading">加载中…</template><template v-else>共 <b>{{ total }}</b> 件清仓商品</template></p>
          <div class="cl-toolbar__right">
            <label class="cl-sort">
              <span>排序</span>
              <select v-model="form.sort" @change="applyFilter">
                <option value="">最新加入</option>
                <option value="featured">精选优先</option>
                <option value="price_asc">价格从低到高</option>
                <option value="price_desc">价格从高到低</option>
              </select>
            </label>
            <button class="cl-reset" type="button" @click="resetFilter">清除筛选</button>
          </div>
        </div>
      </section>

      <div v-if="error" class="cl-error">
        商品加载失败，请稍后重试
        <button type="button" @click="load">重试</button>
      </div>
      <div v-else-if="loading" class="cl-grid">
        <div v-for="i in 8" :key="i" class="cl-skeleton"></div>
      </div>
      <div v-else-if="list.length" class="cl-grid">
        <ClearanceCard v-for="item in list" :key="item.id" :item="item" />
      </div>
      <div v-else class="cl-empty">
        <p>没有符合条件的清仓商品</p>
        <NuxtLink class="cl-empty__btn" to="/cate/cates">去逛逛其他商品</NuxtLink>
      </div>

      <footer v-if="lastPage > 1" class="cl-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </div>
  </div>
</template>

<script setup lang="ts">
import { apiGet } from '~/composables/useApi'

const route = useRoute()
const router = useRouter()

const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(true)
const error = ref(false)
const cates = ref<any[]>([])
const lowestText = ref('')
const cateBrowser = ref<any>(null)

const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const form = reactive({
  keyword: String(route.query.keyword || ''),
  cate_id: String(route.query.cate_id || ''),
  stock: String(route.query.stock || ''),
  sort: String(route.query.sort || ''),
  featured: Number(route.query.featured || 0) === 1 ? 1 : 0,
  price_min: String(route.query.price_min || ''),
  price_max: String(route.query.price_max || '')
})

async function load() {
  loading.value = true
  error.value = false
  try {
    const params: any = { page: page.value, limit: 24 }
    for (const [k, v] of Object.entries(form)) {
      if (v !== '' && v !== 0) params[k] = v
    }
    if (form.featured === 1) params.featured = 1
    const d: any = await apiGet('/api/webClearance/index', params)
    list.value = d.list || []
    total.value = d.total || 0
    lastPage.value = d.last_page || 1
    cates.value = d.filters?.cates || []
  } catch {
    error.value = true
    list.value = []
  } finally {
    loading.value = false
  }
  try {
    const s: any = await apiGet('/api/webMarket/summary')
    lowestText.value = s.lowest_discount_text || ''
  } catch { /* ignore */ }
}

function applyFilter() {
  const query: any = {}
  for (const [k, v] of Object.entries(form)) {
    if (v !== '' && v !== 0) query[k] = v
  }
  query.page = 1
  router.push({ path: '/clearance', query })
}

function resetFilter() {
  form.keyword = ''
  form.cate_id = ''
  form.stock = ''
  form.sort = ''
  form.featured = 0
  form.price_min = ''
  form.price_max = ''
  cateBrowser.value?.resetSearch()
  router.push({ path: '/clearance' })
}

function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

useHead({
  title: '清仓甩卖 - 平台自营清仓 | 电子元器件之家',
  meta: [{ name: 'description', content: '电子元器件之家平台自营清仓专区：真实折后价，价格全局生效，数量有限。' }]
})

await load()
watch(() => route.query, load)
</script>

<style scoped>
.cl-page {
  padding-bottom: 44px;
  background: var(--c-bg);
}
.cl-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.cl-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.cl-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.cl-bar__in a:hover {
  color: var(--c-accent);
}
.cl-bar__cur {
  color: var(--c-muted);
}
/* ---------- Hero ---------- */
.cl-hero {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 36px;
  margin: 16px 0;
  padding: 30px 34px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background:
    radial-gradient(120% 180% at 100% 0%, rgba(217, 45, 32, 0.1), transparent 58%),
    linear-gradient(135deg, var(--c-card) 30%, var(--c-warn-soft));
  box-shadow: var(--sh-soft);
}
.cl-hero::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 5px;
  background: linear-gradient(180deg, var(--c-hot), var(--c-price));
}
.cl-hero__main {
  flex: 1 1 420px;
  min-width: 0;
}
.cl-hero__eyebrow {
  margin: 0 0 8px;
  color: var(--c-hot);
  font-family: var(--font-mono);
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.2em;
}
.cl-hero__ttl {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-xl);
  font-weight: 800;
  letter-spacing: -0.01em;
}
.cl-hero__badge {
  padding: 3px 12px;
  border-radius: var(--r-pill);
  background: var(--c-hot);
  color: #fff;
  font-size: 12.5px;
  font-weight: 600;
  letter-spacing: 0;
}
.cl-hero__sub {
  margin: 0;
  max-width: 620px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
  line-height: 1.7;
}
.cl-hero__side {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
}
.cl-hero__acts {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  justify-content: flex-end;
}
.cl-stat {
  display: flex;
  align-items: baseline;
  gap: 8px;
  padding: 8px 14px;
  border-radius: var(--r-pill);
  background: var(--c-card);
  border: 1px solid var(--c-line);
}
.cl-stat span {
  color: var(--c-label);
  font-size: 12.5px;
}
.cl-stat b {
  color: var(--c-hot);
  font-size: var(--fs-md);
  font-weight: 800;
}
.cl-cta {
  display: inline-flex;
  align-items: center;
  height: 40px;
  padding: 0 20px;
  border-radius: var(--r-pill);
  font-size: var(--fs-xs);
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease);
}
.cl-cta--ghost {
  border: 1px solid var(--c-line);
  background: var(--c-card);
  color: var(--c-ink-2);
}
.cl-cta--ghost:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

/* ---------- 分类浏览 ---------- */
.container > .cbr { margin-bottom: 16px; }

/* ---------- 筛选区 ---------- */
.cl-tools {
  margin-bottom: 16px;
  padding: 18px 22px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.cl-tools__hd {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.cl-tools__hint {
  color: var(--c-label);
  font-size: 12.5px;
}
.cl-search {
  margin-top: 14px;
}
.cl-tools__ttl {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.cl-tools__ttl::before {
  content: '';
  width: 3px;
  height: 15px;
  border-radius: 2px;
  background: var(--c-hot);
}
.cl-filters {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 14px 18px;
  margin-top: 14px;
  padding-top: 16px;
  border-top: 1px dashed var(--c-line);
}
.cl-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}
.cl-field__lb {
  color: var(--c-label);
  font-size: 12.5px;
  letter-spacing: 0.02em;
}
.cl-field select,
.cl-field input {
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
.cl-field select {
  cursor: pointer;
}
.cl-field select:focus,
.cl-field input:focus {
  border-color: var(--c-hot);
  box-shadow: 0 0 0 3px rgba(217, 45, 32, 0.07);
}
.cl-range {
  display: flex;
  align-items: center;
  gap: 8px;
}
.cl-range input {
  flex: 1 1 0;
  min-width: 0;
}
.cl-range__sep {
  flex: 0 0 auto;
  color: var(--c-label);
}
.cl-field--check {
  justify-content: flex-end;
}
.cl-check {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 38px;
  padding: 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  cursor: pointer;
}
.cl-check input {
  width: 15px;
  height: 15px;
  accent-color: var(--c-hot);
  cursor: pointer;
}
.cl-check__txt {
  white-space: nowrap;
}
.cl-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-top: 14px;
  padding-top: 14px;
  border-top: 1px solid var(--c-line);
}
.cl-count {
  margin: 0;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.cl-count b {
  color: var(--c-hot);
}
.cl-toolbar__right {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-right: 56px;
}
.cl-sort {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--c-label);
  font-size: 12.5px;
}
.cl-sort select {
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
.cl-sort select:focus {
  border-color: var(--c-hot);
}
.cl-reset {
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
.cl-reset:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}
.cl-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}
.cl-skeleton {
  height: 268px;
  border-radius: var(--r-md);
  background: linear-gradient(90deg, var(--c-line-2) 25%, var(--c-bg) 37%, var(--c-line-2) 63%);
  background-size: 400% 100%;
  animation: cl-shimmer 1.4s ease infinite;
}
@keyframes cl-shimmer {
  0% { background-position: 100% 0; }
  100% { background-position: 0 0; }
}
.cl-empty {
  padding: 70px 20px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-md);
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
.cl-empty p {
  margin: 0 0 14px;
}
.cl-empty__btn {
  display: inline-block;
  padding: 8px 22px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: 13.5px;
  text-decoration: none;
}
.cl-error {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px;
  border: 1px solid var(--c-hot);
  border-radius: var(--r-sm);
  background: rgba(231, 76, 60, 0.06);
  color: var(--c-hot);
  font-size: 13.5px;
}
.cl-error button {
  padding: 4px 12px;
  border: 1px solid currentColor;
  border-radius: var(--r-xs);
  background: transparent;
  color: inherit;
  font-family: inherit;
  cursor: pointer;
}
.cl-pager {
  display: flex;
  justify-content: center;
  margin-top: 24px;
}

@media (max-width: 1199px) {
  .cl-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 900px) {
  .cl-hero {
    flex-direction: column;
    align-items: stretch;
    gap: 22px;
    padding: 24px;
  }
  .cl-hero__main {
    flex: 0 0 auto;
  }
  .cl-hero__side {
    flex: 0 0 auto;
    min-width: 0;
  }
  .cl-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 640px) {
  .cl-hero {
    padding: 20px 18px;
  }
  .cl-hero__ttl {
    flex-wrap: wrap;
    font-size: var(--fs-lg);
  }
  .cl-tools {
    padding: 16px 14px 14px;
  }
  .cl-toolbar__right {
    width: 100%;
    justify-content: space-between;
    padding-right: 0;
  }
  .cl-grid {
    gap: 10px;
  }
}
</style>
