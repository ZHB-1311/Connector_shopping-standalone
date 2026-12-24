<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的求购</h1>
        <p class="uc-head__sub">我发布的求购信息 · 状态管理 · 回收站</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">共 {{ total }} 条</span>
        <NuxtLink class="u-btn is-primary" to="/purchase/publish">发布求购</NuxtLink>
      </div>
    </section>

    <section class="uc-card">
      <div class="pq-tabs">
        <button v-for="t in tabs" :key="t.key" class="pq-tab" :class="{ 'is-on': tab === t.key }" type="button" @click="switchTab(t.key)">
          {{ t.label }}
        </button>
      </div>

      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>标题</th>
              <th style="width: 110px">状态</th>
              <th style="width: 140px">浏览 / 收藏</th>
              <th style="width: 170px">更新时间</th>
              <th style="width: 300px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in list" :key="p.id">
              <td>
                <NuxtLink v-if="tab !== 'recycle'" class="uc-link" :to="`/purchase/${p.id}`" :title="p.title">{{ p.title }}</NuxtLink>
                <span v-else class="uc-link is-static" :title="p.title">{{ p.title }}</span>
                <p class="pq-sub">
                  {{ p.product_name }} ·
                  <template v-if="p.item_count > 1">共 {{ p.item_count }} 条料号 · </template>
                  <template v-else>{{ p.qty }}{{ p.unit || '个' }} · </template>
                  {{ p.budget_text || budgetText(p) }}
                </p>
              </td>
              <td><span class="uc-badge" :class="badgeOf(p.status)">{{ p.status_text }}</span></td>
              <td class="uc-num">{{ p.views || 0 }} / {{ p.collect_count || 0 }}</td>
              <td class="uc-num uc-muted">{{ fmtTime(p.up_time) }}</td>
              <td class="uc-col-act">
                <template v-if="tab === 'recycle'">
                  <button class="u-btn" type="button" @click="act(p, 'restore')">恢复</button>
                  <button class="u-btn pq-danger" type="button" @click="forceDelete(p)">永久删除</button>
                </template>
                <template v-else>
                  <NuxtLink v-if="[0, 1, 3, 4].includes(Number(p.status))" class="u-btn" :to="`/purchase/publish?id=${p.id}`">编辑</NuxtLink>
                  <button v-if="Number(p.status) === 1" class="u-btn" type="button" @click="act(p, 'close')">关闭</button>
                  <button v-if="Number(p.status) === 1" class="u-btn" type="button" @click="act(p, 'markDone')">标记成交</button>
                  <button v-if="[2, 3, 4].includes(Number(p.status))" class="u-btn" type="button" @click="act(p, 'reopen')">重新开放</button>
                  <button v-if="Number(p.status) !== 5" class="u-btn" type="button" @click="act(p, 'recycle')">移入回收站</button>
                  <span v-if="Number(p.status) === 5" class="uc-muted" :title="p.off_reason">违规下架，请联系管理员</span>
                </template>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-else class="uc-empty">
          <span class="uc-empty__ico">📋</span>
          <p>{{ loading ? '加载中…' : emptyText }}</p>
          <NuxtLink v-if="tab !== 'recycle'" class="u-btn" to="/purchase/publish">发布第一条求购</NuxtLink>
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
  { key: 'open', label: '求购中' },
  { key: 'closed', label: '已关闭' },
  { key: 'done', label: '已成交' },
  { key: 'off', label: '已下架' },
  { key: 'recycle', label: '回收站' }
]

const emptyText = computed(() => {
  if (tab.value === 'recycle') return '回收站是空的'
  if (tab.value === 'closed') return '没有已关闭的求购'
  if (tab.value === 'done') return '没有已成交的求购'
  if (tab.value === 'off') return '没有被下架的求购'
  return '暂无求购信息'
})

async function load() {
  loading.value = true
  try {
    const d: any = await apiGet('/api/webPurchase/myList', { page: page.value, limit: 10, tab: tab.value })
    list.value = d.list || []
    total.value = d.total || 0
    lastPage.value = d.last_page || 1
  } catch {
    list.value = []
  } finally {
    loading.value = false
  }
}

function switchTab(key: string) {
  router.push({ path: '/user/market/purchase', query: { tab: key === 'all' ? undefined : key } })
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}

async function act(p: any, action: string) {
  const labels: Record<string, string> = {
    close: '确认关闭该需求？关闭后公开列表不再可见。',
    reopen: '确认重新开放该需求？',
    recycle: '确认移入回收站？',
    restore: '确认从回收站恢复？',
    markDone: '确认标记为已成交？'
  }
  if (!confirm(labels[action] || '确认操作？')) return
  try {
    await apiPost(`/api/webPurchase/${action}`, { id: p.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}

async function forceDelete(p: any) {
  const answer = prompt('永久删除后无法恢复，将同时删除联系方式。请输入「永久删除」确认：')
  if (answer !== '永久删除') return
  try {
    await apiPost('/api/webPurchase/forceDelete', { id: p.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}

function badgeOf(s: any) {
  const v = Number(s)
  if (v === 1) return 'uc-badge--ok'
  if (v === 2) return 'uc-badge--info'
  if (v === 3) return 'uc-badge--hot'
  if (v === 5) return 'uc-badge--hot'
  return 'uc-badge--wait'
}
function budgetText(p: any) {
  const min = p.budget_min
  const max = p.budget_max
  if (min == null && max == null) return '预算面议'
  if (min != null && max != null) return `预算 ¥${min}–${max}`
  if (min != null) return `预算 ≥¥${min}`
  return `预算 ≤¥${max}`
}
function fmtTime(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const d = new Date(n * 1000)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}

useHead({ title: '我的求购 - 电子元器件之家', meta: [{ name: 'robots', content: 'noindex,follow' }] })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.uc-link { color: var(--c-ink-2); font-weight: 500; text-decoration: none; }
.uc-link:hover { color: var(--c-accent); }
.uc-link.is-static { color: var(--c-muted); }
.pq-sub { margin: 4px 0 0; color: var(--c-label); font-size: 12.5px; font-weight: 400; }
.pq-tabs { display: flex; gap: 6px; flex-wrap: wrap; padding: 12px 18px; border-bottom: 1px solid var(--c-line-2); }
.pq-tab { padding: 6px 16px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: 13.5px; cursor: pointer; }
.pq-tab.is-on { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 600; }
.pq-danger { border-color: var(--c-hot); color: var(--c-hot); }
@media (max-width: 760px) { .uc-card__bd--flush { overflow-x: auto; } .uc-table { min-width: 860px; } }
</style>
