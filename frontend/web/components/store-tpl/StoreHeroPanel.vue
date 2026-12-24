<template>
  <!-- 首屏大图带：底图 + 深色遮罩 + 居中主标题 + 双按钮
       没有底图时用深蓝渐变兜底，保证任何店铺都不会出现空白首屏 -->
  <section class="shp" :class="{ 'shp--plain': !bg }">
    <div v-if="bg" class="shp__bg" :style="{ backgroundImage: `url('${bg}')` }" />
    <div class="shp__mask" />

    <div class="container shp__in">
      <p v-if="kicker" class="shp__kicker">{{ kicker }}</p>
      <h2 class="shp__ttl">{{ title }}</h2>
      <p v-if="subtitle" class="shp__sub">{{ subtitle }}</p>

      <div v-if="primaryText || secondText" class="shp__ops">
        <NuxtLink v-if="primaryText && primaryTo" class="shp__btn shp__btn--main" :to="primaryTo">{{ primaryText }}</NuxtLink>
        <NuxtLink v-if="secondText && secondTo" class="shp__btn" :to="secondTo">{{ secondText }}</NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// StoreHeroPanel：官网模板的首屏横幅组件。
// 标题/副标题/按钮全部由父级传入，三套模板可以复用同一套「大图 + 居中文字」的首屏
defineProps<{
  // bg：底图地址，空则不渲染图片层（用渐变兜底）
  bg?: string
  // kicker：主标题上方的小字，一般是店名或行业定位
  kicker?: string
  // title：首屏主张，建议 8~18 字，如「高性能电子连接器解决方案」
  title: string
  // subtitle：补充说明，2 行内最合适
  subtitle?: string
  // primaryText / primaryTo：主按钮文案与跳转地址，两者齐备才渲染
  primaryText?: string
  primaryTo?: string
  // secondText / secondTo：次要按钮文案与跳转地址（通常指向页面内锚点）
  secondText?: string
  secondTo?: string
}>()
</script>

<style scoped>
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

.shp { position: relative; display: flex; align-items: center; overflow: hidden; min-height: 420px; background: linear-gradient(120deg, var(--c-dark) 0%, #14395c 52%, var(--c-accent-dark) 100%); }
.shp__bg { position: absolute; inset: 0; background-position: center; background-size: cover; transform: scale(1.02); }
/* 遮罩左深右浅：文字居中但整体压暗，图片细节仍能看到 */
.shp__mask { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(6, 20, 34, .82) 0%, rgba(6, 20, 34, .68) 55%, rgba(6, 20, 34, .86) 100%); }

.shp__in { position: relative; width: 100%; padding-top: 74px; padding-bottom: 78px; text-align: center; }
.shp__kicker { margin: 0 0 14px; color: var(--c-accent-light); font-family: var(--font-mono); font-size: var(--fs-xs); letter-spacing: 2.4px; text-transform: uppercase; }
.shp__ttl { max-width: 900px; margin: 0 auto; color: #fff; font-size: var(--fs-2xl); font-weight: 800; line-height: 1.28; letter-spacing: -1px; }
.shp__sub { max-width: 720px; margin: 16px auto 0; color: var(--c-dark-ink); font-size: var(--fs-sm); line-height: 1.9; }

.shp__ops { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 30px; }
.shp__btn { display: inline-flex; align-items: center; justify-content: center; height: 46px; padding: 0 30px; border: 1px solid rgba(255, 255, 255, .34); border-radius: var(--r-xs); color: #fff; font-size: var(--fs-sm); text-decoration: none; transition: var(--ease); }
.shp__btn:hover { border-color: #fff; background: rgba(255, 255, 255, .14); }
.shp__btn--main { border-color: var(--c-accent); background: var(--c-accent); font-weight: 700; }
.shp__btn--main:hover { border-color: var(--c-accent-light); background: var(--c-accent-light); }

@media (max-width: 1100px) {
  .shp { min-height: 360px; }
  .shp__ttl { font-size: var(--fs-xl); }
}
@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .shp { min-height: 260px; }
  .shp__in { padding-top: 46px; padding-bottom: 48px; }
  .shp__ttl { font-size: var(--fs-lg); letter-spacing: -0.4px; }
  .shp__sub { font-size: var(--fs-xs); }
  .shp__btn { height: 42px; padding: 0 20px; }
}
</style>
