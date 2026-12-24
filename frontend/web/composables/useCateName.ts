// useCateName：返回「按登录身份显示一级分类名」的函数，供分类索引/首页/分类页/商品详情共用
export function useCateName() {
  // 取全局登录用户：app.vue 在 SSR 阶段已 fetchUser 并随 payload 下发，SSR 与 CSR 判定一致
  const { user } = useAuth()
  // isStaff：管理员(group_id=1)/运维(2) 看后台配置的原名，其余人看去前缀名
  const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))
  // cateName：普通用户隐藏「LC 连接器2」这类字母前缀，只留「连接器2」
  function cateName(name: any): string {
    // 统一转字符串：接口偶尔给 null 或数字，不转会调正则报错
    const s = String(name || '')
    // 员工侧原样返回，不做任何改写
    if (isStaff.value) return s
    // 只整体匹配「纯字母缩写 + 空格 + 连接器N」，避免误伤「蜂鸣器」等其它分类名
    return s.replace(/^[A-Za-z]+\s+(连接器\s*\d+)\s*$/, '$1')
  }
  // 只暴露改写函数，isStaff 是实现细节
  return cateName
}
