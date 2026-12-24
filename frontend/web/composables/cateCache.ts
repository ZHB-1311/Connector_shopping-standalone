// 分类相关接口的客户端响应缓存：模块级（跨页面卸载 / 浏览器前进后退复用），
// 让「首页 → 分类总览 → 某分类」来回切换时秒回、不再闪加载。
// 仅客户端生效，避免 SSR 多请求共享内存导致串数据。
const store = new Map<string, any>()

export function cacheGet<T = any>(key: string): T | undefined {
  if (!import.meta.client) return undefined
  return store.get(key)
}

export function cacheSet(key: string, value: any, max = 80) {
  if (!import.meta.client) return
  store.set(key, value)
  if (store.size > max) {
    const first = store.keys().next().value
    if (first !== undefined) store.delete(first)
  }
}
