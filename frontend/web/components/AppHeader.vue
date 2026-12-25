<template>
  <!-- 顶部通栏广告 -->
  <template v-if="variant === 'index' && top && Number(top.status) === 1 && !topClosed">
    <div class="full" :style="{ background: `url(${topSrc}) no-repeat` }">
      <div class="container rep">
        <span class="close" @click="topClosed = true"><i class="layui-icon">&#x1006;</i></span>
      </div>
    </div>
    <div class="clear"></div>
  </template>

  <!-- 顶部信息条 -->
  <div class="hd-top" :class="{ 'all-top-header': variant === 'user' }">
    <div class="container hd-top__inner">
      <ul class="hd-top__left">
        <li class="hd-top__welcome">
          <!-- 商城 → 个人中心：点击昵称新开窗口进入用户中心 -->
          <template v-if="loggedIn">你好，<NuxtLink class="hd-top__link hd-top__me" to="/user" target="_blank" rel="noopener">{{ user?.nickname || user?.name }}</NuxtLink></template>
          <template v-else>您好，欢迎来到电子元器件之家！</template>
        </li>
        <template v-if="loggedIn">
          <li><a class="hd-top__link" href="javascript:;" @click="onLogout">退出</a></li>
        </template>
        <template v-else>
          <li><NuxtLink class="hd-top__link hd-top__link--primary" :to="loginTo">登录</NuxtLink></li>
          <li class="hd-top__sep">|</li>
          <li><NuxtLink class="hd-top__link" :to="registerTo">注册</NuxtLink></li>
        </template>
      </ul>

      <ul class="hd-top__right">
        <li><NuxtLink class="hd-top__link" :to="orderTo">我的订单</NuxtLink></li>
        <li class="hd-top__lnx" @mouseenter="openLnx" @mouseleave="closeLnx">
          <span class="hd-top__link">
            供应商合作
            <svg class="hd-caret" :class="{ 'is-open': lnxOpen }" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9.5 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          <!-- 弹层顶部留出 10px 透明「桥」，鼠标移向弹层时不会掉进空隙导致收起 -->
          <div class="hd-top__drop" :class="{ 'is-open': lnxOpen }">
            <div class="hd-top__dropcard">
              <NuxtLink class="hd-top__dropitem" to="/apply" target="_blank">
                <b class="hd-top__dropico">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5 5.6 4.5h12.8L20 9.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /><path d="M4 9.5h16v9.2a1.3 1.3 0 0 1-1.3 1.3H5.3A1.3 1.3 0 0 1 4 18.7z" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M9.5 20v-5.6h5V20" fill="none" stroke="currentColor" stroke-width="1.7" /></svg>
                </b>
                <span class="hd-top__droptxt">
                  <em>商家入驻</em>
                  <i>提交资料，开通供应商账号</i>
                </span>
              </NuxtLink>
              <a class="hd-top__dropitem" href="/merchant/#/login" target="_blank">
                <b class="hd-top__dropico">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="9.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.7" /><path d="M8 10.5V7.6a4 4 0 0 1 8 0v2.9" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                </b>
                <span class="hd-top__droptxt">
                  <em>供应商登录</em>
                  <i>进入供应商中心后台</i>
                </span>
              </a>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </div>

  <header v-if="variant === 'index'" class="header-area hd">
    <!-- 第一层：Logo + 搜索 + 操作区 -->
    <div class="hd__bar">
      <div class="container hd__barinner">
        <NuxtLink class="hd__logo" to="/" aria-label="电子元器件之家">
          <img alt="电子元器件之家" :src="img('logo.png')" />
        </NuxtLink>

        <div class="hd__search">
          <form class="hd-search" :class="{ 'is-focus': searchFocus }" @submit.prevent="onSearch">
            <span class="hd-search__ico" aria-hidden="true">
              <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
            </span>
            <input
              v-model="kw"
              class="hd-search__input"
              id="search-input"
              type="text"
              autocomplete="off"
              placeholder="请输入名称 / 型号 / SKU / 替代型号"
              @focus="searchFocus = true"
              @blur="searchFocus = false"
            />
            <button class="hd-search__btn" type="submit" aria-label="搜索">
              <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="2.2" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
              <span>搜索</span>
            </button>
          </form>

          <div class="hd-hot" v-if="hotPills.length">
            <span class="hd-hot__label">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c3.9 0 6.5-2.6 6.5-6.2 0-2.5-1.4-4.4-2.6-5.9-1.1-1.4-2.1-2.6-2.1-4.3 0-.9.3-1.7.8-2.4-3.1.7-5.6 3-5.6 6 0 1.2.3 2.1.8 2.9-1 .2-2-.5-2.6-1.4-.7 1.1-1.1 2.4-1.1 3.8C5.9 19.1 8.3 22 12 22Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
              热门
            </span>
            <NuxtLink
              v-for="h in hotPills"
              :key="h.id"
              class="hd-hot__pill"
              :to="h.to"
              target="_blank"
            >{{ h.word }}</NuxtLink>
          </div>
        </div>

        <div class="hd__actions">
          <NuxtLink class="hd-ghost" to="/bom">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15.5V4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /><path d="m7.5 8.5 4.5-4.5 4.5 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /><path d="M4.5 15v3.2A1.8 1.8 0 0 0 6.3 20h11.4a1.8 1.8 0 0 0 1.8-1.8V15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
            <span>上传 BOM</span>
          </NuxtLink>

          <div class="hd-cart cartbox" @mouseenter="openCart" @mouseleave="closeCart">
            <button class="hd-ghost hd-ghost--cart" type="button" @click="navigateTo('/cart')">
              <span class="hd-cart__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.2l2.3 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L21 7H6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /><circle cx="10" cy="20" r="1.5" fill="currentColor" /><circle cx="17.5" cy="20" r="1.5" fill="currentColor" /></svg>
                <span v-show="cartCount > 0" class="hd-cart__badge">{{ cartCount }}</span>
              </span>
              <span>购物车</span>
            </button>

            <div class="cart-preview" :class="{ active: cartOpen }">
              <template v-if="cartList.length">
                <header class="cp-head">
                  <h3>购物车<span class="cp-head__cnt">{{ cartCount }} 件</span></h3>
                  <NuxtLink class="cp-head__more" to="/cart">查看全部</NuxtLink>
                </header>

                <ul class="cp-list">
                  <li v-for="c in cartList" :key="c.id" class="cp-item">
                    <NuxtLink class="cp-item__pic" :to="`/goods/${c.goods_id}`">
                      <img v-if="cpImg(c)" :src="cpImg(c)" :alt="c.title" @error="cpFail(c.id)" />
                      <span v-else class="cp-item__ph">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                      </span>
                    </NuxtLink>

                    <div class="cp-item__info">
                      <NuxtLink class="cp-item__name" :to="`/goods/${c.goods_id}`" :title="c.title">{{ c.title }}</NuxtLink>
                      <span class="cp-item__sku sku">{{ c.sku || '—' }}</span>
                    </div>

                    <div class="cp-item__right">
                      <span class="cp-item__price"><i>¥</i>{{ money(c.price) }}</span>
                      <span class="cp-item__num num">× {{ c.goods_num }}</span>
                    </div>

                    <button class="cp-item__del" type="button" title="删除" @click.stop="removeCart(c)">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V5.4A1.4 1.4 0 0 1 11.4 4h1.2A1.4 1.4 0 0 1 14 5.4V7M7.5 7l.8 11.2A1.6 1.6 0 0 0 9.9 19.7h4.2a1.6 1.6 0 0 0 1.6-1.5L16.5 7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                  </li>
                </ul>

                <footer class="cp-foot">
                  <span class="cp-foot__label">合计</span>
                  <span class="cp-foot__amount num"><i>¥</i>{{ money(cartAmount) }}</span>
                  <NuxtLink class="cp-foot__btn" to="/cart">去结算</NuxtLink>
                </footer>
              </template>

              <div v-else class="cp-empty">
                <span class="cp-empty__ico">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.2l2.3 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L21 7H6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /><circle cx="10" cy="20" r="1.4" fill="currentColor" /><circle cx="17.5" cy="20" r="1.4" fill="currentColor" /></svg>
                </span>
                <p>购物车中还没有商品</p>
                <NuxtLink class="cp-empty__btn" to="/cate/cates">去逛逛</NuxtLink>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 第二层：导航栏 -->
    <nav class="hd__nav">
      <div class="container hd__navinner">
        <ul class="hd-nav">
          <li>
            <NuxtLink class="hd-cats" to="/cate/cates" @click="notifyCatesReset">
              <svg class="hd-cats__burger" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
              <span>全部产品分类</span>
            </NuxtLink>
          </li>
          <li v-for="n in navItems" :key="n.to">
            <NuxtLink class="hd-nav__link" :class="{ 'is-active': isActive(n) }" :to="n.to" @click="notifyCatesReset">
              <template v-if="n.hot">
                <svg class="hd-nav__flame" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c3.9 0 6.5-2.6 6.5-6.2 0-2.5-1.4-4.4-2.6-5.9-1.1-1.4-2.1-2.6-2.1-4.3 0-.9.3-1.7.8-2.4-3.1.7-5.6 3-5.6 6 0 1.2.3 2.1.8 2.9-1 .2-2-.5-2.6-1.4-.7 1.1-1.1 2.4-1.1 3.8C5.9 19.1 8.3 22 12 22Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /></svg>
                <em class="hd-nav__hot">{{ n.label }}</em>
              </template>
              <template v-else>{{ n.label }}</template>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </nav>
  </header>
