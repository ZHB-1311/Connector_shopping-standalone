<template>
  <div class="main-content">
    <div class="content">
      <!-- 沉浸式用户 Banner -->
      <section class="ud-hero">
        <div class="ud-hero__glow" aria-hidden="true"></div>
        <div class="ud-hero__body">
          <div class="ud-hero__id">
            <span class="ud-hero__avatar">
              <img :src="avatar" :alt="nickname" />
            </span>
            <div class="ud-hero__meta">
              <h1 class="ud-hero__name">{{ nickname }}</h1>
              <div class="ud-hero__tags">
                <span class="ud-tag ud-tag--vip">{{ levelText }}</span>
                <!-- 灰标(分组名)与橙标文案相同时不重复显示;分组有额外信息(admin 等)才展示 -->
                <span v-if="group && group !== levelText" class="ud-tag">{{ group }}</span>
              </div>
            </div>
          </div>

          <div class="ud-hero__acts">
            <NuxtLink v-if="sellerId" class="ud-ghost" target="_blank" :to="`/store/${sellerId}`">店铺首页</NuxtLink>
            <NuxtLink class="ud-ghost" :to="'/vip'">会员中心</NuxtLink>
            <a class="ud-ghost" target="_blank" href="/merchant/#/login">商户后台</a>
          </div>
        </div>

        <dl class="ud-hero__info">
          <div class="ud-info">
            <dt>手机号码</dt>
            <dd>
              <span class="num">{{ phoneText }}</span>
              <button class="ud-eye" type="button" :title="showPhone ? '隐藏' : '显示'" @click="showPhone = !showPhone">
                <svg v-if="showPhone" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12S6 5.8 12 5.8 21.5 12 21.5 12 18 18.2 12 18.2 2.5 12 2.5 12Z" fill="none" stroke="currentColor" stroke-width="1.6" /><circle cx="12" cy="12" r="2.9" fill="none" stroke="currentColor" stroke-width="1.6" /></svg>
                <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4l16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="M9.6 6.3A9.6 9.6 0 0 1 12 5.8c6 0 9.5 6.2 9.5 6.2a17 17 0 0 1-3.5 4.2M6.4 8.1A17 17 0 0 0 2.5 12S6 18.2 12 18.2c1 0 1.9-.2 2.7-.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
              </button>
            </dd>
          </div>
          <div class="ud-info">
            <dt>会员编号</dt>
            <dd class="num">{{ info.code || '—' }}</dd>
          </div>
          <div class="ud-info">
            <dt>账户余额</dt>
            <dd class="num ud-info--price">¥{{ money(info.balance) }}</dd>
          </div>
          <div class="ud-info">
            <dt>可用积分</dt>
            <dd class="num">{{ info.integral ?? 0 }}</dd>
          </div>
        </dl>
      </section>

      <!-- 订单状态条 -->
      <section class="ud-orders">
        <NuxtLink v-for="o in orderStats" :key="o.key" class="ud-order" :to="o.to">
          <span class="ud-order__ico" v-html="o.icon"></span>
          <span class="ud-order__cnt num">{{ o.count }}</span>
          <span class="ud-order__label">{{ o.label }}</span>
          <span v-if="o.count > 0" class="ud-order__dot"></span>
        </NuxtLink>
      </section>

      <!-- 快捷操作 Bento -->
      <section class="ud-quick">
        <NuxtLink v-for="q in quickCards" :key="q.to + q.title" class="ud-card" :to="q.to">
          <span class="ud-card__ico" :class="`is-${q.tone}`" v-html="q.icon"></span>
          <div class="ud-card__body">
            <h3 class="ud-card__title">{{ q.title }}</h3>
            <p class="ud-card__desc" :class="{ 'is-alert': q.alert }">{{ q.desc }}</p>
          </div>
          <svg class="ud-card__go" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </NuxtLink>
      </section>

      <!-- 浏览记录：时间轴 -->
      <section class="ud-activity">
        <header class="ud-activity__head">
          <h2>浏览记录</h2>
          <span class="ud-activity__cnt num">{{ pvlist.length }}</span>
        </header>

        <ul v-if="pvlist.length" class="ud-timeline">
          <li v-for="(l, i) in pvlist" :key="l.id || i" class="ud-tl-item">
            <span class="ud-tl-item__line" aria-hidden="true"></span>
            <NuxtLink class="ud-tl-item__link" :to="`/goods/${l.goods_id}`">
              <span class="ud-tl-item__pic">
                <img v-if="picOf(l, i)" :src="picOf(l, i)" :alt="l.name" @error="markFail(i)" />
                <span v-else class="ud-tl-item__ph">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
                </span>
              </span>
              <span class="ud-tl-item__main">
                <span class="ud-tl-item__name" :title="pvName(l)">{{ pvName(l) }}</span>
                <span class="ud-tl-item__sku sku">{{ l.sku || '—' }}</span>
              </span>
              <time class="ud-tl-item__time">{{ relTime(l.create_time) }}</time>
              <span class="ud-tl-item__go">查看详情</span>
            </NuxtLink>
          </li>
        </ul>

        <p v-else class="ud-activity__empty">暂无浏览记录</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
