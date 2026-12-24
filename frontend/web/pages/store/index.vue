<template>
  <div class="st-page">
    <div class="st-bar">
      <div class="container st-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="st-bar__sep">&gt;</span>
        <span class="st-bar__cur">品牌专区</span>
      </div>
    </div>

    <div class="container st-wrap">
      <!-- ============ 页头 Banner ============ -->
      <header class="st-hero">
        <img v-if="!bannerFail" class="st-hero__bg" :src="banner" alt="" @error="bannerFail = true" />
        <div class="st-hero__mask"></div>
        <div class="st-hero__txt">
          <p class="st-hero__eyebrow">STORES</p>
          <h1 class="st-hero__ttl">品牌专区</h1>
          <p class="st-hero__sub">20000+ 国内外知名品牌入驻 · 原厂授权 · 优选现货 · 一站直采</p>
        </div>
        <ul class="st-hero__stats">
          <li><b class="num">{{ tseller.length }}</b><span>热门店铺</span></li>
          <li><b class="num">{{ nsellerCount }}</b><span>最新入驻</span></li>
          <li><b class="num">{{ totalNum }}</b><span>入住品牌</span></li>
        </ul>
      </header>

      <!-- ============ 热门店铺 ============ -->
      <section class="st-sec">
        <header class="st-sec__hd">
          <h2 class="u-section-title">热门店铺</h2>
          <span class="st-sec__hint">按热度推荐</span>
          <div v-if="hotPages.length > 1" class="st-nav">
            <button type="button" class="st-nav__btn" aria-label="上一页" @click="goHot(hotIdx - 1)">‹</button>
            <span class="st-nav__num">{{ hotIdx + 1 }} / {{ hotPages.length }}</span>
            <button type="button" class="st-nav__btn" aria-label="下一页" @click="goHot(hotIdx + 1)">›</button>
          </div>
        </header>

        <div
          v-if="tseller.length"
          class="st-carousel"
          @mouseenter="hotPaused = true"
          @mouseleave="hotPaused = false"
        >
          <div class="st-carousel__viewport">
            <div class="st-carousel__track" :style="{ transform: `translate3d(-${hotIdx * 100}%, 0, 0)` }">
              <div v-for="(page, pi) in hotPages" :key="pi" class="st-shops">
                <!-- 热门店铺卡片只展示 logo 图（不显示公司名）；图挂了就整块隐藏，不留文字占位 -->
                <!-- 装修块条目不一定有跳转链接：没有就不加 href（装饰 id 不是店铺 id，不能拼 /store/<id>） -->
                <NuxtLink v-for="vo in page" v-show="!imgFail[vo.k]" :key="vo.k" class="st-shop" :to="vo._link || undefined" :target="vo._external ? '_blank' : undefined" :title="vo.title">
                  <span class="st-shop__logo">
                    <img :src="vo.shop_logo" :alt="vo.title" loading="lazy" @error="imgFail[vo.k] = true" />
                  </span>
                </NuxtLink>
              </div>
            </div>
          </div>
          <div v-if="hotPages.length > 1" class="st-carousel__dots">
            <button
              v-for="(p, i) in hotPages"
              :key="i"
              type="button"
              class="st-carousel__dot"
              :class="{ 'is-active': i === hotIdx }"
              :aria-label="`第 ${i + 1} 页`"
              @click="goHot(i)"
            />
          </div>
        </div>
        <p v-else class="st-empty">暂无热门店铺</p>
      </section>

      <!-- ============ 最新入驻 + 品牌资讯 ============ -->
      <div class="st-two">
        <section class="st-sec">
          <header class="st-sec__hd">
            <h2 class="u-section-title">最新入驻</h2>
          </header>

          <!-- st-feature：最新入驻头条——大 logo 在左、短名+多行简介在右（对齐参考图） -->
          <NuxtLink v-if="nseller.length" class="st-feature" :to="`/store/${nseller[0].id}/catalog`">
            <span class="st-feature__pic">
              <img v-if="nseller[0].shop_logo && !imgFail[`n${nseller[0].id}`]" :src="nseller[0].shop_logo" :alt="stName(nseller[0])" @error="imgFail[`n${nseller[0].id}`] = true" />
              <span v-else class="st-feature__ph">{{ (stName(nseller[0]) || '?').slice(0, 1) }}</span>
            </span>
            <span class="st-feature__info">
              <span class="st-feature__name">{{ stName(nseller[0]) }}</span>
              <span class="st-feature__desc">{{ nseller[0].desc }}</span>
            </span>
          </NuxtLink>

          <!-- st-sgrid：其余入驻商户灰底卡片，一排 3 个（窄屏降 1 列），右下角箭头 -->
          <div v-if="nseller.length > 1" class="st-sgrid">
            <NuxtLink v-for="s in nseller.slice(1)" :key="s.id" class="st-scard" :to="`/store/${s.id}/catalog`">
              <span class="st-scard__name">{{ stName(s) }}</span>
              <span class="st-scard__desc">{{ s.desc }}</span>
              <span class="st-scard__arrow" aria-hidden="true">→</span>
            </NuxtLink>
          </div>

          <p v-if="!nseller.length" class="st-empty">暂无入驻店铺</p>
        </section>

        <section class="st-sec">
          <header class="st-sec__hd">
            <h2 class="u-section-title">品牌资讯</h2>
          </header>

          <template v-for="(s, ks) in alist" :key="s.id">
            <NuxtLink v-if="ks === 0" class="st-news" target="_blank" :to="`/store/${s.seller_id}/news?news-id=${s.id}`">
              <span class="st-news__pic">
                <img v-if="s.img && !imgFail[`a${s.id}`]" :src="s.img" :alt="s.title" @error="imgFail[`a${s.id}`] = true" />
                <span v-else class="st-news__ph">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 4.5h9l4 4v11h-13z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M14 4.5v4.5h4.5M8.5 12.5h7M8.5 16h4.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                </span>
              </span>
              <span class="st-news__info">
                <span class="st-news__ttl">{{ s.title }}</span>
                <span class="st-news__desc">{{ s.desc }}</span>
              </span>
            </NuxtLink>

            <NuxtLink v-else class="st-news-line" target="_blank" :to="`/store/${s.seller_id}/news?news-id=${s.id}`">
              <span class="st-news-line__num" :class="{ 'is-hot': ks < 3 }">{{ ks + 1 }}</span>
              <span class="st-news-line__name">{{ s.title }}</span>
              <span class="st-news-line__date num">{{ fmtMD(s.create_time) }}</span>
            </NuxtLink>
          </template>

          <p v-if="!alist.length" class="st-empty">暂无品牌资讯</p>
        </section>
      </div>

      <!-- ============ 店铺筛选 ============ -->
      <section class="st-sec">
        <header class="st-sec__hd">
          <h2 id="st-filter-title" class="u-section-title">商家店铺筛选</h2>
          <span class="st-sec__hint">共 {{ totalNum }} 家店铺</span>
        </header>

        <div class="st-filter">
          <!-- 左：筛选器 -->
          <aside class="st-side">
            <h3 class="st-side__ttl">筛选器</h3>

            <div class="st-srh">
              <span class="st-srh__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
              </span>
              <input v-model="keyword" class="st-srh__input" type="text" placeholder="请输入店铺名称" maxlength="50" @keyup.enter="applyKeyword" />
              <button class="st-srh__btn" type="button" @click="applyKeyword">搜索</button>
            </div>

            <div v-if="typeList.length" class="st-side__grp">
              <h4 class="st-side__k">店铺类型</h4>
              <label v-for="t in typeList" :key="t.id" class="st-check">
                <input v-model="types" type="checkbox" :value="String(t.id)" />
                <span>{{ t.name }}</span>
                <em class="st-check__n num">{{ t.count }}</em>
              </label>
            </div>

            <div class="st-side__grp">
              <h4 class="st-side__k">
                目录分类
                <em class="num">{{ cateList.length }}</em>
              </h4>
              <div class="st-side__scroll">
                <!-- 单选切换由 cidsProxy 处理，保留 v-model 让原生勾选图标正常显示 -->
                <label v-for="l in cateList" :key="l.id" class="st-check">
                  <input v-model="cidsProxy" type="checkbox" :value="l.id" />
                  <span>{{ l.name }}</span>
                  <em class="st-check__n num">{{ l.shop_count }}</em>
                </label>
              </div>
            </div>
          </aside>

          <!-- 右：店铺列表 -->
          <div class="st-list">
            <!-- 筛选刷新期间的局部遮罩：只盖列表区，左侧筛选栏仍可继续点 -->
            <div v-if="pending" class="st-list__mask">
              <span class="st-list__spin"></span>
              <span>店铺数据更新中…</span>
            </div>
            <div v-if="selectedCates.length" class="st-chips">
              <span class="st-chips__k">已选条件</span>
              <button v-for="c in selectedCates" :key="c.id" class="st-chip" type="button" @click="removeCate(c.id)">
                {{ c.name }}  {{ c.code }}
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
              </button>
            </div>

            <div class="st-index">
              <a
                v-for="l in indexLetters"
                :key="l"
                class="st-index__l"
                :class="{ 'is-on': activeLetter === l, 'is-off': !groups[l] }"
                href="javascript:;"
                @click="scrollTo(l)"
              >{{ l }}</a>
              <button v-if="!sorted" class="st-index__sort" type="button" @click="sortAll">按时间排序</button>
              <button v-else class="st-index__sort is-on" type="button" @click="sorted = false">按字母分组</button>
            </div>

            <div v-if="!sorted" class="st-groups">
              <div v-for="l in letters" :id="`100${l}`" :key="l" class="st-group">
                <h3 class="st-group__hd">
                  <span class="st-group__l">{{ l }}</span>
                  <span class="st-group__n num">{{ groups[l].num }}</span>
                </h3>
                <div class="st-group__body">
                  <NuxtLink v-for="zs in groupVisible(l)" :key="zs.id" class="st-link" target="_blank" :to="`/store/${zs.id}/catalog`">
                    <span class="st-link__n">{{ shopName(zs) }}</span>
                    <span v-if="shopCode(zs)" class="st-link__code">{{ shopCode(zs) }}</span>
                  </NuxtLink>
                </div>
                <!-- 单个字母超过默认展示数时，右下角出现展开/收起按钮 -->
                <button
                  v-if="groupMore(l)"
                  class="st-group__toggle"
                  type="button"
                  @click="toggleGroup(l)"
                >
                  {{ groupOpen[l] ? '收起' : `展开全部 ${groups[l].list.length} 个` }}
                  <svg viewBox="0 0 24 24" aria-hidden="true" :class="{ 'is-up': groupOpen[l] }">
                    <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </button>
              </div>
              <p v-if="!letters.length" class="st-empty">没有匹配的店铺</p>
            </div>

            <div v-else class="st-combined">
              <NuxtLink v-for="zs in allStores" :key="zs.id" class="st-link" target="_blank" :to="`/store/${zs.id}/catalog`">
                <span class="st-link__n">{{ shopName(zs) }}</span>
                <span v-if="shopCode(zs)" class="st-link__code">{{ shopCode(zs) }}</span>
              </NuxtLink>
              <p v-if="!allStores.length" class="st-empty">暂无店铺</p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff' })
