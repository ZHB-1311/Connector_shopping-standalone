<template>
  <div class="tb">

    <!-- ===== 01 首屏横幅：spics 轮播（多张自动播放 + 圆点，悬停暂停）；一张图都没有时回落成文字首屏 ===== -->
    <section class="tb-hero">
      <!-- 有横幅图：横向滑轨轮播 + 左侧文字覆盖（对齐参考图首屏） -->
      <div v-if="banners.length" class="tb-slider" @mouseenter="slideStop" @mouseleave="slidePlay">
        <div class="tb-slidetrack" :style="{ transform: `translateX(-${slideIdx * 100}%)` }">
          <div v-for="(b, i) in banners" :key="i" class="tb-slide">
            <img :src="b" :alt="`${name} 横幅 ${i + 1}`">
          </div>
        </div>
        <!-- 覆盖层：白色渐变遮罩保证文字可读，标题=主营一句话（没有就用店名）+ 描边按钮 -->
        <div class="tb-hero__cover">
          <h1 class="tb-hero__title">{{ heroTitle }}</h1>
          <NuxtLink class="tb-btn--ghost" :to="catalogTo">查看全部型号</NuxtLink>
        </div>
        <!-- 圆点：多于一张图才显示，点按直接切到对应张 -->
        <div v-if="banners.length > 1" class="tb-dots">
          <button
            v-for="(b, i) in banners"
            :key="i"
            type="button"
            :class="{ 'is-on': slideIdx === i }"
            :aria-label="`第 ${i + 1} 张横幅`"
            @click="slideTo(i)"
          />
        </div>
      </div>

      <!-- 没传横幅图：占位首屏，居中店名 + 主营一句话 + 主按钮 -->
      <div v-else class="tb-hero__text">
        <h1 class="tb-hero__name">{{ name || '欢迎访问本店官网' }}</h1>
        <p v-if="ys" class="tb-hero__ys">{{ ys }}</p>
        <NuxtLink class="tb-btn" :to="catalogTo">查看全部型号</NuxtLink>
      </div>
    </section>

    <!-- ===== 02 产品展示：销量前 6 的商品卡（两行三列，图 + 灰条商品名，不露价）；缺图显示灰色占位 ===== -->
    <section class="tb-sec">
      <div class="container">
        <div class="tb-headrow">
          <h2 class="tb-title">产品展示</h2>
          <NuxtLink class="tb-more" :to="catalogTo">全部型号 &gt;</NuxtLink>
        </div>
        <div class="tb-prodgrid">
          <NuxtLink v-for="g in productCards" :key="g.id" class="tb-prod" :to="`/goods/${g.id}`">
            <span class="tb-prod__img">
              <img v-if="g.img" :src="g.img" :alt="g.name" loading="lazy">
              <span v-else class="tb-ph">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="9" cy="9.5" r="1.7" fill="currentColor" /><path d="m6 16.5 4-4 3 3 2.5-2.5 2.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </span>
            </span>
            <span class="tb-prod__bar" :title="g.name">{{ g.name }}</span>
          </NuxtLink>
        </div>
        <p v-if="!productCards.length" class="tb-empty">该店铺暂无在售型号</p>
      </div>
    </section>

    <!-- ===== 03 公司实景：照片卡横滚（溢出才出现左右箭头）；没传图给 4 张占位卡保持版式 ===== -->
    <section class="tb-sec tb-sec--alt">
      <div class="container">
        <h2 class="tb-title">公司实景</h2>
        <div class="tb-gallery">
          <button v-if="galleryArrow" class="tb-arrow tb-arrow--l" type="button" aria-label="向左滚动" @click="galleryScroll(-1)">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 5 8 12l6.5 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
          <ul ref="photosEl" class="tb-photos">
            <li v-for="(p, i) in galleryPics" :key="i" class="tb-photo">
              <img v-if="p" :src="p" :alt="`${name} 公司实景 ${i + 1}`" loading="lazy">
              <span v-else class="tb-ph">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="9" cy="9.5" r="1.7" fill="currentColor" /><path d="m6 16.5 4-4 3 3 2.5-2.5 2.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </span>
              <i class="tb-photo__bar" />
            </li>
          </ul>
          <button v-if="galleryArrow" class="tb-arrow tb-arrow--r" type="button" aria-label="向右滚动" @click="galleryScroll(1)">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 5 6.5 7-6.5 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
        </div>
      </div>
    </section>

    <!-- ===== 04 关于我们：左照片 + 右侧店名/简介 + 三个大数字；页面到此为止（新闻/资质/合作品牌/联系我们不在此模板展示） ===== -->
    <section id="company" class="tb-sec">
      <div class="container">
        <h2 class="tb-title">关于我们</h2>
        <div class="tb-about">
          <div class="tb-about__img">
            <img v-if="aboutImg" :src="aboutImg" :alt="name" loading="lazy">
            <span v-else class="tb-ph">
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="9" cy="9.5" r="1.7" fill="currentColor" /><path d="m6 16.5 4-4 3 3 2.5-2.5 2.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
          </div>
          <div class="tb-about__body">
            <h3 class="tb-about__name">{{ name }}</h3>
            <div class="tb-about__desc" :class="{ 'is-clamp': !descOpen && longDesc }">
              <p v-for="(p, i) in descParas" :key="i">{{ p }}</p>
              <p v-if="!descParas.length" class="is-empty">该店铺还没有填写公司介绍。</p>
            </div>
            <button v-if="longDesc" class="tb-morebtn" type="button" @click="descOpen = !descOpen">{{ descOpen ? '收起' : '展开全文' }}</button>
            <dl class="tb-stats">
              <div v-for="s in stats" :key="s.label" class="tb-stat">
                <dd>{{ s.value }}<i v-if="s.plus">+</i></dd>
                <dt>{{ s.label }}</dt>
              </div>
            </dl>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