import { money } from '~/composables/useApi'
useHead({ title: '个人中心 - 电子元器件之家' })
const { user, fetchUser } = useAuth()

const data = ref<any>(null)
try {
  data.value = await apiGet<any>('/api/user/index')
  if (data.value?.userInfo) user.value = data.value.userInfo
} catch {
  await fetchUser()
}

const info = computed<any>(() => data.value?.userInfo || user.value || {})
const nickname = computed(() => info.value.nickname || info.value.phone || '会员')
const avatar = computed(() => info.value.avatar || '/statics/home/default/image/avatar.jpeg')
// group:分组名展示——后端现在会返回真实分组(VIP/用户/admin),「用户」在标签里展示成「普通用户」更直观
const group = computed(() => {
  const g = data.value?.group || ''
  return g === '用户' ? '普通用户' : (g || '普通用户')
})
// levelText:橙标身份——有生效中的付费会员卡(svip),或分组已是 VIP(3) 即显示 VIP会员;
// 旧等级字段 vip_level 已下线恒 0,不再作为判断依据
const levelText = computed(() => {
  if (info.value.svip || Number(info.value.group_id) === 3) return 'VIP会员'
  return '普通用户'
})
const sellerId = computed(() => info.value.seller_id || 0)
const pvlist = computed<any[]>(() => data.value?.pvlist || [])

const showPhone = ref(false)
const phoneText = computed(() => {
  const p = String(info.value.phone || '')
  if (!p) return '—'
  if (showPhone.value) return p
  return p.length >= 7 ? `${p.slice(0, 3)}****${p.slice(-4)}` : p
})

const orderBar = computed<any>(() => data.value?.orderBar || {})
const orderStats = computed(() => [
  { key: 'unPaid', label: '待付款', count: Number(orderBar.value.unPaid || 0), to: '/user/order', icon: '<svg viewBox="0 0 24 24"><rect x="3.5" y="6" width="17" height="12.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>' },
  { key: 'unExpress', label: '待发货', count: Number(orderBar.value.unExpress || 0), to: '/user/order', icon: '<svg viewBox="0 0 24 24"><path d="M3.5 8.5 12 4.2l8.5 4.3-8.5 4.3z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M3.5 8.5v7.3L12 20l8.5-4.2V8.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>' },
  { key: 'unReceive', label: '待收货', count: Number(orderBar.value.unReceive || 0), to: '/user/order', icon: '<svg viewBox="0 0 24 24"><path d="M2.5 7.5h11v9h-11z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M13.5 11h4l3 3v2.5h-7z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="6.5" cy="18.4" r="1.7" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="17" cy="18.4" r="1.7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>' },
  { key: 'unAppraise', label: '待评价', count: Number(orderBar.value.unAppraise || 0), to: '/user/order', icon: '<svg viewBox="0 0 24 24"><path d="M12 4.2 14.3 9l5.2.7-3.8 3.6.9 5.2-4.6-2.5-4.6 2.5.9-5.2L4.5 9.7 9.7 9z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>' },
  { key: 'refund', label: '退款/售后', count: Number(orderBar.value.refund || 0), to: '/user/afterOrder', icon: '<svg viewBox="0 0 24 24"><path d="M20 12a8 8 0 1 1-2.6-5.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M20 4.5V9h-4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>' }
])

