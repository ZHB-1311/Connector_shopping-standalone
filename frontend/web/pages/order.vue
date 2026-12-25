<template>
  <div class="od-page">
    <div class="od-bar">
      <div class="container od-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="od-bar__sep">&gt;</span>
        <NuxtLink to="/cart">购物车</NuxtLink>
        <span class="od-bar__sep">&gt;</span>
        <span class="od-bar__cur">确认订单</span>
      </div>
    </div>

    <div class="container od-wrap">
      <header class="od-hero">
        <div class="od-hero__txt">
          <p class="od-hero__eyebrow">CHECKOUT</p>
          <h1 class="od-hero__ttl">确认订单</h1>
        </div>
        <ol class="od-steps">
          <li class="od-step is-on"><b>1</b><span>填写订单信息</span></li>
          <li class="od-step"><b>2</b><span>支付</span></li>
          <li class="od-step"><b>3</b><span>完成</span></li>
        </ol>
      </header>

      <div class="od-grid">
        <div class="od-main">
          <!-- ============ 收货地址 ============ -->
          <section class="od-sec">
            <header class="od-sec__hd">
              <span class="od-sec__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s6-5.3 6-10a6 6 0 1 0-12 0c0 4.7 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><circle cx="12" cy="10.6" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6" /></svg>
              </span>
              <h2 class="od-sec__ttl">收货地址</h2>
              <span class="od-sec__hint">共 {{ addresses.length }} 个可用地址</span>
              <NuxtLink class="od-sec__more" to="/user/address">管理地址</NuxtLink>
            </header>

            <div class="od-addr">
              <button
                v-for="a in addresses"
                :key="a.id"
                type="button"
                class="od-addr__item"
                :class="{ 'is-on': a.id === address?.id }"
                @click="pickAddress(a)"
              >
                <span class="od-addr__radio"></span>
                <span class="od-addr__body">
                  <span class="od-addr__top">
                    <b>{{ a.real_name }}</b>
                    <em class="num">{{ a.phone }}</em>
                    <i v-if="a.is_default == 1" class="od-addr__tag">默认</i>
                  </span>
                  <span class="od-addr__txt">{{ a.province }} {{ a.city }} {{ a.county }} {{ a.detail }}</span>
                </span>
              </button>

              <NuxtLink class="od-addr__add" to="/user/address">
                <span class="od-addr__addico">+</span>
                <span>添加新地址</span>
              </NuxtLink>
            </div>
          </section>

          <!-- ============ 商品清单 ============ -->
          <section class="od-sec">
            <header class="od-sec__hd">
              <span class="od-sec__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 8.5 12 4.2l8.5 4.3-8.5 4.3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M3.5 8.5v7.3L12 20l8.5-4.2V8.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
              </span>
              <h2 class="od-sec__ttl">商品清单</h2>
              <span class="od-sec__hint">{{ items.length }} 种 / 共 {{ goodsNum }} 件</span>
            </header>

            <ul class="od-goods">
              <li v-for="(g, i) in items" :key="i" class="od-goods__item">
                <NuxtLink class="od-goods__pic" :to="`/goods/${g.id}`">
                  <img v-if="picOf(g) && !imgFail[i]" :src="picOf(g)" :alt="g.title" @error="imgFail[i] = true" />
                  <span v-else class="od-goods__ph">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
                  </span>
                </NuxtLink>

                <div class="od-goods__info">
                  <NuxtLink class="od-goods__name" :to="`/goods/${g.id}`" :title="g.title">{{ g.title }}</NuxtLink>
                  <div class="od-goods__meta">
                    <span class="od-goods__sku sku">{{ g.sku || '—' }}</span>
                    <span v-if="g.pinname" class="od-goods__tag">{{ g.pinname }}</span>
                  </div>
                </div>

                <div class="od-goods__col">
                  <span class="od-goods__colk">单价</span>
                  <span class="od-goods__colv"><i>¥</i>{{ money(unitPrice(g)) }}</span>
                </div>
                <div class="od-goods__col">
                  <span class="od-goods__colk">数量</span>
                  <span class="od-goods__colv num">× {{ g.num }}</span>
                </div>
                <div class="od-goods__col is-sum">
                  <span class="od-goods__colk">小计</span>
                  <span class="od-goods__colv"><i>¥</i>{{ lineTotal(g) }}</span>
                </div>
              </li>
            </ul>
          </section>

          <!-- ============ 支付方式 ============ -->
          <section class="od-sec">
            <header class="od-sec__hd">
              <span class="od-sec__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.6" /><circle cx="16.5" cy="14.2" r="1.1" fill="currentColor" /></svg>
              </span>
              <h2 class="od-sec__ttl">支付方式</h2>
            </header>

            <div class="od-pay">
              <button
                v-if="payWayMap.wechat_pay == 1"
                type="button"
                class="od-pay__item"
                :class="{ 'is-on': payWay === 'wechat_pay' }"
                data-way="wechat_pay"
                @click="payWay = 'wechat_pay'"
              >
                <span class="od-pay__ico is-wechat">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.4 4.2c-3.5 0-6.3 2.3-6.3 5.1 0 1.6.8 3 2.1 3.9l-.6 1.9 2.2-1.1c.6.2 1.2.3 1.9.3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /><path d="M20.9 14.4c0-2.4-2.3-4.4-5.2-4.4s-5.2 2-5.2 4.4 2.3 4.4 5.2 4.4c.6 0 1.1-.1 1.7-.3l1.8.9-.5-1.6c1.4-.8 2.2-2 2.2-3.4Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
                <span class="od-pay__txt">
                  <b>微信支付</b>
                  <em>扫码即时到账</em>
                </span>
                <span class="od-pay__radio"></span>
              </button>

              <button
                v-if="payWayMap.alipay == 1"
                type="button"
                class="od-pay__item"
                :class="{ 'is-on': payWay === 'alipay' }"
                data-way="alipay"
                @click="payWay = 'alipay'"
              >
                <span class="od-pay__ico is-alipay">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="4" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M6.5 9.2h11M12 6.2v3M8.4 13.4c1.6 1.6 3.8 2.5 6.1 2.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
                </span>
                <span class="od-pay__txt">
                  <b>支付宝</b>
                  <em>担保交易更安心</em>
                </span>
                <span class="od-pay__radio"></span>
              </button>

              <button
                v-if="payWayMap.balance_pay == 1"
                type="button"
                class="od-pay__item"
                :class="{ 'is-on': payWay === 'balance' }"
                data-way="balance"
                @click="payWay = 'balance'"
              >
                <span class="od-pay__ico is-balance">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.6" /><circle cx="16.5" cy="14.2" r="1.1" fill="currentColor" /></svg>
                </span>
                <span class="od-pay__txt">
                  <b>余额支付</b>
                  <em>账户可用余额抵扣</em>
                </span>
                <span class="od-pay__radio"></span>
              </button>

              <p v-if="!hasPayWay" class="od-pay__none">
                暂无可用的支付方式，请联系电话或点击右侧在线客服
              </p>
            </div>
          </section>
        </div>

        <!-- ============ 右侧：费用明细 ============ -->
        <aside class="od-side">
          <div class="od-sum">
            <h2 class="od-sum__ttl">费用明细</h2>

            <dl class="od-sum__list">
              <div class="od-sum__row">
                <dt>商品件数</dt>
                <dd class="num">{{ goodsNum }} 件</dd>
              </div>
              <!-- 商品总价 -->
              <div class="od-sum__row">
                <dt>商品总价</dt>
                <dd class="num"><i>¥</i>{{ trial?.total_amount ?? subtotal }}</dd>
              </div>

              <!-- 平台优惠券：点击展开可用券列表，选中后按 code 提交核销 -->
              <div class="od-sum__row od-coupon" :class="{ 'is-on': showCoupons }"
                   @click="trial?.platform_coupon_list?.length && (showCoupons = !showCoupons)">
                <dt>平台优惠券</dt>
                <dd class="num coupon-pick">
                  <template v-if="selectedCoupon">
                    -¥{{ trial?.platform_coupon_discount || 0 }}
                    <span class="coupon-pick__switch">[更换]</span>
                  </template>
                  <template v-else-if="trial?.platform_coupon_list?.length">
                    请选择<span class="coupon-pick__switch">[选择]</span>
                  </template>
                  <template v-else>无可用券</template>
                </dd>
              </div>
              <!-- 运费券：只抵扣运费，平台承担；与平台券可叠加，每张单据限选一张 -->
              <div class="od-sum__row od-coupon" :class="{ 'is-on': showFreightCoupons }"
                   v-if="(trial?.freight_coupon_list || []).length"
                   @click="showFreightCoupons = !showFreightCoupons">
                <dt>运费券</dt>
                <dd class="num coupon-pick">
                  <template v-if="selectedFreightCoupon">
                    -¥{{ trial?.freight_coupon_discount || 0 }}
                    <span class="coupon-pick__switch" @click.stop="pickFreightCoupon(null)">[取消]</span>
                  </template>
                  <template v-else>
                    请选择<span class="coupon-pick__switch">[选择]</span>
                  </template>
                </dd>
              </div>

              <!-- 选券面板：仅在有可用券且展开时显示 -->
              <div v-if="showCoupons && trial?.platform_coupon_list?.length" class="od-coupon__panel">
                <div v-for="c in trial.platform_coupon_list" :key="c.code"
                     class="od-coupon__item" :class="{ on: selectedCoupon?.code === c.code }"
                     @click="pickCoupon(c)">
                  <div class="od-coupon__main">
                    <b>{{ c.type == 1 ? '¥' + c.amount : (Number(c.discount) * 10).toString().replace(/\.0$/, '') + '折' }}</b>
                    <span class="od-coupon__name">{{ c.name }}</span>
                  </div>
                  <div class="od-coupon__sub">
                    {{ c.is_threshold == 1 ? '满¥' + c.threshold_amount + '可用' : '无门槛' }}
                    · {{ c.validity_type == 1 ? c.start_time + '~' + c.end_time : '领后' + c.receive_useful_day + '天' }}
                  </div>
                </div>
                <div class="od-coupon__clear" @click="pickCoupon(null)">不使用优惠券</div>
              </div>

              <!-- 运费券选券面板：与平台券面板同样式，单选一张 -->
              <div v-if="showFreightCoupons && (trial?.freight_coupon_list || []).length" class="od-coupon__panel">
                <div v-for="c in trial.freight_coupon_list" :key="c.code"
                     class="od-coupon__item" :class="{ on: selectedFreightCoupon?.code === c.code }"
                     @click="pickFreightCoupon(c)">
                  <div class="od-coupon__main">
                    <b>¥{{ c.amount }}</b>
                    <span class="od-coupon__name">{{ c.name }}</span>
                  </div>
                  <div class="od-coupon__sub">
                    {{ c.is_threshold == 1 ? '满¥' + c.threshold_amount + '可用' : '无门槛' }}
                    · 抵运费{{ Number(c.max_freight_discount) > 0 ? '，最高¥' + c.max_freight_discount : '' }}
                  </div>
                </div>
                <div class="od-coupon__clear" @click.stop="pickFreightCoupon(null)">不使用运费券</div>
              </div>

              <div class="od-sum__row">
                <dt>运费</dt>
                <dd class="num"><template v-if="!trialError"><i>¥</i>{{ trial?.address_postage ?? 0 }}</template><template v-else>—</template></dd>
              </div>
              <!-- 优惠券抵扣金额：仅在有减免时展示 -->
              <div class="od-sum__row is-cut" v-if="Number(trial?.platform_coupon_discount) > 0">
                <dt>优惠券抵扣</dt>
                <dd class="num">-¥{{ trial?.platform_coupon_discount }}</dd>
              </div>
              <div class="od-sum__row is-total">
                <dt>应付总额</dt>
                <dd class="num"><template v-if="!trialError"><i>¥</i><b id="goods-real-pay">{{ trial?.total_real_pay ?? subtotal }}</b></template><template v-else>—</template></dd>
              </div>
            </dl>

            <!-- 试算失败时展示后端原因（如「商品运费模板未配置」），避免静默显示 ¥0 误导 -->
            <p v-if="trialError" class="od-trial-err">{{ trialError }}</p>

            <div class="od-sum__addr">
              <span class="od-sum__addrk">寄送至</span>
              <template v-if="address">
                <p class="od-sum__addrtop"><b>{{ address.real_name }}</b><em class="num">{{ address.phone }}</em></p>
                <p class="od-sum__addrtxt">{{ address.province }} {{ address.city }} {{ address.county }} {{ address.detail }}</p>
              </template>
              <p v-else class="od-sum__addrno">尚未选择收货地址</p>
            </div>

            <button class="od-submit" type="button" :disabled="submitting || !!trialError" @click="submit">
              {{ submitting ? '提交中...' : (trialError ? '请联系客服解决' : '立即下单') }}
            </button>
            <p class="od-sum__note">提交订单即表示已阅读并同意《用户协议》与《隐私政策》</p>
          </div>
        </aside>
      </div>
    </div>
    <!-- 微信扫码支付弹窗：支付成功后自动跳订单列表 -->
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
import { firstImage, money } from '~/composables/useApi'