// StoreTplB：B 数据专业 —— 参考图版式：首屏横幅轮播 + 产品分类 + 公司实景 + 关于我们。
// 新闻/资质/合作品牌/联系我们不在此模板展示；图片素材缺货的地方一律渲染灰色占位符，保证版式完整。
// props：info 店铺详情（spics/shop_pic 已由后端解码成数组）；cate 店铺类目树；goods { list, total } 在售商品
const props = defineProps<{ info: any; cate?: any[]; goods?: any[] }>()

// ===== 基础字段 =====
// name：店铺名，文字首屏标题与关于我们都用它
const name = computed(() => String(props.info?.name || '').trim())
// ys：主营一句话，文字首屏副标题与横幅覆盖标题用
const ys = computed(() => String(props.info?.ys || '').trim())
// heroTitle：横幅覆盖的大标题——优先主营一句话，没有就用店名
const heroTitle = computed(() => ys.value || name.value || '欢迎访问本店官网')
// catalogTo：产品中心（独立路由 /store/:id/product），首屏按钮与分类卡跳转都用它
const catalogTo = computed(() => `/store/${props.info?.id}/product`)

// ===== 图片资源 =====
// spics：首页轮播图（后端已把 JSON 解码成数组，这里只做脏值兜底清洗）
const spics = computed<string[]>(() => {
  // 非数组一律当空，避免脏数据让 v-for 报错
  const arr = Array.isArray(props.info?.spics) ? props.info.spics : []
  // 逐个转字符串并去掉空项
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)
})
// shopPics：公司实景图，清洗口径与 spics 一致
const shopPics = computed<string[]>(() => {
  // 非数组当空
  const arr = Array.isArray(props.info?.shop_pic) ? props.info.shop_pic : []
  // 转字符串并去空
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)
})

