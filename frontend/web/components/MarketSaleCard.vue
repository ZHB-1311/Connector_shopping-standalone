<template>
  <NuxtLink class="ms-card" :to="`/market/sale/${item.id}`">
    <div class="ms-card__pic">
      <img v-if="item.image" :src="item.image" :alt="item.title" loading="lazy" />
      <div v-else class="ms-card__ph">暂无图片</div>
      <span class="ms-card__tag">用户出售</span>
      <span class="ms-card__cond" :class="Number(item.type) === 0 ? 'is-new' : ''">{{ item.type_text || (Number(item.type) === 0 ? '全新' : '二手') }}</span>
    </div>
    <div class="ms-card__body">
      <h3 class="ms-card__ttl" :title="item.title">{{ item.title }}</h3>
      <p class="ms-card__sku">{{ item.sku || '—' }}<template v-if="item.brand"> · {{ item.brand }}</template></p>
      <p class="ms-card__price">{{ item.price_text }}</p>
      <div class="ms-card__meta">
        <span>{{ item.num }}{{ item.unit }}</span>
        <span v-if="item.region_text">{{ item.region_text }}</span>
      </div>
      <div class="ms-card__foot">
        <span>浏览 {{ fmtCount(item.views) }}</span>
        <span>收藏 {{ fmtCount(item.collect_count) }}</span>
      </div>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
const props = defineProps<{ item: any }>()

function fmtCount(n: number) {
  const v = Number(n || 0)
  if (v >= 1000) return (v / 1000).toFixed(1).replace(/\.0$/, '') + 'k'
  return String(v)
}
</script>

<style scoped>
.ms-card {
  display: flex;
  flex-direction: column;
  background: var(--c-card);
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  overflow: hidden;
  box-shadow: var(--sh-soft);
  transition: var(--ease);
  color: inherit;
}
.ms-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--sh-hover);
  border-color: var(--c-accent-light);
}
.ms-card__pic {
  position: relative;
  aspect-ratio: 4 / 3;
  background: var(--c-line-2);
}
.ms-card__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #fff;
}
.ms-card__ph {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.ms-card__tag {
  position: absolute;
  left: 10px;
  top: 10px;
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-size: 12.5px;
}
.ms-card__cond {
  position: absolute;
  right: 10px;
  top: 10px;
  padding: 2px 8px;
  border-radius: var(--r-xs);
  background: rgba(11, 31, 51, 0.72);
  color: #fff;
  font-size: 12.5px;
}
.ms-card__cond.is-new {
  background: var(--c-green);
}
.ms-card__body {
  padding: 12px 14px 14px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  flex: 1;
}
.ms-card__ttl {
  margin: 0;
  font-size: var(--fs-sm);
  font-weight: 600;
  color: var(--c-ink);
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 2.8em;
}
.ms-card__sku {
  margin: 0;
  font-family: var(--font-mono);
  font-size: var(--fs-xs);
  color: var(--c-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ms-card__price {
  margin: 0;
  font-size: var(--fs-md);
  font-weight: 700;
  color: var(--c-price);
}
.ms-card__meta,
.ms-card__foot {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 12.5px;
  color: var(--c-label);
}
.ms-card__foot {
  margin-top: auto;
  padding-top: 8px;
  border-top: 1px dashed var(--c-line);
  color: var(--c-muted);
}
</style>
