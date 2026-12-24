<template>
  <!-- 我们的优势：配了 DIY 卡片走走马灯，没配就展示默认四宫格优势卡（紧凑版） -->
  <StoreModuleCard title="我们的优势" subtitle="选择我们的理由">
    <div v-if="cards.length" class="sm-adv__carousel" @mouseenter="paused = true" @mouseleave="paused = false">
      <div class="sm-adv__stage">
        <div v-if="prevIdx >= 0" class="sm-adv__card is-prev" :style="cardStyle(cards[prevIdx])">
          <div class="sm-adv__body"><h3>{{ cards[prevIdx].title }}</h3><p>{{ cards[prevIdx].desc }}</p></div>
        </div>
        <div v-if="nextIdx >= 0" class="sm-adv__card is-next" :style="cardStyle(cards[nextIdx])">
          <div class="sm-adv__body"><h3>{{ cards[nextIdx].title }}</h3><p>{{ cards[nextIdx].desc }}</p></div>
        </div>
        <component
          :is="cards[idx].link ? 'a' : 'div'"
          class="sm-adv__card is-active"
          :style="cardStyle(cards[idx])"
          :href="cards[idx].link || undefined"
          :target="cards[idx].link ? '_blank' : undefined"
          rel="noopener nofollow"
        >
          <span v-if="!cards[idx].bg" class="sm-adv__ph">{{ idx + 1 }}</span>
          <div class="sm-adv__body">
            <h3>{{ cards[idx].title }}</h3>
            <p>{{ cards[idx].desc }}</p>
          </div>
        </component>
      </div>
      <template v-if="cards.length > 1">
        <button class="sm-adv__arrow sm-adv__arrow--prev" type="button" aria-label="上一张" @click="go(idx - 1)">‹</button>
        <button class="sm-adv__arrow sm-adv__arrow--next" type="button" aria-label="下一张" @click="go(idx + 1)">›</button>
        <div class="sm-adv__dots">
          <button v-for="(c, i) in cards" :key="i" type="button" class="sm-adv__dot" :class="{ 'is-on': i === idx }" :aria-label="`第 ${i + 1} 张`" @click="go(i)" />
        </div>
      </template>
    </div>

    <ul v-else class="sm-adv__grid">
      <li v-for="f in features" :key="f.t" class="sm-adv__feat">
        <span class="sm-adv__feat-ico" v-html="f.icon"></span>
        <div class="sm-adv__feat-txt"><h3>{{ f.t }}</h3><p>{{ f.d }}</p></div>
      </li>
    </ul>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleAdvantage：商户端「我们的优势」DIY 模块的前台展示，卡片走马灯 + 默认四宫格兜底
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：info 为店铺详情，优势卡片数据在 info.site_diy.advantageCards
const props = defineProps<{
  // info：店铺详情对象
  info?: any
}>()

// cards：店铺 DIY 的优势卡片；没配置时返回空数组，模板回退到默认优势卡
const cards = computed(() => {
  // 后端把 site_diy 解码后随 info 下发，老店铺没有这个字段
  const raw = props.info?.site_diy?.advantageCards
  // 不是数组就当没配置
  if (!Array.isArray(raw)) return []
  // 逐条规范成固定四字段
  const list = raw.map((c: any) => ({
    // 标题截 40 字
    title: String(c?.title || '').slice(0, 40),
    // 描述截 120 字
    desc: String(c?.desc || '').slice(0, 120),
    // 背景图，空串表示用渐变占位
    bg: String(c?.bg || ''),
    // 跳转链接，空串表示不可点
    link: String(c?.link || '')
  }))
  // 标题、描述、背景全空的条目丢掉
  return list.filter((c) => c.title || c.desc || c.bg)
})

// idx：当前显示的卡片下标
const idx = ref(0)
// paused：鼠标悬停时暂停自动播放
const paused = ref(false)
// timer：自动播放定时器句柄
let timer: ReturnType<typeof setInterval> | null = null

// go：切到第 i 张，取模循环
function go(i: number) {
  // 没卡片时长度按 1 算，避免取模 0
  const n = cards.value.length || 1
  // 先补一轮再取模，保证负数也落在合法范围
  idx.value = ((i % n) + n) % n
}

// prevIdx：左侧幽灵卡下标，不足两张返回 -1
const prevIdx = computed(() => {
  // 只有一张没有邻居
  if (cards.value.length < 2) return -1
  // 环绕到前一张
  return (idx.value - 1 + cards.value.length) % cards.value.length
})

// nextIdx：右侧幽灵卡下标，不足两张返回 -1
const nextIdx = computed(() => {
  // 只有一张没有邻居
  if (cards.value.length < 2) return -1
  // 环绕到后一张
  return (idx.value + 1) % cards.value.length
})

// cardStyle：有背景图就内联背景，没有交给 CSS 渐变
function cardStyle(c: any) {
  // 没图返回空对象
  if (!c?.bg) return {}
  // 有图用内联背景图
  return { backgroundImage: `url('${c.bg}')` }
}

onMounted(() => {
  // 每 4 秒前进一张，悬停中或不足两张跳过
  timer = setInterval(() => {
    // 悬停不切
    if (paused.value) return
    // 不足两张不切
    if (cards.value.length < 2) return
    // 前进一张
    go(idx.value + 1)
  }, 4000)
})
onBeforeUnmount(() => {
  // 销毁时清定时器
  if (timer) clearInterval(timer)
})
watch(cards, () => {
  // 卡片变化时回到第一张
  idx.value = 0
})

