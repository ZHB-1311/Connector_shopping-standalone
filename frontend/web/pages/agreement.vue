<template>
  <div class="container agreement-page">
    <div class="agreement-card">
      <h1 class="agreement-title">{{ title }}</h1>
      <div v-if="content" class="agreement-body" v-html="content"></div>
      <div v-else class="agreement-empty">暂无内容</div>
    </div>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const type = computed(() => Number(route.query.type || 1))
const title = computed(() => (type.value === 2 ? '隐私政策' : '用户协议'))

const { data } = await useAsyncData(
  () => `agreement-${type.value}`,
  async () => {
    try {
      return await apiGet<any>('/api/home/agreement', { type: type.value })
    } catch {
      return null
    }
  },
  { watch: [type] }
)

const content = computed(() => data.value?.content || '')

useHead(() => ({ title: `${title.value} - 电子元器件之家` }))
</script>

<style scoped>
.agreement-page {
  padding: 24px 0 40px;
}
.agreement-card {
  min-height: calc(100vh - 560px);
  padding: 32px 40px 48px;
  border-radius: var(--r-md, 16px);
  background: #fff;
  box-shadow: var(--sh-card, 0 4px 24px rgba(15, 23, 42, 0.04));
}
.agreement-title {
  margin: 0 0 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--c-line);
  font-size: 22.5px;
  font-weight: 800;
  color: var(--c-ink);
}
.agreement-body {
  color: #333;
  font-size: 14.5px;
  line-height: 1.9;
  word-break: break-word;
}
.agreement-body :deep(img) {
  max-width: 100%;
  height: auto;
}
.agreement-body :deep(table) {
  max-width: 100%;
}
.agreement-empty {
  padding: 60px 0;
  text-align: center;
  color: var(--c-label);
}

/* 平板：收小卡片内边距，正文更贴近屏幕 */
@media (max-width: 980px) {
  .agreement-card {
    padding: 24px 24px 36px;
  }
}
/* 窄屏：页面与卡片内边距、标题字号同步收小 */
@media (max-width: 760px) {
  .agreement-page {
    padding: 16px 0 28px;
  }
  .agreement-card {
    min-height: 0;
    padding: 20px 16px 28px;
    border-radius: var(--r-sm, 10px);
  }
  .agreement-title {
    margin-bottom: 18px;
    padding-bottom: 12px;
    font-size: 19.5px;
  }
  .agreement-body {
    font-size: 14px;
    line-height: 1.8;
  }
}
/* 手机：进一步压缩留白与字号 */
@media (max-width: 480px) {
  .agreement-card {
    padding: 16px 12px 24px;
  }
  .agreement-title {
    font-size: 17.5px;
  }
  .agreement-body {
    font-size: 13.5px;
  }
  .agreement-body :deep(table) {
    display: block;
    overflow-x: auto;
  }
}
</style>
