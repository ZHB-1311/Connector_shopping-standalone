<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">优惠券</h1>
        <p class="uc-head__sub">下单时可在结算页选择可用券</p>
      </div>
    </section>

    <section class="uc-card">
      <header class="uc-card__hd">
        <div class="uc-tabs">
          <button
            v-for="t in tabs"
            :key="t.value"
            type="button"
            class="uc-tabs__btn"
            :class="{ 'is-on': status === t.value }"
            @click="status = t.value"
          >
            {{ t.label }}
          </button>
        </div>
        <span class="uc-cnt">{{ list.length }} 张</span>
      </header>

      <div class="uc-card__bd">
        <div v-if="!list.length" class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8.5V6.5h18v2a2.5 2.5 0 0 0 0 5v2H3v-2a2.5 2.5 0 0 0 0-5Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <p>暂无优惠券</p>
          <NuxtLink class="u-btn" to="/coupon">去领券中心</NuxtLink>
        </div>

        <div v-else class="cp-grid">
          <article v-for="c in list" :key="c.id" class="cp" :class="{ 'is-off': c.status != 1 }">
            <div class="cp__left">
              <span class="cp__kind">{{ c.type == 1 ? '满减券' : '折扣券' }}</span>
              <span class="cp__scope">{{ c.validity_type == 1 ? '通用券' : '商品券' }}</span>
            </div>
            <div class="cp__body">
              <h3 class="cp__name" :title="c.name">{{ c.name }}</h3>
              <p class="cp__date">有效期 {{ c.start_time }} 至 {{ c.end_time }}</p>
            </div>
            <span class="cp__state" :class="stateClass(c)">
              {{ c.status == 1 ? '可使用' : c.status == 2 ? '已使用' : '已过期' }}
            </span>
          </article>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const status = ref(1)
const tabs = [
  { label: '未使用', value: 1 },
  { label: '已使用', value: 2 },
  { label: '已过期', value: 3 }
]
const list = ref<any[]>([])

function stateClass(c: any) {
  if (c.status == 1) return 'uc-badge--ok'
  if (c.status == 2) return 'uc-badge--muted'
  return 'uc-badge--hot'
}

async function load() {
  try {
    const d = await apiGet<any>('/api/webCoupon/my', { status: status.value, limit: 50 })
    const p = d.list || d
    list.value = p?.data || (Array.isArray(p) ? p : [])
  } catch {
    list.value = []
  }
}
useHead({ title: '我的优惠券 - 电子元器件之家' })
await load()
watch(status, load)
</script>

<style scoped>
.cp-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}
.cp {
  position: relative;
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px 18px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  transition: border-color 0.22s ease, box-shadow 0.22s ease;
}
.cp:hover {
  border-color: #d3e2f2;
  box-shadow: var(--sh-soft);
}
/* 左侧票根：虚线撕口 */
.cp__left {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex: 0 0 auto;
  width: 84px;
  align-self: stretch;
  padding-right: 16px;
  border-right: 1px dashed var(--c-line);
}
.cp__kind {
  color: var(--c-price);
  font-size: 15.5px;
  font-weight: 700;
  white-space: nowrap;
}
.cp__scope {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: var(--c-price-soft);
  color: var(--c-price);
  font-size: 11.5px;
  white-space: nowrap;
}
.cp__body {
  flex: 1 1 auto;
  min-width: 0;
}
.cp__name {
  margin: 0 0 6px;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14.5px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cp__date {
  margin: 0;
  color: var(--c-label);
  font-size: 12.5px;
  font-variant-numeric: tabular-nums;
}
.cp__state {
  position: absolute;
  top: 0;
  right: 0;
  padding: 4px 12px;
  border-radius: 0 var(--r-md) 0 var(--r-md);
  font-size: 12px;
}
.cp.is-off .cp__kind,
.cp.is-off .cp__scope {
  color: var(--c-label);
  background: var(--c-line-2);
}
.cp.is-off .cp__name {
  color: var(--c-label);
}
.cp.is-off::after {
  content: '';
  position: absolute;
  inset: 0;
  background: rgba(255, 255, 255, 0.42);
  pointer-events: none;
}

@media (max-width: 1100px) {
  .cp-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