</template>

<script setup lang="ts">
import { firstImage, money } from '~/composables/useApi'

const props = withDefaults(defineProps<{ variant?: 'index' | 'user' }>(), { variant: 'index' })

const router = useRouter()
const route = useRoute()
const { loggedIn, user, logout } = useAuth()
const { count: cartCount, amount: cartAmount, refresh: refreshCart } = useCart()
const { hotlist, top, load } = useSite()

const kw = ref('')
const topClosed = ref(false)
/* 顶部通栏图片：数据库 /storage 图片加载失败时替换为本地兜底通栏，避免顶部出现空白条 */
const TOP_FALLBACK = '/statics/home/default/image/home/top-banner.jpg'
const topSrc = ref('')
watch(
  () => String(top.value?.pic_url || '').trim(),
  (url) => {
    if (!url) {
      topSrc.value = Number(top.value?.status) === 1 ? TOP_FALLBACK : ''
      return
    }
    topSrc.value = url
    if (import.meta.client) {
      const probe = new Image()
      probe.onerror = () => {
        if (topSrc.value === url) topSrc.value = TOP_FALLBACK
      }
      probe.src = url
    }
  },
  { immediate: true }
)
const lnxOpen = ref(false)
const searchFocus = ref(false)
const cartOpen = ref(false)
/* 鼠标移到按钮与弹窗之间的空隙时不要立刻关闭：延迟 200ms，且中途移回即取消 */
let cartTimer: ReturnType<typeof setTimeout> | null = null
function openCart() {
  if (cartTimer) {
    clearTimeout(cartTimer)
    cartTimer = null
  }
  cartOpen.value = true
  // 每次展开都重新拉取购物车，避免「加入购物车后需刷新网页才显示」
  loadCart()
}
function closeCart() {
  if (cartTimer) clearTimeout(cartTimer)
  cartTimer = setTimeout(() => {
    cartOpen.value = false
    cartTimer = null
  }, 200)
}
onUnmounted(() => {
  if (cartTimer) clearTimeout(cartTimer)
})
const cartList = ref<any[]>([])
/* 供应商合作弹层：进入立即展开，离开延迟 180ms 收起。
   原来的问题是触发区只有文字本身（li 高度仅 18px），弹层 top:28px 与 li 底部之间有约 10px 空隙，
   鼠标移向弹层时先触发 mouseleave 就收起了。现在弹层自带上边距作桥 + 延迟收起，双重兜底。 */
