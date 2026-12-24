<template>
  <div class="user_container">
    <div class="user_content">
      <aside class="us-side">
        <NuxtLink class="us-side__brand" to="/user">
          <span class="us-side__brand-ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10.6 12 4l8 6.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /><path d="M6 10v9.2h12V10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
          <span class="us-side__brand-txt">
            <b>会员中心</b>
            <em>Member Center</em>
          </span>
        </NuxtLink>

        <nav class="us-nav">
          <section v-for="(sec, si) in menu" :key="si" class="us-group" :class="{ 'is-open': isOpen(sec.title) }">
            <button class="us-group__head" type="button" @click="toggle(sec.title)">
              <span class="us-group__ico" v-html="sec.icon"></span>
              <span class="us-group__name">{{ sec.title }}</span>
              <span class="us-group__cnt num">{{ sec.links.length }}</span>
              <svg class="us-group__caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9.5 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </button>

            <ul class="us-group__links">
              <li v-for="item in sec.links" :key="item.to + item.label">
                <NuxtLink class="us-item" :class="{ 'is-active': isActive(item.to) }" :to="item.to">
                  <span class="us-item__ico" v-html="linkIcon(item.label)"></span>
                  <span class="us-item__txt">{{ item.label }}</span>
                </NuxtLink>
              </li>
            </ul>
          </section>
        </nav>
      </aside>

      <NuxtPage />
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
definePageMeta({ middleware: 'auth' })
const route = useRoute()
const { fetchUser } = useAuth()

/* 分组线性图标 */
const G_ICON = {
  order: '<svg viewBox="0 0 24 24"><rect x="4.5" y="3.5" width="15" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 3.5h6v3H9z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  user: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8.4" r="3.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5 20c.7-3.6 3.4-5.6 7-5.6s6.3 2 7 5.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  shop: '<svg viewBox="0 0 24 24"><path d="M4 9.5 5.6 4.5h12.8L20 9.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 9.5h16v9.2a1.3 1.3 0 0 1-1.3 1.3H5.3A1.3 1.3 0 0 1 4 18.7z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9.5 20v-5.6h5V20" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
  quote: '<svg viewBox="0 0 24 24"><path d="M4.5 5.5h15v10h-9l-4 3.4v-3.4h-2z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M8.5 10.5h7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  buy: '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m16 16 4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
  supply: '<svg viewBox="0 0 24 24"><path d="M3.5 8.5 12 4.2l8.5 4.3-8.5 4.3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M3.5 8.5v7.3L12 20l8.5-4.2V8.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
}

