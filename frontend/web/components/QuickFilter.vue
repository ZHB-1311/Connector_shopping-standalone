<template>
  <Teleport to="body">
    <div v-if="open" class="qf-mask" @click.self="close">
        <div class="qf" role="dialog" aria-modal="true" aria-label="快速筛选">
          <header class="qf__head">
            <h3 class="qf__title">快速筛选</h3>
            <button type="button" class="qf__close" aria-label="关闭" @click="close">×</button>
          </header>

          <div class="qf__body">
            <!-- 左侧：参数名分栏 -->
            <nav class="qf__tabs">
              <button
                v-for="t in tabs"
                :key="t.key"
                type="button"
                class="qf__tab"
                :class="{ 'is-on': t.key === activeKey }"
                @click="activeKey = t.key"
              >{{ t.title }}<em v-if="countOf(t)">{{ countOf(t) }}</em></button>
            </nav>

            <!-- 右侧：选项区 -->
            <section class="qf__pane">
              <div class="qf__pane-head">
                <strong class="qf__pane-title">{{ activeTab.title }}</strong>
                <span class="qf__pane-stat">共 {{ activeStat.live }} 个可选</span>
                <label class="qf__search">
                  <input v-model="kw" type="text" placeholder="搜索筛选条件">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
                </label>
              </div>

              <div class="qf__bar">
                <span class="qf__hint">提示：可勾选多个条件，同类条件之间为「或」，不同类之间为「且」；没有商品的选项不展示</span>
                <label class="qf__check">
                  <input type="checkbox" :checked="allChecked" @change="toggleAll">全选
                </label>
                <button type="button" class="qf__link" @click="resetTab">重置本页条件</button>
              </div>

              <div class="qf__grid">
                <label
                  v-for="o in options"
                  :key="o.id"
                  class="qf__opt"
                  :class="{ 'is-on': o.on, 'is-off': o.off }"
                >
                  <input type="checkbox" :checked="o.on" :disabled="o.off" @change="pick(o)">
                  <span class="qf__opt-name" :title="o.hint || o.label">{{ o.label }}</span>
                  <em v-if="o.count != null" class="qf__opt-count" :class="{ 'is-zero': !o.count }">{{ o.count }}</em>
                </label>
                <p v-if="!options.length" class="qf__empty">没有匹配的选项</p>
              </div>
            </section>
          </div>

          <footer class="qf__foot">
            <button type="button" class="qf__btn" @click="resetAll">重置全部</button>
            <button type="button" class="qf__btn qf__btn--primary" @click="apply">应用筛选</button>
          </footer>
        </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
interface AttrValue { id: number | string; value: string; count?: number; seller_id?: number; seller_ids?: string[]; rule_value?: string }
interface AttrItem { id: number | string; title: string; values: AttrValue[] }
interface Opt { id: string; label: string; hint?: string; count: number | null; on: boolean; off: boolean; ids?: string[] }

const props = defineProps<{
  open: boolean
  attrs: AttrItem[]
  /** 品牌规格项（后台「商品规格」页维护的规格值，每个值绑定一个供应商 seller_id） */
  brandItem: AttrItem | null
  selectedMap: Record<string, string[]>
  /** 已选品牌（供应商 id 字符串） */
  selectedSellers: string[]
  brandId: number
  // 打开时定位到的筛选项（卡片「更多」传入：'brand' | 'a<itemId>'）
  focusKey?: string
}>()
const emit = defineEmits<{ (e: 'update:open', v: boolean): void; (e: 'apply', v: { attrMap: Record<string, string[]>; brandIds: number[] }): void }>()

/* ---- 草稿（点击「应用筛选」才提交到 URL） ---- */
const draft = ref<Record<string, string[]>>({})
const draftSellers = ref<string[]>([])

const activeKey = ref('brand')
const kw = ref('')
// 「没有商品的选项一律不展示」（2026-10-16 用户口径）：卡片、弹窗都不显示 0 计数的值，
// 也不再提供「隐藏不可选」开关（取消勾选也看不到灰值）。已勾选过的项/值始终保留，否则取消不掉。

