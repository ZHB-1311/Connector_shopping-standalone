<template>
  <!-- 主容器：无数据时不渲染，避免闪烁 -->
  <!-- content_detail 是用户中心内容列宽度规则(970px)，加上它主列才不会被 flex 收缩成竖条 -->
  <div v-if="order" class="odt content_detail">
    <!-- ==================== 状态头卡 ==================== -->
    <section class="odt-head" :class="`is-${tone}`">
      <div class="odt-head__main">
        <div class="odt-head__row">
          <h1 class="odt-head__ttl">{{ order.title || '订单详情' }}</h1>
          <span v-if="isSeckill" class="odt-tag odt-tag--hot">秒杀订单</span>
          <span v-if="isCard" class="odt-tag">卡密订单</span>
        </div>
        <p class="odt-head__meta">
          <span>订单号 <b class="num">{{ order.order_no }}</b></span>
          <span>下单时间 <b class="num">{{ order.create_time || '—' }}</b></span>
          <span v-if="order.seller_info?.name">供应商 <b>{{ order.seller_info.name }}</b></span>
        </p>
      </div>
      <div class="odt-head__side">
        <span class="odt-status">{{ statusLabel }}</span>
        <span v-if="statusHint" class="odt-status__hint">{{ statusHint }}</span>
      </div>
    </section>

    <!-- ==================== 主体两栏：左（进度/商品）+ 右（收货/订单/金额） ==================== -->
    <div class="odt-grid">
      <div class="odt-main">

    <!-- ==================== 进度条 ==================== -->
    <section class="odt-card">
      <header class="odt-card__hd">
        <h2 class="odt-card__ttl">订单进度</h2>
      </header>

      <!-- 正常流转：五步进度 -->
      <ol v-if="!isClosed" class="odt-steps">
        <li v-for="(s, i) in steps" :key="s.label" class="odt-step" :class="{ 'is-done': s.done, 'is-cur': s.cur }">
          <span class="odt-step__dot">
            <svg v-if="s.done" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 13 4.5 4.5L19 8" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          <span class="odt-step__label">{{ s.label }}</span>
          <time class="odt-step__time num">{{ s.time || '—' }}</time>
          <span v-if="i < steps.length - 1" class="odt-step__line" aria-hidden="true"></span>
        </li>
      </ol>

      <!-- 已取消 / 已关闭 / 库存不足：改成一条说明 -->
      <p v-else class="odt-closed">
        <span class="odt-closed__ico">!</span>
        {{ statusLabel }}<template v-if="order.cancel_time">，时间 {{ order.cancel_time }}</template>
      </p>

      <!-- 物流 -->
      <div class="odt-express">
        <span class="odt-express__k">物流</span>
        <template v-if="order.delivery_no">
          <b>{{ order.delivery_name || '快递' }}</b>
          <span class="odt-express__no num">{{ order.delivery_no }}</span>
          <button type="button" class="odt-link" @click="showExpress">查看物流轨迹</button>
        </template>
        <span v-else class="odt-muted">暂无发货信息</span>
      </div>
    </section>

    <!-- ==================== 商品清单 ==================== -->
    <section class="odt-card">
      <header class="odt-card__hd">
        <h2 class="odt-card__ttl">商品清单</h2>
        <span class="odt-card__cnt">{{ items.length }} 种 / 共 {{ totalNum }} 件</span>
      </header>

      <ul v-if="items.length" class="odt-goods">
        <li v-for="g in items" :key="g.id" class="odt-goods__item">
          <NuxtLink class="odt-goods__pic" :to="`/goods/${g.goods_id}`" target="_blank">
            <img v-if="imgOf(g)" :src="imgOf(g)" :alt="g.goods_name" loading="lazy" />
            <span v-else class="odt-goods__ph">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
            </span>
          </NuxtLink>

          <div class="odt-goods__main">
            <NuxtLink class="odt-goods__name" :to="`/goods/${g.goods_id}`" target="_blank" :title="g.goods_name">
              {{ g.goods_name }}
            </NuxtLink>
            <div class="odt-goods__meta">
              <span v-if="g.rule" class="sku">{{ String(g.rule).replace('※', ' ') }}</span>
              <span v-if="g.apply_refund_num" class="odt-tag odt-tag--info">{{ g.apply_refund_num }} 件退款中</span>
              <span v-if="Number(g.refunded_num) > 0" class="odt-tag">{{ g.refunded_num }} 件已退</span>
            </div>
          </div>

          <div class="odt-goods__col">
            <span class="odt-goods__k">单价</span>
            <span class="odt-goods__v num">¥{{ money(g.price) }}</span>
          </div>
          <div class="odt-goods__col">
            <span class="odt-goods__k">数量</span>
            <span class="odt-goods__v num">× {{ g.cart_num || 1 }}</span>
          </div>
          <div class="odt-goods__col is-sum">
            <span class="odt-goods__k">小计</span>
            <span class="odt-goods__v num">¥{{ money(Number(g.price) * Number(g.cart_num || 1)) }}</span>
          </div>
        </li>
      </ul>
      <p v-else class="odt-empty">该订单暂无商品明细</p>
    </section>
      </div>

      <aside class="odt-side">
    <!-- ==================== 收货信息 / 订单信息 ==================== -->
      <div class="odt-card">
        <header class="odt-card__hd">
          <h2 class="odt-card__ttl">收货信息</h2>
        </header>
        <dl class="odt-info">
          <div class="odt-info__row">
            <dt>收货人</dt>
            <dd>{{ addr.user_name || '—' }}</dd>
          </div>
          <div class="odt-info__row">
            <dt>联系电话</dt>
            <dd class="num">{{ addr.phone || '—' }}</dd>
          </div>
          <div class="odt-info__row">
            <dt>收货地址</dt>
            <dd>{{ addrText }}</dd>
          </div>
          <div v-if="addr.post_code && addr.post_code !== '0'" class="odt-info__row">
            <dt>邮编</dt>
            <dd class="num">{{ addr.post_code }}</dd>
          </div>
        </dl>
      </div>

      <div class="odt-card">
        <header class="odt-card__hd">
          <h2 class="odt-card__ttl">订单信息</h2>
        </header>
        <dl class="odt-info">
          <div class="odt-info__row">
            <dt>支付方式</dt>
            <dd>{{ order.pay_txt || '—' }}</dd>
          </div>
          <div class="odt-info__row">
            <dt>支付时间</dt>
            <dd class="num">{{ order.pay_time || '未支付' }}</dd>
          </div>
          <div v-if="order.delivery_time" class="odt-info__row">
            <dt>发货时间</dt>
            <dd class="num">{{ order.delivery_time }}</dd>
          </div>
          <div v-if="order.received_time" class="odt-info__row">
            <dt>收货时间</dt>
            <dd class="num">{{ order.received_time }}</dd>
          </div>
          <div v-if="order.remark" class="odt-info__row">
            <dt>订单备注</dt>
            <dd>{{ order.remark }}</dd>
          </div>
        </dl>
      </div>

      <!-- ==================== 金额 ==================== -->
      <section class="odt-card odt-amount">
        <dl class="odt-amount__list">
          <div class="odt-amount__row">
            <dt>商品总价</dt>
            <dd class="num">¥{{ money(order.order_price) }}</dd>
          </div>
          <div v-if="Number(order.pay_postage) > 0" class="odt-amount__row">
            <dt>运费</dt>
            <dd class="num">¥{{ money(order.pay_postage) }}</dd>
          </div>
          <div v-if="discountTotal > 0" class="odt-amount__row">
            <dt>优惠合计</dt>
            <dd class="num is-cut">-¥{{ money(discountTotal) }}</dd>
          </div>
          <div class="odt-amount__row is-pay">
            <dt>实付金额</dt>
            <dd class="num">¥{{ money(order.pay_price) }}</dd>
          </div>
        </dl>
      </section>
      </aside>
    </div>

    <!-- ==================== 退款记录 ==================== -->
    <section v-if="refunds.length" class="odt-card">
      <header class="odt-card__hd">
        <h2 class="odt-card__ttl">退款记录</h2>
        <span class="odt-card__cnt">{{ refunds.length }} 条</span>
      </header>
      <ul class="odt-refunds">
        <li v-for="r in refunds" :key="r.id" class="odt-refunds__item">
          <span class="odt-refunds__time num">{{ r.create_time }}</span>
          <span class="odt-tag" :class="refundTone(r.status)">{{ refundText(r.status) }}</span>
          <NuxtLink class="odt-link" :to="`/user/refund/${r.id}`">查看详情</NuxtLink>
        </li>
      </ul>
    </section>

    <!-- ==================== 底部操作 ==================== -->
    <footer class="odt-acts">
      <NuxtLink class="odt-btn" to="/user/order">返回订单列表</NuxtLink>

      <!-- 待支付 -->
      <template v-if="canCancel">
        <button type="button" class="odt-btn" :disabled="busy" @click="cancelOrder">取消订单</button>
      </template>
      <template v-if="canPay">
        <button v-if="payEnabled" type="button" class="odt-btn is-primary" :disabled="busy" @click="goPay">
          去支付 ¥{{ money(order.pay_price) }}
        </button>
        <span v-else class="odt-acts__tip">站点暂未开启在线支付，请联系客服付款</span>
      </template>

      <!-- 待收货 / 部分发货 -->
      <template v-if="canReceive">
        <button type="button" class="odt-btn is-primary" :disabled="busy" @click="confirmReceive">确认收货</button>
      </template>

      <!-- 交易完成 -->
      <template v-if="st === 6">
        <NuxtLink v-if="waitAppraise" class="odt-btn is-primary" :to="`/user/appraise?order_id=${order.id}&order_detail_id=${items[0]?.id || 0}`">评价订单</NuxtLink>
        <span v-else class="odt-acts__tip">已评价，感谢反馈</span>
      </template>
    </footer>
  </div>

  <!-- 订单不存在 -->
  <div v-else class="odt-empty-page">
    <p>订单不存在或无权查看</p>
    <NuxtLink class="odt-btn" to="/user/order">返回订单列表</NuxtLink>
  </div>
  <!-- 微信扫码支付弹窗：支付成功后刷新订单详情 -->
  <QrPayModal
    v-model:open="qrOpen"
    :qr-url="qrUrl"
    :amount="qrAmount"
    :order-id="id"
    @paid="onQrPaid"
    @close="onQrClose"
  />