let lnxTimer: ReturnType<typeof setTimeout> | null = null
function openLnx() {
  if (lnxTimer) {
    clearTimeout(lnxTimer)
    lnxTimer = null
  }
  lnxOpen.value = true
}
function closeLnx() {
  if (lnxTimer) clearTimeout(lnxTimer)
  lnxTimer = setTimeout(() => {
    lnxOpen.value = false
    lnxTimer = null
  }, 180)
}
onUnmounted(() => {
  if (lnxTimer) clearTimeout(lnxTimer)
})
const cpImgFail = ref<Record<number, boolean>>({})
function cpImg(c: any): string {
  if (cpImgFail.value[c.id]) return ''
  return firstImage(c?.images) || ''
}
function cpFail(id: number) {
  cpImgFail.value[id] = true
}
const img = (n: string) => `/statics/home/default/image/${n}`

/* 热门搜索词：后台配置的 url 可能是旧域名，这里归一化到当前站点路由；
   同时过滤掉 word 为空的条目（旧站会渲染出空胶囊）。 */
const hotPills = computed(() =>
  (hotlist.value || [])
    .filter((h: any) => String(h.word || '').trim())
    .map((h: any) => ({ id: h.id, word: String(h.word).trim(), to: hotLink(h) }))
)
function hotLink(h: any): string {
  const raw = String(h.url || '').trim()
  const word = String(h.word || '').trim()
  if (raw) {
    // 优惠券：旧站 /index/coupon.html → 新站 /coupon
    if (/coupon/i.test(raw)) return '/coupon'
    // 商品详情：旧站 /index/goods/detail/?id=2818 → 新站 /goods/2818
    const m = raw.match(/[?&]id=(\d+)/)
    if (m && /goods|detail/i.test(raw)) return `/goods/${m[1]}`
    // 已是站内相对路径则原样沿用
    if (raw.startsWith('/') && !raw.startsWith('//')) return raw
  }
  return `/search?keyword=${encodeURIComponent(word)}`
}