/* 链接线性图标（按关键词匹配） */
const L_ICON = {
  order: '<svg viewBox="0 0 24 24"><rect x="4.5" y="3.5" width="15" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  integral: '<svg viewBox="0 0 24 24"><path d="M12 4.2 14.3 9l5.2.7-3.8 3.6.9 5.2-4.6-2.5-4.6 2.5.9-5.2L4.5 9.7 9.7 9z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
  after: '<svg viewBox="0 0 24 24"><path d="M20 12a8 8 0 1 1-2.6-5.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M20 4.5V9h-4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
  wallet: '<svg viewBox="0 0 24 24"><rect x="3.5" y="6" width="17" height="12.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 10h17" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="16.5" cy="14.2" r="1.1" fill="currentColor"/></svg>',
  coupon: '<svg viewBox="0 0 24 24"><path d="M3 8.5V6.5h18v2a2.5 2.5 0 0 0 0 5v2H3v-2a2.5 2.5 0 0 0 0-5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>',
  bell: '<svg viewBox="0 0 24 24"><path d="M6.5 10a5.5 5.5 0 0 1 11 0v4.4l1.5 2.6H5l1.5-2.6z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M10 19.4a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  list: '<svg viewBox="0 0 24 24"><path d="M8 6.5h11M8 12h11M8 17.5h11" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="4.6" cy="6.5" r="1.2" fill="currentColor"/><circle cx="4.6" cy="12" r="1.2" fill="currentColor"/><circle cx="4.6" cy="17.5" r="1.2" fill="currentColor"/></svg>',
  heart: '<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-9.4A4.1 4.1 0 0 1 12 7.6a4.1 4.1 0 0 1 7 3c0 5-7 9.4-7 9.4Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>',
  user: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8.4" r="3.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5 20c.7-3.6 3.4-5.6 7-5.6s6.3 2 7 5.6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  pin: '<svg viewBox="0 0 24 24"><path d="M12 21s6-5.3 6-10a6 6 0 1 0-12 0c0 4.7 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="10.6" r="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
  lock: '<svg viewBox="0 0 24 24"><rect x="4.5" y="10.5" width="15" height="9.5" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10.5V7.6a4 4 0 0 1 8 0v2.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  doc: '<svg viewBox="0 0 24 24"><path d="M6.5 3.5h7L19 9v11.5H6.5z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M13 3.5V9h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9.5 13h6M9.5 16.5h4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
  badge: '<svg viewBox="0 0 24 24"><path d="M12 3.5 14.6 6l3.5-.3.6 3.4 2.6 2.4-2 2.8.6 3.4-3.4.6L12 21l-2.4-2.7-3.4-.6.6-3.4-2-2.8L7.3 9l.6-3.4L11.4 6z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>',
  chat: '<svg viewBox="0 0 24 24"><path d="M4.5 5.5h15v10h-9l-4 3.4v-3.4h-2z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>',
  search: '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m16 16 4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
  box: '<svg viewBox="0 0 24 24"><path d="M3.5 8.5 12 4.2l8.5 4.3-8.5 4.3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M3.5 8.5v7.3L12 20l8.5-4.2V8.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>'
}
const L_RULES: [RegExp, keyof typeof L_ICON][] = [
  [/售后|退换|退款/, 'after'],
  [/积分订单/, 'integral'],
  [/积分/, 'integral'],
  [/余额|资金/, 'wallet'],
  [/优惠券/, 'coupon'],
  [/消息|通知/, 'bell'],
  [/BOM/i, 'list'],
  [/收藏/, 'heart'],
  [/地址/, 'pin'],
  [/密码|账户密码/, 'lock'],
  [/开票|发票/, 'doc'],
  [/入驻|认证/, 'badge'],
  [/报价/, 'chat'],
  [/求购/, 'search'],
  [/供应/, 'box'],
  [/订单/, 'order'],
  [/资料|个人/, 'user']
]
function linkIcon(label: string): string {
  for (const [re, key] of L_RULES) if (re.test(String(label))) return L_ICON[key]
  return L_ICON.list
}

// menu：会员中心侧栏分组；各项链接互不重复（isActive 按路由匹配，重复链接会多项同时高亮）。
// 认证信息 = /user/quality（营业执照/身份实名，sp_user_company_license），入驻申请 = /apply（商户入驻），两者分开
const menu = [
  {
    title: '我的订单',
    icon: G_ICON.order,
    links: [
      { to: '/user/order', label: '我的订单' },
      { to: '/user/afterOrder', label: '订单售后' },
      { to: '/user/balance', label: '我的余额' }
    ]
  },
  {
    title: '个人中心',
    icon: G_ICON.user,
    links: [
      { to: '/user/coupon', label: '优惠券' },
      { to: '/user/integral', label: '我的积分' },
      { to: '/user/note', label: '消息中心' },
      { to: '/user/bom', label: '历史BOM' },
      { to: '/user/collect', label: '我的收藏' },
      { to: '/user/personal', label: '个人资料' },
      { to: '/user/address', label: '我的地址' },
      { to: '/user/invoice', label: '开票资料' }
    ]
  },
  {
    title: '商户中心',
    icon: G_ICON.shop,
    links: [
      { to: '/apply', label: '入驻申请' },
      { to: '/user/quality', label: '认证信息' }
    ]
  },
  {
    title: '内容管理',
    icon: G_ICON.supply,
    links: [
      { to: '/user/market/sale', label: '我的出售' },
      { to: '/user/market/purchase', label: '我的求购' },
      { to: '/user/market/favorites', label: '我的收藏' },
      { to: '/user/market/blocks', label: '我的屏蔽' }
    ]
  }
]