</template>

<script setup lang="ts">
// ==================== 数据 ====================

// usePageCss：加载用户中心公共样式（左侧菜单等由父级 layout 提供）
usePageCss('user')

// route：当前路由，用来取订单 id
const route = useRoute()

// id：订单 id，路由参数是字符串，统一转数字
const id = computed(() => Number(route.params.id))

// data：SSR 阶段就取订单详情，首屏直接可读
const { data, refresh } = await useAsyncData(`order-detail-${id.value}`, async () => {
  // 接口失败就返回空对象，页面走「订单不存在」分支，而不是整页报错
  try {
    return await apiGet<any>('/api/userOrder/detail', { id: id.value })
  } catch {
    return {}
  }
})

// order：订单主体（含 status/pay_*/时间/address/detail 等）
const order = computed<any>(() => data.value?.order || null)

// items：商品明细。注意接口的 data.goodsInfo 是「商品类型行」而不是明细，明细在 order.detail
const items = computed<any[]>(() => (order.value?.detail as any[]) || [])

// refunds：该订单的退款申请记录
const refunds = computed<any[]>(() => data.value?.rlist || [])

// addr：收货地址（模型已把 address 列解码成数组，读不到时给空对象）
const addr = computed<any>(() => order.value?.address || {})

// addrText：把省/市/区/详细地址拼成一行；任一缺失都跳过，避免出现 "undefined"
const addrText = computed(() => {
  // 依次取四个片段，过滤掉空值
  const parts = [addr.value.province, addr.value.city, addr.value.county, addr.value.detail].filter(Boolean)
  // 没有再兜底成占位符
  return parts.length ? parts.join(' ') : '—'
})

