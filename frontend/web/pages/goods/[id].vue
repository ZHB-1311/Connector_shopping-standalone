<template>
  <!-- D-03：生效清仓商品对游客展示登录引导（不泄露 SKU / 库存 / 价格 / 售后） -->
  <div v-if="clearanceWall" class="gd-gate">
    <div class="gd-gate__box">
      <img v-if="clearanceWall.logoimg" class="gd-gate__img" :src="clearanceWall.logoimg" :alt="clearanceWall.name || '清仓商品'" />
      <h1 class="gd-gate__ttl">{{ clearanceWall.name || '清仓商品' }}</h1>
      <p class="gd-gate__sub">该商品为平台自营清仓商品，登录后可查看完整信息、库存与售后规则。</p>
      <NuxtLink class="gd-gate__btn" :to="`/login?redirect=${encodeURIComponent(route.fullPath)}`">登录查看</NuxtLink>
      <NuxtLink class="gd-gate__link" to="/clearance">返回清仓列表</NuxtLink>
    </div>
  </div>

  <div v-else-if="detail" class="goods-detail-page">
    <!-- 面包屑：首页 > 分类目录 > 一级分类 > 二级分类 > 商品名（与旧站 goods/detail.html 的 {$cinfo} 一致） -->
    <div class="bar">
      <div class="container bar-div">
        首页 &gt;
        <NuxtLink to="/cate/cates"> 分类目录</NuxtLink> &gt;
        <template v-for="c in catePath" :key="c.id">
          <NuxtLink :to="`/cate/${c.id}`"> {{ cateName(c.name) }} </NuxtLink> &gt;
        </template>
        <span>{{ detail.name }}</span>
      </div>
    </div>

    <!-- 盖楼导航：同一盖楼码(glm)下的商品按楼层平铺在同一页，点击滚动定位（与 test 旧站一致） -->
    <nav v-if="hasFloors && !floorsHidden" class="gd-floors" :class="{ 'is-footer-hidden': floorsAtFooter }" aria-label="同款楼层">
      <a class="gd-floors__close" href="javascript:;" title="收起楼层导航" @click.prevent="floorsHidden = true">✕</a>
      <a
        v-for="f in floors"
        :key="f.id"
        class="gd-floors__item"
        :class="{ 'is-active': f.floor === activeFloor }"
        href="javascript:;"
        :title="`${f.floor}F · ${f.name}`"
        @click.prevent="scrollToFloor(f.floor)"
      >{{ f.floor }}F</a>
    </nav>

    <!-- 盖楼平铺：同盖楼码的每一层商品块依次渲染（每块自带 N F 角标） -->
    <GoodsFloor
      v-for="f in floors"
      :key="f.id"
      :ref="(el: any) => setFloorRef(el, f.floor)"
      :detail="f"
      :floor="f.floor"
      :total-floors="floors.length"
      :is-admin="isStaff"
      :is-vip="isVip"
      :logged-in="loggedIn"
      :is-floor-first="f.floor === 1"
      :init-pin="Number(f.id) === id ? String(route.query.pin || '') : ''"
      :login-redirect="route.fullPath"
      @refresh="refresh"
      @toast="showToast"
    />
  </div>

  <div v-else class="gd-empty">
    <span class="gd-empty__ico">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
        <path d="M4 8.5 12 13l8-4.5M12 13v7" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
        <path d="M9 6.3 17 10.8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
      </svg>
    </span>
    <h2 class="gd-empty__title">商品不存在</h2>
    <p class="gd-empty__desc">该商品可能已下架，或链接已失效</p>
    <div class="gd-empty__acts">
      <NuxtLink class="gd-empty__btn gd-empty__btn--primary" to="/">返回首页</NuxtLink>
      <NuxtLink class="gd-empty__btn" to="/cate/cates">浏览全部商品</NuxtLink>
    </div>
  </div>

  <!-- 悬浮操作舱：主操作区滚出视口后出现 -->
  <Transition name="gd-dock">
    <div v-if="detail && showDock" class="gd-dock">
      <div class="gd-dock__goods">
        <span class="gd-dock__name" :title="activeDetail?.name">{{ activeDetail?.name }}</span>
        <span class="gd-dock__meta sku">{{ activeDetail?.sku || '—' }}</span>
      </div>
      <span class="gd-dock__price num">
        <i>¥</i>{{ dockPrice > 0 ? money(dockPrice) : '面议' }}
      </span>
      <button type="button" class="gd-dock__btn" @click="onDockBuy">立即购买</button>
    </div>
  </Transition>

  <!-- 底部对比栏 + 对比表弹窗：楼层里的「对比」按钮往这里的状态写数据 -->
  <CompareBar @toast="showToast" />

  <!-- 站内轻提示 -->
  <Teleport to="body">
    <Transition name="gd-toast">
      <div v-if="toast" class="gd-toast" role="status">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5.5 12.5 4.4 4.4L18.5 8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <span>{{ toast }}</span>
        <!-- 可选跳转链接（如「开通会员」），红色加粗 -->
        <NuxtLink v-if="toastLink" :to="toastLink.to" class="gd-toast__link">{{ toastLink.text }}</NuxtLink>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
