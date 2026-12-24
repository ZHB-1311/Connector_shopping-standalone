<template>
  <div class="vip-page">
    <!-- 面包屑:保持站点页头习惯 -->
    <div class="vip-bar">
      <div class="container vip-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="vip-bar__sep">&gt;</span>
        <span class="vip-bar__cur">会员中心</span>
      </div>
    </div>

    <!-- ==================== Hero:真实图片大横幅 ==================== -->
    <section class="vip-hero">
      <!-- 背景图:电路板实拍图,铺满裁剪 -->
      <img class="vip-hero__img" src="/img/vip/hero.jpg" alt="" aria-hidden="true" />
      <!-- 深色渐变遮罩:保证左侧白字可读,右侧露出图片质感 -->
      <div class="vip-hero__mask" aria-hidden="true"></div>

      <div class="container vip-hero__in">
        <!-- 金色会员徽标:皇冠 SVG + 文案 -->
        <span class="vip-hero__badge">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8.6 7.6 12 12 5.8 16.4 12 21 8.6 19.4 17H4.6L3 8.6Z" fill="currentColor" /></svg>
          <i>VIP会员</i>
        </span>

        <h1 class="vip-hero__ttl">{{ vipActive ? '您已是VIP会员' : '开通VIP会员' }}</h1>
        <p class="vip-hero__sub">
          {{ vipActive ? `有效期至 ${endTime}` : '一次开通,即刻生效' }}
        </p>

        <!-- 身份状态条:游客/普通用户/生效中三种文案 -->
        <div class="vip-hero__chip" :class="{ 'is-on': vipActive }">
          <span class="vip-hero__dot" aria-hidden="true"></span>
          {{ statusText }}
        </div>

        <!-- CTA:未开通时引导滚到套餐区;已开通引导续费说明 -->
        <button v-if="!vipActive" type="button" class="vip-hero__cta" @click="goPlans">
          选择套餐
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m0 0 6-6m-6 6-6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </button>
      </div>
    </section>

    <!-- ==================== 套餐区 ==================== -->
    <section id="plans" class="vip-plans">
      <div class="container">
        <!-- 已开通:状态面板替代套餐卡(插件规则:生效中不可复购) -->
        <div v-if="vipActive" class="vip-panel">
          <p class="vip-panel__ttl">会员生效中</p>
          <p class="vip-panel__sub">有效期至 {{ endTime }},到期后可在本页续费</p>
        </div>

        <!-- 未开通:套餐卡列表 -->
        <template v-else>
          <header class="vip-plans__hd">
            <h2 class="vip-plans__ttl">选择套餐</h2>
            <span class="vip-plans__hint">支付成功即成为VIP会员,到期不自动扣费</span>
          </header>

          <div v-if="loading" class="vip-state">套餐加载中…</div>
          <p v-else-if="errMsg" class="vip-err">{{ errMsg }}</p>
          <p v-else-if="!cards.length" class="vip-state">暂无可开通的套餐</p>

          <div v-else class="vip-plans__grid">
            <!-- v-for 渲染后台配置的会员套餐;is-best 给折算日均价最低的卡 -->
            <article
              v-for="c in cards"
              :key="c.id"
              class="plan-card"
              :class="{ 'is-best': c.id === bestId }"
            >
              <!-- 「最划算」角标:只在推荐卡上出现 -->
              <span v-if="c.id === bestId" class="plan-card__flag">最划算</span>

              <h3 class="plan-card__name">{{ c.title }}</h3>

              <div class="plan-card__price">
                <span class="plan-card__cur"><i>¥</i><b class="num">{{ money(c.price) }}</b></span>
                <!-- 周期文案:有效期 X 天(天数来自后台卡配置) -->
                <span class="plan-card__period">/ {{ c.valid_day || '-' }} 天</span>
              </div>

              <!-- 折算日均价:让「年卡更便宜」一眼可见 -->
              <p v-if="Number(c.valid_day) > 0 && Number(c.price) > 0" class="plan-card__perday num">
                ≈ ¥{{ money(Number(c.price) / Number(c.valid_day)) }}/天
              </p>

              <ul class="plan-card__meta">
                <li>有效期 {{ c.valid_day || '-' }} 天</li>
                <li>无限下载 PDF 工程图</li>
                <!-- 券包权益:卡配置了赠送券才显示,条数由 give_coupon_ids 动态计算 -->
                <li v-if="couponCount(c) > 0">开卡赠 {{ couponCount(c) }} 张优惠券</li>
                <li>到期不自动扣费</li>
              </ul>

              <button
                type="button"
                class="plan-card__btn"
                :class="{ 'is-best': c.id === bestId }"
                @click="openBuy(c)"
              >
                立即开通
              </button>
            </article>
          </div>

          <!-- 规则说明一行:不做权益区 -->
          <p class="vip-note">到期未续费将恢复普通用户身份;支付前请确认账号已登录,会员身份跟随账号生效。</p>
        </template>
      </div>
    </section>

    <!-- ==================== 我的会员记录:登录后显示最近的开通记录 ==================== -->
    <section v-if="loggedIn" class="vip-orders">
      <div class="container">
        <header class="vip-orders__hd">
          <h2 class="vip-orders__ttl">我的会员记录</h2>
          <span class="vip-orders__cnt">{{ myOrders.length }} 条</span>
        </header>
        <div v-if="myOrders.length" class="vip-orders__list">
          <!-- v-for 渲染开通记录:卡名/金额时长/时间/状态 -->
          <div v-for="o in myOrders" :key="o.id" class="vip-order-row">
            <span class="vip-order-row__name">{{ o.card_name || '会员套餐' }}</span>
            <span class="vip-order-row__meta num">¥{{ money(o.price) }} · {{ o.duration || '-' }} 天</span>
            <span class="vip-order-row__time num">{{ o.create_time }}</span>
            <span class="vip-order-row__status" :class="{ 'is-paid': Number(o.status) === 2 }">{{ statusTextOf(o.status) }}</span>
          </div>
        </div>
        <p v-else class="vip-orders__empty">暂无开通记录,选择上方套餐即可开通</p>
      </div>
    </section>

    <!-- ==================== 开通弹窗 ==================== -->
    <Teleport to="body">
      <div v-if="buying" class="vip-modal" @click.self="closeBuy">
        <div class="vip-modal__box">
          <header class="vip-modal__hd">
            <h3 class="vip-modal__ttl">{{ success ? '开通成功' : '确认开通' }}</h3>
            <button type="button" class="vip-modal__x" @click="closeBuy">×</button>
          </header>

          <!-- 成功态:支付回调/轮询确认后展示 -->
          <div v-if="success" class="vip-done">
            <span class="vip-done__ico" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            <p class="vip-done__ok">会员已开通</p>
            <p class="vip-done__sub">有效期至 {{ successEndTime || endTime || '-' }}{{ buying && couponCount(buying) > 0 ? ` · ${couponCount(buying)} 张优惠券已发放至账户` : '' }}</p>
            <button type="button" class="vip-done__btn" @click="closeBuy">完成</button>
          </div>

          <!-- 微信扫码态:展示二维码并轮询支付结果 -->
          <div v-else-if="qrPayUrl" class="vip-qr">
            <div class="vip-qr__box">
              <canvas ref="qrCanvas"></canvas>
            </div>
            <p class="vip-qr__ttl">请用微信扫码支付</p>
            <p class="vip-qr__sub">{{ qrTimeout ? '二维码已超时,若已完成支付请刷新查看' : '金额 ' + money(buying.price) + ' 元,支付成功后自动开通' }}</p>
            <p v-if="payErrMsg" class="vip-err">{{ payErrMsg }}</p>
            <p v-if="qrTimeout" class="vip-qr__again">
              <button type="button" class="vip-qr__refresh" @click="recheck">我已完成支付,刷新结果</button>
            </p>
          </div>

          <!-- 表单态:选支付方式 → 创建订单 -->
          <div v-else class="vip-form">
            <!-- 套餐摘要 -->
            <div class="vip-sum">
              <span class="vip-sum__body">
                <span class="vip-sum__name">{{ buying.title }}</span>
                <span class="vip-sum__meta">有效期 {{ buying.valid_day || '-' }} 天</span>
              </span>
              <span class="vip-sum__total num">¥{{ money(buying.price) }}</span>
            </div>

            <!-- 支付方式:选项来自后台支付配置 -->
            <div class="vip-block">
              <div class="vip-block__hd"><span class="vip-block__ttl">支付方式</span></div>
              <div v-if="payOptions.length" class="vip-pay">
                <button
                  v-for="p in payOptions"
                  :key="p.key"
                  type="button"
                  class="vip-pay__item"
                  :class="{ 'is-on': payWay === p.key }"
                  @click="payWay = p.key"
                >
                  {{ p.label }}
                </button>
              </div>
              <p v-else class="vip-block__none">站点暂未开启在线支付,请联系客服</p>
            </div>

            <!-- 余额不足提示:仅余额支付且余额不够时出现 -->
            <p v-if="payWay === 'balance' && Number(balance) < Number(buying.price)" class="vip-err">
              余额不足(当前 ¥{{ money(balance) }}),请先充值或改用微信/支付宝
            </p>
            <p v-if="errMsg" class="vip-err">{{ errMsg }}</p>

            <div class="vip-form__foot">
              <span class="vip-form__pay">应付 <b class="num">¥{{ money(buying.price) }}</b></span>
              <button
                type="button"
                class="vip-form__btn"
                :disabled="submitting || !payOptions.length || (payWay === 'balance' && Number(balance) < Number(buying.price))"
                @click="submitBuy"
              >
                {{ submitting ? '创建订单中…' : '确认开通' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { money } from '~/composables/useApi'

const { loggedIn } = useAuth()

// ==================== 数据 ====================
// loading:套餐列表加载中
const loading = ref(true)
// errMsg:页面级错误文案(接口失败时展示)
const errMsg = ref('')
// info:/addons/vip/api.index/index 返回的全部数据(卡列表/会员状态/余额)
const info = ref<any>(null)
// payWays:后台支付配置(微信/支付宝/余额开关)
const payWays = ref<any>({})

// ==================== 弹窗与支付状态 ====================
// buying:当前选中的套餐卡
const buying = ref<any>(null)
// payWay:选中的支付方式,值必须是后端 PayProvider 认的字符串,不能传数字
const payWay = ref('wechat_pay')
// submitting:创建订单请求进行中,防重复提交
const submitting = ref(false)
// success:开通成功态(支付回调或轮询确认后)
const success = ref(false)
// successEndTime:成功态展示的到期时间(优先取轮询返回,兜底取会员状态)
const successEndTime = ref('')
// errMsg2:弹窗内错误文案(与页面级 errMsg 分开,互不覆盖)
const payErrMsg = ref('')
// qrPayUrl:微信 Native 支付二维码内容(code_url),非空表示处于扫码态
const qrPayUrl = ref('')
// qrCanvas:二维码画布 DOM 引用
const qrCanvas = ref<HTMLCanvasElement | null>(null)
// qrTimeout:二维码轮询超时标记(约 5 分钟未支付)
const qrTimeout = ref(false)
// pollTimer:轮询定时器句柄
const pollTimer = ref<ReturnType<typeof setInterval> | null>(null)
// pollTicks:已轮询次数,超过上限自动停
const pollTicks = ref(0)
// pollingOrderNo:正在轮询的会员订单号
const pollingOrderNo = ref('')
// myOrders:当前用户的会员开通记录(登录后展示)
const myOrders = ref<any[]>([])

// ==================== 派生值 ====================
// cards:后台启用的会员套餐列表
const cards = computed<any[]>(() => info.value?.cardList || [])
// vipActive:是否已有生效中的会员卡
const vipActive = computed(() => {
  // vipInfo 是对象且非空即视为生效中
  const v = info.value?.vipInfo
  return !!v && typeof v === 'object' && Object.keys(v).length > 0
})
// endTime:当前会员到期时间
const endTime = computed(() => info.value?.vipInfo?.end_time || '')
// balance:账户余额(余额支付前校验用)
const balance = computed(() => Number(info.value?.userInfo?.balance || 0))

// bestId:折算日均价最低(最划算)的套餐 id;只有一张卡时不标
const bestId = computed(() => {
  // 至少两张卡才谈「更划算」
  const list = cards.value.filter((c) => Number(c.price) > 0 && Number(c.valid_day) > 0)
  if (list.length < 2) return 0
  // 按 单价/天数 每天花费升序,取最便宜那张的 id
  const sorted = [...list].sort((a, b) => (Number(a.price) / Number(a.valid_day)) - (Number(b.price) / Number(b.valid_day)))
  return sorted[0]?.id || 0
})

// statusText:Hero 身份条文案(游客/普通用户/生效中)
const statusText = computed(() => {
  if (!loggedIn.value) return '登录后即可开通'
  if (vipActive.value) return `会员生效中 · 有效期至 ${endTime.value}`
  return '当前身份:普通用户'
})

// payOptions:从支付配置里筛出开启的支付方式
const payOptions = computed(() => {
  // 依次判断微信/支付宝/余额三个开关
  const list = [
    { key: 'wechat_pay', label: '微信支付', open: Number(payWays.value.wechat_pay) === 1 },
    { key: 'alipay', label: '支付宝', open: Number(payWays.value.alipay) === 1 },
    { key: 'balance', label: '余额支付', open: Number(payWays.value.balance_pay) === 1 }
  ]
  // 只保留后台开启的项
  return list.filter((p) => p.open)
})

// ==================== 加载 ====================
// load:拉取会员基础信息(游客也能调,后端已做游客兜底,只有卡列表可用)
async function load() {
  loading.value = true
  errMsg.value = ''
  try {
    // 请求会员页聚合接口
    const d: any = await apiGet<any>('/addons/vip/api.index/index')
    info.value = d
  } catch (e: any) {
    // 失败时展示原因并保留空数据
    errMsg.value = e?.message || '会员信息加载失败'
    info.value = null
  } finally {
    loading.value = false
  }
}

// loadPayConf:拉取后台支付配置,决定弹窗里显示哪些支付方式
async function loadPayConf() {
  try {
    // 支付配置接口(与下单页共用)
    const d: any = await apiGet<any>('/api/order/getPayConf')
    payWays.value = d?.config || {}
  } catch {
    // 配置取不到就不展示支付方式,弹窗里会提示联系客服
    payWays.value = {}
  }
}

// goPlans:点 Hero 的「选择套餐」时平滑滚动到套餐区
function goPlans() {
  document.querySelector('#plans')?.scrollIntoView({ behavior: 'smooth' })
}

// loadMyOrders:拉取当前用户的会员开通记录;游客返回空列表不报错
async function loadMyOrders() {
  try {
    // 会员开通记录接口(带登录态,服务端按 user_id 过滤)
    const d: any = await apiGet<any>('/addons/vip/api.index/orderList')
    myOrders.value = Array.isArray(d) ? d : (d?.list || [])
  } catch {
    myOrders.value = []
  }
}

// statusTextOf:记录行状态文案(1 待支付 2 已支付 3 支付失败)
function statusTextOf(s: any) {
  const map: Record<number, string> = { 1: '待支付', 2: '已支付', 3: '支付失败' }
  return map[Number(s)] || '-'
}

// couponCount:卡配置的券包张数(按 give_coupon_ids 逗号计数),0 表示不送券
function couponCount(c: any) {
  return String(c?.give_coupon_ids || '').split(',').filter(Boolean).length
}

// 页面挂载:拉会员信息、支付配置与开通记录(未登录也拉,接口已兼容游客)
onMounted(async () => {
  await Promise.all([load(), loadPayConf(), loadMyOrders()])
})

// ==================== 开通流程 ====================
// openBuy:点套餐卡「立即开通」时打开弹窗;未登录先跳登录并带回来路
function openBuy(card: any) {
  if (!loggedIn.value) {
    navigateTo(`/login?redirect=${encodeURIComponent('/vip')}`)
    return
  }
  // 记住所选套餐并重置弹窗状态
  buying.value = card
  success.value = false
  payErrMsg.value = ''
  qrPayUrl.value = ''
  qrTimeout.value = false
  submitting.value = false
  // 默认选中第一个可用支付方式
  if (payOptions.value.length) payWay.value = payOptions.value[0].key
}

// closeBuy:关闭弹窗并清掉扫码轮询等中间状态
function closeBuy() {
  // 创建订单请求进行中不允许关,防止状态错乱
  if (submitting.value) return
  stopPolling()
  buying.value = null
  success.value = false
  qrPayUrl.value = ''
  qrTimeout.value = false
  payErrMsg.value = ''
}

// submitBuy:确认开通,按支付方式分流——支付宝跳收银台、余额直接成功、微信进扫码轮询
async function submitBuy() {
  if (!buying.value) return
  submitting.value = true
  payErrMsg.value = ''
  try {
    // 创建会员订单(与 H5 共用接口)
    const d: any = await apiPost('/addons/vip/api.index/createOrder', {
      card_id: buying.value.id,
      pay_way: payWay.value
    })

    // 支付宝:后端返回收银台地址字符串,整页跳走
    if (typeof d === 'string' && /^https?:\/\//.test(d)) {
      window.location.href = d
      return
    }
    // 余额 / 0 元支付:后端已直接发卡,本地视为成功并刷新会员状态
    if (Array.isArray(d) || !d || (typeof d === 'object' && Object.keys(d).length === 0)) {
      success.value = true
      successEndTime.value = ''
      await load()
      await loadMyOrders()
      if (vipActive.value) successEndTime.value = endTime.value
      return
    }
    // 微信 Native:返回带二维码内容的数组,渲染二维码并轮询支付结果
    const payUrl = d.qr_code || d.code_url || ''
    if (payUrl) {
      qrPayUrl.value = payUrl
      qrTimeout.value = false
      // 等 canvas 挂载后画二维码
      await nextTick()
      await renderQr(payUrl)
      // 微信场景后端附带 order_no,拿它轮询
      if (d.order_no) startPolling(d.order_no)
      return
    }
    // 其它未知响应兜底提示
    payErrMsg.value = '订单已创建,请完成支付后刷新本页'
  } catch (e: any) {
    payErrMsg.value = e?.message || '开通失败,请稍后重试'
  } finally {
    submitting.value = false
  }
}

// renderQr:把微信 code_url 画到弹窗画布上;qrcode 包按需动态加载,避免影响 SSR
async function renderQr(text: string) {
  // 动态引入,只在浏览器端执行
  const QRCode = (await import('qrcode')).default
  if (!qrCanvas.value) return
  // 清掉上一次的画布内容再画
  QRCode.toCanvas(qrCanvas.value, text, { width: 216, margin: 1 })
}

// startPolling:每 2.5 秒查一次订单支付状态,成功即出成功态;约 5 分钟后停止并给手动刷新入口
function startPolling(orderNo: string) {
  // 先清掉可能存在的旧定时器
  stopPolling()
  pollingOrderNo.value = orderNo
  pollTicks.value = 0
  pollTimer.value = setInterval(async () => {
    pollTicks.value++
    // 超过 120 次(约 5 分钟)自动停止,展示手动刷新按钮
    if (pollTicks.value > 120) {
      qrTimeout.value = true
      stopPolling()
      return
    }
    try {
      // 查订单状态;接口带登录态,只会查到自己订单
      const d: any = await apiGet<any>('/addons/vip/api.index/checkOrderStatus', { order_no: pollingOrderNo.value })
      // status=2 已支付:停轮询,展示成功态并刷新页面数据
      if (d?.status === 2) {
        stopPolling()
        success.value = true
        successEndTime.value = d.end_time || ''
        await load()
        await loadMyOrders()
      }
    } catch {
      // 单次轮询失败(网络抖动)忽略,下一轮再试
    }
  }, 2500)
}

// recheck:超时后用户点「刷新结果」时立即查一次
async function recheck() {
  try {
    // 手动查一次最新状态
    const d: any = await apiGet<any>('/addons/vip/api.index/checkOrderStatus', { order_no: pollingOrderNo.value })
    if (d?.status === 2) {
      // 已支付:出成功态
      success.value = true
      successEndTime.value = d.end_time || ''
      await load()
    } else {
      // 未支付:继续挂轮询再等一会
      qrTimeout.value = false
      startPolling(pollingOrderNo.value)
    }
  } catch (e: any) {
    payErrMsg.value = e?.message || '查询失败,请稍后再试'
  }
}

// stopPolling:清掉轮询定时器
function stopPolling() {
  if (pollTimer.value) {
    clearInterval(pollTimer.value)
    pollTimer.value = null
  }
}

// 组件卸载时兜底清定时器,防止离开页面后仍在请求
onBeforeUnmount(stopPolling)

useHead(() => ({ title: '会员中心 - 电子元器件之家' }))
</script>

<style scoped>
/* ==================== 页面容器与面包屑 ==================== */
.vip-page {
  padding-bottom: 56px;
  background: var(--c-bg);
}
.vip-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.vip-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.vip-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.vip-bar__in a:hover {
  color: var(--c-accent);
}
.vip-bar__sep {
  color: var(--c-line);
}
.vip-bar__cur {
  color: var(--c-muted);
}

/* ==================== Hero:图片大横幅 ==================== */
.vip-hero {
  position: relative;
  height: 430px;
  display: flex;
  align-items: center;
  background: #0b1f33;
  overflow: hidden;
}
/* 背景图铺满裁剪 */
.vip-hero__img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}
/* 深色渐变遮罩:左重右轻,保文字可读又露图片质感 */
.vip-hero__mask {
  position: absolute;
  inset: 0;
  background: linear-gradient(92deg, rgba(6, 19, 36, 0.94) 0%, rgba(6, 19, 36, 0.78) 42%, rgba(6, 19, 36, 0.3) 100%);
}
.vip-hero__in {
  position: relative;
  z-index: 2;
}
/* 金色徽标 */
.vip-hero__badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 14px;
  border-radius: 999px;
  background: linear-gradient(135deg, #ffd97a 0%, #f2b04c 100%);
  color: #4a3208;
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 1px;
  box-shadow: 0 4px 14px rgba(242, 176, 76, 0.35);
}
.vip-hero__badge svg {
  width: 15px;
  height: 15px;
}
.vip-hero__badge i {
  font-style: normal;
}
.vip-hero__ttl {
  margin: 18px 0 8px;
  color: #fff;
  font-size: var(--fs-2xl);
  font-weight: 800;
  letter-spacing: 1px;
}
.vip-hero__sub {
  margin: 0 0 16px;
  color: rgba(255, 255, 255, 0.82);
  font-size: var(--fs-sm);
}
/* 身份状态条 */
.vip-hero__chip {
  /* 块级化独占一行,避免与「选择套餐」按钮挤在同一行 */
  display: flex;
  width: fit-content;
  align-items: center;
  gap: 8px;
  padding: 7px 14px;
  border-radius: var(--r-sm);
  background: rgba(255, 255, 255, 0.13);
  border: 1px solid rgba(255, 255, 255, 0.28);
  color: rgba(255, 255, 255, 0.92);
  font-size: var(--fs-xs);
  backdrop-filter: blur(4px);
}
.vip-hero__chip.is-on {
  border-color: rgba(74, 222, 128, 0.55);
  background: rgba(15, 138, 77, 0.32);
  color: #baf7d0;
}
.vip-hero__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #9fb2c8;
}
.vip-hero__chip.is-on .vip-hero__dot {
  background: #4ade80;
  box-shadow: 0 0 8px rgba(74, 222, 128, 0.8);
}
/* Hero CTA:金色大按钮;flex 块级让它单独一行,与身份条拉开间距 */
.vip-hero__cta {
  display: flex;
  width: fit-content;
  align-items: center;
  gap: 8px;
  margin-top: 22px;
  height: 48px;
  padding: 0 34px;
  border: 0;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, #ffd97a 0%, #f2b04c 100%);
  color: #4a3208;
  font-size: var(--fs-sm);
  font-weight: 800;
  cursor: pointer;
  transition: var(--ease);
  box-shadow: 0 8px 22px rgba(242, 176, 76, 0.4);
}
.vip-hero__cta:hover {
  filter: brightness(1.06);
  transform: translateY(-2px);
}
.vip-hero__cta svg {
  width: 17px;
  height: 17px;
}

