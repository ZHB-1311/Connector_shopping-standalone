<template>
  <div class="coupon-page">
    <!-- 面包屑条：白底下边框，与会员中心等频道页统一 -->
    <div class="crumb-bar">
      <div class="container crumb-in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="crumb-sep">&gt;</span>
        <span class="crumb-cur">领券中心</span>
      </div>
    </div>

    <div class="container coupon-body">
      <!-- 页头卡：品牌蓝竖条 + 标题/副标题，右侧展示可领张数 -->
      <div class="page-head">
        <div>
          <h1 class="ph-ttl">领券中心</h1>
          <p class="ph-sub">先领券再下单，结算时自动抵扣</p>
        </div>
        <p v-if="list.length" class="ph-count">
          共 <b>{{ list.length }}</b> 张可领
        </p>
      </div>

      <!-- 券列表：一行 4 张的图底券票卡（与秒杀页领券区同款背景图），窄屏降列 -->
      <div v-if="list.length" class="coupon-grid">
        <article
          v-for="vo in list"
          :key="vo.id"
          class="cp-item"
          :class="{ 'is-off': vo.received == 1 }"
        >
          <!-- 竖排「优惠券」：叠在图片左侧奶油竖条上 -->
          <span class="cp-tag">优惠券</span>
          <!-- 大面额：满减券显「10元」、折扣券显「9.5折」；金额走 formatAmount 去掉 10.00 这类尾零 -->
          <div class="cp-val">
            <template v-if="vo.type == 1"><b>{{ formatAmount(vo.amount) }}</b><i>元</i></template>
            <template v-else><b>{{ discountText(vo.discount) }}</b><i>折</i></template>
          </div>
          <!-- 右侧：使用门槛 + 有效期（叠在图片上方红底区，白字） -->
          <div class="cp-right">
            <p class="cp-rule">{{ vo.is_threshold == 1 ? '满' + formatAmount(vo.threshold_amount) + '元使用' : '无门槛使用' }}</p>
            <p v-if="vo.validity_type == 1" class="cp-date">({{ vo.start_time }}-{{ vo.end_time }})</p>
            <p v-else class="cp-date">(领取后{{ vo.receive_useful_day }}天内有效)</p>
          </div>
          <!-- 领取按钮：透明按钮叠在图片自带的白色椭圆上；已领取置灰禁点，请求中显「领取中」 -->
          <button
            type="button"
            class="cp-btn"
            :class="{ 'is-off': vo.received == 1 }"
            :disabled="vo.received == 1 || receivingId === vo.id"
            @click="receive(vo.id)"
          >
            {{ vo.received == 1 ? '已领取' : (receivingId === vo.id ? '领取中' : '点击领取') }}
          </button>
        </article>
      </div>

      <!-- 空状态：接口无券或全部不可领时兜底展示 -->
      <div v-else class="coupon-empty">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M3 7.5A1.5 1.5 0 0 1 4.5 6h15A1.5 1.5 0 0 1 21 7.5v2.6a2.4 2.4 0 0 0 0 3.8v2.6a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 16.5v-2.6a2.4 2.4 0 0 0 0-3.8V7.5Z" />
          <path d="M12 6.4v11.2" stroke-dasharray="2 2.4" />
        </svg>
        <p>暂无可领取的优惠券</p>
      </div>
    </div>

    <!-- 轻提示：领取成功/失败的页面内气泡，替代原 alert -->
    <Transition name="toast-fade">
      <div v-if="toast.show" class="toast">{{ toast.msg }}</div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
// 页面不再加载旧主题 CSS（coupon_center.css 红波点卡已废弃），样式全部由本文件 scoped 提供
useHead({ title: '领券中心 - 电子元器件之家' })

// 取当前路由对象：读 query 筛选参数，并在跳登录时把当前地址带回
const route = useRoute()
// 取登录态（内部读 cookie token），未登录点领取要引导去登录页
const { loggedIn } = useAuth()
// 轻提示显隐与文案：show 控制气泡渲染，msg 是提示文字
const toast = reactive({ show: false, msg: '' })
// 定时器句柄放在响应式对象外：纯内部状态，变化不需要触发视图更新
let toastTimer: ReturnType<typeof setTimeout> | null = null
// 正在领取中的券 id：防止连点重复请求，按钮同步显示「领取中」
const receivingId = ref<number | null>(null)

// 从路由 query 取券类型筛选（0=全部；后端目前只下发平台券，参数保留作占位兼容）
const couponType = computed(() => Number(route.query.coupon_type || 0))

