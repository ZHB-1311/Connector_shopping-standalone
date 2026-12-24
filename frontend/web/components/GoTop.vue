<template>
  <div class="go-top" :class="{ active: show }" @click="toTop">
    <i class="iconfont icon-yooxi"></i>
    <i class="iconfont icon-yooxi"></i>
  </div>
</template>

<script setup lang="ts">
const show = ref(false)

function onScroll() {
  show.value = window.scrollY > 200
}
function toTop() {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
})
onUnmounted(() => window.removeEventListener('scroll', onScroll))
</script>

<style scoped>
/* 响应式：窄屏缩小回顶按钮，避免遮挡内容 */
@media (max-width: 760px) {
  .go-top {
    transform: scale(0.85);
  }
}
@media (max-width: 480px) {
  .go-top {
    transform: scale(0.75);
  }
}
</style>