usePageCss('order')
const checkoutState = useState<any>('checkout', () => null)
const { loggedIn } = useAuth()
const { refresh: refreshCart } = useCart()

const items = computed<any[]>(() => checkoutState.value || [])
const addresses = ref<any[]>([])
const address = ref<any>(null)
const payWay = ref('wechat_pay')
const trial = ref<any>(null)
// trialError：承接试算失败原因，避免 catch 吞错后页面把运费静默显示成 ¥0
const trialError = ref('')
const submitting = ref(false)
const payWayMap = ref<Record<string, any>>({})
/* 图片 404 时降级为占位图标，避免破图 + alt 文字撑乱卡片 */
const imgFail = ref<Record<number, boolean>>({})

// 选中的平台券 code：提交给后端，onPlatformDiscount 用它查领取记录核销
const platformCoupon = ref<string>('')
// 选中的券对象：仅用于页面展示名称/面额，不参与提交
const selectedCoupon = ref<any>(null)
// 选中的运费券对象：试算/下单时取其 code 传给后端，仅抵扣运费
const selectedFreightCoupon = ref<any>(null)
// 选券面板是否展开（平台券）
const showCoupons = ref(false)
// 运费券选券面板是否展开；与平台券各自独立，可同时选用
const showFreightCoupons = ref(false)