// totalNum：总件数，优先用订单上的 total_num，没有就按明细累加
const totalNum = computed(() => {
  // 订单自带件数就用它
  if (Number(order.value?.total_num) > 0) return Number(order.value.total_num)
  // 否则按每行的 cart_num 累加
  return items.value.reduce((sum, g) => sum + Number(g.cart_num || 0), 0)
})

// discountTotal：优惠合计（店铺券 + 平台券 + 会员折扣 + 积分抵扣），用于金额区展示
const discountTotal = computed(() => {
  // 四个字段都可能为 null，统一走 Number
  const a = Number(order.value?.coupon_amount || 0)
  const b = Number(order.value?.platform_coupon_amount || 0)
  const c = Number(order.value?.vip_discount || 0)
  const d = Number(order.value?.integral_discount || 0)
  // 保留两位，避免浮点误差显示成 0.30000000000000004
  return Number((a + b + c + d).toFixed(2))
})

// ==================== 状态 ====================

// STATUS_TEXT：库里 sp_order.status 的真实含义（config/order.php 的 order_status）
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

// st：当前订单状态码（数字），下面所有判断都以它为准
const st = computed(() => Number(order.value?.status || 0))

// statusLabel：优先用后端给的 status_txt（已做退款态覆盖），没有再本地查表
const statusLabel = computed(() => order.value?.status_txt || STATUS_TEXT[st.value] || '未知')

