<template>
  <Teleport to="body">
    <div v-if="open" class="ilb" role="dialog" aria-modal="true" aria-label="图片查看器" @click.self="close">
      <div class="ilb__top">
        <span class="ilb__title">{{ title }}</span>
        <span v-if="images.length" class="ilb__index">{{ index + 1 }} / {{ images.length }}</span>
        <button class="ilb__close" type="button" aria-label="关闭" @click="close">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
        </button>
      </div>

      <button v-if="images.length > 1" class="ilb__nav is-prev" type="button" aria-label="上一张" @click.stop="step(-1)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 8 12l7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </button>

      <div
        class="ilb__stage"
        :class="{ 'is-grabbing': dragging }"
        @wheel.prevent="onWheel"
        @mousedown="onDown"
        @dblclick="resetView"
      >
        <img v-if="src" class="ilb__img" :src="src" :alt="title" :style="imgStyle" draggable="false" />
        <span v-else class="ilb__ph">暂无图片</span>
      </div>

      <button v-if="images.length > 1" class="ilb__nav is-next" type="button" aria-label="下一张" @click.stop="step(1)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </button>

      <div class="ilb__bar" @mousedown.stop>
        <button type="button" aria-label="缩小" title="缩小（滚轮也可缩放）" :disabled="zoom <= ZOOM_MIN" @click="zoomBy(-0.25)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.7" cy="10.7" r="7.7" fill="none" stroke="currentColor" stroke-width="2.2" /><path d="M6.9 10.7h7.6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /><path d="m16.5 16.5 4.6 4.6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
        </button>
        <span class="ilb__pct">{{ Math.round(zoom * 100) }}%</span>
        <button type="button" aria-label="放大" title="放大（滚轮也可缩放）" :disabled="zoom >= ZOOM_MAX" @click="zoomBy(0.25)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.7" cy="10.7" r="7.7" fill="none" stroke="currentColor" stroke-width="2.2" /><path d="M6.9 10.7h7.6M10.7 6.9v7.6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /><path d="m16.5 16.5 4.6 4.6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
        </button>
        <span class="ilb__div"></span>
        <button type="button" aria-label="向左旋转" title="向左旋转" @click="rotateBy(-90)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.7 6.4A8 8 0 1 1 4.6 15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /><path d="M7.7 6.4 4.4 5.9l.7-3.3z" fill="currentColor" /></svg>
        </button>
        <button type="button" aria-label="向右旋转" title="向右旋转" @click="rotateBy(90)">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.3 6.4A8 8 0 1 0 19.4 15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /><path d="m16.3 6.4 3.3-.5-.7-3.3z" fill="currentColor" /></svg>
        </button>
        <span class="ilb__div"></span>
        <button type="button" class="ilb__reset" @click="resetView">复位</button>
      </div>

      <div v-if="images.length > 1" class="ilb__thumbs" @mousedown.stop>
        <button
          v-for="(img, i) in images"
          :key="i"
          type="button"
          :class="{ 'is-on': i === index }"
          :aria-label="`第 ${i + 1} 张`"
          @click="select(i)"
        >
          <img :src="img" alt="" loading="lazy" />
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  open: boolean
  images: string[]
  start?: number
  title?: string
}>(), {
  start: 0,
  title: ''
})
const emit = defineEmits<{
  (e: 'update:open', v: boolean): void
  (e: 'change', index: number): void
}>()

const ZOOM_MIN = 0.25
const ZOOM_MAX = 5

const index = ref(0)
const zoom = ref(1)
const rotate = ref(0)
const panX = ref(0)
const panY = ref(0)
const dragging = ref(false)

const src = computed(() => props.images[index.value] || '')
/* 旋转 90/270 度时图片被转置，先缩一档避免超出舞台 */
const fit = computed(() => (Math.abs(rotate.value) % 180 === 90 ? 0.66 : 1))
const imgStyle = computed(() => ({
  transform: `translate(${panX.value}px, ${panY.value}px) rotate(${rotate.value}deg) scale(${fit.value * zoom.value})`
}))

function clampIndex(i: number) {
  const len = props.images.length
  if (!len) return 0
  return Math.min(len - 1, Math.max(0, Number(i) || 0))
}

function close() {
  emit('update:open', false)
}

function select(i: number) {
  index.value = clampIndex(i)
  resetView()
  emit('change', index.value)
}

function step(delta: number) {
  const len = props.images.length
  if (len < 2) return
  index.value = (index.value + delta + len) % len
  resetView()
  emit('change', index.value)
}

function zoomBy(delta: number) {
  zoom.value = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Number((zoom.value + delta).toFixed(2))))
}

function rotateBy(deg: number) {
  rotate.value += deg
}

function resetView() {
  zoom.value = 1
  rotate.value = 0
  panX.value = 0
  panY.value = 0
  dragging.value = false
}

function onWheel(e: WheelEvent) {
  zoomBy(e.deltaY < 0 ? 0.2 : -0.2)
}

