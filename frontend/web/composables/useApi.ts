// 统一请求封装：后端 app/api 返回 { code, msg, data }，此处解包为 data。
// 少数接口（如 search）直接返回分页对象，则原样返回。
// apiBase 为空时走同源相对路径（生产由 Apache 把 /api 反代到 PHP）。
// 缓存：SSR 中 await 之后 Nuxt 上下文可能已丢失，useRuntimeConfig() 会抛错，
// 不缓存则后续请求退化成相对路径、被当成前端路由而 404。
let cachedBase: string | undefined

function base(): string {
  if (cachedBase !== undefined) return cachedBase
  try {
    const c = useRuntimeConfig()
    // 服务端渲染必须用完整地址（NUXT_SERVER_API_BASE）：nitro 内部 $fetch 相对路径
    // 会被当成前端路由（日志报 No match found for location with path "/api/..."）→ SSR 数据全空
    if (import.meta.server) {
      // 服务端必须拿到完整后端地址：NUXT_SERVER_API_BASE 被配成空串时会覆盖 nuxt.config 的默认值，
      // 这里兜底到本地后端，避免相对路径被 Nitro 当成前端路由而 404（导致首屏所有数据库数据为空）
      cachedBase = ((c as any).serverApiBase as string) || (c.public.apiBase as string) || 'http://127.0.0.1:8000'
    } else {
      cachedBase = (c.public.apiBase as string) || ''
    }
    return cachedBase
  } catch {
    return ''
  }
}

// authHeaders：构造每个请求都带的头；token 改成读动态签发的 cookie（客户端）或 SSR 上下文（服务端），
// 不再用写死的 'pc'（那个常量等于公开，谁都能抄）
function authHeaders(): Record<string, string> {
  // 默认头先留空，下面按运行环境填真实 token
  const headers: Record<string, string> = { 'x-csrf-token': '' }
  // 服务端渲染：直接拿中间件挂在请求上的 token（SSR 的 $fetch 源 IP 是服务器，PHP 用 'ssr' 标记放行）
  if (import.meta.server) {
    const e = useRequestEvent()
    headers['x-csrf-token'] = (e?.context?.apiToken as string) || ''
  } else {
    // 客户端：从浏览器 cookie 读（中间件每次页面加载都刷新过）
    headers['x-csrf-token'] = readCookie('web_api_tk')
  }
  try {
    const t = useCookie('token').value
    if (t) headers.Authorization = `Bearer ${t}`
  } catch {
    /* ignore */
  }
  return headers
}

// readCookie：从 document.cookie 里按名取值（不加这个函数就自己写一段解析）
function readCookie(name: string): string {
  if (typeof document === 'undefined') return ''
  const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'))
  return m ? decodeURIComponent(m[1]) : ''
}


export class ApiError extends Error {
  code: number
  data: any
  constructor(code: number, msg: string, data: any = null) {
    super(msg)
    this.code = code
    this.data = data
  }
}

export function unwrap<T = any>(res: any): T {
  // 反爬 403 是 PHP 在 antiScrape() 里直接 exit(json_encode(...)) 输出的，响应头是 text/html，
  // $fetch 会把它当纯文本返回字符串；不在这里解析，403 就会被当成正常数据静默吞掉（页面空白且不报错）
  let body: any = res
  // 只处理字符串，避免误伤正常返回的数组/对象
  if (typeof body === 'string') {
    // 去掉首尾空白后再判断内容
    const s = body.trim()
    // 只有以 { 开头且带 "code" 字段的才当成 JSON 包体，避免解析 HTML 错误页
    if (s.startsWith('{') && s.includes('"code"')) {
      try {
        // 解析失败就保持原始字符串
        body = JSON.parse(s)
      } catch {
        // 不是合法 JSON：保持原样
      }
    }
  }
  // 统一按 { code, msg, data } 解包
  if (body && typeof body === 'object' && 'code' in body) {
    if (body.code === 0 || body.code === 200) return body.data as T
    throw new ApiError(Number(body.code), body.msg || '接口请求失败', body.data)
  }
  return body as T
}

// csrfHeaders：给不走 apiGet/apiPost 的请求（如 FormData 文件上传）复用同一套反爬 token 与登录头；
// 不要再手写 'pc' —— 那可是公开常量，等于把反爬白送给爬虫
export function csrfHeaders(): Record<string, string> {
  return authHeaders()
}

// refreshPromise：同一时刻只允许一个「续期 token」请求在飞，多个并发 403 共用它
let refreshPromise: Promise<boolean> | null = null