// tone：状态配色，决定头卡底色（warn 待支付 / info 待发货收货 / ok 完成 / mute 关闭）
const tone = computed(() => {
  // 待支付用警示色，催付款
  if (st.value === 2) return 'warn'
  // 待发货、待收货、部分发货用信息色
  if (st.value === 3 || st.value === 4 || st.value === 5) return 'info'
  // 交易完成用成功色
  if (st.value === 6) return 'ok'
  // 其余（取消/关闭/库存不足）用中性色
  return 'mute'
})

// statusHint：头卡下的一句补充说明，帮用户知道下一步该做什么
const statusHint = computed(() => {
  // 待支付
  if (st.value === 2) return '请尽快完成付款，超时订单会自动关闭'
  // 待发货
  if (st.value === 3) return '商家正在备货，发货后可查看物流'
  // 待收货 / 部分发货
  if (st.value === 4 || st.value === 5) return '收到货后请及时确认收货'
  // 交易完成
  if (st.value === 6) return '交易已完成，可申请售后或评价'
  // 取消 / 关闭 / 库存不足
  if (isClosed.value) return '该订单已结束'
  // 其他情况不显示
  return ''
})

// isClosed：订单是否处于「已结束」状态（取消/关闭/库存不足），这类不画正常进度条
const isClosed = computed(() => [7, 8, 9].includes(st.value))

// isSeckill：是否秒杀订单（sp_order.type=3），用于头部标签
const isSeckill = computed(() => Number(order.value?.type) === 3)

// isCard：是否卡密订单（type=... 后台配置的卡密类型），此处仅做弱提示
const isCard = computed(() => Number(data.value?.goodsInfo?.type) === 3)

// canPay：可去支付（待支付状态）
const canPay = computed(() => st.value === 2)

// canCancel：可取消订单（待确认 / 待支付）
const canCancel = computed(() => st.value === 1 || st.value === 2)

// canReceive：可确认收货（待收货 / 部分发货）
const canReceive = computed(() => st.value === 4 || st.value === 5)

// waitAppraise：待评价（交易完成且 user_comments 仍为 1）
const waitAppraise = computed(() => st.value === 6 && Number(order.value?.user_comments) === 1)

// steps：进度条数据；done 表示已完成，cur 表示当前所处这一步
const steps = computed(() => {
  // 把订单上的各个时间点整理成五步
  const list = [
    // 下单一定发生，所以第一步恒为已完成
    { label: '提交订单', time: order.value?.create_time, done: true },
    // 付款：有 pay_time 即完成
    { label: '完成付款', time: order.value?.pay_time, done: !!order.value?.pay_time },
    // 发货：有 delivery_time 即完成
    { label: '商家发货', time: order.value?.delivery_time, done: !!order.value?.delivery_time },
    // 收货：有 received_time 即完成
    { label: '确认收货', time: order.value?.received_time, done: !!order.value?.received_time },
    // 评价：库里没有评价时间列，只能用 user_comments=2 判断已完成
    { label: '完成评价', time: '', done: Number(order.value?.user_comments) === 2 }
  ]
  // 找出「第一个未完成」的步骤下标，标成当前步（全部完成时不下标）
  const curIndex = list.findIndex((s) => !s.done)
  // 给每一步补上 cur 标记
  return list.map((s, i) => ({ ...s, cur: i === curIndex }))
})

// ==================== 图片 / 文案工具 ====================

