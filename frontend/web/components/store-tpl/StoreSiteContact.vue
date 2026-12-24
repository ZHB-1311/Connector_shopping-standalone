<template>
  <section id="contact" class="sc-contact" :class="`sc-contact--${tpl}`">
    <div class="container">
      <div class="sc-contact__hd">
        <h2 class="sc-contact__title">联系我们</h2>
        <p class="sc-contact__sub">{{ name }} · 欢迎来电咨询或在线留言</p>
      </div>

      <div class="sc-contact__grid">
        <!-- 联系方式：只显示有值的行，避免空白占位 -->
        <dl class="sc-rows">
          <div v-if="contacts" class="sc-row">
            <dt>{{ tpl === 'b' ? 'CONTACT' : '联系人' }}</dt>
            <dd>{{ contacts }}<template v-if="contacts1"> / {{ contacts1 }}</template></dd>
          </div>
          <div v-if="tels" class="sc-row">
            <dt>{{ tpl === 'b' ? 'TEL' : '电话' }}</dt>
            <dd class="num">{{ tels }}</dd>
          </div>
          <div v-if="email" class="sc-row">
            <dt>{{ tpl === 'b' ? 'EMAIL' : '邮箱' }}</dt>
            <dd>{{ email }}</dd>
          </div>
          <div v-if="qq" class="sc-row">
            <dt>{{ tpl === 'b' ? 'QQ' : '客服 QQ' }}</dt>
            <dd class="num">{{ qq }}</dd>
          </div>
          <div v-if="address" class="sc-row">
            <dt>{{ tpl === 'b' ? 'ADDR' : '地址' }}</dt>
            <dd>{{ address }}</dd>
          </div>
          <div v-if="cdate" class="sc-row">
            <dt>{{ tpl === 'b' ? 'SINCE' : '成立时间' }}</dt>
            <dd class="num">{{ cdate }}</dd>
          </div>
          <div v-if="!contacts && !tels && !email && !address" class="sc-row">
            <dt>提示</dt>
            <dd>该店铺还没有填写联系方式</dd>
          </div>
        </dl>

        <!-- 右侧行动区：官网外链 + 产品中心 + 关注 -->
        <aside class="sc-side">
          <p class="sc-side__t">需要报价或样品？</p>
          <p class="sc-side__d">直接进入本店产品中心查看库存与阶梯价，或跳转官网了解完整产线。</p>
          <div class="sc-side__ops">
            <NuxtLink class="sc-btn sc-btn--main" :to="catalogTo">进入产品中心</NuxtLink>
            <a v-if="webUrl" class="sc-btn" :href="webUrl" target="_blank" rel="noopener noreferrer">访问官方网站</a>
            <NuxtLink v-if="newsTo" class="sc-btn" :to="newsTo">新闻资讯</NuxtLink>
          </div>
          <p v-if="ys" class="sc-side__ys">主营：{{ ys }}</p>
        </aside>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// StoreSiteContact：三套模板共用的「联系我们」区块。
// 只做展示与跳转，不发请求；数据从父级传入，避免每个模板组件各自调接口。
defineProps<{
  tpl: 'a' | 'b' | 'c'
  name?: string
  contacts?: string
  contacts1?: string
  tels?: string
  email?: string
  qq?: string
  address?: string
  cdate?: string
  ys?: string
  webUrl?: string
  catalogTo: string
  newsTo?: string
}>()
</script>

<style scoped>
.container { max-width: var(--max); margin: 0 auto; padding: 0 24px; }
.sc-contact { padding: 44px 0 52px; }
.sc-contact__hd { margin-bottom: 22px; }
.sc-contact__title { margin: 0; color: var(--c-ink); font-size: var(--fs-lg); font-weight: 800; }
.sc-contact__title::after { display: block; width: 42px; height: 3px; margin-top: 10px; border-radius: 2px; background: var(--c-accent); content: ''; }
.sc-contact__sub { margin: 10px 0 0; color: var(--c-label); font-size: var(--fs-xs); }

.sc-contact__grid { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; align-items: start; }

/* 联系方式表：左标签右值，B 模板用等宽大写标签 */
.sc-rows { margin: 0; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); overflow: hidden; }
.sc-row { display: flex; gap: 16px; padding: 13px 18px; }
.sc-row + .sc-row { border-top: 1px solid var(--c-line-2); }
.sc-row dt { flex: 0 0 96px; color: var(--c-label); font-size: var(--fs-xs); }
.sc-row dd { flex: 1; min-width: 0; margin: 0; color: var(--c-ink-2); font-size: var(--fs-sm); word-break: break-all; }

/* 右侧行动卡 */
.sc-side { padding: 22px; border-radius: var(--r-md); background: var(--c-dark); color: var(--c-dark-ink); }
.sc-side__t { margin: 0 0 8px; color: #fff; font-size: var(--fs-md); font-weight: 700; }
.sc-side__d { margin: 0 0 16px; color: var(--c-dark-muted); font-size: var(--fs-xs); line-height: 1.7; }
.sc-side__ops { display: flex; flex-direction: column; gap: 10px; }
.sc-btn { display: flex; align-items: center; justify-content: center; height: 40px; border: 1px solid var(--c-dark-line); border-radius: var(--r-sm); color: var(--c-dark-ink); font-size: var(--fs-sm); text-decoration: none; transition: var(--ease); }
.sc-btn:hover { border-color: #fff; color: #fff; }
.sc-btn--main { border-color: var(--c-accent); background: var(--c-accent); color: #fff; font-weight: 600; }
.sc-btn--main:hover { border-color: var(--c-accent-light); background: var(--c-accent-light); }
.sc-side__ys { margin: 16px 0 0; color: var(--c-dark-dim); font-size: var(--fs-xs); line-height: 1.6; }

/* B 模板：去掉卡片阴影感，走表格化 */
.sc-contact--b .sc-rows { border-radius: var(--r-xs); }
.sc-contact--b .sc-row dt { font-family: var(--font-mono); font-size: 12.5px; letter-spacing: .5px; }
.sc-contact--b .sc-side { border: 1px solid var(--c-line); background: var(--c-card); color: var(--c-ink-2); }
.sc-contact--b .sc-side__t { color: var(--c-ink); font-family: var(--font-sans); }
.sc-contact--b .sc-side__d { color: var(--c-muted); }
.sc-contact--b .sc-btn { border-color: var(--c-line); color: var(--c-ink-2); }
.sc-contact--b .sc-btn:hover { border-color: var(--c-accent); color: var(--c-accent); }
.sc-contact--b .sc-btn--main { border-color: var(--c-accent); background: var(--c-accent); color: #fff; }
.sc-contact--b .sc-side__ys { color: var(--c-label); }

/* C 模板：浅灰底，圆角更大，更接近店铺页 */
.sc-contact--c { background: var(--c-bg); }
.sc-contact--c .sc-rows { border-radius: var(--r-lg); }
.sc-contact--c .sc-side { border-radius: var(--r-lg); background: linear-gradient(135deg, var(--c-accent-dark), var(--c-accent)); }

@media (max-width: 900px) {
  .container { padding: 0 14px; }
  .sc-contact { padding: 30px 0 36px; }
  .sc-contact__grid { grid-template-columns: 1fr; }
  .sc-row { flex-direction: column; gap: 4px; }
  .sc-row dt { flex: none; }
}
</style>
