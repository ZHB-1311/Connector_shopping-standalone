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
      <!-- 新款商品模块（已注释停用，改由下方宣传栏卡片展示）
      <section class="pr-sec">
        <header class="pr-sec__hd">
          <h1 class="pr-sec__ttl">新款商品</h1>
          <span v-if="total" class="pr-sec__count">共 {{ total }} 款</span>
        </header>

        <NewGoodsRail v-if="list.length" :items="list" />
        <p v-else class="pr-empty">暂无新款商品</p>
      </section>
      -->

      <!-- 热卖商品模块（已注释停用，改由下方宣传栏卡片展示）
      <section class="pr-sec">
        <header class="pr-sec__hd">
          <h2 class="pr-sec__ttl">热卖商品</h2>
          <span v-if="hotTotal" class="pr-sec__count">共 {{ hotTotal }} 款</span>
        </header>

        <HotGoodsGrid v-if="hotList.length" :items="hotList" />
        <p v-else class="pr-empty">暂无热卖商品</p>
      </section>
      -->

      <!-- 宣传栏卡片：后台「宣传栏管理」维护，一排 3 个大卡片 -->
      <section class="pr-sec">
        <!-- 列表区 -->
        <div v-if="promoList.length" class="pr-promo-grid">
          <!-- 每条宣传数据渲染一张 PromoCard（ProductTile 同版式，尺寸约 3 倍） -->
          <PromoCard v-for="p in promoList" :key="p.id" :promo="p" />
        </div>
        <!-- 没有数据时的空态 -->
        <p v-else class="pr-empty">暂无宣传内容</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
useHead({
  title: '宣传栏 - 电子元器件之家',
  meta: [{ name: 'description', content: '宣传栏 · 原厂直供，现货速发。' }]
})

// 页面首屏数据：请求后台维护的宣传栏卡片列表
const { data } = await useAsyncData('promo-center', async () => {
  // 宣传栏卡片接口：取前 60 条，失败时给 null 由模板显示空态
  const promo = await apiGet<any>('/api/webPromo/promo', { limit: 60 }).catch(() => null)
  // 包成对象返回，模板/computed 通过 data.value.promo 取值
  return { promo }
})

// 宣传栏卡片列表，接口没返回时给空数组
const promoList = computed<any[]>(() => data.value?.promo?.list || [])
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

/* 宣传栏卡片网格：一排 3 个，窄屏降为 2 列 / 1 列 */
.pr-promo-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

@media (max-width: 1100px) {
  .pr-promo-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .pr-sec {
    padding: 18px;
  }
  .pr-promo-grid {
    grid-template-columns: 1fr;
  }
}
</style>
