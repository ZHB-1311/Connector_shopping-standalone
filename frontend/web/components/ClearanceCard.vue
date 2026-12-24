<template>
  <NuxtLink class="clr-card" :class="{ 'is-out': item.sold_out }" :to="`/goods/${item.id}`" :title="item.name">
    <div class="clr-card__pic">
      <img v-if="item.image" :src="item.image" :alt="item.name" loading="lazy" />
      <span v-else class="clr-card__noimg">暂无图片</span>
      <span v-if="item.discount_text" class="clr-card__badge">
        <b>{{ rateNumber(item.discount_text) }}</b><i>折</i>
      </span>
      <span v-else class="clr-card__badge is-word">清仓</span>
      <span class="clr-card__tag">商城清仓</span>
      <span v-if="item.is_featured" class="clr-card__feat">精选</span>
      <span v-if="item.sold_out" class="clr-card__mask">已售罄</span>
    </div>
    <div class="clr-card__bd">
      <!-- 1. 现价（第一视觉焦点）+ 划线原价 + 料号 -->
      <div class="clr-card__price">
        <span class="clr-card__now num"><i>¥</i>{{ item.clearance_price }}</span>
        <span v-if="Number(item.original_price) > 0" class="clr-card__old num">¥{{ item.original_price }}</span>
        <span class="clr-card__sku">{{ item.sku || '—' }}</span>
      </div>
      <!-- 2. 商品名 -->
      <h3 class="clr-card__ttl">{{ item.name }}</h3>
      <!-- 3. 库存预警条 + 立即抢购 -->
      <div
        class="clr-card__stockbar"
        :class="{ 'is-out': item.sold_out, 'is-pause': item.allow_purchase === 0 && !item.sold_out }"
      >
        <span class="clr-card__left">
          <em v-if="!item.sold_out && item.allow_purchase !== 0" class="clr-card__self">自营</em>
          <template v-if="item.sold_out">已售罄</template>
          <template v-else-if="item.allow_purchase === 0">暂停销售</template>
          <template v-else>库存仅剩 <b>{{ item.stock }}</b></template>
        </span>
        <span class="clr-card__cta">
          {{ item.sold_out ? '已售罄' : item.allow_purchase === 0 ? '暂停销售' : '立即抢购' }}
          <svg v-if="!item.sold_out && item.allow_purchase !== 0" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 5.5 16 12l-7 6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </span>
      </div>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
defineProps<{ item: any }>()

/* 「7折」→ 7；「7.5折」→ 7.5（数字单独放大，折字小一号） */
function rateNumber(text: any): string {
  return String(text || '').replace(/折/g, '').trim()
}
</script>

<style scoped>
.clr-card {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: inherit;
  text-decoration: none;
  box-shadow: var(--sh-soft);
  transition: var(--ease);
}
.clr-card:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.clr-card__pic {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1 / 0.78;
  background: #fff;
  overflow: hidden;
}
.clr-card__pic img {
  max-width: 92%;
  max-height: 92%;
  object-fit: contain;
  transition: transform 0.25s ease;
}
.clr-card:hover .clr-card__pic img {
  transform: scale(1.04);
}
.clr-card__noimg {
  color: var(--c-label);
  font-size: 12.5px;
}
.clr-card__badge {
  position: absolute;
  top: 2px;
  left: 2px;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 98px;
  height: 103px;
  background: url('/img/clearance-badge.png') center / 100% 100% no-repeat;
  color: #fff;
  line-height: 1;
  pointer-events: none;
}
.clr-card__badge b {
  font-size: 40.5px;
  font-weight: 900;
  line-height: 0.9;
  letter-spacing: -0.04em;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.45);
}
.clr-card__badge i {
  margin: 14px 0 0 1px;
  font-size: 13.5px;
  font-style: normal;
  font-weight: 700;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.45);
}
.clr-card__badge.is-word {
  font-size: 13.5px;
  font-weight: 700;
}
.clr-card__tag {
  position: absolute;
  left: 8px;
  bottom: 8px;
  padding: 1px 7px;
  border-radius: var(--r-xs);
  background: rgba(11, 31, 51, 0.72);
  color: #fff;
  font-size: 11.5px;
  letter-spacing: 0.5px;
}
.clr-card__feat {
  position: absolute;
  top: 10px;
  right: 10px;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: 11.5px;
}
.clr-card__mask {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(11, 31, 51, 0.46);
  color: #fff;
  font-size: 15.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
}
.clr-card__bd {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px 14px;
}
/* 行情顺序：价格 + 料号 → 商品名 → 库存条 */
.clr-card__price {
  display: flex;
  align-items: baseline;
  gap: 6px;
  flex-wrap: nowrap;
  order: 1;
}
.clr-card__now {
  display: inline-flex;
  align-items: baseline;
  flex: 0 0 auto;
  color: var(--c-hot);
  font-size: 28.5px;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  line-height: 1;
  letter-spacing: -0.02em;
}
.clr-card__now i {
  margin-right: 2px;
  font-size: 13.5px;
  font-style: normal;
  font-weight: 700;
}
.clr-card__old {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12px;
  font-weight: 400;
  text-decoration: line-through;
  opacity: 0.8;
}
.clr-card__sku {
  flex: 1 1 auto;
  min-width: 0;
  margin-left: auto;
  overflow: hidden;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11px;
  text-align: right;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.clr-card__ttl {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 40px;
  margin: 0;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
  line-height: 1.45;
  order: 2;
}
/* 库存预警条：左白底红字，右红底白字，胶囊形 */
.clr-card__stockbar {
  display: flex;
  align-items: stretch;
  height: 34px;
  margin-top: auto;
  border: 1px solid rgba(233, 51, 35, 0.28);
  border-radius: var(--r-pill);
  background: #fff;
  overflow: hidden;
  order: 3;
}
.clr-card__left {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex: 1 1 auto;
  min-width: 0;
  padding: 0 12px;
  background: #fff;
  color: var(--c-hot);
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
}
.clr-card__left b {
  font-size: 20.5px;
  font-weight: 800;
  line-height: 1;
  letter-spacing: -0.02em;
}
.clr-card__self {
  flex: none;
  margin-right: 2px;
  padding: 0 5px;
  border: 1px solid rgba(233, 51, 35, 0.45);
  border-radius: 4px;
  color: var(--c-hot);
  font-size: 10.5px;
  font-style: normal;
  font-weight: 600;
  line-height: 15px;
}
.clr-card__cta {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  flex: 0 0 auto;
  padding: 0 14px;
  background: linear-gradient(135deg, #ff5a3c, var(--c-hot));
  color: #fff;
  font-size: 13.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
}
.clr-card__cta svg {
  width: 13px;
  height: 13px;
}
.clr-card__stockbar.is-out {
  border-color: var(--c-line);
  background: var(--c-bg);
}
.clr-card__stockbar.is-out .clr-card__left {
  color: var(--c-label);
}
.clr-card__stockbar.is-out .clr-card__cta,
.clr-card__stockbar.is-pause .clr-card__cta {
  background: var(--c-line);
  color: var(--c-muted);
}
.clr-card__stockbar.is-pause {
  border-color: rgba(233, 51, 35, 0.2);
}
.clr-card__stockbar.is-pause .clr-card__left {
  color: var(--c-hot);
}
.clr-card.is-out {
  filter: grayscale(0.25);
}
</style>
