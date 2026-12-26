<template>
  <div class="pc">
    <!-- 类目行：一级类目 + 选中类的二级类目，数量由 desc 接口给出 -->
    <section class="pc-card pc-cate">
      <div class="pc-cate__row">
        <span class="pc-cate__label">类目：</span>
        <a href="javascript:;" class="pc-cate__item" :class="{ 'is-on': !cidNum }" @click="setQuery({ cid: 0, page: 1 })">全部</a>
        <a
          v-for="c in cateTree"
          :key="c.id"
          href="javascript:;"
          class="pc-cate__item"
          :class="{ 'is-on': cidNum === Number(c.id) }"
          :title="`${c.name}（${c.count || 0}）`"
          @click="setQuery({ cid: c.id, page: 1 })"
        >{{ c.name }}<em>({{ c.count || 0 }})</em></a>
        <span v-if="!cateTree.length" class="pc-cate__none">该店铺暂未分类</span>
      </div>
      <div v-if="subCates.length" class="pc-cate__row pc-cate__row--sub">
        <a
          v-for="s in subCates"
          :key="s.id"
          href="javascript:;"
          class="pc-cate__sub"
          :class="{ 'is-on': cidNum === Number(s.id) }"
          :title="`${s.name}（${s.count || 0}）`"
          @click="setQuery({ cid: s.id, page: 1 })"
        >{{ s.name }}<em>({{ s.count || 0 }})</em></a>
      </div>
    </section>

    <!-- 筛选条件：规格项做成横向卡片，卡内可搜索、可多选、滚到底追加 -->
    <section v-if="specRows.length" class="pc-card pc-filters">
      <header class="pc-filters__hd">
        <h2>筛选条件</h2>
        <button v-if="picked.length" type="button" @click="setQuery({ attrs: undefined, page: 1 })">清空已选</button>
      </header>

      <div v-if="pickedChips.length" class="pc-chips">
        <span v-for="p in pickedChips" :key="p.key">
          {{ p.title }}：{{ p.value }}
          <em @click="removeChip(p)">×</em>
        </span>
      </div>

      <div class="pc-filters__row">
        <section v-for="row in specRows" :key="row.title" class="pc-group">
          <div class="pc-group__hd">
            <b :title="row.title">{{ row.title }}</b>
            <span>{{ row.values.length }} 项</span>
          </div>
          <div class="pc-group__search">
            <input v-model.trim="specKw[row.title]" type="text" placeholder="搜索">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          </div>
          <div class="pc-group__list" @scroll="onScroll($event, row.title)">
            <a
              v-for="v in shownValues(row)"
              :key="v.value"
              href="javascript:;"
              class="pc-opt"
              :class="{ 'is-on': isPicked(v) }"
              :title="`${v.value}（${v.count}）`"
              @click="toggleSpec(v)"
            >
              <i aria-hidden="true"></i>
              <span>{{ v.value }}</span>
            </a>
            <p v-if="!shownValues(row).length" class="pc-group__empty">没有匹配的选项</p>
          </div>
        </section>
      </div>
    </section>

    <!-- 工具条：排序 / 有货 / 替代品合并 / 结果内搜索 / 视图切换 -->
    <section class="pc-card pc-bar">
      <div class="pc-bar__left">
        <button
          v-for="s in SORTS"
          :key="s.key"
          type="button"
          class="pc-pill"
          :class="{ 'is-on': sortKey === s.key }"
          @click="onSort(s.key)"
        >
          {{ s.label }}
          <svg
            v-if="s.key === 'price' || s.key === 'views'"
            class="pc-pill__arrow"
            :class="{ 'is-asc': sortKey === s.key && sortOrder === 'asc' }"
            viewBox="0 0 24 24"
            aria-hidden="true"
          ><path d="M12 5v14M7 12l5 7 5-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </button>
        <label class="pc-stock" :class="{ 'is-on': stockOnly }">
          <input type="checkbox" :checked="stockOnly" @change="toggleStock">
          <span>仅显示有货</span>
        </label>
      </div>

      <div class="pc-bar__right">
        <span class="pc-bar__total">共 <b class="num">{{ total }}</b> 条</span>
        <button
          type="button"
          class="pc-pill"
          :class="{ 'is-on': merged }"
          :title="merged ? '按型号合并显示，点击展开全部替代品' : '点击合并同型号替代品'"
          @click="toggleMerge"
        >替代品：{{ merged ? '展开' : '合并' }}</button>
        <form class="pc-kw" @submit.prevent="applyKeyword">
          <input v-model="kwInput" type="text" placeholder="在结果中搜索">
          <button type="submit" aria-label="搜索">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.8" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
          </button>
        </form>
        <div class="pc-seg" role="group" aria-label="视图切换">
          <button type="button" :class="{ 'is-on': view === 'grid' }" aria-label="图片视图" @click="view = 'grid'">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.6" /></svg>
          </button>
          <button type="button" :class="{ 'is-on': view === 'table' }" aria-label="列表视图" @click="view = 'table'">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
        </div>
      </div>
    </section>

    <!-- 商品列表：图片网格或富信息横排行 -->
    <section ref="listRef" class="pc-list" :class="{ 'is-busy': loading }">
      <p v-if="!list.length && !loading" class="pc-empty">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
        {{ cidNum || keyword ? '没有符合条件的型号' : '该店铺暂未在售产品' }}
      </p>

      <template v-else>
        <div v-if="view === 'grid'" class="pt-grid pc-grid">
          <ProductTile v-for="g in list" :key="g.id" :goods="g" show-staff />
        </div>

        <div v-else class="sr-list">
          <StoreProductRow v-for="g in list" :key="g.id" :goods="g" />
        </div>

        <Pagination :page="pageNum" :last-page="lastPage" :size="size" :sizes="PAGE_SIZES" @change="go" @size-change="changeSize" />
      </template>
    </section>
  </div>