// ===== 01 首屏轮播 =====
// banners：横幅图列表（就是清洗后的 spics），单独命名让模板语义更直白
const banners = computed<string[]>(() => spics.value)
// slideIdx：当前轮播显示第几张（下标从 0 开始）
const slideIdx = ref(0)
// slideTimer：自动播放定时器句柄，组件卸载时必须清掉，避免内存泄漏
let slideTimer: ReturnType<typeof setInterval> | null = null
// slidePlay：启动自动播放；只有多于一张图才有意义，重复调用不叠加定时器
function slidePlay() {
  // 单张图或已有定时器就直接返回
  if (banners.value.length <= 1 || slideTimer) return
  // 每 5 秒切到下一张，取余实现首尾循环
  slideTimer = setInterval(() => { slideIdx.value = (slideIdx.value + 1) % banners.value.length }, 5000)
}
// slideStop：暂停自动播放（鼠标悬停 / 组件卸载时调用），清掉定时器
function slideStop() {
  // 没有定时器就不用清
  if (!slideTimer) return
  // 停掉定时并置空句柄
  clearInterval(slideTimer)
  slideTimer = null
}
// slideTo：点圆点手动切到第 i 张，并重置计时，避免刚点完就被自动切走
function slideTo(i: number) {
  // 更新当前张
  slideIdx.value = i
  // 重置自动播放计时
  slideStop()
  slidePlay()
}
// onMounted：客户端挂载后启动自动播放（SSR 阶段不能碰定时器）
onMounted(() => {
  // 多于一张图才开播
  if (banners.value.length > 1) slidePlay()
})
// onUnmounted：卸载时停掉定时器
onUnmounted(() => slideStop())

// ===== 02 产品展示 =====
// cateTree：店铺类目树（desc 接口 cate_list），主营类目数仍用它
const cateTree = computed<any[]>(() => (Array.isArray(props.cate) ? props.cate : []))
// goodsList：在售商品数组（后端按销量倒序返回），产品展示卡的数据源
const goodsList = computed<any[]>(() => (Array.isArray(props.goods?.list) ? props.goods!.list : []))

// firstImg：取商品首图，兼容数组与 JSON 字符串两种历史存法（与 A 模板同口径）
function firstImg(g: any): string {
  // 依次尝试轮播图、主图字段
  let arr = g?.slider_image ?? g?.logoimg ?? ''
  // 字符串可能是 JSON 数组，先尝试解析
  if (typeof arr === 'string') {
    // 解析失败就当单张裸路径
    try { arr = JSON.parse(arr) } catch { arr = arr ? [arr] : [] }
  }
  // 解析结果不是数组就包一层
  if (!Array.isArray(arr)) arr = arr ? [arr] : []
  // 取第一张有效图
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)[0] || ''
}

// productCards：产品展示卡——按销量取前 6 个商品（两行三列）；缺图给空串（模板渲染占位）
const productCards = computed(() =>
  // 截取前 6 并映射成卡片形状
  goodsList.value.slice(0, 6).map((g: any) => ({
    // 商品 id，v-for 的 key 与跳转参数
    id: Number(g.id),
    // 商品名，灰条文案；名字缺失时回退料号
    name: String(g.name || '').trim() || String(g.sku || '').trim() || '未命名商品',
    // 主图，取不到为空串（显示占位）
    img: firstImg(g)
  }))
)

// ===== 03 公司实景 =====
// galleryPics：实景照片列表；一张都没传时给 4 个空串占位卡，保持参考图的版式
const galleryPics = computed<string[]>(() => {
  // 有图就全部展示（横滚不截断）
  if (shopPics.value.length) return shopPics.value
  // 没图给 4 个占位
  return ['', '', '', '']
})
// photosEl：横滚容器 DOM 引用，量溢出与滚动都靠它
const photosEl = ref<HTMLElement | null>(null)
// galleryArrow：照片是否横向溢出（决定显不显示左右箭头）
const galleryArrow = ref(false)
// measureGallery：量横滚区是否溢出（scrollWidth > clientWidth），决定箭头显隐；必须在 DOM 渲染后调用
function measureGallery() {
  // SSR 阶段或还没渲染时直接返回
  if (!import.meta.client || !photosEl.value) return
  // 有溢出才需要箭头（+1 容差避免小数像素误判）
  galleryArrow.value = photosEl.value.scrollWidth > photosEl.value.clientWidth + 1
}
// galleryScroll：点箭头把横滚区向前/向后滚动一张卡的宽度
function galleryScroll(dir: 1 | -1) {
  // 没渲染就别滚
  if (!photosEl.value) return
  // 取第一张卡的宽度当步长，量不到就用容器宽的 1/4
  const step = (photosEl.value.querySelector('.tb-photo') as HTMLElement | null)?.clientWidth || photosEl.value.clientWidth / 4
  // 带平滑动画滚动（步长额外加一份卡间间隙，落点正好对齐下一张）
  photosEl.value.scrollBy({ left: dir * (step + 20), behavior: 'smooth' })
}
// onMounted：首次测量 + 窗口尺寸变化时重新测量
onMounted(() => {
  // 首次测量
  measureGallery()
  // 监听窗口变化
  window.addEventListener('resize', measureGallery)
})
// onUnmounted：解绑监听
onUnmounted(() => window.removeEventListener('resize', measureGallery))

