// 仅 管理员(group_id=1) / 运维(group_id=2) 可访问；其余用户（VIP/用户）回首页
export default defineNuxtRouteMiddleware(async () => {
  const { token, user, fetchUser } = useAuth()
  if (!token.value) {
    const route = useRoute()
    return navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
  }
  if (!user.value) await fetchUser(true)
  const g = Number(user.value?.group_id || 0)
  if (g !== 1 && g !== 2) return navigateTo('/')
})