</template>

<script setup lang="ts">
// 店铺产品中心：独立路由 /store/:id/product，商品与筛选数据沿用 webStore 公开接口。
// 与商家目录页独立：这里只承载「按类目/规格挑型号」这一件事，店铺首页仍是 /about。
definePageMeta({ middleware: 'staff', storeSite: true })

const route = useRoute()
const router = useRouter()
const { id, info } = await useStoreDetail()

const shopName = computed(() => String(info.value?.name || '店铺'))
const PAGE_SIZES = [24, 48, 72]
const SORTS = [
  { key: 'comprehensive', label: '综合排序' },
  { key: 'price', label: '价格' },
  { key: 'views', label: '浏览量' },
  { key: 'is_hot', label: '热门' },
  { key: 'is_recommend', label: '推荐' },
  { key: 'is_new', label: '新品发布' }
]

// URL 状态一律从 query 读，便于前进/后退与分享链接复现同一筛选结果
// 兼容店铺首页侧栏的旧分类链接（cate_id），与新链接的 cid 等价
const cidNum = computed(() => Number(route.query.cid || route.query.cate_id || 0) || 0)
const pageNum = computed(() => Math.max(1, Number(route.query.page || 1) || 1))
const size = computed(() => {
  const n = Number(route.query.size || 0)
  return PAGE_SIZES.includes(n) ? n : PAGE_SIZES[0]
})
const sortKey = computed(() => {
  const s = String(route.query.sort || 'comprehensive')
  return SORTS.some((o) => o.key === s) ? s : 'comprehensive'
})
const sortOrder = computed(() => (route.query.order === 'asc' ? 'asc' : 'desc'))
const stockOnly = computed(() => Number(route.query.stock) === 1)
const merged = computed(() => Number(route.query.merge) === 1)
const keyword = computed(() => String(route.query.keyword || '').trim())
const picked = computed(() => String(route.query.attrs || '').split(',').filter(Boolean))

const view = ref<'grid' | 'table'>('grid')
const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const loading = ref(false)
const listRef = ref<HTMLElement | null>(null)
const kwInput = ref(keyword.value)

// 类目树来自 desc 接口（按本店在售商品统计），二级类目跟随一级展开
const { data: cateData } = await useAsyncData(
  () => `store-product-cate-${id.value}`,
  () => apiGet<any>('/api/webStore/desc', { id: id.value, limit: 1 }),
  { watch: [id] }
)
const cateTree = computed<any[]>(() => cateData.value?.info?.cate_list || [])
const activeTop = computed<any | null>(() => {
  const cur = cidNum.value
  if (!cur) return null
  const hit = cateTree.value.find((c: any) => Number(c.id) === cur)
  if (hit) return hit
  return cateTree.value.find((c: any) => (c.children || []).some((s: any) => Number(s.id) === cur)) || null
})
const subCates = computed<any[]>(() => activeTop.value?.children || [])

// 规格面板随店铺与类目变化重取；卡内搜索词只影响展示，不写进 URL
const { data: specData } = await useAsyncData(
  () => `store-product-spec-${id.value}-${cidNum.value}`,
  () => apiGet<any>('/api/webStore/specPanel', { id: id.value, cid: cidNum.value || undefined }),
  { watch: [id, cidNum] }
)
const specRows = computed<any[]>(() => specData.value?.list || [])
const specKw = reactive<Record<string, string>>({})
const CHUNK = 30
const limits = reactive<Record<string, number>>({})

