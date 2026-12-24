<template>
  <div class="content_detail uc-stack">
    <!-- 页头 -->
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">我的余额</h1>
        <p class="uc-head__sub">账户资金明细与在线充值</p>
      </div>
      <div class="uc-head__acts">
        <button class="u-btn is-primary" type="button" @click="showRecharge = !showRecharge">
          {{ showRecharge ? '收起充值' : '账户充值' }}
        </button>
      </div>
    </section>

    <!-- 资金概览 -->
    <section class="bl-stats">
      <div class="uc-card bl-stat">
        <span class="bl-stat__label">账户余额</span>
        <span class="uc-money bl-stat__num"><i>¥</i>{{ money(total.balance) }}</span>
      </div>
      <div class="uc-card bl-stat">
        <span class="bl-stat__label">累计充值</span>
        <span class="bl-stat__num uc-num">¥{{ money(total.rechargeAmount) }}</span>
      </div>
      <div class="uc-card bl-stat">
        <span class="bl-stat__label">累计消费</span>
        <span class="bl-stat__num uc-num">¥{{ money(total.spendAmount) }}</span>
      </div>
    </section>

    <!-- 充值 -->
    <section v-if="showRecharge" class="uc-card">
      <header class="uc-card__hd"><h2>账户充值</h2></header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>充值金额</label>
            <div class="uc-field__body">
              <div class="bl-quick">
                <button
                  v-for="q in quickAmounts"
                  :key="q"
                  type="button"
                  class="u-btn"
                  :class="{ 'is-primary': Number(amount) === q }"
                  @click="amount = q"
                >
                  ¥{{ q }}
                </button>
              </div>
              <input v-model.number="amount" class="uc-input bl-amount" type="number" min="1" placeholder="请输入充值金额" />
              <p class="uc-field__hint">充值订单创建后请在支付页完成支付</p>
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">支付方式</label>
            <div class="uc-field__body">
              <!-- 支付方式：值必须是后端 PayProvider 认的字符串，传数字会导致策略为 null 报 500 -->
              <div class="uc-radios">
                <label><input v-model="payWay" type="radio" value="wechat_pay" />微信支付</label>
                <label><input v-model="payWay" type="radio" value="alipay" />支付宝</label>
              </div>
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="recharge">立即充值</button>
            <button class="u-btn" type="button" @click="showRecharge = false">取消</button>
          </div>
        </div>
      </div>
    </section>

    <!-- 明细 -->
    <section class="uc-card">
      <header class="uc-card__hd">
        <div class="uc-tabs">
          <button
            v-for="t in typeTabs"
            :key="t.value"
            type="button"
            class="uc-tabs__btn"
            :class="{ 'is-on': type === t.value }"
            @click="setType(t.value)"
          >
            {{ t.label }}
          </button>
        </div>
        <span class="uc-cnt">{{ list.length }} 条</span>
      </header>
      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="list.length" class="uc-table">
          <thead>
            <tr>
              <th>时间</th>
              <th>类型</th>
              <th>金额</th>
              <th>说明</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in list" :key="r.id">
              <td class="uc-num">{{ r.create_time }}</td>
              <td><span class="uc-badge" :class="Number(r.amount) >= 0 ? 'uc-badge--ok' : 'uc-badge--muted'">{{ r.type_txt || r.type }}</span></td>
              <td>
                <span class="bl-amt" :class="Number(r.amount) >= 0 ? 'is-in' : 'is-out'">
                  {{ Number(r.amount) >= 0 ? '+' : '' }}{{ money(r.amount) }}
                </span>
              </td>
              <td class="uc-muted">{{ r.remark || '-' }}</td>
            </tr>
          </tbody>
        </table>
        <div v-else class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="6" width="17" height="12.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="16.5" cy="14.2" r="1.1" fill="currentColor" /></svg>
          </span>
          <p>暂无余额记录</p>
        </div>
      </div>
      <footer v-if="lastPage > 1" class="uc-card__ft uc-pager">
        <Pagination :page="page" :last-page="lastPage" @change="go" />
      </footer>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
import { money } from '~/composables/useApi'
const route = useRoute()
const router = useRouter()
const page = computed(() => Number(route.query.page || 1))
const type = computed(() => Number(route.query.type || 0))
const list = ref<any[]>([])
const lastPage = ref(1)
const total = reactive({ balance: 0, rechargeAmount: 0, spendAmount: 0 })
const showRecharge = ref(false)
const amount = ref(100)
// payWay：当前选中的支付方式，值与下单页一致（wechat_pay/alipay），不能传数字
const payWay = ref('wechat_pay')
const quickAmounts = [100, 500, 1000, 5000]
const typeTabs = [
  { label: '全部', value: 0 },
  { label: '消费', value: 1 },
  { label: '充值', value: 2 }
]

async function load() {
  try {
    const t = await apiGet<any>('/api/balanceLog/getTotalInfo')
    Object.assign(total, t || {})
    const d = await apiGet<any>('/api/balanceLog/index', {
      page: page.value,
      limit: 20,
      type: type.value || undefined
    })
    const p = d.list || d
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
  } catch {
    list.value = []
  }
}
function setType(v: number) {
  router.push({ query: { type: v || undefined, page: undefined } })
}
// recharge：提交充值单；成功后按返回类型引导支付——URL 直接跳转，二维码弹提示扫码
async function recharge() {
  // 金额必须大于 0，否则拦截
  if (amount.value <= 0) return alert('请输入正确的充值金额')
  try {
    // 创建充值订单，接口返回支付所需数据（与下单接口同一套支付通道）
    const res = await apiPost('/api/balance/recharge', { amount: amount.value, pay_way: payWay.value })
    // 支付宝 PC 返回跳转 URL 字符串，直接整页跳去支付页
    if (typeof res === 'string' && /^https?:\/\//.test(res)) {
      window.location.href = res
      return
    }
    // 微信 PC 返回 code_url/qr_code，目前全站都是 alert 提示扫码（与下单页一致）
    if (res?.qr_code || res?.code_url) {
      alert('充值订单已创建，请用微信扫码完成支付')
    } else {
      alert('充值订单已创建，请完成支付')
    }
    // 收起充值表单并刷新余额/明细
    showRecharge.value = false
    await load()
  } catch (e: any) {
    // 后端报错时把原因提示出来
    alert(e?.message || '充值失败')
  }
}
function go(p: number) {
  router.push({ query: { ...route.query, page: p } })
}
useHead({ title: '我的余额 - 电子元器件之家' })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.bl-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}
.bl-stat {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 20px 22px;
}
.bl-stat__label {
  color: var(--c-label);
  font-size: 13px;
}
.bl-stat__num {
  color: var(--c-ink);
  font-size: 26.5px;
  font-weight: 700;
  line-height: 1;
}
.bl-stat:first-child .bl-stat__num {
  color: var(--c-price);
}
.bl-quick {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 10px;
}
.bl-amount {
  max-width: 240px;
}
.bl-amt {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.bl-amt.is-in {
  color: var(--c-green);
}
.bl-amt.is-out {
  color: var(--c-hot);
}

@media (max-width: 1100px) {
  .bl-stats {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
