<template>
  <!-- 店铺首页 Banner：有轮播图时纯图轮播（借鉴参考站通栏大图），没有时用品牌蓝渐变 + 居中文案占位 -->
  <section class="shero" :class="{ 'is-plain': !slides.length }">
    <!-- 有图：通栏轮播 -->
    <template v-if="slides.length">
      <div
        v-for="(s, i) in slides"
        :key="s + i"
        class="shero__slide"
        :class="{ 'is-on': i === idx }"
        :style="{ backgroundImage: `url('${s}')` }"
      />
      <div v-if="slides.length > 1" class="shero__dots">
        <button
          v-for="(s, i) in slides"
          :key="'d' + i"
          type="button"
          class="shero__dot"
          :class="{ 'is-on': i === idx }"
          :aria-label="`第 ${i + 1} 张轮播图`"
          @click="go(i)"
        />
      </div>
    </template>

    <!-- 无图：紧凑品牌横幅占位 -->
    <div v-else class="shero__plain">
      <div class="shero__wrap">
        <span class="shero__eyebrow">平台认证商家 · {{ mainCate || '电子元器件' }}</span>
        <h2 class="shero__title">{{ ys || `${name} · 专业电子元器件供应` }}</h2>
        <p class="shero__desc">{{ summary }}</p>
        <div class="shero__ctas">
          <NuxtLink class="shero__btn shero__btn--main" :to="catalogTo">浏览全部产品</NuxtLink>
          <NuxtLink class="shero__btn" :to="`${homeTo}#contact`">联系商家</NuxtLink>
          <a v-if="webUrl" class="shero__btn" href="javascript:;" @click.prevent="openWeb">访问品牌官网</a>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// StoreHero：店铺首页 Banner 区域。布局对齐参考站：通栏大图，高度收敛到 340px 保持紧凑。
// 轮播图取商户装修的 spics；为空时展示蓝渐变品牌占位，不出现空白。
const props = defineProps<{
  // id：店铺 id
  id: number
  // info：店铺详情对象
  info?: any
  // images：首页轮播图地址数组
  images?: string[]
}>()

// slides：过滤空值后的轮播图列表
const slides = computed<string[]>(() => {
  // 非数组当空列表
  const raw = props.images
  // 只保留非空字符串
  return Array.isArray(raw) ? raw.filter((s) => typeof s === 'string' && s.trim()) : []
})

// idx：当前轮播图下标
const idx = ref(0)
// paused：悬停时暂停自动轮播
const paused = ref(false)
// timer：自动播放定时器句柄
let timer: ReturnType<typeof setInterval> | null = null

// go：切到第 i 张，取模实现循环
function go(i: number) {
  // 没图时长度按 1 算，避免对 0 取模
  const n = slides.value.length || 1
  // 先补一轮再取模，兼容负数下标
  idx.value = ((i % n) + n) % n
}

// name：店铺名
const name = computed(() => String(props.info?.name || '').trim() || '店铺')
// ys：商户填的一句话卖点
const ys = computed(() => String(props.info?.ys || '').trim())
// mainCate：主营类目名
const mainCate = computed(() => String(props.info?.cname || '').replace(/---/g, '').trim())
// homeTo / catalogTo：首页与产品中心地址
const homeTo = computed(() => `/store/${props.id}/about`)
const catalogTo = computed(() => `/store/${props.id}/product`)

// summary：公司简介去 HTML 后截取摘要，没有简介时给中性默认描述
const summary = computed(() => {
  // 取简介原文
  const raw = String(props.info?.desc || '')
  // 去标签与多余空白
  const text = raw.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim()
  // 有正文截前 90 字
  if (text) return text.length > 90 ? `${text.slice(0, 90)}…` : text
  // 默认说明
  return '本店铺已通过平台认证，可在线查看产品型号、咨询报价与联系商家。'
})

