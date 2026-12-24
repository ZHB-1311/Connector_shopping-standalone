<template>
  <div v-if="refund" class="content_detail uc-stack">
    <!-- 页头 -->
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">退款进度</h1>
        <p class="uc-head__sub">{{ refund.refund_type == 2 ? '退货退款' : '仅退款' }}</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-badge" :class="badgeOf(refund.status)">{{ statusText(refund.status) }}</span>
        <NuxtLink class="u-btn" to="/user/afterOrder">返回售后列表</NuxtLink>
      </div>
    </section>

    <!-- 商品 -->
    <section v-if="refund.order_detail" class="uc-card">
      <header class="uc-card__hd"><h2>退款商品</h2></header>
      <div class="uc-card__bd">
        <div class="uc-goods">
          <NuxtLink class="uc-thumb" :to="`/goods/${refund.order_detail.goods_id || 0}`" target="_blank">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
            <img :src="goodsImg(refund.order_detail)" :alt="refund.order_detail.goods_name || refund.order_detail.name" />
          </NuxtLink>
          <div class="uc-goods__main">
            <NuxtLink class="uc-goods__name" :to="`/goods/${refund.order_detail.goods_id || 0}`" target="_blank">
              {{ refund.order_detail.goods_name || refund.order_detail.name }}
            </NuxtLink>
            <div class="uc-goods__meta">
              <span v-if="refund.order_detail.rule" class="sku">{{ refund.order_detail.rule }}</span>
            </div>
          </div>
          <div class="uc-goods__price">
            <div class="uc-money"><i>¥</i>{{ refund.order_detail.price }}</div>
            <div class="uc-muted uc-num">× {{ refund.order_detail.cart_num || refund.order_detail.num }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 流程 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>处理流程</h2></header>
      <div class="uc-card__bd">
        <ol class="rf-steps">
          <li v-for="(s, i) in steps" :key="s" class="rf-step" :class="{ 'is-done': (refund.step || 0) >= i + 1 }">
            <span class="rf-step__dot" aria-hidden="true"></span>
            <span class="rf-step__label">{{ i + 1 }}、{{ s }}</span>
          </li>
        </ol>

        <div v-if="refund.step == 3 && refund.refund_type == 2" class="rf-alert">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M12 7.6v5.2" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /><circle cx="12" cy="16.2" r="1.1" fill="currentColor" /></svg>
          <span>管理员已确认，请尽快完成退货</span>
          <button class="u-btn" type="button" @click="showExpress = true">立即退货</button>
        </div>
      </div>
    </section>

    <!-- 申请信息 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>申请信息</h2></header>
      <div class="uc-card__bd">
        <dl class="rf-info">
          <div v-if="refund.status == 4" class="rf-info__row">
            <dt>申请状态</dt>
            <dd><span class="uc-badge uc-badge--muted">主动取消</span></dd>
          </div>
          <div class="rf-info__row">
            <dt>申请原因</dt>
            <dd>{{ refund.apply_refund_reason || refund.reason || '—' }}</dd>
          </div>
          <div v-if="refundImg.length" class="rf-info__row">
            <dt>退款凭证</dt>
            <dd>
              <div class="rf-imgs">
                <a v-for="(img, i) in refundImg" :key="i" :href="img" target="_blank" class="rf-imgs__item">
                  <img :src="img" alt="退款凭证" />
                </a>
              </div>
            </dd>
          </div>
          <div class="rf-info__row">
            <dt>退货数量</dt>
            <dd class="uc-num">{{ refund.refund_num }}</dd>
          </div>
          <div class="rf-info__row">
            <dt>申请退款金额</dt>
            <dd><span class="uc-money"><i>¥</i>{{ refund.refund_price }}</span></dd>
          </div>
          <div class="rf-info__row">
            <dt>实际退款金额</dt>
            <dd><span class="uc-money"><i>¥</i>{{ refund.refunded_price }}</span></dd>
          </div>
          <div class="rf-info__row">
            <dt>退款说明</dt>
            <dd>{{ refund.remark || '—' }}</dd>
          </div>
          <div class="rf-info__row">
            <dt>申请时间</dt>
            <dd class="uc-num">{{ refund.create_time }}</dd>
          </div>
          <div class="rf-info__row">
            <dt>处理时间</dt>
            <dd class="uc-num">{{ refund.refunded_time || '—' }}</dd>
          </div>
          <div v-if="refund.unrefund_reason" class="rf-info__row">
            <dt>拒绝原因</dt>
            <dd class="rf-reject">{{ refund.unrefund_reason }}</dd>
          </div>
        </dl>
      </div>
      <footer v-if="refund.status === 1" class="uc-card__ft">
        <button class="u-btn" type="button" @click="cancel">撤销申请</button>
        <button class="u-btn is-primary" type="button" @click="showExpress = !showExpress">填写退货物流</button>
      </footer>
    </section>

    <!-- 退货物流 -->
    <section v-if="showExpress" class="uc-card">
      <header class="uc-card__hd"><h3>填写退货物流</h3></header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label">快递名称</label>
            <div class="uc-field__body uc-field--sm">
              <input v-model="expressName" class="uc-input" type="text" placeholder="如：顺丰速运" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">快递单号</label>
            <div class="uc-field__body uc-field--sm">
              <input v-model="expressNo" class="uc-input" type="text" placeholder="请输入快递单号" />
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="submitExpress">立即提交</button>
            <button class="u-btn" type="button" @click="showExpress = false">取消</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const id = computed(() => Number(route.params.id))
const { data } = await useAsyncData(`refund-${id.value}`, async () => {
  try {
    return await apiGet<any>('/api/orderRefund/getDetail', { refund_id: id.value })
  } catch {
    return {}
  }
})
const refund = computed(() => data.value)
const refundImg = computed<string[]>(() => {
  const v = refund.value?.refund_img
  if (Array.isArray(v)) return v
  if (typeof v === 'string' && v) {
    try {
      return JSON.parse(v)
    } catch {
      return [v]
    }
  }
  return []
})
useHead({ title: '退款详情 - 电子元器件之家' })

const steps = computed(() => {
  if (refund.value?.refund_type == 2) return ['申请退货退款', '平台审核', '用户退货', '平台审核', '退款完毕']
  return ['申请仅退款', '平台审核', '退款完毕']
})

function statusText(s: number) {
  return { 1: '待审批', 2: '已通过', 3: '已拒绝', 4: '已取消' }[s] || ''
}
function badgeOf(s: number) {
  if (Number(s) === 2) return 'uc-badge--ok'
  if (Number(s) === 3) return 'uc-badge--hot'
  if (Number(s) === 1) return 'uc-badge--wait'
  return 'uc-badge--muted'
}
function goodsImg(g: any): string {
  return firstImage(g.logo || g.slider_image || g.image)
}

const showExpress = ref(false)
const expressName = ref('')
const expressNo = ref('')

async function cancel() {
  if (!confirm('确认撤销退款申请？')) return
  try {
    await apiGet('/api/orderRefund/cancelRefund', { id: id.value })
    location.reload()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
async function submitExpress() {
  try {
    await apiPost('/api/orderRefund/refundExpress', {
      id: id.value,
      refund_express_name: expressName.value,
      refund_express: expressNo.value
    })
    location.reload()
  } catch (e: any) {
    alert(e?.message || '提交失败')
  }
}
</script>

<style scoped>
/* 流程 */
.rf-steps {
  display: grid;
  grid-auto-flow: column;
  grid-auto-columns: minmax(0, 1fr);
  margin: 0;
  padding: 0;
  list-style: none;
}
.rf-step {
  position: relative;
  padding-right: 10px;
}
.rf-step::before {
  content: '';
  position: absolute;
  left: 9px;
  right: 0;
  top: 8px;
  height: 2px;
  background: var(--c-line);
}
.rf-step:last-child::before {
  display: none;
}
.rf-step.is-done::before {
  background: var(--c-accent);
}
.rf-step__dot {
  position: relative;
  z-index: 1;
  display: block;
  width: 18px;
  height: 18px;
  border: 2px solid var(--c-line);
  border-radius: 50%;
  background: var(--c-card);
}
.rf-step.is-done .rf-step__dot {
  border-color: var(--c-accent);
  background: var(--c-accent);
  box-shadow: 0 0 0 3px var(--c-accent-soft);
}
.rf-step__label {
  display: block;
  margin-top: 10px;
  color: var(--c-muted);
  font-size: 13px;
}
.rf-step.is-done .rf-step__label {
  color: var(--c-accent);
  font-weight: 600;
}
.rf-alert {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 20px;
  padding: 12px 16px;
  border: 1px solid #cfe4fb;
  border-radius: var(--r-sm);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 14px;
}
.rf-alert svg {
  flex: 0 0 auto;
  width: 17px;
  height: 17px;
}
.rf-alert span {
  flex: 1 1 auto;
}

/* 申请信息 */
.rf-info {
  margin: 0;
}
.rf-info__row {
  display: flex;
  gap: 16px;
  padding: 9px 0;
}
.rf-info__row + .rf-info__row {
  border-top: 1px dashed var(--c-line);
}
.rf-info dt {
  flex: 0 0 auto;
  width: 108px;
  color: var(--c-label);
  font-size: 13.5px;
}
.rf-info dd {
  flex: 1 1 auto;
  min-width: 0;
  margin: 0;
  color: var(--c-ink-2);
  font-size: 14px;
  word-break: break-all;
}
.rf-reject {
  color: var(--c-hot);
}
.rf-imgs {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.rf-imgs__item {
  display: block;
  width: 76px;
  height: 76px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.rf-imgs__item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* 响应式 */
@media (max-width: 980px) {
  /* 页头竖排，步骤文字缩小 */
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
  .rf-step__label {
    font-size: 12.5px;
  }
}
@media (max-width: 760px) {
  /* 步骤条横向转纵向，连接线改竖向 */
  .rf-steps {
    grid-auto-flow: row;
    grid-auto-columns: auto;
  }
  .rf-step {
    padding: 0 0 18px 28px;
  }
  .rf-step::before {
    left: 8px;
    right: auto;
    top: 10px;
    bottom: -2px;
    width: 2px;
    height: auto;
  }
  .rf-step__dot {
    position: absolute;
    left: 0;
    top: 0;
  }
  .rf-step__label {
    margin-top: 0;
    line-height: 18px;
  }
  /* 提示条可换行 */
  .rf-alert {
    flex-wrap: wrap;
  }
}
@media (max-width: 480px) {
  /* 申请信息标签与值竖排；小尺寸输入框占满宽度 */
  .rf-info__row {
    flex-direction: column;
    gap: 4px;
  }
  .rf-info dt {
    width: auto;
  }
  .uc-field {
    flex-direction: column;
    gap: 6px;
  }
  .uc-field__label {
    width: auto;
    padding-top: 0;
    text-align: left;
  }
  .uc-field--sm .uc-input {
    width: 100%;
  }
  .rf-imgs__item {
    width: 64px;
    height: 64px;
  }
  .uc-form__acts {
    flex-wrap: wrap;
  }
}
</style>
