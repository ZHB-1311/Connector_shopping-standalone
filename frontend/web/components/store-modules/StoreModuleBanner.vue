<template>
  <!-- 首页轮播：品牌素材模块，图片为空时内部不渲染 -->
  <StoreBanner :images="images" :height="420" />
</template>

<script setup lang="ts">
// StoreModuleBanner：品牌素材里的「首页轮播」展示组件，透传给通用轮播组件
import StoreBanner from '~/components/StoreBanner.vue'

defineProps<{
  // images：首页轮播图地址数组（对应商户端 form.spics）
  images?: string[]
}>()
</script>