// webUrl：官网地址补协议，非法值返回空串
const webUrl = computed(() => {
  // 取原始值
  const w = String(props.info?.web || '').trim()
  // 空值返回空
  if (!w) return ''
  // 已带协议直接用
  if (/^https?:\/\//i.test(w)) return w
  // 裸域名补 https
  if (/^[\w-]+(\.[\w-]+)+/.test(w)) return `https://${w}`
  // 其它丢弃
  return ''
})

// openWeb：外链二次确认后新窗口打开
function openWeb() {
  // 取可用地址
  const w = webUrl.value
  // 无地址或非浏览器环境返回
  if (!w || !import.meta.client) return
  // 二次确认
  if (window.confirm(`温馨提示\n即将跳转到第三方网站，请注意您的账号和财产安全。\n${w}`)) {
    // 新窗口打开
    window.open(w, '_blank', 'noopener')
  }
}

onMounted(() => {
  // 每 5 秒自动切下一张，悬停或不足两张时跳过
  timer = setInterval(() => {
    // 悬停中不切
    if (paused.value) return
    // 不足两张不切
    if (slides.value.length < 2) return
    // 前进一张
    go(idx.value + 1)
  }, 5000)
})
onBeforeUnmount(() => {
  // 销毁时清定时器
  if (timer) clearInterval(timer)
})
watch(slides, () => {
  // 切店铺导致图片变化时回到第一张
  idx.value = 0
})
</script>

<style scoped>
.shero { position: relative; overflow: hidden; height: 340px; background: #0b3b68; }
.shero__slide { position: absolute; inset: 0; background-position: center; background-size: cover; opacity: 0; transition: opacity .6s ease; }
.shero__slide.is-on { opacity: 1; }
.shero__dots { position: absolute; right: 0; bottom: 14px; left: 0; z-index: 3; display: flex; justify-content: center; gap: 7px; }
.shero__dot { width: 22px; height: 4px; padding: 0; border: 0; border-radius: 2px; background: rgba(255, 255, 255, .5); cursor: pointer; }
.shero__dot.is-on { background: #fff; }

/* 无图占位：蓝渐变通栏，文案居中紧凑 */
.shero.is-plain {
  background:
    radial-gradient(760px 300px at 80% 8%, rgba(0, 148, 231, .55), transparent 62%),
    radial-gradient(620px 260px at 8% 100%, rgba(0, 148, 231, .35), transparent 60%),
    linear-gradient(120deg, #06335e 0%, #0a5ea6 58%, #0094e7 100%);
}
.shero__plain { display: flex; align-items: center; justify-content: center; height: 100%; padding: 0 20px; text-align: center; color: #fff; }
.shero__wrap { max-width: 820px; }
.shero__eyebrow { display: inline-block; padding: 3px 12px; border: 1px solid rgba(255, 255, 255, .32); border-radius: 999px; background: rgba(255, 255, 255, .1); color: #dcecfb; font-size: 12px; }
.shero__title { margin: 12px 0 0; font-size: clamp(23px, 2.6vw, 32px); font-weight: 800; line-height: 1.3; }
.shero__desc { max-width: 680px; margin: 10px auto 0; color: rgba(255, 255, 255, .82); font-size: 14px; line-height: 1.75; }
.shero__ctas { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 18px; }
.shero__btn { display: inline-flex; align-items: center; height: 38px; padding: 0 20px; border: 1px solid rgba(255, 255, 255, .42); border-radius: 4px; background: rgba(255, 255, 255, .1); color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; transition: var(--ease); }
.shero__btn:hover { background: rgba(255, 255, 255, .2); color: #fff; }
.shero__btn--main { border-color: #fff; background: #fff; color: #0a4f8f; }
.shero__btn--main:hover { background: #eaf6fe; color: #0a4f8f; }
@media (max-width: 900px) {
  .shero { height: 250px; }
  .shero__title { font-size: 21px; }
  .shero__desc { font-size: 13px; }
}
</style>
