<template>
  <!-- 店铺首页：通栏 Banner + 1200px 紧凑单列模块流（借鉴企业站布局，模块顺序与显隐尊重商户装修配置） -->
  <div class="sa-page">
    <!-- 首屏 Banner：banner 模块显隐由商户控制；没有轮播图时 StoreHero 用品牌渐变占位 -->
    <StoreHero v-if="showHero" :id="id" :info="info" :images="spics" />

    <div class="sa-body">
      <div class="sa-main">
        <component
          v-for="key in visibleKeys"
          :key="key"
          :is="moduleComps[key]"
          v-bind="moduleProps(key)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 店铺首页：取数后按 site_diy.layout 的 order/visible 动态分发到展示模块。
// 布局参考 szhoauc.com：1200px 居中、紧凑间距、通栏 Banner + 单列模块流。
definePageMeta({ middleware: 'staff' })

import StoreHero from '~/components/store-modules/StoreHero.vue'
import StoreModuleProfile from '~/components/store-modules/StoreModuleProfile.vue'
import StoreModuleCate from '~/components/store-modules/StoreModuleCate.vue'
import StoreModuleAdvantage from '~/components/store-modules/StoreModuleAdvantage.vue'
import StoreModuleGoods from '~/components/store-modules/StoreModuleGoods.vue'
import StoreModuleAbout from '~/components/store-modules/StoreModuleAbout.vue'
import StoreModuleGallery from '~/components/store-modules/StoreModuleGallery.vue'
import StoreModuleHonor from '~/components/store-modules/StoreModuleHonor.vue'
import StoreModulePartner from '~/components/store-modules/StoreModulePartner.vue'
import StoreModuleNews from '~/components/store-modules/StoreModuleNews.vue'
import StoreModuleContact from '~/components/store-modules/StoreModuleContact.vue'

const { id, info, cate } = await useStoreDetail()

// moduleComps：模块 key 到组件的映射，只渲染白名单内的组件
const moduleComps: Record<string, any> = {
  // 诚信档案
  profile: StoreModuleProfile,
  // 产品分类
  cate: StoreModuleCate,
  // 我们的优势
  advantage: StoreModuleAdvantage,
  // 热销产品
  goods: StoreModuleGoods,
  // 公司介绍
  about: StoreModuleAbout,
  // 公司实景
  gallery: StoreModuleGallery,
  // 荣誉资质
  honor: StoreModuleHonor,
  // 合作品牌
  partner: StoreModulePartner,
  // 店铺资讯
  news: StoreModuleNews,
  // 联系我们
  contact: StoreModuleContact
}

// DEFAULT_ORDER：老店铺没配 layout 时的默认模块顺序，贴近参考企业站：产品 → 介绍 → 优势 → 其它
const DEFAULT_ORDER = ['goods', 'about', 'advantage', 'cate', 'profile', 'gallery', 'honor', 'partner', 'news', 'contact']

// spics：首页轮播图数组（sp_seller.spics），过滤空值
const spics = computed<string[]>(() => {
  // 接口下发值可能是数组，兼容脏数据
  const v = info.value?.spics
  // 只保留非空字符串
  return Array.isArray(v) ? v.filter((s: any) => typeof s === 'string' && s.trim()) : []
})

// partners：商户在店铺装修里配置的合作品牌（site_diy.partners），[{name, logo}]
const partners = computed<any[]>(() => {
  // site_diy 由后端解码成对象，老店铺可能没有
  const raw = info.value?.site_diy?.partners
  // 非数组当空配置
  if (!Array.isArray(raw)) return []
  // 规范成字符串字段
  return raw.map((p: any) => ({ name: String(p?.name || ''), logo: String(p?.logo || '') }))
})

const { data } = await useAsyncData(
  // key 绑定店铺 id，切店铺时重新取数
  () => `store-about-${id.value}`,
  // 取店铺扩展数据（商品、资讯、荣誉）
  async () => {
    // 接口异常时给空对象，页面各模块有空态兜底
    try {
      return await apiGet<any>('/api/webStore/about', { id: id.value })
    } catch {
      return {}
    }
  },
  // 路由 id 变化时重新执行
  { watch: [id] }
)

// goods：热销商品数组（about 接口取前 8 件）
const goods = computed<any[]>(() => data.value?.info?.goods_list || [])
// news：店铺资讯数组（about 接口 alist）
const news = computed<any[]>(() => data.value?.info?.alist || [])

// honors：荣誉资质图片数组，兼容后端偶发返回单个字符串
const honors = computed<string[]>(() => {
  // 取 about 接口下发的 honor 字段
  const h = data.value?.info?.honor
  // 数组时过滤空值
  if (Array.isArray(h)) return h.filter(Boolean)
  // 单个字符串时包成数组
  if (typeof h === 'string' && h) return [h]
  // 其它情况当没有配置
  return []
})

