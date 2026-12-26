<template>
  <div class="container box-height goods_cate">
    <div class="goods-cate-menu" style="margin-top:10px;position: relative">
      <NuxtLink to="/">首页</NuxtLink>
      > 搜索关键字> <b class="red">{{ keyword }}</b>
    </div>

    <!-- 相关商户（同一个搜索框，按商户名/副标题/简码匹配）：版式对齐分类页子类目面板 -->
    <div v-if="sellers.length" class="sr-sellers ct-subpanel">
      <div class="ct-subpanel__hd">
        <span class="ct-subpanel__label">相关商户</span>
        <span class="ct-subpanel__hint">共 <b class="num">{{ sellerTotal }}</b> 家</span>
      </div>
      <div class="ct-subpanel__grid">
        <!-- 进入店铺：直连管理员专用的商家目录页 /store/:id/catalog（/store/:id 根路径会 301 到 about） -->
        <NuxtLink
          v-for="s in sellers"
          :key="s.id"
          class="ct-subpanel__item"
          :title="s.code ? `${s.name}（${s.code}）` : s.name"
          :to="`/store/${s.id}/catalog`"
        >
          <span class="nm">{{ s.name }}</span>
          <span v-if="s.code" class="num sku">{{ s.code }}</span>
        </NuxtLink>
      </div>
    </div>

    <template v-if="total > 0">
      <div class="goods_cate_detail" style="margin-top: 10px">
        <div v-if="fname?.name" class="shopbox">
          <div class="name">{{ fname.name }}</div>
          <div class="txt">共<p>{{ total }}</p>件商品</div>
        </div>

        <div class="catelist">
          <ul class="oneul act">
            <span class="lm">类目：</span>
            <li v-for="l in topCateList" :key="l.id" :class="{ active: l.is_current || l.is_parent }">
              <NuxtLink :to="{ path: '/search', query: cateQuery(l.id) }">
                {{ cateName(l.name) }}
                <i v-if="l.children && l.children.length" style="display: none" class="layui-icon">&#xe61a;</i>
              </NuxtLink>
            </li>
            <template v-if="moreCates.length">
              <div class="lmpos">
                <span class="all"><NuxtLink :to="{ path: '/search', query: cateQuery() }">全部</NuxtLink></span>
                <span class="zk" :class="{ cls: !showMoreCates }" @click="showMoreCates = !showMoreCates">
                  {{ showMoreCates ? '收起' : '展开' }}
                  <i class="layui-icon" :class="showMoreCates ? 'layui-icon-up' : 'layui-icon-down'"></i>
                </span>
              </div>
              <div v-show="showMoreCates" class="xfl">
                <li v-for="l in moreCates" :key="l.id" :class="{ active: l.is_current || l.is_parent }">
                  <NuxtLink :to="{ path: '/search', query: cateQuery(l.id) }">
                    {{ cateName(l.name) }}
                    <i v-if="l.children && l.children.length" style="display: none" class="layui-icon">&#xe61a;</i>
                  </NuxtLink>
                </li>
              </div>
            </template>
          </ul>
        </div>

        <!-- ===== 排序 / 筛选标签 / 库存 / 视图 / 结果内搜索 ===== -->
        <div class="ct-toolbar">
          <div class="ct-toolbar__sort">
            <button
              v-for="s in sortOptions"
              :key="s.name"
              type="button"
              class="ct-pill"
              :class="{ 'is-on': sortname === s.name }"
              @click="setSort(s.name)"
            >
              {{ s.label }}
              <svg
                class="ct-pill__arrow"
                :class="{ 'is-asc': sortname === s.name && sorttype === 'asc' }"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path d="M12 5v14M7 12l5 7 5-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <button
              type="button"
              class="ct-pill"
              :class="{ 'is-on': sortname === 'price' }"
              @click="togglePrice"
            >
              价格
              <svg
                class="ct-pill__arrow"
                :class="{ 'is-asc': sortname === 'price' && sorttype === 'asc' }"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <path d="M12 5v14M7 12l5 7 5-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>
            <!-- 替代品：按盖楼码 glm 合并，每组只留第一条（空 glm 不参与）；按钮文字＝点击后要做的动作 -->
            <button
              type="button"
              class="ct-pill"
              :class="{ 'is-on': mergeAlts }"
              :title="mergeAlts ? '当前按盖楼码合并，点击展开全部替代品' : '点击合并同盖楼码的替代品，只显示第一件'"
              @click="toggleMergeAlts"
            >{{ mergeAlts ? '替代品合并' : '替代品展开' }}</button>
            <span class="ct-head__count">共 <b class="num">{{ total }}</b> 条</span>
          </div>

          <div class="ct-toolbar__tools">
            <button
              v-for="t in tagFilters"
              :key="t.name"
              type="button"
              class="ct-tag"
              :class="{ 'is-on': sortname === t.name }"
              @click="toggleTag(t.name)"
            >{{ t.label }}</button>

            <label class="ct-switch" :class="{ 'is-on': stockOnly === 1 }">
              <input type="checkbox" :checked="stockOnly === 1" @change="toggleStock">
              <span class="ct-switch__track"><span class="ct-switch__thumb" /></span>
              <span class="ct-switch__label">仅显示有货</span>
            </label>

            <div class="ct-seg" role="group" aria-label="视图切换">
              <button type="button" class="ct-seg__btn" :class="{ 'is-on': viewMode === 'grid' }" aria-label="图片视图" @click="viewMode = 'grid'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.6" /><rect x="3.5" y="13.5" width="7" height="7" rx="1.6" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.6" /></svg>
              </button>
              <button type="button" class="ct-seg__btn" :class="{ 'is-on': viewMode === 'table' }" aria-label="列表视图" @click="viewMode = 'table'">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
              </button>
            </div>

            <div class="ct-search">
              <svg class="ct-search__ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
              <input v-model="resKeyword" type="text" placeholder="搜索" autocomplete="off" @keyup.enter="applyInner">
              <button v-if="resKeyword" type="button" class="ct-search__clear" aria-label="清空" @click="clearInner">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
              </button>
            </div>
          </div>
        </div>

        <!-- 列表视图（对齐立创，与分类页 /cate/[id] 同一套结构） -->
        <div v-if="viewMode === 'table'" class="ct-list">
          <div class="ct-list__head">
            <span class="ct-list__hc ct-list__hc--info">商品信息</span>
            <span class="ct-list__hc">参数</span>
            <span class="ct-list__hc">优惠券</span>
            <span class="ct-list__hc">价格梯度</span>
            <span class="ct-list__hc">库存</span>
            <span class="ct-list__hc">购买数量</span>
            <span class="ct-list__hc ct-list__hc--acts">操作</span>
          </div>
          <article v-for="g in shownList" :key="g.id" class="ct-row">
            <NuxtLink class="ct-row__media" :to="`/goods/${g.id}`">
              <img :src="firstImage(g.slider_image)" :alt="g.name" loading="lazy">
            </NuxtLink>
            <CardStaffActions :goods="g" />

            <!-- ① 商品信息：料号（标题）→ 商品名（关键词高亮）→ 品牌 → 简码/包装 → 类目 -->
            <div class="ct-row__info">
              <NuxtLink class="ct-row__title" :to="`/goods/${g.id}`" :title="g.sku" v-html="g.sku || '—'" />
              <p class="ct-row__name" :title="g.name" v-html="g.name || '—'" />
              <p v-if="brandRowOf(g)" class="ct-row__brand" :title="brandRowOf(g)">
                <span class="ct-row__brandk">品牌：</span>{{ brandRowOf(g) }}
              </p>
              <p class="ct-row__meta">
                <span v-if="g.seller_code" class="ct-row__code" :title="g.seller_code">商品编码 {{ g.seller_code }}</span>
                <span v-if="packOf(g)" class="ct-row__pack">{{ packOf(g) }}</span>
              </p>
              <p v-if="catePathOf(g)" class="ct-row__cate" :title="catePathOf(g)">类目 {{ catePathOf(g) }}</p>
            </div>

            <!-- ② 参数：paramRows 过滤品牌/空值并把单字符低信息量参数沉底后取 5 行；末尾补商品描述 -->
            <ul class="ct-params">
              <li v-for="(a, i) in paramRows(g)" :key="i" class="ct-params__row" :title="`${a.name}：${a.value}`">
                <em>{{ a.name }}</em>{{ a.value }}
              </li>
              <li v-if="g.sub_name" class="ct-params__row" :title="g.sub_name">
                <em>描述</em>{{ g.sub_name }}
              </li>
              <li v-if="!paramRows(g).length && !g.sub_name" class="ct-params__na">—</li>
            </ul>

            <!-- ③-1 领券：参数与价格梯度之间的中间列，拉取可领券一键领取 -->
            <div class="ct-row__coupon">
              <template v-if="firstCoupon">
                <span class="ct-cpn__amt">
                  <b v-if="Number(firstCoupon.type) === 2">{{ Number(firstCoupon.discount) * 10 }}折</b>
                  <b v-else>¥{{ firstCoupon.amount }}</b>
                  <i v-if="Number(firstCoupon.is_threshold) === 1">满{{ firstCoupon.threshold_amount }}</i>
                </span>
                <button
                  type="button"
                  class="ct-cpn__btn"
                  :disabled="couponBusy || Number(firstCoupon.received) === 1"
                  @click="claimCoupon(firstCoupon)"
                >{{ Number(firstCoupon.received) === 1 ? '已领' : '领券' }}</button>
              </template>
              <span v-else class="ct-params__na">—</span>
            </div>

            <!-- ③ 价格梯度 + 清仓角标：当前数量命中的档位标红（is-hit 跟步进器数量联动），
                 档位号用 tierNum 归一，统一显示成「100+」而不是接口原串「100+」重复拼接 -->
            <div class="ct-row__ladder">
              <p class="ct-col-label">阶梯价</p>
              <div v-for="(t, i) in (g.listprice || []).slice(0, 6)" :key="i" class="ct-lad" :class="{ 'is-hit': isHitTier(g, i) }">
                <span class="ct-lad__q">{{ tierNum(t) }}+</span>
                <b class="ct-lad__p num">¥{{ t.price }}</b>
              </div>
              <p v-if="!(g.listprice || []).length" class="ct-params__na">面议</p>
              <p v-if="g.clearance" class="ct-row__clr">
                清仓 {{ g.clearance.discount_text }}
                <s v-if="g.pricex_original">¥{{ g.pricex_original }}</s>
              </p>
            </div>

            <!-- ④ 库存：状态签（现货/紧张/无货）+ 千分位库存数；包装单位不再在此重复（信息列 packOf 已带出） -->
            <div class="ct-row__stock">
              <p class="ct-col-label">库存</p>
              <span class="ct-stock" :class="stockLevel(g)"><i />{{ stockText(g) }}</span>
              <span class="ct-row__stocknum num">{{ fmtNum(g.stock) }}</span>
            </div>

            <!-- ⑤ 购买数量：总额在上、步进器在下 -->
            <div class="ct-row__qty">
              <p class="ct-row__total">
                <span>总额</span>
                <b class="num" :class="{ 'is-face': rowTotalOf(g) <= 0 }">{{ rowTotalText(g) }}</b>
              </p>
              <div class="ct-stepper">
                <button type="button" aria-label="减少" @click="decQty(g)">−</button>
                <input v-model.number="qty[g.id]" type="text">
                <button type="button" aria-label="增加" @click="incQty(g)">+</button>
              </div>
            </div>

            <!-- ⑥ 操作 -->
            <div class="ct-row__acts">
              <button type="button" class="ct-btn ct-btn--primary" @click="addCart(g, $event)">加入购物车</button>
              <button type="button" class="ct-btn ct-btn--ghost" @click="buyNow(g)">立即采购</button>
              <p v-if="Number(g.sales) > 0" class="ct-row__sold">已售 {{ fmtNum(g.sales) }}+</p>
            </div>

            <!-- ⑦ 行底操作条：收藏 / 数据手册 / 复制料号 / 替代料数 -->
            <div class="ct-row__bar">
              <button type="button" class="ct-tool" :class="{ 'is-on': !!collected[g.id] }" @click="collect(g)">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                {{ collected[g.id] ? '已收藏' : '收藏' }}
              </button>
              <a v-if="g.epdf" class="ct-tool" :href="g.epdf" target="_blank" rel="noopener" title="数据手册（PDF）">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V9h5.5L13 3.5Z"/></svg>
                数据手册
              </a>
              <button v-else type="button" class="ct-tool is-disabled" disabled>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V9h5.5L13 3.5Z"/></svg>
                数据手册
              </button>
              <button type="button" class="ct-tool" :disabled="!g.sku" @click="copySku(g)">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 1h9a2 2 0 0 1 2 2v12h-2V3H9V1Zm-4 4h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm0 2v14h9V7H5Z"/></svg>
                复制料号
              </button>
              <span
                v-if="Number(g.low) > 1"
                class="ct-tool ct-row__alt"
                :title="`同型号（盖楼码 ${g.glm || '—'}）共有 ${g.low} 个商品，可合并查看替代料`"
              >替代料({{ Number(g.low) - 1 }})</span>
            </div>
          </article>
        </div>

        <!-- 网格视图：旧站式紧凑卡片（关键词高亮） -->
        <div v-else class="pt-grid">
          <ProductTile
            v-for="g in shownList"
            :key="g.id"
            :goods="g"
            :highlight="keyword"
            show-staff
          />
        </div>
      </div>

      <Pagination
        :page="Math.min(page, effLastPage)"
        :last-page="effLastPage"
        :size="pageSize"
        :sizes="PAGE_SIZES"
        @change="go"
        @size-change="changeSize"
      />
      <!-- 免费页数用尽：红色「开通会员」链接引导浏览全部 -->
      <div v-if="vipLocked" class="pg-vip-tip">
        <a href="/vip" class="pg-vip-link">开通会员</a>浏览全部商品数据
      </div>

      <div class="pc-more-goods"></div>
    </template>

     <div v-else-if="!sellers.length" class="no-jres">
      <div class="no-box">
        <span>该结果为空，请重新搜索</span>
        <!-- 工具栏在 total > 0 里，0 条时整块消失，这里给出唯一能取消筛选的出口 -->
        <button v-if="hasFilters" type="button" class="ct-btn ct-btn--primary sr-clear-filters" @click="clearFilters">清空筛选条件</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { sortSpecsForPanel } from '~/composables/specSort'