usePageCss('store')
const banner = '/statics/home/default/image/brand-banner-4.jpg'

const keyword = ref('')
const applied = ref('')
const types = ref<string[]>([])
// cids：当前选中的单个类目 id 装在数组里，空数组表示未筛选（沿用数组是为了不改接口参数和 chips 逻辑）
const cids = ref<number[]>([])
// cidsProxy：给复选框用的 v-model 代理，保留原生勾选态，同时把多选收敛成单选
const cidsProxy = computed<number[]>({
  // 读：把内部单个 id 原样返回，复选框据此决定哪个显示对勾
  get: () => cids.value,
  // 写：用户勾选/取消后 Vue 把新数组传进来，在这里压成最多一个 id
  set: (ids: number[]) => {
    // 新数组为空说明取消了当前唯一选项，直接清空筛选
    if (!ids.length) cids.value = []
    // 否则取最后被勾上的 id：点另一个类目时 Vue 会把它追加到数组末尾
    else {
      // 拿到最后被勾选的 id
      const id = ids[ids.length - 1]
      // 当前已选中它说明是取消，清空；否则用新 id 替换旧筛选
      cids.value = cids.value.includes(id) ? [] : [id]
    }
    // 只在浏览器端滚动，服务端渲染阶段没有 window 对象会报错
    if (import.meta.client) {
      // 取「商家店铺筛选」标题节点（用专属 id，避免选到另外 3 个同名 u-section-title）
      const el = document.getElementById('st-filter-title')
      // 标题存在才滚动：用 getBoundingClientRect + 当前滚动位置算出标题的页面绝对 Y
      // 留 12px 间距让标题不贴顶；用 smooth 平滑滚动，避免瞬间跳转造成视觉突兀
      if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - 12, behavior: 'smooth' })
    }
  }
})
const sorted = ref(false)
const activeLetter = ref('')
/* 图片 404 时降级为文字/首字占位，避免破图 + alt 文字 */
const bannerFail = ref(false)
const imgFail = ref<Record<string, boolean>>({})

