import axios from 'axios'
import { ElMessage } from 'element-plus'
import { appConfig } from '@/config'

// 请求根 = API_URL。aminui 后台核心走 /admin、登录走 /login、插件走 /addons/...
const service = axios.create({
  baseURL: appConfig.API_URL,
  timeout: 30000
})

const isPlainObj = (o) =>
  o != null && typeof o === 'object' && !(o instanceof URLSearchParams) &&
  !(o instanceof FormData) && !Array.isArray(o)

service.interceptors.request.use((cfg) => {
  const token = localStorage.getItem('merchant_token')
  if (token) cfg.headers['Authorization'] = 'Bearer ' + token

  // aminui 后端统一以 input('post.') / input('param.') 读取参数，即
  // application/x-www-form-urlencoded（$_POST），不认 JSON 体。
  // axios 默认发 JSON 会让所有 POST 的 body 为空 -> 登录/列表/增删改全失败。
  const method = String(cfg.method || '').toLowerCase()
  if ((method === 'post' || method === 'put') && isPlainObj(cfg.data)) {
    cfg.data = new URLSearchParams(cfg.data)
    cfg.headers['Content-Type'] = 'application/x-www-form-urlencoded'
  }
  return cfg
})

service.interceptors.response.use(
  (res) => {
    const d = res.data
    // SparkShop 接口常见返回 { code: 1/0/200..., msg, data }
    if (d && typeof d === 'object' && 'code' in d) {
      if (d.code === 1 || d.code === 200 || d.code === 0) return d.data
      if (d.code === -1 || d.code === 401) {
        localStorage.removeItem('merchant_token')
        if (!location.hash.includes('/login')) {
          // sessionExpired：会话过期整页刷新到登录页，并清掉页签列表。
          // 之前只改 hash 不刷新：上一个账号打开过的页签会原样留给下一个登录的账号
          localStorage.removeItem('merchant_tabs')
          location.hash = '#/login'
          location.reload()
        }
      }
      ElMessage.error(d.msg || '请求失败')
      return Promise.reject(d)
    }
    return d
  },
  (err) => {
    ElMessage.error(err?.response?.data?.msg || err.message || '网络错误')
    return Promise.reject(err)
  }
)

export default service