usePageCss('search', 'goods_cate')
const route = useRoute()
const router = useRouter()
/* 保存 Nuxt 上下文：load() 在 await 之后调用 navigateTo 时上下文已丢失，需用它恢复 */
const nuxtApp = useNuxtApp()
const keyword = computed(() => String(route.query.keyword || route.query.keywords || '').trim())
const cid = computed(() => Number(route.query.cid || 0))
const page = computed(() => Number(route.query.page || 1))
// PAGE_SIZES：URL 的 limit 只接受 72/102/126，缺省 72（与分类页口径一致）
const PAGE_SIZES = [72, 102, 126]
const pageSize = computed(() => {
  const n = Number(route.query.limit || 0)
  return PAGE_SIZES.includes(n) ? n : PAGE_SIZES[0]
})

const list = ref<any[]>([])
const total = ref(0)
const lastPage = ref(1)
const cateList = ref<any[]>([])
const fname = ref<any>('')
const showMoreCates = ref(false)
const viewMode = ref<'grid' | 'table'>('grid')
/* ===== 排序 / 标记筛选 / 库存 / 替代品合并：与分类页（/cate/[id]）同一套 URL 口径 ===== */
const sortOptions = [
  { name: 'comprehensive', label: '综合' },
  { name: 'sales', label: '销量' },
  { name: 'views', label: '浏览量' },
  { name: 'id', label: '时间' }
]
const tagFilters = [
  { name: 'is_recommend', label: '推荐' },
  { name: 'is_new', label: '新品发布' },
  { name: 'is_free', label: '免费赠送' },
  { name: 'is_discount', label: '降价促销' }
]
// sortname：排序/标记筛选键（comprehensive/sales/views/id/price/is_recommend…）
const sortname = computed(() => String(route.query.sortname || 'comprehensive'))
const sorttype = computed(() => (route.query.sorttype === 'asc' ? 'asc' : 'desc'))
// stockOnly：1 = 只看有货
const stockOnly = computed(() => (Number(route.query.stock) === 1 ? 1 : 0))
// mergeAlts：是否处于「替代品合并」态（URL 带 merge=1）
const mergeAlts = computed(() => Number(route.query.merge) === 1)
// resKeyword：工具栏「在结果中搜索」的输入框，回车后写进 URL 的 search 参数
const resKeyword = ref(String(route.query.search || ''))
// hasFilters：URL 里是否带了排序/标记筛选/库存/结果内搜索，用于 0 条时给出「清空筛选条件」出口
const hasFilters = computed(() => !!(route.query.sortname || route.query.stock || route.query.search))

