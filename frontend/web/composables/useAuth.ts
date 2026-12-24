/**
 * 登录/注册成功后的回跳地址。
 * 只允许站内路径，避免被构造成外站跳转（开放重定向）。
 */
export function safeRedirect(raw: unknown, fallback = '/user'): string {
  const s = String(raw ?? '').trim()
  if (!s || !s.startsWith('/') || s.startsWith('//')) return fallback
  return s
}

// 登录态：JWT 存 cookie，SSR/CSR 通用。
export function useAuth() {
  const token = useCookie<string | null>('token', { maxAge: 60 * 60 * 24 * 7, path: '/' })
  const user = useState<any>('auth-user', () => null)

  const loggedIn = computed(() => !!token.value)

  // persistToken：登录/登出时把 token 同步写进浏览器 cookie，不能只靠 useCookie 的异步落盘。
  // 为什么：Nuxt 的 useCookie 靠 watch 微任务写 cookie，而登录后同一个 tick 就发 /api/user/info，
  // 此时 authHeaders() 现读 document.cookie 还是空的 → 请求没有 Authorization → PHP 返回 403「请登录」
  // → fetchUser 又把 token 清掉，用户看到的就是「登录成功却立刻变回未登录」。
  function persistToken(v: string | null) {
    // 先更新响应式 ref，页面上的登录态立即跟着变
    token.value = v
    // 服务端渲染没有 document，SSR 走请求 cookie，这里不写
    if (!import.meta.client) return
    // 有 token 就写 7 天；登出写空并立即过期，保证马上生效
    document.cookie = v
      ? `token=${encodeURIComponent(v)}; path=/; max-age=${60 * 60 * 24 * 7}; sameSite=lax`
      : 'token=; path=/; max-age=0; sameSite=lax'
  }

  // clearMerchantSession：清掉商户中心（/merchant）在本浏览器的登录态。
  // 商户会话存在同源 localStorage 里、与 PC 登录态相互独立，PC 账号登录/切换/登出时
  // 必须同步作废，否则下一个 PC 用户会直接沿用上一个账号留下的商户后台会话
  function clearMerchantSession() {
    if (!import.meta.client) return
    for (const k of ['merchant_token', 'merchant_menu', 'merchant_user', 'merchant_name', 'merchant_tabs', 'merchant_bound']) {
      try {
        localStorage.removeItem(k)
        sessionStorage.removeItem(k)
      } catch { /* 隐私模式等场景忽略 */ }
    }
  }

  async function fetchUser(force = false) {
    if (!token.value) {
      user.value = null
      return null
    }
    if (user.value && !force) return user.value
    try {
      const d = await apiGet<any>('/api/user/info')
      user.value = d?.userInfo || null
    } catch (e: any) {
      if (e?.code === 403) {
        // persistToken(null)：登录态已失效，同步清 cookie，避免无效 token 在后续请求里继续被带上
        persistToken(null)
        user.value = null
      }
    }
    return user.value
  }

  async function sendSms(phone: string, type = 'login_sms_code') {
    return apiPost('/api/common/sendMsg', { phone, type })
  }

  async function loginByAccount(phone: string, password: string) {
    const d = await apiPost<any>('/api/login/loginByAccount', { phone, password })
    clearMerchantSession()
    // persistToken：同步落 cookie，保证下面 fetchUser 的请求能立刻带上 Authorization
    persistToken(d.token)
    user.value = d.userInfo || null
    await fetchUser(true)
    return d
  }

  async function loginBySms(phone: string, code: string, type = 'login_sms_code') {
    const d = await apiPost<any>('/api/login/loginBySms', { phone, code, type })
    clearMerchantSession()
    // persistToken：短信登录同理，必须先落 cookie 再校验登录态
    persistToken(d.token)
    user.value = d.userInfo || null
    await fetchUser(true)
    return d
  }

  async function register(phone: string, password: string, code: string, type = 'reg_sms_code') {
    clearMerchantSession()
    return apiPost('/api/login/reg', { phone, password, code, type })
  }

  async function logout(redirect = '/') {
    clearMerchantSession()
    // persistToken(null)：同步删 cookie，否则跳转后的 SSR 还会读到旧 token，表现为「退不出去」
    persistToken(null)
    user.value = null
    await navigateTo(redirect)
  }

  return { token, user, loggedIn, fetchUser, sendSms, loginByAccount, loginBySms, register, logout }
}