const cidsKey = computed(() => cids.value.join(','))
const typesKey = computed(() => types.value.join(','))

// 取 pending：筛选条件变化时用它给右侧列表加遮罩，让用户立刻看到「正在刷新」的反馈
const { data, pending } = await useAsyncData(
  'store-index',
  () => apiGet<any>('/api/webStore/index', {
    cids: cidsKey.value,
    types: typesKey.value
  }).catch(() => ({})),
  { watch: [cidsKey, typesKey] }
)

// 装修块后台数据（position=1=热门店铺）：优先覆盖，没有回退接口 tseller(真实店铺)
const { data: decoShop } = await useAsyncData('store-index-deco', async () => {
  try {
    return await apiGet<any>('/api/webDecoration/index?position=1')
  } catch {
    return { list: [] }
  }
})
// 热门店铺：优先后台装修块；为空则回退真实店铺，并把展示名/shop_logo/点击链接统一成卡片要的字段
const tseller = computed<any[]>(() => {
  const deco = decoShop.value?.list || []
  if (deco.length) {
    // 装修块点击走自定义链接(_link)，key 用 d 前缀避免和店铺 id 冲突
    return deco.map((d: any) => {
      // 去掉首尾空格，避免链接里混进空格导致点不开
      const to = String(d.target_url || '').trim()
      return {
        // 装修行 id，仅作标识，不再当店铺 id 拼路由
        id: d.id,
        // k 加 d 前缀，和下方真实店铺的 s 前缀区分，防止 imgFail 互相串
        k: 'd' + d.id,
        // 卡片只认 shop_logo 字段
        shop_logo: d.pic_url,
        // 标题用于 title 提示
        title: d.name,
        // 没有链接就留空，模板会渲染成不带 href 的卡片
        _link: to,
        // 只有外链才新开窗口，站内链接保持同窗跳转
        _external: /^https?:\/\//i.test(to),
        // 标记来自装修块
        _deco: true
      }
    })
  }
  return (data.value?.tseller || []).map((s: any) => ({
    ...s, k: 's' + s.id, title: shopName(s), _deco: false
  }))
})

