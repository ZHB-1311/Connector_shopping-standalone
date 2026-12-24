<template>
  <!-- 热销产品：紧凑 4 列商品网格（对齐企业站产品中心），无商品时显示占位卡 -->
  <StoreModuleCard id="goods" title="热销产品" subtitle="店铺在售与热销型号">
    <template #extra>
      <NuxtLink class="sm-goods__more" :to="`/store/${id}/product`">
        全部产品
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </NuxtLink>
    </template>

    <div v-if="goods.length" class="sm-goods__grid">
      <ProductTile v-for="g in goods" :key="g.id" :goods="g" />
    </div>

    <div v-else class="sm-goods__ph">
      <div class="sm-goods__ph-grid">
        <div v-for="n in 4" :key="n" class="sm-goods__ph-card">
          <span class="sm-goods__ph-pic">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7.5 12 3.5l7.5 4v9L12 20.5l-7.5-4z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M4.5 7.5 12 11.5l7.5-4M12 11.5v9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <span class="sm-goods__ph-line" />
          <span class="sm-goods__ph-line is-short" />
        </div>
      </div>
      <p class="sm-goods__ph-txt">商家暂未上架商品，您可以联系商家咨询具体型号与报价。</p>
      <NuxtLink class="sm-goods__ph-btn" :to="`/store/${id}/product`">进入产品中心</NuxtLink>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleGoods：店铺首页「热销产品」展示组件，数据由父页从 about 接口取好后传入
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'
import ProductTile from '~/components/ProductTile.vue'

// props：id 用来拼「全部产品」链接，goods 为商品数组
const props = defineProps<{
  // id：店铺 id
  id: number
  // goods：商品数组
  goods?: any[]
}>()

// goods：归一成数组，避免 undefined 时 v-for 报错
const goods = computed<any[]>(() => (Array.isArray(props.goods) ? props.goods : []))
</script>

<style scoped>
.sm-goods__more { display: inline-flex; align-items: center; gap: 3px; color: #0094e7; font-size: 12.5px; font-weight: 600; text-decoration: none; }
.sm-goods__more svg { width: 14px; height: 14px; }
.sm-goods__more:hover { color: #007fc7; }
.sm-goods__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }

/* 无商品占位：四张示意卡 + 说明与按钮 */
.sm-goods__ph { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 2px 0 4px; }
.sm-goods__ph-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; width: 100%; }
.sm-goods__ph-card { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 14px 12px; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; }
.sm-goods__ph-pic { display: inline-flex; align-items: center; justify-content: center; width: 100%; height: 110px; border-radius: 3px; background: linear-gradient(135deg, #eef4fb, #e7f0fa); color: #9fb4ca; }
.sm-goods__ph-pic svg { width: 32px; height: 32px; }
.sm-goods__ph-line { display: block; width: 76%; height: 6px; border-radius: 3px; background: #e7edf4; }
.sm-goods__ph-line.is-short { width: 46%; }
.sm-goods__ph-txt { margin: 0; color: #8b98a9; font-size: 12.5px; text-align: center; }
.sm-goods__ph-btn { display: inline-flex; align-items: center; height: 32px; padding: 0 16px; border-radius: 4px; background: #0094e7; color: #fff; font-size: 12.5px; font-weight: 600; text-decoration: none; }
.sm-goods__ph-btn:hover { background: #007fc7; }
@media (max-width: 900px) {
  .sm-goods__grid, .sm-goods__ph-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
}
</style>
