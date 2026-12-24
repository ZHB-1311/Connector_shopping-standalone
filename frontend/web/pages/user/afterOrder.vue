<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">订单售后</h1>
        <p class="uc-head__sub">退款与退货申请的处理进度</p>
      </div>
    </section>

    <section class="uc-card">
      <header class="uc-card__hd">
        <div class="uc-tabs">
          <button
            v-for="t in tabs"
            :key="t.value"
            type="button"
            class="uc-tabs__btn"
            :class="{ 'is-on': status === t.value }"
            @click="setStatus(t.value)"
          >
            {{ t.label }}
          </button>
        </div>
        <span class="uc-cnt">{{ list.length }} 条</span>
      </header>

      <div class="uc-card__bd">
        <div v-if="!list.length" class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.6-5.9" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /><path d="M20 4.5V9h-4.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          <p>暂无售后申请</p>
        </div>

        <article v-for="r in list" :key="r.id" class="ao">
          <header class="ao__hd">
            <div class="ao__meta">
              <span>申请时间 {{ r.create_time }}</span>
              <span class="ao__dot">·</span>
              <span>订单号 <b class="uc-num">{{ r.order_no }}</b></span>
            </div>
            <span class="uc-badge" :class="badgeOf(r)">{{ r.status_txt || statusText(r.status) }}</span>
          </header>

          <div class="ao__goods">
            <div v-for="g in r.goodsList || []" :key="g.id" class="uc-goods">
              <NuxtLink class="uc-thumb" :to="`/goods/${g.goods_id || g.id}`" target="_blank">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                <img :src="goodsImg(g)" :alt="goodsName(g)" />
              </NuxtLink>
              <div class="uc-goods__main">
                <NuxtLink class="uc-goods__name" :to="`/goods/${g.goods_id || g.id}`" target="_blank" :title="goodsName(g)">
                  {{ goodsName(g) }}
                </NuxtLink>
                <div class="uc-goods__meta">
                  <span v-if="g.rule && g.rule != 0" class="sku">{{ g.rule }}</span>
                </div>
              </div>
              <div class="uc-goods__price">
                <div class="uc-money"><i>¥</i>{{ g.price }}</div>
                <div class="uc-muted uc-num">× {{ g.cart_num || g.num }}</div>
              </div>
            </div>
          </div>

          <footer class="ao__ft">
            <div class="ao__total">
              <span class="uc-muted">退款金额</span>
              <span class="uc-money ao__totalnum"><i>¥</i>{{ r.refund_price }}</span>
            </div>
            <div class="ao__acts">
              <button v-if="r.status === 1" class="u-btn" type="button" @click="cancelRefund(r)">取消退款</button>
              <NuxtLink class="u-btn is-primary" :to="`/user/refund/${r.id}`">退款进度</NuxtLink>
            </div>
          </footer>
        </article>
      </div>

      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const router = useRouter()
const status = computed(() => (route.query.status !== undefined ? Number(route.query.status) : 0))
const page = computed(() => Number(route.query.page || 1))
const tabs = [
  { label: '全部订单', value: 0 },
  { label: '申请中', value: 1 },
  { label: '已退款', value: 2 }
]
const list = ref<any[]>([])
const lastPage = ref(1)

function statusText(s: number) {
  return { 1: '申请中', 2: '已退款', 3: '已拒绝', 4: '已取消' }[s] || ''
}
function badgeOf(r: any) {
  const s = Number(r.status)
  if (s === 2) return 'uc-badge--ok'
  if (s === 3) return 'uc-badge--hot'
  if (s === 1) return 'uc-badge--wait'
  return 'uc-badge--muted'
}
function goodsImg(g: any): string {
  return firstImage(g.logo || g.slider_image || g.image)
}
function goodsName(g: any): string {
  const n = String(g.goods_name || g.name || '')
  const r = g.rule && g.rule != 0 ? String(g.rule) : ''
  return r ? `${n} ${r}` : n
}

function setStatus(v: number) {
  router.push({ query: { status: v, page: undefined } })
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}

async function load() {
  try {
    const d = await apiGet<any>('/api/orderRefund/index', {
      page: page.value,
      limit: 10,
      status: status.value || undefined
    })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}
async function cancelRefund(r: any) {
  if (!confirm('确认取消退款申请？')) return
  try {
    await apiGet('/api/orderRefund/cancelRefund', { id: r.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}

useHead({ title: '退款/售后 - 电子元器件之家' })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.ao + .ao {
  margin-top: 16px;
}
.ao {
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  overflow: hidden;
  transition: box-shadow 0.22s ease, border-color 0.22s ease;
}
.ao:hover {
  border-color: #d3e2f2;
  box-shadow: var(--sh-soft);
}
.ao__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 12px 18px;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-bg);
}
.ao__meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
  min-width: 0;
  color: var(--c-label);
  font-size: 13px;
}
.ao__meta b {
  color: var(--c-ink-2);
  font-weight: 600;
}
.ao__dot {
  color: var(--c-line);
}
.ao__goods {
  padding: 6px 18px;
}
.ao__ft {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 13px 18px;
  border-top: 1px solid var(--c-line);
  background: var(--c-bg);
}
.ao__total {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-size: 13px;
}
.ao__totalnum {
  font-size: 19.5px;
}
.ao__acts {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
}

/* ---------- 响应式（窄屏适配，桌面端不变） ---------- */
@media (max-width: 760px) {
  /* 订单卡头/尾允许换行，避免状态与操作互相挤压 */
  .ao__hd,
  .ao__ft { flex-wrap: wrap; }
  .ao__hd { align-items: flex-start; }
  .ao__acts { margin-left: auto; }
}
@media (max-width: 480px) {
  /* 内边距收小 */
  .ao__hd,
  .ao__ft { padding: 10px 12px; }
  .ao__goods { padding: 4px 12px; }
  /* 卡尾改为竖排 */
  .ao__ft { flex-direction: column; align-items: flex-start; gap: 10px; }
  .ao__acts { margin-left: 0; }
  /* 商品行金额换行到下一行 */
  .uc-goods { flex-wrap: wrap; }
  .uc-goods__price { width: 100%; text-align: left; }
}
</style>