// imgOf：商品图，logo 可能为空，回退到 slider_image / image
function imgOf(g: any): string {
  // firstImage 会把 JSON 串、数组、单串统一成第一张图
  return firstImage(g?.logo || g?.slider_image || g?.image)
}

// refundText：退款状态文案
function refundText(s: any): string {
  // 与 config('order.refund_status') 对齐
  return { 1: '待审批', 2: '已退款', 3: '已拒绝', 4: '已取消' }[Number(s)] || '未知'
}

// refundTone：退款状态对应的标签配色
function refundTone(s: any): string {
  // 已退款用绿色
  if (Number(s) === 2) return 'odt-tag--ok'
  // 已拒绝用红色
  if (Number(s) === 3) return 'odt-tag--hot'
  // 待审批用蓝色
  if (Number(s) === 1) return 'odt-tag--info'
  // 其余中性
  return ''
}

// ==================== 支付方式可用性 ====================

// payWays：支付方式开关（wechat_pay / alipay / balance_pay → '1' 开、'2' 关）
const payWays = ref<Record<string, any>>({})

// payEnabled：站内是否至少开启了一种在线支付；没开时「去支付」不给出假按钮
const payEnabled = computed(() =>
  // 三个键任意一个等于 1 即视为可用
  ['wechat_pay', 'alipay', 'balance_pay'].some((k) => Number(payWays.value[k]) === 1)
)

// loadPayConf：待支付订单才需要知道支付是否开启
async function loadPayConf() {
  // 非待支付状态就不用请求了，省一次接口
  if (!canPay.value) return
  try {
    // 复用结算页的支付配置接口
    const d: any = await apiGet<any>('/api/order/getPayConf')
    // 取开关映射，失败时保持空对象（等于「全关闭」）
    payWays.value = d?.config || {}
  } catch {
    // 接口异常按「未开启」处理
    payWays.value = {}
  }
}

// busy：操作进行中，禁用所有按钮，避免重复提交
const busy = ref(false)

// 扫码支付弹窗状态：发起微信支付后展示二维码并轮询订单状态
// qrOpen：弹窗开关
const qrOpen = ref(false)
// qrUrl：微信 Native 支付二维码链接
const qrUrl = ref('')
// qrAmount：弹窗展示的应付金额
const qrAmount = ref<string | number>('')

// onQrPaid：弹窗检测支付成功后关闭弹窗并刷新详情
async function onQrPaid() {
  // 关闭弹窗
  qrOpen.value = false
  // 提示成功
  alert('支付成功')
  // 刷新订单详情
  await refresh()
}

// onQrClose：用户关闭弹窗后刷新一次详情（可能已支付但未检测到）
async function onQrClose() {
  // 关闭弹窗
  qrOpen.value = false
  // 刷新详情
  await refresh()
}

// ==================== 操作 ====================

// cancelOrder：取消订单（待支付可用），成功后刷新页面数据
async function cancelOrder() {
  // 二次确认，取消不可逆
  if (!confirm('确认取消该订单？')) return
  // 进入忙碌态
  busy.value = true
  try {
    // 调取消接口
    await apiGet('/api/userOrder/cancel', { id: id.value })
    // 重新拉一次详情，状态与按钮随刷新变化
    await refresh()
  } catch (e: any) {
    // 业务错误直接展示后端文案
    alert(e?.message || '取消失败')
  } finally {
    // 无论成败都解除忙碌态
    busy.value = false
  }
}

