<template>
  <div
    ref="topEl"
    class="top"
    :style="{ background: headerBackground, padding: '40px', color: headerTextColor, height: form.topHeight + 'px' }"
  >
    <div class="header-content" style="max-width: 90%; margin: 0 auto; text-align: center">
      <div
        class="name"
        :style="{ fontSize: form.titleFontSize + 'px', marginBottom: '20px', textShadow: headerTextShadow }"
      >
        {{ form.name || '深圳市华宇创精密电子有限公司' }}
      </div>
      <div
        class="title"
        :style="{ fontSize: form.subtitleFontSize + 'px', lineHeight: '1.5', marginBottom: '20px' }"
      >
        {{ form.subtitle || '专注电子连接器二十年，用心做好每一款产品' }}
      </div>
      <div
        class="header-divider"
        :style="{ height: '2px', width: '100px', background: headerDividerColor, margin: '0 auto 20px' }"
      ></div>
      <div class="contact-info" style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; font-size: 16.5px">
        <div :style="{ fontSize: form.lianxisize + 'px' }">
          <i class="layui-icon layui-icon-cellphone" :style="{ fontSize: form.lianxisize + 'px' }"></i> 电话: {{ form.phone || '' }}
        </div>
        <div :style="{ fontSize: form.lianxisize + 'px' }">
          <i class="layui-icon layui-icon-email" :style="{ fontSize: form.lianxisize + 'px' }"></i> 邮箱: {{ form.email || '' }}
        </div>
        <div :style="{ fontSize: form.lianxisize + 'px' }">
          <i class="layui-icon layui-icon-website" :style="{ fontSize: form.lianxisize + 'px' }"></i> 网址: {{ form.website || '' }}
        </div>
      </div>
    </div>
  </div>

  <div
    class="content"
    :style="{
      'grid-template-columns': `repeat(${form.columns}, 1fr)`,
      gap: form.gap + 'px',
      padding: '30px',
      height: form.contentHeight + 'px',
      '--content-h': contentHeight + 'px'
    }"
  >
    <template v-for="group in groups" :key="group.cate_name">
      <div class="cate-header" :style="{ 'grid-column': `1 / span ${form.columns}` }">
        <span class="name">{{ group.cate_name || cuname }}</span>
        <span class="let"></span>
      </div>
      <div
        v-for="(product, index) in group.products"
        :key="product.id + '-' + index"
        class="plist"
        :data-id="product.id"
      >
        <div class="pimg">
          <!-- pimg-img：商品图改为背景图铺满（background-size:cover），html2canvas 支持它；
               放在 tag 之前，避免绝对定位元素盖住序号徽章 -->
          <div class="pimg-img" :style="{ backgroundImage: product.image ? `url('${product.image}')` : 'none' }"></div>
          <span class="tag">{{ getGlmNumber(product.id) }}</span>
          <span v-if="price == 2" class="tag-price">￥{{ product.price }}</span>
          <span v-if="price == 3" class="tag-price3">￥{{ product.price }}</span>
        </div>
        <span class="psku" :style="{ fontSize: form.skuFontSize + 'px' }">{{ product.sku || 'SKU未设置' }}</span>
        <span class="pname" :style="{ fontSize: form.nameFontSize + 'px' }">{{ product.name || 'SKU未设置' }}</span>
        <!-- pbzd：包装数/包装方式，放在卡片文字区右下角；无包装数时渲染空串占位，
             保证每张卡底部行数一致 → 图片区高度恒定（否则有/无这行会让图忽高忽低） -->
        <div class="pbzd">{{ product.bzs ? product.bzs + '个/' + (product.bzdw || '') : '' }}</div>
      </div>
    </template>
  </div>

  <div
    ref="bomEl"
    class="bom"
    :style="{
      background: footerBackground,
      color: footerTextColor,
      padding: '30px',
      textAlign: 'center',
      height: form.bottomHeight + 'px'
    }"
  >
    <div class="footer-content" style="max-width: 90%; margin: 0 auto">
      <div
        class="footer-logo"
        style="font-size: 40.5px; font-weight: bold; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; gap: 10px"
      >
        <i class="layui-icon layui-icon-home"></i>
        <span>{{ form.name || '华宇创精密电子' }}</span>
      </div>
      <div
        class="footer-divider"
        :style="{ height: '1px', width: '200px', background: footerDividerColor, margin: '0 auto 15px' }"
      ></div>
      <div class="footer-info" :style="{ fontSize: form.footerFontSize + 'px', lineHeight: '1.6' }">
        <div style="margin-bottom: 10px">{{ form.address || '' }}</div>
        <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap">
          <div>电话: {{ form.phone || '' }}</div>
          <div>手机: {{ form.mobile || '' }}</div>
          <div>邮箱: {{ form.email || '' }}</div>
        </div>
      </div>
      <div v-if="form.qrCode" class="footer-qrcode" style="margin-top: 20px">
        <div style="display: inline-block; background: #fff; padding: 10px; border-radius: 5px">
          <img :src="form.qrCode" alt="二维码" style="width: 80px; height: 80px" crossorigin="anonymous" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps<{
  form: any
  groups: any[]
  price: number
  cuname: string
  headerBackground: string
  headerTextColor: string
  headerTextShadow: string
  headerDividerColor: string
  footerBackground: string
  footerTextColor: string
  footerDividerColor: string
  getGlmNumber: (id: any) => string
}>()

