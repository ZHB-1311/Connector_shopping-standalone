<template>
  <div ref="root" class="rc">
    <button
      type="button"
      class="rc__trigger"
      :class="{ 'is-open': open, 'is-empty': !text }"
      :aria-expanded="open"
      @click="toggle"
    >
      <svg class="rc__pin" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
        <circle cx="12" cy="10" r="2.6" fill="none" stroke="currentColor" stroke-width="1.7" />
      </svg>
      <span class="rc__text">{{ text || placeholder }}</span>
      <svg class="rc__arrow" :class="{ 'is-up': open }" viewBox="0 0 24 24" aria-hidden="true">
        <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </button>

    <Teleport to="body">
      <div v-if="open" ref="panel" class="rc__panel" :style="panelStyle" @mousedown.stop>
        <div class="rc__cols">
          <div class="rc__col">
            <div class="rc__col-hd">省份</div>
            <div class="rc__list">
              <div v-if="loading" class="rc__state">加载中…</div>
              <div v-else-if="failed" class="rc__state">
                地区数据加载失败
                <button type="button" class="rc__retry" @click="retry">重试</button>
              </div>
              <template v-else>
                <button
                  v-for="p in provinces"
                  :key="p.id"
                  type="button"
                  class="rc__item"
                  :class="{ 'is-on': p.id === provinceId }"
                  @click="pickProvince(p)"
                >
                  <span>{{ p.name }}</span>
                  <svg v-if="p.children?.length" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </button>
              </template>
            </div>
          </div>

          <div class="rc__col">
            <div class="rc__col-hd">城市</div>
            <div class="rc__list">
              <div v-if="!provinceId" class="rc__state">请先选择省份</div>
              <template v-else>
                <button
                  v-for="c in cities"
                  :key="c.id"
                  type="button"
                  class="rc__item"
                  :class="{ 'is-on': c.id === cityId }"
                  @click="pickCity(c)"
                >
                  <span>{{ c.name }}</span>
                  <svg v-if="c.children?.length" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </button>
              </template>
            </div>
          </div>

          <div class="rc__col">
            <div class="rc__col-hd">区县</div>
            <div class="rc__list">
              <div v-if="!cityId" class="rc__state">请先选择城市</div>
              <div v-else-if="!counties.length" class="rc__state">该城市暂无区县</div>
              <template v-else>
                <button
                  v-for="d in counties"
                  :key="d.id"
                  type="button"
                  class="rc__item"
                  :class="{ 'is-on': d.id === countyId }"
                  @click="pickCounty(d)"
                >
                  <span>{{ d.name }}</span>
                </button>
              </template>
            </div>
          </div>
        </div>

        <div class="rc__ft">
          <span class="rc__hint">{{ draftText || '请选择省份 / 城市 / 区县' }}</span>
          <div class="rc__ops">
            <button type="button" class="rc__btn" @click="clear">清除</button>
            <button type="button" class="rc__btn is-primary" :disabled="!draftText" @click="confirm">确定</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import type { PropType } from 'vue'
import { apiGet } from '~/composables/useApi'

type AreaNode = { id: number; pid: number; name: string; level?: number; children?: AreaNode[] }

const props = withDefaults(defineProps<{
  modelValue?: string[]
  placeholder?: string
}>(), {
  modelValue: () => [],
  placeholder: '请选择省 / 市 / 区'
})
const emit = defineEmits<{ (e: 'update:modelValue', v: string[]): void }>()

/* 全站只拉一次，多个级联组件共享 */
let areaCache: AreaNode[] | null = null

const root = ref<HTMLElement | null>(null)
const panel = ref<HTMLElement | null>(null)
const tree = ref<AreaNode[]>([])
const open = ref(false)
const loading = ref(false)
const failed = ref(false)
const provinceId = ref<number | null>(null)
const cityId = ref<number | null>(null)
const countyId = ref<number | null>(null)
const panelStyle = ref<Record<string, string>>({})

const provinces = computed(() => tree.value)
const cities = computed(() => findById(provinces.value, provinceId.value)?.children || [])
const counties = computed(() => findById(cities.value, cityId.value)?.children || [])