// goPay：发起支付。后端要的是字符串支付方式键（wechat_pay/alipay/balance），不是数字
async function goPay() {
  // 未开启在线支付时只提示，不发请求（否则后端会拿空配置去调支付渠道）
  if (!payEnabled.value) {
    alert('当前站点未开启在线支付，请联系客服完成付款')
    return
  }
  // 进入忙碌态
  busy.value = true
  try {
    // 选第一个可用的支付方式（后续可扩展成让用户选）
    const way = ['wechat_pay', 'alipay', 'balance_pay'].find((k) => Number(payWays.value[k]) === 1) || 'wechat_pay'
    // balance_pay 在后端的键名是 balance
    const payWay = way === 'balance_pay' ? 'balance' : way
    // 发起支付，后端返回收银台地址或扫码参数
    const d: any = await apiPost('/api/userOrder/goPay', { order_id: id.value, pay_way: payWay })
    // 形如 http(s) 的字符串就是可直接跳转的收银台
    if (typeof d === 'string' && /^https?:\/\//.test(d)) {
      window.location.href = d
      return
    }
    // 微信扫码支付：取出二维码链接弹窗展示
    const qr = String(d?.qr_code || d?.code_url || d?.qrCode || '')
    // 有二维码就打开弹窗并轮询支付结果
    if (qr) {
      // 二维码内容
      qrUrl.value = qr
      // 应付金额，优先用后端返回的 pay_price
      qrAmount.value = d?.pay_price ?? order.value?.pay_price ?? ''
      // 打开弹窗
      qrOpen.value = true
      return
    }
    // 其它情况（公众号等）提示用户去支付页完成
    alert('支付参数已生成，请按提示完成支付')
    // 刷新一下，状态可能已变
    await refresh()
  } catch (e: any) {
    // 支付渠道报错时展示原因
    alert(e?.message || '发起支付失败')
  } finally {
    // 解除忙碌态
    busy.value = false
  }
}

// confirmReceive：确认收货（待收货/部分发货可用）
async function confirmReceive() {
  // 收货后订单即完成，先确认
  if (!confirm('确认已收到货物？确认后订单将完成')) return
  // 进入忙碌态
  busy.value = true
  try {
    // 调确认收货接口
    await apiGet('/api/userOrder/received', { id: id.value })
    // 刷新详情
    await refresh()
  } catch (e: any) {
    // 展示后端文案
    alert(e?.message || '操作失败')
  } finally {
    // 解除忙碌态
    busy.value = false
  }
}

// showExpress：弹窗展示物流轨迹（没有独立页面，先用 alert 呈现）
async function showExpress() {
  try {
    // 取物流信息
    const d: any = await apiGet('/api/userOrder/express', { id: id.value })
    // 轨迹数组拼成多行文本
    const lines = (d?.detail || []).map((x: any) => `${x.time || ''} ${x.context || x.status || ''}`.trim()).join('\n')
    // 拼出完整提示
    alert(`物流公司：${d?.express_name || order.value?.delivery_name || '-'}\n运单号：${d?.delivery_no || order.value?.delivery_no || '-'}\n\n${lines || '暂无物流轨迹'}`)
  } catch (e: any) {
    // 接口失败给提示
    alert(e?.message || '获取物流失败')
  }
}

// ==================== 初始化 ====================

// 支付配置只在客户端请求（SSR 时没有登录 cookie 的兼容处理交给 useApi）
await loadPayConf()

// useHead：标题带订单号，多标签页时好区分
useHead(() => ({ title: `订单详情 ${order.value?.order_no || ''} - 电子元器件之家` }))
</script>

<style scoped>
/* ==================== 容器 ==================== */
.odt {
  display: flex;
  flex-direction: column;
  gap: 10px;
  /* 声明容器查询：两栏拆分按内容区实际宽度决定，而不是视口宽度（会员中心有左侧菜单占位） */
  container-type: inline-size;
}

/* ==================== 主体两栏 ==================== */
.odt-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 10px;
  align-items: start;
}
.odt-main,
.odt-side {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}
/* 内容区 ≥ 900px 才拆两栏：左主列自适应，右窄栏固定 272px 放收货/订单/金额 */
@container (min-width: 900px) {
  .odt-grid {
    grid-template-columns: minmax(0, 1fr) 272px;
  }
}

/* ==================== 状态头卡 ==================== */
.odt-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  border-left: 4px solid var(--c-accent);
}
.odt-head.is-warn { border-left-color: var(--c-warn); }
.odt-head.is-info { border-left-color: var(--c-accent); }
.odt-head.is-ok { border-left-color: var(--c-green); }
.odt-head.is-mute { border-left-color: var(--c-line); }
.odt-head__row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.odt-head__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-lg);
  font-weight: 700;
}
.odt-head__meta {
  display: flex;
  gap: 18px;
  flex-wrap: wrap;
  margin: 10px 0 0;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.odt-head__meta b {
  color: var(--c-ink-2);
  font-weight: 600;
}
.odt-head__side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
}
.odt-status {
  color: var(--c-accent-dark);
  font-size: var(--fs-md);
  font-weight: 700;
}
.is-warn .odt-status { color: var(--c-warn); }
.is-ok .odt-status { color: var(--c-green); }
.is-mute .odt-status { color: var(--c-label); }
.odt-status__hint {
  color: var(--c-label);
  font-size: 12px;
}