/* 默认展开「我的订单」「个人中心」，其余折叠；点击可切换 */
const DEFAULT_OPEN = ['我的订单', '个人中心']
const openMap = reactive<Record<string, boolean>>(
  Object.fromEntries(menu.map((m) => [m.title, DEFAULT_OPEN.includes(m.title)]))
)
function isOpen(title: string) {
  return !!openMap[title]
}
function toggle(title: string) {
  openMap[title] = !openMap[title]
}

function isActive(to: string) {
  return route.path === to || route.path.startsWith(to + '/')
}

await fetchUser()
</script>

<style scoped>
/* 两栏改 flex：主题原布局是 侧栏240 + 间距20 + 内容970 = 1230 恰好塞满 1230 容器的浮动，
   零富余时浏览器缩放/亚像素取整会让内容列整块掉到侧栏下方；flex 项只收缩不换行，彻底杜绝 */
.user_content {
  display: flex;
  align-items: flex-start;
  gap: 20px;
}
.user_content > :deep(.content_detail),
.user_content > :deep(.main-content) {
  float: none;
  flex: 1 1 auto;
  width: auto;
  min-width: 0;
  margin-left: 0;
}

/* 侧栏：覆盖主题的两列平铺 / 分隔线样式 */
.us-side {
  flex: 0 0 auto;
  width: 240px;
  overflow: hidden;
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
}
.us-side__brand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 16px 14px;
  border-bottom: 1px solid var(--c-line);
  text-decoration: none;
}
.us-side__brand-ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 34px;
  height: 34px;
  border-radius: var(--r-sm);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  color: #fff;
  box-shadow: 0 6px 14px rgba(0, 148, 232, 0.28);
}
.us-side__brand-ico svg {
  width: 18px;
  height: 18px;
}
.us-side__brand-txt {
  display: flex;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}
.us-side__brand-txt b {
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.us-side__brand-txt em {
  color: var(--c-label);
  font-size: 11px;
  font-style: normal;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.us-nav {
  padding: 8px 10px 12px;
}
.us-group {
  margin-bottom: 2px;
}
.us-group__head {
  display: flex;
  align-items: center;
  gap: 9px;
  width: 100%;
  height: 40px;
  padding: 0 8px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-muted);
  cursor: pointer;
  text-align: left;
  transition: var(--ease, all 0.2s ease-in-out);
}
.us-group__head:hover {
  background: var(--c-bg);
}
.us-group__ico {
  display: inline-flex;
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
}
.us-group__ico :deep(svg) {
  width: 100%;
  height: 100%;
  display: block;
}
.us-group__name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  font-size: 14px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.us-group__cnt {
  flex: 0 0 auto;
  padding: 0 7px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-dark-muted);
  font-size: 11px;
  line-height: 1.7;
}
.us-group__caret {
  flex: 0 0 auto;
  width: 12px;
  height: 12px;
  color: var(--c-line);
  transition: transform 0.24s ease;
}
.us-group.is-open .us-group__caret {
  transform: rotate(180deg);
}
.us-group.is-open .us-group__ico,
.us-group.is-open .us-group__name {
  color: var(--c-accent);
}
.us-group__links {
  margin: 0;
  padding: 0;
  list-style: none;
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.28s ease;
}
.us-group.is-open .us-group__links {
  max-height: 420px;
}
.us-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  height: 34px;
  padding: 0 8px 0 30px;
  border-radius: var(--r-sm);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease, all 0.2s ease-in-out);
}
.us-item::before {
  content: '';
  position: absolute;
  left: 16px;
  top: 8px;
  bottom: 8px;
  width: 3px;
  border-radius: 2px;
  background: transparent;
  transition: background 0.2s ease;
}
.us-item__ico {
  display: inline-flex;
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.us-item__ico :deep(svg) {
  width: 100%;
  height: 100%;
  display: block;
}
.us-item__txt {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.us-item:hover {
  background: var(--c-bg);
  color: var(--c-ink-2);
}
.us-item.is-active {
  background: var(--c-blue-soft);
  color: var(--c-accent);
  font-weight: 600;
}
.us-item.is-active::before {
  background: var(--c-accent);
}
.us-item.is-active .us-item__ico {
  color: var(--c-accent);
}

@media (max-width: 900px) {
  .us-side {
    width: 100%;
    float: none;
    margin-bottom: 14px;
  }
}
</style>
