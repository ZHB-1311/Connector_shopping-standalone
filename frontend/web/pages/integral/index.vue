<template>
  <div class="in-page">
    <div class="in-bar">
      <div class="container in-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="in-bar__sep">&gt;</span>
        <span class="in-bar__cur">积分商城</span>
      </div>
    </div>

    <div class="container in-wrap">
      <!-- ============ 会员面板 ============ -->
      <header class="in-hero">
        <div class="in-hero__art" aria-hidden="true"></div>

        <div class="in-hero__head">
          <div>
            <p class="in-hero__eyebrow">POINTS MALL</p>
            <h1 class="in-hero__ttl">积分商城</h1>
          </div>
          <span class="in-hero__vip">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8.5 7.5 11 12 5.5 16.5 11 20 8.5l-1.4 9.2H5.4z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
            登录享会员专属折扣
          </span>
        </div>

        <div class="in-hero__grid">
          <div class="in-tile in-tile--user">
            <template v-if="loggedIn">
              <span class="in-userrow">
                <span class="in-avatar-wrap">
                  <span class="in-avatar in-avatar--ph">{{ (user?.nickname || user?.phone || 'U').slice(0, 1).toUpperCase() }}</span>
                  <img
                    v-if="user?.avatar && !avatarFail"
                    class="in-avatar in-avatar--img"
                    :src="user.avatar"
                    alt=""
                    @error="avatarFail = true"
                  />
                </span>
                <span class="in-uname" :title="user?.nickname || user?.phone">您好，{{ user?.nickname || user?.phone }}</span>
              </span>
              <a class="in-out" href="javascript:;" @click="logout('/integral')">退出登录</a>
            </template>
            <template v-else>
              <span class="in-tile__k">还未登录</span>
              <span class="in-tile__v in-tile__v--sm">登录后即可兑换</span>
              <div class="in-auth">
                <NuxtLink class="in-auth__login" :to="`/login?redirect=${encodeURIComponent('/integral')}`">立即登录</NuxtLink>
                <NuxtLink class="in-auth__reg" :to="`/register?redirect=${encodeURIComponent('/integral')}`">注册账号</NuxtLink>
              </div>
            </template>
          </div>

          <div class="in-tile in-tile--sign">
            <span class="in-tile__k">每日签到</span>
            <span class="in-tile__v in-tile__v--sm">+10 积分</span>
            <button
              class="in-sign"
              :class="{ 'is-done': !loggedIn || isq == 1 }"
              type="button"
              :disabled="!loggedIn || isq == 1"
              @click="sign"
            >
              {{ !loggedIn ? '登录后签到' : isq == 1 ? '今日已签到' : '立即签到' }}
            </button>
          </div>

          <div class="in-tile">
            <span class="in-tile__k">当前积分</span>
            <span class="in-tile__v num">{{ loggedIn ? integral : '******' }}</span>
            <NuxtLink v-if="loggedIn" class="in-tile__link" to="/user/integral">查看记录 →</NuxtLink>
            <NuxtLink v-else class="in-tile__link" :to="`/login?redirect=${encodeURIComponent('/integral')}`">登录后查看完整积分 →</NuxtLink>
          </div>

          <div class="in-tile">
            <span class="in-tile__k">兑换记录</span>
            <span class="in-tile__v in-tile__v--sm">我的兑换</span>
            <NuxtLink class="in-tile__link" to="/user/order">立即查看 →</NuxtLink>
          </div>
        </div>
      </header>

      <!-- ============ 筛选 ============ -->
      <section class="in-filter">
        <div class="in-filter__row">
          <h2 class="in-filter__k">商品分类</h2>
          <div class="in-filter__tags">
            <NuxtLink class="in-tag" :class="{ 'is-on': cid == 0 }" to="/integral">不限</NuxtLink>
            <NuxtLink v-for="c in clist" :key="c.value" class="in-tag" :class="{ 'is-on': cid == c.value }" :to="`/integral?cid=${c.value}`">{{ c.label }}</NuxtLink>
          </div>
        </div>

        <div class="in-filter__row">
          <h2 class="in-filter__k">积分范围</h2>
          <div class="in-filter__tags">
            <NuxtLink class="in-tag" :class="{ 'is-on': intv == 0 }" to="/integral">不限</NuxtLink>
            <NuxtLink class="in-tag" :class="{ 'is-on': intv == 1 }" :to="`/integral?int=1`">0-5万</NuxtLink>
            <NuxtLink class="in-tag" :class="{ 'is-on': intv == 2 }" :to="`/integral?int=2`">5万-10万</NuxtLink>
            <NuxtLink class="in-tag" :class="{ 'is-on': intv == 3 }" :to="`/integral?int=3`">10万-20万</NuxtLink>
            <NuxtLink class="in-tag" :class="{ 'is-on': intv == 4 }" :to="`/integral?int=4`">20万以上</NuxtLink>
          </div>
        </div>

        <div class="in-filter__row in-filter__row--end">
          <h2 class="in-filter__k">排序方式</h2>
          <div class="in-sort">
            <select class="in-sort__sel" :value="order" @change="changeOrder">
              <option value="default">默认排序</option>
              <option value="asc">积分从低到高</option>
              <option value="desc">积分从高到低</option>
            </select>
          </div>
        </div>
      </section>

      <!-- ============ 商品列表 ============ -->
      <section class="in-sec">
        <header class="in-sec__hd">
          <h2 class="u-section-title">积分好礼</h2>
          <span class="in-sec__hint">共 {{ total }} 件可兑换商品</span>
        </header>

        <div v-if="list.length" class="in-grid">
          <article v-for="l in list" :key="l.id" class="in-card">
            <span class="in-card__badge">热卖</span>

            <div class="in-card__pic">
              <img v-if="l.image" :src="l.image" :alt="l.name" loading="lazy" />
              <span v-else class="in-card__ph">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
              </span>
            </div>

            <div class="in-card__body">
              <h3 class="in-card__name" :title="l.name">{{ l.name }}</h3>
              <p class="in-card__desc">{{ l.sdesc || '积分兑换好礼，数量有限先到先得' }}</p>

              <div class="in-card__meta">
                <span class="in-card__stock">剩余 {{ l.stock }} 件</span>
                <span class="in-card__pt"><b class="num">{{ l.integral }}</b> 积分</span>
              </div>

              <button v-if="!loggedIn" class="in-card__btn is-disabled" type="button" disabled>登录后兑换</button>
              <button v-else class="in-card__btn" type="button" @click="openExchange(l)">立即兑换</button>
            </div>
          </article>
        </div>

        <p v-else class="in-empty">暂无积分商品，敬请期待</p>

        <!-- 分页：用前端 Pagination 组件，避免后端 render 出的 /api 链接被反爬 403 -->
        <footer v-if="lastPage > 1" class="in-pagebar">
          <Pagination :page="page" :last-page="lastPage" @change="goPage" />
        </footer>
      </section>
    </div>

    <!-- ============ 兑换弹窗 ============ -->
    <Teleport to="body">
      <div v-if="showModal" class="in-modal" @click.self="closeExchange">
        <div class="in-modal__card">
          <header class="in-modal__hd">
            <h3 class="in-modal__ttl">积分兑换</h3>
            <button class="in-modal__close" type="button" aria-label="关闭" @click="closeExchange">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
            </button>
          </header>

          <div class="in-modal__body">
            <div class="in-prod">
              <span class="in-prod__pic">
                <img v-if="current?.image" :src="current.image" :alt="current?.name" />
                <span v-else class="in-prod__ph">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.4" /></svg>
                </span>
              </span>
              <div class="in-prod__info">
                <h4 class="in-prod__name">{{ current?.name }}</h4>
                <p class="in-prod__desc">{{ current?.sdesc }}</p>
                <div class="in-prod__meta">
                  <span class="in-prod__pt"><b class="num">{{ current?.integral }}</b> 积分</span>
                  <span class="in-prod__stock">剩余 {{ current?.stock }} 件</span>
                </div>
              </div>
            </div>

            <ol class="in-steps">
              <li class="in-step is-done"><b>1</b><span>选择商品</span></li>
              <li class="in-step is-on"><b>2</b><span>确认地址</span></li>
              <li class="in-step"><b>3</b><span>完成兑换</span></li>
            </ol>

            <div class="in-addrsec">
              <h4 class="in-addrsec__ttl">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s6-5.3 6-10a6 6 0 1 0-12 0c0 4.7 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><circle cx="12" cy="10.6" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6" /></svg>
                选择收货地址
              </h4>

              <div class="in-addrlist">
                <button
                  v-for="a in addresses"
                  :key="a.id"
                  type="button"
                  class="in-addr"
                  :class="{ 'is-on': selectedAddress?.id === a.id }"
                  @click="selectedAddress = a"
                >
                  <span class="in-addr__radio"></span>
                  <span class="in-addr__body">
                    <span class="in-addr__top">
                      <b>{{ a.real_name }}</b>
                      <em class="num">{{ a.phone }}</em>
                    </span>
                    <span class="in-addr__txt">{{ a.province }} {{ a.city }} {{ a.county }} {{ a.detail }}</span>
                  </span>
                </button>

                <NuxtLink class="in-addr__add" to="/user/address">
                  <span class="in-addr__addico">+</span>
                  <span>添加新地址</span>
                </NuxtLink>
              </div>
            </div>

            <div class="in-confirm">
              <div class="in-confirm__row">
                <span>商品积分</span>
                <span class="in-confirm__v"><b class="num">{{ current?.integral }}</b> 积分</span>
              </div>
              <div class="in-confirm__row">
                <span>当前积分</span>
                <span class="in-confirm__v num">{{ integral }} 积分</span>
              </div>
              <div class="in-confirm__acts">
                <button class="in-btn" type="button" @click="closeExchange">取消</button>
                <button class="in-btn is-primary" type="button" @click="exchange">确认兑换</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
