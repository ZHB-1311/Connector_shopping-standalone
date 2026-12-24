import { createRouter, createWebHashHistory } from 'vue-router'
import { useUserStore } from '@/store/user'
import { registerMenuRoutes } from './dynamic'

const routes = [
  { path: '/login', name: 'login', component: () => import('@/views/login/index.vue') },
  {
    path: '/',
    name: 'root',
    component: () => import('@/layout/index.vue'),
    redirect: '/dashboard',
    children: [
      {
        path: 'dashboard',
        name: 'dashboard',
        component: () => import('@/views/dashboard/index.vue'),
        meta: { title: '首页概览', icon: 'Odometer' }
      },
      {
        // 期刊新增/编辑整页：不进菜单，由期刊列表「添加/编辑」带 id 跳转
        path: 'journal/edit',
        name: 'journal-edit',
        component: () => import('@/views/journal/edit.vue'),
        meta: { title: '编辑期刊' }
      },
      {
        // 商品新增整页：不进菜单，由商品列表「添加商品」跳转，顶部自动开「新增商品」页签
        path: 'goods/add',
        name: 'goods-add',
        component: () => import('@/views/goods/edit.vue'),
        meta: { title: '新增商品' }
      },
      {
        // 商品编辑整页：不进菜单，由商品列表行内「编辑」带 ?id= 跳转，顶部自动开「编辑商品」页签
        path: 'goods/edit',
        name: 'goods-edit',
        component: () => import('@/views/goods/edit.vue'),
        meta: { title: '编辑商品' }
      }
    ]
  }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

// isTokenValid：本地预检 token 是否为合法且未过期的 JWT，避免等接口 401 才跳登录
function isTokenValid(token) {
  // 空 token 直接判无效
  if (!token) return false
  // JWT 固定三段「头.载荷.签名」，随意写的字符串过不了这关
  const parts = token.split('.')
  if (parts.length !== 3) return false
  // 解析第二段载荷，失败说明不是合法 JWT
  try {
    // base64url 的 -/_ 先换回标准 base64 的 +/
    const b64 = parts[1].replace(/-/g, '+').replace(/_/g, '/')
    // atob 要求长度是 4 的倍数，不足补 '='
    const padded = b64.padEnd(Math.ceil(b64.length / 4) * 4, '=')
    // 解出 JSON 载荷，拿到 exp（秒级过期时间戳）
    const payload = JSON.parse(atob(padded))
    // 没有 exp 的 token 不当地判断，交给后端 401 兜底
    if (typeof payload.exp !== 'number') return true
    // exp 是秒、Date.now() 是毫秒，换算后比较；过期就判无效
    return payload.exp * 1000 > Date.now()
  } catch (e) {
    // 解码或解析异常一律按无效处理，不拿坏 token 去请求
    return false
  }
}

// 全局守卫：校验登录 + 确保后端菜单已还原并注册成动态路由
router.beforeEach(async (to) => {
  // 取用户 store：这里只用来清残留，不再拿它判断登录态
  const userStore = useUserStore()
  // 只认 localStorage：401 拦截器会删它，内存里的旧 token 不能当登录凭证
  const token = localStorage.getItem('backend_token')
  // 本地预检不过（格式错/JWT 已过期）：立刻清态跳登录，不等接口往返
  if (token && !isTokenValid(token)) {
    // 清掉内存态与本地残留，防止登录页被旧菜单/用户信息干扰
    userStore.logout()
    // 目标已是登录页就直接放行，否则重定向到登录页
    return to.path === '/login' ? true : '/login'
  }
  // localStorage 已删但内存还留旧 token（过期/被踢）：清掉，防止 /login 被弹回首页
  if (!token && userStore.token) userStore.logout()

  // 目标不是登录页且没 token：强制去登录页
  if (to.path !== '/login' && !token) return '/login'
  // 目标就是登录页却还有 token（正常已登录）：回首页，避免重复登录
  if (to.path === '/login' && token) return '/'

  // 已登录：还原内存态菜单并注册动态路由（新增的会被 addRoute 去重）
  if (token) {
    // 菜单版本升级后首次进入：从服务端重拉一次，避免 localStorage 里的旧菜单名（曾出现乱码）长期留存
    if (localStorage.getItem('backend_menu_ver') !== '2') {
      const ok = await userStore.refreshMenu()
      if (ok) localStorage.setItem('backend_menu_ver', '2')
    }
    userStore.hydrate()
    if (userStore.menu.length) {
      const added = registerMenuRoutes(userStore.menu, router)
      // 刷新 / 直达深链接时，本次导航在动态路由注册之前就已解析成「无匹配」，
      // 此时直接 return true 不会重新解析，<router-view> 会渲染空白。
      // 仅当本次确实新注册了路由、且当前目标没匹配到任何路由时，重定向一次让它重新匹配
      // （added 为 0 时不再重定向，避免死循环）。
      if (added > 0 && !to.matched.length) {
        return { path: to.path, query: to.query, hash: to.hash, replace: true }
      }
    }
  }
  return true
})

export default router
