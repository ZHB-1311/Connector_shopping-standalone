// 统一解析后端列表接口返回，兼容多种分页结构。
// 注意：request 拦截器已剥掉外层 { code, data }，这里处理 data 内部的形态：
//   [ ... ]                              -> 直接数组
//   { data:[...], total }                -> 扁平分页
//   { rows:[...] } / { list:[...] }      -> 其它命名
//   { list:{ data:[...], total } }       -> 嵌套分页（SparkShop 常见）
//   { data:{ data:[...], total } }       -> 嵌套分页
function asArray(v) {
  return Array.isArray(v) ? v : null
}

export function pickList(res) {
  if (Array.isArray(res)) return res
  if (!res || typeof res !== 'object') return []
  // 直接字段
  for (const key of ['data', 'list', 'rows', 'items']) {
    const arr = asArray(res[key])
    if (arr) return arr
  }
  // 嵌套分页对象
  for (const key of ['list', 'data']) {
    const inner = res[key]
    if (inner && typeof inner === 'object') {
      for (const k2 of ['data', 'list', 'rows', 'items']) {
        const arr = asArray(inner[k2])
        if (arr) return arr
      }
    }
  }
  return []
}

export function pickTotal(res, fallback = 0) {
  if (!res || typeof res !== 'object') return fallback
  if (res.total != null) return res.total
  if (res.count != null) return res.count
  for (const key of ['list', 'data']) {
    const inner = res[key]
    if (inner && typeof inner === 'object') {
      if (inner.total != null) return inner.total
      if (inner.count != null) return inner.count
    }
  }
  return fallback
}