usePageCss('integral')
useHead({ title: '积分商城 - 电子元器件之家' })

const route = useRoute()
const router = useRouter()
const { user, loggedIn, fetchUser, logout } = useAuth()

const cid = computed(() => Number(route.query.cid || 0))
const intv = computed(() => Number(route.query.int || 0))
const order = computed(() => String(route.query.order || 'default'))
const page = computed(() => Number(route.query.page || 1))

// list：当前页的商品列表
const list = ref<any[]>([])
// clist：分类筛选项
const clist = ref<any[]>([])
// lastPage：总页数，后端 paginate 返回 last_page，给 Pagination 组件用
const lastPage = ref(1)
// total：商品总件数，顶部「共 N 件」显示总数而不是当前页条数
const total = ref(0)
// isq：今日是否已签到（1 已签）
const isq = ref(0)
const integral = computed(() => user.value?.integral ?? 0)

const showModal = ref(false)
const current = ref<any>(null)
const addresses = ref<any[]>([])
const selectedAddress = ref<any>(null)
/* 头像 404 时降级为昵称首字 */
const avatarFail = ref(false)

// load：按路由 query（分类/积分区间/排序/页码）请求积分商品列表，并刷新分页与筛选数据
async function load() {
  // 请求失败走 catch，避免整页白屏
  try {
    // 调后端积分商品列表接口；page 会被 ThinkPHP paginate 自动识别
    const d = await apiGet<any>('/api/webIntegral/index', {
      cid: cid.value,
      int: intv.value,
      order: order.value,
      page: page.value
    })
    // 后端返回 ThinkPHP 分页对象，含 data/total/last_page
    const p = d?.list
    // 兼容分页对象与纯数组两种形态，取当前页商品
    list.value = p?.data || (Array.isArray(p) ? p : [])
    // 记录总页数，供 Pagination 渲染页码
    lastPage.value = Number(p?.last_page || 1)
    // 记录总件数，标题旁显示「共 N 件」
    total.value = Number(p?.total || list.value.length)
    // 分类筛选项
    clist.value = d?.clist || []
    // 今日签到状态
    isq.value = Number(d?.isq || 0)
  } catch {
    // 接口异常时清空列表并重置分页，避免残留上一页数据
    list.value = []
    lastPage.value = 1
    total.value = 0
  }
}

