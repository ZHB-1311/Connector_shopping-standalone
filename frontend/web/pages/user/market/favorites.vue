<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的收藏</h1>
        <p class="uc-head__sub">商城清仓 · 用户出售 · 用户求购</p>
      </div>
      <div class="uc-head__acts"><span class="uc-cnt">共 {{ total }} 条</span></div>
    </section>

    <section class="uc-card">
      <div class="fv-tabs">
        <button v-for="t in tabs" :key="t.key" type="button" class="fv-tab" :class="{ 'is-on': type === t.key }" @click="switchTab(t.key)">{{ t.label }}</button>
      </div>

      <div class="uc-card__bd">
        <div v-if="loading" class="uc-empty"><p>加载中…</p></div>
        <div v-else-if="!list.length" class="uc-empty">
          <span class="uc-empty__ico">★</span>
          <p>还没有收藏任何信息</p>
          <NuxtLink class="u-btn" to="/market">去逛逛</NuxtLink>
        </div>
        <div v-else class="fv-grid">
          <div v-for="it in list" :key="it.biz_type + '-' + it.biz_id" class="fv-card" :class="{ 'is-off': it.disabled }">
            <NuxtLink :to="it.url" class="fv-card__link">
              <div class="fv-card__pic">
                <img v-if="it.image" :src="it.image" alt="" loading="lazy" />
                <div v-else class="fv-card__ph">无图</div>
                <span class="fv-card__tag" :class="`is-${it.biz_type}`">{{ it.type_text }}</span>
              </div>
              <div class="fv-card__body">
                <h3>{{ it.title }}</h3>
                <p class="fv-card__price">{{ it.price_text }}</p>
                <div class="fv-card__meta">
                  <span class="fv-card__status" :class="{ 'is-off': it.disabled }">{{ it.status_text }}</span>
                  <span>{{ it.created_at }}</span>
                </div>
              </div>
            </NuxtLink>
            <button class="fv-card__rm" type="button" @click="removeFav(it)">取消收藏</button>
          </div>
        </div>
      </div>

      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
import { apiGet, apiPost } from '~/composables/useApi'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const router = useRouter()
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const type = computed(() => String(route.query.type || 'all'))
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(false)

const tabs = [
  { key: 'all', label: '全部' },
  { key: '1', label: '商城清仓' },
  { key: '2', label: '用户出售' },
  { key: '3', label: '用户求购' },
]

async function load() {
  loading.value = true
  try {
    const d: any = await apiGet('/api/webMarket/favoriteMyList', { page: page.value, limit: 12, type: type.value })
    list.value = d.list || []
    total.value = Number(d.total || 0)
    lastPage.value = Number(d.last_page || 1)
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}
function switchTab(key: string) {
  router.push({ path: '/user/market/favorites', query: { type: key === 'all' ? undefined : key } })
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}
async function removeFav(it: any) {
  if (!confirm('确定取消收藏？')) return
  try {
    await apiPost('/api/webMarket/favoriteToggle', { biz_type: Number(it.biz_type), biz_id: Number(it.biz_id) })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}

useHead({ title: '我的收藏 - 电子元器件之家', meta: [{ name: 'robots', content: 'noindex,follow' }] })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.fv-tabs { display: flex; gap: 6px; flex-wrap: wrap; padding: 12px 18px; border-bottom: 1px solid var(--c-line-2); }
.fv-tab { padding: 6px 16px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: 13.5px; cursor: pointer; }
.fv-tab.is-on { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 600; }
.fv-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.fv-card { border: 1px solid var(--c-line); border-radius: var(--r-md); overflow: hidden; background: #fff; position: relative; }
.fv-card.is-off { opacity: .72; }
.fv-card__link { color: inherit; display: block; }
.fv-card__pic { position: relative; aspect-ratio: 4 / 3; background: var(--c-line-2); }
.fv-card__pic img { width: 100%; height: 100%; object-fit: contain; background: #fff; }
.fv-card__ph { width: 100%; height: 100%; display: grid; place-items: center; color: var(--c-label); font-size: 12.5px; }
.fv-card__tag { position: absolute; left: 8px; top: 8px; font-size: 11.5px; color: #fff; background: var(--c-accent); padding: 1px 7px; border-radius: var(--r-xs); }
.fv-card__tag.is-1 { background: var(--c-hot); }
.fv-card__tag.is-3 { background: var(--c-green); }
.fv-card__body { padding: 10px 12px; }
.fv-card__body h3 { margin: 0; font-size: 14.5px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fv-card__price { margin: 6px 0; color: var(--c-price); font-weight: 700; font-size: 14.5px; }
.fv-card__meta { display: flex; justify-content: space-between; font-size: 12.5px; color: var(--c-label); }
.fv-card__status { color: var(--c-green); }
.fv-card__status.is-off { color: var(--c-label); }
.fv-card__rm { width: 100%; border: 0; border-top: 1px solid var(--c-line-2); background: #fbfcfd; color: var(--c-muted); padding: 8px; font-size: 12.5px; cursor: pointer; }
.fv-card__rm:hover { color: var(--c-hot); }
@media (max-width: 900px) { .fv-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) { .fv-grid { grid-template-columns: 1fr; } }
</style>
