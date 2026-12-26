<template>
  <div class="cd">
    <!-- 店铺信息条：Logo + 店名 + 关注店铺/进入官网，复刻参考图的头部 -->
    <section class="cd-head">
      <NuxtLink class="cd-head__logo" :to="`/store/${id}/about`" :title="shopName">
        <img v-if="logo && !logoFail" :src="logo" :alt="shopName" @error="logoFail = true">
        <span v-else class="cd-head__ph">{{ (shopName || '?').slice(0, 1) }}</span>
      </NuxtLink>
      <div class="cd-head__main">
        <div class="cd-head__top">
          <h1 class="cd-head__name" :title="shopName">{{ shopName }}</h1>
          <div class="cd-head__acts">
            <button class="cd-head__link" :class="{ 'is-on': isFollow }" type="button" @click="onFollow">
              {{ isFollow ? '已关注' : '关注店铺' }}
            </button>
            <NuxtLink class="cd-head__link" :to="`/store/${id}/about`">商家店铺</NuxtLink>
            <a v-if="webUrl" class="cd-head__link" href="javascript:;" @click.prevent="openWeb">进入品牌官网 &gt;</a>
          </div>
        </div>
      </div>
    </section>
    <!-- 类目行：一级类目来自 desc 接口，二级类目跟随选中项展开 -->
    <section class="cd-card cd-cate">
      <div class="cd-cate__row">
        <span class="cd-cate__label">类目：</span>
        <a href="javascript:;" class="cd-cate__item" :class="{ 'is-on': !cidNum }" @click="setQuery({ cid: 0, page: 1 })">全部</a>
        <a
          v-for="c in cateTree"
          :key="c.id"
          href="javascript:;"
          class="cd-cate__item"
          :class="{ 'is-on': cidNum === Number(c.id) }"
          :title="`${c.name}（${c.count || 0}）`"
          @click="setQuery({ cid: c.id, page: 1 })"
        >{{ c.name }}<em>({{ c.count || 0 }})</em></a>
        <span v-if="!cateTree.length" class="cd-cate__none">该店铺暂未分类</span>
      </div>
      <div v-if="subCates.length" class="cd-cate__row cd-cate__row--sub">
        <a
          v-for="s in shownSubCates"
          :key="s.id"
          href="javascript:;"
          class="cd-cate__sub"
          :class="{ 'is-on': cidNum === Number(s.id) }"
          :title="`${s.name}（${s.count || 0}）`"
          @click="setQuery({ cid: s.id, page: 1 })"
        >{{ s.name }}<em>({{ s.count || 0 }})</em></a>
        <button v-if="subCates.length > 12" class="cd-cate__toggle" type="button" @click="subOpen = !subOpen">
          {{ subOpen ? '收起 ^' : `全部 ${subCates.length} 个 v` }}
        </button>
      </div>
    </section>

    <!-- 排序条：排序方式 / 仅显示有货 / 结果条数 -->
    <section class="cd-card cd-bar">
      <div class="cd-bar__left">
        <button
          v-for="s in SORTS"
          :key="s.key"
          type="button"
          class="cd-pill"
          :class="{ 'is-on': sortKey === s.key }"
          @click="onSort(s.key)"
        >{{ s.label }}</button>
        <label class="cd-stock" :class="{ 'is-on': stockOnly }">
          <input type="checkbox" :checked="stockOnly" @change="toggleStock">
          <span>仅显示有货</span>
        </label>
      </div>
      <div class="cd-bar__right">
        <span class="cd-bar__total">共 <b class="num">{{ total }}</b> 条</span>
      </div>
    </section>

    <!-- 商品网格：复用 ProductTile 与 Pagination，翻页滚回列表顶部 -->
    <section ref="listRef" class="cd-list" :class="{ 'is-busy': loading }">
      <p v-if="!list.length && !loading" class="cd-empty">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.6" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
        {{ cidNum ? '没有符合条件的型号' : '该店铺暂未在售产品' }}
      </p>
      <template v-else>
        <div class="pt-grid cd-grid">
          <ProductTile v-for="g in list" :key="g.id" :goods="g" show-staff />
        </div>
        <Pagination :page="pageNum" :last-page="lastPage" :size="size" :sizes="PAGE_SIZES" @change="go" @size-change="changeSize" />
      </template>
    </section>
  </div>