/* HOT_PAGE_SIZE：热门店铺轮播每页展示数量（桌面 6 列 × 3 行 = 18）；后端固定下发 54 家 → 正好 3 页 */
const HOT_PAGE_SIZE = 18
const hotIdx = ref(0)
const hotPaused = ref(false)
let hotTimer: ReturnType<typeof setInterval> | null = null

/* hotPages：把接口下发的扁平列表按 18 个一组切片成轮播页；不足 18 个时也返回 1 页 */
const hotPages = computed<any[][]>(() => {
  const list = tseller.value
  if (!list.length) return []
  const pages: any[][] = []
  for (let i = 0; i < list.length; i += HOT_PAGE_SIZE) pages.push(list.slice(i, i + HOT_PAGE_SIZE))
  return pages
})

/* restartHotTimer：重建自动轮播计时器，每 5 秒切下一页；只有 1 页时不启动，SSR 阶段跳过 */
function restartHotTimer() {
  if (hotTimer) clearInterval(hotTimer)
  if (!import.meta.client || hotPages.value.length <= 1) return
  hotTimer = setInterval(() => {
    if (hotPaused.value) return
    hotIdx.value = (hotIdx.value + 1) % hotPages.value.length
  }, 5000)
}

/* goHot：点左右箭头/圆点跳页（越界首尾循环），并重置计时器，避免手动翻页后立刻又被自动切走 */
function goHot(i: number) {
  const len = hotPages.value.length || 1
  hotIdx.value = ((i % len) + len) % len
  restartHotTimer()
}

/* 挂载后启动自动轮播；离开页面必须清计时器，否则路由切换后定时器继续跑 */
onMounted(() => {
  restartHotTimer()
})
onUnmounted(() => {
  if (hotTimer) clearInterval(hotTimer)
})
const nseller = computed<any[]>(() => data.value?.nseller || [])

// nsellerCount：banner「最新入驻」数字——优先用接口下发的月内入驻总数（nseller_count），不受板块 4 条上限影响
const nsellerCount = computed<number>(() => {
  // 从接口数据里取 nseller_count 字段（后端按 create_time 统计的一个月内入驻总数）
  const c = data.value?.nseller_count
  // 字段是数字就直接用它（正常是 285 这类真实总数；冷月会是 0）
  if (typeof c === 'number') return c
  // 接口没下发该字段时（比如 PHP 和前端部署有先后），回退用板块列表条数，避免显示 NaN
  return nseller.value.length
})
const alist = computed<any[]>(() => data.value?.alist || [])
const cateList = computed<any[]>(() => data.value?.cate_list || [])

/* typeList：店铺类型选项与数量，由 /api/webStore/index 的 type_list 下发（后端按 sp_seller_type.name 取名、
   按 sp_seller.type_id 计数；计数在类型筛选之前统计，勾选某个类型后其它类型的数量不会跟着清零） */
const typeList = computed<any[]>(() => data.value?.type_list || [])

const rawGroups = computed<Record<string, any>>(() => data.value?.slist || {})

/* 展示名：优先 sp_seller.fname（副标题），为空回退商户名称 */
function shopName(s: any): string {
  return String(s?.fname || '').trim() || String(s?.name || '').trim()
}

/* stName：最新入驻展示名——优先 sp_seller.name（库内多为「简码(简称)」短格式，对齐参考图），为空回退 fname */
function stName(s: any): string {
  return String(s?.name || '').trim() || String(s?.fname || '').trim()
}

