// 服务端中间件：对每个页面请求签发一个动态 token，浏览器端写入 cookie（web_api_tk），
// SSR 期间同一请求通过 event.context.apiToken 直接给页面内的 $fetch 用，避免首屏被自己挡。
import { setCookie, getRequestIP } from 'h3'
import { createHmac } from 'node:crypto'

// 读服务端密钥（runtimeConfig，NUXT_WEB_API_TOKEN_SECRET 提供；不要放 public）
function secret(): string {
  // useRuntimeConfig 在服务端拿私有配置
  // @ts-ignore - 运行时由 Nuxt 注入
  const cfg = useRuntimeConfig()
  return (cfg.webApiTokenSecret as string) || ''
}

// signToken：把 ip|exp|nounce 用 HMAC 签名，浏览器用真实 IP、SSR 用 'ssr' 标记
function signToken(ip: string, exp: number): string {
  const payload = Buffer.from(`${ip}|${exp}|${Math.random().toString(36).slice(2)}`).toString('base64url')
  // 用与 PHP 相同的 hmac-sha256 生成签名，两端算法必须一致
  const sig = createHmac('sha256', secret()).update(payload).digest('hex')
  return `${payload}.${sig}`
}

// 定义中间件：每次请求都刷新 cookie，并给当前 SSR 请求挂上 token
export default defineEventHandler((event) => {
  // 取真实客户端 IP（站点在 Apache 反代后，xForwardedFor 才会拿到浏览器 IP）
  const ip = getRequestIP(event, { xForwardedFor: true }) || 'ssr'
  // 有效期 1800 秒（30 分钟）；过期后由前端 /web-api-tk 自动续期，不让页面变空白
  const exp = Math.floor(Date.now() / 1000) + 1800
  // 浏览器 token：绑定真实客户端 IP，给前端后续的客户端请求用
  const token = signToken(ip, exp)
  // 写入 cookie 给浏览器后续客户端请求用（SameSite=Lax，同源即可）
  setCookie(event, 'web_api_tk', token, { maxAge: 1800, path: '/', sameSite: 'lax' })
  // 浏览器版 token 同时挂到 context：/web-api-tk 续期路由要把这一份回给前端
  event.context.apiTokenBrowser = token
  // SSR token：源 IP 是服务器自己（≠ 浏览器 IP），必须用 'ssr' 标记，PHP 端对该标记只验签不验 IP
  event.context.apiToken = signToken('ssr', exp)
})