// goPage：Pagination 点页码/跳页时触发，把页码写进路由 query 并保留现有筛选条件
function goPage(p: number) {
  // 复制当前 query，避免丢掉 cid/int/order
  const query: any = { ...route.query }
  // 第 1 页不写 page，保持 URL 干净
  if (p <= 1) delete query.page
  // 其它页写入 page，下面的 watch(route.query) 会触发 load 重新请求
  else query.page = p
  // 推路由（前端跳转，不刷新整页）
  router.push({ query })
}

function changeOrder(e: Event) {
  const val = (e.target as HTMLSelectElement).value
  const query: any = { ...route.query }
  if (val === 'default') delete query.order
  else query.order = val
  delete query.page
  router.push({ query })
}

async function sign() {
  if (!loggedIn.value) return navigateTo(`/login?redirect=${encodeURIComponent('/integral')}`)
  try {
    await apiPost('/api/webIntegral/sign')
    alert('签到成功')
    await fetchUser(true)
    await load()
  } catch (e: any) {
    alert(e?.message || '签到失败')
  }
}

async function openExchange(g: any) {
  if (!loggedIn.value) return navigateTo(`/login?redirect=${encodeURIComponent('/integral')}`)
  current.value = g
  selectedAddress.value = null
  showModal.value = true
  try {
    const d = await apiGet<any>('/api/address/getUserAddress')
    addresses.value = Array.isArray(d) ? d : d?.list || []
    selectedAddress.value = addresses.value.find((a: any) => a.is_default == 1) || addresses.value[0] || null
  } catch {
    addresses.value = []
  }
}