const hasPayWay = computed(() =>
  ['wechat_pay', 'alipay', 'balance_pay'].some((k) => Number(payWayMap.value[k]) === 1)
)

// 扫码支付弹窗状态：下单后拿到微信 code_url 时展示二维码并轮询支付结果
// qrOpen：弹窗开关
const qrOpen = ref(false)
// qrUrl：微信 Native 支付二维码链接
const qrUrl = ref('')
// qrAmount：弹窗展示的应付金额
const qrAmount = ref<string | number>('')
// qrOrderId：新建订单的 id，用于轮询订单支付状态
const qrOrderId = ref<number | string>('')

// pickQrUrl：从支付接口返回里取出二维码链接，兼容 qr_code/code_url 两种字段名
function pickQrUrl(pay: any): string {
  // 依次尝试常见字段，都取不到返回空串
  return String(pay?.qr_code || pay?.code_url || pay?.qrCode || pay?.data?.qr_code || '')
}

// findLatestPendingOrderId：下单后查最新一笔待支付订单的 id，给弹窗轮询用
async function findLatestPendingOrderId(): Promise<number | string> {
  try {
    // 按状态 2（待支付）查最新一条，按 id 倒序排列
    const d: any = await apiGet<any>('/api/userOrder/index', { status: 2, page: 1, limit: 1 })
    // 兼容分页对象挂在不同层级
    const p = d?.list || d
    // 取第一条的 id，拿不到返回空串
    return (p?.data || [])[0]?.id || ''
  } catch {
    // 查询失败不阻塞弹窗展示
    return ''
  }
}