// shownValues：按卡内关键词过滤后截取首屏，避免大规格项一次渲染上千行
function shownValues(row: any) {
  const k = String(specKw[row.title] || '').trim().toLowerCase()
  const src = k ? row.values.filter((v: any) => String(v.value).toLowerCase().includes(k)) : row.values
  return src.slice(0, limits[row.title] ?? CHUNK)
}

// onScroll：卡片内列表滚到底时再放一批，兼顾首屏速度与长列表可用性
function onScroll(e: Event, key: string) {
  const el = e.target as HTMLElement
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 40) {
    limits[key] = (limits[key] ?? CHUNK) + CHUNK
  }
}

watch(specKw, () => { Object.keys(limits).forEach((k) => delete limits[k]) }, { deep: true })

// vidIndex：val id → 规格项/值文本，用于把 URL 上的 id 回显成「已选」标签
const vidIndex = computed<Record<string, { title: string; value: string }>>(() => {
  const idx: Record<string, { title: string; value: string }> = {}
  for (const row of specRows.value) {
    for (const v of row.values) {
      for (const vid of v.vids || []) idx[String(vid)] = { title: row.title, value: v.value }
    }
  }
  return idx
})
const pickedSet = computed(() => new Set(picked.value))
const isPicked = (v: any) => (v.vids || []).some((vid: any) => pickedSet.value.has(String(vid)))

// pickedChips：等价 val id 去重到「规格项:值」粒度，一行一个可移除标签
const pickedChips = computed(() => {
  const seen = new Set<string>()
  const out: { key: string; title: string; value: string; vids: string[] }[] = []
  for (const vid of picked.value) {
    const meta = vidIndex.value[vid]
    if (!meta) continue
    const key = `${meta.title}\u0000${meta.value}`
    if (seen.has(key)) continue
    seen.add(key)
    const row = specRows.value.find((r) => r.title === meta.title)
    const v = row?.values.find((x) => x.value === meta.value)
    out.push({ key: `${meta.title}:${meta.value}`, title: meta.title, value: meta.value, vids: ((v?.vids || []) as any[]).map(String) })
  }
  return out
})

// removeChip：移除已选标签时把该值的所有等价 id 一起清掉，避免残留筛选
function removeChip(p: { vids: string[] }) {
  const next = picked.value.filter((vid) => !p.vids.includes(vid))
  setQuery({ attrs: next.length ? next.join(',') : undefined, page: 1 })
}

// toggleSpec：选中/取消规格值；同一规格项可多选，等价 id 一起写入
function toggleSpec(v: any) {
  const vids = (v.vids || []).map(String)
  const cur = new Set(picked.value)
  const on = vids.some((vid) => cur.has(vid))
  for (const vid of vids) (on ? cur.delete(vid) : cur.add(vid))
  setQuery({ attrs: cur.size ? [...cur].join(',') : undefined, page: 1 })
}

// sortParams：把 URL 排序键翻译成 ajaxPro 认识的接口参数
function sortParams() {
  const k = sortKey.value
  if (k === 'price' || k === 'views') return { sortname: k, sorttype: sortOrder.value }
  if (k === 'is_hot' || k === 'is_recommend' || k === 'is_new') return { sortname: k, sorttype: '' }
  return { sortname: 'id', sorttype: 'desc' }
}

// loadList：按当前 URL 条件拉一页商品；失败时清空列表，不保留上一屏的脏数据
async function loadList() {
  loading.value = true
  try {
    const d = await apiGet<any>('/api/webStore/ajaxPro', {
      id: id.value,
      cid: cidNum.value || undefined,
      page: pageNum.value,
      limit: size.value,
      stock: stockOnly.value ? 1 : undefined,
      attrs: picked.value.join(',') || undefined,
      keyword: keyword.value || undefined,
      merge: merged.value ? 1 : undefined,
      ...sortParams()
    })
    const p = d?.list
    list.value = p?.data || []
    total.value = Number(p?.total || 0)
    lastPage.value = Math.max(1, Number(p?.last_page || 1))
  } catch {
    list.value = []
    total.value = 0
    lastPage.value = 1
  } finally {
    loading.value = false
  }
}