</template>

<script setup lang="ts">
// 商家目录页：管理员专用的店铺商品目录，头部带关注/官网入口，主体为类目筛选 + 商品网格。
// 仅管理员/运维可见，沿用 staff 中间件；数据全部走 webStore 公开接口，与产品中心同源。
definePageMeta({ middleware: 'staff' })

// route/router：读写 URL 上的筛选条件，保证前进后退与分享链接能复现同一结果
const route = useRoute()
const router = useRouter()
// useStoreDetail：店铺基础信息与关注态，按 key 去重，不会重复发 detail 请求
const { id, info, isFollow, refreshStoreDetail } = await useStoreDetail()
// useAuth：取登录态，关注按钮未登录时跳登录页
const { loggedIn } = useAuth()

// shopName：页面标题与 Logo 占位用的店铺名，取不到时兜底成「店铺」
const shopName = computed(() => String(info.value?.name || '店铺'))
// logo：店铺 Logo 地址，空串时模板显示首字占位
const logo = computed(() => String(info.value?.shop_logo || '').trim())
// logoFail：Logo 加载失败标记，失败后不再反复请求同一张坏图
const logoFail = ref(false)
// webUrl：官网可能是裸域名，补协议后再用；非 http(s)/合法域名一律视为无效，防止 javascript: 注入
const webUrl = computed(() => {
  // 去掉首尾空格，库里可能带空白
  const w = String(info.value?.web || '').trim()
  // 空值直接返回空串，模板据此不渲染入口
  if (!w) return ''
  // 已是 http(s) 直接放行
  if (/^https?:\/\//i.test(w)) return w
  // 裸域名补 https，只认点分域名格式
  if (/^[\w-]+(\.[\w-]+)+/.test(w)) return `https://${w}`
  // 其它脏值一律丢弃
  return ''
})

// openWeb：点「进入品牌官网」先二次确认再新窗口打开，避免误点丢失当前会话
function openWeb() {
  // 取出校验后的官网地址
  const w = webUrl.value
  // 没地址或不在浏览器端（SSR 没有 window）就退出
  if (!w || !import.meta.client) return
  // 外链风险提示，确认后才打开
  if (window.confirm(`温馨提示\n即将跳转到第三方网站，请注意您的账号和财产安全。\n${w}`)) {
    // noopener 防止新页面通过 window.opener 反向操作本页
    window.open(w, '_blank', 'noopener')
  }
}

// onFollow：点「关注店铺」切换关注状态；未登录先跳登录页再回到本页
async function onFollow() {
  // 未登录先去登录页，带上当前完整路径便于回来
  if (!loggedIn.value) {
    // 把当前路径编码进 redirect 参数
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    // 登录后再点即可，这里直接退出
    return
  }
  // 关注/取消关注接口可能报错，统一捕获
  try {
    // type=1 关注、type=2 取消，按当前 isFollow 反着传
    await apiPost('/api/webStore/follow', { seller_id: id.value, type: isFollow.value ? 2 : 1 })
    // 重新拉 detail，让按钮文案与关注数同步
    await refreshStoreDetail()
  } catch (e) { /* useApi 已提示错误，这里不重复弹窗 */ }
}

// PAGE_SIZES：每页条数可选项，与产品中心保持一致
const PAGE_SIZES = [24, 48, 72]
// SORTS：排序按钮列表，综合排序走 id 倒序，其余按对应字段
const SORTS = [
  // 综合排序：默认按最新商品 id 倒序
  { key: 'comprehensive', label: '综合排序' },
  // 价格：可再点切升降序
  { key: 'price', label: '价格' },
  // 浏览量：可再点切升降序
  { key: 'views', label: '浏览量' },
  // 热门：按 is_hot 标记过滤排序
  { key: 'is_hot', label: '热门' },
  // 推荐：按 is_recommend 标记过滤排序
  { key: 'is_recommend', label: '推荐' },
  // 新品：按 is_new 标记过滤排序
  { key: 'is_new', label: '新品发布' }
]

// cidNum：当前类目 id，兼容店铺首页旧链接的 cate_id 参数
const cidNum = computed(() => Number(route.query.cid || route.query.cate_id || 0) || 0)
// pageNum：当前页码，非法值回落到第 1 页
const pageNum = computed(() => Math.max(1, Number(route.query.page || 1) || 1))
// size：每页条数，只允许预设三档
const size = computed(() => {
  // 从 URL 读数字，空串会变成 0
  const n = Number(route.query.size || 0)
  // 合法就用，非法用第一档
  return PAGE_SIZES.includes(n) ? n : PAGE_SIZES[0]
})
// sortKey：当前排序键，非法值回落到综合排序
const sortKey = computed(() => {
  // 读 URL 的 sort，缺省为综合排序
  const s = String(route.query.sort || 'comprehensive')
  // 只接受 SORTS 里声明过的键
  return SORTS.some((o) => o.key === s) ? s : 'comprehensive'
})
// sortOrder：价格/浏览量的升降序，只有 asc/desc 两种
const sortOrder = computed(() => (route.query.order === 'asc' ? 'asc' : 'desc'))
// stockOnly：是否只看有货，URL 上 stock=1 开启
const stockOnly = computed(() => Number(route.query.stock) === 1)

// view/list 等状态：列表数据与加载标记
const list = ref<any[]>([]) // 当前页商品数组
const total = ref(0) // 符合条件的商品总数
const lastPage = ref(1) // 总页数，至少 1
const loading = ref(false) // 加载中标记，给列表加半透明遮罩
const listRef = ref<HTMLElement | null>(null) // 列表 DOM，翻页后滚回顶部
const subOpen = ref(false) // 二级类目是否展开全部，超过 12 个时可切换

// 类目树来自 desc 接口（按本店在售商品统计），二级类目跟随一级展开
const { data: cateData } = await useAsyncData(
  // 缓存 key 带店铺 id，切店时重新取
  () => `store-catalog-cate-${id.value}`,
  // 只取 1 条商品，这里只要 cate_list
  () => apiGet<any>('/api/webStore/desc', { id: id.value, limit: 1 }),
  // 店铺 id 变化时重取
  { watch: [id] }
)
// cateTree：一级类目数组
const cateTree = computed<any[]>(() => cateData.value?.info?.cate_list || [])
// activeTop：当前类目所属的一级类目，用来展开它的二级子项
const activeTop = computed<any | null>(() => {
  // 当前类目 id，0 表示全部
  const cur = cidNum.value
  // 全部时不展开二级
  if (!cur) return null
  // 先判断当前 id 是不是一级类目
  const hit = cateTree.value.find((c: any) => Number(c.id) === cur)
  // 是一级类目就直接返回
  if (hit) return hit
  // 否则找它挂在哪个一级类目下
  return cateTree.value.find((c: any) => (c.children || []).some((s: any) => Number(s.id) === cur)) || null
})
// subCates：当前一级类目下的二级类目列表
const subCates = computed<any[]>(() => activeTop.value?.children || [])
// shownSubCates：未展开时只显示前 12 个，避免一屏塞满
const shownSubCates = computed<any[]>(() => (subOpen.value ? subCates.value : subCates.value.slice(0, 12)))

// sortParams：把页面排序键翻译成 ajaxPro 接口认识的参数
function sortParams() {
  // 取当前排序键
  const k = sortKey.value
  // 价格/浏览量需要带升降序
  if (k === 'price' || k === 'views') return { sortname: k, sorttype: sortOrder.value }
  // 热门/推荐/新品是布尔标记，只传 sortname
  if (k === 'is_hot' || k === 'is_recommend' || k === 'is_new') return { sortname: k, sorttype: '' }
  // 综合排序按 id 倒序，最新在前
  return { sortname: 'id', sorttype: 'desc' }
}

// loadList：按当前 URL 条件拉一页商品；失败时清空，不保留上一屏脏数据
async function loadList() {
  // 标记加载中
  loading.value = true
  // 用 try 包住，保证失败也能收尾
  try {
    // 调公开接口取商品列表
    const d = await apiGet<any>('/api/webStore/ajaxPro', {
      // 店铺 id
      id: id.value,
      // 类目 id，0 时不传
      cid: cidNum.value || undefined,
      // 页码
      page: pageNum.value,
      // 每页条数
      limit: size.value,
      // 只看有货时传 1
      stock: stockOnly.value ? 1 : undefined,
      // 展开排序参数
      ...sortParams()
    })
    // 接口返回的分页对象
    const p = d?.list
    // 商品数组，取不到给空数组
    list.value = p?.data || []
    // 总数转数字
    total.value = Number(p?.total || 0)
    // 总页数至少 1
    lastPage.value = Math.max(1, Number(p?.last_page || 1))
  } catch {
    // 请求失败清空列表
    list.value = []
    // 总数归零
    total.value = 0
    // 总页数回到 1
    lastPage.value = 1
  } finally {
    // 无论成功失败都结束加载态
    loading.value = false
  }
}

// setQuery：合并查询串并跳转，值为 0/空/undefined 的参数不写进 URL
function setQuery(patch: Record<string, any>) {
  // 把新参数合并进现有 query
  const q: Record<string, any> = { ...route.query, ...patch }
  // 遍历所有键，清掉无效值
  for (const k of Object.keys(q)) {
    // 取当前值
    const v = q[k]
    // 空值删掉，避免 URL 上残留 ?cid=0&page=1
    if (v === undefined || v === null || v === '' || v === 0 || v === '0' || v === false) delete q[k]
  }
  // 保留当前路径，只替换 query
  router.push({ query: q })
}

// onSort：点排序按钮；价格/浏览量可再点切升降序，其余一次性排序
function onSort(key: string) {
  // 只有价格和浏览量需要升降序切换
  if (key === 'price' || key === 'views') {
    // 同键再点就反转，首次点价格默认升序、浏览量默认降序
    const asc = sortKey.value === key ? sortOrder.value !== 'asc' : key === 'price'
    // 写入排序键与方向并回到第 1 页
    setQuery({ sort: key, order: asc ? 'asc' : undefined, page: 1 })
    // 提前返回，不走下面的单次排序分支
    return
  }
  // 综合排序不写 sort，让它回落到默认
  setQuery({ sort: key === 'comprehensive' ? undefined : key, order: undefined, page: 1 })
}

// toggleStock：仅显示有货开关，回到第 1 页重新计数
function toggleStock() { setQuery({ stock: stockOnly.value ? undefined : 1, page: 1 }) }

// go：翻页后滚回列表顶部，避免停在长列表底部看不到新结果
function go(p: number) {
  // 页码越界直接退出
  if (p < 1 || p > lastPage.value) return
  // 写入新页码
  setQuery({ page: p })
  // 只在浏览器端滚动
  if (import.meta.client && listRef.value) {
    // 视口位置 + 当前滚动量算页面绝对 Y，留 80px 给顶部条
    window.scrollTo({ top: Math.max(0, listRef.value.getBoundingClientRect().top + window.scrollY - 80), behavior: 'smooth' })
  }
}

// changeSize：切换每页条数，重置到第 1 页
function changeSize(n: number) { setQuery({ size: n === PAGE_SIZES[0] ? undefined : n, page: 1 }) }

// 首屏直接拉商品，保证 SSR 出内容
await loadList()
// URL 条件或店铺变化时重新拉列表
watch([() => route.query, id], loadList)

// 设置页面标题
useHead({ title: `${shopName.value} - 商家目录 - 电子元器件之家` })
</script>

<style scoped>
.cd { display: flex; flex-direction: column; gap: 12px; padding-bottom: 30px; }
.cd-card { border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft); }