/* 导航顺序：产品目录 → … → 积分商城 → 新闻资讯 → 热销品牌->行业期刊 → 品牌专区
   行业期刊/品牌专区仅 管理员(group_id=1) / 运维(2) 可见，与页面 staff 中间件同口径 */
const allNavItems = [
  { label: '产品目录', to: '/cate/cates' },
  { label: '促销产品', to: '/seckill' },
  { label: '宣传栏', to: '/promo' },
  { label: '替代型号', to: '/replace' },
  { label: '供应求购', to: '/market' },
  { label: 'BOM优化配单', to: '/bom' },
  { label: '积分商城', to: '/integral' },
  { label: '新闻资讯', to: '/article' },
  { label: '热销品牌', to: '/store/type' },
  { label: '行业期刊', to: '/journal', staff: true },
  { label: '品牌专区', to: '/store', staff: true }
]
const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))
const navItems = computed(() => allNavItems.filter((n) => !n.staff || isStaff.value))

// activeTo：在所有命中的导航项里取路径最长（最具体）的一条，避免「热销品牌 /store/type」同时点亮「品牌专区 /store」
const activeTo = computed(() => {
  const p = route.path
  let hit = ''
  for (const n of navItems.value) {
    if ((p === n.to || p.startsWith(`${n.to}/`)) && n.to.length > hit.length) hit = n.to
  }
  return hit
})
// isActive：只给 activeTo 对应的那一项加高亮，其余同级菜单不再连带点亮
function isActive(n: { to: string }) {
  return n.to === activeTo.value
}

// notifyCatesReset：点导航「产品目录 / 全部产品分类」时派发重置事件；只在已站在分类索引页时派发，从别的页面点进来新页面本来就是空筛选
function notifyCatesReset() {
  // 服务端没有 window，且服务端也不会有点击事件，直接返回
  if (!import.meta.client) return
  // 当前不在分类索引页就不需要通知，新打开的页面默认就是无筛选状态
  if (route.path !== '/cate/cates') return
  // 派发自定义事件，cates.vue 里监听后会清空搜索词与定位状态
  window.dispatchEvent(new CustomEvent('cates:reset'))
}

/* 登录/注册后回跳到「登录前所在的页面」 */
const AUTH_PAGES = ['/login', '/register']
const backTo = computed(() => {
  const full = route.fullPath
  if (AUTH_PAGES.includes(route.path)) return '/user'
  if (!full.startsWith('/') || full.startsWith('//')) return '/user'
  return full
})
const loginTo = computed(() => `/login?redirect=${encodeURIComponent(backTo.value)}`)
const registerTo = computed(() => `/register?redirect=${encodeURIComponent(backTo.value)}`)
const orderTo = computed(() =>
  loggedIn.value ? '/user/order' : `/login?redirect=${encodeURIComponent('/user/order')}`
)

