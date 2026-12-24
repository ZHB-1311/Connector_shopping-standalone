<template>
  <header class="sh" :class="`sh--${tpl}`">
    <!-- 细顶条：全站入口 + 用户状态，与全站头一致的信息层级 -->
    <div class="sh-top">
      <div class="container sh-top__in">
        <NuxtLink class="sh-top__home" to="/">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4v-5h-6v5H5a1 1 0 0 1-1-1z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" /></svg>
          电子元件之家
        </NuxtLink>
        <span class="sh-top__sep" />
        <span class="sh-top__cur">{{ name }}</span>
        <div class="sh-top__links">
          <template v-if="loggedIn">
            <span class="sh-top__hi">您好，{{ user?.name || '会员' }}</span>
            <NuxtLink to="/user">个人中心</NuxtLink>
            <NuxtLink :to="`/cart`">购物车</NuxtLink>
            <a href="javascript:;" @click.prevent="onLogout">退出</a>
          </template>
          <NuxtLink v-else to="/login">登录/注册</NuxtLink>
        </div>
      </div>
    </div>

    <!-- B 数据专业：单行官网头（品牌条+导航合并一行；A/C 不走这里） -->
    <div v-if="tpl === 'b'" class="shb-bar">
      <div class="container shb-in">
        <NuxtLink class="shb-left" :to="homeTo" :title="name">
          <img v-if="logo" class="shb-logo" :src="logo" :alt="name">
          <span v-else class="shb-logo shb-logo--ph">{{ (name || '?').slice(0, 1) }}</span>
          <b class="shb-name">{{ name }}</b>
          <i v-if="ys" class="shb-ys" :title="ys">{{ ys }}</i>
        </NuxtLink>

        <nav class="shb-nav">
          <NuxtLink
            v-for="m in menus"
            :key="m.key"
            class="shb-nav__item"
            :class="{ 'is-on': active === m.key }"
            :to="m.to"
          >{{ m.label }}</NuxtLink>
        </nav>

        <div class="shb-acts">
          <button class="sh-act sh-act--follow" :class="{ 'is-on': isFollow }" type="button" @click="onFollow">
            <svg v-if="isFollow" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            {{ isFollow ? '已关注' : '关注店铺' }}
            <em v-if="followNum" class="num">{{ followNum }}</em>
          </button>
          <a v-if="webUrl" class="sh-act sh-act--web" href="javascript:;" @click.prevent="openWeb">进入品牌官网 &gt;</a>
          <form class="sh-srh" @submit.prevent="doSearch">
            <input v-model="kw" type="text" placeholder="搜索本店型号、品名">
            <button type="submit" aria-label="搜索">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- A/C：原三段式品牌条 + 导航（结构不动） -->
    <template v-else>
    <!-- 品牌条：LOGO + 店名 + 动作区（关注 / 商家店铺 / 进入品牌官网）+ 店内搜索 -->
    <div class="sh-brand">
      <div class="container sh-brand__in">
        <NuxtLink class="sh-logo" :to="homeTo" :title="name">
          <img v-if="logo" :src="logo" :alt="name">
          <span v-else class="sh-logo__ph">{{ (name || '?').slice(0, 1) }}</span>
        </NuxtLink>

        <div class="sh-title">
          <h1 class="sh-title__name">{{ name }}</h1>
          <p v-if="ys" class="sh-title__ys" :title="ys">{{ ys }}</p>
        </div>

        <!-- 动作区：截图红字要求的三件套——已关注 / 商家店铺 / 进入品牌官网 -->
        <div class="sh-acts">
          <button class="sh-act sh-act--follow" :class="{ 'is-on': isFollow }" type="button" @click="onFollow">
            <svg v-if="isFollow" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            {{ isFollow ? '已关注' : '关注店铺' }}
            <em v-if="followNum" class="num">{{ followNum }}</em>
          </button>
          <NuxtLink class="sh-act" :to="catalogTo">商家店铺</NuxtLink>
          <a v-if="webUrl" class="sh-act sh-act--web" href="javascript:;" @click.prevent="openWeb">进入品牌官网 &gt;</a>
        </div>

        <form class="sh-srh" @submit.prevent="doSearch">
          <input v-model="kw" type="text" placeholder="搜索本店型号、品名">
          <button type="submit" aria-label="搜索">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </button>
        </form>
      </div>
    </div>

    <!-- 二级导航：产品中心用真实路由（走现有筛选页），其余锚点滚到对应区块 -->
    <nav class="sh-nav">
      <div class="container sh-nav__in">
        <NuxtLink
          v-for="m in menus"
          :key="m.key"
          class="sh-nav__item"
          :class="{ 'is-on': active === m.key }"
          :to="m.to"
        >{{ m.label }}</NuxtLink>
      </div>
    </nav>
    </template>
  </header>
