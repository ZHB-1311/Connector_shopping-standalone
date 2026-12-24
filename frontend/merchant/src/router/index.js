import { createRouter, createWebHashHistory } from 'vue-router'
import { useUserStore } from '@/store/user'
import { registerMenuRoutes } from './dynamic'

const routes = [
  { path: '/login', name: 'login', component: () => import('@/views/login/index.vue') },
  {
    path: '/',
    name: 'root',
    component: () => import('@/layout/index.vue'),
    redirect: '/index/home',
    children: [
      {
        path: 'index/home',
        name: 'home',
        component: () => import('@/views/home/index.vue'),
        meta: { title: '首页预览', group: '首页' }
      },
      {
        path: 'goods/index',
        name: 'goods-index',
        component: () => import('@/views/goods/index.vue'),
        meta: { title: '商品管理', group: '商品' }
      },
      {
        path: 'goods/add',
        name: 'goods-add',
        component: () => import('@/views/goods/edit.vue'),
        meta: { title: '添加商品', group: '商品' }
      },
      {
        path: 'goods/edit',
        name: 'goods-edit',
        component: () => import('@/views/goods/edit.vue'),
        meta: { title: '编辑商品', group: '商品' }
      }
    ]
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', redirect: '/index/home' }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

// 全局守卫：校验登录 + 还原菜单并注册动态路由。
// 深链接/刷新时首次导航发生在动态路由注册之前，会解析成「无匹配」→ 空白；
// 注册完若本次确有新增且当前路由未匹配，重定向一次让 router 重新解析。
router.beforeEach((to) => {
  const userStore = useUserStore()
  // 只认商户端自己的登录态（merchant_token）；不能读 admin_token——与 /backend 管理后台同源共享
  // localStorage，历史版本用同名键导致「登录过管理后台的浏览器点供应商登录直接进商户中心」
  const token = userStore.token || localStorage.getItem('merchant_token')

  // PC 身份校验：商户会话绑定的 PC 账号（merchant_bound，登录那一刻的 PC cookie token）
  // 与当前 PC cookie 不一致——说明 PC 已切换账号/登出/cookie 过期重登——立即作废商户会话，
  // 防止商户后台被下一个 PC 用户直接使用
  if (token) {
    const pcToken = document.cookie.match(/(?:^|;\s*)token=([^;]+)/)?.[1] || 'anon'
    if (localStorage.getItem('merchant_bound') !== pcToken) {
      userStore.logout()
      localStorage.removeItem('merchant_tabs')
      localStorage.removeItem('merchant_bound')
      return to.path !== '/login' ? '/login' : true
    }
  }

  if (to.path !== '/login' && !token) return '/login'
  if (to.path === '/login' && token) return '/'

  if (token) {
    userStore.hydrate()
    if (userStore.menu.length) {
      const added = registerMenuRoutes(userStore.menu, router)
      // 只有「新增了路由」且「当前匹配到的仅是兜底路由」才重定向一次，让 router 重新解析到刚注册的页面。
      // 判断不能只看 to.matched.length——兜底路由 /:pathMatch(.*)* 恒存在，length 永远 > 0，
      // 会导致新注册的页面在首次导航里不生效（点菜单跳不过去）。
      const onlyFallback = !to.matched.some((r) => r.name && r.name !== 'not-found' && !String(r.name).includes('pathMatch'))
      if (added > 0 && onlyFallback) {
        return { path: to.path, query: to.query, hash: to.hash, replace: true }
      }
    }
  }
  return true
})

export default router