function onSearch() {
  router.push({ path: '/search', query: { keyword: kw.value.trim() } })
}
function onLogout() {
  logout('/')
}
async function loadCart() {
  if (!loggedIn.value) return
  try {
    const d: any = await apiGet('/api/cart/list', { limit: 10 })
    cartList.value = d?.data || []
  } catch {
    cartList.value = []
  }
}
async function removeCart(c: any) {
  try {
    await apiPost('/api/cart/remove', { id: c.id })
    cartList.value = cartList.value.filter((x) => x.id !== c.id)
    refreshCart()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}

onMounted(async () => {
  await load()
  await refreshCart()
  await loadCart()
})
</script>

<style scoped>
/* ==================== 三段式轻盈 Header ==================== */
/* 复用全局设计令牌，避免 Header 自成一套配色（减少割裂感） */
.hd {
  --hd-ink: var(--c-ink);
  --hd-text: #334155;
  --hd-muted: var(--c-muted);
  --hd-line: var(--c-line);
  --hd-accent: var(--c-accent);
  --hd-soft: var(--c-line-2);
  background: #fff;
}

/* ---------- 顶部信息条 ---------- */
.hd-top {
  height: 20px;
  background: var(--c-bg);
  border-bottom: 1px solid var(--hd-line);
  font-size: 12.5px;
  color: var(--hd-muted);
}
.hd-top__inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  height: 20px;
}
.hd-top__left,
.hd-top__right {
  display: flex;
  align-items: center;
  gap: 14px;
  margin: 0;
  padding: 0;
  list-style: none;
  white-space: nowrap;
}
.hd-top__left {
  min-width: 0;
  overflow: hidden;
}
.hd-top__welcome {
  overflow: hidden;
  text-overflow: ellipsis;
}
.hd-top__sep {
  color: var(--c-label);
}
.hd-top__link {
  color: var(--hd-muted);
  text-decoration: none;
  transition: color 0.2s ease;
}
.hd-top__link:hover {
  color: var(--hd-accent);
}
.hd-top__link--primary {
  color: var(--hd-accent);
  font-weight: 600;
}
/* 欢迎语中的昵称：点击新开窗口进入个人中心 */
.hd-top__me {
  color: var(--hd-ink);
  font-weight: 600;
}
.hd-caret {
  display: inline-block;
  width: 12px;
  height: 12px;
  vertical-align: -1px;
  transition: transform 0.22s ease;
}
.hd-caret.is-open {
  transform: rotate(180deg);
}