const orderNum = computed(() => Number(data.value?.orderNum || 0))
const collectNum = computed(() => Number(data.value?.userCollection || 0))
const couponNum = computed(() => Number(info.value.couponNum || 0))

const quickCards = computed(() => [
  {
    to: '/user/personal',
    title: '安全设置',
    desc: '修改密码 · 绑定手机',
    tone: 'blue',
    icon: '<svg viewBox="0 0 24 24"><path d="M12 3.4 19.5 6v6.1c0 4.4-3.1 7.5-7.5 8.5-4.4-1-7.5-4.1-7.5-8.5V6z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.3 12.2l2 2 3.5-3.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  },
  {
    to: '/user/order',
    title: '我的订单',
    desc: orderNum.value > 0 ? `共 ${orderNum.value} 笔订单` : '查看所有订单',
    tone: 'orange',
    icon: '<svg viewBox="0 0 24 24"><rect x="4.5" y="3.5" width="15" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 3.5h6v3H9z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8.5 11h7M8.5 14.5h7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>'
  },
  {
    to: '/user/collect',
    title: '我的收藏',
    desc: collectNum.value > 0 ? `已收藏 ${collectNum.value} 件` : '收藏的商品',
    tone: 'rose',
    icon: '<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-9.4A4.1 4.1 0 0 1 12 7.6a4.1 4.1 0 0 1 7 3c0 5-7 9.4-7 9.4Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
  },
  {
    to: '/user/coupon',
    title: '优惠券',
    desc: couponNum.value > 0 ? `${couponNum.value} 张可用` : '暂无可用券',
    tone: 'green',
    alert: couponNum.value > 0,
    icon: '<svg viewBox="0 0 24 24"><path d="M3 8.5V6.5h18v2a2.5 2.5 0 0 0 0 5v2H3v-2a2.5 2.5 0 0 0 0-5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.5 8v6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="2 2.4" stroke-linecap="round"/></svg>'
  }
])

const failMap = ref<Record<number, boolean>>({})
function picOf(l: any, i: number): string {
  if (failMap.value[i]) return ''
  return String(l?.pic || '')
}
function markFail(i: number) {
  failMap.value[i] = true
}
/* pvlist 的 name 字段里已把料号拼接在末尾，展示时去掉重复 */
function pvName(l: any): string {
  const n = String(l?.name || '')
  const s = String(l?.sku || '')
  if (s && n.endsWith(s)) return n.slice(0, -s.length).trim()
  return n
}
onMounted(() => {
  /* SSR 首屏渲染的图片若在 hydration 前已加载失败，error 事件不会被 Vue 捕获；
     这里按行轮询兜底（含延迟失败的情况） */
  const sweep = () => {
    document.querySelectorAll('.ud-tl-item').forEach((row, i) => {
      const img = row.querySelector<HTMLImageElement>('.ud-tl-item__pic img')
      if (img && img.complete && img.naturalWidth === 0) markFail(i)
    })
  }
  sweep()
  setTimeout(sweep, 1500)
  setTimeout(sweep, 4000)
})
function relTime(v: any): string {
  const s = String(v || '')
  if (!s) return ''
  const t = new Date(s.replace(/-/g, '/')).getTime()
  if (!Number.isFinite(t)) return s.slice(5, 16)
  const diff = Date.now() - t
  const day = 86400000
  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)} 分钟前`
  if (diff < day) return `${Math.floor(diff / 3600000)} 小时前`
  if (diff < day * 2) return '昨天'
  if (diff < day * 30) return `${Math.floor(diff / day)} 天前`
  return s.slice(5, 10)
}
</script>

<style scoped>
/* ---------- 沉浸式 Banner ---------- */
.ud-hero {
  position: relative;
  overflow: hidden;
  padding: 24px 26px 20px;
  margin-bottom: 16px;
  border-radius: var(--r-md);
  background: linear-gradient(130deg, #101a2e 0%, #16233c 48%, #1b3050 100%);
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.16);
}
.ud-hero__glow {
  position: absolute;
  top: -80px;
  right: -60px;
  width: 280px;
  height: 280px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(0, 148, 232, 0.34), transparent 68%);
  pointer-events: none;
}
.ud-hero__body {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}
.ud-hero__id {
  display: flex;
  align-items: center;
  gap: 16px;
  min-width: 0;
}
.ud-hero__avatar {
  position: relative;
  display: inline-flex;
  flex: 0 0 auto;
  width: 66px;
  height: 66px;
  border-radius: 50%;
  padding: 2px;
  background: linear-gradient(135deg, #35b0f0, #1d6fe8 55%, #7c5cf0);
}
.ud-hero__avatar img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
  background: #fff;
}
.ud-hero__meta {
  min-width: 0;
}
.ud-hero__name {
  margin: 0 0 8px;
  color: #fff;
  font-size: 22.5px;
  font-weight: 700;
  letter-spacing: 0.01em;
}
.ud-hero__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}
.ud-tag {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.12);
  color: rgba(255, 255, 255, 0.86);
  font-size: 12px;
}
.ud-tag--vip {
  background: linear-gradient(135deg, #f0b429, var(--c-price));
  color: #fff;
  font-weight: 600;
}
.ud-hero__acts {
  display: flex;
  gap: 8px;
  flex: 0 0 auto;
}
.ud-ghost {
  height: 34px;
  padding: 0 16px;
  border: 1px solid rgba(255, 255, 255, 0.26);
  border-radius: var(--r-pill);
  color: rgba(255, 255, 255, 0.9);
  font-size: 13.5px;
  line-height: 32px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ud-ghost:hover {
  border-color: rgba(255, 255, 255, 0.6);
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
}
.ud-hero__info {
  position: relative;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin: 20px 0 0;
  padding-top: 16px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}
.ud-info {
  margin: 0;
  min-width: 0;
}
.ud-info dt {
  margin-bottom: 5px;
  color: rgba(255, 255, 255, 0.5);
  font-size: 12px;
}
.ud-info dd {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  overflow: hidden;
  color: #fff;
  font-size: 15.5px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ud-info--price {
  color: #ffca7a;
}
.ud-eye {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: rgba(255, 255, 255, 0.55);
  cursor: pointer;
}
.ud-eye svg {
  width: 14px;
  height: 14px;
}
.ud-eye:hover {
  color: #fff;
}

/* ---------- 订单状态条 ---------- */
.ud-orders {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
  padding: 18px 20px;
  margin-bottom: 16px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ud-order {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 8px 0;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ud-order:hover {
  background: var(--c-bg);
}
.ud-order__ico {
  display: inline-flex;
  width: 24px;
  height: 24px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.ud-order__ico :deep(svg) {
  width: 100%;
  height: 100%;
}
.ud-order:hover .ud-order__ico {
  color: var(--c-accent);
}
.ud-order__cnt {
  color: var(--c-ink-2);
  font-size: 18.5px;
  font-weight: 700;
}
.ud-order__label {
  color: var(--c-label);
  font-size: 13px;
}
.ud-order__dot {
  position: absolute;
  top: 4px;
  right: calc(50% - 26px);
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--c-hot);
}

/* ---------- 快捷 Bento ---------- */
.ud-quick {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin-bottom: 16px;
}
.ud-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px 20px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  text-decoration: none;
  transition: box-shadow 0.24s ease, transform 0.24s ease;
}
.ud-card:hover {
  box-shadow: var(--sh-soft-hover, 0 12px 32px rgba(0, 0, 0, 0.08));
  transform: translateY(-2px);
}
.ud-card__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 44px;
  height: 44px;
  border-radius: var(--r-sm);
}
.ud-card__ico svg {
  width: 22px;
  height: 22px;
}
.ud-card__ico.is-blue {
  background: var(--c-accent-soft);
  color: #1d6fe8;
}
.ud-card__ico.is-orange {
  background: #fff3e8;
  color: var(--c-price);
}
.ud-card__ico.is-rose {
  background: #ffeef0;
  color: #e6455a;
}
.ud-card__ico.is-green {
  background: var(--c-green-soft);
  color: var(--c-green);
}
.ud-card__body {
  flex: 1 1 auto;
  min-width: 0;
}
.ud-card__title {
  margin: 0 0 3px;
  color: var(--c-ink-2);
  font-size: 15.5px;
  font-weight: 600;
}
.ud-card__desc {
  margin: 0;
  overflow: hidden;
  color: var(--c-label);
  font-size: 13px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ud-card__desc.is-alert {
  color: var(--c-price);
  font-weight: 600;
}
.ud-card__go {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-line);
  transition: transform 0.2s ease, color 0.2s ease;
}
.ud-card:hover .ud-card__go {
  color: var(--c-accent);
  transform: translateX(3px);
}

/* ---------- 浏览记录时间轴 ---------- */
.ud-activity {
  padding: 20px 22px 12px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ud-activity__head {
  display: flex;
  align-items: center;
  gap: 9px;
  padding-bottom: 14px;
  margin-bottom: 6px;
  border-bottom: 1px solid var(--c-line);
}
.ud-activity__head h2 {
  margin: 0;
  color: var(--c-ink-2);
  font-size: 16.5px;
  font-weight: 700;
}
.ud-activity__cnt {
  padding: 1px 9px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 12px;
}
.ud-timeline {
  margin: 0;
  padding: 0;
  list-style: none;
}
.ud-tl-item {
  position: relative;
  padding-left: 16px;
}
.ud-tl-item__line {
  position: absolute;
  left: 3px;
  top: 0;
  bottom: 0;
  width: 1px;
  background: var(--c-line);
}
.ud-tl-item:first-child .ud-tl-item__line {
  top: 26px;
}
.ud-tl-item:last-child .ud-tl-item__line {
  bottom: calc(100% - 26px);
}
.ud-tl-item__line::before {
  content: '';
  position: absolute;
  left: -3px;
  top: 22px;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c-line);
  transition: background 0.2s ease;
}
.ud-tl-item__link {
  position: relative;
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 11px 12px;
  border-radius: var(--r-sm);
  color: inherit;
  text-decoration: none;
  transition: background 0.2s ease;
}
.ud-tl-item__link:hover {
  background: var(--c-bg);
}
.ud-tl-item__link:hover .ud-tl-item__line::before {
  background: var(--c-accent);
}
.ud-tl-item__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 60px;
  height: 60px;
  overflow: hidden;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.ud-tl-item__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ud-tl-item__ph {
  display: inline-flex;
  width: 28px;
  height: 28px;
  color: var(--c-line);
}
.ud-tl-item__ph svg {
  width: 100%;
  height: 100%;
}
.ud-tl-item__main {
  display: flex;
  flex-direction: column;
  gap: 5px;
  flex: 1 1 auto;
  min-width: 0;
}
.ud-tl-item__name {
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14.5px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ud-tl-item__sku {
  font-size: 12.5px;
}
.ud-tl-item__time {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12.5px;
  font-variant-numeric: tabular-nums;
}
.ud-tl-item__go {
  flex: 0 0 auto;
  padding: 4px 12px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 12.5px;
  opacity: 0;
  transform: translateX(-6px);
  transition: var(--ease, all 0.2s ease-in-out);
}
.ud-tl-item__link:hover .ud-tl-item__go {
  opacity: 1;
  transform: translateX(0);
}
.ud-activity__empty {
  padding: 26px 0;
  margin: 0;
  color: var(--c-label);
  font-size: 13.5px;
  text-align: center;
}

@media (max-width: 1200px) {
  .ud-hero__info {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .ud-quick {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
