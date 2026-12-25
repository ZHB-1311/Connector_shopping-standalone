<template>
  <div class="cart-detail-page">
    <div class="bar">
      <div class="container bar-div">首页 &gt;&gt; {{ pageName }}</div>
    </div>

    <!-- 报价单 / 样品单 / 采购单 切换（非购物车） -->
    <div v-if="cartType !== 1" class="container ct-tabs">
      <NuxtLink class="ct-tab" :class="{ 'is-on': cartType === 2 }" :to="{ path: '/cart', query: { type: 2 } }">报价单信息</NuxtLink>
      <NuxtLink class="ct-tab" :class="{ 'is-on': cartType === 3 }" :to="{ path: '/cart', query: { type: 3 } }">样品单信息</NuxtLink>
      <NuxtLink class="ct-tab" :class="{ 'is-on': cartType === 4 }" :to="{ path: '/cart', query: { type: 4 } }">采购单信息</NuxtLink>
      <button v-if="list.length" class="ct-delall" type="button" @click="clearAll">全部清空</button>
    </div>

    <div class="container ct-wrap">
      <div class="ct-main">
        <header class="ct-main__head">
          <h1 class="ct-main__ttl">
            {{ cartType === 1 ? '购物车' : '信息单' }}
            <span class="ct-count">{{ list.length }} 件商品</span>
          </h1>
          <div class="ct-main__acts">
            <label v-if="list.length" class="ct-checkall">
              <input v-model="all" type="checkbox" />
              <span>全选</span>
            </label>
            <button v-if="selected.length" class="ct-batch" type="button" @click="batchRemove">
              删除选中（{{ selected.length }}）
            </button>
            <NuxtLink class="ct-continue" to="/cate/cates">继续购物</NuxtLink>
          </div>
        </header>

        <div v-if="list.length" class="ct-list-head">
          <span class="ct-list-head__goods">商品信息</span>
          <span>单价</span>
          <span>数量</span>
          <span>总价</span>
        </div>

        <ul v-if="list.length" class="ct-list">
          <li v-for="c in list" :key="c.id" class="ct-card">
            <label class="ct-card__check">
              <input v-model="selected" type="checkbox" :value="c.id" />
            </label>

            <NuxtLink class="ct-card__pic" :to="`/goods/${c.goods_id}`">
              <img v-if="picOf(c)" :src="picOf(c)" :alt="c.title" @error="markFail(c.id)" />
              <span v-else class="ct-card__ph">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
              </span>
            </NuxtLink>

            <div class="ct-card__info">
              <NuxtLink class="ct-card__name" :to="`/goods/${c.goods_id}`" :title="c.title">{{ c.title }}</NuxtLink>
              <div class="ct-card__meta">
                <span class="ct-sku sku">{{ c.sku || '—' }}</span>
                <button v-if="c.sku" class="ct-copy" type="button" :title="copied === c.sku ? '已复制' : '复制料号'" @click="copySku(c.sku)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="M15 9V5.8A1.8 1.8 0 0 0 13.2 4H5.8A1.8 1.8 0 0 0 4 5.8v7.4A1.8 1.8 0 0 0 5.8 15H9" fill="none" stroke="currentColor" stroke-width="1.6" /></svg>
                  <span class="ct-copy__tip" :class="{ 'is-show': copied === c.sku }">复制成功</span>
                </button>
                <span v-if="c.pin" class="ct-tag">{{ c.pin }}</span>
                <span v-if="c.rule_text" class="ct-tag">{{ c.rule_text }}</span>
              </div>
            </div>

            <div class="ct-card__price" :class="{ 'ct-card__price--edit': cartType !== 1 }">
              <input v-if="cartType !== 1" class="ct-price-input num" type="number" min="0" step="0.01" :value="c.price"
                @change="onPriceInput(c, $event)" />
              <span v-else class="ct-price"><i>¥</i>{{ money(c.price) }}</span>
              <span class="ct-price__label">单价</span>
            </div>

            <div class="ct-card__qty">
              <div v-if="cartType === 1" class="ct-step">
                <button type="button" aria-label="减少" @click="changeNum(c, -1)">−</button>
                <input type="number" :value="c.goods_num" @change="onNumInput(c, $event)" />
                <button type="button" aria-label="增加" @click="changeNum(c, 1)">+</button>
              </div>
              <div v-else-if="cartType !== 1" class="ct-step">
                <button type="button" aria-label="减少" @click="onQtyStep(c, -1)">−</button>
                <input type="number" min="1" step="1" :value="c.goods_num" @change="onQtyInput(c, $event)" />
                <button type="button" aria-label="增加" @click="onQtyStep(c, 1)">+</button>
              </div>
              <span v-else class="ct-qty-ro num">{{ c.goods_num }}</span>
            </div>

            <div class="ct-card__total">
              <span class="ct-total num" :class="{ 'ct-total--info': cartType !== 1 }">¥{{ cartType === 1 ? money(roundPrice(c.price) * c.goods_num) : money1(roundPrice(c.price) * c.goods_num) }}</span>
            </div>

            <button class="ct-card__del" type="button" title="删除" @click="remove(c)">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5.4A1.4 1.4 0 0 1 11.4 4h1.2A1.4 1.4 0 0 1 14 5.4V7M7.5 7l.8 11.2A1.6 1.6 0 0 0 9.9 19.7h4.2a1.6 1.6 0 0 0 1.6-1.5L16.5 7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
              <span class="ct-card__del-tip">删除</span>
            </button>
          </li>
        </ul>

        <div v-else class="ct-empty">
          <span class="ct-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.2l2.3 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L21 7H6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /><circle cx="10" cy="20" r="1.4" fill="currentColor" /><circle cx="17.5" cy="20" r="1.4" fill="currentColor" /></svg>
          </span>
          <p>{{ cartType === 1 ? '购物车为空' : '信息单为空' }}</p>
          <NuxtLink class="ct-empty__btn" to="/cate/cates">去选购商品</NuxtLink>
        </div>
      </div>

      <aside v-if="cartType === 1" class="ct-side">
        <h2 class="ct-side__ttl">结算信息</h2>
        <div class="ct-side__row">
          <span class="ct-side__label">已选件数</span>
          <b class="ct-side__val num">{{ selectedCount }}</b>
        </div>
        <div class="ct-side__row">
          <span class="ct-side__label">累计金额</span>
          <b class="ct-side__amount num"><i>¥</i>{{ selectedTotal }}</b>
        </div>
        <button class="ct-side__btn" type="button" :disabled="!selected.length" @click="checkout">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="9.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M8 10.5V7.6a4 4 0 0 1 8 0v2.9" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
          安全结算
        </button>
        <p class="ct-side__note">已选 {{ selected.length }} / {{ list.length }} 件商品</p>
      </aside>

      <!-- 非购物车：报价单/样品单/采购单 信息填写 -->
      <aside v-else class="ct-side ct-side--info">
        <h2 class="ct-side__ttl">{{ pageName }}</h2>
        <div class="ct-side__row">
          <span class="ct-side__label">已选件数</span>
          <b class="ct-side__val num">{{ selectedCount }}</b>
        </div>
        <div class="ct-side__row">
          <span class="ct-side__label">累计金额</span>
          <b class="ct-side__amount num"><i>¥</i>{{ selectedTotal }}</b>
        </div>

        <div class="ct-form">
          <label class="ct-field">
            <span>公司名称</span>
            <input v-model="form.name" type="text" autocomplete="off" placeholder="输入公司名搜索或选择" @input="onCompanyInput" @focus="onCompanyFocus">
            <div v-if="companyHits.length" class="ct-field__hits">
              <a v-for="h in companyHits" :key="h.id" href="javascript:;" @click="pickHit(h)">{{ h.name }}</a>
            </div>
          </label>

          <label v-if="cartType === 4" class="ct-field">
            <span>订单编号</span>
            <input v-model="form.po" type="text">
          </label>

          <label class="ct-field">
            <span>{{ cartType === 3 ? '申请人' : '联系人' }}</span>
            <input v-model="form.username" type="text">
          </label>
          <label class="ct-field">
            <span>联系电话</span>
            <input v-model="form.tel" type="text">
          </label>
          <label class="ct-field">
            <span>传真电话</span>
            <input v-model="form.fax" type="text">
          </label>
          <label class="ct-field">
            <span>联系地址</span>
            <textarea v-model="form.address" rows="2" />
          </label>
          <label v-if="cartType !== 4" class="ct-field">
            <span>网络联系方式</span>
            <input v-model="form.po" type="text">
          </label>

          <template v-if="cartType === 2">
            <label class="ct-field">
              <span>交货地址</span>
              <textarea v-model="form.address1" rows="2" />
            </label>
            <label class="ct-field">
              <span>付款地址</span>
              <textarea v-model="form.address2" rows="2" />
            </label>
          </template>

          <template v-if="cartType === 4">
            <label class="ct-field">
              <span>税务选项</span>
              <select v-model="form.tax">
                <option value="">--请选择--</option>
                <option value="1">含13%增值税</option>
                <option value="2">未税</option>
                <option value="3">含税普通发票</option>
              </select>
            </label>
            <label class="ct-field">
              <span>付款选项</span>
              <select v-model="form.pay">
                <option value="">--请选择--</option>
                <option value="1">款到发货</option>
                <option value="2">货到验收合格后支付全款</option>
                <option value="3">合同生效后3天内预付70%，验收后7个工作日内付尾款</option>
                <option value="4">其他 月结30天</option>
                <option value="5">其他 月结60天</option>
              </select>
            </label>
            <label class="ct-field">
              <span>收货地址</span>
              <textarea v-model="form.address1" rows="2" />
            </label>
          </template>

          <div class="ct-tpl">
            <span>模板：</span>
            <label><input v-model="form.ctype" type="radio" :value="1"> 模板一</label>
            <label><input v-model="form.ctype" type="radio" :value="2"> 模板二</label>
          </div>
        </div>

        <button class="ct-side__btn" type="button" @click="generateExcel">生成{{ shortName }}</button>
        <p class="ct-side__note">共 {{ list.length }} 条，已选 {{ selected.length }} 条</p>
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('cart')
import { firstImage, money } from '~/composables/useApi'
definePageMeta({ middleware: 'auth' })
const route = useRoute()
const cartType = computed(() => Number(route.query.type || 1))
const pageName = computed(() => {
  if (cartType.value === 2) return '报价单信息'
  if (cartType.value === 3) return '样品单信息'
  if (cartType.value === 4) return '采购单信息'
  return '购物车'
})
const shortName = computed(() => (cartType.value === 2 ? '报价单' : cartType.value === 3 ? '样品单' : '采购单'))