.hd-top__lnx {
  position: relative;
  /* 加大触发区：li 原本只有文字高度（约 18px），鼠标很难停准 */
  padding: 3px 0;
  margin: -3px 0;
}
.hd-top__lnx .hd-top__link {
  cursor: pointer;
}
.hd-top__drop {
  position: absolute;
  top: 100%;
  left: 50%;
  z-index: 1000;
  /* 顶部 10px 透明区把「文字 → 弹层」的空隙一起纳入热区，鼠标经过不会掉出 hover */
  padding-top: 10px;
  transform: translateX(-50%);
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.2s ease, visibility 0.2s;
}
.hd-top__drop.is-open {
  opacity: 1;
  visibility: visible;
}
.hd-top__dropcard {
  width: 232px;
  padding: 8px;
  border: 1px solid var(--hd-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
}
.hd-top__dropitem {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 10px;
  border-radius: var(--r-sm);
  color: var(--hd-ink);
  text-decoration: none;
  transition: background 0.18s ease, color 0.18s ease;
}
.hd-top__dropitem + .hd-top__dropitem {
  margin-top: 2px;
}
.hd-top__dropitem:hover {
  background: var(--c-accent-soft);
}
.hd-top__dropico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 32px;
  height: 32px;
  border-radius: var(--r-sm);
  background: var(--c-accent-soft);
  color: var(--hd-accent);
  font-weight: 400;
  transition: background 0.18s ease, color 0.18s ease;
}
.hd-top__dropico svg {
  width: 17px;
  height: 17px;
}
.hd-top__dropitem:hover .hd-top__dropico {
  background: var(--hd-accent);
  color: #fff;
}
.hd-top__droptxt {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.hd-top__droptxt em {
  color: var(--hd-ink);
  font-size: 14px;
  font-style: normal;
  font-weight: 600;
}
.hd-top__dropitem:hover .hd-top__droptxt em {
  color: var(--hd-accent);
}
.hd-top__droptxt i {
  color: var(--c-label);
  font-size: 12px;
  font-style: normal;
  white-space: nowrap;
}

/* ---------- 第一层 ---------- */
.hd__bar {
  background: #fff;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
}
.hd__barinner {
  display: flex;
  align-items: center;
  gap: 40px;
  padding-top: 20px;
  padding-bottom: 20px;
}
.hd__logo {
  flex: 0 0 auto;
  display: block;
  text-decoration: none;
}
.hd__logo img {
  display: block;
  width: 226px;
  height: auto;
}

/* 搜索区（主角） */
.hd__search {
  flex: 1 1 auto;
  min-width: 0;
  max-width: 62%;
}
.hd-search {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 48px;
  padding: 0 5px 0 18px;
  border: 1.5px solid var(--hd-line);
  border-radius: var(--r-pill);
  background: #fff;
  box-shadow: 0 1px 2px rgba(11, 31, 51, 0.04);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.hd-search:hover {
  border-color: #bcd6f0;
}
.hd-search__ico {
  flex: 0 0 auto;
  display: inline-flex;
  width: 18px;
  height: 18px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.hd-search.is-focus .hd-search__ico {
  color: var(--hd-accent);
}
/* 聚焦态只高亮整个胶囊（描边 + 柔和光环）。输入框自身必须清掉 outline 和 box-shadow：
   全局 token-bridge.css:355 的 `.site input:focus{box-shadow:0 0 0 3px var(--c-accent-soft)}`
   会贴着 input 的矩形边界画一圈 3px 浅蓝光环，正好顶到右侧搜索按钮，看起来像两个控件硬拼在一起。 */
.hd-search.is-focus {
  border-color: var(--hd-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.12);
}
.hd-search .hd-search__input:focus,
.hd-search .hd-search__input:focus-visible {
  outline: none;
  box-shadow: none;
}
.hd-search__ico svg {
  width: 100%;
  height: 100%;
  display: block;
}
.hd-search__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  border: 0;
  background: transparent;
  color: var(--hd-ink);
  font-family: inherit;
  font-size: 15px;
  outline: none;
}
.hd-search__input::placeholder {
  color: #a7b4c4;
}
.hd-search__btn {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 38px;
  padding: 0 20px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--hd-accent);
  color: #fff;
  font-family: inherit;
  font-size: 14.5px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s ease;
}
.hd-search__btn:hover {
  background: var(--c-accent-dark);
}
.hd-search__btn svg {
  width: 16px;
  height: 16px;
  display: block;
}

/* 热门搜索胶囊 */
.hd-hot {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 12px;
  padding-left: 4px;
}
.hd-hot__label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex: 0 0 auto;
  color: var(--c-dark-muted);
  font-size: 13px;
}
.hd-hot__label svg {
  width: 13px;
  height: 13px;
  color: #fb923c;
}
.hd-hot__pill {
  padding: 3px 12px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 13px;
  text-decoration: none;
  transition: background 0.2s ease, color 0.2s ease;
}
.hd-hot__pill:hover {
  background: var(--c-accent-soft);
  color: var(--hd-accent);
}

/* 右侧操作区：幽灵按钮 */
.hd__actions {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  gap: 8px;
}
.hd-ghost {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 44px;
  padding: 0 16px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--hd-text);
  font-family: inherit;
  font-size: 14.5px;
  font-weight: 500;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}
.hd-ghost:hover {
  background: var(--hd-soft);
  color: var(--hd-accent);
}
.hd-ghost svg {
  width: 21px;
  height: 21px;
  flex: 0 0 auto;
}
.hd-cart {
  position: relative;
}
.hd-cart__ico {
  position: relative;
  display: inline-flex;
}
.hd-cart__badge {
  position: absolute;
  top: -6px;
  right: -8px;
  min-width: 17px;
  height: 17px;
  padding: 0 4px;
  border-radius: var(--r-pill);
  background: var(--c-hot);
  color: #fff;
  font-size: 11px;
  font-weight: 600;
  line-height: 17px;
  text-align: center;
  font-variant-numeric: tabular-nums;
  box-shadow: 0 2px 6px rgba(245, 34, 45, 0.45);
}