// shownList：合并态下按盖楼码 glm 分组，每组只保留第一条；glm 为空的不参与合并。
// 合并已由后端按 merge=1 分组（total/页数按组数算），这里只作为兜底：
// 万一命中旧缓存里未合并的数据，也不会把同盖楼码的替代品重复展示。
const shownList = computed<any[]>(() => {
  if (!mergeAlts.value) return list.value
  const seen = new Set<string>()
  const out: any[] = []
  for (const g of list.value) {
    const glm = String(g?.glm || '').trim()
    if (!glm) {
      out.push(g)
      continue
    }
    if (seen.has(glm)) continue
    seen.add(glm)
    out.push(g)
  }
  return out
})

// pushQuery：改写搜索页 URL（保留 keyword/cid/limit），由下方 watch(route.fullPath) 触发重新请求
function pushQuery(patch: Record<string, any>) {
  const q: Record<string, any> = { ...route.query, ...patch }
  for (const k of Object.keys(q)) {
    const v = q[k]
    if (v === undefined || v === null || v === '' || v === 0 || v === '0' || v === false) delete q[k]
  }
  router.push({ query: q })
}
// cateQuery：切类目时保留当前排序/筛选（sortname/sorttype/stock/search/merge），只换 cid 并回到第 1 页；
// 不传 id 即「全部」（去掉 cid，回到不带类目的搜索结果）
function cateQuery(id?: number) {
  const keep = ['sortname', 'sorttype', 'stock', 'search', 'merge']
  const q: Record<string, any> = { keyword: keyword.value }
  if (id) q.cid = id
  for (const k of keep) {
    const v = route.query[k]
    if (v !== undefined && v !== null && v !== '' && v !== '0' && v !== 0) q[k] = v
  }
  // 没有 sortname 时 sorttype 没有意义（避免残留 sorttype 但排序仍是综合）
  if (!q.sortname) delete q.sorttype
  return q
}
// setSort：点综合/销量/浏览量/时间；已选中再点切换升降序
function setSort(name: string) {
  const nextType = sortname.value === name && sorttype.value === 'desc' ? 'asc' : 'desc'
  pushQuery({ sortname: name === 'comprehensive' ? undefined : name, sorttype: name === 'comprehensive' ? undefined : nextType, page: 1 })
}
// togglePrice：价格默认升序，再点切降序
function togglePrice() {
  const next = sortname.value === 'price' && sorttype.value === 'asc' ? 'desc' : 'asc'
  pushQuery({ sortname: 'price', sorttype: next, page: 1 })
}
// toggleTag：推荐/新品发布/免费赠送/降价促销（筛选式排序），再点取消回到综合
function toggleTag(name: string) {
  pushQuery({ sortname: sortname.value === name ? undefined : name, sorttype: undefined, page: 1 })
}
// toggleMergeAlts：切换替代品合并（只影响本页显示）
function toggleMergeAlts() {
  pushQuery({ merge: mergeAlts.value ? undefined : 1, page: 1 })
}
// toggleStock：勾选/取消「仅显示有货」
function toggleStock(e: Event) {
  pushQuery({ stock: (e.target as HTMLInputElement).checked ? 1 : undefined, page: 1 })
}
// applyInner：工具栏搜索框回车 → 在当前关键词结果里再过滤
function applyInner() {
  pushQuery({ search: resKeyword.value.trim() || undefined, page: 1 })
}
// clearInner：清空结果内搜索
function clearInner() {
  resKeyword.value = ''
  pushQuery({ search: undefined, page: 1 })
}
// clearFilters：0 条时的唯一出口——清掉排序/标记/库存/结果内搜索，只留主关键词与类目
function clearFilters() {
  resKeyword.value = ''
  pushQuery({ sortname: undefined, sorttype: undefined, stock: undefined, search: undefined, page: undefined })
}
const qty = reactive<Record<number, number>>({})

