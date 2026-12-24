<template>
  <div class="ms-page">
    <div class="ms-bar">
      <div class="container ms-bar__in">
        <NuxtLink to="/">首页</NuxtLink><span>&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink><span>&gt;</span>
        <span class="ms-bar__cur">搜索</span>
      </div>
    </div>

    <div class="container ms-wrap">
      <header class="ms-hero">
        <h1>交易信息搜索</h1>
        <p>同时检索商城清仓、用户出售与用户求购</p>
        <form class="ms-srh" @submit.prevent="doSearch">
          <input v-model.trim="keyword" type="text" placeholder="输入名称 / 型号 / 品牌 / 描述（至少 2 个字）" />
          <button type="submit">搜索</button>
        </form>
      </header>

      <div class="ms-tabs">
        <button v-for="t in typeTabs" :key="t.value" type="button" :class="{ 'is-on': type === t.value }" @click="setType(t.value)">{{ t.label }}</button>
        <label class="ms-sort">排序
          <select v-model="sort" @change="doSearch">
            <option value="new">最新</option>
            <option value="price_asc">价格 / 预算从低到高</option>
            <option value="price_desc">价格 / 预算从高到低</option>
          </select>
        </label>
      </div>

      <div v-if="loading" class="ms-state">搜索中…</div>
      <div v-else-if="error" class="ms-state">{{ error }}</div>
      <template v-else>
        <section v-for="g in groups" :key="g.type" class="ms-group">
          <header class="ms-group__head">
            <h2><span class="ms-src" :class="`is-${g.type}`">{{ g.label }}</span> 共 {{ g.total }} 条</h2>
            <NuxtLink v-if="g.total" :to="moreLink(g)" class="ms-more">查看全部 →</NuxtLink>
          </header>
          <p v-if="!g.list.length" class="ms-empty">暂无匹配结果</p>
          <div v-else class="ms-list">
            <NuxtLink v-for="it in g.list" :key="g.type + '-' + it.id" class="ms-row" :to="it.url">
              <img v-if="it.image" :src="it.image" alt="" loading="lazy" />
              <div v-else class="ms-row__ph">无图</div>
              <div class="ms-row__main">
                <h3>{{ it.title }}</h3>
                <p class="mono">{{ it.sku || '—' }}<template v-if="it.brand"> · {{ it.brand }}</template></p>
                <div class="ms-row__meta">
                  <span v-if="it.qty_text">{{ it.qty_text }}</span>
                  <span v-if="it.region_text">{{ it.region_text }}</span>
                  <span v-if="it.discount_text">{{ it.discount_text }}</span>
                </div>
              </div>
              <div class="ms-row__right">
                <div class="ms-row__price">{{ it.price_text }}</div>
                <div v-if="it.discount_text" class="ms-row__old">原价 ¥{{ it.original_price }}</div>
              </div>
            </NuxtLink>
          </div>
        </section>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { apiGet } from '~/composables/useApi'

const route = useRoute()
const router = useRouter()
const keyword = ref(String(route.query.keyword || ''))
const type = ref(String(route.query.type || 'all'))
const sort = ref(String(route.query.sort || 'new'))
const groups = ref<any[]>([])
const loading = ref(false)
const error = ref('')

const typeTabs = [
  { value: 'all', label: '全部' },
  { value: 'clearance', label: '商城清仓' },
  { value: 'sale', label: '用户出售' },
  { value: 'purchase', label: '用户求购' },
]

async function doSearch() {
  error.value = ''
  if (keyword.value.length < 2) {
    error.value = '请输入至少 2 个字的关键词'
    groups.value = []
    return
  }
  loading.value = true
  router.replace({ path: route.path, query: { keyword: keyword.value, type: type.value, sort: sort.value } })
  try {
    const d: any = await apiGet('/api/webMarket/search', {
      keyword: keyword.value,
      type: type.value,
      sort: sort.value,
      page_clearance: 1,
      page_sale: 1,
      page_purchase: 1,
      limit: 12,
    })
    groups.value = d.groups || []
  } catch (e: any) {
    error.value = e?.message || '搜索失败'
    groups.value = []
  } finally {
    loading.value = false
  }
}
function setType(t: string) {
  type.value = t
  doSearch()
}
function moreLink(g: any) {
  if (g.type === 'clearance') return `/clearance?keyword=${encodeURIComponent(keyword.value)}`
  if (g.type === 'sale') return `/market/sale?keyword=${encodeURIComponent(keyword.value)}`
  return `/purchase?keyword=${encodeURIComponent(keyword.value)}`
}