// 首屏服务端请求可领券列表；接口异常时降级为空数组走空态，避免整页报错
const { data, refresh } = await useAsyncData('coupon-index', async () => {
  try {
    // 调公开接口 /api/webCoupon/index，带上 coupon_type 筛选
    return await apiGet<any>('/api/webCoupon/index', { coupon_type: couponType.value })
  } catch {
    // 接口挂了也不能白屏：返回空列表，页面展示空状态
    return []
  }
})

// 统一列表来源：接口可能直接给数组，也可能包在 { list } 里，两种都兼容
const list = computed<any[]>(() => (Array.isArray(data.value) ? data.value : data.value?.list || []))

// formatAmount：把后端金额「10.00」规整成「10」，去掉无意义的尾零
function formatAmount(a: any) {
  // 转数字会自动丢掉尾零（10.00 → 10，10.50 → 10.5）
  return String(Number(a || 0))
}

// discountText：把后端折扣值（如 0.95）换算成可读数字（9.5），模板里再拼「折」字
function discountText(d: any) {
  // 折扣存储为 0.95 这类小数，乘 10 得到常见的 9.5 折写法
  const n = String(Number(d || 0) * 10)
  // 整数折扣去掉多余的 .0 尾巴（10.0 → 10）
  return n.replace(/\.0$/, '')
}

// showToast：页面内轻提示；谁触发：领取成功/失败时调用，2 秒后自动消失
function showToast(msg: string) {
  // 上一个提示还没消失时先清掉它的定时器，避免新提示被旧定时器提前关掉
  if (toastTimer) clearTimeout(toastTimer)
  // 写入文案并显示气泡
  toast.msg = msg
  toast.show = true
  // 2 秒后自动隐藏，给足阅读时间又不挡后续操作
  toastTimer = setTimeout(() => { toast.show = false }, 2000)
}

// receive：点「点击领取」领取该券；未登录先跳登录页并带回跳地址，成功后刷新列表让按钮变「已领取」
async function receive(couponId: number) {
  // 已有券在领取中就不再发起，防止连点重复领取
  if (receivingId.value !== null) return
  // 未登录（或本地登录态丢失）都引导去登录，登录后回到当前页继续领
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  // 记录正在领取的券 id，按钮显示「领取中」并禁用
  receivingId.value = couponId
  try {
    // 调领取接口，body 只需券 id；库存/限领校验都在接口内部完成
    await apiPost('/addons/coupon/api.userCoupon/receive', { id: couponId })
    // 领取成功给页面内轻提示（替代原来的 alert）
    showToast('领取成功')
    // 重新拉列表，让该券按钮变灰「已领取」
    await refresh()
  } catch (e: any) {
    // 403 表示服务端会话已失效，同样走登录跳转
    if (e?.code === 403) {
      await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
      return
    }
    // 其它失败（券领完/超过限领数等）把后端 msg 原样提示出来
    showToast(e?.message || '领取失败')
  } finally {
    // 无论成败都解除「领取中」状态，按钮恢复
    receivingId.value = null
  }
}

// 监听 query 变化：站内若带 coupon_type 参数跳转进来，据此刷新列表
watch(couponType, () => {
  refresh()
})
</script>

<style scoped>
/* ===== 面包屑条：白底 40px，下边框分隔，与会员中心页一致 ===== */
.crumb-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.crumb-in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.crumb-in a {
  color: var(--c-label);
  transition: var(--ease);
}
.crumb-in a:hover {
  color: var(--c-accent);
}
.crumb-cur {
  color: var(--c-ink);
}

/* ===== 主体容器：上下留白，压住页面底色 ===== */
.coupon-body {
  padding: 20px 0 46px;
}