// onQrPaid：弹窗检测到支付成功后，提示并跳转到订单列表
async function onQrPaid() {
  // 关闭弹窗
  qrOpen.value = false
  // 提示用户
  alert('支付成功')
  // 跳订单列表查看最新状态
  await navigateTo('/user/order')
}

// onQrClose：用户手动关闭二维码弹窗，视为稍后支付，跳订单列表
async function onQrClose() {
  // 关闭弹窗
  qrOpen.value = false
  // 去订单列表，可继续对这笔待支付订单发起支付
  await navigateTo('/user/order')
}
// roundPrice：把单价四舍五入到 2 位再转成数字，和购物车页的金额口径保持一致
function roundPrice(v: any): number {
  // money 返回 toFixed(2) 字符串，再转回数字才能参与乘法
  return Number(money(v))
}

// trialPriceMap：后端试算会按阶梯价/规格价/清仓价重算单价，用「商品id_规格id」建映射，让清单单价与 total_amount 同口径
const trialPriceMap = computed<Record<string, number>>(() => {
  // 从试算返回的每个商户 order_list 里收集 goodsList 单价
  const map: Record<string, number> = {}
  for (const ol of (trial.value?.order_list || [])) {
    for (const g of (ol.goodsList || [])) {
      // 后端按商品id+规格id聚合数量后只给一个单价，故 key 不带数量，避免同商品多行时匹配不上
      map[`${g.goods_id}_${g.rule_id || 0}`] = roundPrice(g.price)
    }
  }
  return map
})

