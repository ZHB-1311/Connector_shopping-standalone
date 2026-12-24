<template>
  <div class="ta">
    <!-- ===== 01 首屏：大图 + 居中主张 + 双按钮 ===== -->
    <StoreHeroPanel
      :bg="heroBg"
      :kicker="name"
      :title="heroTitle"
      :subtitle="heroSub"
      primary-text="查看产品中心"
      :primary-to="catalogTo"
      second-text="联系我们"
      second-to="#contact"
    />

    <!-- ===== 02 产品系列：一等公民，8 张卡 + 居中 CTA ===== -->
    <section class="ta-sec">
      <div class="container">
        <StoreSecHead
          eyebrow="PRODUCT SERIES"
          title="产品系列"
          :desc="seriesDesc"
        />
        <StoreSeriesGrid :items="seriesItems" />
        <div v-if="seriesItems.length" class="ta-cta">
          <NuxtLink class="ta-cta__btn" :to="catalogTo">查看全部 {{ goodsTotal }} 个在售型号</NuxtLink>
        </div>
      </div>
    </section>

    <!-- ===== 03 应用解决方案：类目驱动的编号卡（无类目时整块隐藏） ===== -->
    <section v-if="useCases.length" class="ta-sec ta-sec--alt">
      <div class="container">
        <StoreSecHead
          eyebrow="APPLICATIONS"
          title="应用解决方案"
          desc="按主营类目快速进入对应产品线，支持按规格参数二次筛选"
        />
        <StoreUseCaseRail :items="useCases" />
      </div>
    </section>

    <!-- ===== 04 我们的服务：把评分、库存、证书数翻译成买家关心的承诺 ===== -->
    <section class="ta-sec">
      <div class="container">
        <StoreSecHead
          eyebrow="OUR SERVICE"
          title="我们的服务"
          desc="从选型、拿样到批量交付，全流程由店铺直接负责"
        />
        <StoreServiceGrid :items="services" />
      </div>
    </section>

    <!-- ===== 05 关于我们：深色背书带 ===== -->
    <StoreAboutBand
      anchor="company"
      eyebrow="ABOUT US"
      :name="name || '公司简介'"
      :desc="descRaw"
      :img="aboutImg"
      :stats="stats"
      :more-to="aboutMoreTo"
      more-text="查看更多"
    />

    <!-- ===== 06 行业动态：1 大 + 4 小（无资讯时整块隐藏） ===== -->
    <section v-if="newsItems.length" class="ta-sec">
      <div class="container">
        <StoreSecHead
          eyebrow="NEWS"
          title="行业动态"
          :more-to="newsTo"
          more-text="全部资讯"
        />
        <StoreNewsBoard :items="newsItems" :base-to="newsTo" :bg="aboutImg" />
      </div>
    </section>

    <!-- ===== 07 资质荣誉：导航 #honor 锚点落在这里 ===== -->
    <section v-if="honor.length" id="honor" class="ta-sec ta-sec--alt">
      <div class="container">
        <StoreSecHead eyebrow="CERTIFICATE" title="资质荣誉" desc="营业执照、体系认证与产品检测报告" />
        <StoreHonorWall :images="honor" :name="name" />
      </div>
    </section>

    <!-- ===== 08 合作品牌：商户在店铺装修里配置了品牌时用 logo 墙，否则回退从在售商品聚合的文字条 ===== -->
    <section v-if="partners.length || brands.length" class="ta-sec">
      <div class="container">
        <StoreSecHead eyebrow="PARTNERS" title="合作品牌" :desc="partners.length ? '授权与代理品牌' : '在售型号覆盖的授权与代理品牌'" />
        <StorePartnerWall v-if="partners.length" :items="partners" />
        <StoreBrandStrip v-else :items="brands" />
      </div>
    </section>

    <!-- ===== 09 联系我们（三套模板共用） ===== -->
    <StoreSiteContact
      tpl="a"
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
      :news-to="newsTo"
    />
  </div>
</template>

