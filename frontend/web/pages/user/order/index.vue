<template>
  <div class="content_detail uc-stack">
    <!-- 页头 -->
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的订单</h1>
        <p class="uc-head__sub">
          共 <b class="uc-num">{{ total }}</b> 笔订单，可按订单号检索
        </p>
      </div>
      <div class="uc-head__acts">
        <div class="uo-search">
          <svg class="uo-search__ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <input v-model.trim="keywords" type="text" placeholder="搜索订单号" autocomplete="off" @keyup.enter="doSearch">
          <button v-if="keywords" type="button" class="uo-search__clear" aria-label="清空" @click="clearSearch">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
        </div>
        <button class="u-btn" type="button" @click="doSearch">搜索</button>
      </div>
    </section>

    <!-- 订单列表 -->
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
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="3.5" width="15" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9 3.5h6v3H9z" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
          </span>
          <p>{{ keywords ? '没有匹配的订单' : '暂无订单' }}</p>
          <NuxtLink v-if="!keywords" class="u-btn" to="/cate/cates">去逛逛</NuxtLink>
        </div>

        <article v-for="o in list" :key="o.id" class="uo">
          <header class="uo__hd">
            <div class="uo__meta">
              <span class="uo__no">订单号 <b class="uc-num">{{ o.order_no }}</b></span>
              <span class="uo__dot">·</span>
              <span>{{ o.create_time }}</span>
              <span v-if="o.pay_txt" class="uc-badge uc-badge--muted">{{ o.pay_txt }}</span>
              <span v-if="o.ctype == 1" class="uc-badge uc-badge--hot">供应产品</span>
            </div>
            <span class="uc-badge" :class="badgeOf(o.status)">{{ o.status_txt || statusText(o.status) }}</span>
          </header>

          <div class="uo__goods">
            <div v-for="g in o.detail || []" :key="g.id" class="uc-goods">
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
                  <span v-if="o.refund_detail_id == g.id" class="uc-badge uc-badge--info">退款审批中</span>
                </div>
              </div>

              <div class="uc-goods__price">
                <div class="uc-money"><i>¥</i>{{ g.price }}</div>
                <div class="uc-muted uc-num">× {{ g.cart_num || g.num }}</div>
              </div>

              <div class="uo__gact">
                <button v-if="canRefund(o)" class="u-btn" type="button" @click="goRefund(o, g)">申请退款</button>
                <button v-if="canAppraise(o)" class="u-btn" type="button" @click="appraise(o, g)">评价</button>
              </div>
            </div>
          </div>

          <footer class="uo__ft">
            <div class="uo__total">
              <span class="uc-muted">实付金额</span>
              <span class="uc-money uo__totalnum"><i>¥</i>{{ o.pay_price }}</span>
            </div>
            <div class="uo__acts">
              <button v-if="o.status === 2" class="u-btn" type="button" @click="cancel(o)">取消订单</button>
              <button v-if="o.status === 2" class="u-btn is-primary" type="button" @click="pay(o)">去支付</button>
              <button v-if="o.delivery_no" class="u-btn" type="button" @click="express(o)">查看物流</button>
              <button v-if="o.status === 4 || o.status === 5" class="u-btn is-primary" type="button" @click="received(o)">确认收货</button>
              <NuxtLink class="u-btn" :to="`/user/order/${o.id}`">订单详情</NuxtLink>
            </div>
          </footer>
        </article>
      </div>

      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
    <!-- 微信扫码支付弹窗：在列表页直接完成支付 -->
    <QrPayModal
      v-model:open="qrOpen"
      :qr-url="qrUrl"
      :amount="qrAmount"
      :order-id="qrOrderId"
      @paid="onQrPaid"
      @close="onQrClose"
    />
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const router = useRouter()
const status = computed(() => (route.query.status !== undefined ? Number(route.query.status) : -1))
const page = computed(() => Number(route.query.page || 1))
const keywords = ref((route.query.keywords as string) || '')

const tabs = [
  { label: '全部订单', value: -1 },
  { label: '待支付', value: 2 },
  { label: '待发货', value: 3 },
  { label: '待收货', value: 4 },
  { label: '已完成', value: 6 }
]
const list = ref<any[]>([])
const lastPage = ref(1)
const total = computed(() => list.value.length)