/* ---------- 第二层：导航 ---------- */
.hd__nav {
  background: #fff;
}
.hd__navinner {
  display: flex;
  align-items: center;
}
.hd-nav {
  display: flex;
  align-items: center;
  gap: 36px;
  margin: 0;
  padding: 0;
  list-style: none;
}
/* 导航项不参与 flex 收缩：避免空间不足时把唯一可换行的「全部产品分类」按钮压成竖排 */
.hd-nav li {
  flex: 0 0 auto;
}
/* 视口 1200–1599px 时容器固定 1200px，36px 间距放不下 12 个导航项（溢出约 60px），
   缩小间距保证单行放下；1199px 以下容器随视口收缩，进一步缩小间距并允许横向滚动兜底 */
@media (max-width: 1599px) {
  .hd-nav {
    gap: 24px;
  }
}
@media (max-width: 1199px) {
  .hd-nav {
    gap: 18px;
    overflow-x: auto;
  }
}
.hd-cats {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  height: 42px;
  padding: 0 22px;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, var(--c-accent), var(--c-accent-dark));
  color: #fff;
  font-size: 15.5px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  box-shadow: 0 8px 20px rgba(10, 111, 214, 0.24);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.hd-cats:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 24px rgba(10, 111, 214, 0.32);
}
.hd-cats__burger {
  width: 17px;
  height: 17px;
  flex: 0 0 auto;
}

.hd-nav__link {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 42px;
  color: var(--hd-text);
  font-size: 15.5px;
  font-weight: 500;
  text-decoration: none;
  white-space: nowrap;
  transition: color 0.2s ease;
}
.hd-nav__link::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: 4px;
  width: 100%;
  height: 2px;
  border-radius: 2px;
  background: var(--hd-accent);
  transform: scaleX(0);
  transform-origin: center;
  transition: transform 0.28s cubic-bezier(0.22, 0.61, 0.36, 1);
}
.hd-nav__link:hover,
.hd-nav__link.is-active {
  color: var(--hd-accent);
}
.hd-nav__link:hover::after,
.hd-nav__link.is-active::after {
  transform: scaleX(1);
}

/* Hot：无底色渐变文字 + 火苗 */
.hd-nav__flame {
  width: 14px;
  height: 14px;
  flex: 0 0 auto;
  color: #fb923c;
}
.hd-nav__hot {
  font-style: normal;
  background: linear-gradient(90deg, #fb923c, #ef4444);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  color: #ef4444;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .hd__barinner {
    gap: 26px;
  }
  .hd__logo img {
    width: 190px;
  }
  .hd__search {
    max-width: 58%;
  }
}
@media (max-width: 1100px) {
  .hd__search {
    max-width: none;
  }
  .hd-hot {
    display: none;
  }
  .hd-ghost span {
    display: none;
  }
  .hd-ghost {
    padding: 0 10px;
  }
  .hd-search__btn span {
    display: none;
  }
  .hd-search__btn {
    width: 38px;
    padding: 0;
  }
}
@media (max-width: 760px) {
  .hd-top {
    display: none;
  }
  .hd__barinner {
    flex-wrap: wrap;
    gap: 14px;
  }
  .hd__search {
    order: 3;
    flex: 1 0 100%;
    max-width: none;
  }
  .hd-cats {
    padding: 0 14px;
    font-size: 14.5px;
  }
}