// ===== 04 关于我们 =====
// descOpen：简介是否展开
const descOpen = ref(false)
// descParas：简介剥标签切段
const descParas = computed<string[]>(() => {
  // 去 HTML 标签并统一换行符
  const raw = String(props.info?.desc || '').replace(/<[^>]+>/g, '').replace(/\r\n?/g, '\n')
  // 按换行切段并去空白
  return raw.split(/\n+/).map((s) => s.trim()).filter(Boolean)
})
// longDesc：简介是否超过 200 字（决定显不显示展开按钮）
const longDesc = computed(() => descParas.value.join('').length > 200)
// aboutImg：关于我们照片——实景第 1 张优先，没有就用横幅第 1 张，再没有渲染占位
const aboutImg = computed(() => shopPics.value[0] || spics.value[0] || '')
// goodsTotal：在售型号总数（desc 接口带 total，取不到回退列表长度）
const goodsTotal = computed(() => Number(props.goods?.total || props.goods?.list?.length || 0))
// cateCount：主营类目数（只数一级类目，与 A 模板口径一致）
const cateCount = computed(() => cateTree.value.length)
// sinceYear：成立年份，优先 cdate，其次入驻时间，正则取 19xx/20xx
const sinceYear = computed(() => {
  // 两个来源都试一遍，取第一个能匹配上的
  const raw = String(props.info?.cdate || props.info?.create_time || '')
  // 匹配 4 位年份
  const m = raw.match(/(19|20)\d{2}/)
  // 命中返回数字，否则 0
  return m ? Number(m[0]) : 0
})
// score：综合评分，0 视为未评分
const score = computed(() => Number(props.info?.score || 0))
// stats：关于我们的 3 个大数字；没有成立年份时用综合评分补第三个位
const stats = computed<{ value: string; label: string; plus?: boolean }[]>(() => {
  // 组装候选数据
  const all: { value: string; label: string; plus?: boolean }[] = []
  // 在售型号（有量就带 +，表示持续上新）
  all.push({ value: String(goodsTotal.value), label: '在售型号', plus: goodsTotal.value > 0 })
  // 主营类目
  all.push({ value: String(cateCount.value), label: '主营类目', plus: cateCount.value > 0 })
  // 经营年限：今年减成立年，最少按 1 年
  if (sinceYear.value) {
    // 计算经营年数
    const years = Math.max(1, new Date().getFullYear() - sinceYear.value)
    // 加入经营年限
    all.push({ value: String(years), label: '经营年限', plus: true })
  } else {
    // 没有成立年份就用综合评分补位（评分不带 +）
    all.push({ value: score.value > 0 ? score.value.toFixed(1) : '—', label: '综合评分' })
  }
  // 只取 3 个，对齐参考图
  return all.slice(0, 3)
})
</script>

<style scoped>
/* 根级模板变量：参考图的深红主色，只在本模板作用域生效；其余一律引用全站设计令牌 */
.tb {
  --tb-red: #b02a26;
  --tb-red-dark: #8f221f;
  --tb-bar: #eef0f3;
  background: var(--c-card);
}
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

