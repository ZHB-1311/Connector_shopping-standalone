<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的出售</h1>
        <p class="uc-head__sub">我发布的出售信息 · 编辑 / 下架 / 标记售出</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">共 {{ total }} 条</span>
        <NuxtLink class="u-btn is-primary" to="/market/sale/publish">发布出售</NuxtLink>
      </div>
    </section>

    <section class="uc-card">
      <div class="ms-tabs">
        <button v-for="t in tabs" :key="t.key" type="button" class="ms-tab" :class="{ 'is-on': tab === t.key }" @click="switchTab(t.key)">{{ t.label }}</button>
      </div>

      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>标题</th>
              <th style="width: 100px">状态</th>
              <th style="width: 140px">报价</th>
              <th style="width: 140px">浏览 / 收藏</th>
              <th style="width: 170px">更新时间</th>
              <th style="width: 300px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in list" :key="p.id">
              <td>
                <NuxtLink class="uc-link" :to="`/market/sale/${p.id}`" :title="p.title">{{ p.title }}</NuxtLink>
                <p class="ms-sub">{{ p.sku }} · {{ p.num }}{{ p.unit }}<template v-if="p.region_text"> · {{ p.region_text }}</template></p>
              </td>
              <td><span class="uc-badge" :class="badgeOf(p.status)">{{ p.status_text }}</span></td>
              <td class="uc-num">{{ p.price_text }}</td>
              <td class="uc-num">{{ p.views || 0 }} / {{ p.collect_count || 0 }}</td>
              <td class="uc-num uc-muted">{{ fmtTime(p.up_time || p.creat_time) }}</td>
              <td class="uc-col-act">
                <NuxtLink v-if="[1, 4].includes(Number(p.status))" class="u-btn" :to="`/market/sale/publish?id=${p.id}`">编辑</NuxtLink>
                <button v-if="Number(p.status) === 1" class="u-btn" type="button" @click="act(p, 'saleOff', '确认下架该出售信息？')">下架</button>
                <button v-if="Number(p.status) === 1" class="u-btn" type="button" @click="act(p, 'saleSold', '确认标记为已售出？已售出后不可直接恢复在售。')">标记售出</button>
                <button v-if="Number(p.status) === 4" class="u-btn" type="button" @click="act(p, 'saleRelist', '确认重新上架？')">重新上架</button>
                <span v-if="Number(p.status) === 5" class="uc-muted" :title="p.off_reason">违规下架：{{ p.off_reason || '请联系管理员' }}</span>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-else class="uc-empty">
          <span class="uc-empty__ico">📦</span>
          <p>{{ loading ? '加载中…' : emptyText }}</p>
          <NuxtLink class="u-btn" to="/market/sale/publish">发布第一条出售</NuxtLink>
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
const tab = computed(() => String(route.query.tab || 'all'))
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(false)

const tabs = [
  { key: 'all', label: '全部' },
  { key: 'open', label: '在售' },
  { key: 'sold', label: '已售出' },
  { key: 'off', label: '已下架' },
]
const emptyText = computed(() => ({
  open: '没有在售的出售信息',
  sold: '没有已售出的信息',
  off: '没有已下架的信息',
} as any)[tab.value] || '还没有发布过出售信息')

async function load() {
  loading.value = true
  try {
    const d: any = await apiGet('/api/webMarket/saleMyList', { page: page.value, limit: 10, tab: tab.value })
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
  router.push({ path: '/user/market/sale', query: { tab: key === 'all' ? undefined : key } })
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}
async function act(p: any, action: string, label: string) {
  if (!confirm(label)) return
  try {
    await apiPost(`/api/webMarket/${action}`, { id: p.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
function badgeOf(s: any) {
  const v = Number(s)
  if (v === 1) return 'uc-badge--ok'
  if (v === 3) return 'uc-badge--info'
  if (v === 5) return 'uc-badge--hot'
  return 'uc-badge--wait'
}
function fmtTime(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const d = new Date(n * 1000)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}

useHead({ title: '我的出售 - 电子元器件之家', meta: [{ name: 'robots', content: 'noindex,follow' }] })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.uc-link { color: var(--c-ink-2); font-weight: 500; text-decoration: none; }
.uc-link:hover { color: var(--c-accent); }
.ms-sub { margin: 4px 0 0; color: var(--c-label); font-size: 12.5px; font-weight: 400; }
.ms-tabs { display: flex; gap: 6px; flex-wrap: wrap; padding: 12px 18px; border-bottom: 1px solid var(--c-line-2); }
.ms-tab { padding: 6px 16px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: 13.5px; cursor: pointer; }
.ms-tab.is-on { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 600; }
@media (max-width: 760px) { .uc-card__bd--flush { overflow-x: auto; } .uc-table { min-width: 900px; } }
</style>
