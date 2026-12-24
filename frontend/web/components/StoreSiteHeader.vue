<template>
  <header class="ssh">
    <!-- 顶部信息条：全站入口 + 店铺名 + 联系方式 + 用户状态（对齐参考站 szhoauc 的 top 条） -->
    <div class="ssh-top">
      <div class="ssh-wrap ssh-top__in">
        <NuxtLink class="ssh-top__home" to="/">电子元件之家</NuxtLink>
        <span class="ssh-top__sep">|</span>
        <span class="ssh-top__cur">{{ name || '店铺' }}</span>
        <div class="ssh-top__info">
          <span v-if="contactPhone" class="ssh-top__item">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
            {{ contactPhone }}
          </span>
          <span v-if="contactEmail" class="ssh-top__item">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
            {{ contactEmail }}
          </span>
        </div>
        <div class="ssh-top__links">
          <template v-if="loggedIn">
            <span class="ssh-top__hi">{{ user?.name || '会员' }}</span>
            <NuxtLink to="/user">个人中心</NuxtLink>
            <NuxtLink to="/cart">购物车</NuxtLink>
            <a href="javascript:;" @click.prevent="onLogout">退出</a>
          </template>
          <NuxtLink v-else to="/login">登录 / 注册</NuxtLink>
        </div>
      </div>
    </div>

    <!-- 品牌头：LOGO + 店名/卖点 左，店内搜索 + 关注/动作 右 -->
    <div class="ssh-header">
      <div class="ssh-wrap ssh-header__in">
        <NuxtLink class="ssh-logo" :to="homeTo" :title="name">
          <img v-if="logo && !logoFail" :src="logo" :alt="name" @error="logoFail = true">
          <span v-else class="ssh-logo__ph">{{ (name || '?').slice(0, 1) }}</span>
        </NuxtLink>

        <div class="ssh-title">
          <h1 class="ssh-title__name">{{ name || '店铺' }}</h1>
          <p class="ssh-title__ys">{{ ys || `主营 ${mainCate || '电子元器件'} · 平台认证商家` }}</p>
        </div>

        <div class="ssh-tools">
          <form class="ssh-srh" @submit.prevent="doSearch">
            <input v-model="kw" type="text" placeholder="搜索本店型号、品名">
            <button type="submit">搜索</button>
          </form>
          <button class="ssh-act" :class="{ 'is-on': isFollow }" type="button" @click="onFollow">
            {{ isFollow ? '已关注' : '关注店铺' }}
            <em v-if="followNum" class="num">{{ followNum }}</em>
          </button>
          <a v-if="webUrl" class="ssh-act ssh-act--web" href="javascript:;" @click.prevent="openWeb">品牌官网</a>
        </div>
      </div>
    </div>

    <!-- 导航条：深色通栏，当前项蓝底（对齐参考站 nav） -->
    <nav class="ssh-nav">
      <div class="ssh-wrap ssh-nav__in">
        <NuxtLink
          v-for="m in menus"
          :key="m.key"
          class="ssh-nav__item"
          :class="{ 'is-on': current === m.key }"
          :to="m.to"
        >{{ m.label }}</NuxtLink>
      </div>
    </nav>
  </header>
</template>

<script setup lang="ts">
// StoreSiteHeader：店铺迷你站统一头部（顶部信息条 + 品牌头 + 导航条），所有店铺子页共用。
// 布局借鉴参考企业站的紧凑三段式：信息条放联系方式，品牌头放 LOGO/搜索，导航条做深色通栏。
const route = useRoute()
const { id, info, isFollow, refreshStoreDetail } = await useStoreDetail()
const { loggedIn, user, logout } = useAuth()

// kw：店内搜索关键词
const kw = ref('')
// logoFail：LOGO 加载失败标记，失败后回退成店名首字占位
const logoFail = ref(false)

// name：店铺名，去首尾空白
const name = computed(() => String(info.value?.name || '').trim())
// logo：店铺 LOGO 地址
const logo = computed(() => String(info.value?.shop_logo || '').trim())
// ys：店铺一句话卖点
const ys = computed(() => String(info.value?.ys || '').trim())
// mainCate：主营类目名，卖点为空时拼默认副标题
const mainCate = computed(() => String(info.value?.cname || '').replace(/---/g, '').trim())
// followNum：关注人数
const followNum = computed(() => Number(info.value?.follow_num || 0))
// contactPhone：顶部条展示的联系电话（主电话优先）
const contactPhone = computed(() => String(info.value?.phone || info.value?.tel || '').trim())
// contactEmail：顶部条展示的联系邮箱
const contactEmail = computed(() => String(info.value?.email || '').trim())