/* ---------- 通用占位符：缺图时统一渲染的灰底图卡 ---------- */
.tb-ph { display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: #b9c1cb; background: linear-gradient(160deg, #f3f5f8 0%, #e8ebf0 100%); }
.tb-ph svg { width: 30%; max-width: 56px; height: auto; }

/* ---------- 区块通用：白底与浅灰底交替 + 居中大标题（对齐参考图） ---------- */
.tb-sec { padding: 62px 0; background: var(--c-card); }
.tb-sec--alt { background: var(--c-bg); }
.tb-title { margin: 0 0 34px; color: var(--c-ink); font-size: 28px; font-weight: 700; letter-spacing: .5px; text-align: center; }
.tb-empty { margin: 0; color: var(--c-label); font-size: var(--fs-sm); text-align: center; }

/* ---------- 01 首屏横幅 ---------- */
.tb-slider { position: relative; overflow: hidden; background: var(--c-bg); }
.tb-slidetrack { display: flex; transition: transform .6s ease; }
.tb-slide { flex: 0 0 100%; aspect-ratio: 1920 / 480; max-height: 480px; }
.tb-slide img { display: block; width: 100%; height: 100%; object-fit: cover; }
.tb-dots { position: absolute; right: 0; bottom: 14px; left: 0; z-index: 2; display: flex; justify-content: center; gap: 8px; }
.tb-dots button { width: 9px; height: 9px; padding: 0; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .65); box-shadow: 0 0 0 1px rgba(0, 0, 0, .12); cursor: pointer; transition: var(--ease); }
.tb-dots button.is-on { background: var(--tb-red); }
/* 横幅覆盖层：左向白色渐变遮罩保证文字可读，标题深红 + 描边按钮（对齐参考图首屏） */
.tb-hero__cover { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; padding: 0 6%; background: linear-gradient(90deg, rgba(255, 255, 255, .85) 0%, rgba(255, 255, 255, .55) 34%, rgba(255, 255, 255, 0) 62%); }
.tb-hero__title { margin: 0; max-width: 46%; color: var(--tb-red-dark); font-size: 34px; font-weight: 800; line-height: 1.25; letter-spacing: -.5px; }
.tb-btn--ghost { display: inline-flex; align-items: center; height: 42px; margin-top: 16px; padding: 0 26px; border: 1px solid var(--tb-red); border-radius: var(--r-xs); background: rgba(255, 255, 255, .9); color: var(--tb-red); font-size: var(--fs-sm); font-weight: 600; text-decoration: none; transition: var(--ease); }
.tb-btn--ghost:hover { border-color: var(--tb-red); background: var(--tb-red); color: #fff; }
.tb-hero__text { padding: 84px 0 80px; border-bottom: 1px solid var(--c-line); background: linear-gradient(180deg, #ffffff 0%, var(--c-bg) 100%); text-align: center; }
.tb-hero__name { margin: 0; color: var(--c-ink); font-size: var(--fs-2xl); font-weight: 800; letter-spacing: -.5px; }
.tb-hero__ys { max-width: 640px; margin: 12px auto 0; color: var(--c-muted); font-size: var(--fs-sm); }
.tb-btn { display: inline-flex; align-items: center; height: 44px; margin-top: 26px; padding: 0 28px; border: 1px solid var(--tb-red); border-radius: var(--r-xs); background: var(--tb-red); color: #fff; font-size: var(--fs-sm); font-weight: 600; text-decoration: none; transition: var(--ease); }
.tb-btn:hover { border-color: var(--tb-red-dark); background: var(--tb-red-dark); color: #fff; }

/* ---------- 02 产品展示：标题行（居中标题 + 右上「全部型号」）+ 商品卡三列网格 ---------- */
.tb-headrow { position: relative; margin-bottom: 34px; }
.tb-headrow .tb-title { margin-bottom: 0; }
.tb-more { position: absolute; right: 0; bottom: 8px; color: var(--c-muted); font-size: var(--fs-xs); text-decoration: none; transition: var(--ease); }
.tb-more:hover { color: var(--tb-red); }
.tb-prodgrid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; }
.tb-prod { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--c-line); background: var(--c-card); text-decoration: none; transition: var(--ease); }
.tb-prod:hover { transform: translateY(-2px); box-shadow: var(--sh-soft-hover); }
.tb-prod__img { display: block; aspect-ratio: 4 / 3; overflow: hidden; background: var(--c-bg); }
.tb-prod__img img { display: block; width: 100%; height: 100%; object-fit: cover; }
.tb-prod__bar { height: 46px; padding: 0 12px; overflow: hidden; background: var(--tb-bar); color: var(--c-ink-2); font-size: 14px; font-weight: 600; line-height: 46px; text-align: center; white-space: nowrap; text-overflow: ellipsis; transition: var(--ease); }
.tb-prod:hover .tb-prod__bar { color: var(--tb-red); }

/* ---------- 03 公司实景：横滚照片卡 + 底部红色细条 ---------- */
.tb-gallery { position: relative; }
.tb-photos { display: grid; grid-auto-flow: column; grid-auto-columns: calc((100% - 3 * 20px) / 4); gap: 20px; margin: 0; padding: 0; list-style: none; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
.tb-photos::-webkit-scrollbar { display: none; }
.tb-photo { position: relative; aspect-ratio: 4 / 3; overflow: hidden; background: var(--c-bg); scroll-snap-align: start; }
.tb-photo img { display: block; width: 100%; height: 100%; object-fit: cover; }
.tb-photo__bar { position: absolute; right: 0; bottom: 0; left: 0; height: 5px; background: var(--tb-red); }
.tb-arrow { position: absolute; top: 50%; z-index: 2; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .92); box-shadow: var(--sh-soft); color: var(--c-ink-2); cursor: pointer; transform: translateY(-50%); transition: var(--ease); }
.tb-arrow:hover { color: var(--tb-red); }
.tb-arrow svg { width: 18px; height: 18px; }
.tb-arrow--l { left: -14px; }
.tb-arrow--r { right: -14px; }

/* ---------- 04 关于我们：左照片 + 右简介 + 大红数字 ---------- */
.tb-about { display: grid; grid-template-columns: 440px minmax(0, 1fr); gap: 44px; align-items: start; }
.tb-about__img { aspect-ratio: 3 / 2; overflow: hidden; background: var(--c-bg); }
.tb-about__img img { display: block; width: 100%; height: 100%; object-fit: cover; }
.tb-about__name { margin: 0 0 14px; color: var(--c-ink); font-size: 22px; font-weight: 800; }
.tb-about__desc p { margin: 0 0 10px; color: var(--c-muted); font-size: var(--fs-sm); line-height: 1.95; }
.tb-about__desc .is-empty { color: var(--c-label); }
.tb-about__desc.is-clamp { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 6; }
.tb-morebtn { margin-top: 2px; padding: 0; border: 0; background: none; color: var(--tb-red); font-size: var(--fs-xs); font-weight: 600; cursor: pointer; }
.tb-stats { display: flex; gap: 54px; margin: 26px 0 0; }
.tb-stat dd { margin: 0; color: var(--tb-red); font-size: 40px; font-weight: 800; line-height: 1; }
.tb-stat dd i { margin-left: 2px; font-size: 22px; font-style: normal; vertical-align: 4px; }
.tb-stat dt { margin-top: 10px; color: var(--c-muted); font-size: 13.5px; }

/* ---------- 响应式 ---------- */
@media (max-width: 1000px) {
  .container { padding: 0 14px; }
  .tb-sec { padding: 42px 0; }
  .tb-title { margin-bottom: 24px; font-size: 23px; }
  .tb-headrow { margin-bottom: 24px; }
  .tb-headrow .tb-title { margin-bottom: 0; }
  .tb-more { bottom: 5px; }
  .tb-prodgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
  .tb-prod__bar { height: 40px; font-size: 13px; line-height: 40px; }
  .tb-photos { grid-auto-columns: calc((100% - 14px) / 2); gap: 14px; }
  .tb-arrow { display: none; }
  .tb-about { grid-template-columns: 1fr; gap: 22px; }
  .tb-stats { gap: 34px; }
  .tb-stat dd { font-size: 32px; }
  .tb-slide { aspect-ratio: 2 / 1; }
  .tb-hero__title { font-size: 24px; }
  .tb-hero__text { padding: 56px 0; }
}
@media (max-width: 560px) {
  .tb-prodgrid { gap: 12px; }
  .tb-prod__bar { height: 36px; line-height: 36px; }
  .tb-stats { flex-wrap: wrap; gap: 24px; }
  .tb-slide { aspect-ratio: 16 / 9; }
  .tb-hero__title { font-size: 20px; }
}
</style>