/* shopCode：取商户简码 sp_seller.code，接口已随 slist 返回；为空/占位值返回空串，模板据此不渲染简码 */
function shopCode(s: any): string {
  const c = String(s?.code ?? '').trim()
  return c === '--' || c === '-' ? '' : c
}

const groups = computed<Record<string, any>>(() => {
  const kw = applied.value.trim()
  const out: Record<string, any> = {}
  for (const l of Object.keys(rawGroups.value)) {
    const g = rawGroups.value[l]
    const list = (g.list || []).filter((s: any) => !kw || String(s.name || '').includes(kw) || String(s.fname || '').includes(kw))
    if (list.length) out[l] = { num: list.length, list }
  }
  return out
})

const letters = computed(() => Object.keys(groups.value))
/* 右侧字母索引始终展示完整 A-Z（另加「#」收纳数字/空简码），无数据的分组置灰不可点 */
const ALPHABET = ['#', ...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('')]
const indexLetters = computed(() => ALPHABET)
const totalNum = computed(() => letters.value.reduce((n, l) => n + groups.value[l].num, 0))
const selectedCates = computed(() => cateList.value.filter((c) => cids.value.includes(c.id)))
const allStores = computed(() => {
  const arr: any[] = []
  for (const l of Object.keys(rawGroups.value)) arr.push(...(rawGroups.value[l].list || []))
  return arr.sort((a, b) => Number(b.id) - Number(a.id))
})

// GROUP_LIMIT：每个字母分组默认展示 40 个店铺，正好是 4 列 × 10 行
const GROUP_LIMIT = 40
// groupOpen：按字母记录该分组是否已展开，默认全收起
const groupOpen = reactive<Record<string, boolean>>({})

// groupVisible：返回该字母实际渲染的店铺列表；展开给全部，收起只给前 40 个
function groupVisible(l: string) {
  // 从 groups 里取当前字母的列表，取不到就当空数组，避免 undefined 访问报错
  const list = groups.value[l]?.list || []
  // 已展开直接返回完整列表；未展开用 slice 取前 40 个，不改动原数组
  return groupOpen[l] ? list : list.slice(0, GROUP_LIMIT)
}

// groupMore：判断该字母是否超过默认展示数，决定是否显示右下角按钮
function groupMore(l: string): boolean {
  // 先拿出该分组的完整店铺数；分组不存在时按 0 处理
  const total = groups.value[l]?.list?.length || 0
  // 只有严格大于 40 才需要展开按钮，刚好 40 个不显示
  return total > GROUP_LIMIT
}

// toggleGroup：点右下角按钮时翻转该字母的展开状态，其它字母保持原样
function toggleGroup(l: string) {
  // 取反写回响应式对象，模板里的按钮文案和箭头方向随之更新
  groupOpen[l] = !groupOpen[l]
}

watch(letters, (v) => {
  if (!v.length) {
    activeLetter.value = ''
    return
  }
  if (!v.includes(activeLetter.value)) activeLetter.value = v[0]
}, { immediate: true })

function fmtMD(t: string) {
  if (!t) return ''
  return String(t).slice(5, 10)
}
function applyKeyword() {
  applied.value = keyword.value
}
function removeCate(id: number) {
  cids.value = cids.value.filter((c) => c !== id)
}
function sortAll() {
  sorted.value = true
}
function scrollTo(l: string) {
  // 点右侧字母索引：高亮该字母并滚到对应分组；用页面绝对坐标，避免被列表的 position:relative 影响
  if (!groups.value[l]) return
  activeLetter.value = l
  if (import.meta.client) {
    // 取字母分组的 DOM 节点
    const el = document.getElementById(`100${l}`)
    // 用视口位置 + 当前滚动量算出页面绝对 Y，留 12px 间距；offsetTop 相对 .st-list 算会误滚到页面顶部
    if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - 12, behavior: 'smooth' })
  }
}

useHead({ title: '商家专区 - 电子元器件之家' })
</script>

<style scoped>
/* ==================== 品牌专区 ==================== */
.st-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.st-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.st-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.st-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.st-bar__in a:hover {
  color: var(--c-accent);
}
.st-bar__sep {
  color: var(--c-line);
}
.st-bar__cur {
  color: var(--c-muted);
}

.st-wrap {
  margin-top: 20px;
}

