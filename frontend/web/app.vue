<template>
  <NuxtLoadingIndicator color="#2b6de5" :height="3" :throttle="120" />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
</template>

<script setup lang="ts">
// 全局拉取一次登录用户信息（含 group_id），供各页/头部/浮动栏判断 管理员(1)/运维(2)
const { token, user, fetchUser } = useAuth()
if (token.value && !user.value) {
  await fetchUser(true)
}

/*
 * 图片兜底：SSR 阶段就加载失败的图片，error 事件发生在 Vue 接管之前，
 * 组件的 @error 收不到，浏览器会直接渲染「破图图标 + alt 文字」，把卡片撑乱。
 * 这里在挂载后扫描（并用 MutationObserver 覆盖后插入的节点），失败的打上
 * .is-imgfail，由 main.css 隐藏，露出容器底色或组件自带的占位。
 */
onMounted(() => {
  const mark = (el: HTMLImageElement) => {
    if (el.dataset.imgcheck === '1') return
    el.dataset.imgcheck = '1'
    const flag = () => {
      if (el.complete && el.naturalWidth === 0) el.classList.add('is-imgfail')
    }
    flag()
    el.addEventListener('error', () => el.classList.add('is-imgfail'))
    el.addEventListener('load', () => el.classList.remove('is-imgfail'))
  }
  const scan = (root: ParentNode) => root.querySelectorAll('img').forEach(mark)

  scan(document)
  const mo = new MutationObserver((records) => {
    for (const r of records) {
      r.addedNodes.forEach((n) => {
        if (n.nodeType !== 1) return
        const el = n as HTMLElement
        if (el.tagName === 'IMG') mark(el as HTMLImageElement)
        else scan(el)
      })
    }
  })
  mo.observe(document.body, { childList: true, subtree: true })
  onUnmounted(() => mo.disconnect())
})
</script>
