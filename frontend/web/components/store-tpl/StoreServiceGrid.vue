<template>
  <!-- 服务承诺卡：3 列网格，卡片 = 图标 + 标题 + 说明
       图标用内置 path 表选择，避免为了几个小图标再引第三方图标库 -->
  <ul class="ssv">
    <li v-for="(it, i) in items" :key="it.title + i" class="ssv__card">
      <span class="ssv__ico">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path :d="iconOf(it.icon)" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </span>
      <b class="ssv__ttl">{{ it.title }}</b>
      <p class="ssv__desc">{{ it.desc }}</p>
    </li>
  </ul>
</template>

<script setup lang="ts">
// StoreServiceGrid：官网模板的「我们的服务」卡片墙。
// 文案由父级按店铺数据拼好（库存/评分/证书数等），这里只按 icon 键取内置线性图标
interface ServiceItem {
  // icon：图标键，见 ICONS；给未知值会回落到通用对钩
  icon?: string
  // title：服务标题，4~6 字最佳
  title: string
  // desc：一句说明，建议 30 字内
  desc: string
}

defineProps<{
  // items：服务卡数组，3 的倍数（3 或 6 条）排版最整齐
  items: ServiceItem[]
}>()

// ICONS：内置线性图标 path 表，单条 path 里可用多条子路径
const ICONS: Record<string, string> = {
  // stock：纸箱（现货库存）
  stock: 'M12 3 20 7v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10',
  // shield：盾牌 + 对钩（品质保障）
  shield: 'M12 3l7 3v5.5c0 4.3-3 7.7-7 9.5-4-1.8-7-5.2-7-9.5V6zM9 12l2.2 2.2L15.5 10',
  // support：耳机 + 麦克风（技术支持）
  support: 'M4 13v-1a8 8 0 0 1 16 0v1M4 13h2v5H5a1 1 0 0 1-1-1zM20 13h-2v5h1a1 1 0 0 0 1-1zM18 18v1a3 3 0 0 1-3 3h-2',
  // truck：货车 + 双轮（物流配送）
  truck: 'M3 6h11v9H3zM14 9h4l3 3v3h-7M6.5 18.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3M17.5 18.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3',
  // cert：文档 + 折角 + 印章线（资质认证）
  cert: 'M6 3h9l4 4v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2M14 3v5h5M8 13h6M8 16.5h4',
  // after：心形（售后无忧）
  after: 'M12 20s-7-4.3-7-9.3A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7 3.7C19 15.7 12 20 12 20z'
}

// iconOf：按图标键取 path，未登记的键回落到对钩，保证卡片不缺图形
function iconOf(key?: string): string {
  // 先按 key 查表，命中直接返回
  const hit = key ? ICONS[key] : ''
  // 未命中就用对钩兜底，避免 svg 里出现空 path
  return hit || 'M5 12.5 9.5 17 19 7.5'
}
</script>

<style scoped>
.ssv { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin: 0; padding: 0; list-style: none; }

.ssv__card { padding: 26px 24px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); transition: var(--ease); }
.ssv__card:hover { border-color: var(--c-accent); box-shadow: var(--sh-soft-hover); transform: translateY(-3px); }

/* 图标圆环：实心浅蓝底 + 主色描边图标，视觉上比纯线框更有支撑感 */
.ssv__ico { display: inline-flex; align-items: center; justify-content: center; width: 46px; height: 46px; border-radius: 50%; background: var(--c-accent-soft); color: var(--c-accent); }
.ssv__ico svg { width: 24px; height: 24px; }

.ssv__ttl { display: block; margin: 16px 0 8px; color: var(--c-ink); font-size: var(--fs-sm); font-weight: 700; }
.ssv__desc { margin: 0; color: var(--c-muted); font-size: var(--fs-xs); line-height: 1.8; }

@media (max-width: 1100px) {
  .ssv { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .ssv { grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 12px; }
  .ssv__card { padding: 20px 18px; }
}
</style>