/* ---------- 页头 ---------- */
.st-hero {
  position: relative;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  flex-wrap: wrap;
  min-height: 176px;
  padding: 26px 28px;
  margin-bottom: 16px;
  border-radius: var(--r-md);
  background: linear-gradient(120deg, #0a1119 0%, #16202d 100%);
  overflow: hidden;
  isolation: isolate;
}
.st-hero__bg {
  position: absolute;
  inset: 0;
  z-index: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.st-hero__mask {
  position: absolute;
  inset: 0;
  z-index: 1;
  background: linear-gradient(100deg, rgba(11, 18, 32, 0.94) 0%, rgba(11, 18, 32, 0.78) 46%, rgba(11, 18, 32, 0.34) 100%);
}
.st-hero__txt {
  position: relative;
  z-index: 2;
}
.st-hero__eyebrow {
  margin: 0 0 4px;
  color: var(--c-dark-muted);
  font-family: var(--font-mono);
  font-size: 11.5px;
  letter-spacing: 0.16em;
}
.st-hero__ttl {
  margin: 0 0 8px;
  color: #fff;
  font-size: 28.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.st-hero__sub {
  margin: 0;
  color: var(--c-dark-ink);
  font-size: 14px;
}
.st-hero__stats {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: stretch;
  gap: 0;
  margin: 0;
  padding: 0;
  list-style: none;
}
.st-hero__stats li {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 0 22px;
  border-left: 1px solid var(--c-dark-line);
}
.st-hero__stats li:first-child {
  border-left: 0;
}
.st-hero__stats b {
  color: #fff;
  font-family: var(--font-mono);
  font-size: 24.5px;
  font-weight: 700;
  line-height: 1.1;
}
.st-hero__stats span {
  color: var(--c-dark-muted);
  font-size: 12.5px;
}

/* ---------- 区块 ---------- */
.st-sec {
  padding: 22px 24px 24px;
  margin-bottom: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.st-sec__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}
.st-sec__hint {
  color: var(--c-label);
  font-size: 13px;
}
.st-empty {
  padding: 40px 0;
  margin: 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}

/* ---------- 热门店铺 ---------- */
.st-shops {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 14px;
}
/* ---------- 热门店铺轮播 ---------- */
.st-carousel {
  position: relative;
}
.st-carousel__viewport {
  overflow: hidden;
}
.st-carousel__track {
  display: flex;
  transition: transform 0.55s var(--ease);
  will-change: transform;
}
/* 每一页占满轨道宽度，内部沿用 .st-shops 的 6 列 grid */
.st-carousel .st-shops {
  flex: 0 0 100%;
  min-width: 100%;
  /* 行高不被拉伸：轨道高度取决于最高的一页，最后一页条目少时卡片保持自然高度，避免被拉成大空框 */
  align-content: start;
}
.st-carousel__dots {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin-top: 16px;
}
.st-carousel__dot {
  width: 8px;
  height: 8px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: var(--c-line);
  cursor: pointer;
  transition: var(--ease);
}
.st-carousel__dot.is-active {
  width: 22px;
  border-radius: var(--r-sm);
  background: var(--c-accent);
}
/* 页头右侧翻页控件 */
.st-nav {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-left: auto;
}
.st-nav__btn {
  width: 28px;
  height: 28px;
  padding: 0;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: 16px;
  line-height: 1;
  cursor: pointer;
  transition: var(--ease);
}
.st-nav__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.st-nav__num {
  min-width: 40px;
  color: var(--c-label);
  font-size: 12.5px;
  text-align: center;
}
.st-shop {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 6px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  text-decoration: none;
  transition: var(--ease);
}
.st-shop:hover {
  border-color: var(--c-accent-light);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
/* 只放 logo 的图框：给图留足高度，避免商标被裁成一条 */
.st-shop__logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 76px;
  border-radius: var(--r-xs);
  background: var(--c-bg);
  overflow: hidden;
}
.st-shop__logo img {
  max-width: 88%;
  max-height: 82%;
  object-fit: contain;
  display: block;
}

/* ---------- 两栏 ---------- */
.st-two {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}
.st-two .st-sec {
  margin-bottom: 0;
}

/* 最新入驻头条（st-feature 大 logo 无边框） / 品牌资讯头条（st-news 无边框），均融入白卡 */
.st-feature {
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 4px 6px 14px;
  margin-bottom: 12px;
  border-radius: var(--r-xs);
  text-decoration: none;
  transition: var(--ease);
}
.st-feature:hover {
  background: var(--c-accent-soft);
}
/* st-news：品牌资讯头条——无边框融入白卡，悬停给浅底 */
.st-news {
  display: flex;
  gap: 16px;
  padding: 2px 0 4px;
  margin-bottom: 10px;
  border-radius: var(--r-xs);
  text-decoration: none;
  transition: var(--ease);
}
.st-news:hover {
  background: var(--c-accent-soft);
}
/* st-feature__pic：头条 logo 放大到 170×96（logo 多为横长图，contain 居中） */
.st-feature__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 170px;
  height: 96px;
  border-radius: var(--r-xs);
  background: #fff;
  overflow: hidden;
}
/* st-news__pic：头条封面按 16:9 填满裁切（资讯是宣传图，contain 会留白边） */
.st-news__pic {
  flex: 0 0 auto;
  width: 150px;
  height: 84px;
  border-radius: var(--r-xs);
  background: #fff;
  overflow: hidden;
}
.st-feature__pic img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}
.st-news__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.st-feature__ph {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 18.5px;
  font-weight: 700;
}
.st-news__ph {
  color: var(--c-line);
}
.st-news__ph svg {
  width: 30px;
  height: 30px;
}
.st-feature__info,
.st-news__info {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}
.st-feature__name {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 16px;
  font-weight: 700;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.st-news__ttl {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.st-feature:hover .st-feature__name,
.st-news:hover .st-news__ttl {
  color: var(--c-accent);
}
.st-feature__desc {
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.7;
}
/* st-news__desc：头条摘要放 3 行，对齐参考图 */
.st-news__desc {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.65;
}

/* st-sgrid / st-scard：其余入驻商户的灰底卡片，一排 3 个；名称在上、简介 3 行截断，右下角箭头 */
.st-sgrid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}
.st-scard {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 16px 32px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  text-decoration: none;
  transition: var(--ease);
}
.st-scard:hover {
  background: var(--c-accent-soft);
}
.st-scard__name {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 700;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.st-scard__desc {
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-muted);
  font-size: 12.5px;
  line-height: 1.7;
}
.st-scard__arrow {
  position: absolute;
  right: 14px;
  bottom: 8px;
  color: var(--c-muted);
  font-size: 16px;
  line-height: 1;
  transition: var(--ease);
}
.st-scard:hover .st-scard__arrow {
  color: var(--c-accent);
  transform: translateX(2px);
}

/* st-news-line：品牌资讯排行行——前 3 条序号主题色高亮，其余灰；标题深色，右对齐日期 */
.st-news-line {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 6px;
  border-radius: var(--r-xs);
  text-decoration: none;
  transition: var(--ease);
}
.st-news-line:hover {
  background: var(--c-accent-soft);
}
.st-news-line__num {
  flex: 0 0 auto;
  width: 18px;
  color: var(--c-muted);
  font-size: 14px;
  font-weight: 700;
  text-align: center;
}
.st-news-line__num.is-hot {
  color: var(--c-accent);
}
.st-news-line__name {
  flex: 1 1 auto;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14px;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.st-news-line:hover .st-news-line__name {
  color: var(--c-accent);
}
.st-news-line__date {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12.5px;
}

/* ---------- 筛选区 ---------- */
.st-filter {
  display: grid;
  grid-template-columns: 250px minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}
.st-side {
  padding: 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.st-side__ttl {
  margin: 0 0 14px;
  padding-left: 10px;
  border-left: 3px solid var(--c-accent);
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
.st-srh {
  display: flex;
  align-items: center;
  height: 40px;
  margin-bottom: 18px;
  padding: 0 4px 0 34px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: #fff;
  position: relative;
  transition: var(--ease);
}
.st-srh:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.1);
}
.st-srh__ico {
  position: absolute;
  left: 11px;
  display: inline-flex;
  width: 15px;
  height: 15px;
  color: var(--c-label);
}
.st-srh__ico svg {
  width: 100%;
  height: 100%;
}
.st-srh__input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--c-ink);
  font-family: inherit;
  font-size: 13.5px;
}
/* 聚焦高亮只保留外层 .st-srh:focus-within。输入框自身要清掉全局的 outline(main.css:111)
   和 token-bridge.css:355 的 3px 浅蓝 box-shadow 光环，否则会在输入区画出一圈贴边方框、与右侧按钮拼在一起 */
.st-srh .st-srh__input:focus,
.st-srh .st-srh__input:focus-visible { outline: none; box-shadow: none; }
.st-srh__btn {
  flex: 0 0 auto;
  height: 30px;
  padding: 0 12px;
  border: 0;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease);
}
.st-srh__btn:hover {
  background: var(--c-accent-dark);
}
.st-side__grp + .st-side__grp {
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid var(--c-line);
}
.st-side__k {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 600;
}
.st-side__k em {
  padding: 0 7px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-label);
  font-size: 11.5px;
  font-style: normal;
  font-weight: 500;
}
/* 目录分类：不再限高，让左侧边栏有足够垂直空间展示全部类目（原先 max-height:240px 只露出约 9 项） */
.st-side__scroll {
  overflow: visible;
}
.st-check {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 5px 0;
  color: var(--c-muted);
  font-size: 13.8px;
  cursor: pointer;
}
.st-check:hover {
  color: var(--c-accent);
}
.st-check input {
  width: 14px;
  height: 14px;
  flex: none;
  accent-color: var(--c-accent);
  cursor: pointer;
}
.st-check span {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.st-check__n {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12.3px;
  font-style: normal;
}

/* 右：列表 */
.st-list {
  min-width: 0;
  position: relative;
}
/* 筛选刷新遮罩：半透明盖住列表，旋转图标 + 文案提示正在更新 */
.st-list__mask {
  position: absolute;
  inset: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 200px;
  background: color-mix(in srgb, var(--c-bg) 78%, transparent);
  border-radius: var(--r-sm);
  font-size: 14px;
  color: var(--c-muted);
}
.st-list__spin {
  width: 18px;
  height: 18px;
  border: 2px solid var(--c-line);
  border-top-color: var(--c-accent);
  border-radius: 50%;
  animation: st-spin 0.7s linear infinite;
}
@keyframes st-spin {
  to { transform: rotate(360deg); }
}
.st-chips {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  padding: 10px 14px;
  margin-bottom: 14px;
  border-radius: var(--r-sm);
  background: var(--c-accent-soft);
}
.st-chips__k {
  color: var(--c-accent);
  font-size: 13px;
}
.st-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 26px;
  padding: 0 10px;
  border: 1px solid rgba(10, 111, 214, 0.24);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease);
}
.st-chip svg {
  width: 11px;
  height: 11px;
}
.st-chip:hover {
  background: var(--c-accent);
  border-color: var(--c-accent);
  color: #fff;
}