/* 信息单表单 */
const form = reactive({
  name: '', po: '', username: '', tel: '', fax: '',
  address: '', address1: '', address2: '', tax: '', pay: '', ctype: 1
})
const companyHits = ref<any[]>([])
let companyTimer: ReturnType<typeof setTimeout> | null = null

function onCompanyInput() {
  if (companyTimer) clearTimeout(companyTimer)
  const kw = form.name.trim()
  companyTimer = setTimeout(() => searchCompany(kw), 300)
}
function onCompanyFocus() {
  if (!companyHits.value.length) searchCompany(form.name.trim())
}
async function searchCompany(kw: string) {
  try {
    const res: any = await $fetch('/index/cart/searchCartList', { params: { name: kw, type: cartType.value } })
    companyHits.value = res?.data || []
  } catch {
    companyHits.value = []
  }
}
function pickHit(h: any) {
  form.name = h.name || ''
  form.username = h.username || ''
  form.tel = h.tel || ''
  form.fax = h.fax || ''
  form.address = h.address || ''
  form.po = h.po || ''
  form.address1 = h.address1 || ''
  form.address2 = h.address2 || ''
  if (h.tax) form.tax = String(h.tax)
  if (h.pay) form.pay = String(h.pay)
  companyHits.value = []
}

/* 生成 Excel：走旧站 /index/cart/excel（依赖 session，先发一次带登录态的请求建立 session） */
async function generateExcel() {
  if (!import.meta.client) return
  try {
    await apiGet('/api/cart/list', { type: cartType.value, limit: 1 })
  } catch {
    /* ignore */
  }
  const p = new URLSearchParams()
  p.set('name', form.name)
  p.set('username', form.username)
  p.set('tel', form.tel)
  p.set('fax', form.fax)
  p.set('address', form.address)
  p.set('po', form.po)
  if (cartType.value === 2) {
    p.set('address1', form.address1)
    p.set('address2', form.address2)
  }
  if (cartType.value === 4) {
    p.set('tax', form.tax)
    p.set('pay', form.pay)
    p.set('address1', form.address1)
  }
  // 加时间戳避免浏览器缓存旧的 Excel
  p.set('_t', String(Date.now()))
  const url = `/index/cart/excel/type/${cartType.value}/ctype/${form.ctype}?${p.toString()}`
  window.open(url, '_blank')
}

