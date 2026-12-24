<template>
  <div ref="railRef" class="ng-rail" :class="{ 'is-paused': !active }" :style="{ '--dur': duration + 's' }">
    <div class="ng-rail__viewport">
      <div class="ng-rail__track">
        <!-- 两段内容相同：第一段承接视口，第二段用于无缝循环 -->
        <div
          v-for="half in 2"
          :key="half"
          class="ng-rail__half"
          :class="{ 'is-clone': half === 2 }"
          :aria-hidden="half === 2 ? 'true' : undefined"
        >
          <NuxtLink
            v-for="(item, i) in items"
            :key="`${half}-${item.id}-${i}`"
            class="ng-card"
            :to="item.href || `/goods/${item.id}`"
            :title="item.name"
            :tabindex="half === 2 ? -1 : undefined"
          >
            <span class="ng-card__pic">
              <img v-if="item.pic" :src="item.pic" :alt="item.name" loading="lazy" decoding="async" />
              <span v-else class="ng-card__ph">暂无图片</span>
              <span class="ng-card__new">NEW</span>
            </span>
            <span class="ng-card__body">
              <span class="ng-card__name">{{ item.name }}</span>
              <span class="ng-card__sku">{{ item.sku || '—' }}</span>
              <span class="ng-card__foot">
                <span class="ng-card__price" :class="{ 'is-talk': !hasPrice(item) }">
                  <template v-if="hasPrice(item)"><i>¥</i>{{ item.price_text }}</template>
                  <template v-else>面议</template>
                </span>
                <span v-if="item.pack_text" class="ng-card__pack" :title="item.pack_text">{{ item.pack_text }}</span>
              </span>
            </span>
          </NuxtLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

const props = withDefaults(defineProps<{ items: any[] }>(), { items: () => [] })

/* 自动滚动节奏：卡片越多越慢，保证线速度基本一致 */
const duration = computed(() => Math.max(40, props.items.length * 5))

/*
 * 轨道进入可视区才开始走：页面一加载就滚的话，用户滚到这一屏时，
 * 排在最前面的商品早已滚出视野，看起来像"刚勾选的新品没加进来"。
 */
const railRef = ref<HTMLElement | null>(null)
const active = ref(false)
let observer: IntersectionObserver | null = null

onMounted(() => {
  const el = railRef.value
  if (!el || typeof IntersectionObserver === 'undefined') {
    active.value = true
    return
  }
  observer = new IntersectionObserver(
    (entries) => {
      active.value = entries.some((e) => e.isIntersecting)
    },
    { threshold: 0.15 }
  )
  observer.observe(el)
})

onBeforeUnmount(() => {
  observer?.disconnect()
})

function hasPrice(item: any): boolean {
  return Number(item?.price) > 0
}
</script>

<style scoped>
.ng-rail {
  position: relative;
  overflow: hidden;
}
.ng-rail__viewport {
  overflow: hidden;
}
.ng-rail__track {
  display: flex;
  width: max-content;
  animation: ng-scroll var(--dur, 60s) linear infinite;
  /* 进入视野后先停留 3 秒，让最前面（最新勾选）的商品能被看到 */
  animation-delay: 3s;
  will-change: transform;
}
/* 还没滚到这一屏时暂停，避免用户看到的是滚动到一半的画面 */
.ng-rail.is-paused .ng-rail__track {
  animation-play-state: paused;
}
/* 悬浮 / 键盘聚焦时暂停，方便看细节和点开商品 */
.ng-rail:hover .ng-rail__track,
.ng-rail:focus-within .ng-rail__track {
  animation-play-state: paused;
}
.ng-rail__half {
  display: flex;
  gap: 18px;
  padding-right: 18px;
}
@keyframes ng-scroll {
  from {
    transform: translateX(0);
  }
  to {
    transform: translateX(-50%);
  }
}

/* ---------- 卡片 ---------- */
.ng-card {
  display: flex;
  flex-direction: column;
  flex: 0 0 auto;
  width: 216px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
.ng-card:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.ng-card__pic {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1 / 0.82;
  padding: 12px;
  background: #fff;
  overflow: hidden;
}
.ng-card__pic img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}
.ng-card__ph {
  color: var(--c-label);
  font-size: 13px;
}
.ng-card__new {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 2px 8px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-family: var(--font-mono);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
}
.ng-card__body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 6px;
  padding: 12px 13px 14px;
}
.ng-card__name {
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
.ng-card:hover .ng-card__name {
  color: var(--c-accent);
}
.ng-card__sku {
  overflow: hidden;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 11.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ng-card__foot {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-top: auto;
  padding-top: 2px;
}
.ng-card__price {
  flex: 0 0 auto;
  color: var(--c-price);
  font-family: var(--font-mono);
  font-size: 17.5px;
  font-weight: 700;
  line-height: 1.2;
  white-space: nowrap;
}
.ng-card__price i {
  margin-right: 1px;
  font-size: 11.5px;
  font-style: normal;
  font-weight: 600;
}
.ng-card__price.is-talk {
  color: var(--c-muted);
  font-size: 13.5px;
  font-weight: 600;
}
.ng-card__pack {
  overflow: hidden;
  margin-left: auto;
  color: var(--c-label);
  font-size: 11.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

/* 窄屏卡片缩小，仍然一屏多张 */
@media (max-width: 760px) {
  .ng-rail__half {
    gap: 12px;
    padding-right: 12px;
  }
  .ng-card {
    width: 172px;
  }
  .ng-card__name {
    font-size: 13px;
  }
}

/* 用户偏好减少动效：停掉自动滚动，改成手动横滑，并隐藏复制段 */
@media (prefers-reduced-motion: reduce) {
  .ng-rail__viewport {
    overflow-x: auto;
  }
  .ng-rail__track {
    animation: none;
  }
  .ng-rail__half.is-clone {
    display: none;
  }
}
</style>