const text = computed(() => (props.modelValue || []).filter(Boolean).join(' / '))
const draftText = computed(() => {
  const p = findById(provinces.value, provinceId.value)
  const c = findById(cities.value, cityId.value)
  const d = findById(counties.value, countyId.value)
  return [p?.name, c?.name, d?.name].filter(Boolean).join(' / ')
})

function findById(list: AreaNode[], id: number | null): AreaNode | undefined {
  if (id == null) return undefined
  return list.find((n) => Number(n.id) === Number(id))
}
function findByName(list: AreaNode[], name?: string): AreaNode | undefined {
  if (!name) return undefined
  return list.find((n) => n.name === name)
}

function toggle() {
  if (open.value) close()
  else openPanel()
}

function openPanel() {
  open.value = true
  ensureData()
  syncDraft()
  nextTick(() => {
    updatePosition()
    scrollActive()
    if (import.meta.client) {
      window.addEventListener('scroll', updatePosition, true)
      window.addEventListener('resize', updatePosition)
      document.addEventListener('mousedown', onDocDown)
      window.addEventListener('keydown', onKey)
    }
  })
}

function close() {
  if (!open.value) return
  open.value = false
  if (import.meta.client) {
    window.removeEventListener('scroll', updatePosition, true)
    window.removeEventListener('resize', updatePosition)
    document.removeEventListener('mousedown', onDocDown)
    window.removeEventListener('keydown', onKey)
  }
}

function onDocDown(e: MouseEvent) {
  const t = e.target as Node
  if (root.value?.contains(t) || panel.value?.contains(t)) return
  close()
}
function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') close()
}

function updatePosition() {
  if (!import.meta.client || !root.value) return
  const r = root.value.getBoundingClientRect()
  const gap = 8
  const width = Math.min(552, window.innerWidth - 24)
  let left = r.left
  if (left + width > window.innerWidth - 12) left = window.innerWidth - width - 12
  left = Math.max(12, left)
  const height = panel.value?.offsetHeight || 330
  let top = r.bottom + gap
  if (top + height > window.innerHeight - 12) top = Math.max(12, r.top - height - gap)
  panelStyle.value = { left: `${Math.round(left)}px`, top: `${Math.round(top)}px`, width: `${Math.round(width)}px` }
}

function ensureData() {
  if (areaCache) {
    tree.value = areaCache
    syncDraft()
    return
  }
  if (loading.value) return
  loading.value = true
  failed.value = false
  apiGet<AreaNode[]>('/api/address/area')
    .then((d) => {
      areaCache = Array.isArray(d) ? d : []
      tree.value = areaCache
      syncDraft()
    })
    .catch(() => {
      failed.value = true
    })
    .finally(() => {
      loading.value = false
      nextTick(() => {
        scrollActive()
        updatePosition()
      })
    })
}

function retry() {
  areaCache = null
  failed.value = false
  ensureData()
}

/* 表单里的名字 → 树的节点；编辑旧数据时即使名字对不上也不清空表单 */
function syncDraft() {
  const [p, c, d] = props.modelValue || []
  const pn = findByName(provinces.value, p)
  provinceId.value = pn ? Number(pn.id) : null
  const cn = pn ? findByName(pn.children || [], c) : undefined
  cityId.value = cn ? Number(cn.id) : null
  const dn = cn ? findByName(cn.children || [], d) : undefined
  countyId.value = dn ? Number(dn.id) : null
}

/* 有历史值时把选中的项滚动到可视区（列表单独滚动，不带动页面） */
function scrollActive() {
  nextTick(() => {
    const cols = panel.value?.querySelectorAll('.rc__col') || []
    for (let i = 0; i < cols.length; i++) {
      const list = cols[i].querySelector('.rc__list') as HTMLElement | null
      if (!list) continue
      const active = list.querySelector('.rc__item.is-on') as HTMLElement | null
      if (!active) continue
      const r = active.getBoundingClientRect()
      const lr = list.getBoundingClientRect()
      if (r.top < lr.top || r.bottom > lr.bottom) {
        list.scrollTop += r.top - lr.top - (lr.height - r.height) / 2
      }
    }
  })
}

function resetColumnScroll(index: number) {
  nextTick(() => {
    const cols = panel.value?.querySelectorAll('.rc__col') || []
    const list = cols[index]?.querySelector('.rc__list') as HTMLElement | null
    if (list) list.scrollTop = 0
  })
}