/* ==================== 套餐区:卡片上浮压住 Hero 底边 ==================== */
.vip-plans {
  position: relative;
  z-index: 3;
  margin-top: -72px;
  padding-bottom: 8px;
}
.vip-plans__hd {
  display: flex;
  align-items: baseline;
  gap: 14px;
  margin: 0 0 18px;
}
.vip-plans__ttl {
  margin: 0;
  /* 套餐区标题压在 Hero 深色图上,用白字保证可读 */
  color: #fff;
  font-size: var(--fs-lg);
  font-weight: 700;
}
.vip-plans__hint {
  color: rgba(255, 255, 255, 0.78);
  font-size: var(--fs-xs);
}
.vip-plans__grid {
  display: grid;
  /* 自适应列数:2 张卡时两列,3 张(季/半年/年)时三列,窄屏由下方媒体查询收成单列 */
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 20px;
  max-width: 980px;
}
/* 套餐卡 */
.plan-card {
  position: relative;
  display: flex;
  flex-direction: column;
  padding: 26px 26px 24px;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  box-shadow: var(--sh-soft);
  transition: var(--ease);
}
.plan-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--sh-soft-hover);
}
/* 推荐卡:金色描边加光晕 */
.plan-card.is-best {
  border: 1.5px solid #eeb64f;
  box-shadow: 0 14px 38px rgba(238, 182, 79, 0.2);
}
.plan-card__flag {
  position: absolute;
  top: -13px;
  right: 22px;
  padding: 4px 14px;
  border-radius: 999px;
  background: linear-gradient(135deg, #ffd97a 0%, #f2b04c 100%);
  color: #4a3208;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 1px;
  box-shadow: 0 4px 12px rgba(242, 176, 76, 0.4);
}
.plan-card__name {
  margin: 0 0 14px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.plan-card__price {
  display: flex;
  align-items: baseline;
  gap: 6px;
}
.plan-card__cur {
  color: var(--c-price);
  font-weight: 800;
}
.plan-card__cur i {
  font-style: normal;
  font-size: var(--fs-md);
}
.plan-card__cur b {
  font-size: 44px;
  line-height: 1;
  letter-spacing: -1px;
}
.plan-card__period {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.plan-card__perday {
  margin: 8px 0 0;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.plan-card__meta {
  margin: 16px 0 20px;
  padding: 14px 0 0;
  border-top: 1px dashed var(--c-line);
  list-style: none;
}
.plan-card__meta li {
  position: relative;
  padding: 4px 0 4px 24px;
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
}
/* 每行前面的小对勾 */
.plan-card__meta li::before {
  content: '';
  position: absolute;
  left: 2px;
  top: 9px;
  width: 12px;
  height: 12px;
  background: var(--c-accent);
  opacity: 0.85;
  clip-path: polygon(0 45%, 35% 80%, 100% 0, 100% 22%, 35% 100%, 0 68%);
}
.plan-card__btn {
  height: 46px;
  border: 0;
  border-radius: var(--r-sm);
  background: var(--c-accent);
  color: #fff;
  font-size: var(--fs-sm);
  font-weight: 700;
  cursor: pointer;
  transition: var(--ease);
  margin-top: auto;
}
.plan-card__btn:hover {
  filter: brightness(1.08);
}
/* 推荐卡按钮用品牌橙红渐变,和金色角标呼应 */
.plan-card__btn.is-best {
  background: linear-gradient(135deg, #ff7a45, var(--c-hot));
  box-shadow: 0 8px 20px rgba(217, 45, 32, 0.24);
}
.plan-card__btn:active {
  transform: translateY(1px);
}

/* 规则说明一行 */
.vip-note {
  max-width: 980px;
  margin: 16px 0 0;
  color: var(--c-muted);
  font-size: 12.5px;
  line-height: 1.7;
}

/* 已开通状态面板 */
.vip-panel {
  max-width: 980px;
  padding: 34px 30px;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  box-shadow: var(--sh-soft);
  text-align: center;
}

/* ==================== 我的会员记录 ==================== */
.vip-orders {
  margin-top: 26px;
}
.vip-orders__hd {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin-bottom: 14px;
}
.vip-orders__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.vip-orders__cnt {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.vip-orders__list {
  max-width: 980px;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  overflow: hidden;
}
/* 记录行:名称 / 金额时长 / 时间 / 状态 */
.vip-order-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 18px;
  border-bottom: 1px solid var(--c-line);
}
.vip-order-row:last-child {
  border-bottom: 0;
}
.vip-order-row__name {
  flex: 1 1 auto;
  min-width: 0;
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.vip-order-row__meta {
  flex: 0 0 auto;
  color: var(--c-price);
  font-size: var(--fs-xs);
  font-weight: 600;
}
.vip-order-row__time {
  flex: 0 0 auto;
  color: var(--c-muted);
  font-size: 12.5px;
}
.vip-order-row__status {
  flex: 0 0 auto;
  padding: 3px 10px;
  border-radius: 999px;
  background: var(--c-warn-soft);
  color: var(--c-warn);
  font-size: 12px;
}
.vip-order-row__status.is-paid {
  background: var(--c-green-soft);
  color: var(--c-green);
}
.vip-orders__empty {
  max-width: 980px;
  margin: 0;
  padding: 22px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
  text-align: center;
  background: var(--c-card);
  border: 1px dashed var(--c-line);
  border-radius: var(--r-lg);
}
.vip-panel__ttl {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-lg);
  font-weight: 700;
}
.vip-panel__sub {
  margin: 0;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}

/* 加载/空态与错误条 */
.vip-state {
  max-width: 980px;
  padding: 30px 0;
  color: var(--c-label);
  font-size: var(--fs-sm);
  text-align: center;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
}
.vip-err {
  max-width: 980px;
  margin: 0 0 14px;
  padding: 8px 12px;
  border-radius: var(--r-xs);
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: var(--fs-xs);
}

/* ==================== 开通弹窗 ==================== */
.vip-modal {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(11, 31, 51, 0.45);
}
.vip-modal__box {
  width: min(540px, 100%);
  max-height: 86vh;
  display: flex;
  flex-direction: column;
  background: var(--c-card);
  border-radius: var(--r-lg);
  box-shadow: 0 24px 60px rgba(11, 31, 51, 0.28);
  overflow: hidden;
}
.vip-modal__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--c-line);
}
.vip-modal__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.vip-modal__x {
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
.vip-modal__x:hover {
  background: var(--c-line-2);
}

/* 表单态 */
.vip-form {
  padding: 18px 20px 20px;
}
.vip-sum {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-radius: var(--r-sm);
  background: var(--c-price-soft);
}
.vip-sum__body {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}
.vip-sum__name {
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.vip-sum__meta {
  color: var(--c-label);
  font-size: 12px;
}
.vip-sum__total {
  color: var(--c-price);
  font-size: var(--fs-lg);
  font-weight: 800;
}
.vip-block {
  margin-top: 16px;
}
.vip-block__hd {
  margin-bottom: 8px;
}
.vip-block__ttl {
  color: var(--c-ink);
  font-size: var(--fs-xs);
  font-weight: 600;
}
.vip-block__none {
  margin: 0;
  padding: 10px 12px;
  border-radius: var(--r-xs);
  background: var(--c-warn-soft);
  color: var(--c-warn);
  font-size: 12px;
}
.vip-pay {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.vip-pay__item {
  padding: 9px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  cursor: pointer;
  transition: var(--ease);
}
.vip-pay__item.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.vip-form__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid var(--c-line);
}
.vip-form__pay {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.vip-form__pay b {
  color: var(--c-price);
  font-size: var(--fs-lg);
}
.vip-form__btn {
  height: 44px;
  padding: 0 30px;
  border: 0;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, #ff7a45, var(--c-hot));
  color: #fff;
  font-size: var(--fs-sm);
  font-weight: 700;
  cursor: pointer;
  transition: var(--ease);
}
.vip-form__btn:hover {
  filter: brightness(1.05);
}
.vip-form__btn:disabled {
  background: var(--c-line);
  color: var(--c-label);
  cursor: not-allowed;
}

/* 微信扫码态 */
.vip-qr {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 26px 20px 30px;
}
.vip-qr__box {
  padding: 10px;
  background: #fff;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
}
.vip-qr__box canvas {
  display: block;
}
.vip-qr__ttl {
  margin: 16px 0 6px;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.vip-qr__sub {
  margin: 0;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.vip-qr__again {
  margin: 14px 0 0;
}
.vip-qr__refresh {
  height: 36px;
  padding: 0 18px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-accent);
  font-size: var(--fs-xs);
  cursor: pointer;
}
.vip-qr__refresh:hover {
  background: var(--c-accent-soft);
}

/* 成功态 */
.vip-done {
  padding: 36px 24px 30px;
  text-align: center;
}
.vip-done__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background: var(--c-green-soft);
  color: var(--c-green);
}
.vip-done__ico svg {
  width: 30px;
  height: 30px;
}
.vip-done__ok {
  margin: 14px 0 6px;
  color: var(--c-green);
  font-size: var(--fs-md);
  font-weight: 700;
}
.vip-done__sub {
  margin: 0 0 20px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.vip-done__btn {
  height: 44px;
  padding: 0 40px;
  border: 0;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, #ff7a45, var(--c-hot));
  color: #fff;
  font-size: var(--fs-sm);
  font-weight: 700;
  cursor: pointer;
}

/* ==================== 响应式 ==================== */
@media (max-width: 900px) {
  .vip-plans__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (max-width: 760px) {
  .vip-hero {
    height: 360px;
  }
  .vip-hero__ttl {
    font-size: var(--fs-xl);
  }
  .vip-plans {
    margin-top: -56px;
  }
  .vip-plans__hd {
    flex-wrap: wrap;
    gap: 6px;
  }
}
@media (max-width: 480px) {
  .vip-modal {
    padding: 0;
    align-items: flex-end;
  }
  .vip-modal__box {
    max-height: 92vh;
    border-radius: var(--r-lg) var(--r-lg) 0 0;
  }
}
</style>
