<template>
  <div class="pr-page">
    <div class="pr-bar">
      <div class="container pr-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="pr-bar__sep">&gt;</span>
        <span class="pr-bar__cur">宣传栏</span>
      </div>
    </div>

    <div class="container pr-wrap">
      <!-- 商城公告：时效信息放在最上方 -->
      <AnnouncementBoard class="pr-notice" :items="annList" :total="annTotal" />

      <section class="pr-sec">
        <header class="pr-sec__hd">
          <h1 class="pr-sec__ttl">新款商品</h1>
          <span v-if="total" class="pr-sec__count">共 {{ total }} 款</span>
        </header>

        <NewGoodsRail v-if="list.length" :items="list" />
        <p v-else class="pr-empty">暂无新款商品</p>
      </section>

      <section class="pr-sec">
        <header class="pr-sec__hd">
          <h2 class="pr-sec__ttl">热卖商品</h2>
          <span v-if="hotTotal" class="pr-sec__count">共 {{ hotTotal }} 款</span>
        </header>

        <HotGoodsGrid v-if="hotList.length" :items="hotList" />
        <p v-else class="pr-empty">暂无热卖商品</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
useHead({
  title: '宣传栏 - 电子元器件之家',
  meta: [{ name: 'description', content: '宣传栏 · 商城公告、新款商品与热卖商品，原厂直供，现货速发。' }]
})

const { data } = await useAsyncData('promo-center', async () => {
  const [goods, ann, hot] = await Promise.all([
    apiGet<any>('/api/webPromo/index', { limit: 60 }).catch(() => null),
    apiGet<any>('/api/webAnnouncement/index', { page: 1, pageSize: 6 }).catch(() => null),
    apiGet<any>('/api/webPromo/hotGoods', { limit: 24 }).catch(() => null)
  ])
  return { goods, ann, hot }
})

const list = computed<any[]>(() => data.value?.goods?.list || [])
const total = computed(() => Number(data.value?.goods?.total || 0))
const annList = computed<any[]>(() => data.value?.ann?.list || [])
const annTotal = computed(() => Number(data.value?.ann?.total || 0))
const hotList = computed<any[]>(() => data.value?.hot?.list || [])
const hotTotal = computed(() => Number(data.value?.hot?.total || 0))
</script>

<style scoped>
.pr-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.pr-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.pr-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.pr-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.pr-bar__in a:hover {
  color: var(--c-accent);
}
.pr-bar__sep {
  color: var(--c-line);
}
.pr-bar__cur {
  color: var(--c-muted);
}

.pr-wrap {
  margin-top: 20px;
}
.pr-notice {
  margin-bottom: 16px;
}

/* ---------- 模块 ---------- */
.pr-sec {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.pr-sec + .pr-sec {
  margin-top: 16px;
}
.pr-sec__hd {
  display: flex;
  align-items: baseline;
  gap: 12px;
  margin-bottom: 18px;
}
.pr-sec__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 20.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.pr-sec__ttl::before {
  content: '';
  display: inline-block;
  width: 3px;
  height: 16px;
  margin-right: 9px;
  border-radius: 2px;
  background: var(--c-accent);
  vertical-align: -2px;
}
.pr-sec__count {
  color: var(--c-label);
  font-size: 13px;
}
.pr-empty {
  padding: 56px 0;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}

@media (max-width: 760px) {
  .pr-sec {
    padding: 18px;
  }
}
</style>
