<template>
  <div ref="root" class="cc">
    <button
      type="button"
      class="cc__trigger"
      :class="{ 'is-open': open, 'is-empty': !text }"
      :aria-expanded="open"
      @click="toggle"
    >
      <span class="cc__text">{{ text || placeholder }}</span>
      <svg class="cc__arrow" :class="{ 'is-up': open }" viewBox="0 0 24 24" aria-hidden="true">
        <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </button>

    <Teleport to="body">
      <div v-if="open" ref="panel" class="cc__panel" :style="panelStyle" @mousedown.stop>
        <div class="cc__cols">
          <div v-for="(col, ci) in columns" :key="ci" class="cc__col">
            <div class="cc__col-hd">{{ col.title }}</div>
            <div class="cc__list">
              <div v-if="ci === 0 && loading" class="cc__state">加载中…</div>
              <div v-else-if="!col.nodes.length" class="cc__state">{{ ci === 0 ? '暂无分类' : '该分类下暂无子分类' }}</div>
              <template v-else>
                <!-- 允许选中间级时，在子分类列顶部补「XXX（全部）」：点它只选到父级（整棵子树） -->
                <button
                  v-if="allowParent && ci > 0"
                  type="button"
                  class="cc__item cc__item--all"
                  :class="{ 'is-on': pathIds.length === ci }"
                  @click="pickParent(ci)"
                >
                  <span>{{ levelName(ci - 1) }}（全部）</span>
                </button>
                <button
                  v-for="n in col.nodes"
                  :key="n.id"
                  type="button"
                  class="cc__item"
                  :class="{ 'is-on': pathIds[ci] === Number(n.id) }"
                  @click="pick(ci, n)"
                >
                  <span>{{ n.name }}</span>
                  <svg v-if="n.children && n.children.length" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </button>
              </template>
            </div>
          </div>
        </div>

        <div class="cc__ft">
          <span class="cc__hint">{{ draftText || '请选择末级分类' }}</span>
          <button type="button" class="cc__btn" @click="clear">清除</button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
type CateNode = { id: number; name: string; pid?: number; children?: CateNode[] }

const props = withDefaults(defineProps<{
  modelValue?: string | number
  options?: CateNode[]
  placeholder?: string
  loading?: boolean
  /** 是否允许选中间级：为 true 时子分类列顶部多一行「XXX（全部）」，点它选父级 */
  allowParent?: boolean
}>(), {
  modelValue: '',
  options: () => [],
  placeholder: '请选择分类',
  loading: false,
  allowParent: false
})
const emit = defineEmits<{ (e: 'update:modelValue', v: string): void }>()

const root = ref<HTMLElement | null>(null)
const panel = ref<HTMLElement | null>(null)
const open = ref(false)
const pathIds = ref<number[]>([])
const panelStyle = ref<Record<string, string>>({})

function findNode(nodes: CateNode[], id?: number | null): CateNode | undefined {
  if (id == null) return undefined
  return (nodes || []).find((n) => Number(n.id) === Number(id))
}

/** 由根到该节点的完整链路，找不到返回空数组 */
function findPath(nodes: CateNode[], id?: number | null): CateNode[] {
  const target = Number(id || 0)
  if (!target) return []
  for (const n of nodes || []) {
    if (Number(n.id) === target) return [n]
    const sub = findPath(n.children || [], target)
    if (sub.length) return [n, ...sub]
  }
  return []
}

const columns = computed(() => {
  const cols: { title: string; nodes: CateNode[] }[] = []
  let nodes = props.options || []
  let depth = 0
  while (depth < 6) {
    cols.push({ title: ['一级分类', '二级分类', '三级分类'][depth] || `第 ${depth + 1} 级分类`, nodes })
    const sel = findNode(nodes, pathIds.value[depth])
    if (!sel || !sel.children || !sel.children.length) break
    nodes = sel.children
    depth++
  }
  return cols
})

const text = computed(() => findPath(props.options, Number(props.modelValue || 0)).map((n) => n.name).join(' / '))

const draftText = computed(() => {
  const names: string[] = []
  let nodes = props.options || []
  for (const id of pathIds.value) {
    const n = findNode(nodes, id)
    if (!n) break
    names.push(n.name)
    nodes = n.children || []
  }
  return names.join(' / ')
})

function syncDraft() {
  const path = findPath(props.options, Number(props.modelValue || 0))
  pathIds.value = path.map((n) => Number(n.id))
}

function toggle() {
  if (open.value) close()
  else openPanel()
}