</template>

<script setup lang="ts">
// StoreSiteHead：三套模板共用的店铺官网头部（顶条 + 品牌条 + 动作区 + 二级导航）。
// 数据统一来自 useStoreDetail（按 key 去重，一个页面只发一次 detail 请求），
// 模板差异只体现在配色与圆角（:class="`sh--${tpl}`"），结构保持一致。
const props = defineProps<{
  tpl: 'a' | 'b' | 'c'
  active: 'home' | 'catalog' | 'company' | 'honor' | 'news' | 'contact'
}>()

const route = useRoute()
const { id, info, isFollow, refreshStoreDetail } = await useStoreDetail()
const { loggedIn, user, logout } = useAuth()

// kw：店内搜索关键词；搜索落到店铺商品中心并在结果内过滤（ajaxPro 支持 keyword）
const kw = ref('')

const name = computed(() => String(info.value?.name || '').trim())
const logo = computed(() => String(info.value?.shop_logo || '').trim())
const ys = computed(() => String(info.value?.ys || '').trim())
const followNum = computed(() => Number(info.value?.follow_num || 0))

// homeTo / catalogTo：首页与产品中心的固定地址，模板内多处复用
const homeTo = computed(() => `/store/${id.value}/about`)
const catalogTo = computed(() => `/store/${id.value}/product`)

// webUrl：库里的官网可能是裸域名，补协议后再用；非 http(s) 一律视为无效（防止 javascript: 注入）
const webUrl = computed(() => {
  const w = String(info.value?.web || '').trim()
  if (!w) return ''
  if (/^https?:\/\//i.test(w)) return w
  if (/^[\w-]+(\.[\w-]+)+/.test(w)) return `https://${w}`
  return ''
})

// menus：二级导航。除「产品中心」外都是当前页锚点，避免为展示型内容另开路由
const menus = computed(() => {
  // 全量菜单：三套模板通用的导航项
  const all = [
    { key: 'home', label: '首页', to: homeTo.value },
    { key: 'catalog', label: '产品中心', to: catalogTo.value },
    { key: 'company', label: '公司介绍', to: `${homeTo.value}#company` },
    { key: 'honor', label: '资质荣誉', to: `${homeTo.value}#honor` },
    { key: 'news', label: '新闻资讯', to: `/store/${id.value}/news` },
    { key: 'contact', label: '联系我们', to: `${homeTo.value}#contact` }
  ]
  // B 模板没有资质荣誉与联系区块，去掉这两项避免导航点到死锚点
  return props.tpl === 'b' ? all.filter((m) => m.key !== 'honor' && m.key !== 'contact') : all
})

// openWeb：外链先二次确认再新窗口打开（与现有 StoreHeader 口径一致，避免买家误点丢失会话）
function openWeb() {
  const w = webUrl.value
  if (!w || !import.meta.client) return
  if (window.confirm(`温馨提示\n即将跳转到第三方网站，请注意您的账号和财产安全。\n${w}`)) {
    window.open(w, '_blank', 'noopener')
  }
}

// onFollow：点点关注切换状态；未登录先去登录再回本页
async function onFollow() {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  try {
    await apiPost('/api/webStore/follow', { seller_id: id.value, type: isFollow.value ? 2 : 1 })
    await refreshStoreDetail()
  } catch (e) { /* useApi 已提示 */ }
}

// doSearch：店内搜索——带着关键词跳到本店产品中心（列表页读 keyword 参数做过滤）
function doSearch() {
  const w = kw.value.trim()
  if (!w) return
  navigateTo({ path: catalogTo.value, query: { keyword: w } })
}

// onLogout：退出登录并留在当前店铺页
async function onLogout() {
  await logout(route.fullPath)
}
</script>

<style scoped>
.sh { background: var(--c-card); }
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

/* ---------- 细顶条 ---------- */
.sh-top { border-bottom: 1px solid var(--c-line-2); background: var(--c-card); }
.sh-top__in { display: flex; align-items: center; gap: 10px; height: 34px; color: var(--c-label); font-size: var(--fs-xs); }
.sh-top__home { display: inline-flex; align-items: center; gap: 5px; color: var(--c-muted); text-decoration: none; }
.sh-top__home svg { width: 15px; height: 15px; }
.sh-top__home:hover { color: var(--c-accent); }
.sh-top__sep { width: 1px; height: 12px; background: var(--c-line); }
.sh-top__cur { overflow: hidden; max-width: 280px; white-space: nowrap; text-overflow: ellipsis; }
.sh-top__links { display: flex; align-items: center; gap: 14px; margin-left: auto; }
.sh-top__links a { color: var(--c-label); text-decoration: none; }
.sh-top__links a:hover { color: var(--c-accent); }

/* ---------- 品牌条 ---------- */
.sh-brand { padding: 18px 0 16px; }
.sh-brand__in { display: flex; align-items: center; gap: 18px; }
.sh-logo { display: flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 64px; height: 64px; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); text-decoration: none; }
.sh-logo img { width: 100%; height: 100%; object-fit: contain; }
.sh-logo__ph { color: var(--c-accent); font-size: 26px; font-weight: 800; }
.sh-title { min-width: 0; }
.sh-title__name { overflow: hidden; max-width: 420px; margin: 0; color: var(--c-ink); font-size: var(--fs-lg); font-weight: 800; white-space: nowrap; text-overflow: ellipsis; }
.sh-title__ys { overflow: hidden; max-width: 420px; margin: 4px 0 0; color: var(--c-label); font-size: var(--fs-xs); white-space: nowrap; text-overflow: ellipsis; }

