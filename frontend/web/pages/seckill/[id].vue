<template>
  <div class="sd-page">
    <!-- ==================== 面包屑 ==================== -->
    <div class="sd-bar">
      <div class="container sd-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="sd-bar__sep">&gt;</span>
        <NuxtLink to="/seckill">限时秒杀</NuxtLink>
        <template v-if="activity?.name">
          <span class="sd-bar__sep">&gt;</span>
          <span class="sd-bar__cur">{{ activity.name }}</span>
        </template>
      </div>
    </div>

    <div class="container sd-wrap">
      <!-- ==================== 活动不存在 / 已结束 ==================== -->
      <div v-if="!activity" class="sd-ended">
        <span class="sd-ended__ico">!</span>
        <p class="sd-ended__ttl">该秒杀活动已结束或不存在</p>
        <p class="sd-ended__sub">秒杀仅在指定场次的时间段内有效，去秒杀首页看看当前场次吧</p>
        <NuxtLink to="/seckill" class="sd-ended__btn">返回秒杀首页</NuxtLink>
      </div>

      <template v-else>
        <!-- ==================== 主区：左图 + 右信息 ==================== -->
        <section class="sd-hero">
          <!-- ---------- 图廊 ---------- -->
          <div class="sd-gallery">
            <div class="sd-gallery__stage">
              <img v-if="mainImg" :src="mainImg" :alt="activity.name" />
              <span v-else class="sd-gallery__ph">暂无图片</span>
              <span class="sd-gallery__flag">限时秒杀</span>
            </div>

            <div v-if="thumbs.length > 1" class="sd-gallery__thumbs">
              <button
                v-for="(t, i) in thumbs"
                :key="i"
                type="button"
                class="sd-thumb"
                :class="{ 'is-on': t === mainImg }"
                @click="mainImg = t"
              >
                <img :src="t" :alt="`商品图 ${i + 1}`" />
              </button>
            </div>
          </div>

          <!-- ---------- 信息区 ---------- -->
          <div class="sd-info">
            <div class="sd-flags">
              <span class="sd-flag">限时秒杀</span>
              <span v-if="timeText" class="sd-flag is-ghost">{{ timeText }}</span>
            </div>

            <h1 class="sd-title">{{ activity.name }}</h1>

            <div v-if="skuText" class="sd-meta">
              <span class="sd-meta__k">料号</span>
              <span class="sd-meta__v sku">{{ skuText }}</span>
            </div>

            <!-- ---------- 价格区 ---------- -->
            <div class="sd-price">
              <div class="sd-price__main">
                <span class="sd-price__k">秒杀价</span>
                <span class="sd-price__cur"><i>¥</i><b class="num">{{ money(seckillPrice) }}</b></span>
                <del v-if="originalPrice > 0" class="sd-price__old num">¥{{ money(originalPrice) }}</del>
              </div>
              <div class="sd-price__side">
                <span class="sd-price__save">立省 ¥{{ money(saveAmount) }}</span>
                <span class="sd-price__hint">每人限购 {{ totalBuy }} 件</span>
              </div>
            </div>

            <!-- ---------- 倒计时 + 抢购进度 ---------- -->
            <div class="sd-flash">
              <div class="sd-flash__row">
                <span class="sd-flash__k">距结束</span>
                <span class="sd-count">
                  <b class="num">{{ cd.h }}</b><em>:</em><b class="num">{{ cd.m }}</b><em>:</em><b class="num">{{ cd.s }}</b>
                </span>
                <span class="sd-flash__k">已抢 {{ percent }}%</span>
              </div>
              <div class="sd-barline"><span :style="{ width: percent + '%' }"></span></div>
              <div class="sd-flash__meta">
                <span>限量 <b class="num">{{ limitStock }}</b> 件</span>
                <span>已售 <b class="num">{{ salesNum }}</b> 件</span>
                <span>剩余 <b class="num">{{ remain }}</b> 件</span>
              </div>
            </div>

            <!-- ---------- 数量 + 抢购按钮 ---------- -->
            <div class="sd-buy">
              <div class="sd-qty">
                <span class="sd-qty__k">数量</span>
                <div class="sd-qty__box">
                  <button type="button" class="sd-qty__btn" @click="dec">−</button>
                  <input v-model.number="num" type="number" class="sd-qty__in" min="1" :max="maxNum" @blur="normalizeNum" />
                  <button type="button" class="sd-qty__btn" @click="inc">+</button>
                </div>
                <span class="sd-qty__hint">单次最多 {{ onceBuy }} 件</span>
              </div>

              <div class="sd-actions">
                <button type="button" class="sd-btn" :disabled="soldOut || submitting" @click="openCheckout">
                  {{ soldOut ? '已售罄' : '立即抢购' }}
                </button>
                <NuxtLink class="sd-link" :to="`/goods/${activity.goods_id}`">查看商品详情</NuxtLink>
              </div>
            </div>

            <!-- 错误提示：超限/库存不足等，留在原地而不是弹窗打断 -->
            <p v-if="errMsg" class="sd-err">{{ errMsg }}</p>

            <!-- ---------- 服务承诺 ---------- -->
            <ul class="sd-promise">
              <li>正品保障</li>
              <li>现货直发</li>
              <li>可开发票</li>
            </ul>
          </div>
        </section>

        <!-- ==================== 产品详情 ==================== -->
        <section class="sd-sec">
          <header class="sd-sec__hd">
            <h2 class="u-section-title">产品详情</h2>
          </header>

          <!-- PDF 类型：只给下载/新窗口查看入口（浏览器内嵌 PDF 在部分环境会白屏） -->
          <div v-if="ext === 'pdf'" class="sd-pdf">
            <a :href="pdf" target="_blank" rel="noopener" class="sd-pdf__btn">查看商品详情 PDF</a>
            <a :href="pdf" target="_blank" rel="noopener" class="sd-pdf__url">{{ pdf }}</a>
          </div>

          <!-- 其它类型（多为图片）：直接展示，点击可看大图 -->
          <a v-else-if="pdf" :href="pdf" target="_blank" rel="noopener" class="sd-detail">
            <img :src="pdf" alt="商品详情图" />
          </a>

          <!-- 富文本描述 -->
          <div v-if="detailHtml" class="sd-rich" v-html="detailHtml"></div>
          <p v-if="!pdf && !detailHtml" class="sd-empty">暂无更多商品详情</p>
        </section>

        <!-- ==================== 热销推荐 ==================== -->
        <section v-if="hotSale.length" class="sd-sec">
          <header class="sd-sec__hd">
            <h2 class="u-section-title">热销推荐</h2>
          </header>
          <div class="sd-hot">
            <NuxtLink v-for="g in hotSale" :key="g.id" :to="`/goods/${g.id}`" class="sd-hotc">
              <span class="sd-hotc__pic">
                <img v-if="g.img" :src="g.img" :alt="g.name" loading="lazy" />
              </span>
              <span class="sd-hotc__name" :title="g.name">{{ g.name }}</span>
              <span class="sd-hotc__foot">
                <span class="sd-hotc__price"><i>¥</i>{{ money(g.price) }}</span>
                <span class="sd-hotc__sales">销量 {{ g.sales || 0 }}</span>
              </span>
            </NuxtLink>
          </div>
        </section>
      </template>
    </div>

    <!-- ==================== 确认订单弹窗 ==================== -->
    <Teleport to="body">
      <div v-if="checkoutOpen" class="sd-modal" @click.self="closeCheckout">
        <div class="sd-modal__box">
          <!-- ---------- 弹窗头 ---------- -->
          <header class="sd-modal__hd">
            <h3 class="sd-modal__ttl">{{ orderResult ? '下单成功' : '确认订单' }}</h3>
            <button type="button" class="sd-modal__x" @click="closeCheckout">×</button>
          </header>

          <!-- ---------- 成功态 ---------- -->
          <div v-if="orderResult" class="sd-done">
            <p class="sd-done__ok">秒杀订单已创建</p>
            <p class="sd-done__no">订单号 <b class="num">{{ orderResult.order_no || '—' }}</b></p>
            <p v-if="!orderResult.pay" class="sd-done__tip">
              当前站点未开启在线支付，订单已进入「待支付」，请联系客服完成付款
            </p>
            <div class="sd-done__acts">
              <button type="button" class="sd-btn is-sm" @click="goPay">查看订单</button>
              <button type="button" class="sd-ghost" @click="closeCheckout">继续逛</button>
            </div>
          </div>

          <!-- ---------- 表单态 ---------- -->
          <div v-else class="sd-form">
            <!-- 商品摘要 -->
            <div class="sd-sum">
              <span class="sd-sum__pic">
                <img v-if="mainImg" :src="mainImg" :alt="activity.name" />
              </span>
              <span class="sd-sum__body">
                <span class="sd-sum__name">{{ activity.name }}</span>
                <span class="sd-sum__meta num">¥{{ money(seckillPrice) }} × {{ num }}<template v-if="Number(seckillPostage) > 0"> · 运费 ¥{{ money(seckillPostage) }}</template></span>
              </span>
              <span class="sd-sum__total num">¥{{ money(payTotal) }}</span>
            </div>

            <!-- 收货地址 -->
            <div class="sd-block">
              <div class="sd-block__hd">
                <span class="sd-block__ttl">收货地址</span>
                <NuxtLink to="/user/address" class="sd-block__more">管理地址</NuxtLink>
              </div>

              <div v-if="addresses.length" class="sd-addr">
                <button
                  v-for="a in addresses"
                  :key="a.id"
                  type="button"
                  class="sd-addr__item"
                  :class="{ 'is-on': a.id === address?.id }"
                  @click="pickAddress(a)"
                >
                  <span class="sd-addr__radio"></span>
                  <span class="sd-addr__body">
                    <span class="sd-addr__top">
                      <b>{{ a.real_name }}</b>
                      <em class="num">{{ a.phone }}</em>
                      <i v-if="Number(a.is_default) === 1" class="sd-addr__tag">默认</i>
                    </span>
                    <span class="sd-addr__txt">{{ a.province }} {{ a.city }} {{ a.county }} {{ a.detail }}</span>
                  </span>
                </button>
              </div>
              <p v-else class="sd-block__none">
                还没有收货地址，<NuxtLink to="/user/address">去添加</NuxtLink>
              </p>
            </div>

            <!-- 支付方式 -->
            <div class="sd-block">
              <div class="sd-block__hd">
                <span class="sd-block__ttl">支付方式</span>
              </div>

              <div v-if="payAvailable" class="sd-pay">
                <button
                  v-for="p in payOptions"
                  :key="p.key"
                  type="button"
                  class="sd-pay__item"
                  :class="{ 'is-on': payWay === p.key }"
                  @click="payWay = p.key"
                >
                  {{ p.label }}
                </button>
              </div>
              <p v-else class="sd-block__none">
                站点暂未开启在线支付，下单后订单进入「待支付」，需联系客服付款
              </p>
            </div>

            <!-- 备注 -->
            <div class="sd-block">
              <div class="sd-block__hd">
                <span class="sd-block__ttl">订单备注</span>
              </div>
              <textarea v-model="remark" class="sd-remark" rows="2" placeholder="选填，例如交期要求"></textarea>
            </div>

            <p v-if="errMsg" class="sd-err">{{ errMsg }}</p>

            <!-- 底部 -->
            <div class="sd-form__foot">
              <span class="sd-form__pay">应付 <b class="num">¥{{ money(payTotal) }}</b></span>
              <button type="button" class="sd-btn is-sm" :disabled="submitting" @click="submitOrder">
                {{ submitting ? '提交中…' : '提交订单' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
// ==================== 页面数据 ====================

// usePageCss：按页加载旧主题 CSS（与列表页一致），末尾自动追加 token-bridge 做令牌归一
usePageCss('seckill')

// route：当前路由对象，用来取活动 id、以及未登录跳登录时带回跳地址
const route = useRoute()

// id：活动 id。路由参数是字符串，这里统一转数字，接口与比较都用数字
const id = computed(() => Number(route.params.id))

// loggedIn：是否已登录（cookie 里有 token），只在点「立即抢购」时判断
const { loggedIn } = useAuth()

// data：SSR 阶段就把详情取回来，首屏即有内容，避免客户端二次抖动
const { data, refresh } = await useAsyncData(`seckill-${id.value}`, async () => {
  // 接口失败时返回空对象，页面走「活动已结束」分支，而不是整页报错
  try {
    return await apiGet<any>('/api/webSeckill/goods', { seckill_id: id.value })
  } catch {
    return {}
  }
})

// activity：活动主体（名称/库存/已售/限购/起止时间），没有就是 undefined
const activity = computed<any>(() => data.value?.activity)

// ruleMap：秒杀可售规格行；单规格活动只有一行
const ruleMap = computed<any[]>(() => data.value?.goodsRuleMap || [])

// current：当前规格行（单规格即第一行），价格与剩余库存都从这里取
const current = computed<any>(() => ruleMap.value[0] || {})

// hotSale：底部热销推荐（接口顺带返回）
const hotSale = computed<any[]>(() => data.value?.hotSale || [])

// detailHtml：商品详情富文本
const detailHtml = computed<string>(() => data.value?.content || '')

// pdf：资料地址（商品详情 PDF 或详情长图）
const pdf = computed<string>(() => data.value?.pdf || '')

// ext：PDF 的扩展名，决定是「给下载入口」还是「当图片渲染」
const ext = computed<string>(() => data.value?.ext || '')

// ==================== 展示用派生值 ====================

// seckillPrice：秒杀单价（数字）
const seckillPrice = computed(() => Number(current.value?.seckill_price || 0))

// originalPrice：原价（划线价），后台没填时为 0
const originalPrice = computed(() => Number(current.value?.goods_price || 0))

// saveAmount：立省金额，原价低于秒杀价时按 0 处理，避免出现负数
const saveAmount = computed(() => Math.max(0, Number((originalPrice.value - seckillPrice.value).toFixed(2))))

// remain：本场剩余库存（展示用，真正扣减在下单时的 redis）
const remain = computed(() => Math.max(0, Number(current.value?.stock || 0)))

// soldOut：剩余为 0 就把按钮置灰，省得用户白点
const soldOut = computed(() => remain.value <= 0)

// limitStock：本场限量总库存（进度条分母）
const limitStock = computed(() => Number(activity.value?.stock || 0))

// salesNum：本场已售件数（进度条分子）
const salesNum = computed(() => Number(activity.value?.sales || 0))

// percent：已抢百分比；分母为 0 时返回 0，结果夹在 0~100 之间
const percent = computed(() => {
  // 没有限量数据就不画进度
  if (!limitStock.value) return 0
  // 先算比例再四舍五入，最后夹紧，防止脏数据把进度条撑爆
  return Math.min(100, Math.round((salesNum.value / limitStock.value) * 100))
})

// onceBuy：单次限购件数，缺省按 1
const onceBuy = computed(() => Math.max(1, Number(activity.value?.once_buy_num || 1)))

// totalBuy：累计限购件数（展示用），缺省跟单次限购一致
const totalBuy = computed(() => Math.max(1, Number(activity.value?.total_buy_num || onceBuy.value)))

// maxNum：本次最多能买几件 = min(单次限购, 剩余库存)，至少 1
const maxNum = computed(() => Math.max(1, Math.min(onceBuy.value, remain.value || onceBuy.value)))

// skuText：料号；单规格活动里是商品编码，空串时不渲染那一行
const skuText = computed<string>(() => String(current.value?.sku || ''))

// timeText：顶部标签文案。当天活动显示「场次 11:00 - 13:00」，跨天活动显示「有效期至 12-09」
const timeText = computed(() => {
  // 取活动起止时间
  const s = String(activity.value?.start_time || '')
  const e = String(activity.value?.end_time || '')
  // 任一缺失就不展示，避免出现 NaN
  if (!s || !e) return ''
  // 起止同一天才是「场次」，可以只截时分
  if (s.slice(0, 10) === e.slice(0, 10)) {
    return `场次 ${s.slice(11, 16)} - ${e.slice(11, 16)}`
  }
  // 跨天活动用场次文案会变成「00:00 - 00:00」，改成有效期截止日更准确
  return `有效期至 ${e.slice(5, 10)}`
})

// thumbs：缩略图列表（去重去空），只有一张时不渲染缩略图行
const thumbs = computed<string[]>(() => {
  // 收集所有规格行的图片
  const all = ruleMap.value.map((r) => String(r?.image || '')).filter(Boolean)
  // Set 去重后再转数组，避免同图重复出现
  return Array.from(new Set(all))
})

// mainImg：大图地址，默认取第一张缩略图
const mainImg = ref('')

// watch：详情数据到达后补上大图（SSR 首屏时 thumbs 可能还是空）
watch(
  thumbs,
  (list) => {
    // 已经有图就不覆盖，避免用户手动切图后被重置
    if (mainImg.value) return
    // 取第一张作为默认大图
    mainImg.value = list[0] || ''
  },
  { immediate: true }
)

// ==================== 数量控制 ====================

// num：购买数量，默认 1
const num = ref(1)

// errMsg：页面/弹窗内的错误提示（比 alert 温和，可就地修正后重试）
const errMsg = ref('')

// normalizeNum：把数量夹到 [1, maxNum]，并把小数取整（秒杀按件卖）
function normalizeNum() {
  // 先转数字，NaN（用户清空输入框）按 1 处理
  let v = Number(num.value)
  // 非有限数或小于 1 都归 1
  if (!Number.isFinite(v) || v < 1) v = 1
  // 超过上限就压到上限
  if (v > maxNum.value) v = maxNum.value
  // 取整后写回
  num.value = Math.floor(v)
}

// inc：点「+」把数量加 1；到上限就提示并停住
function inc() {
  // 先算加一后的值
  const next = Number(num.value || 1) + 1
  // 超过上限：给提示但不动数值
  if (next > maxNum.value) {
    errMsg.value = `单次最多购买 ${maxNum.value} 件`
    return
  }
  // 清掉旧提示
  errMsg.value = ''
  // 写回响应式状态
  num.value = next
}

// dec：点「−」把数量减 1，最小 1 件
function dec() {
  // 与 1 取较大值，避免减到 0
  num.value = Math.max(1, Number(num.value || 1) - 1)
  // 数量变化后清掉旧的超限提示
  errMsg.value = ''
}

// watch：库存变少后（别人抢走）把已选数量压回上限
watch(maxNum, (m) => {
  // 只在当前数量超过新上限时才改，避免无谓触发
  if (num.value > m) num.value = m
})

// ==================== 倒计时 ====================

// endTs：活动结束时间戳（毫秒）。'YYYY-MM-DD HH:mm:ss' 在 Safari 会解析成 NaN，先把空格换成 T
const endTs = computed(() => {
  // 取结束时间字符串
  const raw = String(activity.value?.end_time || '')
  // 没有结束时间就返回 0，表示不显示倒计时
  if (!raw) return 0
  // 转 ISO 风格后解析成毫秒
  const t = new Date(raw.replace(' ', 'T')).getTime()
  // NaN 说明格式异常，同样按「无倒计时」处理
  return Number.isNaN(t) ? 0 : t
})

// cd：剩余时间的时分秒；服务端先给 00，客户端挂载后由定时器覆盖，避免水合不一致
const cd = ref({ h: '00', m: '00', s: '00' })

// pad2：把数字补成两位（倒计时固定两位显示）
function pad2(n: number) {
  // 先取整并夹到非负，再补零：12 → "12"、7 → "07"
  return String(Math.max(0, Math.floor(n))).padStart(2, '0')
}

// tick：按结束时间重算剩余时分秒，由定时器每秒调用
function tick() {
  // 没有结束时间就不做任何事
  if (!endTs.value) return
  // 剩余毫秒，负数（已结束）一律按 0
  const ms = Math.max(0, endTs.value - Date.now())
  // 换成整秒再拆时/分/秒
  const total = Math.floor(ms / 1000)
  // 一次性赋值，减少响应式触发次数
  cd.value = {
    h: pad2(total / 3600),
    m: pad2((total % 3600) / 60),
    s: pad2(total % 60)
  }
}

// timer：定时器句柄，离开页面要清掉
let timer: any = null

// onMounted：只在客户端启动倒计时（SSR 里没有 setInterval，也会造成水合不一致）
onMounted(() => {
  // 先立刻算一次，避免第一秒显示 00:00:00
  tick()
  // 之后每秒刷新
  timer = setInterval(tick, 1000)
})

// onBeforeUnmount：卸载时清定时器，防止后台空转
onBeforeUnmount(() => {
  // 有句柄才清，避免 clearInterval(null)
  if (timer) clearInterval(timer)
})

// ==================== 确认订单弹窗 ====================

// checkoutOpen：弹窗开关
const checkoutOpen = ref(false)

// addresses：用户收货地址列表
const addresses = ref<any[]>([])

// address：当前选中的地址对象
const address = ref<any>(null)

// payWays：支付方式开关映射（wechat_pay/alipay/balance_pay → '1' 开、'2' 关）
const payWays = ref<Record<string, any>>({})

// payWay：当前选中的支付方式键（后端要的字符串键，余额是 balance）
const payWay = ref('wechat_pay')

// remark：订单备注
const remark = ref('')

// submitting：提交中标记，防止连点重复下单（秒杀库存会被重复扣）
const submitting = ref(false)

// orderResult：下单成功后的返回（order_id/order_no/pay），非空时弹窗切成功态
const orderResult = ref<any>(null)

// payOptions：把开关映射里「开启的」支付方式整理成渲染数组
const payOptions = computed(() => {
  // 顺序即展示顺序：微信 → 支付宝 → 余额
  const list = [
    // 微信支付：后端键与展示键一致
    { key: 'wechat_pay', label: '微信支付', open: Number(payWays.value.wechat_pay) === 1 },
    // 支付宝：同理
    { key: 'alipay', label: '支付宝', open: Number(payWays.value.alipay) === 1 },
    // 余额：配置里叫 balance_pay，提交给后端叫 balance，这里做一次映射
    { key: 'balance', label: '余额支付', open: Number(payWays.value.balance_pay) === 1 }
  ]
  // 只保留开启的项
  return list.filter((p) => p.open)
})

// payAvailable：站内是否至少开启了一种在线支付
const payAvailable = computed(() => payOptions.value.length > 0)

// 秒杀运费：按原商品运费配置试算（未选地址/未加载时按 0 展示）
const seckillPostage = ref(0)
// seckillFreeReason：包邮原因（goods/vip/threshold），用于提示
const seckillFreeReason = ref('')

// payTotal：本单应付 = 秒杀价 × 数量 + 运费
const payTotal = computed(() => Number((seckillPrice.value * Number(num.value || 1) + Number(seckillPostage.value || 0)).toFixed(2)))

// pickAddress：选地址后重新试算运费
function pickAddress(a: any) {
  address.value = a
  loadSeckillTrail()
}

// loadSeckillTrail：调用秒杀试算接口，更新运费与包邮原因
async function loadSeckillTrail() {
  if (!address.value?.id) {
    seckillPostage.value = 0
    seckillFreeReason.value = ''
    return
  }
  try {
    const d: any = await apiPost('/api/webSeckill/trail', {
      goods: JSON.stringify([{ id: id.value, rule: skuText.value, num: num.value }]),
      address_id: address.value.id
    })
    seckillPostage.value = Number(d?.postage || 0)
    seckillFreeReason.value = d?.freightFreeReason || ''
  } catch {
    seckillPostage.value = 0
    seckillFreeReason.value = ''
  }
}

// 数量变化时重新试算运费（运费可能按件/重量变化）
watch(num, () => { loadSeckillTrail() })

// openCheckout：点「立即抢购」——先挡未登录/售罄，再拉地址与支付配置后开弹窗
async function openCheckout() {
  // 未登录：带当前页地址去登录，登录后回到本页
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  // 已售罄：按钮虽已置灰，这里再兜一层
  if (soldOut.value) return
  // 每次打开都重置上次结果与错误
  orderResult.value = null
  errMsg.value = ''
  // 先打开弹窗（内部显示加载中），避免用户以为没反应
  checkoutOpen.value = true
  // 地址与支付配置并行请求，互不阻塞
  await Promise.all([loadAddress(), loadPayConf()])
  // 地址加载完后按当前地址试算一次运费
  loadSeckillTrail()
}

// loadAddress：取收货地址，默认选中「默认地址」，没有默认就选第一条
async function loadAddress() {
  try {
    // 接口返回可能是数组，也可能包一层 list
    const d: any = await apiGet<any>('/api/address/getUserAddress')
    // 两种结构都兼容
    addresses.value = Array.isArray(d) ? d : d?.list || []
    // 优先默认地址，其次第一条，都没有则留空
    address.value = addresses.value.find((a: any) => Number(a.is_default) === 1) || addresses.value[0] || null
  } catch {
    // 接口异常时给空数组，弹窗里会提示去添加地址
    addresses.value = []
    address.value = null
  }
}

// loadPayConf：取支付方式开关，决定弹窗里显示哪些支付选项
async function loadPayConf() {
  try {
    // config 形如 { wechat_pay: '2', alipay: '2', balance_pay: '2' }
    const d: any = await apiGet<any>('/api/order/getPayConf')
    // 每次都整体覆盖，避免把上次的残留值带进来
    payWays.value = d?.config || {}
    // 默认选中第一个可用支付方式
    if (payOptions.value.length) payWay.value = payOptions.value[0].key
  } catch {
    // 接口失败按「全关闭」处理
    payWays.value = {}
  }
}

// closeCheckout：关闭弹窗；提交中不允许关，避免请求还在跑就丢了 UI 状态
function closeCheckout() {
  // 提交中直接忽略关闭
  if (submitting.value) return
  // 正常关闭
  checkoutOpen.value = false
}

// submitOrder：提交秒杀订单（真下单：扣 redis 库存、写 sp_order，金额按秒杀价）
async function submitOrder() {
  // 没有地址就先阻止，后端也会校验
  if (!address.value) {
    errMsg.value = '请先选择收货地址'
    return
  }
  // 提交前再夹一次数量，防止手输成 0 或超限
  normalizeNum()
  // 标记提交中：按钮转圈 + 禁止重复点击
  submitting.value = true
  // 清掉上次错误
  errMsg.value = ''
  try {
    // goods 是 JSON 字符串：id=活动 id（不是商品 id）、rule=规格 sku（单规格为空串）、num=数量
    const goods = JSON.stringify([{ id: id.value, rule: skuText.value, num: num.value }])
    // 提交下单；platform 由后端从 x-csrf-token 头取
    const d: any = await apiPost('/api/webSeckill/createOrder', {
      goods,
      address_id: address.value.id,
      pay_way: payWay.value,
      remark: remark.value
    })
    // 记录返回，弹窗切到成功态
    orderResult.value = d || {}
    // 下单会扣库存，重新拉详情让页面数字同步
    await refresh()
  } catch (e: any) {
    // 业务错误（库存不足/超限购/活动结束）直接显示后端文案
    errMsg.value = e?.message || '下单失败，请稍后重试'
  } finally {
    // 无论成败都要放开提交中，否则按钮一直转圈
    submitting.value = false
  }
}

// goPay：下单成功后跳收银台；后端给了 http 地址就直接跳，否则去订单列表
async function goPay() {
  // pay 可能是字符串（支付宝收银台串）或对象（微信扫码参数/waitting_pay 标记）
  const pay = orderResult.value?.pay
  // 只有 http(s) 开头的字符串才是可直接跳转的地址
  if (typeof pay === 'string' && /^https?:\/\//.test(pay)) {
    // 整页跳转到第三方收银台
    window.location.href = pay
    return
  }
  // 其余情况统一去「我的订单」里完成支付/查看
  await navigateTo('/user/order')
}

// useHead：页面标题跟着活动名走，SEO 与标签页都好看
useHead(() => ({ title: `${activity.value?.name || '限时秒杀'} - 电子元器件之家` }))
</script>

<style scoped>
/* ==================== 页面容器 ==================== */
.sd-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.sd-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.sd-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.sd-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.sd-bar__in a:hover {
  color: var(--c-accent);
}
.sd-bar__sep {
  color: var(--c-line);
}
.sd-bar__cur {
  color: var(--c-muted);
}

.sd-wrap {
  margin-top: 18px;
}

/* ---------- 空态 ---------- */
.sd-ended {
  padding: 90px 20px 100px;
  text-align: center;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
}
.sd-ended__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: 26px;
  font-weight: 800;
}
.sd-ended__ttl {
  margin: 16px 0 6px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.sd-ended__sub {
  margin: 0 0 22px;
  color: var(--c-label);
  font-size: var(--fs-sm);
}
.sd-ended__btn {
  display: inline-block;
  padding: 10px 26px;
  border-radius: var(--r-sm);
  background: var(--c-accent);
  color: #fff;
  text-decoration: none;
}
.sd-ended__btn:hover {
  background: var(--c-accent-dark);
}

/* ==================== 主区 ==================== */
.sd-hero {
  display: grid;
  grid-template-columns: minmax(0, 44%) minmax(0, 56%);
  gap: 30px;
  padding: 24px 26px 26px;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  box-shadow: var(--sh-soft);
}

/* ---------- 图廊 ---------- */
.sd-gallery__stage {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1 / 1;
  padding: 14px;
  background: #f6f8fb;
  border-radius: var(--r-sm);
  overflow: hidden;
}
.sd-gallery__stage img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.sd-gallery__ph {
  color: var(--c-line);
  font-size: var(--fs-sm);
}
.sd-gallery__flag {
  position: absolute;
  left: 12px;
  top: 12px;
  padding: 3px 10px;
  border-radius: var(--r-xs);
  background: var(--c-hot);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
}
.sd-gallery__thumbs {
  display: flex;
  gap: 10px;
  margin-top: 12px;
  overflow-x: auto;
  padding-bottom: 2px;
}
.sd-thumb {
  flex: 0 0 auto;
  width: 72px;
  height: 72px;
  padding: 4px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  cursor: pointer;
  transition: var(--ease);
}
.sd-thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.sd-thumb:hover {
  border-color: var(--c-accent-light);
}
.sd-thumb.is-on {
  border-color: var(--c-hot);
  box-shadow: 0 0 0 2px var(--c-hot-soft);
}

/* ---------- 信息区 ---------- */
.sd-info {
  display: flex;
  flex-direction: column;
}
.sd-flags {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.sd-flag {
  padding: 3px 10px;
  border-radius: var(--r-xs);
  background: var(--c-hot);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
}
.sd-flag.is-ghost {
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-weight: 500;
}
.sd-title {
  margin: 12px 0 0;
  color: var(--c-ink);
  font-size: var(--fs-lg);
  font-weight: 700;
  line-height: 1.45;
}
.sd-meta {
  display: flex;
  gap: 10px;
  margin-top: 10px;
  font-size: var(--fs-sm);
}
.sd-meta__k {
  color: var(--c-label);
}
.sd-meta__v {
  color: var(--c-ink-2);
}

/* ---------- 价格区 ---------- */
.sd-price {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin: 16px 0 14px;
  padding: 16px 18px;
  border: 1px solid #f6ded8;
  border-radius: var(--r-md);
  background: linear-gradient(180deg, #fff8f6 0%, #fffdfc 100%);
}
.sd-price__main {
  display: flex;
  align-items: baseline;
  gap: 10px;
  flex-wrap: wrap;
}
.sd-price__k {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.sd-price__cur {
  color: var(--c-hot);
  font-weight: 800;
}
.sd-price__cur i {
  font-style: normal;
  font-size: var(--fs-md);
}
.sd-price__cur b {
  font-size: var(--fs-xl);
  line-height: 1;
}
.sd-price__old {
  color: var(--c-label);
  font-size: var(--fs-sm);
}
.sd-price__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}
.sd-price__save {
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: var(--c-hot);
  color: #fff;
  font-size: 12px;
}
.sd-price__hint {
  color: var(--c-label);
  font-size: 12px;
}

/* ---------- 倒计时 + 进度 ---------- */
.sd-flash {
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.sd-flash__row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.sd-flash__k {
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.sd-count {
  display: inline-flex;
  align-items: center;
  gap: 2px;
}
.sd-count b {
  display: inline-block;
  min-width: 30px;
  padding: 2px 4px;
  border-radius: var(--r-xs);
  background: var(--c-dark);
  color: #fff;
  font-size: var(--fs-sm);
  text-align: center;
}
.sd-count em {
  color: var(--c-dark);
  font-style: normal;
  font-weight: 700;
}
.sd-barline {
  height: 8px;
  margin: 12px 0 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  overflow: hidden;
}
.sd-barline span {
  display: block;
  height: 100%;
  border-radius: var(--r-pill);
  background: linear-gradient(90deg, #ff8a5b, var(--c-hot));
  transition: width 0.4s ease;
}
.sd-flash__meta {
  display: flex;
  gap: 18px;
  flex-wrap: wrap;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.sd-flash__meta b {
  color: var(--c-ink);
}

/* ---------- 数量 + 按钮 ---------- */
.sd-buy {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  flex-wrap: wrap;
  margin-top: 18px;
}
.sd-qty {
  display: flex;
  align-items: center;
  gap: 10px;
}
.sd-qty__k {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.sd-qty__box {
  display: flex;
  align-items: stretch;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
}
.sd-qty__btn {
  width: 36px;
  height: 38px;
  border: 0;
  background: #f7f9fc;
  color: var(--c-muted);
  font-size: 18px;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease);
}
.sd-qty__btn:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.sd-qty__in {
  width: 58px;
  height: 38px;
  border: 0;
  border-left: 1px solid var(--c-line);
  border-right: 1px solid var(--c-line);
  color: var(--c-ink);
  font-size: var(--fs-sm);
  text-align: center;
  outline: none;
}
.sd-qty__hint {
  color: var(--c-label);
  font-size: 12px;
}
.sd-actions {
  display: flex;
  align-items: center;
  gap: 16px;
}
.sd-btn {
  height: 48px;
  padding: 0 42px;
  border: 0;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, #ff7a45, var(--c-hot));
  color: #fff;
  font-size: var(--fs-md);
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 8px 20px rgba(217, 45, 32, 0.24);
  transition: var(--ease);
}
.sd-btn:hover {
  filter: brightness(1.05);
  box-shadow: 0 10px 24px rgba(217, 45, 32, 0.3);
}
.sd-btn:disabled {
  background: var(--c-line);
  color: var(--c-label);
  box-shadow: none;
  cursor: not-allowed;
}
.sd-btn.is-sm {
  height: 44px;
  padding: 0 30px;
  font-size: var(--fs-sm);
}
.sd-link {
  color: var(--c-accent);
  font-size: var(--fs-xs);
  text-decoration: none;
}
.sd-link:hover {
  text-decoration: underline;
}
.sd-err {
  margin: 12px 0 0;
  padding: 8px 12px;
  border-radius: var(--r-xs);
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: var(--fs-xs);
}
.sd-promise {
  display: flex;
  gap: 22px;
  margin: 18px 0 0;
  padding: 14px 0 0;
  border-top: 1px dashed var(--c-line);
  color: var(--c-label);
  font-size: var(--fs-xs);
  list-style: none;
}
.sd-promise li::before {
  content: '·';
  margin-right: 4px;
  color: var(--c-green);
  font-weight: 800;
}

/* ==================== 详情 / 热销 ==================== */
.sd-sec {
  margin-top: 18px;
  padding: 20px 24px 24px;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
}
.sd-sec__hd {
  margin-bottom: 16px;
}
.sd-detail img {
  display: block;
  max-width: 100%;
  height: auto;
}
.sd-rich {
  margin-top: 14px;
  color: var(--c-ink-2);
  font-size: var(--fs-sm);
  line-height: 1.8;
  word-break: break-word;
}
.sd-rich :deep(img) {
  max-width: 100%;
  height: auto;
}
.sd-empty {
  margin: 0;
  padding: 26px 0;
  color: var(--c-label);
  font-size: var(--fs-sm);
  text-align: center;
}
.sd-pdf {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.sd-pdf__btn {
  padding: 9px 20px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-sm);
  color: var(--c-accent);
  font-size: var(--fs-xs);
  text-decoration: none;
}
.sd-pdf__btn:hover {
  background: var(--c-accent-soft);
}
.sd-pdf__url {
  color: var(--c-label);
  font-size: 12px;
  text-decoration: none;
  word-break: break-all;
}
.sd-hot {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}
.sd-hotc {
  display: flex;
  flex-direction: column;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  background: var(--c-card);
  text-decoration: none;
  transition: var(--ease);
}
.sd-hotc:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.sd-hotc__pic {
  display: block;
  height: 150px;
  background: #f7f9fc;
}
.sd-hotc__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.sd-hotc__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 42px;
  padding: 10px 12px 0;
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-weight: 600;
  line-height: 1.55;
}
.sd-hotc__foot {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  padding: 8px 12px 12px;
}
.sd-hotc__price {
  color: var(--c-price);
  font-size: var(--fs-md);
  font-weight: 700;
}
.sd-hotc__price i {
  font-style: normal;
  font-size: 12px;
}
.sd-hotc__sales {
  color: var(--c-label);
  font-size: 12px;
}

/* ==================== 确认订单弹窗 ==================== */
.sd-modal {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(11, 31, 51, 0.45);
}
.sd-modal__box {
  width: min(640px, 100%);
  max-height: 86vh;
  display: flex;
  flex-direction: column;
  background: var(--c-card);
  border-radius: var(--r-lg);
  box-shadow: 0 24px 60px rgba(11, 31, 51, 0.28);
  overflow: hidden;
}
.sd-modal__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--c-line);
}
.sd-modal__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.sd-modal__x {
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-label);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}
.sd-modal__x:hover {
  background: var(--c-line-2);
}
.sd-form {
  padding: 18px 20px 20px;
  overflow-y: auto;
}
.sd-sum {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border-radius: var(--r-sm);
  background: #f7f9fc;
}
.sd-sum__pic {
  flex: 0 0 auto;
  width: 56px;
  height: 56px;
  border-radius: var(--r-xs);
  background: #fff;
  overflow: hidden;
}
.sd-sum__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.sd-sum__body {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex: 1 1 auto;
  min-width: 0;
}
.sd-sum__name {
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.sd-sum__meta {
  color: var(--c-label);
  font-size: 12px;
}
.sd-sum__total {
  color: var(--c-hot);
  font-size: var(--fs-md);
  font-weight: 700;
}
.sd-block {
  margin-top: 16px;
}
.sd-block__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}
.sd-block__ttl {
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-weight: 600;
}
.sd-block__more {
  color: var(--c-accent);
  font-size: 12px;
  text-decoration: none;
}
.sd-block__none {
  margin: 0;
  padding: 10px 12px;
  border-radius: var(--r-xs);
  background: var(--c-warn-soft);
  color: var(--c-warn);
  font-size: 12px;
}
.sd-block__none a {
  color: var(--c-accent);
}
.sd-addr {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 176px;
  overflow-y: auto;
}
.sd-addr__item {
  display: flex;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  text-align: left;
  cursor: pointer;
  transition: var(--ease);
}
.sd-addr__item:hover {
  border-color: var(--c-accent-light);
}
.sd-addr__item.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
}
.sd-addr__radio {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  margin-top: 3px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: #fff;
}
.sd-addr__item.is-on .sd-addr__radio {
  border: 4px solid var(--c-accent);
}
.sd-addr__body {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.sd-addr__top {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  color: var(--c-ink);
  font-size: var(--fs-xs);
}
.sd-addr__top em {
  color: var(--c-muted);
  font-style: normal;
}
.sd-addr__tag {
  padding: 1px 6px;
  border-radius: var(--r-xs);
  background: var(--c-hot);
  color: #fff;
  font-size: 11px;
  font-style: normal;
}
.sd-addr__txt {
  color: var(--c-label);
  font-size: 12px;
  line-height: 1.5;
}
.sd-pay {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.sd-pay__item {
  padding: 8px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  cursor: pointer;
  transition: var(--ease);
}
.sd-pay__item.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.sd-remark {
  width: 100%;
  padding: 9px 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-family: inherit;
  resize: vertical;
  outline: none;
}
.sd-remark:focus {
  border-color: var(--c-accent);
}
.sd-form__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid var(--c-line);
}
.sd-form__pay {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.sd-form__pay b {
  color: var(--c-hot);
  font-size: var(--fs-lg);
}
.sd-done {
  padding: 30px 24px 26px;
  text-align: center;
}
.sd-done__ok {
  margin: 0 0 8px;
  color: var(--c-green);
  font-size: var(--fs-md);
  font-weight: 700;
}
.sd-done__no {
  margin: 0 0 10px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.sd-done__tip {
  margin: 0 auto 20px;
  max-width: 400px;
  color: var(--c-warn);
  font-size: 12px;
  line-height: 1.6;
}
.sd-done__acts {
  display: flex;
  justify-content: center;
  gap: 12px;
}
.sd-ghost {
  height: 44px;
  padding: 0 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: var(--fs-sm);
  cursor: pointer;
}

/* ==================== 响应式 ==================== */
@media (max-width: 1100px) {
  /* 主区改成上下堆叠，避免右侧信息被挤成窄条 */
  .sd-hero {
    grid-template-columns: 1fr;
  }
  /* 热销从 4 列降到 3 列 */
  .sd-hot {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  /* 主区内边距收小，给内容让出宽度 */
  .sd-hero {
    padding: 16px;
  }
  /* 价格区左右改为上下 */
  .sd-price {
    flex-direction: column;
    align-items: flex-start;
  }
  .sd-price__side {
    align-items: flex-start;
  }
  /* 抢购按钮占满整行 */
  .sd-actions,
  .sd-btn {
    width: 100%;
  }
  .sd-btn {
    padding: 0 20px;
  }
  /* 热销两列 */
  .sd-hot {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  /* 详情区留白收小 */
  .sd-sec {
    padding: 16px;
  }
}
@media (max-width: 480px) {
  /* 标题与价格在小屏再小一档 */
  .sd-title {
    font-size: var(--fs-md);
  }
  .sd-price__cur b {
    font-size: 26px;
  }
  /* 缩略图变小，保证一行能放下三张以上 */
  .sd-thumb {
    width: 60px;
    height: 60px;
  }
  /* 弹窗贴边，避免小屏两侧被裁 */
  .sd-modal {
    padding: 0;
    align-items: flex-end;
  }
  .sd-modal__box {
    max-height: 92vh;
    border-radius: var(--r-lg) var(--r-lg) 0 0;
  }
}
</style>