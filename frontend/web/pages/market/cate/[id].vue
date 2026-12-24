<template>
  <div class="mc-page">
    <div class="mc-bar">
      <div class="container mc-bar__in">
        <NuxtLink to="/">首页</NuxtLink><span>&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink><span>&gt;</span>
        <span class="mc-bar__cur">{{ cate?.name || '分类' }}</span>
      </div>
    </div>

    <div class="container mc-wrap">
      <header class="mc-head">
        <p class="mc-eyebrow">MARKET CATEGORY</p>
        <h1>{{ cate?.name || '交易分类' }}</h1>
        <p>该类目下的商城清仓、用户出售与用户求购信息</p>
      </header>

      <div class="mc-chips">
        <button type="button" :class="{ 'is-on': !activeChild }" @click="load(0)">全部</button>
        <button v-for="c in children" :key="c.id" type="button" :class="{ 'is-on': activeChild === c.id }" @click="load(c.id)">{{ c.name }}</button>
      </div>

      <div v-if="loading" class="mc-state">加载中…</div>
      <div v-else-if="error" class="mc-state">{{ error }}</div>
      <template v-else>
        <section v-for="g in groups" :key="g.type" class="mc-group">
          <header>
            <h2><span class="mc-src" :class="`is-${g.type}`">{{ g.label }}</span> 共 {{ g.total }} 条</h2>
          </header>
          <p v-if="!g.list.length" class="mc-empty">暂无信息</p>
          <div v-else class="mc-grid">
            <NuxtLink v-for="it in g.list" :key="g.type + it.id" class="mc-item" :to="it.url">
              <img v-if="it.image" :src="it.image" alt="" loading="lazy" />
              <div v-else class="mc-item__ph">无图</div>
              <h3>{{ it.title }}</h3>
              <p class="mc-item__sku">{{ it.sku || '—' }}</p>
              <p class="mc-item__price">{{ it.price_text }}</p>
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
const id = computed(() => Number(route.params.id || 0))
const cate = ref<any>(null)
const children = ref<any[]>([])
const groups = ref<any[]>([])
const loading = ref(true)
const error = ref('')
const activeChild = ref(0)

async function load(childId = 0) {
  loading.value = true
  error.value = ''
  activeChild.value = childId
  try {
    const d: any = await apiGet('/api/webMarket/cate', {
      id: id.value,
      cate_id: childId || undefined,
      limit: 12,
      page_clearance: 1,
      page_sale: 1,
      page_purchase: 1,
    })
    cate.value = d.cate || null
    children.value = d.children || []
    groups.value = d.groups || []
  } catch (e: any) {
    error.value = e?.message || '分类不存在或不可用'
  } finally {
    loading.value = false
  }
}

await load(Number(route.query.child || 0))
useHead(() => ({
  title: `${cate.value?.name || '交易分类'} - 供应求购 | 电子元器件之家`,
  meta: [{ name: 'description', content: `${cate.value?.name || ''} 相关的清仓、用户出售与求购信息。` }],
}))
</script>

<style scoped>
.mc-page { padding-bottom: 44px; background: var(--c-bg); }
.mc-bar { background: var(--c-card); border-bottom: 1px solid var(--c-line); }
.mc-bar__in { display: flex; gap: 8px; padding: 10px 0; font-size: var(--fs-xs); color: var(--c-muted); }
.mc-wrap { padding-top: 18px; }
.mc-head { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--r-md); padding: 22px 24px; }
.mc-eyebrow { margin: 0; font-size: 12.5px; letter-spacing: 2px; color: var(--c-label); }
.mc-head h1 { margin: 6px 0; font-size: var(--fs-xl); color: var(--c-ink); }
.mc-head p { margin: 0; font-size: var(--fs-xs); color: var(--c-muted); }
.mc-chips { display: flex; gap: 8px; flex-wrap: wrap; margin: 14px 0; }
.mc-chips button { border: 1px solid var(--c-line); background: #fff; border-radius: var(--r-pill); padding: 6px 16px; cursor: pointer; font-size: var(--fs-xs); color: var(--c-muted); }
.mc-chips button.is-on { background: var(--c-accent-soft); border-color: var(--c-accent); color: var(--c-accent-dark); font-weight: 600; }
.mc-state { background: var(--c-card); border: 1px dashed var(--c-line); border-radius: var(--r-md); padding: 50px; text-align: center; color: var(--c-muted); }
.mc-group { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--r-md); padding: 16px 18px; margin-bottom: 14px; }
.mc-group h2 { margin: 0 0 12px; font-size: var(--fs-sm); display: flex; align-items: center; gap: 8px; }
.mc-src { font-size: 12.5px; color: #fff; border-radius: var(--r-xs); padding: 2px 8px; background: var(--c-accent); }
.mc-src.is-clearance { background: var(--c-hot); }
.mc-src.is-purchase { background: var(--c-green); }
.mc-empty { color: var(--c-label); font-size: var(--fs-xs); }
.mc-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; }
.mc-item { border: 1px solid var(--c-line-2); border-radius: var(--r-sm); padding: 8px; color: inherit; display: flex; flex-direction: column; gap: 4px; }
.mc-item:hover { border-color: var(--c-accent); }
.mc-item img, .mc-item__ph { width: 100%; aspect-ratio: 1; object-fit: contain; background: #fff; border-radius: var(--r-xs); display: grid; place-items: center; font-size: 12.5px; color: var(--c-label); }
.mc-item h3 { margin: 4px 0 0; font-size: 13.5px; font-weight: 500; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.8em; }
.mc-item__sku { margin: 0; font-size: 12.5px; color: var(--c-label); font-family: var(--font-mono); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mc-item__price { margin: 0; font-size: 13.5px; color: var(--c-price); font-weight: 700; }
@media (max-width: 1100px) { .mc-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
@media (max-width: 700px) { .mc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