<script setup lang="ts">
// StoreTplA：A 经典官网 —— 首屏大图 + 产品系列 + 应用方案 + 服务承诺 + 关于我们 + 行业动态 + 资质 + 合作品牌。
// 每个区块都是独立组件（store-tpl/Store*.vue），B/C 两套模板只需换组件顺序与配色即可复用。
import StoreHeroPanel from '~/components/store-tpl/StoreHeroPanel.vue'
import StoreSecHead from '~/components/store-tpl/StoreSecHead.vue'
import StoreSeriesGrid from '~/components/store-tpl/StoreSeriesGrid.vue'
import StoreUseCaseRail from '~/components/store-tpl/StoreUseCaseRail.vue'
import StoreServiceGrid from '~/components/store-tpl/StoreServiceGrid.vue'
import StoreAboutBand from '~/components/store-tpl/StoreAboutBand.vue'
import StoreNewsBoard from '~/components/store-tpl/StoreNewsBoard.vue'
import StoreHonorWall from '~/components/store-tpl/StoreHonorWall.vue'
import StoreBrandStrip from '~/components/store-tpl/StoreBrandStrip.vue'
import StorePartnerWall from '~/components/store-tpl/StorePartnerWall.vue'

// props：info 店铺详情；cate 店铺类目树；goods { list, total } 在售商品；news 店铺资讯
const props = defineProps<{ info: any; cate?: any[]; goods?: any[]; news?: any[] }>()

// ===== 基础字段 =====
// name：店铺名，首屏小字眉与关于我们都用它
const name = computed(() => String(props.info?.name || '').trim())
// ys：主营/一句话定位，首屏大标题优先用它（比店名更像官网主张）
const ys = computed(() => String(props.info?.ys || '').trim())
// descRaw：公司简介原文，交给 StoreAboutBand 自己剥标签切段
const descRaw = computed(() => String(props.info?.desc || ''))
// contacts / contacts1：联系人
const contacts = computed(() => String(props.info?.contacts || '').trim())
const contacts1 = computed(() => String(props.info?.contacts1 || '').trim())
// email / qq / address：联系信息
const email = computed(() => String(props.info?.email || '').trim())
const qq = computed(() => String(props.info?.qq || '').trim())
const address = computed(() => String(props.info?.address || '').trim())
// cdate：成立时间（老字段，部分店铺为空），透传给联系区块
const cdate = computed(() => String(props.info?.cdate || '').trim())
// tels：主电话与备用电话合成一行
const tels = computed(() =>
  [props.info?.phone, props.info?.phone1].map((x) => String(x || '').trim()).filter(Boolean).join(' / ')
)
// followNum：关注人数
const followNum = computed(() => Number(props.info?.follow_num || 0))
// score：综合评分，0 视为未评分
const score = computed(() => Number(props.info?.score || 0))

