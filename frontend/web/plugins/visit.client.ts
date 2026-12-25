// 网站访问记录：客户端每次进入/切换页面时向后端上报一次，后端按「用户/IP + 日期」聚合次数
// 只注册在客户端（.client.ts），SSR 首屏由水合后的同一次上报覆盖，不需要服务端请求
export default defineNuxtPlugin(() => {
  // 拿到 Nuxt 路由实例，用 afterEach 监听页面切换
  const router = useRouter()
  // 记录上一次上报的路径与时间，防止插件注册时机导致同一页面重复计数
  let lastPath = ''
  // 上次上报的时间戳（毫秒）
  let lastAt = 0

  // report：上报一次页面访问；同一路径 1.5 秒内重复触发直接忽略，失败静默不影响浏览
  function report(path: string) {
    // 当前时间戳
    const now = Date.now()
    // 同一路径且在防抖窗口内就跳过
    if (path === lastPath && now - lastAt < 1500) return
    // 记下本次路径与时间
    lastPath = path
    // 记下本次时间
    lastAt = now
    // 走统一封装：自动带反爬 token 与登录 JWT，失败也不弹错
    apiPost('/api/webVisit/record', { path }).catch(() => {})
  }

  // 路由切换完成（包括客户端跳转）后上报新页面
  router.afterEach((to, _from, failure) => {
    // 导航失败（被守卫拦截/取消）不算访问
    if (failure) return
    // 上报目标页面完整路径（含查询参数）
    report(to.fullPath)
  })

  // 兜底：如果初始导航在插件注册前已完成，afterEach 不会再触发，这里补报当前页
  if (router.currentRoute.value.matched.length) {
    // 上报当前已有路由
    report(router.currentRoute.value.fullPath)
  }
})
