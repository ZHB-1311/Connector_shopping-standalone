// web-api-tk：给浏览器端「续期」反爬 token 的 Nitro 路由。
// 这个路径不在 /api 下，Apache 会转发给 Node（vhost 里只有 /api 等前缀走 PHP），
// 请求进来时 server/middleware/apiToken.ts 已经重签并下发新的 web_api_tk cookie，这里只负责把 token 回给前端。
export default defineEventHandler((event) => {
  // context 上存的是「绑定浏览器真实 IP」的那一份；apiToken 是 SSR 专用的 'ssr' 标记，不能给浏览器用
  return { token: (event.context.apiTokenBrowser as string) || '' }
})