// 内容区可用高度（px）：海报总高 − 页头实际高 − 页脚实际高。
// 主题里「模板一/模板二/供应商模板」把 .content 的高度写死成 auto，卡片行铺不满整页、
// 页尾会留一大片空白；这里实测出可用高度，交给 poster.vue 的样式（--content-h）去撑满。
const topEl = ref<HTMLElement | null>(null)
const bomEl = ref<HTMLElement | null>(null)
const contentHeight = ref(0)
let resizeObserver: ResizeObserver | null = null

// measureContent：量一次页头/页脚实际高度并算出内容区可用高度；
// 换模板、改上下高度、字号变化都会改变页头/页脚高度，所以由 ResizeObserver 触发重算
function measureContent() {
  const total = Number(props.form?.posterHeight) || 0
  const topH = topEl.value?.offsetHeight || 0
  const bomH = bomEl.value?.offsetHeight || 0
  if (total <= 0) return
  contentHeight.value = Math.max(0, Math.round(total - topH - bomH))
}

onMounted(() => {
  measureContent()
  // SSR 下没有 ResizeObserver，做存在性判断
  if (typeof ResizeObserver !== 'undefined') {
    resizeObserver = new ResizeObserver(() => measureContent())
    if (topEl.value) resizeObserver.observe(topEl.value)
    if (bomEl.value) resizeObserver.observe(bomEl.value)
  }
})

onBeforeUnmount(() => {
  resizeObserver?.disconnect()
  resizeObserver = null
})

// 海报总高由表单控制（不是被 ResizeObserver 观察的元素），单独监听
watch(
  () => props.form?.posterHeight,
  () => nextTick(measureContent)
)
</script>

<style scoped>
/* 响应式：海报的列数/内边距由 script 以内联 style 控制，需用 !important 覆盖才能自适应。
   仅调整列数与内边距，不改动桌面端（媒体查询外无规则）。 */
@media (max-width: 980px) {
  .top,
  .bom {
    padding: 20px !important; /* 覆盖内联 padding:30/40px，窄屏收小留白 */
  }
  .content {
    padding: 16px !important; /* 覆盖内联 padding:30px */
  }
}
/* 响应式：窄屏网格降为 2 列 */
@media (max-width: 760px) {
  .content {
    grid-template-columns: repeat(2, 1fr) !important; /* 覆盖内联列数 */
  }
}
/* 响应式：手机端单列、商品图自适应宽度 */
@media (max-width: 480px) {
  .content {
    grid-template-columns: 1fr !important; /* 覆盖内联列数 */
  }
  .plist .pimg img {
    max-width: 100%;
  }
}

/* ---- 供应商模板（style2）：页头留白与字间距调到更舒适的观感 ----
   只影响 style2，其它模板（style0/1/9 等）保持原样。
   用 :global(.style2) 是因为 .style2 类挂在父组件（.mini-poster / .poster）根节点上，不在本组件 scope 内。 */
:global(.style2) .top {
  padding-top: 64px !important; /* 拉开标题与画布顶边的距离（覆盖内联 padding:40px） */
  padding-bottom: 40px !important; /* 底部保持原留白 */
}
:global(.style2) .top .header-content {
  width: 90%; /* 撑满 max-width，避免 flex/居中时宽度塌缩 */
}
:global(.style2) .top .name {
  letter-spacing: 0.08em; /* 公司名加字间距，避免大字号下字挤在一起 */
  margin-bottom: 24px !important; /* 标题与副标题之间多留一点气口 */
}
:global(.style2) .top .title {
  letter-spacing: 0.04em; /* 副标题轻微加字间距，长句更易读 */
  line-height: 1.6 !important; /* 行高放宽，避免上下行贴太近 */
  margin-bottom: 22px !important; /* 副标题与分隔线之间留白 */
}
:global(.style2) .top .header-divider {
  margin-bottom: 22px !important; /* 分隔线与联系方式之间留白 */
}
:global(.style2) .top .contact-info {
  letter-spacing: 0.02em; /* 联系方式轻微加字间距，更清爽 */
}
</style>
