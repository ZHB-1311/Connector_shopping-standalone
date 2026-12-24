<template>
  <article class="pt-card">
    <div class="pt-media-wrap">
      <NuxtLink class="pt-media" :to="to">
        <span v-if="lowCount > 1" class="pt-low" :title="`同型号 ${lowCount} 个`">{{ lowCount }}</span>
        <img v-if="img && !imgFail" :src="img" :alt="plain(goods.name)" loading="lazy" decoding="async" @error="imgFail = true">
        <span v-else class="pt-noimg">暂无图片</span>
        <CardStaffActions v-if="showStaff" :goods="goods" />
      </NuxtLink>
    </div>

    <div class="pt-body">
      <NuxtLink class="pt-name" :to="to" :title="plain(goods.name)">
        <span v-if="highlight" v-html="highlighted(goods.name)" />
        <template v-else>{{ plain(goods.name) || '—' }}</template>
      </NuxtLink>
      <p class="pt-sku" :title="plain(goods.sku)">
        <span class="pt-sku-text">
          <span v-if="highlight" v-html="highlighted(goods.sku)" />
          <template v-else>{{ plain(goods.sku) || '—' }}</template>
        </span>
        <button class="pt-add" :class="{ 'is-added': added }" type="button" :disabled="busy" :title="busy ? (added ? '移除中…' : '加入中…') : (added ? '从购物车移除' : '加入购物车')" :aria-label="added ? '从购物车移除' : '加入购物车'" @click.prevent="onToggleCart($event)">
          <svg v-if="added" class="pt-cart-icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1 1 0 0 0 20 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z" fill="currentColor" />
          </svg>
          <svg v-else class="pt-cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1 1 0 0 0 20 4H5.21l-.94-2H1z" />
            <circle cx="7" cy="20" r="1.4" />
            <circle cx="17" cy="20" r="1.4" />
          </svg>
        </button>
      </p>
      <div class="pt-foot">
        <span class="pt-price">
          <i>¥</i><b class="num">{{ priceText }}</b>
          <em v-if="clearanceText" class="pt-clr">{{ clearanceText }}</em>
        </span>
        <span v-if="pack" class="pt-pack" :title="pack">{{ pack }}</span>
      </div>
    </div>

    <span v-if="tip" class="pt-tip" :class="{ 'is-err': tipErr }">{{ tip }}</span>
  </article>
</template>

<script setup lang="ts">
import { firstImage } from '~/composables/useApi'

const props = withDefaults(
  defineProps<{
    goods: any
    href?: string
    /** 员工(管理员/运维)操作浮层：分类/搜索页用 */
    showStaff?: boolean
    /** 搜索关键词：命中处高亮（先转义再包 <em>，不走原始 HTML） */
    highlight?: string
  }>(),
  { href: '', showStaff: false, highlight: '' }
)

const { addToCart, removeFromCart } = useCart()
// flyToCart：复用通用飞入动画，加购成功后把红色角标飞到页头购物车
const { flyToCart } = useFlyToCart()

const imgFail = ref(false)
const img = computed(
  () => String(props.goods?.pic || '') || firstImage(props.goods?.slider_image) || firstImage(props.goods?.logoimg)
)
const lowCount = computed(() => Number(props.goods?.low) || 0)
const to = computed(() => props.href || `/goods/${props.goods?.id}`)

// 旧站口径：价格优先取「最高数量档单价」（pricex），列表接口没给时按梯度最后一档，再退回基础售价
const priceText = computed(() => {
  const g = props.goods || {}
  let n = Number(g.pricex)
  if (!Number.isFinite(n) || n <= 0) {
    const ladder = Array.isArray(g.listprice) ? g.listprice : []
    for (const t of ladder) {
      const v = Number(t?.price || 0)
      if (v > 0) n = v
    }
  }
  if (!Number.isFinite(n) || n <= 0) n = Number(g.price || 0)
  return Number.isFinite(n) && n > 0 ? n.toFixed(2) : '面议'
})
// 旧站口径：最小包装数 + 包装单位，如 3000个/编带
const pack = computed(() => {
  const g = props.goods || {}
  const bzs = Number(g.bzs) || 0
  const bzdw = String(g.bzdw || '').trim()
  if (bzs > 0 && bzdw && bzdw !== '--') return `${bzs}个/${bzdw}`
  if (bzdw && bzdw !== '--') return bzdw
  return bzs > 0 ? `${bzs}个` : ''
})
const clearanceText = computed(() => {
  const t = String(props.goods?.clearance?.discount_text || '').trim()
  return t ? t : ''
})

