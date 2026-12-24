<template>
  <!-- 店铺资讯：紧凑两列列表，无资讯展示占位条目 -->
  <StoreModuleCard title="店铺资讯" subtitle="新品发布与店铺动态">
    <template #extra>
      <NuxtLink class="sm-news__more" :to="`/store/${id}/news`">
        更多资讯
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </NuxtLink>
    </template>

    <ul v-if="news.length" class="sm-news">
      <li v-for="n in news" :key="n.id" class="sm-news__item">
        <NuxtLink :to="`/store/${id}/news?news-id=${n.id}`" :title="n.title">{{ n.title }}</NuxtLink>
        <span class="sm-news__date num">{{ String(n.create_time || '').slice(0, 10) }}</span>
      </li>
    </ul>

    <div v-else class="sm-news__ph">
      <div v-for="n in 4" :key="n" class="sm-news__ph-item">
        <span class="sm-news__ph-dot" />
        <span class="sm-news__ph-line" :class="{ 'is-short': n === 4 }" />
        <span class="sm-news__ph-date" />
      </div>
      <p class="sm-news__ph-txt">商家暂未发布店铺资讯</p>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleNews：店铺「店铺资讯」展示组件；无数据时展示占位列表
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：id 用来拼资讯链接，news 为资讯数组
const props = defineProps<{
  // id：店铺 id
  id: number
  // news：资讯数组，含 id/title/create_time
  news?: any[]
}>()

// news：归一成数组，避免 undefined 时 v-for 报错
const news = computed<any[]>(() => (Array.isArray(props.news) ? props.news : []))
</script>

<style scoped>
.sm-news__more { display: inline-flex; align-items: center; gap: 3px; color: #0094e7; font-size: 12.5px; font-weight: 600; text-decoration: none; }
.sm-news__more svg { width: 14px; height: 14px; }
.sm-news__more:hover { color: #007fc7; }
.sm-news { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 24px; margin: 0; padding: 0; list-style: none; }
.sm-news__item { position: relative; display: flex; align-items: center; gap: 10px; padding: 9px 2px 9px 14px; border-bottom: 1px dashed #e4eaf1; }
.sm-news__item::before { position: absolute; top: 50%; left: 0; width: 5px; height: 5px; border-radius: 50%; background: #0094e7; content: ''; transform: translateY(-50%); }
.sm-news__item a { flex: 1 1 auto; min-width: 0; overflow: hidden; color: #3d5063; font-size: 13.5px; white-space: nowrap; text-overflow: ellipsis; text-decoration: none; }
.sm-news__item a:hover { color: #0094e7; }
.sm-news__date { flex: 0 0 auto; color: #8b98a9; font-size: 12px; }
.sm-news__ph { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 24px; }
.sm-news__ph-item { display: flex; align-items: center; gap: 10px; padding: 11px 2px; border-bottom: 1px dashed #e4eaf1; }
.sm-news__ph-dot { flex: 0 0 auto; width: 5px; height: 5px; border-radius: 50%; background: #d6e0ea; }
.sm-news__ph-line { flex: 1 1 auto; height: 7px; border-radius: 4px; background: #e9eff6; }
.sm-news__ph-line.is-short { flex: 0 0 42%; }
.sm-news__ph-date { flex: 0 0 auto; width: 72px; height: 16px; border-radius: 3px; background: #eef3f8; }
.sm-news__ph-txt { grid-column: 1 / -1; margin: 8px 0 0; color: #8b98a9; font-size: 12px; text-align: center; }
@media (max-width: 900px) {
  .sm-news, .sm-news__ph { grid-template-columns: 1fr; }
}
</style>