// refreshApiToken：反爬 token 过期（30 分钟）或出口 IP 变了以后，浏览器端接口会被 PHP 判 403；
// 这里请求 Nitro 的 /web-api-tk，服务端中间件会重签并下发新的 web_api_tk cookie，成功返回 true
async function refreshApiToken(): Promise<boolean> {
  // 服务端渲染用的是 event.context 里的 'ssr' token，不存在续期场景，直接返回失败
  if (import.meta.server) return false
  // 已经有续期请求在跑：复用同一个 Promise，避免十几个并发 403 把端点打爆
  if (refreshPromise) return refreshPromise
  // 真正发起续期请求
  refreshPromise = (async () => {
    try {
      // 打 Nitro 自己的路由，不走 /api（避免又走同一套 PHP 校验）
      await $fetch('/web-api-tk', { credentials: 'same-origin' })
      // 请求成功后浏览器已收到新 cookie，读出来确认非空
      return !!readCookie('web_api_tk')
    } catch {
      // 续期失败（断网/路由不存在）就返回 false，让调用方抛原始错误，不无限重试
      return false
    } finally {
      // 结束后清空标记，下次再遇到 403 还能重新续期
      refreshPromise = null
    }
  })()
  // 把这次续期的结果交给所有等待者
  return refreshPromise
}

// isAntiScrape403：只有「反爬 token 失效」这种 403 才值得续期重试；
// 业务 403（例如「请登录」）重试没意义，直接抛给调用方
function isAntiScrape403(e: any): boolean {
  // unwrap 已经把后端 {code,msg} 包成 ApiError，这里按 code + msg 判断
  return e instanceof ApiError && Number(e.code) === 403 && /forbidden/i.test(String(e.message || ''))
}

// apiRequest：apiGet/apiPost 的共用请求壳：首次请求 → 遇反爬 403 续期 → 再重试一次
async function apiRequest<T>(url: string, options: Record<string, any>): Promise<T> {
  try {
    // 首次请求：token 取当前 cookie（浏览器）或 SSR 上下文
    return unwrap<T>(await $fetch(base() + url, { ...options, headers: authHeaders() }))
  } catch (e) {
    // 不是反爬 403 就不重试，避免掩盖真正的业务/服务端错误
    if (!isAntiScrape403(e)) throw e
    // 续期 token；续期失败就把原始 403 抛出去
    if (!(await refreshApiToken())) throw e
    // 续期成功：重读 cookie 再发一次，这次再失败就直接交给页面处理
    return unwrap<T>(await $fetch(base() + url, { ...options, headers: authHeaders() }))
  }
}

export async function apiGet<T = any>(url: string, params?: Record<string, any>): Promise<T> {
  // GET 走共用重试壳，查询参数原样透传
  return apiRequest<T>(url, { params })
}

export async function apiPost<T = any>(url: string, body?: Record<string, any>): Promise<T> {
  // POST 也走同一个壳：写接口同样会因 token 过期被挡
  return apiRequest<T>(url, { method: 'POST', body })
}

// 商品图：slider_image 可能是 JSON 字符串、数组或单串
export function firstImage(v: any): string {
  if (!v) return ''
  if (Array.isArray(v)) return v[0] || ''
  if (typeof v === 'string') {
    const s = v.trim()
    if (s.startsWith('[')) {
      try {
        const a = JSON.parse(s)
        return Array.isArray(a) ? a[0] || '' : s
      } catch {
        return s
      }
    }
    return s
  }
  return ''
}

// 把 slider_image 统一成字符串数组
export function imageList(v: any): string[] {
  if (!v) return []
  if (Array.isArray(v)) return v.filter(Boolean)
  if (typeof v === 'string') {
    const s = v.trim()
    if (s.startsWith('[')) {
      try {
        const a = JSON.parse(s)
        return Array.isArray(a) ? a.filter(Boolean) : [s]
      } catch {
        return [s]
      }
    }
    return [s]
  }
  return []
}

// 金额格式化：四舍五入（向上舍）到 2 位，与后端 PHP round(x,2) 同口径
export function money(v: any): string {
  // 先转数字并按 6 位规整，避免二进制浮点尾数干扰
  const n = Number(v || 0)
  // 用指数移位把小数抬到整数位再 Math.round，实现 half-up：
  // toFixed(2) 会把 0.075 二进制截断成 0.07，而详情页梯度表要向上舍显示 0.08
  const r = Math.round(Number(n.toFixed(6) + 'e2')) / 100
  // 固定两位小数输出
  return r.toFixed(2)
}