function pickProvince(p: AreaNode) {
  provinceId.value = Number(p.id)
  cityId.value = null
  countyId.value = null
  resetColumnScroll(1)
  resetColumnScroll(2)
  if (!p.children?.length) {
    /* 直辖市等没有下级时，选中即可确定 */
    emitValue()
    close()
  }
}
function pickCity(c: AreaNode) {
  cityId.value = Number(c.id)
  countyId.value = null
  resetColumnScroll(2)
  if (!c.children?.length) {
    emitValue()
    close()
  }
}
function pickCounty(d: AreaNode) {
  countyId.value = Number(d.id)
  emitValue()
  close()
}

function emitValue() {
  const p = findById(provinces.value, provinceId.value)
  const c = findById(cities.value, cityId.value)
  const d = findById(counties.value, countyId.value)
  emit('update:modelValue', [p?.name || '', c?.name || '', d?.name || ''])
}

function confirm() {
  if (!draftText.value) return
  emitValue()
  close()
}

function clear() {
  emit('update:modelValue', ['', '', ''])
  close()
}

watch(() => props.modelValue, () => {
  if (open.value) syncDraft()
})

onBeforeUnmount(() => {
  close()
})
</script>

<style scoped>
.rc {
  position: relative;
  width: 100%;
}
.rc__trigger {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 38px;
  padding: 0 11px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink);
  font-family: inherit;
  font-size: var(--fs-xs);
  text-align: left;
  cursor: pointer;
  transition: var(--ease);
}
.rc__trigger:hover {
  border-color: var(--c-accent-light);
}
.rc__trigger.is-open,
.rc__trigger:focus-visible {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px var(--c-accent-soft);
  outline: none;
}
.rc__pin {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
}
.rc__text {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.rc__trigger.is-empty .rc__text {
  color: var(--c-label);
}
.rc__arrow {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-label);
  transition: transform 0.2s ease;
}
.rc__arrow.is-up {
  transform: rotate(180deg);
}

.rc__panel {
  position: fixed;
  z-index: 9998;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-hover);
}
.rc__cols {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.rc__col {
  min-width: 0;
  border-right: 1px solid var(--c-line-2);
}
.rc__col:last-child {
  border-right: 0;
}
.rc__col-hd {
  padding: 9px 14px;
  border-bottom: 1px solid var(--c-line-2);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12px;
  letter-spacing: 0.04em;
}
.rc__list {
  height: 252px;
  padding: 4px;
  overflow-y: auto;
  scrollbar-width: thin;
}
.rc__list::-webkit-scrollbar {
  width: 5px;
}
.rc__list::-webkit-scrollbar-thumb {
  border-radius: 3px;
  background: var(--c-line);
}
.rc__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
  padding: 7px 10px;
  border: 0;
  border-radius: var(--r-xs);
  background: transparent;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: var(--fs-xs);
  text-align: left;
  cursor: pointer;
}
.rc__item span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.rc__item svg {
  flex: 0 0 auto;
  width: 12px;
  height: 12px;
  color: var(--c-label);
}
.rc__item:hover {
  background: var(--c-bg);
  color: var(--c-accent);
}
.rc__item.is-on {
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
  font-weight: 600;
}
.rc__state {
  padding: 18px 12px;
  color: var(--c-label);
  font-size: 13px;
  line-height: 1.7;
  text-align: center;
}
.rc__retry {
  margin-left: 4px;
  border: 0;
  background: none;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
}
.rc__ft {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 12px;
  border-top: 1px solid var(--c-line-2);
  background: var(--c-bg);
}
.rc__hint {
  min-width: 0;
  overflow: hidden;
  color: var(--c-muted);
  font-size: 12.5px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.rc__ops {
  display: flex;
  flex: 0 0 auto;
  gap: 8px;
}
.rc__btn {
  height: 28px;
  padding: 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
}
.rc__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.rc__btn.is-primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.rc__btn.is-primary:hover {
  background: var(--c-accent-dark);
}
.rc__btn:disabled {
  opacity: 0.45;
  cursor: default;
}

@media (max-width: 600px) {
  .rc__col-hd {
    padding: 8px 10px;
  }
  .rc__item {
    padding: 7px 8px;
  }
  .rc__list {
    height: 220px;
  }
}
</style>
