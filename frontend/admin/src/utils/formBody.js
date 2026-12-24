// 把嵌套对象/数组序列化为 URLSearchParams（形如 a[b][0][c]=v）。
// ThinkPHP 的 input('post.') 从 $_POST 读取嵌套数组，JSON body 不可用；
// axios 拦截器对 URLSearchParams 不会二次转换，故直接传入即可。
// 例：toFormBody({ cate_id: [[0, 5]], rule_ids: [{ id: 1, name: 'x' }] })
//   -> cate_id[0][0]=0&cate_id[0][1]=5&rule_ids[0][id]=1&rule_ids[0][name]=x
export function toFormBody(obj) {
  const sp = new URLSearchParams()
  const walk = (prefix, val) => {
    if (val === undefined || val === null) return
    if (Array.isArray(val)) {
      val.forEach((v, i) => walk(`${prefix}[${i}]`, v))
    } else if (typeof val === 'object') {
      for (const k of Object.keys(val)) walk(`${prefix}[${k}]`, val[k])
    } else {
      sp.append(prefix, val)
    }
  }
  for (const k of Object.keys(obj)) walk(k, obj[k])
  return sp
}