// STATUS_TEXT：sp_order.status 的真实含义（与 config/order.php 的 order_status 一致）
const STATUS_TEXT: Record<number, string> = {
  1: '待确认',
  2: '待支付',
  3: '待发货',
  4: '待收货',
  5: '部分发货',
  6: '交易完成',
  7: '已取消',
  8: '已关闭',
  9: '库存不足'
}
// statusText：状态文案，优先用后端 status_txt，没有再查表
function statusText(s: number) {
  // 后端没给就用本地映射兜底
  return STATUS_TEXT[Number(s)] || ''
}
// badgeOf：状态标签配色（待支付警示、待发货收货信息色、完成成功色、结束中性色）
function badgeOf(s: number) {
  // 待支付
  if (Number(s) === 2) return 'uc-badge--wait'
  // 交易完成
  if (Number(s) === 6) return 'uc-badge--ok'
  // 已结束（取消/关闭/库存不足）
  if ([7, 8, 9].includes(Number(s))) return 'uc-badge--muted'
  // 其余（待确认/待发货/待收货/部分发货）
  return 'uc-badge--info'
}
// canRefund：该订单行是否可申请退款——已付款且还没结束（待发货/待收货/部分发货/交易完成）
function canRefund(o: any) {
  // pay_status=2 表示已付款
  return Number(o?.pay_status) === 2 && [3, 4, 5, 6].includes(Number(o?.status))
}
// canAppraise：该订单行是否可评价——交易完成且仍待评价（user_comments=1）
function canAppraise(o: any) {
  // 只有状态 6 且未评价才给入口
  return Number(o?.status) === 6 && Number(o?.user_comments) === 1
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
  router.push({ query: { status: v === -1 ? undefined : v, page: undefined, keywords: keywords.value || undefined } })
}
function doSearch() {
  router.push({ query: { ...route.query, keywords: keywords.value || undefined, page: undefined } })
}
function clearSearch() {
  keywords.value = ''
  router.push({ query: { ...route.query, keywords: undefined, page: undefined } })
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}

