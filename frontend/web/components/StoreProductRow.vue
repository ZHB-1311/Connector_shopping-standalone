<template>
  <article class="sr-row">
    <NuxtLink class="sr-media" :to="`/goods/${g.id}`">
      <img v-if="img" :src="img" :alt="g.sku" loading="lazy">
      <span v-else>暂无图片</span>
    </NuxtLink>

    <div class="sr-info">
      <p class="sr-line"><span>商品料号:</span><NuxtLink :to="`/goods/${g.id}`">{{ g.sku || '—' }}</NuxtLink></p>
      <p class="sr-line"><span>商品名称:</span>{{ g.name || '—' }}</p>
      <p v-if="brand" class="sr-line"><span>品牌:</span>{{ brand }}</p>
      <p class="sr-line"><span>商品编号:</span>{{ g.pcode || '--' }}</p>
      <p v-if="catePath" class="sr-line"><span>类目:</span>{{ catePath }}</p>
      <div class="sr-tools">
        <button type="button" :class="{ 'is-on': collected }" @click="onCollect">{{ collected ? '已收藏' : '收藏' }}</button>
        <a v-if="g.epdf" :href="g.epdf" target="_blank" rel="noopener">数据手册</a>
        <button v-else type="button" disabled>数据手册</button>
        <NuxtLink v-if="Number(g.low) > 1" :to="`/goods/${g.id}`">替代料({{ Number(g.low) - 1 }})</NuxtLink>
      </div>
    </div>

    <ul class="sr-params">
      <li v-for="(a, i) in params" :key="i" :title="`${a.name}：${a.value}`"><em>{{ a.name }}:</em><span>{{ a.value }}</span></li>
      <li v-if="!params.length" class="sr-na">—</li>
    </ul>

    <div class="sr-coupon"><span>—</span></div>

    <div class="sr-price">
      <div v-for="(t, i) in ladders" :key="i" :class="{ 'is-hot': i === ladders.length - 1 }">
        <span>{{ tierLabel(t) }}+</span><b class="num">¥{{ t.price }}</b>
      </div>
      <p v-if="!ladders.length" class="sr-na">{{ Number(g.price) > 0 ? `¥${g.price}` : '面议' }}</p>
    </div>

    <div class="sr-stock">
      <p class="sr-delivery">现货最快4小时发货</p>
      <p>现货数量: <b class="num">{{ fmt(g.stock) }}</b></p>
      <p v-if="pack">包装: {{ pack }}</p>
    </div>

    <div class="sr-acts">
      <div class="sr-stepper">
        <button type="button" aria-label="减少" @click="dec">−</button>
        <input v-model.number="num" type="text">
        <button type="button" aria-label="增加" @click="inc">+</button>
      </div>
      <p class="sr-total">小计: <b class="num">{{ total }}</b></p>
      <button type="button" class="sr-atc" @click="addCart($event)">加入购物车</button>
      <button type="button" class="sr-buy" @click="buyNow">立即采购</button>
      <p v-if="tip" class="sr-tip">{{ tip }}</p>
    </div>
  </article>
</template>