function syncDraft() {
  const m: Record<string, string[]> = {}
  for (const [k, v] of Object.entries(props.selectedMap || {})) m[k] = [...v]
  draft.value = m
  draftSellers.value = [...(props.selectedSellers || [])]
  kw.value = ''
  // 「更多」打开时定位到该筛选项，否则落在第一个分栏
  const hit = props.focusKey && tabs.value.some((t) => t.key === props.focusKey)
  activeKey.value = hit ? String(props.focusKey) : (tabs.value[0]?.key || '')
}
watch(() => props.open, (v) => { if (v) syncDraft() })
watch(() => props.selectedMap, () => { if (props.open) syncDraft() }, { deep: true })
watch(activeKey, () => { kw.value = '' })

const tabs = computed(() => {
  const t: Array<{ key: string; title: string; type: string; item?: AttrItem }> = []
  if (props.brandItem?.values?.length) t.push({ key: 'brand', title: '品牌', type: 'brand' })
  for (const a of props.attrs || []) t.push({ key: 'a' + a.id, title: a.title, type: 'attr', item: a })
  // 「值为空」的筛选项不列出来（勾了隐藏不可选时，该项一个可用值都没有 → 点开也是空的）；
  // 取消勾选「隐藏不可选」后这些项会重新出现；已勾选过的项始终保留（否则取消不掉）。
  return t.filter((x) => countOf(x) > 0 || hasLiveValue(x))
})
// 该项是否有「有商品」的值
function hasLiveValue(x: { key: string; type: string; item?: AttrItem }) {
  const vs: any[] = x.type === 'brand' ? (props.brandItem?.values || []) : (x.item?.values || [])
  return vs.some((v) => Number(v?.count ?? 0) > 0)
}
const activeTab = computed(() => tabs.value.find((t) => t.key === activeKey.value) || tabs.value[0] || { key: '', title: '', type: '' })

/* 当前分栏：规格值总数 / 其中有商品的个数（点分栏即在右栏标题旁展示） */
const activeStat = computed(() => {
  const t = activeTab.value
  const vs: any[] = (t.type === 'brand' ? (props.brandItem?.values || []) : ((t as any).item?.values || []))
  return {
    total: vs.length,
    live: vs.filter((v) => Number(v?.count ?? 0) > 0).length,
  }
})

/* 各分栏已选数量（用于左栏角标） */
function countOf(t: { key: string; type: string; item?: AttrItem }) {
  if (t.type === 'brand') {
    const sel = new Set(draftSellers.value.map(String))
    return (props.brandItem?.values || []).filter((v) => brandIdsOf(v).some((id) => sel.has(id))).length
  }
  return (draft.value[String(t.item!.id)] || []).length
}
/* 一个品牌条目可能对应多个供应商（同名合并），整组一起勾/取消 */
function brandIdsOf(v: any): string[] {
  const raw = Array.isArray(v?.seller_ids) && v.seller_ids.length ? v.seller_ids : [v?.seller_id]
  return raw.map((x: any) => String(x)).filter((x: string) => x && x !== '0')
}

function matchKw(label: string) {
  const k = kw.value.trim().toLowerCase()
  return !k || String(label).toLowerCase().includes(k)
}

/* 当前分栏的选项 */
const options = computed<Opt[]>(() => {
  const t = activeTab.value
  const out: Opt[] = []
  if (t.type === 'brand') {
    const on = new Set((draftSellers.value || []).map(String))
    for (const v of props.brandItem?.values || []) {
      if (!matchKw(v.value)) continue
      const ids = brandIdsOf(v)
      const cnt = Number(v.count ?? 0)
      const isOn = ids.some((id) => on.has(id))
      const off = !isOn && cnt <= 0
      // 没有商品的品牌值不展示（isOn 的保留，否则取消不掉）
      if (off) continue
      out.push({ id: String(v.id ?? ids[0] ?? v.value), label: v.value, hint: v.value, count: cnt, on: isOn, off, ids })
    }
  } else if (t.item) {
    const on = new Set((draft.value[String(t.item.id)] || []).map(String))
    for (const v of t.item.values || []) {
      if (!matchKw(v.value)) continue
      const isOn = on.has(String(v.id))
      const cnt = v.count == null ? null : Number(v.count)
      const off = cnt != null && cnt <= 0 && !isOn
      if (off) continue
      out.push({ id: String(v.id), label: v.value, count: cnt, on: isOn, off })
    }
  }
  return out
})

