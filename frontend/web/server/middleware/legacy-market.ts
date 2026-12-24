// 旧路由 301 到电子元件交易模块新路由（PRD 3.3 / 3.4）
export default defineEventHandler((event) => {
  const url = getRequestURL(event)
  const path = url.pathname
  const q = url.search || ''

  const redirects: Array<[RegExp, (m: RegExpMatchArray) => string]> = [
    [/^\/supply\/?$/, () => '/market'],
    [/^\/supply\/list\/?$/, () => '/market/sale'],
    [/^\/supply\/(\d+)\/?$/, (m) => `/market/sale/${m[1]}`],
    [/^\/user\/supply\/?$/, () => '/user/market/sale'],
    [/^\/user\/supply\/edit\/?$/, () => `/market/sale/publish${q}`],
    [/^\/user\/purchase\/?$/, () => `/user/market/purchase${q}`],
    // /user/collect 不再 301：pages/user/collect.vue 商品收藏页已启用（会员中心侧栏「我的收藏」指向它）
  ]

  for (const [re, to] of redirects) {
    const m = path.match(re)
    if (m) return sendRedirect(event, to(m), 301)
  }
})