async function clearAll() {
  if (!list.value.length) return
  if (!confirm('确认清空全部？')) return
  try {
    for (const c of [...list.value]) {
      await apiGet('/api/cart/remove', { id: c.id })
    }
    list.value = []
    selected.value = []
    await refreshCart()
  } catch (e: any) {
    alert(e?.message || '清空失败')
  }
}

watch(cartType, () => {
  selected.value = []
  load()
})
const { loggedIn } = useAuth()
const { refresh: refreshCart } = useCart()
const checkoutState = useState<any>('checkout', () => null)

const list = ref<any[]>([])
const selected = ref<number[]>([])
const failMap = ref<Record<number, boolean>>({})
const copied = ref<string>('')
let copyTimer: ReturnType<typeof setTimeout> | null = null

const all = computed({
  get: () => list.value.length > 0 && selected.value.length === list.value.length,
  set: (v: boolean) => {
    selected.value = v ? list.value.map((c) => c.id) : []
  }
})

const selectedRows = computed(() => list.value.filter((c) => selected.value.includes(c.id)))
const selectedCount = computed(() => selectedRows.value.reduce((s, c) => s + Number(c.goods_num || 0), 0))
// money1：金额四舍五入到一位小数，只用于信息单总价显示
function money1(n: any) {
  // 先乘 10 取整再除回，去掉浮点尾数
  const v = Math.round((Number(n) || 0) * 10) / 10
  // 固定一位小数输出，例如 19.2
  return v.toFixed(1)
}