<script setup lang="ts">
// props：一行商品由店铺列表传入，组件只认 goods，不耦合整页状态
const props = defineProps<{ goods: any }>()
// flyToCart：复用通用飞入动画，加购成功后把红色角标飞到页头购物车
const { flyToCart } = useFlyToCart()
// g：用计算属性包住 props，父组件换数据时模板自动跟随
const g = computed(() => props.goods || {})
// route：收藏未登录时要用当前完整路径做登录回跳
const route = useRoute()
// num：本行购买数量，先取起订量 moq，没填按 1
const num = ref<number>(Number(g.value?.moq || 1) || 1)
// img：图片回退链与主图口径一致——水印主图 → logo → 原始 pic
const img = computed(() => String(g.value?.slider_image || '') || String(g.value?.logoimg || '') || String(g.value?.pic || ''))
// brand：品牌优先取参数里的「品牌」，再退供应商名，参数列已排除品牌避免重复
const brand = computed(() => {
  const arrs = Array.isArray(g.value?.arrs) ? g.value.arrs : []
  const hit = arrs.find((a: any) => String(a?.name || '').trim() === '品牌')
  return String(hit?.value || g.value?.sellername || g.value?.brand_name || '').trim()
})
// catePath：后端补的 cate_pname/cate_name 拼成「一级 > 二级」，缺级时只显示有的
const catePath = computed(() => [g.value?.cate_pname, g.value?.cate_name].filter(Boolean).join(' > '))
// pack：最小包装数 + 包装方式，后台占位符 -- / - 不当成有效值
const pack = computed(() => {
  const bzs = Number(g.value?.bzs || 0) > 0 ? String(g.value.bzs) : ''
  const bzdw = String(g.value?.bzdw || '').trim()
  const unit = bzdw === '--' || bzdw === '-' ? '' : bzdw
  return bzs && unit ? `${bzs}/${unit}` : bzs || unit
})
// params：参数列最多 8 项（4 行 × 2 列），排除品牌和空值，不占坑位
const params = computed(() => {
  const arrs = Array.isArray(g.value?.arrs) ? g.value.arrs : []
  return arrs.filter((a: any) => String(a?.name || '').trim() !== '品牌' && String(a?.value || '').trim() !== '').slice(0, 8)
})
// fmt：库存这类大数加千分位，非数字按 0 处理
function fmt(v: any) {
  const n = Number(v || 0)
  return Number.isFinite(n) ? n.toLocaleString() : '0'
}
// ladders：梯度价只留有价的档，最多 4 档，末档在样式上标红
const ladders = computed(() => {
  const list = Array.isArray(g.value?.listprice) ? g.value.listprice : []
  return list.filter((t: any) => Number(t?.price) > 0).slice(0, 4)
})
// tierLabel：接口档位可能自带「+」，先剥掉再加，避免出现「10++」
function tierLabel(t: any) {
  return String(t?.num ?? '').replace(/\+/g, '').trim() || '1'
}
// unitPrice：当前数量命中的档位价，先向小档回退、再向大档找，都没有就用接口价
const unitPrice = computed(() => {
  const list = ladders.value
  const n = Number(num.value || 1)
  let hit = -1
  list.forEach((t: any, i: number) => { if (Number(String(t.num).replace(/[^\d]/g, '')) <= n) hit = i })
  for (let i = hit; i >= 0; i--) if (Number(list[i]?.price) > 0) return Number(list[i].price)
  for (let i = hit + 1; i < list.length; i++) if (Number(list[i]?.price) > 0) return Number(list[i].price)
  return Number(g.value?.price || 0)
})
// total：小计 = 数量 × 生效单价，没价显示「面议」
const total = computed(() => {
  const p = unitPrice.value
  return p > 0 ? `¥${(Number(num.value || 1) * p).toFixed(2)}` : '面议'
})
// inc：点「+」数量加 1，空串按 1 处理
function inc() { num.value = Number(num.value || 1) + 1 }
// dec：点「−」数量减 1，但不低于起订量 moq
function dec() { const min = Number(g.value?.moq || 1) || 1; num.value = Math.max(min, Number(num.value || min) - 1) }
// tip：加购结果提示，1.8 秒后自动消失，避免常驻遮挡按钮
const tip = ref('')
let tipTimer: ReturnType<typeof setTimeout> | null = null
// addCart：点「加入购物车」把本行商品和数量写进购物车，未登录由 addToCart 自己引导登录
async function addCart(e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const { addToCart } = useCart()
  const r = await addToCart(g.value, Number(num.value || 1))
  if (!r.ok && !r.msg) return false
  tip.value = r.ok ? '已加入购物车' : (r.msg || '加入购物车失败')
  // 只有加购成功才飞红色角标，失败不播
  if (r.ok) flyToCart(source, String(img.value || ''), '.hd-cart__ico')
  if (tipTimer) clearTimeout(tipTimer)
  tipTimer = setTimeout(() => { tip.value = '' }, 1800)
  return r.ok
}
// buyNow：点「立即采购」先加购成功再跳购物车，失败就停在本行看提示
async function buyNow() { if (await addCart()) await navigateTo('/cart') }
// collected：本行收藏态，列表接口不返回该字段，先按未收藏显示
const collected = ref(false)
// onCollect：点收藏调收藏接口，未登录先跳登录页再回本页
async function onCollect() {
  const { loggedIn } = useAuth()
  if (!loggedIn.value) { await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`); return }
  try {
    if (collected.value) {
      await apiPost('/api/userCollect/removeByGoodsId', { goods_id: g.value.id })
      collected.value = false
    } else {
      await apiPost('/api/userCollect/add', { goods_id: g.value.id })
      collected.value = true
    }
  } catch {}
}
// onBeforeUnmount：组件销毁时清掉提示定时器，避免回调打到已卸载组件
onBeforeUnmount(() => { if (tipTimer) clearTimeout(tipTimer) })
</script>

<style scoped>
.sr-row { display: grid; grid-template-columns: 128px minmax(220px,1fr) minmax(200px,1.1fr) 72px 110px 110px 126px; gap: 16px; box-sizing: border-box; min-height: 172px; padding: 10px 16px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); }
.sr-media { display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid var(--c-line-2); border-radius: var(--r-sm); color: var(--c-label); font-size: 12px; }
.sr-media img { max-width: 100%; max-height: 150px; object-fit: contain; }
.sr-info { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.sr-line { overflow: hidden; margin: 0; color: var(--c-ink-2); font-size: 13px; white-space: nowrap; text-overflow: ellipsis; }
.sr-line > span { color: var(--c-label); }
.sr-line a { color: var(--c-accent); font-weight: 600; text-decoration: none; }
.sr-tools { display: flex; flex-wrap: wrap; gap: 10px; margin-top: auto; padding-top: 6px; }
.sr-tools button, .sr-tools a { padding: 0; border: 0; background: none; color: var(--c-accent); font-family: inherit; font-size: 12.5px; text-decoration: none; cursor: pointer; }
.sr-tools button:disabled { color: var(--c-label); cursor: default; }
.sr-tools .is-on { color: var(--c-muted); }
.sr-params { display: grid; grid-template-columns: 1fr 1fr; align-content: start; gap: 3px 14px; margin: 0; padding: 0; list-style: none; }
.sr-params li { overflow: hidden; color: var(--c-muted); font-size: 12.5px; white-space: nowrap; text-overflow: ellipsis; }
.sr-params em { color: var(--c-label); font-style: normal; }
.sr-na { color: var(--c-label); }
.sr-coupon { display: flex; align-items: flex-start; justify-content: center; color: var(--c-label); font-size: 13px; }
.sr-price { display: flex; flex-direction: column; gap: 3px; }
.sr-price > div { display: flex; align-items: baseline; gap: 8px; color: var(--c-muted); font-size: 12.5px; }
.sr-price b { font-weight: 600; }
.sr-price > div.is-hot b { color: var(--c-price); }
.sr-stock { display: flex; flex-direction: column; gap: 4px; color: var(--c-muted); font-size: 12.5px; }
.sr-stock p { margin: 0; }
.sr-stock b { color: var(--c-ink-2); }
.sr-delivery { margin: 0; color: var(--c-accent); font-size: 12px; }
.sr-acts { display: flex; flex-direction: column; gap: 5px; }
.sr-stepper { display: flex; height: 28px; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-sm); }
.sr-stepper button { width: 26px; border: 0; background: var(--c-bg); color: var(--c-ink-2); cursor: pointer; }
.sr-stepper input { width: 100%; min-width: 0; border: 0; outline: 0; text-align: center; font-family: inherit; font-size: 13px; }
.sr-total { margin: 0; color: var(--c-label); font-size: 12.5px; }
.sr-total b { color: var(--c-price); }
.sr-atc, .sr-buy { height: 30px; border: 0; border-radius: var(--r-sm); font-family: inherit; font-size: 13px; cursor: pointer; }
.sr-atc { background: var(--c-accent); color: #fff; }
.sr-buy { background: var(--c-accent-soft); color: var(--c-accent); }
.sr-tip { margin: 0; color: var(--c-price); font-size: 12px; }
@media (max-width: 1200px) {
  .sr-row { grid-template-columns: 110px minmax(180px,1fr) minmax(160px,1fr) 96px 96px 116px; }
  .sr-coupon { display: none; }
}
</style>