// features：未配置 DIY 卡片时的默认优势兜底
const features = [
  // 品质保证
  { t: '品质保证', d: '严格把控来料与出货流程，提供产品规格与批次追溯支持', icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5.5c0 4.3-3 8-7 9.5-4-1.5-7-5.2-7-9.5V6z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m8.8 12 2.2 2.2 4.2-4.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>' },
  // 专业供应
  { t: '专业供应', d: '主营电子元器件，常用型号可在线按类目与规格快速筛选', icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M12 3.5v2.2M12 18.3v2.2M4.6 12H2.4M21.6 12h-2.2M6.8 6.8 5.2 5.2M18.8 18.8l-1.6-1.6M17.2 6.8l1.6-1.6M5.2 18.8l1.6-1.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>' },
  // 快速响应
  { t: '快速响应', d: '在线提交询价或联系商家，及时获取型号价格与交期信息', icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 7.5h10v8h-10z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M12.5 10.5h4l3 3v2h-7z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="6.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="16.5" cy="17.5" r="1.8" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>' },
  // 贴心服务
  { t: '贴心服务', d: '一对一沟通选型与售后问题，支持批量采购咨询', icon: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 13v-1.2a7.5 7.5 0 0 1 15 0V13" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><rect x="3" y="12.6" width="3.4" height="5.4" rx="1.4" fill="none" stroke="currentColor" stroke-width="1.7"/><rect x="17.6" y="12.6" width="3.4" height="5.4" rx="1.4" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M19.3 18v.6a2.4 2.4 0 0 1-2.4 2.4H13" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>' }
]
</script>

<style scoped>
.sm-adv__carousel { position: relative; }
.sm-adv__stage { position: relative; height: 190px; overflow: hidden; border-radius: 4px; }
.sm-adv__stage::before,
.sm-adv__stage::after { position: absolute; top: 0; bottom: 0; z-index: 4; width: 26px; pointer-events: none; content: ''; }
.sm-adv__stage::before { left: 0; background: linear-gradient(90deg, #fff, transparent); }
.sm-adv__stage::after { right: 0; background: linear-gradient(270deg, #fff, transparent); }
.sm-adv__card { position: absolute; top: 0; left: 0; display: block; width: 100%; height: 100%; overflow: hidden; border-radius: 4px; background: linear-gradient(135deg, #0b78c8, #06335e); background-position: center; background-size: cover; color: #fff; text-decoration: none; transition: transform .45s var(--ease), opacity .45s var(--ease); }
.sm-adv__card.is-prev { z-index: 1; opacity: .3; transform: translateX(-86%) scale(.86); }
.sm-adv__card.is-next { z-index: 1; opacity: .3; transform: translateX(86%) scale(.86); }
.sm-adv__card.is-active { z-index: 3; opacity: 1; transform: translateX(0) scale(1); box-shadow: 0 4px 14px rgba(11, 31, 51, .16); }
.sm-adv__card::after { position: absolute; inset: 0; background: linear-gradient(180deg, transparent 30%, rgba(0, 0, 0, .58) 100%); content: ''; }
.sm-adv__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255, 255, 255, .2); font-family: var(--font-mono); font-size: 60px; font-weight: 700; }
.sm-adv__body { position: absolute; right: 14px; bottom: 14px; left: 14px; z-index: 2; }
.sm-adv__body h3 { margin: 0 0 3px; font-size: 16.5px; font-weight: 700; line-height: 1.3; }
.sm-adv__body p { display: -webkit-box; overflow: hidden; margin: 0; font-size: 12.5px; line-height: 1.55; opacity: .9; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; }
.sm-adv__arrow { position: absolute; top: 50%; z-index: 5; display: flex; align-items: center; justify-content: center; width: 28px; height: 40px; border: 0; border-radius: 3px; background: rgba(0, 0, 0, .32); color: #fff; font-size: 20px; line-height: 1; cursor: pointer; transform: translateY(-50%); }
.sm-adv__arrow--prev { left: 6px; }
.sm-adv__arrow--next { right: 6px; }
.sm-adv__dots { position: absolute; right: 0; bottom: 8px; left: 0; z-index: 6; display: flex; justify-content: center; gap: 5px; }
.sm-adv__dot { width: 16px; height: 3px; padding: 0; border: 0; border-radius: 2px; background: rgba(255, 255, 255, .5); cursor: pointer; }
.sm-adv__dot.is-on { background: #fff; }

/* 默认四宫格：紧凑横排 */
.sm-adv__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 0; padding: 0; list-style: none; }
.sm-adv__feat { display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid #eaf0f6; border-radius: 4px; background: #fafcfe; transition: var(--ease); }
.sm-adv__feat:hover { border-color: #cfe6f8; background: #f4fafe; }
.sm-adv__feat-ico { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 6px; background: #eaf6fe; color: #0094e7; }
.sm-adv__feat-ico :deep(svg) { width: 18px; height: 18px; }
.sm-adv__feat-txt h3 { margin: 0; color: #16324d; font-size: 13.5px; font-weight: 700; }
.sm-adv__feat-txt p { margin: 3px 0 0; color: #7a8a9c; font-size: 12px; line-height: 1.55; }
@media (max-width: 900px) {
  .sm-adv__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .sm-adv__stage { height: 170px; }
}
@media (max-width: 560px) {
  .sm-adv__grid { grid-template-columns: 1fr; }
}
</style>