// roundPrice：把单价四舍五入到 2 位再转成数字，让参与运算的单价与界面显示一致
function roundPrice(v: any): number {
  // money 返回 toFixed(2) 字符串，再转回数字才能用于乘法
  return Number(money(v))
}

const selectedTotal = computed(() => {
  // 逐行累加时先把单价舍入到 2 位，跟卡片上显示的单价口径一致
  const sum = selectedRows.value.reduce((s: number, c: any) => s + roundPrice(c.price) * Number(c.goods_num || 0), 0)
  // 信息单按一位小数，普通购物车仍按两位
  return cartType.value === 1 ? money(sum) : money1(sum)
})

function picOf(c: any): string {
  if (failMap.value[c.id]) return ''
  return firstImage(c.images) || ''
}
function markFail(id: number) {
  failMap.value[id] = true
}
async function copySku(sku: string) {
  if (!import.meta.client) return
  try {
    await navigator.clipboard.writeText(String(sku))
    copied.value = sku
    if (copyTimer) clearTimeout(copyTimer)
    copyTimer = setTimeout(() => (copied.value = ''), 1600)
  } catch {
    /* ignore */
  }
}

// load：逐页拉取当前单据类型的全部记录，避免只显示第一页 100 条导致「全选」漏项
async function load() {
  // 未登录时接口会返回登录错误，直接跳过请求
  if (!loggedIn.value) return
  // 先清空旧数据，防止切换 tab 时残留上一个类型的单据
  list.value = []
  // 记住本次加载的类型，切换 tab 后丢弃旧请求返回的数据
  const loadType = cartType.value
  // 每页固定 100 条，用后端返回的 last_page 判断是否还有下一页
  const pageSize = 100
  // 页码从第一页开始
  let page = 1
  // 总页数先按 1 页算，保证至少请求一次
  let lastPage = 1
  // 有请求失败就清空列表，避免显示半截数据
  try {
    // 还有未拉取的页就继续循环
    do {
      // 请求当前页数据，page 会作为 query 参数传给后端 paginate
      const d: any = await apiGet('/api/cart/list', { limit: pageSize, page, type: loadType })
      // 兼容两种返回结构：d.list 是旧结构，d 本身是分页对象
      const p = d.list || d
      // 用户已经切到别的 tab，旧请求的结果直接丢弃
      if (loadType !== cartType.value) return
      // 把本页数据追加到列表，不能覆盖前面已经拉到的页
      list.value.push(...(p?.data || []))
      // 用后端返回的总页数做循环边界，条数变了也不用改这里
      lastPage = Number(p?.last_page || 1)
      // 页码前进一页
      page += 1
      // 还没到最后一页就继续拉
    } while (page <= lastPage)
  } catch {
    // 请求失败时清空列表，避免显示半截旧数据
    list.value = []
  }
}