async function load() {
  try {
    const d = await apiGet<any>('/api/userOrder/index', {
      status: status.value,
      page: page.value,
      limit: 10,
      keywords: keywords.value || undefined
    })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}

async function pay(o: any) {
  try {
    const d: any = await apiPost('/api/userOrder/goPay', { order_id: o.id, pay_way: 1 })
    if (typeof d === 'string' && /^https?:\/\//.test(d)) {
      window.location.href = d
      return
    }
    // 微信扫码支付：取二维码链接弹窗展示，不再弹旧提示
    const qr = String(d?.qr_code || d?.code_url || d?.qrCode || '')
    // 有二维码就打开弹窗
    if (qr) {
      // 二维码内容
      qrUrl.value = qr
      // 应付金额，优先用后端返回的 pay_price
      qrAmount.value = d?.pay_price ?? o.pay_price ?? ''
      // 当前订单 id，供弹窗轮询支付状态
      qrOrderId.value = o.id
      // 打开弹窗
      qrOpen.value = true
      return
    }
    // 其它支付方式（如余额支付）给出提示
    alert('支付参数已生成，请在支付页完成支付')
  } catch (e: any) {
    alert(e?.message || '发起支付失败')
  }
}

// pay：扫码支付弹窗状态与回调（入口仍沿用上面的 pay）
// qrOpen：弹窗开关
const qrOpen = ref(false)
// qrUrl：微信 Native 支付二维码链接
const qrUrl = ref('')
// qrAmount：弹窗展示的应付金额
const qrAmount = ref<string | number>('')
// qrOrderId：当前发起支付的订单 id
const qrOrderId = ref<number | string>('')

// onQrPaid：弹窗检测支付成功后刷新订单列表
async function onQrPaid() {
  // 关闭弹窗
  qrOpen.value = false
  // 提示成功
  alert('支付成功')
  // 重新拉列表，状态变成待发货
  await load()
}

// onQrClose：用户关闭弹窗后刷新列表，保留待支付状态
async function onQrClose() {
  // 关闭弹窗
  qrOpen.value = false
  // 刷新列表
  await load()
}
async function cancel(o: any) {
  if (!confirm('确认取消该订单？')) return
  try {
    await apiGet('/api/userOrder/cancel', { id: o.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
async function received(o: any) {
  try {
    await apiGet('/api/userOrder/received', { id: o.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
async function express(o: any) {
  try {
    const d: any = await apiGet('/api/userOrder/express', { id: o.id })
    const detail = (d?.detail || []).map((x: any) => `${x.time || ''} ${x.context || x.status || ''}`).join('\n')
    alert(`物流公司：${d?.express_name || '-'}\n单号：${d?.delivery_no || '-'}\n\n${detail || '暂无物流信息'}`)
  } catch (e: any) {
    alert(e?.message || '获取物流失败')
  }
}
// goRefund：点「申请退款」时带上订单 id 与明细 id 跳到「退款申请」页（原先误把订单 id 当成退款 id 跳详情页，查不到数据）
function goRefund(o: any, g: any) {
  navigateTo(`/user/refund/apply?order_id=${o.id}&order_detail_id=${g.id}`)
}
function appraise(o: any, g: any) {
  navigateTo(`/user/appraise?order_id=${o.id}&order_detail_id=${g.id}`)
}

useHead({ title: '我的订单 - 电子元器件之家' })
await load()
watch(() => route.query, load)
</script>

<style scoped>
/* 订单号检索 */
.uo-search {
  position: relative;
  display: flex;
  align-items: center;
  width: 230px;
  height: 36px;
  padding: 0 10px 0 13px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.uo-search:hover {
  border-color: #bcd6f0;
}
.uo-search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.uo-search__ico {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.uo-search:focus-within .uo-search__ico {
  color: var(--c-accent);
}
.uo-search input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 8px;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
}
.uo-search input::placeholder {
  color: #a7b4c4;
}
.uo-search__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  cursor: pointer;
  transition: var(--ease);
}
.uo-search__clear:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.uo-search__clear svg {
  width: 12px;
  height: 12px;
}

/* 单笔订单 */
.uo + .uo {
  margin-top: 16px;
}
.uo {
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  overflow: hidden;
  transition: box-shadow 0.22s ease, border-color 0.22s ease;
}
.uo:hover {
  border-color: #d3e2f2;
  box-shadow: var(--sh-soft);
}
.uo__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 12px 18px;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-bg);
}
.uo__meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
  min-width: 0;
  color: var(--c-label);
  font-size: 13px;
}
.uo__no b {
  color: var(--c-ink-2);
  font-weight: 600;
}
.uo__dot {
  color: var(--c-line);
}
.uo__goods {
  padding: 6px 18px;
}
.uo__gact {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
}
.uo__gact .u-btn {
  height: 30px;
  padding: 0 12px;
  font-size: 13px;
}
.uo__ft {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 13px 18px;
  border-top: 1px solid var(--c-line);
  background: var(--c-bg);
}
.uo__total {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-size: 13px;
}
.uo__totalnum {
  font-size: 19.5px;
}
.uo__acts {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 0 0 auto;
}

/* 响应式 */
@media (max-width: 980px) {
  /* 页头竖排，搜索框自适应拉伸 */
  .uc-head {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .uc-head__acts {
    width: 100%;
    flex-wrap: wrap;
    justify-content: flex-start;
  }
  .uo-search {
    flex: 1 1 200px;
    width: auto;
    min-width: 180px;
  }
}
@media (max-width: 760px) {
  /* 订单头/底栏改竖排，商品行允许换行 */
  .uc-head {
    padding: 15px 16px;
  }
  .uo__hd {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
  .uo__goods {
    padding: 6px 14px;
  }
  .uo__ft {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  .uo__acts {
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .uc-goods {
    flex-wrap: wrap;
  }
  .uc-tabs {
    flex-wrap: wrap;
  }
}
@media (max-width: 480px) {
  /* 搜索框与操作按钮占满整行 */
  .uo-search {
    width: 100%;
  }
  .uo__acts {
    justify-content: flex-start;
  }
}
</style>