// ===== 派生地址 =====
// id：店铺 id，拼接所有站内地址用
const id = computed(() => Number(props.info?.id || 0))
// catalogTo：产品中心（独立路由 /store/:id/product）
const catalogTo = computed(() => `/store/${id.value}/product`)
// newsTo：资讯列表页
const newsTo = computed(() => `/store/${id.value}/news`)
// webUrl：裸域名补协议；非 http(s) 一律丢弃，避免 javascript: 注入
const webUrl = computed(() => {
  // 取出库里配置的官网地址
  const w = String(props.info?.web || '').trim()
  // 没配置就不渲染按钮
  if (!w) return ''
  // 已带协议直接使用
  if (/^https?:\/\//i.test(w)) return w
  // 只对「像域名」的裸串补 https，其余视为脏数据
  return /^[\w-]+(\.[\w-]+)+/.test(w) ? `https://${w}` : ''
})

// ===== 首屏 =====
// heroTitle：首屏主张——优先 ys，其次店名
const heroTitle = computed(() => ys.value || name.value || '欢迎访问本店官网')
// descParas：简介切段，首屏摘要与关于我们都依赖它
const descParas = computed<string[]>(() => {
  // 剥标签、统一换行
  const raw = descRaw.value.replace(/<[^>]+>/g, '').replace(/\r\n?/g, '\n')
  // 按换行切段并去空白
  return raw.split(/\n+/).map((s) => s.trim()).filter(Boolean)
})
// heroSub：首屏副标题，取简介首段前 90 字
const heroSub = computed(() => {
  // 取第一段
  const s = descParas.value[0] || ''
  // 超长截断加省略号，避免首屏文字过密
  return s.length > 90 ? `${s.slice(0, 90)}…` : s
})

// ===== 图片资源 =====
// shopPics：公司实景图（可能是单张裸路径，后端已统一成数组）
const shopPics = computed<string[]>(() => {
  // 非数组一律当空，防止脏数据让 v-for 报错
  const arr = Array.isArray(props.info?.shop_pic) ? props.info.shop_pic : []
  // 逐个 trim 并去空
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)
})
// spics：店铺轮播图
const spics = computed<string[]>(() => {
  // 同样做数组兜底
  const arr = Array.isArray(props.info?.spics) ? props.info.spics : []
  // 去空白后返回
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)
})
// heroBg：首屏底图，轮播图优先，其次公司图
const heroBg = computed(() => spics.value[0] || shopPics.value[0] || '')
// aboutImg：关于我们右侧图，与首屏错开一张，避免重复观感
const aboutImg = computed(() => shopPics.value[1] || shopPics.value[0] || spics.value[1] || '')
// honor：资质图数组
const honor = computed<string[]>(() => {
  // 非数组当空
  const arr = Array.isArray(props.info?.honor) ? props.info.honor : []
  // 去空白后返回
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)
})

// ===== 数量口径 =====
// goodsList：在售商品数组（后端 desc 接口带 total，about 接口只有数组）
const goodsList = computed<any[]>(() => (Array.isArray(props.goods?.list) ? props.goods!.list : []))
// goodsTotal：在售型号总数
const goodsTotal = computed(() => Number(props.goods?.total || goodsList.value.length || 0))
// cateTree：店铺类目树
const cateTree = computed<any[]>(() => (Array.isArray(props.cate) ? props.cate : []))
// cateCount：主营类目数（只数一级，与产品中心的类目条一致）
const cateCount = computed(() => cateTree.value.length)

// firstImg：取商品首图，兼容 JSON 字符串与数组两种历史存法
function firstImg(g: any): string {
  // 依次尝试轮播图、主图字段
  let arr = g?.slider_image ?? g?.logoimg ?? ''
  // 字符串可能是 JSON 数组，先尝试解析
  if (typeof arr === 'string') {
    try { arr = JSON.parse(arr) } catch { arr = arr ? [arr] : [] }
  }
  // 解析结果不是数组就包一层
  if (!Array.isArray(arr)) arr = arr ? [arr] : []
  // 取第一张有效图
  return arr.map((x: any) => String(x || '').trim()).filter(Boolean)[0] || ''
}

// ===== 02 产品系列 =====
// seriesItems：产品系列卡片数据，取销量前 8（与后端 order 一致）
const seriesItems = computed(() =>
  // 逐个映射成 StoreSeriesGrid 需要的形状
  goodsList.value.slice(0, 8).map((g: any) => ({
    // 商品 id，决定跳转地址
    id: Number(g.id),
    // 料号，缺失显示破折号
    sku: String(g.sku || '').trim() || '—',
    // 商品名
    name: String(g.name || '').trim(),
    // 类目名：后端无分类时给的是 '---'，这里清掉
    cate: String(g.cate_name || '').replace(/^-+$/, '').trim(),
    // 主图
    img: firstImg(g),
    // 价格保留两位
    price: Number(g.price || 0).toFixed(2),
    // 计价单位
    unit: String(g.bzdw || '').trim(),
    // 库存，用于打缺货标
    stock: Number(g.stock || 0)
  }))
)
// seriesDesc：产品系列区的说明文案，带上真实数量更有说服力
const seriesDesc = computed(() => {
  // 类目与型号都拿到才写完整句子
  if (cateCount.value && goodsTotal.value) {
    return `覆盖 ${cateCount.value} 个主营类目、${goodsTotal.value} 个在售型号，支持按规格参数筛选与批量询价`
  }
  // 只有型号数时退化成半句
  if (goodsTotal.value) return `共 ${goodsTotal.value} 个在售型号，支持按规格参数筛选与批量询价`
  // 什么都没有给通用文案
  return '按类目浏览本店在售产品线'
})