/* 搜索结果里的 name/sku 自带 <span> 高亮标记：取纯文本用于 title/alt */
function plain(s: any) {
  return String(s ?? '').replace(/<[^>]*>/g, '')
}
function esc(s: any) {
  return String(s ?? '').replace(/[&<>"']/g, (c) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] as string)
  )
}
function highlighted(s: any) {
  // 搜索结果里 name/sku 自带 <span class="fbg-s"> 高亮标记：先剥标签再转义，避免把 HTML 当文字显示
  const text = esc(plain(s))
  const kw = String(props.highlight || '').trim()
  if (!kw) return text
  const k = esc(kw).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  if (!k) return text
  try {
    return text.replace(new RegExp(k, 'gi'), (m) => `<em>${m}</em>`)
  } catch {
    return text
  }
}

const busy = ref(false)
const tip = ref('')
const tipErr = ref(false)
// added：标记本次加购成功，用于把购物车图标从线性切成实心
const added = ref(false)
// cartId：加购成功后记住这条购物车记录的主键 id；取消加入时要靠它调移除接口
const cartId = ref(0)
let tipTimer: ReturnType<typeof setTimeout> | null = null

// showTip：在卡片中央弹出提示文字，1.8 秒后自动消失；图标状态不受影响
function showTip(err: boolean, text: string) {
  tipErr.value = err
  tip.value = text
  // 先清掉上一次还没触发的定时器，避免连续操作时提示被旧定时器提前清掉
  if (tipTimer) clearTimeout(tipTimer)
  tipTimer = setTimeout(() => {
    // 只清提示文字；实心/线性图标保持到下次点击或页面刷新
    tip.value = ''
  }, 1800)
}

// onToggleCart：点购物车按钮时在「加入/取消」之间切换——没加过就加入，加过（本次会话内）就移除
async function onToggleCart(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  // 请求在飞时忽略重复点击，防止加入和移除交叉执行
  if (busy.value) return
  // 已加入状态：本次点击视为「取消加入」，用之前记住的 cartId 调移除接口
  if (added.value && cartId.value) {
    busy.value = true
    // 调移除接口，成功后角标数字减少
    const r = await removeFromCart(cartId.value)
    busy.value = false
    // 无 msg 的失败代表已跳登录页，不再弹提示
    if (!r.ok && !r.msg) return
    // 移除失败时弹出红色错误提示
    if (!r.ok) {
      showTip(true, r.msg || '移除失败')
      return
    }
    // 移除成功：图标切回线性，并清掉记忆的 cartId，下次点击重新走加购
    added.value = false
    cartId.value = 0
    showTip(false, '已从购物车移除')
    return
  }
  // 未加入状态：先清掉上次的实心状态，失败时保持线性图标
  added.value = false
  busy.value = true
  // 调加购接口；type=1 已在 useCart 里带上，成功后角标数字增加
  const r = await addToCart(props.goods, Number(props.goods?.moq || 1))
  busy.value = false
  // 无 msg 的失败代表已跳登录页，不再弹提示
  if (!r.ok && !r.msg) return
  // 加购失败时弹出红色错误提示
  if (!r.ok) {
    showTip(true, r.msg || '加入购物车失败')
    return
  }
  // 成功后把线性图标切成实心图标
  added.value = true
  // 后端 type=1 时会返回当前购物车全量 cartlist：按商品 id 找到本商品那条，记住主键 id 供下次取消用
  const list = Array.isArray(r.data?.cartlist) ? r.data.cartlist : []
  const row = list.find((c: any) => Number(c.goods_id) === Number(props.goods?.id))
  cartId.value = Number(row?.id) || 0
  // 红色小角标飞入购物车
  flyToCart(source, String(img.value || ''), '.hd-cart__ico')
  showTip(false, '已加入购物车')
}

onBeforeUnmount(() => { if (tipTimer) clearTimeout(tipTimer) })
</script>

<style scoped>
/* 旧站紧凑卡片：图片占卡片绝大部分，名称/料号各一行，价格与包装同一行 */
.pt-card {
  position: relative;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
  content-visibility: auto;
  contain-intrinsic-size: 315px;
}
.pt-card:hover {
  transform: translateY(-2px);
  border-color: var(--c-accent);
  box-shadow: var(--sh-hover);
}
.pt-media-wrap {
  position: relative;
}
.pt-media {
  position: relative;
  display: block;
  /* 图区 4:3（恢复之前的版式；1:1 会把卡片纵向撑高、图片区过大） */
  aspect-ratio: 4 / 3;
  padding: 0;
  background: #fff;
}
.pt-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}
.pt-card:hover .pt-media img {
  transform: scale(1.04);
}
.pt-low {
  position: absolute;
  top: 6px;
  left: 6px;
  z-index: 2;
  min-width: 20px;
  padding: 1px 6px;
  border-radius: var(--r-pill);
  background: rgba(11, 31, 51, 0.62);
  color: #fff;
  font-size: 11.5px;
  line-height: 16px;
  text-align: center;
}
.pt-noimg {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--c-label);
  font-size: 12.5px;
}
.pt-body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  padding: 4px 8px 7px;
}
.pt-name {
  display: block;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 15.5px;
  font-weight: 600;
  line-height: 21px;
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pt-name:hover {
  color: var(--c-accent);
}
.pt-name :deep(em) {
  color: var(--c-hot);
  font-style: normal;
}
.pt-sku {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 4px 0 0;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 14.5px;
  line-height: 20px;
}
.pt-sku-text {
  flex: 1 1 auto;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pt-sku :deep(em) {
  color: var(--c-hot);
  font-style: normal;
}
.pt-foot {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 6px;
  margin-top: 1px;
}
.pt-price {
  display: inline-flex;
  align-items: baseline;
  min-width: 0;
  color: var(--c-price);
  font-weight: 400;
  line-height: 24px;
  white-space: nowrap;
}
.pt-price i {
  font-size: 13.5px;
  font-style: normal;
}
.pt-price b {
  font-size: 21.5px;
  font-weight: 400;
  letter-spacing: -0.2px;
}
.pt-price .pt-clr {
  margin-left: 4px;
  padding: 0 4px;
  border-radius: var(--r-xs);
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: 11.5px;
  font-style: normal;
  font-weight: 600;
  line-height: 16px;
}
.pt-pack {
  flex: 0 1 auto;
  overflow: hidden;
  color: var(--c-muted);
  font-size: 13.5px;
  line-height: 23px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pt-add {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-label, #9aa5b1);
  font-size: 18px;
  cursor: pointer;
  transition: color 0.18s ease;
}
.pt-add:hover,
.pt-add:focus-visible {
  color: var(--c-accent-dark);
}
.pt-add.is-added {
  color: var(--c-accent);
}
.pt-add.is-added:hover,
.pt-add.is-added:focus-visible {
  color: var(--c-accent-dark);
}
.pt-add:disabled {
  opacity: 0.6;
  cursor: default;
}
.pt-cart-icon {
  display: block;
  width: 20px;
  height: 20px;
}
.pt-tip {
  position: absolute;
  top: 50%;
  left: 50%;
  z-index: 5;
  padding: 6px 12px;
  border-radius: var(--r-xs);
  background: rgba(11, 31, 51, 0.86);
  color: #fff;
  font-size: 12.5px;
  white-space: nowrap;
  transform: translate(-50%, -50%);
}
.pt-tip.is-err {
  background: rgba(217, 45, 32, 0.92);
}
</style>