// unitPrice：优先取后端试算重算后的单价，试算未返回时退回购物车落库价
function unitPrice(g: any): number {
  // 与 trialPriceMap 用同样的 key 规则查找（商品id+规格id，不含数量）
  const key = `${g.id}_${g.rule_id || 0}`
  // 命中后端重算价就用它，否则用购物车价兜底
  return trialPriceMap.value[key] ?? roundPrice(g.price)
}

const subtotal = computed(() => {
  // 逐行累加时优先用后端试算单价，保证「小计之和 = 商品总价 total_amount」
  const sum = items.value.reduce((s, g) => s + unitPrice(g) * Number(g.num || 0), 0)
  // 固定两位小数输出，避免浮点尾数干扰
  return sum.toFixed(2)
})
const goodsNum = computed(() => items.value.reduce((s, g) => s + Number(g.num || 0), 0))

function picOf(g: any): string {
  return firstImage(g?.image) || ''
}
// lineTotal：单个商品行的小计，用与显示单价相同的后端重算价乘数量
function lineTotal(g: any): string {
  // 用 unitPrice 保证「单价 × 数量 = 小计」，且与后端 total_amount 同口径
  return (unitPrice(g) * Number(g.num || 0)).toFixed(2)
}

async function loadAddress() {
  try {
    const d = await apiGet<any>('/api/address/getUserAddress')
    addresses.value = Array.isArray(d) ? d : d?.list || []
    address.value = addresses.value.find((a: any) => a.is_default == 1) || addresses.value[0] || null
  } catch {
    addresses.value = []
  }
}

async function runTrial() {
  // 空购物车不试算，直接返回
  if (!items.value.length) return
  // 每次试算前先清空上一次的错误，避免成功后仍残留旧提示
  trialError.value = ''
  try {
    const d = await apiPost<any>('/api/order/trail', {
      goods: items.value.map((g) => ({ goods_id: g.id, rule_id: g.rule_id, num: g.num, pinname: g.pinname || '' })),
      address_id: address.value?.id || 0,
      seller_coupon: [],
      platform_coupon: platformCoupon.value,
      freight_coupon: selectedFreightCoupon.value?.code || '',
      useIntegral: false
    })
    trial.value = d
    if (platformCoupon.value && !(d.platform_coupon_list || []).some((x: any) => x.code === platformCoupon.value)) {
      platformCoupon.value = ''
      selectedCoupon.value = null
    }
    if (selectedFreightCoupon.value && !(d.freight_coupon_list || []).some((x: any) => x.code === selectedFreightCoupon.value.code)) {
      selectedFreightCoupon.value = null
    }
  } catch (e: any) {
    // 试算失败时清空旧结果，避免沿用上一次的金额误导用户
    trial.value = null
    // 把后端返回的错误文案显示出来，例如「商品运费模板未配置」
    trialError.value = e?.message || '订单试算失败，请稍后重试'
  }
}

function pickAddress(a: any) {
  address.value = a
  runTrial()
}

// pickFreightCoupon：选择或取消运费券（传 null 表示不使用）；与平台券可叠加，改完重新试算刷新减免与应付
function pickFreightCoupon(c: any) {
  // 把选中的运费券对象写进响应式状态，模板据此显示抵扣金额与高亮
  selectedFreightCoupon.value = c
  // 收起运费券选券面板，避免遮挡费用明细
  showFreightCoupons.value = false
  // 重新调用后端试算，让运费券抵扣进入应付总额
  runTrial()
}

// pickCoupon：选中或取消平台券；与运费券可叠加，改完重新试算刷新减免与应付
function pickCoupon(c: any) {
  // 选中时把券码存进状态，提交给后端按 code 核销
  if (c) {
    platformCoupon.value = c.code
    // 保存券对象，仅用于面板展示名称/面额与高亮
    selectedCoupon.value = c
  } else {
    // 取消时清空券码，表示不使用平台券
    platformCoupon.value = ''
    // 同步清空展示对象，恢复「请选择」状态
    selectedCoupon.value = null
  }
  // 收起平台券选券面板
  showCoupons.value = false
  // 重新调用后端试算，让平台券抵扣进入应付总额
  runTrial()
}