// ===== 03 应用解决方案 =====
// useCases：一级类目 → 编号卡；类目不足 3 条时不展示（避免一排空卡）
const useCases = computed(() => {
  // 取前 7 个一级类目，7 列正好排满一行
  const top = cateTree.value.slice(0, 7)
  // 少于 3 条横排会显得稀薄，直接不渲染该区块
  if (top.length < 3) return []
  // 逐个映射成卡片数据
  return top.map((c: any, i: number) => ({
    // 编号补零到两位
    no: String(i + 1).padStart(2, '0'),
    // 标题 = 类目名
    title: String(c.name || '').trim() || `类目 ${i + 1}`,
    // 副信息 = 该类目在售数量
    desc: Number(c.count || 0) > 0 ? `${c.count} 个型号` : '',
    // 底图：找该类目下第一个商品的图，找不到留空用渐变
    img: cateCover(String(c.name || '').trim()),
    // 跳转产品中心并带上类目过滤
    to: `/store/${id.value}/product?cid=${c.id}`
  }))
})

// cateCover：在已加载的商品里找同类目的首图，作为类目卡的底图
function cateCover(cateName: string): string {
  // 类目名为空就没法匹配
  if (!cateName) return ''
  // 找出 cate_name 里包含该类目名的第一个商品
  const hit = goodsList.value.find((g: any) => String(g.cate_name || '').includes(cateName))
  // 命中就取它的首图，否则留空
  return hit ? firstImg(hit) : ''
}

// ===== 04 我们的服务 =====
// services：服务承诺卡，能取到真实数值的就写进文案，取不到用中性描述
const services = computed(() => {
  // 综合评分与三项细分评分，0 视为未评分
  const s = score.value
  // 描述相符分
  const dMatch = Number(props.info?.desc_match || 0)
  // 物流服务分
  const express = Number(props.info?.express_service || 0)
  // 服务态度分
  const seller = Number(props.info?.seller_service || 0)
  // 返回 6 张卡，顺序对应买家决策链：有没有货 → 品质 → 选型 → 交付 → 资质 → 售后
  return [
    { icon: 'stock', title: '现货库存', desc: goodsTotal.value ? `${goodsTotal.value} 个型号在售，支持小批量拿样` : '在售型号实时库存，支持小批量拿样' },
    { icon: 'shield', title: '品质保障', desc: s > 0 ? `综合评分 ${s.toFixed(1)}${dMatch > 0 ? `，描述相符 ${dMatch.toFixed(1)}` : ''}` : '原厂渠道货源，可提供规格书与检测报告' },
    { icon: 'support', title: '技术支持', desc: cateCount.value ? `覆盖 ${cateCount.value} 个类目，可协助选型与替代` : '可协助选型、替代型号与封装确认' },
    { icon: 'truck', title: '物流配送', desc: express > 0 ? `物流服务评分 ${express.toFixed(1)}，现货当日发出` : '现货当日发出，支持指定快递与到付' },
    { icon: 'cert', title: '资质认证', desc: honor.value.length ? `已上传 ${honor.value.length} 项资质与检测报告` : '营业执照与产品检测报告齐全' },
    { icon: 'after', title: '售后无忧', desc: seller > 0 ? `服务态度评分 ${seller.toFixed(1)}，退换货 7 天内响应` : '质量问题支持退换，7 天内响应' }
  ]
})