/* ===== 页头卡：标题竖条 + 副标题 + 右侧可领张数 ===== */
.page-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  background: var(--c-card);
  border-radius: var(--r-md);
  box-shadow: var(--sh-soft);
  padding: 20px 26px;
  margin-bottom: 20px;
}
.ph-ttl {
  position: relative;
  padding-left: 14px;
  font-size: var(--fs-lg);
  font-weight: 700;
  color: var(--c-ink);
  line-height: 1.2;
}
.ph-ttl::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 4px;
  height: 22px;
  border-radius: 2px;
  background: var(--c-accent);
}
.ph-sub {
  margin-top: 7px;
  padding-left: 14px;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.ph-count {
  flex-shrink: 0;
  color: var(--c-muted);
  font-size: var(--fs-xs);
}
.ph-count b {
  color: var(--c-accent);
  font-size: var(--fs-md);
  font-weight: 700;
}

/* ===== 券列表网格：一行 4 张，窄屏降列（与秒杀页领券区一致） ===== */
.coupon-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
@media (max-width: 1100px) {
  .coupon-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .coupon-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }
}
@media (max-width: 480px) {
  .coupon-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

/* ===== 单张券：图片模板作背景（红底金币 + 奶油票面），文字/按钮按容器宽度等比叠加 ===== */
.cp-item {
  position: relative;
  width: 100%;          /* 撑满格子，随栅格等比缩放 */
  aspect-ratio: 1080 / 420;  /* 与背景图原始比例一致，图不变形 */
  border-radius: var(--r-md);
  overflow: hidden;
  background: url('/statics/yhuijuan.png') center / 100% 100% no-repeat;
  container-type: inline-size;  /* 开启容器查询，内部字号用 cqw 随卡宽等比缩放 */
}
/* 竖排「优惠券」：#d21f1f 与背景图里的红保持一致 */
.cp-tag {
  position: absolute;
  top: 50%;
  left: 3%;
  transform: translateY(-50%);
  writing-mode: vertical-rl;
  color: #d21f1f;
  font-size: 15px;
  font-size: 4.2cqw;
  font-weight: 800;
  letter-spacing: 0.6cqw;
  line-height: 1;
}
/* 大面额：数字大、单位小，基线对齐挤在票面中部 */
.cp-val {
  position: absolute;
  top: 50%;
  left: 16%;
  right: 42%;
  transform: translateY(-50%);
  display: flex;
  align-items: baseline;
  justify-content: center;
  overflow: hidden;
  color: #d21f1f;
  white-space: nowrap;
}
.cp-val i {
  font-size: 13px;
  font-size: 4.5cqw;
  font-style: normal;
  font-weight: 800;
}
.cp-val b {
  font-size: 72px;
  font-size: 22cqw;
  font-weight: 800;
  line-height: 0.9;
  letter-spacing: -0.5cqw;
  font-family: var(--font-mono);
}
/* 右侧信息：门槛 + 有效期，白字叠在图片上方红底区 */
.cp-right {
  position: absolute;
  top: 13%;
  left: 62%;
  right: 3%;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.6cqw;
  color: #fff;
  text-align: center;
}
.cp-rule {
  margin: 0;
  color: #fff;
  font-size: 15px;
  font-size: 3.9cqw;
  font-weight: 800;
  line-height: 1.15;
}
.cp-date {
  margin: 0;
  color: rgba(255, 255, 255, 0.96);
  font-size: 12px;
  font-size: 3.1cqw;
  line-height: 1.25;
}
/* 领取按钮：透明按钮叠在图片自带的白色椭圆上，字色即票面红 */
.cp-btn {
  position: absolute;
  top: 71%;
  left: 79%;
  transform: translate(-50%, -50%);
  width: 34%;
  height: 22%;
  padding: 0;
  border: 0;
  background: transparent;
  color: #d21f1f;
  font-size: 14px;
  font-size: 3.6cqw;
  font-weight: 800;
  letter-spacing: 0.1cqw;
  cursor: pointer;
}
/* 已领取/领取中：字色转棕灰、不再给点击手势 */
.cp-btn.is-off,
.cp-btn:disabled {
  color: #a86b4d;
  cursor: default;
}

/* ===== 空状态：白卡居中，票券线稿图标 ===== */
.coupon-empty {
  background: var(--c-card);
  border-radius: var(--r-md);
  box-shadow: var(--sh-soft);
  padding: 72px 0 78px;
  text-align: center;
}
.coupon-empty svg {
  width: 54px;
  height: 54px;
  fill: none;
  stroke: var(--c-line);
  stroke-width: 1.6;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.coupon-empty p {
  margin-top: 14px;
  color: var(--c-label);
  font-size: var(--fs-sm);
}

/* ===== 轻提示气泡：顶部居中深色胶囊，渐入渐出 ===== */
.toast {
  position: fixed;
  left: 50%;
  top: 18%;
  transform: translateX(-50%);
  z-index: 2000;
  padding: 11px 28px;
  border-radius: var(--r-pill);
  background: rgba(11, 31, 51, 0.88);
  color: #fff;
  font-size: var(--fs-sm);
  box-shadow: var(--sh-hover);
  white-space: nowrap;
}
.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: opacity 0.25s ease, transform 0.25s ease;
}
.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateX(-50%) translateY(-8px);
}

/* ===== 窄屏适配：页头卡留白收紧（券卡内部字号走 cqw 自适应，无需单独调） ===== */
@media (max-width: 760px) {
  .page-head {
    padding: 16px 18px;
  }
}
@media (max-width: 480px) {
  .coupon-body {
    padding: 14px 0 36px;
  }
  .toast {
    max-width: 86vw;
    white-space: normal;
    text-align: center;
    line-height: 1.4;
  }
}
</style>