/* ---------- 动作区 ---------- */
.sh-acts { display: flex; flex-shrink: 0; align-items: center; gap: 8px; margin-left: auto; }
.sh-act { display: inline-flex; align-items: center; gap: 5px; height: 32px; padding: 0 14px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-size: var(--fs-xs); text-decoration: none; cursor: pointer; transition: var(--ease); }
.sh-act svg { width: 14px; height: 14px; }
.sh-act:hover { border-color: var(--c-accent); color: var(--c-accent); }
.sh-act.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent); }
.sh-act em { font-style: normal; }
/* 官网入口用实心主色，视觉权重最高（它是「吸引商家开店」的核心转化点） */
.sh-act--web { border-color: var(--c-accent); background: var(--c-accent); color: #fff; }
.sh-act--web:hover { border-color: var(--c-accent-dark); background: var(--c-accent-dark); color: #fff; }

/* ---------- 店内搜索 ---------- */
.sh-srh { display: flex; flex-shrink: 0; align-items: center; width: 240px; height: 36px; margin-left: 12px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-bg); transition: var(--ease); }
.sh-srh:focus-within { border-color: var(--c-accent); box-shadow: 0 0 0 3px rgba(10, 111, 214, .12); }
.sh-srh input { flex: 1; min-width: 0; padding: 0 6px 0 14px; border: 0; outline: 0; background: transparent; color: var(--c-ink-2); font-size: var(--fs-xs); }
.sh-srh input:focus,
.sh-srh input:focus-visible { outline: none; box-shadow: none; }
.sh-srh button { display: flex; flex-shrink: 0; align-items: center; justify-content: center; width: 32px; height: 30px; margin-right: 3px; border: 0; border-radius: var(--r-pill); background: var(--c-accent); color: #fff; cursor: pointer; }
.sh-srh button svg { width: 15px; height: 15px; }

/* ---------- 二级导航 ---------- */
.sh-nav { border-top: 1px solid var(--c-line-2); }
.sh-nav__in { display: flex; gap: 4px; overflow-x: auto; }
.sh-nav__item { position: relative; padding: 12px 18px; color: var(--c-ink-2); font-size: var(--fs-sm); font-weight: 600; white-space: nowrap; text-decoration: none; transition: var(--ease); }
.sh-nav__item:hover { color: var(--c-accent); }
.sh-nav__item.is-on { color: var(--c-accent); }
.sh-nav__item.is-on::after { position: absolute; right: 18px; bottom: 0; left: 18px; height: 2px; border-radius: 2px 2px 0 0; background: var(--c-accent); content: ''; }

/* ---------- 模板差异：只改配色与处理 ---------- */
/* A 经典官网：深色底，显得稳重 */
.sh--a .sh-brand { background: linear-gradient(135deg, var(--c-dark) 0%, #123a63 60%, var(--c-accent-dark) 100%); }
.sh--a .sh-logo { border-color: rgba(255, 255, 255, .24); background: rgba(255, 255, 255, .96); }
.sh--a .sh-title__name { color: #fff; }
.sh--a .sh-title__ys { color: var(--c-dark-ink); }
.sh--a .sh-act { border-color: var(--c-dark-line); background: rgba(255, 255, 255, .08); color: var(--c-dark-ink); }
.sh--a .sh-act:hover { border-color: #fff; color: #fff; }
.sh--a .sh-act.is-on { border-color: var(--c-accent-light); background: rgba(59, 154, 232, .22); color: #fff; }
.sh--a .sh-act--web { border-color: var(--c-accent-light); background: var(--c-accent); color: #fff; }
.sh--a .sh-srh { border-color: var(--c-dark-line); background: rgba(255, 255, 255, .1); }
.sh--a .sh-srh input { color: #fff; }
.sh--a .sh-srh input::placeholder { color: var(--c-dark-muted); }

/* B 数据专业：白底细线，导航做成贴边的等宽字 */
.sh--b .sh-brand { border-bottom: 1px solid var(--c-line); }
.sh--b .sh-logo { border-radius: var(--r-xs); }
.sh--b .sh-title__name { font-family: var(--font-sans); letter-spacing: -.2px; }
.sh--b .sh-nav__in { gap: 0; }
.sh--b .sh-nav__item { padding: 12px 22px; font-family: var(--font-mono); font-size: var(--fs-xs); letter-spacing: .3px; }
.sh--b .sh-nav__item.is-on::after { right: 22px; left: 22px; }
.sh--b .sh-act { border-radius: var(--r-xs); }

/* ---------- B 专属单行官网头：logo+店名 左 / 导航中 / 关注+官网+搜索 右 ---------- */
/* 深红主色与 StoreTplB 的 --tb-red 保持一致（本组件在 .tb 作用域之外，需自持一份） */
.sh--b { --shb-red: #b02a26; --shb-red-dark: #8f221f; }
.shb-bar { border-bottom: 1px solid var(--c-line); background: var(--c-card); }
.shb-in { display: flex; align-items: center; gap: 16px; height: 64px; }
.shb-left { display: flex; flex-shrink: 0; align-items: center; gap: 10px; min-width: 0; text-decoration: none; }
.shb-logo { flex: 0 0 auto; width: 44px; height: 44px; object-fit: contain; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); }
.shb-logo--ph { display: flex; align-items: center; justify-content: center; color: var(--shb-red); font-size: 20px; font-weight: 800; }
.shb-name { overflow: hidden; max-width: 220px; color: var(--c-ink); font-size: 17px; font-weight: 800; white-space: nowrap; text-overflow: ellipsis; }
.shb-ys { overflow: hidden; max-width: 200px; color: var(--c-label); font-size: 12px; font-style: normal; font-weight: 400; white-space: nowrap; text-overflow: ellipsis; }
.shb-nav { display: flex; flex: 1 1 auto; align-items: center; justify-content: center; gap: 2px; overflow-x: auto; scrollbar-width: none; }
.shb-nav::-webkit-scrollbar { display: none; }
.shb-nav__item { position: relative; display: inline-flex; align-items: center; height: 64px; padding: 0 16px; color: var(--c-ink-2); font-size: var(--fs-sm); font-weight: 600; white-space: nowrap; text-decoration: none; transition: var(--ease); }
.shb-nav__item:hover { color: var(--shb-red); }
.shb-nav__item.is-on { color: var(--shb-red); }
.shb-nav__item.is-on::after { position: absolute; right: 16px; bottom: 0; left: 16px; height: 2px; border-radius: 2px 2px 0 0; background: var(--shb-red); content: ''; }
.shb-acts { display: flex; flex-shrink: 0; align-items: center; gap: 8px; }
/* B 的动作区换深红：官网按钮实心、搜索按钮、关注选中态 */
.sh--b .sh-act--web { border-color: var(--shb-red); background: var(--shb-red); }
.sh--b .sh-act--web:hover { border-color: var(--shb-red-dark); background: var(--shb-red-dark); color: #fff; }
.sh--b .sh-srh button { background: var(--shb-red); }
.sh--b .sh-act.is-on { border-color: var(--shb-red); background: rgba(176, 42, 38, .08); color: var(--shb-red); }
.sh--b .sh-srh { width: 200px; }
@media (max-width: 1100px) {
  .sh--b .sh-srh { width: 150px; }
  .shb-ys { display: none; }
}
@media (max-width: 1000px) {
  .shb-in { flex-wrap: wrap; height: auto; padding: 10px 0; row-gap: 0; }
  .shb-nav { order: 3; flex-basis: 100%; justify-content: flex-start; }
  .shb-nav__item { height: 44px; }
}

/* C 电商陈列：暖色强调，动作区更活泼 */
.sh--c .sh-brand { background: linear-gradient(90deg, var(--c-card) 0%, var(--c-accent-soft) 100%); }
.sh--c .sh-nav__item.is-on { color: var(--c-accent); }
.sh--c .sh-nav__item.is-on::after { background: var(--c-accent); }

/* ---------- 窄屏 ---------- */
@media (max-width: 1100px) {
  .sh-srh { width: 180px; }
  .sh-title__name, .sh-title__ys { max-width: 260px; }
}
@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .sh-brand__in { flex-wrap: wrap; gap: 12px; }
  .sh-logo { width: 52px; height: 52px; }
  .sh-title__name, .sh-title__ys { max-width: none; }
  .sh-acts { order: 3; width: 100%; margin-left: 0; overflow-x: auto; }
  .sh-srh { order: 4; width: 100%; margin-left: 0; }
  .sh-top__cur { display: none; }
}
</style>