/* ==================== 购物车预览：卡片流（覆盖主题表格样式） ==================== */
.cart-preview {
  display: none;
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  z-index: 100;
  width: 380px;
  padding: 0;
  border: 0;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 18px 50px rgba(15, 23, 42, 0.16);
  opacity: 0;
  transition: opacity 0.2s ease;
}
.cart-preview.active {
  display: block;
  opacity: 1;
}
/* 悬停桥接：把 10px 空隙纳入弹窗热区，鼠标移向弹窗时不会被判定为离开 */
.cart-preview::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  top: -12px;
  height: 12px;
}
.cart-preview::before {
  content: '';
  position: absolute;
  top: -6px;
  right: 34px;
  width: 12px;
  height: 12px;
  background: #fff;
  transform: rotate(45deg);
  box-shadow: -2px -2px 4px rgba(15, 23, 42, 0.04);
}
.cp-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 15px 18px 12px;
  border-bottom: 1px solid var(--c-line);
}
.cp-head h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  padding: 0;
  border: 0;
  color: var(--c-ink-2);
  font-size: 15.5px;
  font-weight: 700;
}
.cp-head__cnt {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 12px;
  font-weight: 500;
}
.cp-head__more {
  color: var(--c-accent);
  font-size: 13px;
  text-decoration: none;
}
.cp-head__more:hover {
  text-decoration: underline;
}
.cp-list {
  max-height: 340px;
  margin: 0;
  padding: 6px 8px;
  overflow-y: auto;
  list-style: none;
}
.cp-list::-webkit-scrollbar {
  width: 5px;
}
.cp-list::-webkit-scrollbar-thumb {
  border-radius: var(--r-xs);
  background: var(--c-line);
}
.cp-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 8px;
  border-radius: var(--r-sm);
  transition: background 0.2s ease;
}
.cp-item:hover {
  background: var(--c-bg);
}
.cp-item__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 54px;
  height: 54px;
  overflow: hidden;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.cp-item__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.cp-item__ph {
  display: inline-flex;
  width: 26px;
  height: 26px;
  color: var(--c-line);
}
.cp-item__ph svg {
  width: 100%;
  height: 100%;
}
.cp-item__info {
  display: flex;
  flex-direction: column;
  gap: 3px;
  flex: 1 1 auto;
  min-width: 0;
}
.cp-item__name {
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 13.5px;
  font-weight: 500;
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cp-item__name:hover {
  color: var(--c-accent);
}
.cp-item__sku {
  font-size: 12px;
}
.cp-item__right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 2px;
  flex: 0 0 auto;
}
.cp-item__price {
  color: var(--c-price);
  font-size: 14.5px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.cp-item__price i {
  margin-right: 1px;
  font-size: 11.5px;
  font-style: normal;
}
.cp-item__num {
  color: var(--c-label);
  font-size: 12px;
}
.cp-item__del {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-line);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.cp-item__del svg {
  width: 15px;
  height: 15px;
}
.cp-item:hover .cp-item__del {
  color: var(--c-label);
}
.cp-item__del:hover {
  background: var(--c-hot-soft);
  color: var(--c-hot);
}
.cp-foot {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 18px 15px;
  border-top: 1px solid var(--c-line);
}
.cp-foot__label {
  color: var(--c-label);
  font-size: 13.5px;
}
.cp-foot__amount {
  flex: 1 1 auto;
  color: var(--c-price);
  font-size: 20.5px;
  font-weight: 700;
}
.cp-foot__amount i {
  margin-right: 2px;
  font-size: 12.5px;
  font-style: normal;
}
.cp-foot__btn {
  flex: 0 0 auto;
  height: 38px;
  padding: 0 26px;
  border-radius: var(--r-pill);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  font-size: 14.5px;
  font-weight: 600;
  line-height: 38px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(0, 148, 232, 0.3);
  transition: var(--ease, all 0.2s ease-in-out);
}
.cp-foot__btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 22px rgba(0, 148, 232, 0.38);
}
.cp-empty {
  padding: 34px 18px 30px;
  text-align: center;
}
.cp-empty__ico {
  display: inline-flex;
  width: 40px;
  height: 40px;
  margin-bottom: 10px;
  color: var(--c-line);
}
.cp-empty__ico svg {
  width: 100%;
  height: 100%;
}
.cp-empty p {
  margin: 0 0 14px;
  color: var(--c-label);
  font-size: 13.5px;
}
.cp-empty__btn {
  display: inline-block;
  height: 34px;
  padding: 0 20px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-pill);
  color: var(--c-accent);
  font-size: 13.5px;
  line-height: 32px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.cp-empty__btn:hover {
  background: var(--c-accent-soft);
}
</style>