// brands：未配置合作品牌时，从在售商品聚合出的品牌名（去重、去空）
const brands = computed<string[]>(() => {
  // 从商品列表里逐个取 brand_name，过滤空值与占位符后去重
  const list = goods.value.map((g: any) => String(g?.brand_name || '').trim()).filter((b) => b && b !== '---')
  // 返回去重后的品牌名数组
  return [...new Set(list)]
})

// layout：商户保存的布局配置，缺省时当空对象走默认
const layout = computed(() => {
  // 后端已把 site_diy 解码成对象
  const lay = info.value?.site_diy?.layout
  // 没配过就当空对象
  return lay && typeof lay === 'object' ? lay : {}
})

// isVisible：判断某个模块是否显示，显式 false/0/'0'/'false' 才隐藏
function isVisible(key: string): boolean {
  // 取该模块可见性配置
  const v = layout.value?.visible?.[key]
  // 未配置默认显示
  if (v === undefined) return true
  // 显式隐藏值才跳过
  return !(v === false || v === 0 || v === '0' || v === 'false')
}

// orderedKeys：按商户顺序排列、且组件存在且可见的模块 key 列表
const orderedKeys = computed<string[]>(() => {
  // 配置里的顺序数组，非数组时用默认顺序
  const order: string[] = Array.isArray(layout.value?.order) ? layout.value.order : DEFAULT_ORDER
  // 过滤：组件存在 + 可见；去重防止脏配置重复渲染
  const seen = new Set<string>()
  // 结果列表
  const out: string[] = []
  // 逐个检查顺序
  for (const k of order) {
    // 不在白名单、已收录或隐藏就跳过
    if (!moduleComps[k] || seen.has(k) || !isVisible(k)) continue
    // 标记已收录
    seen.add(k)
    // 加入结果
    out.push(k)
  }
  // 老配置里没有的模块按默认顺序补到末尾，避免漏模块
  for (const k of DEFAULT_ORDER) {
    // 已存在或隐藏的跳过
    if (seen.has(k) || !isVisible(k)) continue
    // 标记并追加
    seen.add(k)
    // 补到结果末尾
    out.push(k)
  }
  // 返回最终顺序
  return out
})

// visibleKeys：最终要渲染的模块 key（banner 由 Hero 单独承载，不再进模块流）
const visibleKeys = computed<string[]>(() => orderedKeys.value)
// showHero：首屏 Hero 是否显示，banner 模块被商户隐藏时不显示
const showHero = computed(() => isVisible('banner'))

// shopPics：公司实景图数组（sp_seller.shop_pic），兼容旧数据单字符串
const shopPics = computed<string[]>(() => {
  // 取店铺详情里的 shop_pic
  const v = info.value?.shop_pic
  // 数组过滤空值
  if (Array.isArray(v)) return v.filter((s: any) => typeof s === 'string' && s.trim())
  // 旧数据可能是单个字符串
  if (typeof v === 'string' && v.trim()) return [v.trim()]
  // 没有配置返回空数组
  return []
})

// moduleProps：按模块 key 返回它需要的 props，避免每个模块都吃同一份大对象
function moduleProps(key: string): Record<string, any> {
  // 用字典替代长 switch，新增模块时只加一行
  const map: Record<string, Record<string, any>> = {
    // 诚信档案
    profile: { info: info.value },
    // 产品分类
    cate: { id: id.value, clist: cate.value },
    // 我们的优势
    advantage: { info: info.value },
    // 热销产品
    goods: { id: id.value, goods: goods.value },
    // 公司介绍：组件接 ys/desc/id 三个字段
    about: { id: id.value, ys: info.value?.ys, desc: data.value?.info?.desc || info.value?.desc },
    // 公司实景
    gallery: { images: shopPics.value, name: info.value?.name },
    // 荣誉资质
    honor: { images: honors.value, name: info.value?.name },
    // 合作品牌
    partner: { partners: partners.value, brands: brands.value },
    // 店铺资讯
    news: { id: id.value, news: news.value },
    // 联系我们
    contact: { id: id.value, info: info.value }
  }
  // 取不到就给空对象，动态组件会走各自的空态
  return map[key] || {}
}

useHead({ title: `${info.value?.name || '店铺'} - 商家店铺 - 电子元器件之家` })
</script>

<style scoped>
.sa-page { padding-bottom: 30px; background: #f4f7fa; }
.sa-body { width: 1200px; max-width: calc(100% - 28px); margin: 0 auto; padding-top: 16px; }
.sa-main { display: flex; flex-direction: column; gap: 14px; }
@media (max-width: 900px) {
  .sa-body { padding-top: 12px; }
  .sa-main { gap: 12px; }
}
</style>
