<template>
  <!-- 加载失败（例如订单已在退款审批中）时给出明确提示，避免右侧整块空白 -->
  <div v-if="loadError" class="content_detail uc-stack">
    <section class="uc-card">
      <header class="uc-card__hd"><h2>无法申请退款</h2></header>
      <div class="uc-card__bd">
        <p class="uc-muted">{{ loadError }}</p>
        <div class="uc-form__acts">
          <NuxtLink class="u-btn" to="/user/afterOrder">返回售后列表</NuxtLink>
        </div>
      </div>
    </section>
  </div>
  <div v-else-if="trail" class="content_detail uc-stack">
    <!-- 页头 -->
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">申请退款</h1>
        <p class="uc-head__sub">填写退款信息后提交，等待平台审核</p>
      </div>
      <div class="uc-head__acts">
        <NuxtLink class="u-btn" to="/user/afterOrder">返回售后列表</NuxtLink>
      </div>
    </section>

    <!-- 退款商品 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>退款商品</h2></header>
      <div class="uc-card__bd">
        <div v-for="g in items" :key="g.id" class="uc-goods">
          <NuxtLink class="uc-thumb" :to="`/goods/${g.goods_id || 0}`" target="_blank">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
            <img v-if="goodsImg(g)" :src="goodsImg(g)" :alt="goodsName(g)" />
          </NuxtLink>
          <div class="uc-goods__main">
            <NuxtLink class="uc-goods__name" :to="`/goods/${g.goods_id || 0}`" target="_blank">{{ goodsName(g) }}</NuxtLink>
            <div class="uc-goods__meta">
              <span v-if="g.rule" class="sku">{{ g.rule }}</span>
            </div>
          </div>
          <div class="uc-goods__price">
            <div class="uc-money"><i>¥</i>{{ money(g.price) }}</div>
            <div class="uc-muted uc-num">× {{ g.cart_num || 1 }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 申请表单 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>申请信息</h2></header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <!-- 退款类型：仅退款 / 退货退款 -->
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>退款类型</label>
            <div class="uc-field__body">
              <div class="uc-radios">
                <label><input v-model.number="refundType" type="radio" :value="1" />仅退款</label>
                <label><input v-model.number="refundType" type="radio" :value="2" />退货退款</label>
              </div>
            </div>
          </div>

          <!-- 退款数量：仅当该明细可拆分（数量 > 1）才放开 -->
          <div v-if="canSelectNum" class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>退款数量</label>
            <div class="uc-field__body uc-field--sm">
              <input v-model.number="num" class="uc-input" type="number" min="1" :max="maxNum" />
              <span class="uc-field__suffix">/ 共 {{ maxNum }} 件</span>
            </div>
          </div>

          <!-- 退款原因 -->
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>退款原因</label>
            <div class="uc-field__body uc-field--sm">
              <select v-model="reason" class="uc-input">
                <option v-for="r in reasonList" :key="r" :value="r">{{ r }}</option>
              </select>
            </div>
          </div>

          <!-- 退款凭证：最多 3 张 -->
          <div class="uc-field">
            <label class="uc-field__label">退款凭证</label>
            <div class="uc-field__body">
              <div class="rf-upload">
                <label class="rf-upload__add">
                  <input ref="fileInput" type="file" accept="image/*" hidden @change="pickFile" />
                  <span class="rf-upload__plus">+</span>
                  <span class="rf-upload__tip">上传图片</span>
                </label>
                <div v-for="(img, i) in imgs" :key="i" class="rf-upload__item">
                  <img :src="img" alt="凭证" />
                  <button type="button" class="rf-upload__del" @click="imgs.splice(i, 1)">×</button>
                </div>
              </div>
              <p class="uc-field__hint">最多上传 3 张，选填</p>
            </div>
          </div>

          <!-- 退款说明 -->
          <div class="uc-field">
            <label class="uc-field__label">退款说明</label>
            <div class="uc-field__body">
              <textarea v-model="remark" class="uc-input uc-textarea" rows="3" placeholder="补充说明（选填）"></textarea>
            </div>
          </div>

          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" :disabled="submitting" @click="submit">提交申请</button>
            <button class="u-btn" type="button" @click="back">取消</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
import { firstImage, money } from '~/composables/useApi'
const route = useRoute()
const router = useRouter()
// orderId：订单 id，来自列表页跳转时带的 query
const orderId = computed(() => Number(route.query.order_id))
// detailId：要退款的订单明细 id
const detailId = computed(() => Number(route.query.order_detail_id))

// trail：退款试算返回的数据（含可退商品明细、是否可拆分数量等）
const trail = ref<any>(null)
// loadError：试算失败原因（例如订单已在退款审批中），非空时展示友好提示而不是空白页
const loadError = ref('')
// items：本次要退款的明细列表（按明细 id 过滤后的订单商品）
const items = ref<any[]>([])
// canSelectNum：数量 > 1 时允许选择退几件
const canSelectNum = ref(false)
// maxNum：该明细最多可退数量
const maxNum = ref(1)

// refundType：1=仅退款，2=退货退款
const refundType = ref(1)
// num：退款数量，可拆分时由用户改
const num = ref(1)
// reason：退款原因，默认取第一个常用原因
const reason = ref('未收到货')
// reasonList：常用退款原因下拉项
const reasonList = ['未收到货', '质量问题', '规格不符', '不想要了', '其他']
// remark：退款说明
const remark = ref('')
// imgs：已上传的凭证图片 url 列表（最多 3 张）
const imgs = ref<string[]>([])
// submitting：提交中防重复点击
const submitting = ref(false)
// fileInput：隐藏的文件选择框引用，用于触发上传
const fileInput = ref<HTMLInputElement | null>(null)

useHead({ title: '申请退款 - 电子元器件之家' })

// 拉取退款试算：拿到可退明细与数量限制后再渲染表单；失败时把原因带回来展示，避免空白页
const { data } = await useAsyncData(`refund-apply-${orderId.value}-${detailId.value}`, async () => {
  // 正常返回时把试算数据包一层，方便与错误结果区分
  try {
    // order_num_data 必须是 JSON 字符串，后端按它解析可退明细
    return { trail: await apiPost<any>('/api/orderRefund/refundTrail', {
      // 订单 id 来自地址栏 query
      order_id: orderId.value,
      // 要退款的明细 id 来自地址栏 query
      order_detail_id: detailId.value,
      // 默认按 1 件试算，只用于让后端返回可退明细
      order_num_data: JSON.stringify([{ order_detail_id: detailId.value, num: 1 }])
    }) }
  } catch (e: any) {
    // 业务错误（如订单已在退款审批中）由 ApiError 抛出，取出 msg 交给页面显示
    return { error: e?.message || '无法加载退款信息，请稍后重试' }
  }
})
// 把试算结果或错误提示写进响应式状态，供模板渲染
if (data.value) {
  // 有错误提示时只记录原因，不再渲染退款表单
  if ((data.value as any).error) {
    // 记录后端返回的业务提示文案
    loadError.value = String((data.value as any).error)
  } else {
    // 正常试算结果才写入 trail，模板的 v-else-if 才会渲染表单
    trail.value = (data.value as any).trail
    // 可退商品明细，缺省给空数组
    items.value = (data.value as any).trail?.orderList || []
    // 是否允许选择退款数量
    canSelectNum.value = !!(data.value as any).trail?.canSelectNum
    // 默认数量取明细里第一条的可退件数
    const first = items.value[0]
    // 最多可退件数兜底为 1，避免首次渲染出 0
    maxNum.value = first?.cart_num || 1
    // 默认退款数量等于最多可退件数
    num.value = maxNum.value
  }
}

// goodsImg：取订单明细里的商品图（优先 logo / slider_image / image）
function goodsImg(g: any): string {
  return firstImage(g?.logo || g?.slider_image || g?.image)
}
// goodsName：商品名，缺省给占位
function goodsName(g: any): string {
  return g?.goods_name || g?.name || '商品'
}

// back：取消并返回售后列表
function back() {
  router.push('/user/afterOrder')
}

// pickFile：选图后上传到 /api/common/uploadFile，成功把返回的 url 追加进 imgs（最多 3 张）
async function pickFile(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = '' // 清空，便于再次选同一文件也能触发
  if (!file) return
  if (imgs.value.length >= 3) return alert('最多上传 3 张凭证')
  if (!/^image\//.test(file.type)) return alert('请选择图片文件')
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd })
    if (res?.code === 0 && res?.data?.url) {
      imgs.value.push(res.data.url)
    } else {
      alert(res?.msg || '上传失败')
    }
  } catch (err: any) {
    alert(err?.data?.msg || err?.message || '上传失败')
  }
}