if (keyword.value.length >= 2) await doSearch()
useHead({ title: '交易信息搜索 - 供应求购 | 电子元器件之家', meta: [{ name: 'robots', content: 'noindex,follow' }] })
</script>

<style scoped>
.ms-page { padding-bottom: 44px; background: var(--c-bg); }
.ms-bar { background: var(--c-card); border-bottom: 1px solid var(--c-line); }
.ms-bar__in { display: flex; gap: 8px; padding: 10px 0; font-size: var(--fs-xs); color: var(--c-muted); }
.ms-wrap { padding-top: 18px; }
.ms-hero { background: linear-gradient(120deg, #0b2a4a, #0a6fd6); color: #fff; border-radius: var(--r-lg); padding: 26px 28px; }
.ms-hero h1 { margin: 0; font-size: var(--fs-xl); }
.ms-hero p { margin: 6px 0 16px; font-size: var(--fs-xs); opacity: .8; }
.ms-srh { display: flex; max-width: 720px; background: #fff; border-radius: var(--r-pill); overflow: hidden; }
.ms-srh input { flex: 1; border: 0; outline: 0; padding: 12px 18px; font-size: var(--fs-sm); }
.ms-srh button { border: 0; background: var(--c-ink); color: #fff; padding: 0 26px; cursor: pointer; }
.ms-tabs { display: flex; gap: 8px; align-items: center; margin: 16px 0; }
.ms-tabs button { border: 1px solid var(--c-line); background: #fff; border-radius: var(--r-pill); padding: 7px 18px; cursor: pointer; font-size: var(--fs-xs); color: var(--c-muted); }
.ms-tabs button.is-on { background: var(--c-accent); border-color: var(--c-accent); color: #fff; }
.ms-sort { margin-left: auto; font-size: var(--fs-xs); color: var(--c-muted); display: flex; align-items: center; gap: 6px; }
.ms-sort select { border: 1px solid var(--c-line); border-radius: var(--r-sm); padding: 6px 10px; }
.ms-state { background: var(--c-card); border: 1px dashed var(--c-line); border-radius: var(--r-md); padding: 50px; text-align: center; color: var(--c-muted); }
.ms-group { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--r-md); padding: 16px 18px; margin-bottom: 14px; }
.ms-group__head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.ms-group__head h2 { margin: 0; font-size: var(--fs-sm); display: flex; align-items: center; gap: 8px; }
.ms-src { font-size: 12.5px; color: #fff; border-radius: var(--r-xs); padding: 2px 8px; background: var(--c-accent); }
.ms-src.is-clearance { background: var(--c-hot); }
.ms-src.is-purchase { background: var(--c-green); }
.ms-more { font-size: var(--fs-xs); color: var(--c-accent-dark); }
.ms-empty { color: var(--c-label); font-size: var(--fs-xs); margin: 6px 0; }
.ms-list { display: flex; flex-direction: column; }
.ms-row { display: flex; gap: 14px; padding: 12px 0; border-top: 1px solid var(--c-line-2); color: inherit; }
.ms-row:first-child { border-top: 0; }
.ms-row img, .ms-row__ph { width: 76px; height: 76px; border: 1px solid var(--c-line-2); border-radius: var(--r-sm); background: #fff; object-fit: contain; display: grid; place-items: center; font-size: 12.5px; color: var(--c-label); flex: none; }
.ms-row__main { flex: 1; min-width: 0; }
.ms-row__main h3 { margin: 0 0 4px; font-size: var(--fs-sm); color: var(--c-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ms-row__main p { margin: 0; color: var(--c-muted); font-size: var(--fs-xs); }
.mono { font-family: var(--font-mono); }
.ms-row__meta { display: flex; gap: 12px; margin-top: 6px; font-size: 12.5px; color: var(--c-label); }
.ms-row__right { text-align: right; flex: none; }
.ms-row__price { color: var(--c-price); font-weight: 700; font-size: var(--fs-sm); }
.ms-row__old { font-size: 12.5px; color: var(--c-label); text-decoration: line-through; }
.ms-row:hover h3 { color: var(--c-accent-dark); }
</style>
