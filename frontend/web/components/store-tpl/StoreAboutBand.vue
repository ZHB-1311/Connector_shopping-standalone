<template>
  <!-- 关于我们深色带：左文（公司名 + 简介 + 按钮 + 数据）+ 右图
       深底白字承担「品牌背书」的角色，与上方白底陈列区形成节奏对比 -->
  <section :id="anchor" class="sab">
    <div class="container sab__in">
      <div class="sab__txt">
        <p class="sab__eb">{{ eyebrow }}</p>
        <h2 class="sab__ttl">{{ name }}</h2>
        <div class="sab__desc" :class="{ 'is-clamp': !open && longDesc }">
          <p v-for="(p, i) in descParas" :key="i">{{ p }}</p>
          <p v-if="!descParas.length" class="is-empty">该店铺还没有填写公司介绍。</p>
        </div>
        <div class="sab__ops">
          <NuxtLink v-if="moreTo" class="sab__btn" :to="moreTo">{{ moreText || '了解更多' }}</NuxtLink>
          <!-- 简介超长时才给展开按钮，短简介不占位 -->
          <button v-if="longDesc" class="sab__more" type="button" @click="open = !open">{{ open ? '收起' : '展开全文' }}</button>
        </div>

        <dl class="sab__stats">
          <div v-for="(s, i) in stats" :key="s.label + i" class="sab__stat">
            <dd class="num">{{ s.value }}<em v-if="s.unit">{{ s.unit }}</em></dd>
            <dt>{{ s.label }}</dt>
          </div>
        </dl>
      </div>

      <div v-if="img" class="sab__pic">
        <img :src="img" :alt="name" loading="lazy">
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// StoreAboutBand：官网模板的「关于我们」深色带组件。
// 简介按段落渲染并默认折叠 4 段，右侧图片可省（没有实景图时自动变成单列通栏）
interface AboutStat {
  // label：数据标签
  label: string
  // value：数值（已格式化，如 '12'）
  value: string
  // unit：单位，如 '年' / '个'
  unit?: string
}

const props = withDefaults(
  defineProps<{
    // anchor：区块 id，供导航 #company 锚点跳转
    anchor?: string
    // eyebrow：标题上方小字
    eyebrow?: string
    // name：公司名
    name: string
    // desc：公司简介原文（可含 HTML，组件内会剥标签切段）
    desc?: string
    // img：右侧公司实景图
    img?: string
    // stats：底部数据格
    stats?: AboutStat[]
    // moreTo / moreText：按钮地址与文案，moreTo 为空则不渲染按钮
    moreTo?: string
    moreText?: string
  }>(),
  // 锚点默认 company，与 StoreSiteHead 的导航一致
  { anchor: 'company', eyebrow: 'ABOUT US', stats: () => [] }
)

// open：简介是否展开
const open = ref(false)

// descParas：剥掉 HTML 标签后按换行切段，空段丢弃
const descParas = computed<string[]>(() => {
  // 先把标签替换成空串，再统一换行符
  const raw = String(props.desc || '').replace(/<[^>]+>/g, '').replace(/\r\n?/g, '\n')
  // 按换行切段并去首尾空白
  return raw.split(/\n+/).map((s) => s.trim()).filter(Boolean)
})

// longDesc：总字数超过 200 才折叠，避免短简介也出现「展开全文」
const longDesc = computed(() => descParas.value.join('').length > 200)
</script>

<style scoped>
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }

.sab { padding: 56px 0; background: var(--c-dark); }
.sab__in { display: grid; grid-template-columns: 1.15fr 1fr; gap: 44px; align-items: center; }

.sab__eb { margin: 0 0 10px; color: var(--c-accent-light); font-family: var(--font-mono); font-size: 12.5px; letter-spacing: 2.2px; }
.sab__ttl { margin: 0; color: #fff; font-size: var(--fs-xl); font-weight: 800; line-height: 1.3; letter-spacing: -0.6px; }
.sab__desc { margin-top: 16px; }
.sab__desc p { margin: 0 0 12px; color: var(--c-dark-ink); font-size: var(--fs-xs); line-height: 2; }
/* 折叠用 max-height 而不是 line-clamp：简介是多段落，line-clamp 在多 <p> 下不生效 */
.sab__desc.is-clamp { max-height: 8em; overflow: hidden; }
.sab__desc .is-empty { color: var(--c-dark-muted); }

.sab__ops { display: flex; align-items: center; gap: 14px; margin-top: 22px; }
.sab__btn { display: inline-flex; align-items: center; height: 42px; padding: 0 26px; border-radius: var(--r-xs); background: var(--c-accent); color: #fff; font-size: var(--fs-xs); font-weight: 600; text-decoration: none; transition: var(--ease); }
.sab__btn:hover { background: var(--c-accent-light); }
.sab__more { padding: 0; border: 0; background: none; color: var(--c-accent-light); font-size: var(--fs-xs); cursor: pointer; }

/* 数据格：四格等宽，数字大、标签小，靠描边分隔 */
.sab__stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 26px 0 0; }
.sab__stat { padding: 14px 12px; border: 1px solid var(--c-dark-line); border-radius: var(--r-sm); background: rgba(255, 255, 255, .04); text-align: center; }
.sab__stat dd { margin: 0; color: #fff; font-size: var(--fs-lg); font-weight: 800; }
.sab__stat dd em { margin-left: 2px; color: var(--c-accent-light); font-size: 13px; font-style: normal; font-weight: 600; }
.sab__stat dt { margin-top: 6px; color: var(--c-dark-muted); font-size: 12.5px; }

.sab__pic { overflow: hidden; border-radius: var(--r-md); }
.sab__pic img { display: block; width: 100%; height: 100%; max-height: 360px; object-fit: cover; }

@media (max-width: 1100px) {
  .sab__in { grid-template-columns: 1fr; gap: 26px; }
  .sab__pic img { max-height: 280px; }
}
@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .sab { padding: 36px 0; }
  .sab__ttl { font-size: var(--fs-lg); }
  .sab__stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