async function changeNum(c: any, delta: number) {
  const num = Math.max(1, c.goods_num + delta)
  c.goods_num = num
  try {
    await apiPost('/api/cart/changeNum', { id: c.id, num })
    await refreshCart()
  } catch (e: any) {
    alert(e?.message || '更新失败')
  }
}
async function onNumInput(c: any, e: any) {
  const num = Math.max(1, Number(e.target.value) || 1)
  c.goods_num = num
  try {
    await apiPost('/api/cart/changeNum', { id: c.id, num })
    await refreshCart()
  } catch {
    /* ignore */
  }
}

// saveInfoItem：前台 2/3/4 单据行改单价或数量时保存，小计按单价×数量重算
async function saveInfoItem(c: any, price: number, num: number) {
  // 发保存请求，带上行自己的类型，后端限定当前用户与对应单据
  await apiPost('/api/cart/updateInfoSheet', { id: c.id, price, num, type: c.type })
  // 成功后更新本地单价，界面立即反映新值
  c.price = price
  // 同步本地数量
  c.goods_num = num
  // 同步小计字段，保持与后端存储一致
  c.total_amount = price * num
  // 刷新全局购物车角标等状态
  await refreshCart()
}

// onPriceInput：单价输入框变化时触发，数量沿用当前行
async function onPriceInput(c: any, e: any) {
  // 取输入值并转数字，空串按 0 处理
  const price = Math.max(0, Number(e.target.value) || 0)
  // 数量沿用当前行的值
  const num = Number(c.goods_num) || 1
  // try/catch 避免保存失败时页面报错
  try {
    // 调用统一保存函数
    await saveInfoItem(c, price, num)
  } catch (e: any) {
    // 弹出后端返回的错误提示
    alert(e?.message || '保存失败')
  }
}

// onQtyInput：数量输入框变化时触发，单价沿用当前行
async function onQtyInput(c: any, e: any) {
  // 取输入值并转数字，至少为 1
  const num = Math.max(1, Number(e.target.value) || 1)
  // 单价沿用当前行的值
  const price = Number(c.price) || 0
  // try/catch 避免保存失败时页面报错
  try {
    // 调用统一保存函数
    await saveInfoItem(c, price, num)
  } catch (e: any) {
    // 弹出后端返回的错误提示
    alert(e?.message || '保存失败')
  }
}

