<template>
  <div class="hg-grid">
    <NuxtLink
      v-for="item in items"
      :key="item.id"
      class="hg-card"
      :to="item.href || `/goods/${item.id}`"
      :title="item.name"
    >
      <span class="hg-pic">
        <img v-if="item.pic" :src="item.pic" :alt="item.name" loading="lazy" decoding="async" />
        <span v-else class="hg-ph">暂无图片</span>
        <span class="hg-badge">HOT</span>
      </span>

      <span class="hg-body">
        <span class="hg-name">{{ item.name }}</span>
        <span class="hg-sku">{{ item.sku || '—' }}</span>

        <span class="hg-foot">
          <span class="hg-price" :class="{ 'is-talk': !hasPrice(item) }">
            <template v-if="hasPrice(item)"><i>¥</i>{{ item.price_text }}</template>
            <template v-else>面议</template>
          </span>
          <span v-if="Number(item.sales) > 0" class="hg-sales">已售 {{ fmtSales(item.sales) }}</span>
        </span>

        <span v-if="item.pack_text" class="hg-pack" :title="item.pack_text">{{ item.pack_text }}</span>
      </span>
    </NuxtLink>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ items: any[] }>(), { items: () => [] })

function hasPrice(item: any): boolean {
  return Number(item?.price) > 0
}

function fmtSales(n: any): string {
  const v = Number(n) || 0
  if (v >= 10000) return (v / 10000).toFixed(1).replace(/\.0$/, '') + '万'
  return String(v)
}
</script>

<style scoped>
.hg-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 16px;
}

.hg-card {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
.hg-card:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}

/* ---------- 图片区 ---------- */
.hg-pic {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1 / 0.82;
  padding: 12px;
  background: #fff;
  overflow: hidden;
}
.hg-pic img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}
.hg-ph {
  color: var(--c-label);
  font-size: 13px;
}
.hg-badge {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-price);
  color: #fff;
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
}

/* ---------- 文字区 ---------- */
.hg-body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 6px;
  padding: 12px 13px 14px;
}
.hg-name {
  display: -webkit-box;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 600;
  line-height: 1.45;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  word-break: break-word;
}
.hg-card:hover .hg-name {
  color: var(--c-accent);
}
.hg-sku {
  overflow: hidden;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.hg-foot {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-top: auto;
  padding-top: 2px;
}
.hg-price {
  flex: 0 0 auto;
  color: var(--c-price);
  font-family: var(--font-mono);
  font-size: 17.5px;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
}
.hg-price i {
  margin-right: 1px;
  font-size: 11.5px;
  font-style: normal;
  font-weight: 600;
}
.hg-price.is-talk {
  color: var(--c-muted);
  font-size: 13.5px;
  font-weight: 600;
}
.hg-sales {
  overflow: hidden;
  margin-left: auto;
  color: var(--c-label);
  font-size: 11.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.hg-pack {
  overflow: hidden;
  color: var(--c-label);
  font-size: 11.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

/* ---------- 响应式 ---------- */
@media (max-width: 1200px) {
  .hg-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (max-width: 960px) {
  .hg-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 700px) {
  .hg-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  .hg-name {
    font-size: 13px;
  }
}
</style>
