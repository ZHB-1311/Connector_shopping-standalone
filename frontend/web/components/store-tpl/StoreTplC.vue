<template>
  <div class="tc">

    <!-- ===== 01 首屏：左品牌信息 + 右图片卡片（紧凑两栏，不再全宽铺大图） ===== -->
    <section class="tc-hero">
      <div class="container tc-hero__in">
        <div class="tc-hero__txt">
          <span class="tc-hero__tag">{{ ys || '厂家直供 · 现货速发' }}</span>
          <h1 class="tc-hero__name">{{ name }}</h1>
          <p class="tc-hero__sub">共 <b class="num">{{ goodsCount }}</b> 个在售型号，支持按参数筛选询价</p>
          <div class="tc-hero__ops">
            <NuxtLink class="tc-btn tc-btn--main" :to="catalogTo">立即选购</NuxtLink>
            <a v-if="webUrl" class="tc-btn" :href="webUrl" target="_blank" rel="noopener noreferrer">品牌官网</a>
          </div>
          <dl class="tc-hero__facts">
            <div><dt>在售型号</dt><dd class="num">{{ goodsCount }}</dd></div>
            <div><dt>主营类目</dt><dd class="num">{{ cateCount }}</dd></div>
            <div><dt>综合评分</dt><dd class="num">{{ score }}</dd></div>
            <div><dt>关注</dt><dd class="num">{{ followNum }}</dd></div>
          </dl>
        </div>

        <!-- 商户图片框成右侧固定卡片：不再全宽铺底，避免无关大图霸屏 -->
        <div v-if="banners.length" class="tc-hero__vis">
          <div class="tc-slider">
            <div class="tc-slider__track">
              <NuxtLink
                v-for="(b, i) in banners"
                :key="b.src"
                class="tc-slider__slide"
                :class="{ 'is-on': i === cur }"
                :to="b.to"
              >
                <img :src="b.src" :alt="`${name} 图 ${i + 1}`" loading="lazy">
              </NuxtLink>
            </div>
            <div v-if="banners.length > 1" class="tc-slider__dots">
              <button
                v-for="(b, i) in banners"
                :key="b.src"
                type="button"
                :class="{ 'is-on': i === cur }"
                :aria-label="`第 ${i + 1} 张`"
                @click="cur = i"
              />
            </div>
          </div>
        </div>
        <!-- 没上传图片时的占位：品牌首字，不出现空白 -->
        <div v-else class="tc-hero__vis tc-hero__vis--ph">
          <span>{{ (name || '?').slice(0, 1) }}</span>
        </div>
      </div>
    </section>

    <!-- ===== 02 速览入口：一条紧凑导航，紧接首屏 ===== -->
    <section class="tc-quickbar">
      <div class="container tc-quick">
        <NuxtLink class="tc-quick__item" :to="catalogTo">
          <b>全部分类</b>
          <span>{{ cateCount }} 个主营类目</span>
        </NuxtLink>
        <NuxtLink class="tc-quick__item" :to="{ path: catalogTo, query: { stock: 1 } }">
          <b>现货专区</b>
          <span>仅看有库存型号</span>
        </NuxtLink>
        <NuxtLink v-if="honor.length" class="tc-quick__item" :to="`${homeTo}#honor`">
          <b>资质认证</b>
          <span>{{ honor.length }} 项证书</span>
        </NuxtLink>
        <NuxtLink v-else class="tc-quick__item" :to="`${homeTo}#contact`">
          <b>联系我们</b>
          <span>索取报价与样品</span>
        </NuxtLink>
      </div>
    </section>

    <!-- ===== 02 热卖推荐：两行四列，图片大、价格醒目 ===== -->
    <section class="tc-sec">
      <div class="container">
        <header class="tc-head">
          <div class="tc-head__l">
            <span class="tc-eyebrow">HOT PRODUCTS</span>
            <h2 class="tc-h2">热卖推荐</h2>
          </div>
          <NuxtLink class="tc-head__more" :to="catalogTo">查看全部 &gt;</NuxtLink>
        </header>
        <div class="tc-grid">
          <NuxtLink v-for="g in goodsRows" :key="g.id" class="tc-card" :to="`/goods/${g.id}`">
            <span class="tc-card__pic">
              <img v-if="g.img" :src="g.img" :alt="g.name" loading="lazy">
              <span v-else class="tc-card__ph">{{ (g.name || '?').slice(0, 1) }}</span>
              <em v-if="g.stock <= 0" class="tc-card__soldout">缺货</em>
            </span>
            <span class="tc-card__no">{{ g.sku }}</span>
            <span class="tc-card__name" :title="g.name">{{ g.name }}</span>
            <span class="tc-card__foot">
              <span class="tc-card__price">￥<b class="num">{{ g.price }}</b></span>
              <span class="tc-card__moq">起订 {{ g.moq }}</span>
            </span>
          </NuxtLink>
        </div>
        <p v-if="!goodsRows.length" class="tc-empty">该店铺暂无可展示商品</p>
      </div>
    </section>

    <!-- ===== 03 供应商实力：公司图 + 简介摘要 ===== -->
    <section id="company" class="tc-sec tc-sec--alt">
      <div class="container">
        <header class="tc-head">
          <div class="tc-head__l">
            <span class="tc-eyebrow">ABOUT SUPPLIER</span>
            <h2 class="tc-h2">供应商实力</h2>
          </div>
        </header>
        <div class="tc-power">
          <div v-if="shopPics.length" class="tc-power__pics">
            <img v-for="p in shopPics.slice(0, 2)" :key="p" :src="p" :alt="name" loading="lazy">
          </div>
          <div class="tc-power__txt">
            <div class="tc-power__body" :class="{ 'is-clamp': !descOpen && longDesc }">
              <p v-for="(p, i) in descParas" :key="i">{{ p }}</p>
              <p v-if="!descParas.length" class="is-empty">该店铺还没有填写公司介绍。</p>
            </div>
            <button v-if="longDesc" class="tc-morebtn" type="button" @click="descOpen = !descOpen">{{ descOpen ? '收起' : '展开全文' }}</button>
            <dl class="tc-power__facts">
              <div v-if="cdate"><dt>成立</dt><dd class="num">{{ cdate }}</dd></div>
              <div><dt>在售型号</dt><dd class="num">{{ goodsCount }}</dd></div>
              <div><dt>关注</dt><dd class="num">{{ followNum }}</dd></div>
              <div><dt>评分</dt><dd class="num">{{ score }}</dd></div>
            </dl>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== 04 资质认证 ===== -->
    <section v-if="honor.length" id="honor" class="tc-sec">
      <div class="container">
        <header class="tc-head">
          <div class="tc-head__l">
            <span class="tc-eyebrow">CERTIFICATES</span>
            <h2 class="tc-h2">资质认证</h2>
          </div>
          <span class="tc-eyebrow">{{ honor.length }} 项</span>
        </header>
        <ul class="tc-honor">
          <li v-for="(h, i) in honor" :key="h">
            <img :src="h" :alt="`${name} 资质 ${i + 1}`" loading="lazy">
          </li>
        </ul>
      </div>
    </section>

    <!-- ===== 05 合作品牌：配置了用 logo 墙，否则从在售商品品牌名聚合 ===== -->
    <section v-if="partners.length || brands.length" class="tc-sec tc-sec--alt">
      <div class="container">
        <header class="tc-head">
          <div class="tc-head__l">
            <span class="tc-eyebrow">PARTNERS</span>
            <h2 class="tc-h2">合作品牌</h2>
          </div>
        </header>
        <p class="tc-brand-desc">{{ partners.length ? '授权与代理品牌' : '在售型号覆盖的授权与代理品牌' }}</p>
        <StorePartnerWall v-if="partners.length" :items="partners" />
        <StoreBrandStrip v-else :items="brands" />
      </div>
    </section>

    <StoreSiteContact
      tpl="c"
      :name="name"
      :contacts="contacts"
      :contacts1="contacts1"
      :tels="tels"
      :email="email"
      :qq="qq"
      :address="address"
      :cdate="cdate"
      :ys="ys"
      :web-url="webUrl"
      :catalog-to="catalogTo"
    />
  </div>