async function submit() {
  // 试算失败时禁止下单，避免跳过运费等校验直接落单
  if (trialError.value) return alert(trialError.value)
  if (!address.value) return alert('请选择收货地址')
  submitting.value = true
  try {
    const cartIds = items.value.map((g) => g.cart_id).filter(Boolean)
    const res: any = await apiPost('/api/order/createOrder', {
      goods: items.value.map((g) => ({ goods_id: g.id, rule_id: g.rule_id, num: g.num, pinname: g.pinname || '' })),
      address_id: address.value.id,
      pay_way: payWay.value,
      orderType: 1,
      cart_id: cartIds,
      seller_coupon: [],
      platform_coupon: platformCoupon.value,
      freight_coupon: selectedFreightCoupon.value?.code || '',
      remark: [],
      useIntegral: false
    })
    checkoutState.value = null
    await refreshCart()
    const pay = res
    // 支付宝等返回收银台地址时直接跳转
    if (typeof pay === 'string' && /^https?:\/\//.test(pay)) {
      window.location.href = pay
      return
    }
    // 微信扫码支付：取出二维码链接，弹窗展示并轮询支付结果
    const qr = pickQrUrl(pay)
    // 有二维码就弹窗，不再用 alert
    if (qr) {
      // 记下二维码链接
      qrUrl.value = qr
      // 展示金额，优先用后端返回实付金额，其次用试算金额
      qrAmount.value = pay?.pay_price ?? trial.value?.total_real_pay ?? ''
      // 查刚创建的待支付订单 id，供弹窗轮询
      qrOrderId.value = await findLatestPendingOrderId()
      // 打开扫码弹窗
      qrOpen.value = true
      // 停留当前页，等支付完成后由弹窗回调跳转
      return
    }
    // 余额支付等无需扫码的情况，提示并跳订单列表
    alert('订单提交成功')
    await navigateTo('/user/order')
  } catch (e: any) {
    alert(e?.message || '下单失败')
  } finally {
    submitting.value = false
  }
}

useHead({ title: '填写订单信息 - 电子元器件之家' })
if (!loggedIn.value) {
  await navigateTo('/login?redirect=/cart')
} else if (!items.value.length) {
  await navigateTo('/cart')
}
await loadAddress()
try {
  const conf = await apiGet<any>('/api/order/getPayConf')
  if (conf?.config) payWayMap.value = conf.config
} catch {
  payWayMap.value = { wechat_pay: 1, alipay: 1, balance_pay: 1 }
}
await runTrial()
</script>

<style scoped>
/* ==================== 结算页：确认订单 ==================== */
.od-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.od-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.od-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.od-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.od-bar__in a:hover {
  color: var(--c-accent);
}
.od-bar__sep {
  color: var(--c-line);
}
.od-bar__cur {
  color: var(--c-muted);
}

/* ---------- 页头 ---------- */
.od-wrap {
  margin-top: 20px;
}
.od-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
  padding: 20px 24px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.od-hero__eyebrow {
  margin: 0 0 4px;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.16em;
}
.od-hero__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 24.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.od-steps {
  display: flex;
  align-items: center;
  gap: 0;
  margin: 0;
  padding: 0;
  list-style: none;
}
.od-step {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  padding-right: 40px;
  color: var(--c-label);
  font-size: 13.5px;
}
.od-step:last-child {
  padding-right: 0;
}
.od-step:not(:last-child)::after {
  content: '';
  position: absolute;
  right: 12px;
  top: 50%;
  width: 18px;
  height: 1px;
  background: var(--c-line);
}
.od-step b {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  color: var(--c-label);
  font-size: 12.5px;
  font-weight: 700;
}
.od-step.is-on {
  color: var(--c-accent);
  font-weight: 600;
}
.od-step.is-on b {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}