/* 标签 */
.odt-tag {
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 11.5px;
  font-weight: 600;
}
.odt-tag--hot { background: var(--c-hot-soft); color: var(--c-hot); }
.odt-tag--info { background: var(--c-accent-soft); color: var(--c-accent-dark); }
.odt-tag--ok { background: var(--c-green-soft); color: var(--c-green); }

/* ==================== 卡片 ==================== */
.odt-card {
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.odt-card__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}
.odt-card__ttl {
  position: relative;
  margin: 0;
  padding-left: 12px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.odt-card__ttl::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 16px;
  border-radius: 2px;
  background: var(--c-accent);
}
.odt-card__cnt {
  color: var(--c-label);
  font-size: 12px;
}

/* ==================== 进度条 ==================== */
.odt-steps {
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(0, 1fr);
  margin: 0;
  padding: 0;
  list-style: none;
}
.odt-step {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 5px;
  padding-right: 10px;
}
.odt-step__dot {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  border: 2px solid var(--c-line);
  border-radius: 50%;
  background: var(--c-card);
  color: #fff;
}
.odt-step__dot svg {
  width: 11px;
  height: 11px;
}
.odt-step.is-done .odt-step__dot {
  border-color: var(--c-accent);
  background: var(--c-accent);
}
.odt-step.is-cur .odt-step__dot {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px var(--c-accent-soft);
}
.odt-step__label {
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.odt-step.is-done .odt-step__label,
.odt-step.is-cur .odt-step__label {
  color: var(--c-ink);
  font-weight: 600;
}
.odt-step__time {
  color: var(--c-label);
  font-size: 11.5px;
}
.odt-step__line {
  position: absolute;
  left: 22px;
  right: 4px;
  top: 8px;
  height: 2px;
  background: var(--c-line);
}
.odt-step.is-done .odt-step__line {
  background: var(--c-accent);
}

/* 已结束状态 */
.odt-closed {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0;
  padding: 12px 14px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.odt-closed__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: var(--c-label);
  color: #fff;
  font-size: 12px;
  font-weight: 700;
}

/* 物流行 */
.odt-express {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px dashed var(--c-line);
  font-size: var(--fs-xs);
  color: var(--c-ink-2);
}
.odt-express__k {
  color: var(--c-label);
}
.odt-express__no {
  font-family: var(--font-mono);
  color: var(--c-muted);
}
.odt-muted {
  color: var(--c-label);
}
.odt-link {
  padding: 0;
  border: 0;
  background: none;
  color: var(--c-accent);
  font-size: inherit;
  text-decoration: none;
  cursor: pointer;
}
.odt-link:hover {
  text-decoration: underline;
}

/* ==================== 商品清单 ==================== */
.odt-goods {
  margin: 0;
  padding: 0;
  list-style: none;
}
.odt-goods__item {
  display: grid;
  grid-template-columns: 64px minmax(0, 1fr) 72px 56px 90px;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid var(--c-line-2);
}
.odt-goods__item:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}
.odt-goods__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 64px;
  height: 64px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #f7f9fc;
  overflow: hidden;
}
.odt-goods__pic img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.odt-goods__ph {
  color: var(--c-line);
}
.odt-goods__ph svg {
  width: 34px;
  height: 34px;
}
.odt-goods__main {
  min-width: 0;
}
.odt-goods__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 600;
  line-height: 1.5;
  text-decoration: none;
}
.odt-goods__name:hover {
  color: var(--c-accent);
}
.odt-goods__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 6px;
  color: var(--c-label);
  font-size: 12px;
}
.odt-goods__col {
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-items: flex-end;
}
.odt-goods__k {
  color: var(--c-label);
  font-size: 11.5px;
}
.odt-goods__v {
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
}
.odt-goods__col.is-sum .odt-goods__v {
  color: var(--c-price);
  font-weight: 700;
}