</template>

<script setup lang="ts">
// StoreTplC：C 电商陈列 —— 紧凑白底首屏 + 右侧图片卡片 + 商品卡网格。
// 面向「先看货再联系」的买家：首屏给出品牌与关键数据，商户图片框成卡片不霸屏，重心落在商品。
const props = defineProps<{ info: any; cate?: any[]; goods?: any[] }>()
import StorePartnerWall from '~/components/store-tpl/StorePartnerWall.vue'
import StoreBrandStrip from '~/components/store-tpl/StoreBrandStrip.vue'

// cur：轮播下标
const cur = ref(0)
// descOpen：简介展开态
const descOpen = ref(false)

const name = computed(() => String(props.info?.name || '').trim())
const ys = computed(() => String(props.info?.ys || '').trim())
const cdate = computed(() => String(props.info?.cdate || '').trim())
const contacts = computed(() => String(props.info?.contacts || '').trim())
const contacts1 = computed(() => String(props.info?.contacts1 || '').trim())
const email = computed(() => String(props.info?.email || '').trim())
const qq = computed(() => String(props.info?.qq || '').trim())
const address = computed(() => String(props.info?.address || '').trim())
const followNum = computed(() => Number(props.info?.follow_num || 0))
const tels = computed(() => [props.info?.phone, props.info?.phone1].map((x) => String(x || '').trim()).filter(Boolean).join(' / '))