/* ---------- 两栏 ---------- */
.od-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  gap: 16px;
  align-items: start;
}
.od-main {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* ---------- 区块 ---------- */
.od-sec {
  padding: 20px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.od-sec__hd {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-bottom: 14px;
  margin-bottom: 16px;
  border-bottom: 1px solid var(--c-line-2);
}
.od-sec__ico {
  display: inline-flex;
  flex: 0 0 auto;
  width: 18px;
  height: 18px;
  color: var(--c-accent);
}
.od-sec__ico svg {
  width: 100%;
  height: 100%;
  display: block;
}
.od-sec__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
}
.od-sec__hint {
  color: var(--c-label);
  font-size: 13px;
}
.od-sec__more {
  margin-left: auto;
  color: var(--c-accent);
  font-size: 13.5px;
  text-decoration: none;
}
.od-sec__more:hover {
  color: var(--c-accent-dark);
}

/* ---------- 收货地址 ---------- */
.od-addr {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 12px;
}
.od-addr__item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  font-family: inherit;
  text-align: left;
  cursor: pointer;
  transition: var(--ease);
}
.od-addr__item:hover {
  border-color: var(--c-accent-light);
  background: var(--c-accent-soft);
}
.od-addr__item.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  box-shadow: 0 0 0 2px rgba(10, 111, 214, 0.1);
}
.od-addr__radio {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  margin-top: 3px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: #fff;
  transition: var(--ease);
}
.od-addr__item.is-on .od-addr__radio {
  border-color: var(--c-accent);
  border-width: 4px;
}
.od-addr__body {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}
.od-addr__top {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.od-addr__top b {
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 700;
}
.od-addr__top em {
  color: var(--c-muted);
  font-size: 13.5px;
  font-style: normal;
}
.od-addr__tag {
  padding: 1px 6px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-size: 11.5px;
  font-style: normal;
  line-height: 1.6;
}
.od-addr__txt {
  color: var(--c-muted);
  font-size: 13.5px;
  line-height: 1.6;
  word-break: break-all;
}
.od-addr__add {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 74px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 14px;
  text-decoration: none;
  transition: var(--ease);
}
.od-addr__add:hover {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.od-addr__addico {
  font-size: 18.5px;
  line-height: 1;
}

/* ---------- 商品清单 ---------- */
.od-goods {
  margin: 0;
  padding: 0;
  list-style: none;
}
.od-goods__item {
  display: grid;
  grid-template-columns: 72px minmax(0, 1fr) 110px 90px 110px;
  align-items: center;
  gap: 14px;
  padding: 14px 0;
  border-bottom: 1px solid var(--c-line-2);
}
.od-goods__item:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}
.od-goods__pic {
  display: block;
  width: 72px;
  height: 72px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  overflow: hidden;
}
.od-goods__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.od-goods__ph {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--c-line);
}
.od-goods__ph svg {
  width: 26px;
  height: 26px;
}
.od-goods__info {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 7px;
}
.od-goods__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14.5px;
  line-height: 1.5;
  text-decoration: none;
  transition: color 0.18s ease;
}
.od-goods__name:hover {
  color: var(--c-accent);
}
.od-goods__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.od-goods__sku {
  font-size: 12.5px;
}
.od-goods__tag {
  padding: 1px 7px;
  border-radius: var(--r-xs);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 12px;
}
.od-goods__col {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}
.od-goods__colk {
  color: var(--c-label);
  font-size: 12px;
}
.od-goods__colv {
  color: var(--c-muted);
  font-size: 14px;
  font-variant-numeric: tabular-nums;
}
.od-goods__colv i {
  font-size: 11.5px;
  font-style: normal;
  margin-right: 1px;
}
.od-goods__col.is-sum .od-goods__colv {
  color: var(--c-price);
  font-size: 15.5px;
  font-weight: 700;
}

/* ---------- 支付方式 ---------- */
.od-pay {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 12px;
}
.od-pay__item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  font-family: inherit;
  text-align: left;
  cursor: pointer;
  transition: var(--ease);
}
.od-pay__item:hover {
  border-color: var(--c-accent-light);
  background: var(--c-accent-soft);
}
.od-pay__item.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  box-shadow: 0 0 0 2px rgba(10, 111, 214, 0.1);
}
.od-pay__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-muted);
}
.od-pay__ico svg {
  width: 22px;
  height: 22px;
}
.od-pay__item.is-on .od-pay__ico {
  background: #fff;
  color: var(--c-accent);
}
.od-pay__ico.is-wechat {
  color: #07c160;
}
.od-pay__ico.is-alipay {
  color: #1677ff;
}
.od-pay__ico.is-balance {
  color: var(--c-warn);
}
.od-pay__txt {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
  flex: 1 1 auto;
}
.od-pay__txt b {
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
}
.od-pay__txt em {
  color: var(--c-label);
  font-size: 12.5px;
  font-style: normal;
}
.od-pay__radio {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: #fff;
  transition: var(--ease);
}
.od-pay__item.is-on .od-pay__radio {
  border-color: var(--c-accent);
  border-width: 4px;
}
.od-pay__none {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--c-warn);
  font-size: 14px;
}