/* 店铺信息条：Logo + 店名 + 关注/官网 */
.cd-head { display: flex; align-items: center; gap: 20px; padding: 18px 22px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft); }
.cd-head__logo { display: flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 168px; height: 100px; padding-right: 20px; border-right: 1px solid var(--c-line-2); text-decoration: none; }
.cd-head__logo img { max-width: 148px; max-height: 88px; object-fit: contain; display: block; }
.cd-head__ph { display: inline-flex; align-items: center; justify-content: center; width: 88px; height: 88px; border-radius: var(--r-md); background: var(--c-bg); color: var(--c-label); font-size: 34px; font-weight: 700; }
.cd-head__main { flex: 1 1 auto; min-width: 0; }
.cd-head__top { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; }
.cd-head__name { overflow: hidden; max-width: 560px; margin: 0; color: var(--c-ink); font-size: 20px; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
.cd-head__acts { display: flex; align-items: center; gap: 18px; margin-left: auto; }
.cd-head__link { padding: 0; border: 0; background: none; color: var(--c-accent); font-family: inherit; font-size: 13.5px; white-space: nowrap; text-decoration: none; cursor: pointer; }
.cd-head__link:hover { color: var(--c-accent-dark); text-decoration: underline; }
.cd-head__link.is-on { color: var(--c-muted); }

/* 双入口切换 */
.cd-tabs { display: flex; gap: 10px; }
.cd-tabs__tab { display: inline-flex; align-items: center; height: 32px; padding: 0 20px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); color: var(--c-accent); font-size: 13.5px; text-decoration: none; }
.cd-tabs__tab.is-on { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 600; }
a.cd-tabs__tab:hover { border-color: var(--c-accent); background: var(--c-accent-soft); }