// webUrl：裸域名补协议，非 http(s) 丢弃
const webUrl = computed(() => {
  const w = String(props.info?.web || '').trim()
  if (!w) return ''
  if (/^https?:\/\//i.test(w)) return w
  return /^[\w-]+(\.[\w-]+)+/.test(w) ? `https://${w}` : ''
})

// catalogTo：产品中心；homeTo：店铺首页（资质/联系锚点落在首页）
const catalogTo = computed(() => `/store/${props.info?.id}/product`)
const homeTo = computed(() => `/store/${props.info?.id}/about`)

// score：综合评分，0 分显示 —
const score = computed(() => {
  const n = Number(props.info?.score || 0)
  return Number.isFinite(n) && n > 0 ? n.toFixed(1) : '—'
})
const goodsCount = computed(() => Number(props.goods?.total || props.goods?.list?.length || 0))
const cateCount = computed(() => (Array.isArray(props.cate) ? props.cate.length : 0))

// banners：轮播图。每张点击都进产品中心（不绑具体商品，避免商户换商品后链接失效）
const banners = computed(() => {
  const list = Array.isArray(props.info?.spics) ? props.info.spics : []
  const pics = Array.isArray(props.info?.shop_pic) ? props.info.shop_pic : []
  const srcs = [...list, ...pics].map((x) => String(x || '').trim()).filter(Boolean)
  return Array.from(new Set(srcs)).map((src) => ({ src, to: catalogTo.value }))
})

// shopPics：公司实景
const shopPics = computed<string[]>(() => {
  const pics = Array.isArray(props.info?.shop_pic) ? props.info.shop_pic : []
  return pics.map((x) => String(x || '').trim()).filter(Boolean)
})
const honor = computed<string[]>(() => {
  const list = Array.isArray(props.info?.honor) ? props.info.honor : []
  return list.map((x) => String(x || '').trim()).filter(Boolean)
})

// partners：商户在「店铺装修-合作品牌」里配置的品牌列表（site_diy.partners），配置了就用 logo 墙
const partners = computed<{ name?: string; logo?: string }[]>(() => {
  const list = props.info?.site_diy?.partners
  return Array.isArray(list) ? list.filter((p: any) => p && (p.name || p.logo)) : []
})

// brands：从在售商品 brand_name（形如 "品牌/English"）聚合去重，最多 10 个，作为未配置的回退
const brands = computed<string[]>(() => {
  const all = (Array.isArray(props.goods?.list) ? props.goods.list : [])
    .map((g: any) => String(g.brand_name || '').split('/')[0].trim())
    .filter((b) => b && b !== '---')
  return Array.from(new Set(all)).slice(0, 10)
})

// descParas：简介切段
const descParas = computed<string[]>(() => {
  const raw = String(props.info?.desc || '').replace(/<[^>]+>/g, '')
  return raw.split(/\n+/).map((s) => s.trim()).filter(Boolean)
})
const longDesc = computed(() => descParas.value.join('').length > 160)

// goodsRows：商品卡数据（取前 8），moq 为空时显示 1
const goodsRows = computed(() => {
  const list = Array.isArray(props.goods?.list) ? props.goods.list : []
  return list.slice(0, 8).map((g: any) => ({
    id: g.id,
    sku: String(g.sku || '').trim() || '—',
    name: String(g.name || '').trim(),
    price: Number(g.price || 0).toFixed(2),
    stock: Number(g.stock || 0),
    moq: Number(g.moq || 0) > 0 ? g.moq : 1,
    img: firstImg(g)
  }))
})

// firstImg：取滑块图第一张，兼容 JSON 字符串与数组
function firstImg(g: any): string {
  let arr = g?.slider_image ?? g?.logoimg ?? ''
  if (typeof arr === 'string') {
    try { arr = JSON.parse(arr) } catch { arr = arr ? [arr] : [] }
  }
  if (!Array.isArray(arr)) arr = arr ? [arr] : []
  return arr.map((x) => String(x || '').trim()).filter(Boolean)[0] || ''
}

// 轮播自动播放：4.5 秒一张，只有一张时不启动
let timer: any = null
onMounted(() => {
  if (!import.meta.client) return
  if (banners.value.length < 2) return
  timer = setInterval(() => {
    cur.value = (cur.value + 1) % banners.value.length
  }, 4500)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

/* ---------- 01 首屏：左品牌信息 + 右图片卡片（白底紧凑两栏） ---------- */
.tc-hero { background: var(--c-card); border-bottom: 1px solid var(--c-line); }
.tc-hero__in { display: grid; grid-template-columns: 1fr .92fr; gap: 52px; align-items: center; padding: 48px 0; }
.tc-hero__txt { min-width: 0; }
.tc-hero__tag { display: inline-block; padding: 5px 14px; border-radius: var(--r-pill); background: var(--c-accent-soft); color: var(--c-accent); font-size: 12.5px; font-weight: 600; letter-spacing: .3px; }
.tc-hero__name { margin: 16px 0 0; color: var(--c-ink); font-size: var(--fs-2xl); font-weight: 800; letter-spacing: -.8px; line-height: 1.05; }
.tc-hero__sub { margin: 12px 0 0; color: var(--c-muted); font-size: var(--fs-sm); }
.tc-hero__sub b { color: var(--c-ink); font-family: var(--font-mono); }
.tc-hero__ops { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 26px; }
.tc-btn { display: inline-flex; align-items: center; height: 46px; padding: 0 28px; border: 1px solid var(--c-line); border-radius: var(--r-sm); color: var(--c-ink-2); font-size: var(--fs-sm); font-weight: 600; text-decoration: none; transition: var(--ease); }
.tc-btn:hover { border-color: var(--c-accent); color: var(--c-accent); }
.tc-btn--main { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 700; }
.tc-btn--main:hover { background: var(--c-accent-dark); border-color: var(--c-accent-dark); color: #fff; }

/* 关键数据：细线分隔的 4 列，等宽数字 */
.tc-hero__facts { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 30px 0 0; padding-top: 22px; border-top: 1px solid var(--c-line); }
.tc-hero__facts dt { color: var(--c-label); font-size: 12.5px; }
.tc-hero__facts dd { margin: 6px 0 0; color: var(--c-ink); font-family: var(--font-mono); font-size: var(--fs-lg); font-weight: 700; line-height: 1; }

/* 右侧图片卡片：固定 300px 高，不再全宽铺底；没图时显示品牌首字占位 */
.tc-hero__vis { height: 300px; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-bg); box-shadow: var(--sh-soft); }
.tc-hero__vis--ph { display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--c-accent-soft), var(--c-bg)); }
.tc-hero__vis--ph span { color: var(--c-accent); font-size: 96px; font-weight: 800; opacity: .45; }
.tc-slider { position: relative; height: 100%; }
.tc-slider__track { position: relative; height: 100%; }
.tc-slider__slide { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .8s ease; }
.tc-slider__slide.is-on { opacity: 1; }
.tc-slider__slide img { width: 100%; height: 100%; object-fit: cover; }
.tc-slider__dots { position: absolute; right: 50%; bottom: 14px; display: flex; gap: 8px; transform: translateX(50%); }
.tc-slider__dots button { width: 9px; height: 9px; padding: 0; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .7); box-shadow: 0 0 0 1px rgba(11, 31, 51, .18); cursor: pointer; transition: var(--ease); }
.tc-slider__dots button.is-on { width: 26px; border-radius: var(--r-pill); background: #fff; }

/* ---------- 02 速览入口：紧凑横条，细竖线分隔 ---------- */
.tc-quickbar { background: var(--c-bg); border-bottom: 1px solid var(--c-line); }
.tc-quick { display: grid; grid-template-columns: repeat(3, 1fr); }
.tc-quick__item { position: relative; display: flex; flex-direction: column; gap: 4px; padding: 18px 42px 18px 24px; border-right: 1px solid var(--c-line); text-decoration: none; transition: var(--ease); }
.tc-quick__item:first-child { padding-left: 0; }
.tc-quick__item:last-child { border-right: 0; }
.tc-quick__item:hover { background: var(--c-card); }
.tc-quick__item b { color: var(--c-ink); font-size: var(--fs-sm); font-weight: 700; }
.tc-quick__item span { color: var(--c-label); font-size: var(--fs-xs); }
.tc-quick__item::after { content: '\2192'; position: absolute; right: 22px; top: 50%; transform: translateY(-50%); color: var(--c-label); font-size: 18px; transition: var(--ease); }
.tc-quick__item:hover::after { color: var(--c-accent); transform: translate(4px, -50%); }

/* ---------- 通用区块标题：eyebrow + 标题 + 更多 ---------- */
.tc-sec { padding: 56px 0; }
.tc-sec--alt { background: var(--c-card); border-top: 1px solid var(--c-line); border-bottom: 1px solid var(--c-line); }
.tc-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 24px; }
.tc-head__l { display: flex; align-items: baseline; gap: 14px; }
.tc-eyebrow { color: var(--c-label); font-family: var(--font-mono); font-size: 11.5px; letter-spacing: 1.6px; text-transform: uppercase; }
.tc-h2 { margin: 0; color: var(--c-ink); font-size: var(--fs-lg); font-weight: 800; letter-spacing: -.2px; }
.tc-head__more { color: var(--c-label); font-size: var(--fs-xs); text-decoration: none; transition: var(--ease); }
.tc-head__more:hover { color: var(--c-accent); }
.tc-brand-desc { margin: -16px 0 22px; color: var(--c-muted); font-size: var(--fs-xs); }