usePageCss('goods', 'viewer')
import { apiGet, money } from '~/composables/useApi'

const route = useRoute()
const id = Number(route.params.id || 0)

const { loggedIn, user } = useAuth()

// 管理员(group_id=1) / 运维(group_id=2)：可见原图与原始下载；普通用户仅见带水印版本
const isStaff = computed(() => [1, 2].includes(Number(user.value?.group_id || 0)))

// 面包屑分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()

// isVip:是否会员——分组为 VIP(3) 或有生效中的付费会员卡(svip);控制「资料下载」页签毛玻璃解锁态
const isVip = computed(() => Number(user.value?.group_id || 0) === 3 || Number(user.value?.svip || 0) === 1)

const { data, refresh } = await useAsyncData(`goods-${id}`, async () => {
  try {
    const res = await apiGet<any>('/api/goods/detail', { id })
    return { res }
  } catch (e: any) {
    return { res: null, error: { code: Number(e?.code || 0), msg: e?.message || '', data: e?.data || null } }
  }
})

const detail = computed(() => data.value?.res?.goodsDetail || null)
// D-03：游客访问生效清仓商品 → 401 + 登录引导（后端只返回 id/name/logoimg）
const clearanceWall = computed<any | null>(() => {
  const err = (data.value as any)?.error
  return err && Number(err.code) === 401 ? (err.data || {}) : null
})

/* 盖楼：同盖楼码(glm)下的全部商品（含完整明细），按楼层顺序平铺。
   后端 floorDetails 仅在多楼层时返回；单商品时退化为一个楼层。 */
const floors = computed<any[]>(() => {
  const res: any = data.value?.res || {}
  const list = Array.isArray(res.floorDetails) ? res.floorDetails : []
  if (list.length) {
    // 主商品的收藏态由详情接口单独返回，注入到对应楼层
    return list.map((f: any) => (Number(f.id) === id ? { ...f, favorite: res.favorite } : f))
  }
  const d = res.goodsDetail
  return d ? [{ ...d, floor: 1, favorite: res.favorite }] : []
})
const hasFloors = computed(() => floors.value.length > 1)
const routeFloor = computed(() => Number(floors.value.find((f: any) => Number(f.id) === id)?.floor) || 1)

const rskus = computed<string[]>(() => {
  const d: any = detail.value || {}
  return Array.isArray(d.rskus) ? d.rskus : []
})

/* 面包屑分类路径（一级分类 → 二级分类）：后端 getDetail() 按旧站 {$cinfo} 口径给出 */
const catePath = computed<Array<{ id: number; name: string }>>(() => {
  const list = (detail.value as any)?.catePath
  return Array.isArray(list) ? list : []
})

/* ---------- 楼层导航：当前楼层跟踪 + 滚动定位 ---------- */
const floorsHidden = ref(false)
// floorsAtFooter：页脚是否进入视口；为 true 时收起楼层导航，避免固定定位压住页脚
const floorsAtFooter = ref(false)
const activeFloor = ref(1)
const activeDetail = computed<any>(() => floors.value.find((f: any) => f.floor === activeFloor.value) || floors.value[0] || null)

