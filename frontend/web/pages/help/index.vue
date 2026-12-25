<template>
  <div class="hp-index">
    <div class="container">
      <div class="hp-index__state">
        <p class="hp-index__title">{{ failed ? '帮助中心暂时加载失败' : '暂无帮助内容' }}</p>
        <p class="hp-index__desc">{{ failed ? '请稍后刷新重试。' : '管理员尚未发布帮助内容。' }}</p>
        <NuxtLink class="hp-index__btn" to="/">返回首页</NuxtLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 取帮助中心入口数据，SSR 首屏拿到第一条内容 id 后直接跳转
const { data } = await useAsyncData('help-index', async () => {
  // 接口异常不能让整页报错，返回 null 走空态
  try {
    // 调帮助中心入口接口，返回导航树与第一条内容 id
    return await apiGet<any>('/api/help/index')
  } catch {
    // 返回 null，模板显示加载失败
    return null
  }
})
// 第一条可展示内容的 id
const firstId = computed(() => Number(data.value?.first_id || 0))
// 加载失败标记：data 为 null 说明接口异常
const failed = computed(() => !data.value)
// 有内容就直接跳到详情页，replace 避免返回时又回到入口
if (firstId.value > 0) {
  // 执行服务端/客户端跳转
  await navigateTo(`/help/${firstId.value}`, { replace: true })
}
</script>

<style scoped>
/* ---------- 入口空态 ---------- */
.hp-index {
  padding: 20px 0 56px;
  background: var(--c-bg);
}
.hp-index__state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 90px 20px 100px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  text-align: center;
}
.hp-index__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.hp-index__desc {
  margin: 0 0 22px;
  color: var(--c-muted);
  font-size: var(--fs-sm);
}
.hp-index__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 38px;
  padding: 0 24px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: var(--c-card);
  font-size: var(--fs-sm);
  font-weight: 600;
  text-decoration: none;
  transition: background 0.2s ease;
}
.hp-index__btn:hover {
  background: var(--c-accent-dark);
}
</style>