/* 类目 */
.cd-cate { padding: 6px 18px 10px; }
.cd-cate__row { display: flex; align-items: center; gap: 4px 14px; flex-wrap: wrap; padding: 8px 0; font-size: 14px; }
.cd-cate__row--sub { border-top: 1px dashed var(--c-line-2); }
.cd-cate__label { color: var(--c-label); }
.cd-cate__item { display: inline-flex; align-items: baseline; gap: 3px; color: var(--c-ink-2); text-decoration: none; }
.cd-cate__item em, .cd-cate__sub em { color: var(--c-label); font-size: 12.5px; font-style: normal; }
.cd-cate__item:hover, .cd-cate__item.is-on { color: var(--c-accent); }
.cd-cate__item.is-on { font-weight: 700; }
.cd-cate__sub { display: inline-flex; align-items: baseline; gap: 3px; padding: 3px 12px; border: 1px solid transparent; border-radius: var(--r-pill); background: var(--c-bg); color: var(--c-muted); font-size: 13.5px; text-decoration: none; }
.cd-cate__sub:hover { border-color: var(--c-accent); color: var(--c-accent); }
.cd-cate__sub.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; }
.cd-cate__none { color: var(--c-label); }
.cd-cate__toggle { margin-left: auto; padding: 0; border: 0; background: none; color: var(--c-accent); font-family: inherit; font-size: 13px; cursor: pointer; }