const floorRefs = ref<Record<number, any>>({})
function setFloorRef(el: any, floor: number) {
  if (el) floorRefs.value[floor] = el
  else delete floorRefs.value[floor]
}

/* 悬浮舱单价：取该楼层组件暴露的 unitPrice（按梯度/当前 pin 位算出来的，可能为 0=面议），
   拿不到实例时才回退商品基准价，避免舱里显示 ¥0.17 而右侧面板显示「面议」 */
const dockPrice = computed(() => {
  const inst: any = floorRefs.value[activeFloor.value]
  const up = Number(inst?.unitPrice)
  if (inst && Number.isFinite(up)) return up
  return Number(activeDetail.value?.price || 0)
})

// floorStopTop：算某楼层跳转时视口顶部该停的文档 Y，停在上一楼层整张商品卡的底边（红线分界处），不露上一层的其它内容
function floorStopTop(n: number): number {
  // 先取目标楼层卡片，拿不到就返回 0（页面顶部）
  const el = document.getElementById('p' + n)
  // 目标卡片还没渲染就交给后续重试，不算落点
  if (!el) return 0
  // 按 floors 数组顺序找上一楼层，楼层号可能跳号（1/2/4），不能用 n-1
  const idx = floors.value.findIndex((f: any) => f.floor === n)
  // idx<=0 说明目标就是首层，没有上一楼层
  const prev = idx > 0 ? floors.value[idx - 1] : null
  // 有上一楼层才去算底部 Tab 区的底边：那正是橙色 20px 留白（margin）的顶边
  if (prev) {
    // 先拿上一楼层卡片，再在其中限定取 #detail_tabSec，避免同页多个同 id 元素串位
    const prevCard = document.getElementById('p' + prev.floor)
    // 上一张卡片的 Tab 区存在才继续
    const tabSec = prevCard?.querySelector('#detail_tabSec')
    // 元素存在且已渲染才继续
    if (tabSec) {
      // 取 Tab 区视口矩形，getBoundingClientRect 只算 border box，不含下方 20px margin
      const r = tabSec.getBoundingClientRect()
      // 高度为 0 说明还没渲染好，跳过走兜底
      if (r.height > 0) {
        // border 底边文档绝对 Y = 视口内底边 + 已滚距离，视口顶部就落在橙色带顶边
        return Math.max(0, r.bottom + window.pageYOffset)
      }
    }
  }
  // 兜底：首层或上一楼层 PDF 区隐藏时，仍用目标卡片自身顶部
  return Math.max(0, el.getBoundingClientRect().top + window.pageYOffset)
}

// scrollToFloor：点左侧 N F 按钮时，把视口顶部停在上一楼层 PDF 框底边，不露上一层的资料表格
function scrollToFloor(n: number) {
  // 只在浏览器端滚动，SSR 阶段没有 window 对象
  if (!import.meta.client) return
  // 先把高亮切到目标楼层，按钮状态立即响应，不等平滑滚动结束
  activeFloor.value = n
  // 用公共函数算落点：上一楼层 PDF 框底边（首层兜底为卡片顶部）
  const target = floorStopTop(n)
  // 平滑滚动到目标位置
  window.scrollTo({ top: target, behavior: 'smooth' })
}

/* ---------- 站内轻提示 ---------- */
const toast = ref('')
/* toastLink:轻提示里可选的跳转链接（{ text, to }），与文案一起显示，2.2 秒后一起消失 */
const toastLink = ref<{ text: string; to: string } | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | null = null
/* showToast:显示顶部轻提示；$link 传了就同时显示跳转链接（红色），到时一起消失 */
function showToast(msg: string, link?: { text: string; to: string }) {
  // 文案
  toast.value = msg
  // 可选链接；没传就清空，避免沿用上一条的链接
  toastLink.value = link || null
  // 重新计时，保证连续提示不提前消失
  if (toastTimer) clearTimeout(toastTimer)
  // 2.2 秒后连同链接一起收起
  toastTimer = setTimeout(() => {
    toast.value = ''
    toastLink.value = null
  }, 2200)
}

