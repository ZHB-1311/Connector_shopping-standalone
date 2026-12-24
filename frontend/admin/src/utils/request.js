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
  const token = localStorage.getItem('backend_token')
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
      if (d.code === 1 || d.code === 200 || d.code === 0) {
        let data = d.data
        // 分页接口常返回 { list: { data:[...], total } }，统一拍平为
        // { list:[...], total }，使各页面 res.data/res.list/res.rows 取数一致。
        if (data && typeof data === 'object' && !Array.isArray(data)) {
          const l = data.list
          if (l && typeof l === 'object' && !Array.isArray(l) && Array.isArray(l.data)) {
            data = Object.assign({}, data, {
              list: l.data,
              total: data.total != null ? data.total : l.total
            })
          }
        }
        return data
      }
      // 仅 401（token 失效）才登出；业务失败码（-1/-2…）只提示，不踢出登录
      if (d.code === 401) {
        localStorage.removeItem('backend_token')
        if (!location.hash.includes('/login')) location.hash = '#/login'
      }
      // 401 合并提示：并发接口同时过期时只显示一条，避免屏幕叠一排「登录过期」
      ElMessage({ message: d.msg || '请求失败', type: 'error', grouping: true })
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