// setQuery：合并查询串并跳转，值为 0/空/undefined 的参数不写入 URL
function setQuery(patch: Record<string, any>) {
  const q: Record<string, any> = { ...route.query, ...patch }
  for (const k of Object.keys(q)) {
    const v = q[k]
    if (v === undefined || v === null || v === '' || v === 0 || v === '0' || v === false) delete q[k]
  }
  router.push({ query: q })
}

// onSort：价格/浏览量可再点切升降序，其余为一次性筛选式排序
function onSort(key: string) {
  if (key === 'price' || key === 'views') {
    const asc = sortKey.value === key ? sortOrder.value !== 'asc' : key === 'price'
    setQuery({ sort: key, order: asc ? 'asc' : undefined, page: 1 })
    return
  }
  setQuery({ sort: key === 'comprehensive' ? undefined : key, order: undefined, page: 1 })
}

// toggleStock：仅显示有货开关，回到第 1 页重新计数
function toggleStock() { setQuery({ stock: stockOnly.value ? undefined : 1, page: 1 }) }
// toggleMerge：合并/展开替代品，合并后总页数会变，同样回到第 1 页
function toggleMerge() { setQuery({ merge: merged.value ? undefined : 1, page: 1 }) }
// applyKeyword：结果内搜索；清空后回车即撤销关键词
function applyKeyword() { setQuery({ keyword: kwInput.value.trim() || undefined, page: 1 }) }

watch(() => route.query.keyword, (v) => { kwInput.value = String(v || '') })

// go：翻页后滚回列表顶部，避免停在长列表底部看不到新结果
function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  setQuery({ page: p })
  if (import.meta.client && listRef.value) {
    window.scrollTo({ top: Math.max(0, listRef.value.getBoundingClientRect().top + window.scrollY - 80), behavior: 'smooth' })
  }
}
// changeSize：切换每页条数，重置到第 1 页
function changeSize(n: number) { setQuery({ size: n === PAGE_SIZES[0] ? undefined : n, page: 1 }) }

await loadList()
watch([() => route.query, id], loadList)

useHead({ title: `${shopName.value} - 产品中心 - 电子元器件之家` })
</script>

<style scoped>
.pc { display: flex; flex-direction: column; gap: 12px; width: 1200px; max-width: calc(100% - 28px); margin: 0 auto; padding: 16px 0 30px; }
.pc-card { border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft); }

/* 类目 */
.pc-cate { padding: 6px 18px 10px; }
.pc-cate__row { display: flex; align-items: center; gap: 4px 14px; flex-wrap: wrap; padding: 8px 0; font-size: 14px; }
.pc-cate__row--sub { border-top: 1px dashed var(--c-line-2); }
.pc-cate__label { color: var(--c-label); }
.pc-cate__item { display: inline-flex; align-items: baseline; gap: 3px; color: var(--c-ink-2); text-decoration: none; }
.pc-cate__item em, .pc-cate__sub em { color: var(--c-label); font-size: 12.5px; font-style: normal; }
.pc-cate__item:hover, .pc-cate__item.is-on { color: var(--c-accent); }
.pc-cate__item.is-on { font-weight: 700; }
.pc-cate__sub { display: inline-flex; align-items: baseline; gap: 3px; padding: 3px 12px; border: 1px solid transparent; border-radius: var(--r-pill); background: var(--c-bg); color: var(--c-muted); font-size: 13.5px; text-decoration: none; }
.pc-cate__sub:hover { border-color: var(--c-accent); color: var(--c-accent); }
.pc-cate__sub.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; }
.pc-cate__none { color: var(--c-label); }