function priceOf(g: any): number {
  const n = Number(g?.pricex ?? g?.price ?? 0)
  return Number.isFinite(n) ? n : 0
}
/* 清仓角标：只取数字部分（7折 → 7） */
function rateNum(text: any): string {
  return String(text || '').replace(/折/g, '').trim()
}
function stockLevel(g: any): string {
  const s = Number(g?.stock)
  if (!Number.isFinite(s) || s <= 0) return 'is-out'
  return s < 100 ? 'is-low' : 'is-in'
}
function stockText(g: any): string {
  const lv = stockLevel(g)
  return lv === 'is-in' ? '现货' : (lv === 'is-low' ? '紧张' : '无货')
}
/* fmtNum：大数千分位格式化（45183 → 45,183）——库存/销量加千分位一眼可读，也与「1000+」这类档位写法区分开；
   null/undefined/空串/非数字统一回退 '--'（Number(null) 是 0，必须先拦，避免把「无数据」错显示成 0） */
function fmtNum(v: any): string {
  // null/undefined/空串最先拦下，保持旧 ?? '--' 的语义
  if (v === null || v === undefined || String(v).trim() === '') return '--'
  // 再转数字，兜住非数字字符串
  const n = Number(v)
  // 非法数字统一显示占位符
  if (!Number.isFinite(n)) return '--'
  // 整数千分位（库存/销量无小数与负数）
  return n.toLocaleString('en-US')
}
function incQty(g: any) {
  qty[g.id] = Number(qty[g.id] || 0) + 1
}
function decQty(g: any) {
  const min = Number(g.moq || 1)
  const cur = Number(qty[g.id] || min)
  qty[g.id] = cur <= min ? min : cur - 1
}
/* packOf：包装单位（bzdw）；与分类页同款，列表无值时不显示 */
function packOf(g: any): string {
  return String(g?.bzdw || '').trim()
}
/* catePathOf：类目路径「一级 > 二级」（cate_pname / cate_name 由后端 forDate 补出） */
function catePathOf(g: any): string {
  // cate_pname 是一级分类名，普通用户要去掉字母前缀；cate_name 是二级名，保持原样
  const l1 = cateName(String(g?.cate_pname || '').trim())
  const l2 = String(g?.cate_name || '').trim()
  if (l1 && l2 && l1 !== l2) return `${l1} > ${l2}`
  return l2 || l1
}
/* brandRowOf：信息列的「品牌」行取值——品牌在 arrs 里是一个参数项，这里直接从 arrs 的「品牌」项取，
   取不到再退回 brand_name / bname；参数列已把「品牌」过滤掉（paramRows），不会两处重复展示 */
function brandRowOf(g: any): string {
  const arrs = Array.isArray(g?.arrs) ? g.arrs : []
  const hit = arrs.find((a: any) => String(a?.name || '').trim() === '品牌')
  return String(hit?.value || g?.brand_name || g?.bname || '').trim()
}
// paramRows：搜索页参数列最多 5 行；按「品牌归属地/包装方式置顶、其余按拼音首字母 A-Z」排序，末尾由模板补「描述」行
function paramRows(g: any): any[] {
  // 读卡片自带的参数数组，空值兜底成空数组，避免 undefined 报错
  const arrs = Array.isArray(g?.arrs) ? g.arrs : []
  // 过滤掉品牌（信息列已展示）和空值参数（不占坑位）
  const list = arrs.filter((a: any) => String(a?.name ?? '').trim() !== '品牌' && String(a?.value ?? '').trim() !== '')
  // 复用统一排序器：固定项置顶、其余按拼音首字母 A-Z，与分类页/详情页一致
  return sortSpecsForPanel(list).slice(0, 5)
}
/* tierNum：阶梯档位号归一成数字（"1,000+" 这类字符串去掉非数字） */
function tierNum(t: any): number {
  const n = parseInt(String(t?.num ?? '').replace(/[^\d]/g, ''), 10)
  return Number.isFinite(n) ? n : 0
}
/* rowUnitTier：按当前购买数量解析「生效档位 + 生效单价 + 档位下标」——单价计算与阶梯价「当前档高亮」
   共用这一份解析，保证高亮的档位就是单价真正取的档位。规则与详情页 / 分类页一致：
   ① 命中「档位号 ≤ 数量」的最高档且有价→用它；② 命中档无价向更小数量档找；③ 再向更大数量档找；④ 全无价回退接口价（无档位） */
function rowUnitTier(g: any): { idx: number; tier: any; price: number } {
  // 阶梯表缺失：没有档位概念，直接回退接口价
  const list = Array.isArray(g?.listprice) ? g.listprice : []
  if (!list.length) return { idx: -1, tier: null, price: priceOf(g) }
  // 当前数量：用户没填就按起订量，再兜底 1
  const n = Number(qty[g.id] ?? g.moq ?? 1)
  // 找「档位号 ≤ 数量」的最高档下标（tierNum 把 "1,000+" 这类档位号归一成数字）
  let idx = -1
  list.forEach((t: any, i: number) => {
    if (tierNum(t) <= n) idx = i
  })
  // 有价档的判断：price 必须是大于 0 的数字
  const priced = (t: any) => Number(t?.price) > 0
  // 命中档无价就往更小数量档找（采购更少反而有标价时的兜底）
  for (let i = idx; i >= 0; i--) if (priced(list[i])) return { idx: i, tier: list[i], price: Number(list[i].price) }
  // 再往更大数量档找有价的
  for (let i = idx + 1; i < list.length; i++) if (priced(list[i])) return { idx: i, tier: list[i], price: Number(list[i].price) }
  // 全表无价：回退接口价，档位信息置空
  return { idx: -1, tier: null, price: priceOf(g) }
}
/* rowUnitPrice：当前生效单价——从 rowUnitTier 取结果，保证与高亮档位出自同一次解析 */
function rowUnitPrice(g: any): number {
  return rowUnitTier(g).price
}
/* isHitTier：第 i 档是否是当前数量命中的生效档——阶梯价列表用它标红「你买这个数量实际用哪档价」 */
function isHitTier(g: any, i: number): boolean {
  // 与单价计算共用 rowUnitTier 的下标结果，天然不会高亮错档
  return rowUnitTier(g).idx === i
}
/* rowTotalOf：本行总额 = 数量 × 阶梯单价；0 表示面议 */
function rowTotalOf(g: any): number {
  const n = Number(qty[g.id] ?? g.moq ?? 1)
  const p = rowUnitPrice(g)
  if (!(n > 0) || !(p > 0)) return 0
  return n * p
}
/* rowTotalText：总额文案，有价「¥xx.xx」，无价「面议」 */
function rowTotalText(g: any): string {
  const t = rowTotalOf(g)
  return t > 0 ? `¥${t.toFixed(2)}` : '面议'
}
/* copySku：点「复制料号」把 sku 写剪贴板（Clipboard API，非安全上下文回退 textarea），成功后 toast。
   注意搜索接口的 sku 带关键词高亮标签（<span class="fbg-s">），必须先剥掉标签，否则复制到的是 HTML */
