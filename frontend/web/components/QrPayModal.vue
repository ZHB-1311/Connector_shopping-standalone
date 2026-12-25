<template>
  <!-- 扫码支付弹窗：外层遮罩点击不关闭，避免误触把支付码关掉 -->
  <Teleport to="body">
    <div v-if="open" class="qrpay-mask" role="dialog" aria-modal="true" aria-label="扫码支付">
      <div class="qrpay-box">
        <button type="button" class="qrpay-close" aria-label="关闭" @click="handleClose">×</button>
        <h3 class="qrpay-ttl">扫码支付</h3>
        <p v-if="amount !== '' && amount !== null && amount !== undefined" class="qrpay-amt">
          <span>应付金额</span><b class="num">¥{{ amount }}</b>
        </p>
        <div class="qrpay-code">
          <canvas ref="canvasRef" width="216" height="216"></canvas>
        </div>
        <p class="qrpay-tip">{{ tipText }}</p>
        <div class="qrpay-acts">
          <button type="button" class="qrpay-btn" :disabled="checking" @click="recheck">
            {{ checking ? '查询中...' : '我已完成支付' }}
          </button>
          <button type="button" class="qrpay-btn is-ghost" @click="handleClose">关闭</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
// props：外部控制弹窗开关、二维码内容、金额，以及用于轮询支付结果的订单标识
const props = defineProps<{
  // open：是否显示弹窗
  open: boolean
  // qrUrl：微信 Native 支付的二维码链接（code_url）
  qrUrl: string
  // amount：展示给用户的应付金额
  amount?: string | number
  // orderId：订单列表/详情页传订单 id，用于轮询订单详情
  orderId?: number | string
  // orderNo：下单页拿不到订单 id 时可传订单号，用于轮询订单信息
  orderNo?: string
}>()

// emit：paid 支付成功、update:open 控制开关、close 用户关闭
const emit = defineEmits<{
  (e: 'update:open', v: boolean): void
  (e: 'paid'): void
  (e: 'close'): void
}>()

// canvasRef：二维码渲染用的 canvas 节点
const canvasRef = ref<HTMLCanvasElement | null>(null)
// checking：手动点「我已完成支付」查询中，防连点
const checking = ref(false)
// timedOut：轮询超时，提示用户手动确认
const timedOut = ref(false)
// paid：已检测到支付成功，避免重复 emit
let paid = false
// pollTimer：轮询定时器句柄
let pollTimer: any = null
// pollRounds：已轮询次数，超过上限停止
let pollRounds = 0
// MAX_ROUNDS：最多轮询次数（2.5 秒一轮约 5 分钟）
const MAX_ROUNDS = 120

// tipText：二维码下方提示语，按超时/默认状态切换
const tipText = computed(() => {
  // 超时后提示手动点按钮确认
  if (timedOut.value) return '暂未查询到支付结果，如已付款请点击「我已完成支付」'
  // 正常等待支付
  return '请使用微信扫一扫完成支付，支付成功后自动跳转'
})