/* 筛选卡片 */
.pc-filters { padding: 14px 16px; }
.pc-filters__hd { display: flex; align-items: center; margin-bottom: 10px; }
.pc-filters__hd h2 { margin: 0; color: var(--c-ink); font-size: 14.5px; font-weight: 700; }
.pc-filters__hd button { margin-left: auto; border: 0; background: transparent; color: var(--c-accent); font-family: inherit; font-size: 13px; cursor: pointer; }
.pc-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
.pc-chips span { display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border: 1px solid var(--c-accent); border-radius: var(--r-pill); background: var(--c-accent-soft); color: var(--c-accent); font-size: 12.5px; }
.pc-chips em { font-size: 14px; font-style: normal; cursor: pointer; }
.pc-filters__row { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 4px; }
.pc-filters__row::-webkit-scrollbar { height: 5px; }
.pc-filters__row::-webkit-scrollbar-thumb { border-radius: 3px; background: var(--c-line); }
.pc-group { display: flex; flex: 1 1 200px; flex-direction: column; min-width: 200px; max-width: 300px; padding: 10px 12px; border: 1px solid var(--c-line-2); border-radius: var(--r-md); background: var(--c-bg); }
.pc-group__hd { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
.pc-group__hd b { overflow: hidden; color: var(--c-ink); font-size: 14px; white-space: nowrap; text-overflow: ellipsis; }
.pc-group__hd span { flex: 0 0 auto; color: var(--c-label); font-size: 12.5px; }
.pc-group__search { position: relative; margin-bottom: 8px; }
.pc-group__search input { width: 100%; height: 32px; padding: 0 30px 0 10px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: #fff; color: var(--c-ink-2); font-family: inherit; font-size: 13.5px; outline: 0; }
.pc-group__search input:focus { border-color: var(--c-accent); }
.pc-group__search svg { position: absolute; right: 9px; top: 50%; width: 14px; height: 14px; transform: translateY(-50%); color: var(--c-label); pointer-events: none; }
.pc-group__list { flex: 1 1 auto; max-height: 210px; overflow-y: auto; }
.pc-group__list::-webkit-scrollbar { width: 4px; }
.pc-group__list::-webkit-scrollbar-thumb { border-radius: 2px; background: var(--c-line); }
.pc-group__empty { margin: 0; padding: 8px 2px; color: var(--c-label); font-size: 13px; }
.pc-opt { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: var(--r-sm); color: var(--c-muted); font-size: 13.5px; text-decoration: none; cursor: pointer; }
.pc-opt:hover { background: var(--c-card); color: var(--c-accent); }
.pc-opt.is-on { background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; }
.pc-opt i { position: relative; flex: 0 0 auto; width: 14px; height: 14px; border: 1px solid var(--c-line); border-radius: var(--r-xs); background: #fff; }
.pc-opt.is-on i { border-color: var(--c-accent); background: var(--c-accent); }
.pc-opt.is-on i::after { position: absolute; left: 4px; top: 1px; width: 3px; height: 7px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg); content: ''; }
.pc-opt span { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }

/* 工具条 */
.pc-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 16px; }
.pc-bar__left, .pc-bar__right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.pc-bar__right { margin-left: auto; }
.pc-pill { display: inline-flex; align-items: center; gap: 4px; height: 30px; padding: 0 14px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: 13.5px; cursor: pointer; }
.pc-pill:hover { border-color: var(--c-accent); color: var(--c-accent); }
.pc-pill.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; }
.pc-pill__arrow { width: 12px; height: 12px; }
.pc-pill__arrow.is-asc { transform: rotate(180deg); }
.pc-stock { display: inline-flex; align-items: center; gap: 6px; color: var(--c-muted); font-size: 13.5px; cursor: pointer; user-select: none; }
.pc-stock input { accent-color: var(--c-accent); }
.pc-stock.is-on { color: var(--c-accent); }
.pc-bar__total { color: var(--c-label); font-size: 13.5px; }
.pc-bar__total b { color: var(--c-price); font-size: 15px; }
.pc-kw { display: inline-flex; align-items: center; height: 30px; padding: 0 4px 0 12px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: #fff; }
.pc-kw:focus-within { border-color: var(--c-accent); box-shadow: 0 0 0 3px var(--c-accent-soft); }
.pc-kw input { width: 140px; border: 0; background: transparent; color: var(--c-ink-2); font-family: inherit; font-size: 13px; outline: 0; }
.pc-kw input:focus, .pc-kw input:focus-visible { outline: none; box-shadow: none; }
.pc-kw button { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border: 0; border-radius: 50%; background: transparent; color: var(--c-muted); cursor: pointer; }
.pc-kw button svg { width: 15px; height: 15px; }
.pc-seg { display: inline-flex; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-sm); }
.pc-seg button { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 28px; border: 0; background: var(--c-card); color: var(--c-label); cursor: pointer; }
.pc-seg button + button { border-left: 1px solid var(--c-line); }
.pc-seg button svg { width: 15px; height: 15px; fill: currentColor; }
.pc-seg button.is-on { background: var(--c-accent-soft); color: var(--c-accent); }

/* 列表 */
.pc-list { min-height: 200px; transition: opacity 0.2s ease; }
.pc-list.is-busy { opacity: 0.55; }
.pc-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
.pc-empty { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 0; padding: 70px 0; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); color: var(--c-label); font-size: 14px; }
.pc-empty svg { width: 18px; height: 18px; }
.sr-list { display: flex; flex-direction: column; gap: 8px; }

@media (max-width: 1200px) {
  .pc-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .pc-bar__right { width: 100%; margin-left: 0; }
  .pc-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
  .pc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
}
</style>