let dragStart: { x: number; y: number; px: number; py: number } | null = null
function onDown(e: MouseEvent) {
  if (e.button !== 0) return
  e.preventDefault()
  dragStart = { x: e.clientX, y: e.clientY, px: panX.value, py: panY.value }
  dragging.value = true
  window.addEventListener('mousemove', onMove)
  window.addEventListener('mouseup', onUp)
}
function onMove(e: MouseEvent) {
  if (!dragStart) return
  panX.value = dragStart.px + (e.clientX - dragStart.x)
  panY.value = dragStart.py + (e.clientY - dragStart.y)
}
function onUp() {
  dragging.value = false
  dragStart = null
  window.removeEventListener('mousemove', onMove)
  window.removeEventListener('mouseup', onUp)
}

function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') close()
  else if (e.key === 'ArrowLeft') step(-1)
  else if (e.key === 'ArrowRight') step(1)
  else if (e.key === '0') resetView()
}

let prevOverflow = ''
function lockScroll(lock: boolean) {
  if (!import.meta.client) return
  if (lock) {
    prevOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKey)
  } else {
    document.body.style.overflow = prevOverflow
    window.removeEventListener('keydown', onKey)
    onUp()
  }
}

watch(() => props.open, (v) => {
  if (v) {
    index.value = clampIndex(props.start)
    resetView()
    lockScroll(true)
  } else {
    lockScroll(false)
  }
})

watch(() => props.images, () => {
  index.value = clampIndex(index.value)
})

onBeforeUnmount(() => {
  lockScroll(false)
})
</script>

<style scoped>
.ilb {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  background: rgba(5, 15, 25, 0.93);
  color: #fff;
  user-select: none;
}
.ilb__top {
  position: absolute;
  left: 0;
  right: 0;
  top: 0;
  z-index: 3;
  display: flex;
  align-items: center;
  gap: 14px;
  height: 58px;
  padding: 0 22px;
  background: linear-gradient(180deg, rgba(5, 15, 25, 0.7), transparent);
  pointer-events: none;
}
.ilb__title {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  color: rgba(255, 255, 255, 0.88);
  font-size: 13.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ilb__index {
  flex: 0 0 auto;
  color: rgba(255, 255, 255, 0.66);
  font-family: var(--font-mono);
  font-size: 13.5px;
}
.ilb__close {
  pointer-events: auto;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
  cursor: pointer;
  transition: var(--ease);
}
.ilb__close svg { width: 18px; height: 18px; }
.ilb__close:hover { background: rgba(255, 255, 255, 0.22); }
.ilb__stage {
  flex: 1 1 auto;
  display: grid;
  place-items: center;
  min-height: 0;
  padding: 64px 96px 132px;
  overflow: hidden;
  cursor: grab;
}
.ilb__stage.is-grabbing { cursor: grabbing; }
.ilb__img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  transition: transform 0.08s linear;
  will-change: transform;
}
.ilb__ph { color: rgba(255, 255, 255, 0.5); font-size: 14.5px; }
.ilb__nav {
  position: absolute;
  top: 50%;
  z-index: 3;
  display: grid;
  place-items: center;
  width: 46px;
  height: 46px;
  margin-top: -23px;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
  cursor: pointer;
  transition: var(--ease);
}
.ilb__nav svg { width: 22px; height: 22px; }
.ilb__nav:hover { background: rgba(255, 255, 255, 0.24); }
.ilb__nav.is-prev { left: 22px; }
.ilb__nav.is-next { right: 22px; }
.ilb__bar {
  position: absolute;
  left: 50%;
  bottom: 104px;
  z-index: 3;
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 6px 8px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.1);
  transform: translateX(-50%);
  backdrop-filter: blur(6px);
}
.ilb__bar button {
  display: grid;
  place-items: center;
  min-width: 34px;
  height: 34px;
  padding: 0 8px;
  border: 0;
  border-radius: var(--r-pill);
  background: transparent;
  color: rgba(255, 255, 255, 0.88);
  font-family: inherit;
  font-size: 13.5px;
  cursor: pointer;
  transition: var(--ease);
}
.ilb__bar button svg { width: 19px; height: 19px; }
.ilb__bar button:hover:not(:disabled) { background: rgba(255, 255, 255, 0.16); color: #fff; }
.ilb__bar button:disabled { opacity: 0.35; cursor: default; }
.ilb__pct {
  min-width: 46px;
  color: rgba(255, 255, 255, 0.7);
  font-family: var(--font-mono);
  font-size: 12.5px;
  text-align: center;
}
.ilb__div { width: 1px; height: 18px; margin: 0 4px; background: rgba(255, 255, 255, 0.18); }
.ilb__thumbs {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 16px;
  z-index: 3;
  display: flex;
  justify-content: center;
  gap: 8px;
  padding: 8px 16px;
  overflow-x: auto;
}
.ilb__thumbs button {
  flex: 0 0 auto;
  width: 54px;
  height: 54px;
  padding: 2px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: var(--r-xs);
  background: rgba(255, 255, 255, 0.06);
  cursor: pointer;
  transition: var(--ease);
}
.ilb__thumbs button.is-on { border-color: #fff; }
.ilb__thumbs img { width: 100%; height: 100%; object-fit: contain; }

@media (max-width: 700px) {
  .ilb__stage { padding: 60px 12px 128px; }
  .ilb__nav { width: 38px; height: 38px; margin-top: -19px; }
  .ilb__nav.is-prev { left: 6px; }
  .ilb__nav.is-next { right: 6px; }
  .ilb__bar { bottom: 92px; }
  .ilb__thumbs button { width: 46px; height: 46px; }
}
</style>