const allChecked = computed(() => {
  const usable = options.value.filter((o) => !o.off)
  return usable.length > 0 && usable.every((o) => o.on)
})

function toggleAll(e: Event) {
  const want = (e.target as HTMLInputElement).checked
  const t = activeTab.value
  if (t.type === 'brand') {
    const cur = new Set(draftSellers.value.map(String))
    for (const o of options.value) {
      if (o.off) continue
      for (const id of o.ids || [o.id]) {
        if (want) cur.add(id)
        else cur.delete(id)
      }
    }
    draftSellers.value = [...cur]
  } else if (t.type === 'attr') {
    const key = String(t.item!.id)
    const cur = new Set((draft.value[key] || []).map(String))
    for (const o of options.value) {
      if (o.off) continue
      if (want) cur.add(o.id)
      else cur.delete(o.id)
    }
    if (cur.size) draft.value[key] = [...cur]
    else delete draft.value[key]
  }
}

function pick(o: Opt) {
  const t = activeTab.value
  if (t.type === 'brand') {
    const cur = new Set(draftSellers.value.map(String))
    for (const id of o.ids || [o.id]) {
      if (o.on) cur.delete(id)
      else cur.add(id)
    }
    draftSellers.value = [...cur]
  } else if (t.type === 'attr') {
    const key = String(t.item!.id)
    const cur = new Set((draft.value[key] || []).map(String))
    if (o.on) cur.delete(o.id)
    else cur.add(o.id)
    if (cur.size) draft.value[key] = [...cur]
    else delete draft.value[key]
  }
}

function resetTab() {
  const t = activeTab.value
  if (t.type === 'attr') delete draft.value[String(t.item!.id)]
  else if (t.type === 'brand') draftSellers.value = []
}

function resetAll() {
  draft.value = {}
  draftSellers.value = []
}

function apply() {
  emit('apply', {
    attrMap: draft.value,
    brandIds: draftSellers.value.map((x) => Number(x)).filter((x) => x > 0)
  })
}

