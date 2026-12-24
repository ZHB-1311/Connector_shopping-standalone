<template>
  <!-- 合作品牌：配了 logo 用墙，没配用商品品牌文字条，都没有展示紧凑占位品牌格 -->
  <StoreModuleCard id="partner" title="合作品牌" subtitle="代理与长期合作品牌">
    <template v-if="partners.length || brands.length" #extra>
      <span class="sm-partner__hint">
        {{ partners.length ? `已配置 ${partners.length} 个合作品牌` : `在售商品覆盖 ${brands.length} 个品牌` }}
      </span>
    </template>

    <StorePartnerWall v-if="partners.length" :items="partners" />
    <StoreBrandStrip v-else-if="brands.length" :items="brands" />

    <div v-else class="sm-partner__ph">
      <div v-for="n in 6" :key="n" class="sm-partner__ph-item">
        <span class="sm-partner__ph-logo">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="7" width="16" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M8 12h8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
        </span>
        <span class="sm-partner__ph-line" />
      </div>
      <p class="sm-partner__ph-txt">合作品牌信息陆续完善中，欢迎联系商家了解代理型号。</p>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModulePartner：品牌素材里的「合作品牌」展示组件；无数据时展示占位格
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'
import StorePartnerWall from '~/components/store-tpl/StorePartnerWall.vue'
import StoreBrandStrip from '~/components/store-tpl/StoreBrandStrip.vue'

// props：partners 为商户配置的品牌 logo 列表，brands 为在售商品聚合出的品牌名
const props = defineProps<{
  // partners：site_diy.partners，每项 { name, logo }
  partners?: { name?: string; logo?: string }[]
  // brands：从在售商品聚合出的去重品牌名
  brands?: string[]
}>()

// partners：过滤空项，保证每一项都有内容
const partners = computed<{ name?: string; logo?: string }[]>(() => {
  // 非数组当没有配置
  const raw = props.partners
  // 只保留名称或 logo 至少有一个的条目
  return Array.isArray(raw) ? raw.filter((p) => p && (p.name || p.logo)) : []
})

// brands：归一成字符串数组并去重
const brands = computed<string[]>(() => {
  // 入参不是数组就当没有
  const raw = props.brands
  // 过滤空值后去重
  return Array.isArray(raw) ? [...new Set(raw.filter(Boolean))] : []
})
</script>

<style scoped>
.sm-partner__hint { color: #8b98a9; font-size: 12px; }
.sm-partner__ph { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.sm-partner__ph-item { display: flex; align-items: center; justify-content: center; gap: 6px; width: 170px; height: 58px; padding: 8px 10px; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; }
.sm-partner__ph-logo { display: inline-flex; color: #b6c4d3; }
.sm-partner__ph-logo svg { width: 20px; height: 20px; }
.sm-partner__ph-line { width: 56px; height: 6px; border-radius: 3px; background: #e7edf4; }
.sm-partner__ph-txt { flex: 1 1 100%; margin: 2px 0 0; color: #8b98a9; font-size: 12px; }
@media (max-width: 900px) {
  .sm-partner__ph-item { width: calc(50% - 5px); }
}
</style>