/* ---------- 右侧费用明细 ---------- */
.od-side {
  position: sticky;
  top: 16px;
}
.od-sum {
  padding: 20px 22px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.od-sum__ttl {
  margin: 0 0 16px;
  color: var(--c-ink);
  font-size: 16.5px;
  font-weight: 700;
}
.od-sum__list {
  margin: 0 0 16px;
  padding: 0 0 14px;
  border-bottom: 1px solid var(--c-line-2);
}
.od-sum__row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  padding: 6px 0;
}
.od-sum__row dt {
  color: var(--c-muted);
  font-size: 14px;
}
.od-sum__row dd {
  margin: 0;
  color: var(--c-ink-2);
  font-size: 14.5px;
}
.od-sum__row dd i {
  font-size: 12px;
  font-style: normal;
  margin-right: 1px;
}
.od-sum__row.is-total {
  margin-top: 6px;
  padding-top: 12px;
  border-top: 1px dashed var(--c-line);
}
.od-sum__row.is-total dt {
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
}
.od-sum__row.is-total dd {
  color: var(--c-price);
  font-size: 15.5px;
  font-weight: 700;
}
.od-sum__row.is-total dd b {
  font-size: 26.5px;
  font-weight: 800;
  line-height: 1;
}
.od-sum__addr {
  padding: 12px 14px;
  margin-bottom: 16px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.od-sum__addrk {
  display: block;
  margin-bottom: 6px;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}
.od-sum__addrtop {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin: 0 0 4px;
}
.od-sum__addrtop b {
  color: var(--c-ink);
  font-size: 14px;
}
.od-sum__addrtop em {
  color: var(--c-muted);
  font-size: 13px;
  font-style: normal;
}
.od-sum__addrtxt {
  margin: 0;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.6;
  word-break: break-all;
}
.od-sum__addrno {
  margin: 0;
  color: var(--c-label);
  font-size: 13.5px;
}

.od-submit {
  width: 100%;
  height: 48px;
  border: 0;
  border-radius: var(--r-sm);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 16.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
  cursor: pointer;
  transition: var(--ease);
}
.od-submit:hover:not(:disabled) {
  background: var(--c-accent-dark);
  box-shadow: var(--sh-hover);
}
.od-submit:active:not(:disabled) {
  transform: translateY(1px);
}
.od-submit:disabled {
  background: var(--c-line);
  color: var(--c-label);
  cursor: not-allowed;
}
.od-trial-err {
  margin: 10px 0 0;
  padding: 8px 12px;
  border-radius: var(--r-sm);
  background: var(--c-hot-soft, #fff1f2);
  color: var(--c-hot, #e11d48);
  font-size: 13px;
  line-height: 1.5;
}
.od-sum__note {
  margin: 12px 0 0;
  color: var(--c-label);
  font-size: 12px;
  line-height: 1.6;
  text-align: center;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1100px) {
  .od-grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .od-side {
    position: static;
  }
}
@media (max-width: 860px) {
  .od-goods__item {
    grid-template-columns: 64px minmax(0, 1fr);
    gap: 12px;
  }
  .od-goods__col {
    grid-column: 2 / 3;
    flex-direction: row;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
  }
  .od-goods__colk {
    display: none;
  }
}
@media (max-width: 600px) {
  .od-hero {
    padding: 16px;
  }
  .od-steps {
    width: 100%;
  }
  .od-step {
    padding-right: 26px;
    font-size: 12.5px;
  }
  .od-sec {
    padding: 16px;
  }
}

/* 平台优惠券选择行：可点击高亮 */
.od-coupon { cursor: pointer; }
.od-coupon.is-on, .od-coupon:hover { background: var(--c-bg-soft); }
.coupon-pick { color: var(--c-accent); font-weight: 600; }
.coupon-pick__switch { font-weight: 400; color: var(--c-label); margin-left: 4px; }
/* 选券面板：费用明细内的圆角卡片列表 */
.od-coupon__panel { padding: 8px 12px; background: var(--c-bg-soft); border-radius: 8px; margin: 4px 0 8px; }
.od-coupon__item { padding: 8px 10px; border: 1px solid var(--c-line); border-radius: 6px; margin-bottom: 6px; cursor: pointer; }
.od-coupon__item.on { border-color: var(--c-accent); background: #fff; }
.od-coupon__main { display: flex; align-items: baseline; gap: 8px; }
.od-coupon__main b { color: var(--c-accent); font-size: 15px; }
.od-coupon__name { color: var(--c-text); font-size: 13px; }
.od-coupon__sub { margin-top: 2px; color: var(--c-label); font-size: 12px; }
.od-coupon__clear { text-align: center; color: var(--c-label); font-size: 13px; padding: 6px; cursor: pointer; }

</style>
