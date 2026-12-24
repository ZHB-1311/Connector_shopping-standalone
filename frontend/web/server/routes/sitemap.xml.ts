// 动态站点地图
export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig(event)
  // apiBase 为空时回退到当前请求的 origin；SSR 取数仍走同源
  const base = (config.public.apiBase as string) || getRequestURL(event).origin
  // sitemap 的 <loc> 用站点自身地址：优先 NUXT_PUBLIC_SITE_URL，其次当前请求 origin
  const site = (config.public.siteUrl as string) || getRequestURL(event).origin

  // 求购 / 求购详情需要登录（noindex），不进 sitemap；/supply 已 301 到 /market
  const urls: string[] = ['/', '/brand', '/promo', '/article', '/journal', '/store', '/coupon', '/integral', '/seckill', '/market', '/clearance', '/bom', '/replace']

  try {
    const cates: any = await $fetch(`${base}/api/goodsCate/index`)
    if (cates?.code === 0 && Array.isArray(cates.data)) {
      for (const c of cates.data) urls.push(`/cate/${c.id}`)
    }
  } catch { /* ignore */ }

  // 清仓商品详情走登录墙（D-03），从 sitemap 排除
  let clearanceIds = new Set<string>()
  try {
    const res: any = await $fetch(`${base}/api/webClearance/ids`)
    const list = Array.isArray(res?.data) ? res.data : []
    clearanceIds = new Set(list.map((x: any) => String(x)))
  } catch { /* ignore */ }

  try {
    const hot: any = await $fetch(`${base}/api/goods/getHot`, { params: { limit: 200 } })
    const list = hot?.data?.data || []
    for (const g of list) {
      if (clearanceIds.has(String(g.id))) continue
      urls.push(`/goods/${g.id}`)
    }
  } catch { /* ignore */ }

  const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${urls.map((u) => `  <url><loc>${site}${u}</loc></url>`).join('\n')}
</urlset>`

  setHeader(event, 'Content-Type', 'application/xml; charset=utf-8')
  return body
})