/* ---------- 悬浮操作舱：滚过首屏后出现 ---------- */
const showDock = ref(false)
function onScroll() {
  const y = window.pageYOffset || document.documentElement.scrollTop || 0
  showDock.value = y > 600
  // 当前楼层 = 最后一个顶部已越过参考线的楼层
  let cur = 1
  for (const f of floors.value) {
    const el = document.getElementById('p' + f.floor)
    if (el && el.getBoundingClientRect().top <= 140) cur = f.floor
  }
  activeFloor.value = cur
  // 取默认布局里的页脚节点；找不到时不当成遮挡，保持楼层导航可见
  const foot = document.querySelector('footer.dk-foot')
  // 页脚顶边距视口底部不足 24px 就算已进入视口，提前收起楼层导航
  floorsAtFooter.value = !!foot && foot.getBoundingClientRect().top < window.innerHeight - 24
}

async function onDockBuy() {
  const inst = floorRefs.value[activeFloor.value]
  if (inst?.buyNow) await inst.buyNow()
}

/* 进入页面时定位到当前楼层（与 test 旧站一致）。
   图片 / PDF(iframe) 逐步加载会让页面高度变化，单次滚动容易落偏，
   故在 hydration 后按几档延时重试，并在用户手动滚动后立即停止接管。 */
let userScrolled = false
// scrollToRouteFloor：直达非首层商品链接时，把视口顶部停在上一楼层 PDF 框底边（无动画）
function scrollToRouteFloor() {
  // 用户自己滚动过就停止接管，避免抢走用户的滚动位置
  if (userScrolled) return
  // 复用同一个公共函数，保证点按钮和直达链接的落点一致
  const target = floorStopTop(routeFloor.value)
  // 无动画立即定位
  window.scrollTo({ top: target, behavior: 'auto' })
}

onMounted(() => {
  if (!import.meta.client) return
  activeFloor.value = routeFloor.value
  const markUserScrolled = () => {
    userScrolled = true
  }
  window.addEventListener('wheel', markUserScrolled, { passive: true, once: true })
  window.addEventListener('touchstart', markUserScrolled, { passive: true, once: true })
  window.addEventListener('scroll', onScroll, { passive: true })
  // 首屏渲染后先算一次遮挡状态，避免直接定位到页脚附近时楼层导航仍挡着
  onScroll()

  nextTick(scrollToRouteFloor)
  setTimeout(scrollToRouteFloor, 400)
  setTimeout(scrollToRouteFloor, 1200)
  if (document.readyState !== 'complete') {
    window.addEventListener('load', () => setTimeout(scrollToRouteFloor, 80), { once: true })
  }
})

onUnmounted(() => {
  if (import.meta.client) {
    window.removeEventListener('scroll', onScroll)
    if (toastTimer) clearTimeout(toastTimer)
  }
})

useHead(() => ({
  title: clearanceWall.value
    ? `${clearanceWall.value.name || '清仓商品'}（登录查看） - 电子元器件之家`
    : detail.value ? `${detail.value.seo_title || detail.value.name} - 电子元器件之家` : '商品详情',
  meta: [
    ...(clearanceWall.value ? [{ name: 'robots', content: 'noindex,follow' }] : []),
    { name: 'description', content: detail.value?.seo_desc || detail.value?.name || '' },
    {
      name: 'keywords',
      content: [rskus.value.join(','), detail.value?.sku, detail.value?.seo_keywords || detail.value?.name]
        .filter(Boolean)
        .join(',')
    }
  ]
}))
</script>

<style scoped>
/* 大屏（≥1600px）容器收窄为 1200px 居中：全局容器此时会拉宽到 1560px。
   token-bridge.css 用 max-width: var(--max) !important 控制容器宽度，
   故这里在页面根上覆盖 --max（自定义属性随继承生效），并以同等 !important 兜底，仅影响本页。
   商品块已抽到 GoodsFloor.vue，容器在子组件内，须用 :deep() 才能命中。 */
@media (min-width: 1600px) {
  .goods-detail-page {
    --max: 1200px;
  }
  .goods-detail-page :deep(.container) {
    max-width: 1200px !important;
  }
}

/* ---------- 盖楼导航：固定在左侧，仅多层时出现 ----------
   不再按整个视口居中，而是按「导航条以下的区域」居中：
   top: calc(50% + 160px) 等价于 (342px + 视口高度) / 2，保证上边界从 342px 起；
   最大高度再留 22px 底部余量，楼层多时内部滚动，关闭按钮 top:-20px 也仍在导航条下方。 */