function closeExchange() {
  showModal.value = false
  current.value = null
}

async function exchange() {
  if (!current.value) return
  if (!selectedAddress.value) {
    alert('请选择收货地址')
    return
  }
  try {
    await apiPost('/api/webIntegral/exchange', {
      id: current.value.id,
      num: 1,
      aid: selectedAddress.value.id
    })
    alert('兑换成功')
    closeExchange()
    await fetchUser(true)
    await load()
  } catch (e: any) {
    alert(e?.message || '兑换失败')
  }
}

await load()
watch(() => route.query, load)
</script>

<style scoped>
/* ==================== 积分商城 ==================== */
.in-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.in-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.in-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.in-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.in-bar__in a:hover {
  color: var(--c-accent);
}
.in-bar__sep {
  color: var(--c-line);
}
.in-bar__cur {
  color: var(--c-muted);
}

.in-wrap {
  margin-top: 20px;
}

/* ---------- 会员面板 ---------- */
.in-hero {
  position: relative;
  padding: 24px 26px 26px;
  margin-bottom: 16px;
  border-radius: var(--r-md);
  background: linear-gradient(135deg, #0a1119 0%, #101a26 52%, #16202d 100%);
  color: #fff;
  overflow: hidden;
  isolation: isolate;
}
.in-hero__art {
  position: absolute;
  inset: 0;
  z-index: 0;
  background-image:
    linear-gradient(rgba(148, 163, 184, 0.09) 1px, transparent 1px),
    linear-gradient(90deg, rgba(148, 163, 184, 0.09) 1px, transparent 1px);
  background-size: 44px 44px;
  -webkit-mask-image: radial-gradient(120% 90% at 88% 10%, #000 0%, transparent 68%);
  mask-image: radial-gradient(120% 90% at 88% 10%, #000 0%, transparent 68%);
}
.in-hero__head {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.in-hero__eyebrow {
  margin: 0 0 4px;
  color: var(--c-dark-muted);
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.16em;
}
.in-hero__ttl {
  margin: 0;
  color: #fff;
  font-size: 26.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.in-hero__vip {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 6px 14px;
  border: 1px solid var(--c-dark-line);
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.06);
  color: var(--c-dark-ink);
  font-size: 13px;
}
.in-hero__vip svg {
  width: 15px;
  height: 15px;
  color: #f5b942;
}

.in-hero__grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.in-tile {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 16px 18px;
  border: 1px solid var(--c-dark-line);
  border-radius: var(--r-sm);
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(4px);
}
.in-tile__k {
  color: var(--c-dark-muted);
  font-size: 12.5px;
}
.in-tile__v {
  color: #fff;
  font-family: var(--font-mono);
  font-size: 30.5px;
  font-weight: 700;
  line-height: 1.1;
  letter-spacing: -0.02em;
}
.in-tile__v--sm {
  font-size: 18.5px;
}
.in-tile__link {
  margin-top: auto;
  color: var(--c-accent-light);
  font-size: 13px;
  text-decoration: none;
}
.in-tile__link:hover {
  color: #fff;
}
.in-sign {
  margin-top: auto;
  height: 36px;
  border: 0;
  border-radius: var(--r-xs);
  background: linear-gradient(90deg, #f59e0b, #f97316);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease);
}
.in-sign:hover:not(:disabled) {
  filter: brightness(1.08);
}
.in-sign.is-done,
.in-sign:disabled {
  background: rgba(255, 255, 255, 0.12);
  color: var(--c-dark-muted);
  cursor: not-allowed;
}
.in-tile--user {
  align-items: stretch;
  min-width: 0;
}
.in-userrow {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.in-avatar-wrap {
  position: relative;
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
}
.in-avatar {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  border-radius: 50%;
}
.in-avatar--ph {
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.14);
  color: #fff;
  font-family: var(--font-mono);
  font-size: 15.5px;
  font-weight: 700;
}
.in-avatar--img {
  object-fit: cover;
  border: 2px solid rgba(255, 255, 255, 0.18);
}
.in-uname {
  min-width: 0;
  overflow: hidden;
  color: #fff;
  font-size: 14px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.in-out {
  margin-top: auto;
  color: var(--c-dark-muted);
  font-size: 13px;
  text-decoration: none;
}
.in-out:hover {
  color: #fff;
}
.in-auth {
  display: flex;
  gap: 8px;
  margin-top: auto;
  width: 100%;
}
.in-auth__login,
.in-auth__reg {
  flex: 1 1 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 34px;
  border-radius: var(--r-xs);
  font-size: 13.5px;
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease);
}
.in-auth__login {
  background: var(--c-accent);
  color: #fff;
}
.in-auth__login:hover {
  background: var(--c-accent-dark);
}
.in-auth__reg {
  border: 1px solid var(--c-dark-line);
  color: var(--c-dark-ink);
}
.in-auth__reg:hover {
  border-color: var(--c-accent-light);
  color: #fff;
}

/* ---------- 筛选 ---------- */
.in-filter {
  padding: 18px 24px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.in-filter__row {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 8px 0;
}
.in-filter__row--end {
  align-items: center;
}
.in-filter__k {
  flex: 0 0 auto;
  width: 70px;
  margin: 7px 0 0;
  color: var(--c-label);
  font-size: 13.5px;
  font-weight: 500;
}
.in-filter__tags {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.in-tag {
  padding: 6px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease);
}
.in-tag:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.in-tag.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.in-sort__sel {
  height: 36px;
  padding: 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-ink);
  font-family: inherit;
  font-size: 14px;
  cursor: pointer;
}
.in-sort__sel:focus {
  outline: none;
  border-color: var(--c-accent);
}

/* ---------- 商品区 ---------- */
.in-sec {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.in-sec__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.in-sec__hint {
  color: var(--c-label);
  font-size: 13px;
}
.in-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 16px;
}
.in-card {
  position: relative;
  display: flex;
  flex-direction: column;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  overflow: hidden;
  transition: var(--ease);
}
.in-card:hover {
  border-color: var(--c-accent-light);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-3px);
}
.in-card__badge {
  position: absolute;
  left: 10px;
  top: 10px;
  z-index: 2;
  padding: 2px 9px;
  border-radius: var(--r-xs);
  background: linear-gradient(90deg, #f59e0b, #f97316);
  color: #fff;
  font-size: 11.5px;
  font-weight: 600;
}
.in-card__pic {
  height: 190px;
  background: var(--c-bg);
  overflow: hidden;
}
.in-card__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
  transition: transform 0.4s ease;
}
.in-card:hover .in-card__pic img {
  transform: scale(1.05);
}
.in-card__ph {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--c-line);
}
.in-card__ph svg {
  width: 40px;
  height: 40px;
}
.in-card__body {
  display: flex;
  flex-direction: column;
  flex: 1 1 auto;
  padding: 14px 16px 16px;
}
.in-card__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0 0 6px;
  min-height: 44px;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
  line-height: 1.55;
}
.in-card__desc {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0 0 12px;
  color: var(--c-label);
  font-size: 13px;
}
.in-card__meta {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 8px;
  margin-top: auto;
  padding-top: 10px;
  border-top: 1px dashed var(--c-line);
}
.in-card__stock {
  color: var(--c-label);
  font-size: 12.5px;
}
.in-card__pt {
  color: var(--c-price);
  font-size: 12.5px;
}
.in-card__pt b {
  font-size: 20.5px;
  font-weight: 800;
}
.in-card__btn {
  width: 100%;
  height: 38px;
  margin-top: 12px;
  border: 0;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease);
}
.in-card__btn:hover:not(:disabled) {
  background: var(--c-accent-dark);
}
.in-card__btn.is-disabled,
.in-card__btn:disabled {
  background: var(--c-line);
  color: var(--c-label);
  cursor: not-allowed;
}
.in-empty {
  padding: 80px 0;
  margin: 0;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}
.in-pagebar {
  margin-top: 24px;
  text-align: center;
}

/* ---------- 兑换弹窗 ---------- */
.in-modal {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(11, 31, 51, 0.55);
  backdrop-filter: blur(3px);
}
.in-modal__card {
  width: 100%;
  max-width: 640px;
  max-height: 88vh;
  display: flex;
  flex-direction: column;
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: 0 24px 60px rgba(11, 31, 51, 0.28);
  overflow: hidden;
}
.in-modal__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 22px;
  border-bottom: 1px solid var(--c-line);
}
.in-modal__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 700;
}
.in-modal__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-label);
  cursor: pointer;
  transition: var(--ease);
}
.in-modal__close svg {
  width: 16px;
  height: 16px;
}
.in-modal__close:hover {
  background: var(--c-line-2);
  color: var(--c-ink);
}
.in-modal__body {
  padding: 20px 22px 22px;
  overflow-y: auto;
}

