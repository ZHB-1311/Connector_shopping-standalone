// SSR 页面响应必须要求浏览器重新验证：页面样式内嵌在 HTML 里，而 nitro 默认对
// HTML 不下发 Cache-Control，浏览器会启发式缓存——发版后未强刷的浏览器会一直
// 渲染旧页面（商品详情页大屏居中修复后，未清缓存的设备仍显示旧布局即此原因）。
// 现在统一用 no-store：缓存政策由服务端决定，页面里含「隐藏商品图」等敏感口径，
// 不允许浏览器存储后复用；带内容哈希的 /_nuxt/ 构建产物仍走 immutable 长缓存。
export default defineEventHandler((event) => {
  const url = event.node.req.url || ''
  // 带 hash 的构建产物由 nitro 静态处理自行下发 immutable 长缓存，不要覆盖
  if (url.startsWith('/_nuxt/')) return
  event.node.res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
  event.node.res.setHeader('Pragma', 'no-cache')
})