.gd-floors {
  position: fixed;
  left: 50%;
  top: calc(50% + 160px);
  transform: translateY(-50%);
  margin-left: -660px;
  z-index: 900;
  display: flex;
  flex-direction: column;
  align-items: center;
  max-height: calc(100vh - 364px);
  overflow-y: auto;
  scrollbar-width: none;
  transition: opacity 0.18s ease, visibility 0.18s;
}
/* 页脚进入视口时淡出并禁用点击，避免固定楼层的按钮压住页脚内容 */
.gd-floors.is-footer-hidden {
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
}
.gd-floors::-webkit-scrollbar {
  width: 0;
}
.gd-floors::after {
  content: '';
  position: absolute;
  left: 15px;
  top: 0;
  width: 1px;
  height: 100%;
  background: var(--c-accent);
  z-index: 0;
}
.gd-floors__close {
  position: absolute;
  right: -10px;
  top: -20px;
  z-index: 3;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #959595;
  color: #fff;
  font-size: 12.5px;
  line-height: 20px;
  text-align: center;
  text-decoration: none;
  transition: box-shadow 0.2s ease;
}
.gd-floors__close:hover {
  box-shadow: 1px 1px 5px 1px #5f5555;
}
.gd-floors__item {
  position: relative;
  z-index: 2;
  width: 30px;
  height: 30px;
  margin-bottom: 10px;
  border-radius: 50%;
  background: var(--c-accent);
  color: #fff;
  font-size: 14.5px;
  line-height: 30px;
  text-align: center;
  text-decoration: none;
  font-variant-numeric: tabular-nums;
  transition: background 0.2s ease;
}
.gd-floors__item:last-child {
  margin-bottom: 0;
}
.gd-floors__item:hover,
.gd-floors__item.is-active {
  background: var(--c-hot);
  color: #fff;
}
@media (max-width: 1359px) {
  .gd-floors {
    display: none;
  }
}
/* 矮屏保护：窗口高度不足 560px 时直接收起楼层导航，避免重新顶到站头 */
@media (max-height: 560px) {
  .gd-floors {
    display: none;
  }
}

/* 收藏按钮激活态（goods.css 的 .bjdbnt 用了 !important 强制色，这里同步提权） */
.goods-detail-page :deep(.coll.is-on) {
  background: var(--c-accent) !important;
  color: #fff !important;
}

