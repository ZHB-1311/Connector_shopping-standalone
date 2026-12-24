<template>
  <!-- 产品分类：紧凑多列分类导航，无分类时显示占位说明与全部产品入口 -->
  <StoreModuleCard title="产品分类" subtitle="按类目快速找型号">
    <ul v-if="clist.length" class="sm-cate">
      <li v-for="c in clist" :key="c.cate_id" class="sm-cate__item">
        <NuxtLink class="sm-cate__link" :to="`/store/${id}/product?cate_id=${c.cate_id}`">
          <span class="sm-cate__name" :title="c.name">{{ c.name }}</span>
          <span class="sm-cate__num num">{{ c.num }}</span>
        </NuxtLink>
        <div v-if="c.children && c.children.length" class="sm-cate__sub">
          <NuxtLink v-for="s in c.children" :key="s.cate_id" :to="`/store/${id}/product?cate_id=${s.cate_id}`">
            {{ s.name }}<em class="num">{{ s.num }}</em>
          </NuxtLink>
        </div>
      </li>
    </ul>

    <div v-else class="sm-cate__ph">
      <span class="sm-cate__ph-ico">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5h6l2 2h8v9.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M9 14h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
      </span>
      <p>商家暂未设置分类，可直接查看全部产品。</p>
      <NuxtLink class="sm-cate__ph-btn" :to="`/store/${id}/product`">查看全部产品</NuxtLink>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleCate：店铺「产品分类」展示组件，支持二级分类；紧凑多列排布，无数据时显示占位说明
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：id 用来拼分类链接，clist 为分类树
const props = defineProps<{
  // id：店铺 id
  id: number
  // clist：分类数组，可含 children 子级
  clist?: any[]
}>()

// clist：归一成数组，避免 undefined 时 v-for 报错
const clist = computed<any[]>(() => (Array.isArray(props.clist) ? props.clist : []))
</script>

<style scoped>
.sm-cate { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; padding: 0; list-style: none; }
.sm-cate__item { min-width: 0; padding: 8px 10px; border: 1px solid #eaf0f6; border-radius: 4px; background: #fafcfe; }
.sm-cate__link { display: flex; align-items: center; justify-content: space-between; gap: 6px; color: #16324d; font-size: 13.5px; font-weight: 600; text-decoration: none; }
.sm-cate__link:hover { color: #0094e7; }
.sm-cate__name { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.sm-cate__num { flex: 0 0 auto; color: #8b98a9; font-size: 11.5px; font-weight: 400; }
.sm-cate__sub { display: flex; flex-wrap: wrap; gap: 4px 8px; margin-top: 5px; padding-top: 5px; border-top: 1px dashed #e4eaf1; }
.sm-cate__sub a { color: #6b7a8d; font-size: 12px; text-decoration: none; }
.sm-cate__sub a:hover { color: #0094e7; }
.sm-cate__sub em { margin-left: 2px; color: #a8b4c2; font-style: normal; font-size: 10.5px; }
.sm-cate__ph { display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; }
.sm-cate__ph-ico { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 6px; background: #eaf6fe; color: #0094e7; }
.sm-cate__ph-ico svg { width: 18px; height: 18px; }
.sm-cate__ph p { flex: 1; margin: 0; color: #8b98a9; font-size: 12.5px; }
.sm-cate__ph-btn { display: inline-flex; align-items: center; height: 32px; padding: 0 14px; border-radius: 4px; background: #0094e7; color: #fff; font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap; }
.sm-cate__ph-btn:hover { background: #007fc7; }
@media (max-width: 900px) {
  .sm-cate { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