/* 排序条 */
.cd-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 16px; }
.cd-bar__left, .cd-bar__right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.cd-bar__right { margin-left: auto; }
.cd-pill { display: inline-flex; align-items: center; height: 30px; padding: 0 14px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: 13.5px; cursor: pointer; }
.cd-pill:hover { border-color: var(--c-accent); color: var(--c-accent); }
.cd-pill.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent); font-weight: 600; }
.cd-stock { display: inline-flex; align-items: center; gap: 6px; color: var(--c-muted); font-size: 13.5px; cursor: pointer; user-select: none; }
.cd-stock input { accent-color: var(--c-accent); }
.cd-stock.is-on { color: var(--c-accent); }
.cd-bar__total { color: var(--c-label); font-size: 13.5px; }
.cd-bar__total b { color: var(--c-price); font-size: 15px; }

/* 商品网格 */
.cd-list { min-height: 200px; transition: opacity 0.2s ease; }
.cd-list.is-busy { opacity: 0.55; }
.cd-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
.cd-empty { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 0; padding: 70px 0; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); color: var(--c-label); font-size: 14px; }
.cd-empty svg { width: 18px; height: 18px; }
/* 三个入口原地再往上挪：transform 不占布局，其它元素不受影响 */
.cd-head__acts .cd-head__link { transform: translateY(-36px); }


@media (max-width: 900px) {
  .cd-bar__right { width: 100%; margin-left: 0; }
}
</style>
