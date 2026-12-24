<template>
  <!-- 合作品牌条：把店铺在售商品涉及的品牌名平铺成一行
       品牌没有 logo 文件可用，统一做成文字牌，比空白占位更可信 -->
  <ul v-if="items.length" class="sbrand">
    <li v-for="b in items" :key="b" class="sbrand__item" :title="b">{{ b }}</li>
  </ul>
</template>

<script setup lang="ts">
// StoreBrandStrip：官网模板底部的「合作伙伴 / 合作品牌」文字条。
// 只做展示，无交互；items 为空时整块不渲染
defineProps<{
  // items：品牌名数组（已去重）
  items: string[]
}>()
</script>

<style scoped>
.sbrand { display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 8px; margin: 0; padding: 0; list-style: none; }
.sbrand__item { padding: 7px 16px; border: 1px solid var(--c-line); border-radius: 4px; background: var(--c-card); color: #3d5063; font-size: 13px; font-weight: 600; letter-spacing: .2px; transition: var(--ease); }
.sbrand__item:hover { border-color: var(--c-accent); color: var(--c-accent); box-shadow: var(--sh-soft); }

@media (max-width: 900px) {
  .sbrand__item { padding: 9px 16px; font-size: 12.5px; }
}
</style>