.in-prod {
  display: flex;
  gap: 16px;
  padding: 14px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.in-prod__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 92px;
  height: 92px;
  border-radius: var(--r-xs);
  background: #fff;
  overflow: hidden;
}
.in-prod__pic img {
  max-width: 88%;
  max-height: 88%;
  object-fit: contain;
}
.in-prod__ph {
  color: var(--c-line);
}
.in-prod__ph svg {
  width: 32px;
  height: 32px;
}
.in-prod__info {
  min-width: 0;
}
.in-prod__name {
  margin: 0 0 6px;
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.in-prod__desc {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0 0 10px;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.6;
}
.in-prod__meta {
  display: flex;
  align-items: baseline;
  gap: 14px;
}
.in-prod__pt {
  color: var(--c-price);
  font-size: 12.5px;
}
.in-prod__pt b {
  font-size: 20.5px;
  font-weight: 800;
}
.in-prod__stock {
  color: var(--c-label);
  font-size: 12.5px;
}

.in-steps {
  display: flex;
  align-items: center;
  gap: 0;
  margin: 20px 0;
  padding: 0;
  list-style: none;
}
.in-step {
  position: relative;
  flex: 1 1 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  color: var(--c-label);
  font-size: 12.5px;
}
.in-step:not(:last-child)::after {
  content: '';
  position: absolute;
  top: 13px;
  left: 50%;
  width: 100%;
  height: 1px;
  background: var(--c-line);
  z-index: 0;
}
.in-step b {
  position: relative;
  z-index: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: var(--c-card);
  color: var(--c-label);
  font-size: 12.5px;
  font-weight: 700;
}
.in-step.is-done b {
  border-color: var(--c-green);
  background: var(--c-green);
  color: #fff;
}
.in-step.is-on {
  color: var(--c-accent);
  font-weight: 600;
}
.in-step.is-on b {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}

.in-addrsec__ttl {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 12px;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
}
.in-addrsec__ttl svg {
  width: 16px;
  height: 16px;
  color: var(--c-accent);
}
.in-addrlist {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 220px;
  overflow-y: auto;
}
.in-addr {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  font-family: inherit;
  text-align: left;
  cursor: pointer;
  transition: var(--ease);
}
.in-addr:hover {
  border-color: var(--c-accent-light);
  background: var(--c-accent-soft);
}
.in-addr.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
}
.in-addr__radio {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  margin-top: 3px;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: #fff;
  transition: var(--ease);
}
.in-addr.is-on .in-addr__radio {
  border-color: var(--c-accent);
  border-width: 4px;
}
.in-addr__body {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}
.in-addr__top {
  display: flex;
  align-items: baseline;
  gap: 10px;
}
.in-addr__top b {
  color: var(--c-ink);
  font-size: 14px;
}
.in-addr__top em {
  color: var(--c-muted);
  font-size: 13px;
  font-style: normal;
}
.in-addr__txt {
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.6;
  word-break: break-all;
}
.in-addr__add {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 48px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease);
}
.in-addr__add:hover {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.in-addr__addico {
  font-size: 16.5px;
  line-height: 1;
}

.in-confirm {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--c-line-2);
}
.in-confirm__row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  padding: 5px 0;
  color: var(--c-muted);
  font-size: 14px;
}
.in-confirm__v {
  color: var(--c-price);
  font-weight: 700;
}
.in-confirm__v b {
  font-size: 20.5px;
  font-weight: 800;
}
.in-confirm__acts {
  display: flex;
  gap: 12px;
  margin-top: 16px;
}
.in-btn {
  flex: 1 1 0;
  height: 44px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease);
}
.in-btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.in-btn.is-primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.in-btn.is-primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .in-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (max-width: 1100px) {
  .in-hero__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .in-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .in-hero {
    padding: 18px;
  }
  .in-hero__grid {
    grid-template-columns: minmax(0, 1fr);
  }
  .in-filter,
  .in-sec {
    padding: 16px;
  }
  .in-filter__row {
    flex-direction: column;
    gap: 8px;
  }
  .in-filter__k {
    margin-top: 0;
  }
  .in-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .in-modal {
    padding: 12px;
  }
}
@media (max-width: 480px) {
  .in-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
