<template>
  <section v-if="slides.length" class="sbanner" @mouseenter="paused = true" @mouseleave="paused = false">
    <div
      v-for="(s, i) in slides"
      :key="s"
      class="sbanner__slide"
      :class="{ 'is-active': i === idx }"
      :style="{ backgroundImage: `url('${s}')` }"
    />
    <template v-if="slides.length > 1">
      <button class="sbanner__arrow sbanner__arrow--prev" type="button" aria-label="上一张" @click="go(idx - 1)">‹</button>
      <button class="sbanner__arrow sbanner__arrow--next" type="button" aria-label="下一张" @click="go(idx + 1)">›</button>
      <div class="sbanner__dots">
        <button
          v-for="(s, i) in slides"
          :key="'d' + i"
          type="button"
          class="sbanner__dot"
          :class="{ 'is-on': i === idx }"
          :aria-label="`第 ${i + 1} 张`"
          @click="go(i)"
        />
      </div>
    </template>
  </section>
</template>

<script setup lang="ts">
// 店铺 banner 轮播：入参是 sp_seller.spics（图片地址数组），多于 1 张才自动播放。
const props = withDefaults(defineProps<{ images?: string[]; height?: number }>(), { images: () => [], height: 420 })

const idx = ref(0)
const paused = ref(false)
let timer: ReturnType<typeof setInterval> | null = null

const slides = computed(() => (props.images || []).filter(Boolean))
// go：切到第 i 张（循环）
function go(i: number) {
  const n = slides.value.length || 1
  idx.value = ((i % n) + n) % n
}

onMounted(() => {
  timer = setInterval(() => {
    if (!paused.value && slides.value.length > 1) go(idx.value + 1)
  }, 5000)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
// 图片列表变化（切店铺）时回到第一张
watch(slides, () => { idx.value = 0 })
</script>

<style scoped>
.sbanner {
  position: relative;
  height: v-bind('props.height + "px"');
  overflow: hidden;
  background: var(--c-dark);
}
.sbanner__slide {
  position: absolute;
  inset: 0;
  background-position: center;
  background-size: cover;
  background-repeat: no-repeat;
  opacity: 0;
  transition: opacity 0.5s ease;
}
.sbanner__slide.is-active {
  opacity: 1;
}
.sbanner__arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 40px;
  height: 64px;
  border: 0;
  background: rgba(0, 0, 0, 0.28);
  color: #fff;
  font-size: 26px;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease);
}
.sbanner__arrow:hover {
  background: rgba(0, 0, 0, 0.5);
}
.sbanner__arrow--prev {
  left: 0;
  border-radius: 0 var(--r-sm) var(--r-sm) 0;
}
.sbanner__arrow--next {
  right: 0;
  border-radius: var(--r-sm) 0 0 var(--r-sm);
}
.sbanner__dots {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 16px;
  display: flex;
  justify-content: center;
  gap: 8px;
}
.sbanner__dot {
  width: 26px;
  height: 4px;
  border: 0;
  border-radius: 2px;
  background: rgba(255, 255, 255, 0.45);
  cursor: pointer;
  transition: var(--ease);
}
.sbanner__dot.is-on {
  background: #fff;
}
@media (max-width: 1000px) {
  .sbanner {
    height: 220px;
  }
}
</style>