// ===== 05 关于我们 =====
// sinceYear：成立年份，优先 cdate，其次入驻时间 create_time
const sinceYear = computed(() => {
  // 两个来源都试一遍，取第一个 4 位年份
  const raw = String(props.info?.cdate || props.info?.create_time || '')
  // 匹配 19xx / 20xx 开头的年份
  const m = raw.match(/(19|20)\d{2}/)
  // 命中返回年份数字，否则 0
  return m ? Number(m[0]) : 0
})
// stats：关于我们的四个数据格，缺项用评分/关注补位
const stats = computed(() => {
  // 组装候选数据，先按重要性排序
  const all: { label: string; value: string; unit?: string }[] = []
  // 在售型号
  if (goodsTotal.value) all.push({ label: '在售型号', value: String(goodsTotal.value), unit: '个' })
  // 主营类目
  if (cateCount.value) all.push({ label: '主营类目', value: String(cateCount.value), unit: '类' })
  // 经营年限：当前年份 - 成立年份，至少显示 1 年
  if (sinceYear.value) {
    // 用今年减成立年，负数或 0 时按 1 处理
    const years = Math.max(1, new Date().getFullYear() - sinceYear.value)
    all.push({ label: '经营年限', value: String(years), unit: '年' })
  }
  // 关注人数
  if (followNum.value) all.push({ label: '关注企业', value: String(followNum.value), unit: '家' })
  // 综合评分
  if (score.value > 0) all.push({ label: '综合评分', value: score.value.toFixed(1), unit: '分' })
  // 最多四个，保证一行排满且不换行
  return all.slice(0, 4)
})
// aboutMoreTo：关于我们的「查看更多」去向——有资质去资质，没有就去联系区
const aboutMoreTo = computed(() => (honor.value.length ? '#honor' : '#contact'))

// ===== 06 行业动态 =====
// newsItems：资讯数组，字段与后端 article 一致
const newsItems = computed(() => {
  // 非数组兜底成空
  const arr = Array.isArray(props.news) ? props.news : []
  // 映射成 StoreNewsBoard 需要的形状
  return arr.map((n: any) => ({
    // 资讯 id
    id: Number(n.id),
    // 标题
    title: String(n.title || '').trim(),
    // 摘要：没有 desc 时从正文剥标签取前 60 字
    desc: String(n.desc || '').trim() || String(n.content || '').replace(/<[^>]+>/g, '').slice(0, 60),
    // 发布时间
    create_time: String(n.create_time || ''),
    // 阅读数
    views: Number(n.views || 0)
  }))
})

// ===== 08 合作品牌 =====
// partners：商户在「店铺装修-合作品牌」里配置的品牌列表（site_diy.partners），配置了就用 logo 墙
const partners = computed<{ name?: string; logo?: string }[]>(() => {
  // 取装修 JSON 里的 partners 数组，脏数据一律回空数组
  const list = props.info?.site_diy?.partners
  // 只保留有名字或 logo 的条目，避免渲染出空格子
  return Array.isArray(list) ? list.filter((p: any) => p && (p.name || p.logo)) : []
})

// brands：从商品 brand_name（形如 "品牌/English"）聚合去重，最多 10 个
const brands = computed<string[]>(() => {
  // 收集所有品牌名
  const all = goodsList.value
    // 取 brand_name 的斜杠前半段
    .map((g: any) => String(g.brand_name || '').split('/')[0].trim())
    // 去掉空值与后端占位符
    .filter((b) => b && b !== '---')
  // Set 去重后截断
  return Array.from(new Set(all)).slice(0, 10)
})
</script>

<style scoped>
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

/* 段落节奏：白底与浅灰底交替，块间距比旧版更大，接近参考图的空气感 */
.ta-sec { padding: 56px 0; background: var(--c-card); }
.ta-sec--alt { background: var(--c-bg); }

/* 区块底部 CTA：居中描边按钮，点击去产品中心 */
.ta-cta { margin-top: 30px; text-align: center; }
.ta-cta__btn { display: inline-flex; align-items: center; height: 44px; padding: 0 30px; border: 1px solid var(--c-line); border-radius: var(--r-xs); background: var(--c-card); color: var(--c-ink-2); font-size: var(--fs-xs); font-weight: 600; text-decoration: none; transition: var(--ease); }
.ta-cta__btn:hover { border-color: var(--c-accent); background: var(--c-accent); color: #fff; }

@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .ta-sec { padding: 32px 0; }
  .ta-cta { margin-top: 20px; }
}
</style>