/* ==================== 信息列表 ==================== */
.odt-info {
  margin: 0;
}
.odt-info__row {
  display: grid;
  grid-template-columns: 76px minmax(0, 1fr);
  gap: 10px;
  padding: 7px 0;
  border-bottom: 1px dashed var(--c-line-2);
  font-size: var(--fs-xs);
}
.odt-info__row:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}
.odt-info__row dt {
  color: var(--c-label);
}
.odt-info__row dd {
  margin: 0;
  color: var(--c-ink-2);
  line-height: 1.6;
  word-break: break-word;
}

/* ==================== 退款 ==================== */
.odt-refunds {
  margin: 0;
  padding: 0;
  list-style: none;
}
.odt-refunds__item {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  padding: 10px 0;
  border-bottom: 1px dashed var(--c-line-2);
  font-size: var(--fs-xs);
}
.odt-refunds__item:last-child {
  border-bottom: 0;
}
.odt-refunds__time {
  color: var(--c-muted);
}

/* ==================== 金额 ==================== */
.odt-amount__list {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  align-items: flex-end;
}
.odt-amount__row {
  display: flex;
  align-items: baseline;
  gap: 24px;
  font-size: var(--fs-xs);
  color: var(--c-muted);
}
.odt-amount__row dt {
  min-width: 72px;
  text-align: right;
}
.odt-amount__row dd {
  min-width: 92px;
  margin: 0;
  text-align: right;
  color: var(--c-ink-2);
}
.odt-amount__row dd.is-cut {
  color: var(--c-green);
}
.odt-amount__row.is-pay {
  margin-top: 6px;
  padding-top: 10px;
  border-top: 1px solid var(--c-line);
  font-size: var(--fs-sm);
  color: var(--c-ink);
}
.odt-amount__row.is-pay dd {
  color: var(--c-hot);
  font-size: var(--fs-lg);
  font-weight: 800;
}

/* ==================== 底部操作 ==================== */
.odt-acts {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  flex-wrap: wrap;
  padding: 14px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: rgba(255, 255, 255, 0.96);
  backdrop-filter: blur(6px);
  box-shadow: 0 -4px 16px rgba(11, 31, 51, 0.06);
}
.odt-acts__tip {
  color: var(--c-warn);
  font-size: 12px;
}
.odt-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 38px;
  padding: 0 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.odt-btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.odt-btn.is-primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.odt-btn.is-primary:hover {
  background: var(--c-accent-dark);
  border-color: var(--c-accent-dark);
  color: #fff;
}
.odt-btn:disabled {
  border-color: var(--c-line);
  background: var(--c-line-2);
  color: var(--c-label);
  cursor: not-allowed;
}

/* ==================== 空态 ==================== */
.odt-empty {
  margin: 0;
  padding: 26px 0;
  color: var(--c-label);
  font-size: var(--fs-sm);
  text-align: center;
}
.odt-empty-page {
  padding: 70px 20px;
  text-align: center;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-label);
  font-size: var(--fs-sm);
}
.odt-empty-page p {
  margin: 0 0 16px;
}

/* ==================== 响应式 ==================== */
@media (max-width: 980px) {
  /* 两栏信息改为上下堆叠 */
  .odt-cols {
    grid-template-columns: 1fr;
  }
  /* 商品行收成「图 + 信息」，价格列换行到第二行 */
  .odt-goods__item {
    grid-template-columns: 72px minmax(0, 1fr);
    row-gap: 8px;
  }
  .odt-goods__pic {
    width: 72px;
    height: 72px;
    grid-row: span 2;
  }
  .odt-goods__col {
    align-items: flex-start;
  }
  .odt-goods__col.is-sum {
    justify-self: start;
  }
}
@media (max-width: 760px) {
  /* 进度条竖排，窄屏也能看清每一步 */
  .odt-steps {
    grid-auto-flow: row;
    grid-auto-columns: auto;
    gap: 14px;
  }
  .odt-step {
    padding-right: 0;
  }
  .odt-step__line {
    display: none;
  }
  .odt-head {
    padding: 16px;
  }
  .odt-card {
    padding: 16px;
  }
  /* 金额行左右撑开 */
  .odt-amount__list {
    align-items: stretch;
  }
  .odt-amount__row {
    justify-content: space-between;
  }
  /* 底部按钮占满整行 */
  .odt-acts {
    justify-content: stretch;
  }
  .odt-btn {
    flex: 1 1 auto;
  }
}
</style>