// homeTo / catalogTo：店铺首页与产品中心地址
const homeTo = computed(() => `/store/${id.value}/about`)
const catalogTo = computed(() => `/store/${id.value}/product`)

// webUrl：官网地址补协议；非 http(s) 一律视为无效，防止 javascript: 注入
const webUrl = computed(() => {
  // 先取出去空白后的原始值
  const w = String(info.value?.web || '').trim()
  // 空串直接返回空
  if (!w) return ''
  // 已经带协议直接使用
  if (/^https?:\/\//i.test(w)) return w
  // 裸域名补 https
  if (/^[\w-]+(\.[\w-]+)+/.test(w)) return `https://${w}`
  // 其它值视为无效
  return ''
})

// current：当前高亮导航项，按路由路径和 hash 判断
const current = computed(() => {
  // 取当前路径
  const p = route.path
  // about 页按 hash 区分区块
  if (p.endsWith('/about')) {
    // 公司介绍锚点
    if (route.hash === '#company') return 'company'
    // 资质荣誉锚点
    if (route.hash === '#honor') return 'honor'
    // 联系我们锚点
    if (route.hash === '#contact') return 'contact'
    // 其它算首页
    return 'home'
  }
  // 产品中心
  if (p.endsWith('/product')) return 'catalog'
  // 新闻资讯
  if (p.endsWith('/news')) return 'news'
  // 期刊
  if (p.endsWith('/journal')) return 'journal'
  // 兜底
  return 'home'
})

// menus：导航项；产品中心用真实路由，其它锚点指向 about 页内模块
const menus = computed(() => {
  // 店铺首页地址
  const home = `/store/${id.value}/about`
  // 产品中心地址
  const catalog = `/store/${id.value}/product`
  // 返回导航数组，顺序参考企业站：首页 / 产品中心 / 公司介绍 / 资质荣誉 / 新闻资讯 / 联系我们
  return [
    // 首页
    { key: 'home', label: '首页', to: home },
    // 产品中心
    { key: 'catalog', label: '产品中心', to: catalog },
    // 公司介绍
    { key: 'company', label: '公司介绍', to: `${home}#company` },
    // 资质荣誉
    { key: 'honor', label: '资质荣誉', to: `${home}#honor` },
    // 新闻资讯
    { key: 'news', label: '新闻资讯', to: `/store/${id.value}/news` },
    // 店铺期刊
    { key: 'journal', label: '店铺期刊', to: `/store/${id.value}/journal` },
    // 联系我们
    { key: 'contact', label: '联系我们', to: `${home}#contact` }
  ]
})

// openWeb：外链先确认再新窗口打开，避免买家误点丢失会话
function openWeb() {
  // 取可用官网地址
  const w = webUrl.value
  // 没有地址或非浏览器环境直接返回
  if (!w || !import.meta.client) return
  // 二次确认
  if (window.confirm(`温馨提示\n即将跳转到第三方网站，请注意您的账号和财产安全。\n${w}`)) {
    // 新窗口打开并断开 opener
    window.open(w, '_blank', 'noopener')
  }
}

// onFollow：点关注时切换关注状态；未登录先去登录再回本页
async function onFollow() {
  // 未登录跳登录页，带上当前地址便于回跳
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  // 调接口后刷新详情，让按钮与人数同步
  try {
    // type=1 关注，type=2 取消
    await apiPost('/api/webStore/follow', { seller_id: id.value, type: isFollow.value ? 2 : 1 })
    // 刷新详情缓存
    await refreshStoreDetail()
  } catch (e) { /* useApi 已提示 */ }
}

// doSearch：店内搜索——带关键词跳到本店产品中心做结果内过滤
function doSearch() {
  // 去首尾空白
  const w = kw.value.trim()
  // 空关键词不跳转
  if (!w) return
  // 跳产品中心并带 keyword 参数
  navigateTo({ path: catalogTo.value, query: { keyword: w } })
}

// onLogout：退出登录并留在当前店铺页
async function onLogout() {
  // 调退出并回跳当前完整路径
  await logout(route.fullPath)
}
</script>

<style scoped>
.ssh { background: #fff; }
.ssh-wrap { width: 1200px; max-width: calc(100% - 28px); margin: 0 auto; }

/* 顶部信息条 */
.ssh-top { border-bottom: 1px solid #e8eef4; background: #f3f6f9; color: #5a6b80; font-size: 12px; }
.ssh-top__in { display: flex; align-items: center; gap: 10px; height: 34px; }
.ssh-top__home { color: #3d5063; font-weight: 600; text-decoration: none; }
.ssh-top__home:hover { color: #0094e7; }
.ssh-top__sep { color: #c6d2de; }
.ssh-top__cur { overflow: hidden; max-width: 220px; color: #7a8a9c; white-space: nowrap; text-overflow: ellipsis; }
.ssh-top__info { display: flex; align-items: center; gap: 16px; margin-left: 14px; }
.ssh-top__item { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
.ssh-top__item svg { width: 13px; height: 13px; color: #0094e7; }
.ssh-top__links { display: flex; align-items: center; gap: 12px; margin-left: auto; }
.ssh-top__links a { color: #5a6b80; text-decoration: none; }
.ssh-top__links a:hover { color: #0094e7; }

/* 品牌头 */
.ssh-header { border-bottom: 1px solid #eef2f6; background: #fff; }
.ssh-header__in { display: flex; align-items: center; gap: 14px; padding: 14px 0; }
.ssh-logo { display: flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 54px; height: 54px; overflow: hidden; border: 1px solid #e4eaf1; border-radius: 6px; background: #fff; text-decoration: none; }
.ssh-logo img { display: block; width: 100%; height: 100%; object-fit: contain; }
.ssh-logo__ph { display: inline-flex; align-items: center; justify-content: center; width: 100%; height: 100%; background: linear-gradient(135deg, #e9f1fc, #dbeafe); color: #0b78c8; font-size: 23px; font-weight: 800; }
.ssh-title { min-width: 0; }
.ssh-title__name { overflow: hidden; max-width: 520px; margin: 0; color: #16324d; font-size: 21px; font-weight: 800; line-height: 1.25; white-space: nowrap; text-overflow: ellipsis; }
.ssh-title__ys { overflow: hidden; max-width: 520px; margin: 4px 0 0; color: #7a8a9c; font-size: 13px; white-space: nowrap; text-overflow: ellipsis; }
.ssh-tools { display: flex; flex: 0 0 auto; align-items: center; gap: 8px; margin-left: auto; }
.ssh-srh { display: flex; align-items: center; width: 250px; height: 36px; border: 1px solid #dbe4ee; border-radius: 4px; background: #fff; overflow: hidden; }
.ssh-srh:focus-within { border-color: #0094e7; }
.ssh-srh input { flex: 1; min-width: 0; height: 100%; padding: 0 10px; border: 0; outline: 0; background: transparent; color: #16324d; font-size: 13px; }
.ssh-srh button { flex: 0 0 auto; height: 100%; padding: 0 15px; border: 0; background: #0094e7; color: #fff; font-size: 13px; cursor: pointer; }
.ssh-srh button:hover { background: #007fc7; }
.ssh-act { display: inline-flex; align-items: center; gap: 4px; height: 36px; padding: 0 12px; border: 1px solid #dbe4ee; border-radius: 4px; background: #fff; color: #3d5063; font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; transition: var(--ease); }
.ssh-act:hover { border-color: #0094e7; color: #0094e7; }
.ssh-act.is-on { border-color: #0094e7; background: #eaf6fe; color: #0094e7; }
.ssh-act em { font-style: normal; }
.ssh-act--web { border-color: #0094e7; background: #0094e7; color: #fff; }
.ssh-act--web:hover { border-color: #007fc7; background: #007fc7; color: #fff; }

/* 导航条 */
.ssh-nav { background: #2f3b48; }
.ssh-nav__in { display: flex; align-items: stretch; height: 46px; overflow-x: auto; scrollbar-width: none; }
.ssh-nav__in::-webkit-scrollbar { display: none; }
.ssh-nav__item { display: inline-flex; flex: 0 0 auto; align-items: center; padding: 0 34px; color: #fff; font-size: 15px; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .2s ease; }
.ssh-nav__item:hover { background: #0094e7; color: #fff; }
.ssh-nav__item.is-on { background: #0094e7; color: #fff; }

/* 窄屏 */
@media (max-width: 1100px) {
  .ssh-srh { width: 190px; }
  .ssh-title__name, .ssh-title__ys { max-width: 300px; }
  .ssh-nav__item { padding: 0 22px; }
}
@media (max-width: 900px) {
  .ssh-top__info { display: none; }
  .ssh-top__in { height: 32px; }
  .ssh-header__in { flex-wrap: wrap; gap: 10px; padding: 12px 0; }
  .ssh-title__name { max-width: none; font-size: 18px; }
  .ssh-title__ys { max-width: none; }
  .ssh-tools { flex: 1 1 100%; margin-left: 0; }
  .ssh-srh { flex: 1 1 auto; width: auto; }
  .ssh-nav__in { height: 42px; }
  .ssh-nav__item { padding: 0 18px; font-size: 14px; }
  .ssh-top__cur { display: none; }
}
</style>