async function copySku(g: any) {
  const text = String(g?.sku || '').replace(/<[^>]*>/g, '').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&').trim()
  if (!text) return
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text)
    } else {
      const ta = document.createElement('textarea')
      ta.value = text
      ta.setAttribute('readonly', '')
      ta.style.position = 'fixed'
      ta.style.opacity = '0'
      document.body.appendChild(ta)
      ta.select()
      document.execCommand('copy')
      document.body.removeChild(ta)
    }
    toast(`已复制料号 ${text}`)
  } catch {
    toast('复制失败，请手动选中料号复制', 'error')
  }
}
/* 收藏：搜索列表接口不带收藏态，初始一律「收藏」，点过之后本地即时切换（与分类页同口径） */
const collected = reactive<Record<number, boolean>>({})
const { loggedIn, user } = useAuth()
// conf：站点公开配置，含后台「会员配置」下发的免费浏览页数；load 主动触发一次，确保首屏就能拿到限制值
const { conf, load: loadSite } = useSite()
loadSite()
// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()
// freePageLimit：后台设置的展示翻页数量，0 表示不限制
const freePageLimit = computed(() => Number(conf.value?.free_view_pages || 0))
// canBrowseAll：员工(1/2)、VIP 分组(3) 或付费会员(svip=1) 可浏览全部页数
const canBrowseAll = computed(() => [1, 2, 3].includes(Number(user.value?.group_id || 0)) || Number(user.value?.svip || 0) === 1)
// effLastPage：受限用户把可见末页钳到免费页数，会员保持真实末页
const effLastPage = computed(() => {
  // 取免费页数限制，0 表示不限制
  const lim = freePageLimit.value
  // 有限制且非会员时取真实末页与限制数的较小值，否则用真实末页
  return lim > 0 && !canBrowseAll.value ? Math.min(lastPage.value || 1, lim) : (lastPage.value || 1)
})
// vipLocked：真实末页超过免费页数且当前用户受限，用于显示「开通会员」引导
const vipLocked = computed(() => freePageLimit.value > 0 && !canBrowseAll.value && (lastPage.value || 1) > freePageLimit.value)
/* collect：点「收藏」在加入/取消之间切换；未登录先跳登录页，成功后本地状态即时翻转 */
async function collect(g: any) {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  try {
    if (collected[g.id]) {
      await apiPost('/api/userCollect/removeByGoodsId', { goods_id: g.id })
      collected[g.id] = false
      toast('已取消收藏')
    } else {
      await apiPost('/api/userCollect/add', {
        goods_id: g.id,
        goods_name: g.name || g.sku || '',
        goods_pic: firstImage(g.slider_image) || '/statics/home/default/image/no-pic.jpg',
        price: Number(g.price || priceOf(g) || 0)
      })
      collected[g.id] = true
      toast('收藏成功')
    }
  } catch (e: any) {
    toast(e?.message || '操作失败，请稍后重试', 'error')
  }
}

const topCateList = computed(() => cateList.value.slice(0, 10))
const moreCates = computed(() => cateList.value.slice(10))