function close() {
  emit('update:open', false)
}
function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape' && props.open) close()
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<style scoped>
.qf-mask { position: fixed; inset: 0; z-index: 1200; background: rgba(11, 31, 51, 0.42); display: flex; align-items: center; justify-content: center; padding: 24px; }
.qf { width: min(1000px, 96vw); height: min(660px, 88vh); background: var(--c-card); border-radius: var(--r-lg); box-shadow: var(--sh-hover); display: flex; flex-direction: column; overflow: hidden; }
.qf__head { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--c-line); }
.qf__title { font-size: var(--fs-md); font-weight: 700; color: var(--c-ink); margin: 0; }
.qf__close { border: 0; background: none; font-size: 26.5px; line-height: 1; color: var(--c-label); cursor: pointer; padding: 0 4px; }
.qf__close:hover { color: var(--c-ink); }
.qf__body { flex: 1; display: flex; min-height: 0; }
.qf__tabs { width: 168px; flex: 0 0 168px; border-right: 1px solid var(--c-line); overflow-y: auto; padding: 8px 0; background: var(--c-bg); }
.qf__tab { display: flex; align-items: center; justify-content: space-between; gap: 6px; width: 100%; border: 0; background: none; text-align: left; padding: 10px 16px; font-size: var(--fs-sm); color: var(--c-ink-2); cursor: pointer; }
.qf__tab:hover { color: var(--c-accent); }
.qf__tab.is-on { background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; box-shadow: inset 3px 0 0 var(--c-accent); }
.qf__tab em { font-style: normal; font-size: 12.5px; min-width: 18px; height: 18px; line-height: 18px; text-align: center; padding: 0 5px; border-radius: var(--r-pill); background: var(--c-accent); color: #fff; }
.qf__pane { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.qf__pane-head { display: flex; align-items: center; gap: 16px; padding: 14px 20px 8px; }
.qf__pane-title { font-size: var(--fs-sm); color: var(--c-ink); }
/* 当前分栏的规格值总量 / 其中有商品的个数 */
.qf__pane-stat { font-size: var(--fs-xs); color: var(--c-muted); white-space: nowrap; }
.qf__search { position: relative; flex: 0 0 320px; max-width: 46%; }
.qf__search input { width: 100%; height: 34px; border: 1px solid var(--c-line); border-radius: var(--r-sm); padding: 0 32px 0 12px; font-size: var(--fs-sm); color: var(--c-ink); background: var(--c-card); }
.qf__search svg { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--c-label); }
.qf__bar { display: flex; align-items: center; gap: 16px; padding: 0 20px 10px; border-bottom: 1px solid var(--c-line-2); flex-wrap: wrap; }
.qf__hint { font-size: var(--fs-xs); color: var(--c-label); flex: 1 1 240px; }
.qf__check { display: inline-flex; align-items: center; gap: 5px; font-size: var(--fs-xs); color: var(--c-ink-2); cursor: pointer; user-select: none; }
.qf__link { border: 0; background: none; color: var(--c-accent); font-size: var(--fs-xs); cursor: pointer; padding: 0; }
.qf__link:hover { text-decoration: underline; }
.qf__grid { flex: 1; overflow-y: auto; padding: 14px 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(196px, 1fr)); gap: 12px 26px; align-content: start; }
.qf__opt { display: flex; align-items: center; gap: 8px; font-size: var(--fs-sm); color: var(--c-ink-2); cursor: pointer; min-width: 0; }
.qf__opt input { flex: 0 0 auto; width: 15px; height: 15px; accent-color: var(--c-accent); }
/* 名称不再撑满整格：计数紧贴名称（做成带底色的角标），避免被误读成右侧邻项的数量 */
.qf__opt-name { flex: 0 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qf__opt-count { flex: 0 0 auto; font-style: normal; font-size: 11.5px; line-height: 17px; padding: 0 6px; border-radius: var(--r-pill); background: var(--c-accent-soft); color: var(--c-accent); font-weight: 700; }
.qf__opt-count.is-zero { background: #f1f3f6; color: #b6bfca; font-weight: 400; }
.qf__opt.is-on .qf__opt-name { color: var(--c-accent); font-weight: 600; }
.qf__opt.is-on .qf__opt-count { background: var(--c-accent); color: #fff; }
.qf__opt.is-off { cursor: not-allowed; }
.qf__opt.is-off .qf__opt-name { color: #c3ccd8; }
.qf__opt.is-off .qf__opt-count { background: #f1f3f6; color: #c9d2dd; font-weight: 400; }
.qf__empty { grid-column: 1 / -1; color: var(--c-label); font-size: var(--fs-sm); padding: 20px 0; text-align: center; }
.qf__foot { display: flex; justify-content: flex-end; gap: 12px; padding: 12px 20px; border-top: 1px solid var(--c-line); }
.qf__btn { min-width: 96px; height: 38px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); color: var(--c-ink-2); font-size: var(--fs-sm); cursor: pointer; transition: var(--ease); }
.qf__btn:hover { border-color: var(--c-accent); color: var(--c-accent); }
.qf__btn--primary { background: var(--c-accent); border-color: var(--c-accent); color: #fff; }
.qf__btn--primary:hover { background: var(--c-accent-dark); border-color: var(--c-accent-dark); color: #fff; }
@media (max-width: 720px) {
  .qf { height: min(720px, 94vh); }
  .qf__tabs { width: 118px; flex-basis: 118px; }
  .qf__search { flex-basis: 180px; }
  .qf__grid { grid-template-columns: repeat(auto-fill, minmax(128px, 1fr)); }
}
</style>