.st-index {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-wrap: wrap;
  padding: 10px 0;
  margin-bottom: 16px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
}
.st-index__l {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 32px;
  height: 32px;
  padding: 0 7px;
  border: 1px solid transparent;
  border-radius: var(--r-xs);
  color: var(--c-muted);
  font-family: var(--font-mono);
  font-size: 17px;
  text-decoration: none;
  transition: var(--ease);
}
.st-index__l:hover {
  border-color: var(--c-accent);
  background: #fff;
  color: var(--c-accent);
}
/* 无商户的字母：置灰、不可点 */
.st-index__l.is-off {
  color: var(--c-line);
  cursor: default;
}
.st-index__l.is-off:hover {
  border-color: transparent;
  background: transparent;
  color: var(--c-line);
}
.st-index__l.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.st-index__sort {
  margin-left: auto;
  height: 26px;
  padding: 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: #fff;
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: var(--ease);
}
.st-index__sort:hover,
.st-index__sort.is-on {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}

.st-groups {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.st-group__hd {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 8px;
}
.st-group__l {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 30px;
  height: 30px;
  padding: 0 8px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-family: var(--font-mono);
  font-size: 17px;
  font-weight: 700;
}
.st-group__n {
  color: var(--c-label);
  font-size: 12px;
}
.st-group__body {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 2px 12px;
}
/* st-group__toggle：单个字母分组超过 40 个店铺时，右下角出现展开/收起按钮 */
.st-group__toggle {
  display: flex;
  align-items: center;
  gap: 4px;
  margin: 8px 0 0 auto;
  padding: 2px 0;
  border: 0;
  background: transparent;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 12.5px;
  cursor: pointer;
}
.st-group__toggle:hover {
  text-decoration: underline;
}
.st-group__toggle svg {
  width: 12px;
  height: 12px;
  transition: var(--ease);
}
.st-group__toggle svg.is-up {
  transform: rotate(180deg);
}
.st-combined {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 2px 12px;
}
.st-link {
  display: flex;
  align-items: baseline;
  gap: 6px;
  overflow: hidden;
  padding: 6px 8px;
  border-radius: var(--r-xs);
  color: var(--c-muted);
  font-size: 13.5px;
  white-space: nowrap;
  text-decoration: none;
  transition: var(--ease);
}
/* st-link__n：商户名占满剩余宽度，过长才出省略号；简码因此不会被截掉 */
.st-link__n {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
}
/* st-link__code：商户简码，跟在名字后面，字号小一点、颜色弱一档，悬停整行变蓝时同步转蓝 */
.st-link__code {
  flex: 0 0 auto;
  padding: 0 4px;
  border-radius: var(--r-xs);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
}
.st-link:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.st-link:hover .st-link__code {
  background: #fff;
  color: var(--c-accent);
}

/* ---------- 响应式 ---------- */
@media (max-width: 1400px) {
  .st-shops {
    grid-template-columns: repeat(5, minmax(0, 1fr));
  }
  .st-group__body,
  .st-combined {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 1100px) {
  .st-two {
    grid-template-columns: minmax(0, 1fr);
  }
  .st-shops {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
  .st-filter {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (max-width: 760px) {
  .st-hero {
    padding: 18px;
  }
  .st-hero__stats li {
    padding: 0 14px;
  }
  .st-sec {
    padding: 16px;
  }
  .st-shops {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .st-group__body,
  .st-combined {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 480px) {
  .st-shops {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .st-sgrid {
    grid-template-columns: minmax(0, 1fr);
  }
  .st-group__body,
  .st-combined {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