/* 商品卡 */
.tc-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.tc-card { display: flex; flex-direction: column; padding: 12px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); text-decoration: none; transition: var(--ease); }
.tc-card:hover { border-color: var(--c-accent); box-shadow: var(--sh-hover); transform: translateY(-3px); }
.tc-card__pic { position: relative; display: flex; align-items: center; justify-content: center; height: 190px; margin-bottom: 12px; overflow: hidden; border: 1px solid var(--c-line-2); border-radius: var(--r-sm); background: #fff; }
.tc-card__pic img { max-width: 100%; max-height: 100%; object-fit: contain; transition: transform .35s ease; }
.tc-card:hover .tc-card__pic img { transform: scale(1.06); }
.tc-card__ph { color: var(--c-label); font-size: 32px; font-weight: 800; }
.tc-card__soldout { position: absolute; top: 8px; left: 8px; padding: 2px 8px; border-radius: var(--r-xs); background: rgba(11, 31, 51, .72); color: #fff; font-size: 12px; font-style: normal; }
.tc-card__no { color: var(--c-accent); font-family: var(--font-mono); font-size: 12.5px; }
.tc-card__name { display: -webkit-box; overflow: hidden; height: 2.9em; margin: 4px 0 10px; color: var(--c-ink-2); font-size: var(--fs-xs); line-height: 1.45; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.tc-card__foot { display: flex; align-items: baseline; justify-content: space-between; margin-top: auto; }
.tc-card__price { color: var(--c-price); font-size: var(--fs-xs); }
.tc-card__price b { font-size: var(--fs-md); }
.tc-card__moq { color: var(--c-label); font-size: 12px; }
.tc-empty { padding: 48px 0; color: var(--c-label); text-align: center; }

/* 供应商实力 */
.tc-power { display: grid; grid-template-columns: 1fr 1.4fr; gap: 36px; align-items: start; }
.tc-power__pics { display: grid; gap: 10px; }
.tc-power__pics img { width: 100%; height: 158px; border-radius: var(--r-md); object-fit: cover; }
.tc-power__body p { margin: 0 0 10px; color: var(--c-muted); font-size: var(--fs-sm); line-height: 1.9; }
.tc-power__body.is-clamp { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 4; }
.tc-power__body .is-empty { color: var(--c-label); }
.tc-morebtn { padding: 0; border: 0; background: none; color: var(--c-accent); font-size: var(--fs-xs); font-weight: 600; cursor: pointer; }
.tc-power__facts { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 20px 0 0; padding: 18px 0 0; border-top: 1px dashed var(--c-line); }
.tc-power__facts div { text-align: left; }
.tc-power__facts dt { color: var(--c-label); font-size: 12.5px; }
.tc-power__facts dd { margin: 4px 0 0; color: var(--c-ink); font-family: var(--font-mono); font-size: var(--fs-md); font-weight: 700; }

/* 资质 */
.tc-honor { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin: 0; padding: 0; list-style: none; }
.tc-honor li { display: flex; align-items: center; justify-content: center; height: 116px; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); box-shadow: var(--sh-soft); transition: var(--ease); }
.tc-honor li:hover { border-color: var(--c-accent); box-shadow: var(--sh-soft-hover); }
.tc-honor img { max-width: 100%; max-height: 100%; object-fit: contain; }

/* 响应式 */
@media (max-width: 1100px) {
  .tc-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .tc-honor { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .tc-hero__in { grid-template-columns: 1fr; gap: 28px; padding: 32px 0; }
  .tc-hero__name { font-size: var(--fs-xl); }
  .tc-hero__vis { height: 200px; }
  .tc-hero__facts { grid-template-columns: repeat(2, 1fr); }
  .tc-quick { grid-template-columns: 1fr; }
  .tc-quick__item, .tc-quick__item:first-child { padding: 14px 42px 14px 0; border-right: 0; border-bottom: 1px solid var(--c-line); }
  .tc-quick__item:last-child { border-bottom: 0; }
  .tc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .tc-card__pic { height: 140px; }
  .tc-power { grid-template-columns: 1fr; gap: 18px; }
  .tc-power__facts { grid-template-columns: repeat(2, 1fr); }
  .tc-sec { padding: 36px 0; }
  .tc-honor { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
</style>