// onQtyStep：信息单数量加减按钮点击时触发，按步长算出新数量并保存
async function onQtyStep(c: any, delta: number) {
  // 当前数量转数字，空值按 1 处理
  const current = Number(c.goods_num) || 1
  // 加上步长，且至少为 1
  const num = Math.max(1, current + delta)
  // 单价沿用当前行的值
  const price = Number(c.price) || 0
  // try/catch 避免保存失败时页面报错
  try {
    // 调用统一保存函数
    await saveInfoItem(c, price, num)
  } catch (e: any) {
    // 弹出后端返回的错误提示
    alert(e?.message || '保存失败')
  }
}
async function remove(c: any) {
  try {
    await apiGet('/api/cart/remove', { id: c.id })
    list.value = list.value.filter((x) => x.id !== c.id)
    selected.value = selected.value.filter((x) => x !== c.id)
    await refreshCart()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
async function batchRemove() {
  if (!selected.value.length) return
  if (!confirm('确认删除选中的商品？')) return
  try {
    for (const id of [...selected.value]) {
      await apiGet('/api/cart/remove', { id })
    }
    list.value = list.value.filter((x) => !selected.value.includes(x.id))
    selected.value = []
    await refreshCart()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
async function checkout() {
  const items = selectedRows.value.map((c) => ({
    id: c.goods_id,
    rule_id: c.rule_id || 0,
    num: c.goods_num,
    cart_id: c.id,
    pinname: c.pin || '',
    title: c.title,
    image: c.images,
    sku: c.sku,
    // 把舍入后的单价传给结算页，保证购物车与订单页显示口径一致
    price: roundPrice(c.price)
  }))
  if (!items.length) return
  checkoutState.value = items
  await navigateTo('/order')
}

useHead(() => ({ title: `${pageName.value} - 电子元器件之家` }))
onMounted(load)
onMounted(() => {
  /* SSR 首屏渲染的图片若在 hydration 前已加载失败，error 事件不会被 Vue 捕获 */
  const sweep = () => {
    list.value.forEach((c, i) => {
      const el = document.querySelectorAll<HTMLImageElement>('.ct-card__pic img')[i]
      if (el && el.complete && el.naturalWidth === 0) markFail(c.id)
    })
  }
  sweep()
  setTimeout(sweep, 1500)
  setTimeout(sweep, 4000)
})
</script>

<style scoped>
.cart-detail-page {
  padding-bottom: 40px;
}
.ct-wrap {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 20px;
  align-items: start;
  margin-top: 18px;
}
.ct-main {
  min-width: 0;
}

/* ---------- 顶部标题 ---------- */
.ct-main__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px 22px;
  margin-bottom: 16px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-main__ttl {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0;
  color: var(--c-ink-2);
  font-size: 20.5px;
  font-weight: 700;
}
.ct-count {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 12.5px;
  font-weight: 500;
}
.ct-main__acts {
  display: flex;
  align-items: center;
  gap: 16px;
}
.ct-checkall {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--c-muted);
  font-size: 14px;
  cursor: pointer;
}
.ct-batch {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-hot);
  font-size: 14px;
  cursor: pointer;
}
.ct-batch:hover {
  text-decoration: underline;
}
.ct-continue {
  color: var(--c-accent);
  font-size: 14px;
  text-decoration: none;
}
.ct-continue:hover {
  text-decoration: underline;
}

/* ---------- 商品卡片 ---------- */
.ct-list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.ct-list-head {
  display: grid;
  grid-template-columns: 24px 80px minmax(0, 1fr) 96px 116px 108px 44px;
  align-items: center;
  gap: 16px;
  margin-bottom: 10px;
  padding: 0 20px;
  color: var(--c-label);
  font-size: 12.5px;
}
.ct-list-head__goods {
  grid-column: 1 / 4;
}
.ct-list-head > span:nth-child(2) {
  grid-column: 4;
  text-align: right;
}
.ct-list-head > span:nth-child(3) {
  grid-column: 5;
  text-align: center;
}
.ct-list-head > span:nth-child(4) {
  grid-column: 6;
  text-align: right;
}
.ct-card {
  display: grid;
  grid-template-columns: 24px 80px minmax(0, 1fr) 96px 116px 108px 44px;
  align-items: center;
  gap: 16px;
  padding: 16px 20px;
  margin-bottom: 12px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
  transition: box-shadow 0.24s ease, transform 0.24s ease;
}
.ct-card:hover {
  box-shadow: 0 8px 26px rgba(0, 0, 0, 0.06);
  transform: translateY(-2px);
}
.ct-card__check {
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.ct-card__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 80px;
  height: 80px;
  overflow: hidden;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.ct-card__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ct-card__ph {
  display: inline-flex;
  width: 34px;
  height: 34px;
  color: var(--c-line);
}
.ct-card__ph svg {
  width: 100%;
  height: 100%;
}
.ct-card__info {
  min-width: 0;
}
.ct-card__name {
  display: -webkit-box;
  overflow: hidden;
  margin-bottom: 8px;
  color: var(--c-ink-2);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.45;
  text-decoration: none;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}
.ct-card__name:hover {
  color: var(--c-accent);
}
.ct-card__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.ct-sku {
  font-size: 13px;
}
.ct-copy {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-line);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-copy svg {
  width: 13px;
  height: 13px;
}
.ct-copy:hover {
  background: var(--c-line);
  color: var(--c-muted);
}
.ct-copy__tip {
  position: absolute;
  bottom: calc(100% + 6px);
  left: 50%;
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: rgba(15, 23, 42, 0.88);
  color: #fff;
  font-size: 11.5px;
  white-space: nowrap;
  opacity: 0;
  transform: translate(-50%, 4px);
  pointer-events: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-copy__tip.is-show {
  opacity: 1;
  transform: translate(-50%, 0);
}
.ct-tag {
  padding: 1px 8px;
  border-radius: var(--r-xs);
  background: var(--c-line-2);
  color: var(--c-label);
  font-size: 12px;
}
.ct-card__price {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
}
.ct-card__price--edit {
  flex-direction: row;
  align-items: center;
  justify-content: flex-end;
  gap: 4px;
}
.ct-price {
  color: var(--c-price);
  font-size: 18.5px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.ct-price i {
  margin-right: 1px;
  font-size: 11.5px;
  font-style: normal;
  font-weight: 600;
}
.ct-price__label {
  color: var(--c-label);
  font-size: 11.5px;
}
.ct-price-input,
.ct-qty-input {
  width: 76px;
  height: 30px;
  padding: 0 6px;
  border: 1px solid transparent;
  border-radius: var(--r-xs);
  outline: 0;
  background: transparent;
  color: var(--c-price);
  font-size: 15px;
  font-weight: 600;
  text-align: right;
  font-variant-numeric: tabular-nums;
  -moz-appearance: textfield;
  appearance: textfield;
}
.ct-price-input:hover,
.ct-price-input:focus,
.ct-qty-input:hover,
.ct-qty-input:focus {
  border-color: var(--c-line);
  background: #fff;
}
.ct-price-input {
  width: 64px;
}
.ct-qty-input {
  width: 56px;
  text-align: center;
  color: var(--c-ink-2);
}
.ct-price-input::-webkit-outer-spin-button,
.ct-price-input::-webkit-inner-spin-button,
.ct-qty-input::-webkit-outer-spin-button,
.ct-qty-input::-webkit-inner-spin-button {
  margin: 0;
  -webkit-appearance: none;
}
.ct-card__qty {
  display: flex;
  justify-content: flex-end;
}
.ct-step {
  display: inline-flex;
  align-items: center;
  height: 34px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  overflow: hidden;
}
.ct-step button {
  width: 32px;
  height: 100%;
  border: 0;
  background: transparent;
  color: var(--c-muted);
  font-size: 15.5px;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-step button:hover {
  background: var(--c-line-2);
  color: var(--c-accent);
}
.ct-step input {
  width: 46px;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: 14.5px;
  font-weight: 600;
  text-align: center;
  font-variant-numeric: tabular-nums;
  -moz-appearance: textfield;
  appearance: textfield;
}
.ct-step input::-webkit-outer-spin-button,
.ct-step input::-webkit-inner-spin-button {
  margin: 0;
  -webkit-appearance: none;
}
.ct-qty-ro {
  color: var(--c-muted);
  font-size: 14.5px;
}
.ct-card__total {
  text-align: right;
}
.ct-total {
  color: var(--c-ink-2);
  font-size: 16.5px;
  font-weight: 700;
}
.ct-total--info {
  color: #e11d48;
  font-size: 19px;
}
.ct-card__del {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-line);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-card__del svg {
  width: 17px;
  height: 17px;
}
.ct-card:hover .ct-card__del {
  color: var(--c-label);
}
.ct-card__del:hover {
  background: var(--c-hot-soft);
  color: var(--c-hot);
}
.ct-card__del-tip {
  position: absolute;
  bottom: calc(100% + 6px);
  left: 50%;
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: rgba(15, 23, 42, 0.88);
  color: #fff;
  font-size: 11.5px;
  white-space: nowrap;
  opacity: 0;
  transform: translate(-50%, 4px);
  pointer-events: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-card__del:hover .ct-card__del-tip {
  opacity: 1;
  transform: translate(-50%, 0);
}

/* ---------- 空态 ---------- */
.ct-empty {
  padding: 80px 0;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  text-align: center;
}
.ct-empty__ico {
  display: inline-flex;
  width: 46px;
  height: 46px;
  margin-bottom: 12px;
  color: var(--c-line);
}
.ct-empty__ico svg {
  width: 100%;
  height: 100%;
}
.ct-empty p {
  margin: 0 0 16px;
  color: var(--c-label);
  font-size: 14.5px;
}
.ct-empty__btn {
  display: inline-block;
  height: 38px;
  padding: 0 26px;
  border-radius: var(--r-pill);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  font-size: 14.5px;
  font-weight: 600;
  line-height: 38px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(0, 148, 232, 0.28);
}

/* ---------- 结算舱 ---------- */
.ct-side {
  position: sticky;
  top: 20px;
  padding: 22px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-side__ttl {
  margin: 0 0 18px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line);
  color: var(--c-ink-2);
  font-size: 16.5px;
  font-weight: 700;
}
.ct-side__row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 14px;
}
.ct-side__label {
  color: var(--c-label);
  font-size: 14px;
}
.ct-side__val {
  color: var(--c-ink-2);
  font-size: 16.5px;
  font-weight: 700;
}
.ct-side__amount {
  color: var(--c-price);
  font-size: 26.5px;
  font-weight: 700;
}
.ct-side__amount i {
  margin-right: 2px;
  font-size: 14.5px;
  font-style: normal;
}
.ct-side__btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  width: 100%;
  height: 48px;
  margin-top: 6px;
  border: 0;
  border-radius: var(--r-lg);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  font-size: 15.5px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 8px 20px rgba(0, 148, 232, 0.3);
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-side__btn svg {
  width: 17px;
  height: 17px;
}
.ct-side__btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 26px rgba(0, 148, 232, 0.4);
}
.ct-side__btn:disabled {
  background: var(--c-line);
  box-shadow: none;
  cursor: not-allowed;
}
.ct-side__note {
  margin: 12px 0 0;
  color: var(--c-label);
  font-size: 12.5px;
  text-align: center;
}

@media (max-width: 1400px) {
  .ct-wrap {
    grid-template-columns: minmax(0, 1fr);
  }
  .ct-side {
    position: static;
  }
}
@media (max-width: 900px) {
  .ct-list-head {
    display: none;
  }
  .ct-card {
    grid-template-columns: 24px 64px minmax(0, 1fr) 44px;
    row-gap: 10px;
  }
  .ct-card__pic {
    width: 64px;
    height: 64px;
  }
  .ct-card__price,
  .ct-card__qty,
  .ct-card__total {
    grid-column: 3 / 4;
    align-items: flex-start;
    justify-content: flex-start;
    text-align: left;
  }
  .ct-card__del {
    grid-column: 4 / 5;
    grid-row: 1 / 2;
  }
}

/* ---------- 报价单/样品单/采购单：切换标签 + 信息表单 ---------- */
.ct-tabs {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 14px;
  padding: 8px 12px;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.ct-tab {
  padding: 7px 16px;
  border-radius: var(--r-pill);
  color: var(--c-muted);
  font-size: 14px;
  text-decoration: none;
  transition: background 0.18s ease, color 0.18s ease;
}
.ct-tab:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-tab.is-on {
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.ct-delall {
  margin-left: auto;
  padding: 6px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted);
  font-size: 13px;
  cursor: pointer;
  transition: border-color 0.18s ease, color 0.18s ease;
}
.ct-delall:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

.ct-side--info {
  display: block;
}
.ct-form {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 14px 0;
  padding: 12px 0;
  border-top: 1px solid var(--c-line-2);
  border-bottom: 1px solid var(--c-line-2);
}
.ct-field {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.ct-field > span {
  color: var(--c-muted);
  font-size: 13px;
}
.ct-field input,
.ct-field select,
.ct-field textarea {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
  outline: 0;
  transition: border-color 0.18s ease;
}
.ct-field input:focus,
.ct-field select:focus,
.ct-field textarea:focus {
  border-color: var(--c-accent);
}
.ct-field textarea {
  resize: vertical;
}
.ct-field__hits {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  z-index: 30;
  max-height: 180px;
  overflow-y: auto;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
}
.ct-field__hits a {
  display: block;
  padding: 8px 10px;
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
}
.ct-field__hits a:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-tpl {
  display: flex;
  align-items: center;
  gap: 14px;
  color: var(--c-muted);
  font-size: 13.5px;
}
.ct-tpl label {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  cursor: pointer;
}

@media (max-width: 900px) {
  .ct-tabs {
    flex-wrap: wrap;
  }
  .ct-delall {
    margin-left: 0;
  }
}
</style>
