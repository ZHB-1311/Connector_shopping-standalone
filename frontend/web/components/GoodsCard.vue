<template>
  <NuxtLink :to="`/goods/${goods.id}`" class="goods-card">
    <div class="thumb">
      <img v-if="img" :src="img" :alt="goods.name" loading="lazy" />
    </div>
    <div class="body">
      <div class="name" :title="goods.name">{{ goods.name }}</div>
      <div v-if="goods.sku" class="sku">{{ goods.sku }}</div>
      <div class="foot">
        <span class="price"><span class="unit">¥</span>{{ goods.price }}</span>
        <span class="muted">销量 {{ goods.sales ?? 0 }}</span>
      </div>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
import { firstImage } from '~/composables/useApi'
const props = defineProps<{ goods: any }>()
const img = computed(() => firstImage(props.goods?.slider_image))
</script>

<style scoped>
/* 响应式：窄屏下商品名称/价格/底部信息不溢出 */
@media (max-width: 760px) {
  .goods-card .name {
    font-size: 13.5px;
    line-height: 1.4;
    word-break: break-word;
  }
  .goods-card .foot {
    flex-wrap: wrap;
    gap: 4px 8px;
  }
  .goods-card .price {
    white-space: nowrap;
  }
}
/* 响应式：更窄屏名称最多两行、图片自适应宽度 */
@media (max-width: 480px) {
  .goods-card .name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .goods-card .thumb img {
    max-width: 100%;
    height: auto;
  }
}
</style>
