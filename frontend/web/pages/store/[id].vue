<template>
  <div class="site">
    <!-- 店铺迷你站（商家店铺/期刊/资讯/相册）统一用店铺品牌头；商家目录页仍用全站头 -->
    <StoreSiteHeader v-if="isStoreSite" />
    <AppHeader v-else />

    <main class="site-main">
      <template v-if="isStoreSite">
        <div v-if="!info" class="container sp-wrap">
          <div class="sp-empty">
            <p class="sp-empty__t">店铺不存在或已关闭</p>
            <NuxtLink class="sp-empty__btn" to="/store">返回店铺列表</NuxtLink>
          </div>
        </div>
        <NuxtPage v-else />
      </template>

      <template v-else>
        <div class="sp-bar">
          <div class="container sp-bar__in">
            <NuxtLink to="/">首页</NuxtLink>
            <span class="sp-bar__sep">&gt;</span>
            <NuxtLink to="/store">店铺列表</NuxtLink>
            <span class="sp-bar__sep">&gt;</span>
            <span class="sp-bar__cur">{{ info?.name || '店铺' }}</span>
          </div>
        </div>

        <div class="container sp-wrap">
          <div v-if="!info" class="sp-empty">
            <span class="sp-empty__ico">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5V19a1.5 1.5 0 0 0 1.5 1.5h13A1.5 1.5 0 0 0 20 19V9.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M3 9.5 5.2 4.6A1.5 1.5 0 0 1 6.6 3.7h10.8a1.5 1.5 0 0 1 1.4.9L21 9.5z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M9.6 13.6h4.8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
            </span>
            <p class="sp-empty__t">店铺不存在或已关闭</p>
            <p class="sp-empty__d">该店铺可能已下线，去店铺列表看看其它店铺吧</p>
            <NuxtLink class="sp-empty__btn" to="/store">返回店铺列表</NuxtLink>
          </div>
          <NuxtPage v-else />
        </div>
      </template>
    </main>

    <AppFooter />
  </div>
</template>

<script setup lang="ts">
// 店铺页外壳：不再套全站 layout，由这里决定用全站头还是店铺品牌头。
// 子页用 definePageMeta({ storeSite: true }) 声明自己是迷你站页面。
definePageMeta({ layout: false, middleware: 'staff' })

const route = useRoute()
const { info } = await useStoreDetail()

// isStoreSite：当前子页是否属于店铺迷你站（商家店铺/期刊/资讯/相册）。
// about 页现在统一由外壳的 StoreSiteHeader 承载头部，不再区分官网化开关，避免 site_open=1 时整页无头。
const isStoreSite = computed(() => route.meta.storeSite === true || route.path.endsWith('/about'))

useHead({ title: `${info.value?.name || '店铺'} - 电子元器件之家` })
</script>

<style scoped>
/* 面包屑与空态样式沿用原来的，整段粘贴即可 */
.sp-page { padding-bottom: 40px; background: var(--c-bg); }
.sp-bar { background: var(--c-card); border-bottom: 1px solid var(--c-line); }
.sp-bar__in { display: flex; align-items: center; gap: 8px; height: 40px; color: var(--c-label); font-size: 13px; }
.sp-bar__in a { color: var(--c-label); text-decoration: none; }
.sp-bar__in a:hover { color: var(--c-accent); }
.sp-bar__sep { color: var(--c-line); }
.sp-bar__cur { overflow: hidden; max-width: 460px; color: var(--c-muted); white-space: nowrap; text-overflow: ellipsis; }
.sp-wrap { padding-top: 16px; }
.sp-empty { padding: 90px 20px 100px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); text-align: center; }
.sp-empty__ico { display: inline-flex; width: 56px; height: 56px; margin-bottom: 14px; color: var(--c-label); opacity: 0.45; }
.sp-empty__ico svg { width: 100%; height: 100%; }
.sp-empty__t { margin: 0 0 6px; color: var(--c-ink-2); font-size: 16.5px; font-weight: 700; }
.sp-empty__d { margin: 0 0 20px; color: var(--c-label); font-size: 13.5px; }
.sp-empty__btn { display: inline-flex; align-items: center; height: 38px; padding: 0 24px; border-radius: var(--r-pill); background: var(--c-accent); color: #fff; font-size: 14px; font-weight: 600; text-decoration: none; }
.sp-empty__btn:hover { background: var(--c-accent-dark); }
</style>
