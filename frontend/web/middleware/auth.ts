export default defineNuxtRouteMiddleware(() => {
  const token = useCookie('token')
  if (!token.value) {
    const route = useRoute()
    return navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
  }
})
