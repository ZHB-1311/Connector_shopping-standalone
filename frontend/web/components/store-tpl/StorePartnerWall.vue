<template>
  <!-- 合作品牌墙：商户在「店铺装修」里配置的品牌 logo 墙；
       没 logo 的条目回退成文字牌，保证不会出现空白框 -->
  <ul v-if="items.length" class="spartner">
    <li v-for="(p, i) in items" :key="i" class="spartner__item" :title="p.name">
      <!-- 有 logo 用图片，撑满固定高度的格子并保持比例 -->
      <img v-if="p.logo && !fail[i]" :src="p.logo" :alt="p.name" loading="lazy" @error="fail[i] = true" />
      <!-- 没 logo 或图片挂了时显示品牌名文字牌 -->
      <span v-else class="spartner__txt">{{ p.name || '品牌' }}</span>
    </li>
  </ul>
</template>

<script setup lang="ts">
// StorePartnerWall：官网模板「合作品牌」区块的 logo 墙（商户在店铺装修里配置）。
// 只做展示无交互；items 为空时整块不渲染，模板会回退到自动聚合的文字条
const props = defineProps<{
  // items：品牌数组，每项 { name: 品牌名, logo: 图片地址 }
  items: { name?: string; logo?: string }[]
}>()

// fail：记录加载失败的 logo 下标，失败后回退文字牌，避免裂图
const fail = ref<Record<number, boolean>>({})
</script>

<style scoped>
.spartner { display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 10px; margin: 0; padding: 0; list-style: none; }
.spartner__item { display: flex; align-items: center; justify-content: center; width: 172px; height: 62px; padding: 8px 12px; border: 1px solid var(--c-line); border-radius: 4px; background: var(--c-card); overflow: hidden; transition: var(--ease); }
.spartner__item:hover { border-color: var(--c-accent); box-shadow: var(--sh-soft); }
.spartner__item img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
.spartner__txt { color: var(--c-muted); font-size: var(--fs-xs); font-weight: 600; letter-spacing: .3px; }
@media (max-width: 760px) {
  .spartner__item { width: calc(50% - 7px); }
}
</style>
