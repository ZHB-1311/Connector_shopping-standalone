<template>
  <!-- 通用展示卡片：紧凑白底卡片 + 居中标题（借鉴企业站蓝色居中栏目标题），各模块只塞内容 -->
  <section class="sm-card" :class="{ 'sm-card--side': side }">
    <header class="sm-card__hd">
      <div class="sm-card__title-wrap">
        <h2 class="sm-card__ttl">{{ title }}</h2>
        <p v-if="subtitle" class="sm-card__sub">{{ subtitle }}</p>
      </div>
      <slot name="extra" />
    </header>
    <slot />
  </section>
</template>

<script setup lang="ts">
// StoreModuleCard：店铺展示模块的统一卡片外壳，紧凑间距 + 居中标题栏，保持各模块观感一致
withDefaults(
  defineProps<{
    // title：卡片标题（如「热销产品」「荣誉资质」）
    title: string
    // subtitle：标题下方的一句说明，可选
    subtitle?: string
    // side：兼容旧调用的侧栏标记，当前布局已统一为单列，仅保留属性不生效
    side?: boolean
  }>(),
  // 默认无副标题
  { side: false, subtitle: '' }
)
</script>

<style scoped>
.sm-card {
  scroll-margin-top: 16px;
  padding: 16px 20px 18px;
  border: 1px solid #e4eaf1;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 1px 4px rgba(11, 31, 51, .04);
}
.sm-card__hd { position: relative; display: flex; align-items: flex-start; justify-content: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #eef2f7; text-align: center; }
.sm-card__hd::after { position: absolute; bottom: -1px; left: 50%; width: 38px; height: 3px; border-radius: 2px; background: #0094e7; content: ''; transform: translateX(-50%); }
.sm-card__title-wrap { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 0; }
.sm-card__ttl { position: relative; margin: 0; color: #0b78c8; font-size: 19px; font-weight: 800; letter-spacing: .2px; line-height: 1.3; }
.sm-card__sub { margin: 0; color: #8b98a9; font-size: 12px; line-height: 1.5; }
.sm-card__hd > :slotted(*) { position: absolute; top: 2px; right: 0; }
@media (max-width: 900px) {
  .sm-card { padding: 14px 12px 16px; }
  .sm-card__ttl { font-size: 17px; }
  .sm-card__hd > :slotted(*) { position: static; margin-left: 8px; }
  .sm-card__hd { flex-wrap: wrap; row-gap: 6px; }
}
</style>
