<template>
  <!-- 区块标题：官网模板统一使用的「小字眉 + 主标题 + 说明 + 右侧更多」
       居中对齐用于产品系列/服务/资讯这类陈列区，左对齐用于表格式内容 -->
  <div class="shd" :class="[`shd--${align}`, `shd--${tone}`]">
    <p v-if="eyebrow" class="shd__eb">{{ eyebrow }}</p>
    <h2 class="shd__ttl">{{ title }}</h2>
    <p v-if="desc" class="shd__desc">{{ desc }}</p>
    <NuxtLink v-if="moreTo && moreText" class="shd__more" :to="moreTo">
      {{ moreText }}
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M12 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
// StoreSecHead：店铺官网各区块共用的标题组件。
// 只负责排版，不取数；居中/左对齐与深浅两种配色由 props 决定，方便 A/B/C 三套模板复用
withDefaults(
  defineProps<{
    // title：主标题（必填），如「产品系列」「我们的服务」
    title: string
    // eyebrow：标题上方的小字眉，可留空
    eyebrow?: string
    // desc：标题下方的一句话说明，可留空
    desc?: string
    // align：对齐方式，center 用于陈列区，left 用于左文右表
    align?: 'center' | 'left'
    // tone：配色，light 用于白/浅灰底，dark 用于深色区块
    tone?: 'light' | 'dark'
    // moreTo / moreText：右上角「查看全部」的地址与文案，两者同时给才渲染
    moreTo?: string
    moreText?: string
  }>(),
  // 默认居中、浅色底，最接近参考图的官网观感
  { align: 'center', tone: 'light' }
)
</script>

<style scoped>
.shd { position: relative; margin-bottom: 26px; }
.shd--center { text-align: center; }
.shd--left { text-align: left; }

.shd__eb { margin: 0 0 8px; color: var(--c-accent); font-family: var(--font-mono); font-size: 12.5px; letter-spacing: 2px; text-transform: uppercase; }
.shd__ttl { margin: 0; color: var(--c-ink); font-size: var(--fs-lg); font-weight: 800; letter-spacing: -0.4px; }
/* 主标题下方的短横线：居中对齐时居中，左对齐时贴左 */
.shd__ttl::after { display: block; width: 34px; height: 3px; margin: 12px 0 0; border-radius: 2px; background: var(--c-accent); content: ''; }
.shd--center .shd__ttl::after { margin-right: auto; margin-left: auto; }
.shd__desc { max-width: 760px; margin: 12px 0 0; color: var(--c-muted); font-size: var(--fs-xs); line-height: 1.8; }
.shd--center .shd__desc { margin-right: auto; margin-left: auto; }

/* 更多链接：左对齐时浮到标题右侧，居中时排到说明下面居中 */
.shd__more { display: inline-flex; align-items: center; gap: 5px; color: var(--c-accent); font-size: var(--fs-xs); text-decoration: none; transition: var(--ease); }
.shd__more svg { width: 15px; height: 15px; }
.shd__more:hover { color: var(--c-accent-dark); }
.shd--left .shd__more { position: absolute; right: 0; bottom: 4px; }
.shd--center .shd__more { margin-top: 10px; }

/* 深色区块：标题反白，说明降一档亮度 */
.shd--dark .shd__ttl { color: #fff; }
.shd--dark .shd__desc { color: var(--c-dark-ink); }
.shd--dark .shd__eb { color: var(--c-accent-light); }

@media (max-width: 900px) {
  .shd { margin-bottom: 20px; }
  .shd__ttl { font-size: var(--fs-md); }
  /* 窄屏放不下绝对定位的更多链接，改回普通流式排布 */
  .shd--left .shd__more { position: static; margin-top: 8px; }
}
</style>