function openPanel() {
  syncDraft()
  open.value = true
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
  const width = Math.min(600, window.innerWidth - 24)
  let left = r.left
  if (left + width > window.innerWidth - 12) left = window.innerWidth - width - 12
  left = Math.max(12, left)
  const height = panel.value?.offsetHeight || 330
  let top = r.bottom + gap
  if (top + height > window.innerHeight - 12) top = Math.max(12, r.top - height - gap)
  panelStyle.value = { left: `${Math.round(left)}px`, top: `${Math.round(top)}px`, width: `${Math.round(width)}px` }
}

/* 打开时把已选中的项滚到可视区 */
function scrollActive() {
  nextTick(() => {
    const cols = panel.value?.querySelectorAll('.cc__col') || []
    for (let i = 0; i < cols.length; i++) {
      const list = cols[i].querySelector('.cc__list') as HTMLElement | null
      if (!list) continue
      const active = list.querySelector('.cc__item.is-on') as HTMLElement | null
      if (!active) continue
      const r = active.getBoundingClientRect()
      const lr = list.getBoundingClientRect()
      if (r.top < lr.top || r.bottom > lr.bottom) {
        list.scrollTop += r.top - lr.top - (lr.height - r.height) / 2
      }
    }
  })
}

/* 点父级只展开下一列；点到末级才写回表单 */
function pick(ci: number, n: CateNode) {
  pathIds.value = [...pathIds.value.slice(0, ci), Number(n.id)]
  const hasChildren = !!n.children && n.children.length > 0
  nextTick(() => {
    scrollActive()
    updatePosition()
  })
  if (hasChildren) return
  emit('update:modelValue', String(n.id))
  close()
}

function clear() {
  emit('update:modelValue', '')
  close()
}

/** levelName：取某一列当前选中的分类名，用于「XXX（全部）」这一行的文案 */
function levelName(ci: number) {
  const hit = (columns.value[ci]?.nodes || []).find((n) => Number(n.id) === Number(pathIds.value[ci]))
  return hit ? hit.name : ''
}

/** pickParent：点「（全部）」时只选到父级，emit 父级 id 后关闭（父级表示整棵子树） */
function pickParent(ci: number) {
  const id = pathIds.value[ci - 1]
  if (!id) return
  pathIds.value = pathIds.value.slice(0, ci)
  emit('update:modelValue', String(id))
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
.cc {
  position: relative;
  width: 100%;
}
.cc__trigger {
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
.cc__trigger:hover {
  border-color: var(--c-accent-light);
}
.cc__trigger.is-open,
.cc__trigger:focus-visible {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px var(--c-accent-soft);
  outline: none;
}
.cc__text {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cc__trigger.is-empty .cc__text {
  color: var(--c-label);
}
.cc__arrow {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-label);
  transition: transform 0.2s ease;
}
.cc__arrow.is-up {
  transform: rotate(180deg);
}

.cc__panel {
  position: fixed;
  z-index: 9998;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-hover);
}
.cc__cols {
  display: flex;
  max-height: 330px;
}
.cc__col {
  flex: 1 1 0;
  min-width: 0;
  display: flex;
  flex-direction: column;
  border-right: 1px solid var(--c-line);
}
.cc__col:last-child {
  border-right: 0;
}
.cc__col-hd {
  flex: 0 0 auto;
  padding: 9px 12px;
  border-bottom: 1px solid var(--c-line);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12.5px;
}
.cc__list {
  flex: 1 1 auto;
  overflow-y: auto;
  padding: 4px 0;
}
.cc__state {
  padding: 18px 12px;
  color: var(--c-label);
  font-size: var(--fs-xs);
  text-align: center;
}
.cc__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
  padding: 8px 12px;
  border: 0;
  background: none;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: var(--fs-xs);
  text-align: left;
  cursor: pointer;
}
.cc__item span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cc__item svg {
  flex: 0 0 auto;
  width: 13px;
  height: 13px;
  color: var(--c-label);
}
.cc__item:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
}
.cc__item.is-on {
  background: var(--c-accent-soft);
  color: var(--c-accent-dark);
  font-weight: 600;
}
.cc__ft {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 12px;
  border-top: 1px solid var(--c-line);
  background: var(--c-bg);
}
.cc__hint {
  min-width: 0;
  overflow: hidden;
  color: var(--c-muted);
  font-size: var(--fs-xs);
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cc__btn {
  flex: 0 0 auto;
  padding: 5px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
}
.cc__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
</style>