const pageList = computed(() => {
  const last = lastPage.value || 1
  const cur = page.value
  let start = Math.max(1, cur - 3)
  const end = Math.min(last, start + 6)
  start = Math.max(1, end - 6)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

const sellers = ref<any[]>([])
const sellerTotal = ref(0)

/* 商户搜索：接口一次返回全部正常商户（约 836 家），本地按 名称/副标题/简码 过滤。
   只展示前 10 家，避免把商品结果挤到屏幕外。 */
async function loadSellers(): Promise<number | null> {
  try{
    const d:any = await apiGet<any>('/api/webStore/index', {limit: 3})
    const groups = d?.slist || {}
    const kw = keyword.value.toUpperCase()
    const out: any[] = []
     for (const letter of Object.keys(groups)) {
      for (const s of groups[letter]?.list || []) {
        const hit =
          String(s.name || '').toUpperCase().includes(kw) ||
          String(s.fname || '').toUpperCase().includes(kw) ||
          String(s.code || '').toUpperCase().includes(kw)
        if (hit) {
          out.push({
            id: Number(s.id),
            name: String(s.fname || '').trim() || String(s.name || '').trim(),
            code: s.code || ''
          })
        }
      }
    }
    sellerTotal.value = out.length
    sellers.value = out.slice(0, 10)
    return out.length === 1 ? out[0].id : null
  }catch {
    sellers.value = []
    sellerTotal.value = 0
    return null
  }
}





async function load() {
  if (!keyword.value) {
    list.value = []
    total.value = 0
    lastPage.value = 1
    sellers.value = []
    sellerTotal.value = 0
    return
  }
  const onlySellerId = await loadSellers()
  let d: any
  try {
    d = await apiGet<any>('/api/webCate/search', {
      keywords: keyword.value,
      cid: cid.value,
      limit: pageSize.value,
      page: page.value,
      // 综合排序不传 sort；只有价格/浏览量需要 order
      // 排序 / 标记筛选 / 库存 / 结果内搜索（与分类页同口径）
      sortname: sortname.value === 'comprehensive' ? undefined : sortname.value,
      sorttype: sortname.value === 'comprehensive' ? undefined : sorttype.value,
      stock: stockOnly.value || undefined,
      search: String(route.query.search || '') || undefined,
      // 替代品合并交给后端按盖楼码分组（total/页数按组数算，跨页不会重复）
      merge: mergeAlts.value ? 1 : undefined
    })
  } catch {
    list.value = []
    total.value = 0
    lastPage.value = 1
    return
  }
  // 唯一命中：直接跳详情/店铺。必须放在 try 外，且用 runWithContext 恢复上下文，
  // 否则 await 之后 navigateTo 会报 “nuxt instance unavailable”，SSR 返回 500。
  if (d?.goods_id) {
    // 命中 pin.no / pin.rsku 时带 pin 名，详情页自动选中该 PIN 位（= 对应 sku 的价格/料号）
    const pin = String(d.pin || '').trim()
    const q = pin ? `?pin=${encodeURIComponent(pin)}` : ''
    return nuxtApp.runWithContext(() => navigateTo(`/goods/${d.goods_id}${q}`))
  }
  if (d?.seller_id) return nuxtApp.runWithContext(() => navigateTo(`/store/${d.seller_id}`))
  const p = d?.goods_list
  list.value = p?.data || []
  total.value = p?.total || 0
  lastPage.value = p?.last_page || 1
  cateList.value = d?.cate_list || []
  fname.value = d?.fname || ''
  for (const g of list.value) {
    if (qty[g.id] == null) qty[g.id] = Number(g.moq || 1)
  }
  // 商户只命中一家、且商品没搜到任何结果 → 直接进该店铺页
  if (onlySellerId && total.value === 0) {
    return nuxtApp.runWithContext(() => navigateTo(`/store/${onlySellerId}`))
  }
}

function go(p: number) {
  // 超出可见末页就不翻（受限用户翻不到免费页数之后）
  if (p < 1 || p > effLastPage.value) return
  router.push({ query: { ...route.query, page: p } })
}

/* changeSize：切每页条数时回到第 1 页；72 是默认值，不写进 URL（undefined 会被 vue-router 丢掉） */
function changeSize(n: number) {
  router.push({ query: { ...route.query, limit: n === PAGE_SIZES[0] ? undefined : n, page: 1 } })
}

const { addToCart } = useCart()
// flyToCart：复用通用飞入动画，搜索列表行加购成功后把红色角标飞到页头购物车
const { flyToCart } = useFlyToCart()

async function addCart(g: any, e?: Event) {
  // 先留住按钮元素：事件派发结束后 currentTarget 会变 null，动画就取不到起点
  const source = e?.currentTarget
  const r = await addToCart(g, qty[g.id] ?? Number(g.moq || 1))
  if (!r.ok) {
    if (r.msg) toast(r.msg, 'error')
    return false
  }
  toast('已加入购物车')
  // 成功后飞红色角标到购物车，图片字段仅做兜底，飞行体本身不用图片
  flyToCart(source, String(g._img || g.pic || ''), '.hd-cart__ico')
  return true
}
async function buyNow(g: any) {
  if (await addCart(g)) await navigateTo('/cart')
}

/* 领券：列表视图新增「领券」列，拉取可领券；点领券领取第一张未领的券 */
const coupons = ref<any[]>([])
const couponBusy = ref(false)
// loadCoupons：拉取领券中心列表（GET /api/webCoupon/index），成功存入 coupons
async function loadCoupons() {
  try {
    const d = await apiGet<any>('/api/webCoupon/index', {})
    coupons.value = Array.isArray(d) ? d : (d?.list || [])
  } catch {
    coupons.value = []
  }
}
// firstCoupon：优先取第一张「未领取」的券，没有则取第一张（用于领券列展示）
const firstCoupon = computed(() => {
  const list = coupons.value
  if (!list.length) return null
  return list.find((c: any) => Number(c.received) === 0) || list[0]
})
// claimCoupon：点「领券」调领取接口；未登录先跳登录页，领取后本地标记 received=1
async function claimCoupon(c: any) {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
    return
  }
  if (couponBusy.value || Number(c.received) === 1) return
  couponBusy.value = true
  try {
    await apiPost('/addons/coupon/api.userCoupon/receive', { id: c.id })
    c.received = 1
    toast('领取成功')
  } catch (e: any) {
    toast(e?.message || '领取失败', 'error')
  } finally {
    couponBusy.value = false
  }
}

useHead(() => ({ title: keyword.value ? `${keyword.value} - 搜索结果` : '搜索' }))
await load()
loadCoupons()
// 前进/后退或链接跳转带 search 参数时，把「在结果中搜索」输入框同步过来
watch(() => route.fullPath, () => {
  resKeyword.value = String(route.query.search || '')
  load()
})
</script>

<style scoped>
/* 免费页数用尽后的会员引导：居中 + 红色链接 */
.pg-vip-tip { text-align: center; margin: 16px 0; font-size: 14px; color: #666; }
.pg-vip-link { color: #e1251b; font-weight: 600; }
.pg-vip-link:hover { text-decoration: underline; }
.catelist li a { cursor: pointer; }

/* ===== 修复旧站 search.css 的 float 排版：父级未清浮动导致下方区域被挤压/溢出 ===== */
.catelist {
  float: none;
  overflow: hidden;
}
.catelist ul.oneul {
  float: none;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
}
.catelist ul.oneul > .lm {
  float: none;
  margin-right: 6px;
}
.catelist ul.oneul > li {
  float: none;
  padding: 3px 14px 3px 0;
}
/* 全部 / 展开：独立成行靠右，避免与类目挤在一起 */
.catelist ul.oneul > .lmpos {
  flex: 1 1 100%;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 4px;
}
.catelist ul.oneul > .lmpos span.all,
.catelist ul.oneul > .lmpos span.zk {
  float: none;
}
/* 展开的更多分类：旧站写死 width:1150px 会溢出，改为自适应换行 */
.catelist ul.oneul > .xfl {
  flex: 1 1 100%;
  float: none;
  width: auto;
  box-sizing: border-box;
  margin: 8px 0 0;
  display: flex;
  flex-wrap: wrap;
  gap: 2px 0;
}



/* ===== 工具栏：与分类页（/cate/[id]）同一套观感 ===== */
.ct-toolbar {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 16px;
  padding: 10px 16px;
  border-radius: var(--r-md);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: var(--sh-soft, 0 4px 20px rgba(0, 0, 0, 0.04));
  backdrop-filter: saturate(1.6) blur(10px);
}
.ct-toolbar__sort {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}
.ct-pill {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 32px;
  padding: 0 14px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 14px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-pill:hover {
  background: var(--c-line-2);
  color: var(--c-ink-2);
}
.ct-pill.is-on {
  background: var(--c-accent);
  color: #fff;
}
.ct-pill__arrow {
  width: 12px;
  height: 12px;
  opacity: 0.45;
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.ct-pill.is-on .ct-pill__arrow {
  opacity: 1;
}
.ct-pill__arrow.is-asc {
  transform: rotate(180deg);
}
.ct-head__count {
  padding: 4px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: 13.5px;
}
.ct-head__count b {
  color: var(--c-accent);
  font-size: 16px;
  font-weight: 700;
}
.ct-head__count em {
  margin-left: 4px;
  color: var(--c-muted);
  font-style: normal;
  font-size: 12.5px;
}
.ct-toolbar__tools {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
.ct-tag {
  height: 30px;
  padding: 0 14px;
  border: 1px solid #ffe0c2;
  border-radius: var(--r-pill);
  background: var(--c-warn-soft);
  color: #d46b08;
  font-size: 13.5px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-tag.is-on {
  background: var(--c-warn);
  border-color: var(--c-warn);
  color: #fff;
}
.ct-switch {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  cursor: pointer;
  user-select: none;
}
.ct-switch input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}
.ct-switch__track {
  position: relative;
  width: 36px;
  height: 20px;
  border-radius: var(--r-pill);
  background: var(--c-line);
  transition: background 0.2s ease;
}
.ct-switch__thumb {
  position: absolute;
  top: 2px;
  left: 2px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
  transition: transform 0.2s ease;
}
.ct-switch.is-on .ct-switch__track {
  background: var(--c-accent);
}
.ct-switch.is-on .ct-switch__thumb {
  transform: translateX(16px);
}
.ct-switch__label {
  color: var(--c-muted);
  font-size: 13.5px;
}
.ct-seg {
  display: inline-flex;
  padding: 3px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
}
.ct-seg__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 26px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-label);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-seg__btn svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.7;
}
.ct-seg__btn.is-on {
  background: #fff;
  color: var(--c-accent);
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
.ct-search {
  position: relative;
  display: flex;
  align-items: center;
  width: 230px;
  height: 36px;
  padding: 0 10px 0 13px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.ct-search:hover {
  border-color: #bcd6f0;
}
.ct-search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.ct-search__ico {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.ct-search:focus-within .ct-search__ico {
  color: var(--c-accent);
}
.ct-search input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 8px;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
}
.ct-search input::placeholder {
  color: #a7b4c4;
}
/* 焦点态只由 .ct-search:focus-within 的外圈承担，输入框自身要清掉全局 outline / 光环 */
.ct-search input:focus,
.ct-search input:focus-visible {
  outline: none;
  box-shadow: none;
}
.ct-search__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-search__clear:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-search__clear svg {
  width: 12px;
  height: 12px;
}

/* ===== 通用按钮 ===== */
.ct-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 34px;
  padding: 0 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-muted);
  font-size: 14px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ct-btn--primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.ct-btn--primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}
.ct-btn--ghost {
  border-color: #cfe8ff;
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-btn--ghost:hover {
  border-color: var(--c-accent);
}

/* ===== 库存点 ===== */
.ct-stock {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 13px;
}
.ct-stock i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c-line);
}
.ct-stock.is-in {
  color: var(--c-green);
}
.ct-stock.is-in i {
  background: var(--c-green);
}
.ct-stock.is-low {
  color: var(--c-warn);
}
.ct-stock.is-low i {
  background: var(--c-warn);
}
.ct-stock.is-out {
  color: var(--c-label);
}

/* ===== 步进器 ===== */
.ct-stepper {
  display: inline-flex;
  align-items: center;
  height: 34px;
  border-radius: var(--r-sm);
  background: var(--c-line-2);
  overflow: hidden;
}
.ct-stepper button {
  width: 30px;
  height: 100%;
  border: 0;
  background: transparent;
  color: var(--c-muted);
  font-size: 15.5px;
  cursor: pointer;
  transition: background 0.15s ease;
}
.ct-stepper button:hover {
  background: var(--c-line-2);
  color: var(--c-accent);
}
.ct-stepper input {
  width: 44px;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: var(--font-mono);
  font-size: 14px;
  text-align: center;
}
.ct-stepper--sm {
  height: 30px;
}
.ct-stepper--sm button {
  width: 26px;
}
.ct-stepper--sm input {
  width: 36px;
}

/* ===== 价格 ===== */
.ct-price {
  display: inline-flex;
  align-items: baseline;
  color: var(--c-price);
}
.ct-price__cur {
  font-size: 12.5px;
}
.ct-price b {
  font-size: 18.5px;
  font-weight: 700;
  line-height: 1;
}
.ct-price__from {
  margin-left: 2px;
  color: var(--c-label);
  font-size: 11.5px;
}

/* ===== 列表视图 ===== */
.ct-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
/* 表头与行共用同一套 7 列网格（与分类页 /cate/[id] 一致） */
.ct-list__head,
.ct-row {
  display: grid;
  grid-template-columns: 187px minmax(0, 1fr) minmax(0, 1.3fr) 96px 118px 104px 112px 132px;
  gap: 16px;
  position: relative;
}
.ct-list__head {
  align-items: center;
  padding: 0 16px 8px;
  color: var(--c-label);
  font-size: 13.5px;
  font-weight: 600;
}
.ct-list__hc--info {
  grid-column: 1 / 3;
}
.ct-list__hc--acts {
  text-align: center;
}
.ct-row {
  align-items: start;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
  transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
  content-visibility: auto;
  contain-intrinsic-size: 150px;
}
/* 员工操作浮层：右边缘与操作列（加入购物车/立即采购）右边齐平，横排在「立即采购」下方 */
.ct-row > .ct-staff {
  top: auto;
  left: auto;
  right: 16px;                     /* 与 .ct-row 右内边距一致 = 操作列右边缘 */
  bottom: 10px;
  justify-content: flex-end;
}
/* 只有含员工浮层的行才在底部留横带，普通用户的行不受影响 */
.ct-row:has(> .ct-staff) {
  padding-bottom: 44px;
}
.ct-row:hover {
  background: var(--c-bg);
  border-color: var(--c-accent);
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
}
/* 横版框（470:326.73，与分类页同款比例）放大到与分类页一致：宽 187 → 高自动 ≈130；
   白底 + 细边框，方图用 cover 铺满横框（居中裁剪上下背景），multiply 让图自带白底与容器融合 */
.ct-row__media {
  position: relative;
  display: block;
  box-sizing: border-box;
  width: 187px;
  aspect-ratio: 470 / 326.73;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  background: #fff;
}
.ct-row__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;             /* 方图进横框：等比放大铺满、居中裁剪，产品横向完整 */
  mix-blend-mode: multiply;
  transition: transform 0.28s ease;
}
.ct-row:hover .ct-row__media img {
  transform: scale(1.05);
}
/* ① 商品信息（与分类页同款：料号标题 / 商品名 / 品牌 / 编码 / 类目） */
.ct-row__info {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.ct-row__title {
  color: var(--c-ink-2);
  font-size: 15.5px;
  font-weight: 700;
  line-height: 1.4;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__title:hover {
  color: var(--c-accent);
}
.ct-row__name {
  margin: 2px 0 0;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 1.5;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__brand {
  margin: 4px 0 0;
  color: var(--c-ink-2);
  font-size: 13px;
  line-height: 1.5;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__brandk {
  color: var(--c-label);
}
.ct-row__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 10px;
  margin: 6px 0 0;
}
.ct-row__code {
  max-width: 140px;
  color: var(--c-label);
  font-size: 12.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-row__pack {
  color: var(--c-label);
  font-size: 12.5px;
}
.ct-row__cate {
  margin: 6px 0 0;
  color: var(--c-label);
  font-size: 13px;
  line-height: 1.5;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
/* ② 参数列表（行距与分类页 7px 对齐） */
.ct-params {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 7px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.ct-params__row {
  color: var(--c-label);
  font-size: 13px;
  line-height: 18px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ct-params__row em {
  margin-right: 4px;
  color: var(--c-ink-2);
  font-style: normal;
  font-weight: 500;
}
.ct-params__na {
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
}
/* 行内字段名小标签（阶梯价 / 库存），让卡片自带列名，不依赖表头 */
.ct-col-label {
  margin: 0 0 4px;
  color: var(--c-label);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.4;
}
/* ③ 价格梯度 */
.ct-row__ladder {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 2px;
}
.ct-lad {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 6px;
  color: var(--c-label);
  font-size: 13px;
  line-height: 18px;
}
.ct-lad__p {
  color: var(--c-ink-2);
  font-weight: 600;
}
/* 当前档（跟随步进器数量）：主题红加粗，其余档保持灰——一眼分清「哪档在我身上生效」 */
.ct-lad.is-hit .ct-lad__p {
  color: var(--c-hot);
  font-weight: 700;
}
.ct-row__clr {
  margin: 2px 0 0;
  color: var(--c-label);
  font-size: 12.5px;
}
.ct-row__clr s {
  margin-left: 4px;
}
.ct-row__stock {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.ct-row__stocknum {
  color: var(--c-ink-2);
  font-size: 13.5px;
  font-weight: 600;
}
/* ⑤-1 领券列（参数与价格梯度之间）：展示一张可领券，点「领券」领取 */
.ct-row__coupon {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  gap: 6px;
  min-width: 0;
}
.ct-cpn__amt {
  display: flex;
  align-items: baseline;
  gap: 4px;
  color: var(--c-hot);
  font-weight: 700;
  white-space: nowrap;
}
.ct-cpn__amt b {
  font-size: 15px;
}
.ct-cpn__amt i {
  color: var(--c-label);
  font-style: normal;
  font-size: 11px;
  font-weight: 500;
}
.ct-cpn__btn {
  height: 26px;
  padding: 0 12px;
  border: 1px solid var(--c-hot);
  border-radius: var(--r-pill);
  background: var(--c-hot-soft);
  color: var(--c-hot);
  font-size: 12.5px;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.ct-cpn__btn:hover:not(:disabled) {
  background: var(--c-hot);
  color: #fff;
}
.ct-cpn__btn:disabled {
  opacity: 0.55;
  cursor: default;
}
.ct-row__acts {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.ct-row__acts .ct-btn {
  width: 100%;
  opacity: 0.92;
}
.ct-row:hover .ct-row__acts .ct-btn {
  opacity: 1;
}
/* 数量列：步进器 + 总额 */
.ct-row__total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 4px;
  margin: 8px 0 0;
  font-size: 12.5px;
  white-space: nowrap;
}
.ct-row__total span {
  color: var(--c-label);
}
.ct-row__total b {
  color: var(--c-hot);
  font-size: 13.5px;
  font-weight: 700;
}
.ct-row__total b.is-face {
  color: var(--c-label);
  font-weight: 500;
}
/* 已售：按钮下方小灰字 */
.ct-row__sold {
  margin: 0;
  color: var(--c-label);
  font-size: 12px;
  line-height: 1.4;
  text-align: center;
}
/* ⑦ 行底操作条（收藏 / 数据手册 / 复制料号 / 替代料），占满整行 */
.ct-row__bar {
  grid-column: 1 / -1;
  justify-self: start;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 18px;
  margin-top: 10px;
  padding-top: 8px;
  border-top: 1px dashed var(--c-line);
}

.ct-tool {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: #fff;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 18px;
  cursor: pointer;
  text-decoration: none;
}
.ct-tool:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ct-tool.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ct-tool.is-disabled,
.ct-tool:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.ct-tool svg {
  width: 13px;
  height: 13px;
  flex: 0 0 auto;
}
/* 替代料(N)：与其它工具项同底同边框，仅文字用主题色做轻强调（此处是列底工具条里的纯展示项，不可点） */
.ct-row__alt {
  color: var(--c-accent);
  cursor: default;
}
.ct-row__alt:hover {
  color: var(--c-accent);
}

/* 网格视图卡片样式在 components/ProductTile.vue；网格容器 .pt-grid 在 assets/css/main.css */

@media (max-width: 1200px) {
  .ct-row {
    grid-template-columns: 96px minmax(0, 1fr) 90px 96px 110px 96px 104px 124px;
    row-gap: 10px;
  }
  /* 窄屏压成单列信息：图片跨两行，其余列照常 */
  .ct-list__head {
    display: none;
  }
  .ct-row__media {
    width: 96px;
    height: auto;
    aspect-ratio: 470 / 326.73;  /* 窄屏同款横版比例：宽 96 → 高 ≈66.8 */
  }
  .ct-row__bar {
    padding-right: 0;
  }
}
/* 清仓角标：旧横排单价格样式已被价格梯度取代，保留规则供其他位置复用 */
.ct-clr-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 54px;
  height: 57px;
  margin-left: 6px;
  background: url('/img/clearance-badge.png') center / 100% 100% no-repeat;
  color: #fff;
  line-height: 1;
  vertical-align: -11px;
}
.ct-clr-badge b {
  font-size: 21.5px;
  font-weight: 800;
  letter-spacing: -0.03em;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.4);
}
.ct-clr-badge i {
  margin: 8px 0 0 1px;
  font-size: 10.5px;
  font-style: normal;
  font-weight: 700;
  text-shadow: 0 1px 2px rgba(150, 28, 8, 0.4);
}


/* 相关商户：沿用分类页 .ct-subpanel 的白卡 + 虚线标题栏 + 网格项版式（分类页是 scoped 样式，不跨页生效，这里补齐） */
.sr-sellers {
  margin-top: 12px;
}
.ct-subpanel {
  padding: 12px 14px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ct-subpanel__hd {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--c-line-2);
}
.ct-subpanel__label {
  color: var(--c-muted);
  font-size: 15px;
  font-weight: 600;
}
.ct-subpanel__label::before {
  content: '';
  display: inline-block;
  width: 3px;
  height: 13px;
  margin-right: 8px;
  border-radius: 2px;
  background: var(--c-accent-light);
  vertical-align: -1px;
}
.ct-subpanel__hint {
  color: var(--c-label);
  font-size: 13px;
}
.ct-subpanel__hint b {
  color: var(--c-accent);
  font-weight: 700;
}
/* 相关商户网格：固定一排 6 个（分类页子类目是 auto-fill 210px，这里按商户卡片需要改 6 列） */
.ct-subpanel__grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 8px;
  max-height: 330px;
  overflow-y: auto;
}
@media (max-width: 1100px) {
  .ct-subpanel__grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
@media (max-width: 720px) {
  .ct-subpanel__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    max-height: 300px;
  }
}
.ct-subpanel__item {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  padding: 9px 10px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-muted);
  font-size: 14px;
  font-weight: 400;
  text-decoration: none;
  transition: var(--ease);
}
/* 公司名单行显示不换行（完整名称在 title 悬浮提示里看），6 列空间不够时用省略号 */
.ct-subpanel__item .nm {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ct-subpanel__item .num {
  flex: 0 0 auto;
  padding: 1px 6px;
  border-radius: var(--r-pill);
  background: rgba(10, 111, 214, 0.06);
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12px;
}
.ct-subpanel__item:hover {
  background: rgba(10, 111, 214, 0.06);
  color: var(--c-accent);
}
.ct-subpanel__item:hover .num {
  background: #fff;
  color: var(--c-accent);
}
/* 空结果时的「清空筛选条件」按钮：0 条时整个工具栏不渲染，这是取消筛选的唯一出口 */
.sr-clear-filters {
  margin-top: 14px;
}
</style>
