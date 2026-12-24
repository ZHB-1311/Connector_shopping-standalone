<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">商品评价</h1>
        <p class="uc-head__sub">您的评价会帮助其他采购者做决策</p>
      </div>
      <div class="uc-head__acts">
        <NuxtLink class="u-btn" to="/user/order">返回订单列表</NuxtLink>
      </div>
    </section>

    <!-- 商品 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>评价商品</h2></header>
      <div class="uc-card__bd">
        <div class="uc-goods">
          <NuxtLink class="uc-thumb" :to="`/goods/${info.goods_id || 0}`" target="_blank">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
            <img :src="goodsImg" :alt="info.goods_name || info.name" />
          </NuxtLink>
          <div class="uc-goods__main">
            <NuxtLink class="uc-goods__name" :to="`/goods/${info.goods_id || 0}`" target="_blank">
              {{ info.goods_name || info.name || '—' }}{{ info.rule ? ' ' + info.rule : '' }}
            </NuxtLink>
          </div>
          <div v-if="info.price" class="uc-goods__price">
            <div class="uc-money"><i>¥</i>{{ info.price }}</div>
            <div class="uc-muted uc-num">× {{ info.cart_num || info.num }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 评价表单 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>填写评价</h2></header>
      <div class="uc-card__bd">
        <form class="uc-form" @submit.prevent="submit">
          <div class="uc-field">
            <label class="uc-field__label">评价</label>
            <div class="uc-field__body">
              <div class="uc-tabs ap-tabs">
                <button
                  v-for="t in types"
                  :key="t.value"
                  type="button"
                  class="uc-tabs__btn"
                  :class="{ 'is-on': form.type === t.value }"
                  @click="form.type = t.value"
                >
                  {{ t.label }}
                </button>
              </div>
            </div>
          </div>

          <div v-for="s in scores" :key="s.key" class="uc-field">
            <label class="uc-field__label">{{ s.label }}</label>
            <div class="uc-field__body">
              <div class="ap-stars">
                <button
                  v-for="n in 5"
                  :key="n"
                  type="button"
                  class="ap-star"
                  :class="{ 'is-on': Number(form[s.key]) >= n }"
                  :aria-label="`${n} 分`"
                  @click="form[s.key] = n"
                >
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4.2 14.3 9l5.2.7-3.8 3.6.9 5.2-4.6-2.5-4.6 2.5.9-5.2L4.5 9.7 9.7 9z" fill="currentColor" /></svg>
                </button>
                <span class="ap-score uc-num">{{ form[s.key] }} 分</span>
              </div>
            </div>
          </div>

          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>评价内容</label>
            <div class="uc-field__body">
              <textarea v-model="form.content" class="uc-textarea" rows="6" placeholder="说说这个商品的到货速度、包装、品质等"></textarea>
            </div>
          </div>

          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="submit">立即提交</button>
            <NuxtLink class="u-btn" to="/user/order">稍后再说</NuxtLink>
          </div>
        </form>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const form = reactive({
  order_id: Number(route.query.order_id || 0),
  order_detail_id: Number(route.query.order_detail_id || 0),
  type: 1,
  desc_match: 5,
  seller_service: 5,
  express_service: 5,
  content: '',
  pictures: [] as string[]
})

const types = [
  { label: '好评', value: 1 },
  { label: '中评', value: 2 },
  { label: '差评', value: 3 }
]
const scores = [
  { key: 'desc_match', label: '描述相符' },
  { key: 'seller_service', label: '商家服务' },
  { key: 'express_service', label: '物流服务' }
] as const

const info = ref<any>({})
try {
  // 拉订单详情；订单商品明细在 d.order.detail 数组里（每项含 id/goods_id/goods_name/logo/price/rule/cart_num）
  const d: any = await apiGet('/api/userOrder/detail', { id: form.order_id })
  // 用明细数组匹配目标子项：g.id 是订单明细 id，与路由 order_detail_id 对应
  const goods = d?.order?.detail || []
  info.value = goods.find((g: any) => Number(g.id) === form.order_detail_id) || goods[0] || {}
} catch {
  info.value = {}
}

const goodsImg = computed(() => firstImage(info.value.logo || info.value.slider_image || info.value.image))

async function submit() {
  if (!form.content.trim()) return alert('请填写评价内容')
  try {
    await apiPost('/api/userOrder/appraise', { ...form })
    alert('评价成功')
    await navigateTo('/user/order')
  } catch (e: any) {
    alert(e?.message || '提交失败')
  }
}
useHead({ title: '商品评价 - 电子元器件之家' })
</script>

<style scoped>
.ap-tabs {
  background: var(--c-bg);
}
.ap-stars {
  display: flex;
  align-items: center;
  gap: 4px;
  height: 40px;
}
.ap-star {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  padding: 0;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-line);
  cursor: pointer;
  transition: color 0.15s ease, transform 0.15s ease;
}
.ap-star svg {
  width: 20px;
  height: 20px;
}
.ap-star:hover {
  transform: scale(1.12);
  color: #f0b429;
}
.ap-star.is-on {
  color: #f0b429;
}
.ap-score {
  margin-left: 8px;
  color: var(--c-muted);
  font-size: 13px;
}

/* ---------- 响应式（窄屏适配，桌面端不变） ---------- */
@media (max-width: 760px) {
  /* 表单字段标签改为输入框上方显示 */
  .uc-field { flex-direction: column; gap: 6px; }
  .uc-field__label { width: auto; padding-top: 0; text-align: left; }
  .uc-field__body { width: 100%; }
  .uc-textarea { width: 100%; box-sizing: border-box; }
}
@media (max-width: 480px) {
  /* 页头操作换行占满整行 */
  .uc-head { flex-wrap: wrap; }
  .uc-head__acts { width: 100%; }
  /* 商品行金额换行到下一行 */
  .uc-goods { flex-wrap: wrap; }
  .uc-goods__price { width: 100%; text-align: left; }
  /* 表单操作按钮换行 */
  .uc-form__acts { flex-wrap: wrap; }
  /* 星级按钮放大便于点击 */
  .ap-star { width: 34px; height: 34px; }
}
</style>
