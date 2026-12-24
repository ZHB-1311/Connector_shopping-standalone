// Nuxt3 前台配置：SSR + 同源 /api（开发经 devProxy 代理到线上后端）。
// 视觉：直接复用旧 PC 主题样式（/statics/home/default/css/*），按旧模板结构还原。
// 仅加载全局基础样式；各页面专属 CSS 用 usePageCss() 按页加载，避免跨页选择器冲突。
// 顺序对齐旧站 <head>：bootstrap → style → iconfont → layui。
// layui 必须排在 bootstrap 之后，否则 bootstrap 的 `ol,ul{padding-left:2rem;margin-bottom:1rem}`
// 会盖过 layui 的 `*{margin:0;padding:0}` 重置，导致全站列表多出缩进与下边距。
const baseCss = [
  '/statics/home/default/css/bootstrap.min.css',
  '/statics/home/default/css/meanmenu.min.css',
  '/statics/home/default/css/style.css',
  '/statics/home/default/css/iconfont.css',
  '/statics/js/layui/css/layui.css',
  '/statics/home/default/css/iconfont1.css',
  '/statics/home/default/css/all.min.css',
  '/statics/home/default/swiper/swiper-bundle.min.css',
  '/statics/home/default/css/animate.css'
]

export default defineNuxtConfig({
  ssr: true,
  devtools: { enabled: false },
  css: ['~/assets/css/main.css', '~/assets/css/user-center.css'],
  // D-01：旧入口 /supply 301 到供应求购；供应列表迁至 /supply/list
  // D-02：入驻申请页迁出用户中心，/user/apply 301 到独立落地页 /apply（全宽横幅、公开可访问）
  routeRules: {
    '/supply': { redirect: { to: '/market', statusCode: 301 } },
    '/supply/': { redirect: { to: '/market', statusCode: 301 } },
    '/user/apply': { redirect: { to: '/apply', statusCode: 301 } }
  },
  runtimeConfig: {
    // 反爬 token 签名密钥：必须与后端 PHP .env 的 WEB_API_TOKEN_SECRET 完全一致。
    // 这个键必须在 runtimeConfig 里显式声明，否则 Nitro 不会注入 NUXT_WEB_API_TOKEN_SECRET，
    // 中间件会用空串签名 → 所有 /api 请求被 PHP 判 403（首页因此全空白）。
    webApiTokenSecret: process.env.NUXT_WEB_API_TOKEN_SECRET || '',
    // SSR 服务端取数专用：nitro 内部 $fetch 相对路径会被当成前端路由而非 devProxy，
    // 必须给完整后端地址；默认本地开发地址，生产部署用 NUXT_SERVER_API_BASE 覆盖
    serverApiBase: process.env.NUXT_SERVER_API_BASE || 'http://127.0.0.1:8000',
    public: {
      // 生产同源；如需指向独立域名可覆盖
      apiBase: process.env.NUXT_PUBLIC_API_BASE || '',
      // 站点自身地址（sitemap 等用）；留空则取当前请求 origin
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || ''
    }
  },
  nitro: {
    devProxy: {
      // 全部指向本地后端（php think run），本地运行与线上完全独立，无任何线上回退；
      // devProxy 会剥掉 /api 等前缀，target 需带上同名后缀
      '/api': { target: (process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000') + '/api', changeOrigin: true },
      // /index 是旧 PC 应用（海报生成页的取数/计数接口都在 /index/index/*，不经 /api），
      // 不代理的话本地这张页面取不到分类与商品，只能看到空壳
      '/index': { target: (process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000') + '/index', changeOrigin: true },
      // /storage（后台上传图片）与 /statics（主题 CSS/JS/图片）由本地后端的 public/ 目录直接服务；
      // 这两个目录是部署产物不在 git 里，需从既有部署拷贝到 public/ 下，否则样式与图片 404
      '/storage': { target: (process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000') + '/storage', changeOrigin: true },
      '/statics': { target: (process.env.DEV_PROXY_TARGET || 'http://127.0.0.1:8000') + '/statics', changeOrigin: true }
    }
  },
  app: {
    head: {
      title: '电子元器件之家',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' }
      ],
      link: baseCss.map((href) => ({ rel: 'stylesheet', href }))
    }
  }
})