// stopPolling：清除轮询定时器，关闭弹窗或支付成功时调用
function stopPolling() {
  // 有定时器就清掉并置空
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

// checkPaid：查询一次订单支付状态，返回是否已支付
async function checkPaid(): Promise<boolean> {
  try {
    // 优先用订单 id 查订单详情
    if (props.orderId) {
      // 调订单详情接口
      const d: any = await apiGet<any>('/api/userOrder/detail', { id: props.orderId })
      // pay_status=2 表示已支付
      return Number(d?.order?.pay_status) === 2 || Number(d?.pay_status) === 2
    }
    // 没有 id 时用订单号查主单信息（下单页场景）
    if (props.orderNo) {
      // 调订单信息接口，type=1 表示普通订单主单
      const d: any = await apiGet<any>('/api/order/getOrderInfo', { order_no: props.orderNo, type: 1 })
      // pay_status=2 表示已支付
      return Number(d?.pay_status) === 2 && Number(d?.status) !== 2
    }
  } catch {
    // 网络抖动或接口报错按未支付处理，下一轮继续查
  }
  // 都不满足视为未支付
  return false
}

// handlePaid：确认支付成功后的统一收尾——停轮询并通知父组件
function handlePaid() {
  // 已经通知过就不再重复触发
  if (paid) return
  // 标记已支付
  paid = true
  // 停止轮询
  stopPolling()
  // 通知父组件刷新/跳转
  emit('paid')
}

// startPolling：每秒 2.5s 查一次订单状态，最多查 MAX_ROUNDS 轮
function startPolling() {
  // 先清掉旧定时器，避免重复叠加
  stopPolling()
  // 重置轮询计数
  pollRounds = 0
  // 重置超时态
  timedOut.value = false
  // 启动定时轮询
  pollTimer = setInterval(async () => {
    // 计数加一
    pollRounds += 1
    // 超过上限就停轮询并提示超时
    if (pollRounds > MAX_ROUNDS) {
      // 停止轮询
      stopPolling()
      // 标记超时，提示语切到手动确认
      timedOut.value = true
      return
    }
    // 查一次支付状态
    const ok = await checkPaid()
    // 已支付就走成功收尾
    if (ok) handlePaid()
  }, 2500)
}

// renderQr：把 qrUrl 画到 canvas 上；qrcode 库动态导入，避免 SSR 阶段加载浏览器依赖
async function renderQr() {
  // 还没拿到 canvas 节点就等一帧再试
  if (!canvasRef.value) {
    // 等 DOM 更新
    await nextTick()
    // 还是没有就放弃（节点没渲染出来）
    if (!canvasRef.value) return
  }
  // 没有二维码内容不画
  if (!props.qrUrl) return
  try {
    // 动态导入 qrcode 库
    const mod: any = await import('qrcode')
    // 兼容 ESM/CJS 两种导出形态
    const QR = mod.default || mod
    // 画二维码，留 1 格白边，尺寸 216
    await QR.toCanvas(canvasRef.value, props.qrUrl, { width: 216, margin: 1 })
  } catch {
    // 绘制失败时静默处理，让用户点「我已完成支付」兜底
  }
}

// recheck：点「我已完成支付」时手动查一次支付状态；未支付就给出提示
async function recheck() {
  // 防连点
  if (checking.value) return
  // 进入查询中
  checking.value = true
  try {
    // 查一次支付状态
    const ok = await checkPaid()
    // 已支付就收尾
    if (ok) {
      // 触发成功流程
      handlePaid()
      return
    }
    // 未查到就标记超时态，换一句更明确的提示
    timedOut.value = true
  } finally {
    // 解除查询中
    checking.value = false
  }
}

// handleClose：点关闭/右上角叉时清轮询并通知父组件
function handleClose() {
  // 停掉轮询，避免关窗后还在请求
  stopPolling()
  // 通知外部把 open 置 false
  emit('update:open', false)
  // 额外发 close 事件，方便父组件做跳转/刷新
  emit('close')
}

// watch：弹窗打开且有二维码时渲染并开始轮询；关闭时立即停轮询
watch(
  () => [props.open, props.qrUrl] as const,
  async ([open, url]) => {
    // 关闭或没有码：停轮询并复位
    if (!open || !url) {
      // 停轮询
      stopPolling()
      // 复位成功标记，下次打开还能正常触发
      paid = false
      // 复位超时态
      timedOut.value = false
      return
    }
    // 只在浏览器端渲染二维码
    if (import.meta.server) return
    // 复位成功标记
    paid = false
    // 等弹窗 DOM 渲染出来再画
    await nextTick()
    // 画二维码
    await renderQr()
    // 开始轮询支付结果
    startPolling()
  },
  { immediate: true }
)

// onBeforeUnmount：组件卸载时一定清掉定时器，防止泄漏
onBeforeUnmount(stopPolling)
</script>

<style scoped>
.qrpay-mask {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, .45);
}
.qrpay-box {
  position: relative;
  width: 320px;
  max-width: calc(100vw - 32px);
  padding: 26px 24px 22px;
  border-radius: 12px;
  background: #fff;
  box-shadow: 0 12px 40px rgba(0, 0, 0, .2);
  text-align: center;
}
.qrpay-close {
  position: absolute;
  top: 8px;
  right: 12px;
  border: 0;
  background: none;
  font-size: 24px;
  line-height: 1;
  color: #99a1ad;
  cursor: pointer;
}
.qrpay-ttl {
  margin: 0 0 12px;
  font-size: 18px;
  font-weight: 600;
  color: #1f2329;
}
.qrpay-amt {
  margin: 0 0 14px;
  font-size: 14px;
  color: #5c6670;
}
.qrpay-amt b {
  margin-left: 6px;
  font-size: 22px;
  color: #e4393c;
}
.qrpay-code {
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto;
  width: 232px;
  height: 232px;
  border: 1px solid #ebeef5;
  border-radius: 8px;
}
.qrpay-tip {
  margin: 14px 0 16px;
  font-size: 13px;
  line-height: 1.6;
  color: #8a939e;
}
.qrpay-acts {
  display: flex;
  gap: 10px;
}
.qrpay-btn {
  flex: 1;
  height: 38px;
  border: 1px solid #1755d1;
  border-radius: 6px;
  background: #1755d1;
  color: #fff;
  font-size: 14px;
  cursor: pointer;
}
.qrpay-btn:disabled {
  opacity: .6;
  cursor: default;
}
.qrpay-btn.is-ghost {
  border-color: #dcdfe6;
  background: #fff;
  color: #5c6670;
}
</style>