/* ---------- 商品不存在：空态卡片 ---------- */
.gd-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  max-width: 560px;
  margin: 80px auto;
  padding: 48px 28px 44px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: #fff;
  box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
  text-align: center;
}
.gd-empty__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 72px;
  height: 72px;
  margin-bottom: 18px;
  border-radius: 50%;
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.gd-empty__ico svg {
  width: 38px;
  height: 38px;
}
.gd-empty__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: 20.5px;
  font-weight: 700;
}
.gd-empty__desc {
  margin: 0 0 24px;
  color: var(--c-label);
  font-size: 14px;
}
.gd-empty__acts {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 12px;
}
.gd-empty__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 40px;
  padding: 0 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  color: var(--c-muted);
  font-size: 14.5px;
  text-decoration: none;
  transition: all 0.2s ease;
}
.gd-empty__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.gd-empty__btn--primary {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.gd-empty__btn--primary:hover {
  border-color: var(--c-accent-dark);
  background: var(--c-accent-dark);
  color: #fff;
}
@media (max-width: 900px) {
  .gd-empty {
    margin: 40px 12px;
    padding: 36px 18px 32px;
  }
}

/* ---------- 悬浮操作舱 ---------- */
.gd-dock {
  position: fixed;
  left: 50%;
  bottom: 22px;
  z-index: 90;
  display: flex;
  align-items: center;
  gap: 10px;
  max-width: 620px;
  padding: 7px 8px 7px 16px;
  border-radius: var(--r-pill);
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 16px 44px rgba(15, 23, 42, 0.18);
  backdrop-filter: saturate(1.6) blur(12px);
  transform: translateX(-50%);
}
/* gd-dock__goods：胶囊左侧文字区，商品名在上、料号在下，整块可被压缩省略 */
.gd-dock__goods {
  display: flex;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
  max-width: 190px;
}
.gd-dock__name {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 13.5px;
  font-weight: 600;
  line-height: 1.3;
  white-space: nowrap;
  text-overflow: ellipsis;
}
/* gd-dock__meta：料号行，弱化色，超长省略 */
.gd-dock__meta {
  overflow: hidden;
  color: var(--c-muted);
  font-size: 12px;
  line-height: 1.3;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.gd-dock__price {
  flex: 0 0 auto;
  margin-left: auto;
  color: var(--c-price);
  font-size: 18.5px;
  font-weight: 700;
}
.gd-dock__price i {
  margin-right: 1px;
  font-size: 12.5px;
  font-style: normal;
}
.gd-dock__btn {
  flex: 0 0 auto;
  height: 34px;
  padding: 0 18px;
  border: 0;
  border-radius: var(--r-pill);
  background: linear-gradient(135deg, #1d6fe8, var(--c-accent));
  box-shadow: 0 6px 16px rgba(0, 148, 232, 0.3);
  color: #fff;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease, all 0.2s ease-in-out);
}
.gd-dock__btn:hover:not(:disabled) {
  transform: translateY(-1px);
}
.gd-dock__btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.gd-dock-enter-active,
.gd-dock-leave-active {
  transition: opacity 0.24s ease, transform 0.24s ease;
}
.gd-dock-enter-from,
.gd-dock-leave-to {
  opacity: 0;
  transform: translate(-50%, 16px);
}

/* ---------- 站内轻提示 ---------- */
.gd-toast {
  position: fixed;
  left: 50%;
  top: 96px;
  z-index: 3200;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px 12px 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  box-shadow: 0 16px 40px rgba(15, 23, 42, 0.16);
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 500;
  transform: translateX(-50%);
}
.gd-toast > svg {
  flex: 0 0 auto;
  width: 18px;
  height: 18px;
  color: var(--c-green);
}
.gd-toast__link {
  padding-left: 10px;
  border-left: 1px solid var(--c-line);
  /* 跳转链接统一用站点主红色，和普通说明文字区分开 */
  color: var(--c-hot);
  font-size: 13.5px;
  font-weight: 700;
  text-decoration: none;
}
.gd-toast__link:hover {
  text-decoration: underline;
}
.gd-toast-enter-active,
.gd-toast-leave-active {
  transition: opacity 0.24s ease, transform 0.24s ease;
}
.gd-toast-enter-from,
.gd-toast-leave-to {
  opacity: 0;
  transform: translate(-50%) translateY(-10px);
}

@media (max-width: 900px) {
  .gd-dock {
    left: 12px;
    right: 12px;
    max-width: none;
    transform: none;
    border-radius: var(--r-md);
  }
  .gd-dock-enter-from,
  .gd-dock-leave-to {
    transform: translateY(16px);
  }
}

/* 清仓登录引导（D-03） */
.gd-gate {
  padding: 40px 16px 60px;
  background: var(--c-bg);
}
.gd-gate__box {
  display: flex;
  flex-direction: column;
  align-items: center;
  max-width: 560px;
  margin: 0 auto;
  padding: 40px 32px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
  text-align: center;
}
.gd-gate__img {
  max-width: 220px;
  max-height: 220px;
  margin-bottom: 20px;
  object-fit: contain;
}
.gd-gate__ttl {
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 20.5px;
  font-weight: 800;
  line-height: 1.45;
}
.gd-gate__sub {
  margin: 0 0 24px;
  color: var(--c-muted);
  font-size: 14px;
  line-height: 1.8;
}
.gd-gate__btn {
  display: inline-block;
  min-width: 160px;
  padding: 11px 28px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-size: 14.5px;
  font-weight: 600;
  text-decoration: none;
  box-shadow: 0 8px 20px rgba(10, 111, 214, 0.24);
}
.gd-gate__btn:hover {
  background: var(--c-accent-dark);
}
.gd-gate__link {
  margin-top: 16px;
  color: var(--c-label);
  font-size: 13px;
  text-decoration: none;
}
.gd-gate__link:hover {
  color: var(--c-accent);
}
</style>