// submit：组装参数提交退款申请
async function submit() {
  // 数量兜底为正数，且不超上限
  const n = Math.max(1, Math.min(Number(num.value) || 1, maxNum.value))
  if (!reason.value) return alert('请选择退款原因')
  submitting.value = true
  try {
    // 调后端 doRefundOrder：order_num_data 必须是 JSON 字符串
    const res: any = await apiPost('/api/orderRefund/refund', {
      order_id: orderId.value,
      order_num_data: JSON.stringify([{ order_detail_id: detailId.value, num: n }]),
      refund_type: refundType.value,
      apply_refund_reason: reason.value,
      refund_img: imgs.value.join(','),
      remark: remark.value
    })
    // 后端返回的是新建退款单 id（数字），兼容也被 dataReturn 包一层的情况
    const rid = typeof res === 'number' ? res : (res?.data ?? res?.id)
    await navigateTo(`/user/refund/${rid}`)
  } catch (e: any) {
    alert(e?.message || '提交失败')
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
/* 凭证上传区 */
.rf-upload {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: flex-start;
}
.rf-upload__add {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  width: 76px;
  height: 76px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-label);
  cursor: pointer;
  transition: var(--ease);
}
.rf-upload__add:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.rf-upload__plus {
  font-size: 22px;
  line-height: 1;
}
.rf-upload__tip {
  font-size: 11.5px;
}
.rf-upload__item {
  position: relative;
  width: 76px;
  height: 76px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.rf-upload__item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.rf-upload__del {
  position: absolute;
  top: 2px;
  right: 2px;
  width: 18px;
  height: 18px;
  border: 0;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
  font-size: 13px;
  line-height: 1;
  cursor: pointer;
}

/* 小屏适配 */
@media (max-width: 480px) {
  .uc-field {
    flex-direction: column;
    gap: 6px;
  }
  .uc-field__label {
    width: auto;
    padding-top: 0;
    text-align: left;
  }
}
</style>
