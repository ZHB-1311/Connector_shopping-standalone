<template>
  <!-- 荣誉资质：紧凑 6 列资质墙，无图展示占位卡，不整块消失 -->
  <StoreModuleCard id="honor" title="荣誉资质" subtitle="认证证书 / 授权书 / 专利">
    <template #extra>
      <span v-if="images.length" class="sm-honor__hint">共 {{ images.length }} 项</span>
    </template>

    <StoreHonorWall v-if="images.length" :images="images" :name="name" :max="12" />

    <div v-else class="sm-honor__ph">
      <div v-for="n in 6" :key="n" class="sm-honor__ph-item">
        <span class="sm-honor__ph-medal">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="9" r="5" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="m9 13.2-1.6 6.3 4.6-2.4 4.6 2.4-1.6-6.3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="m10.2 9.2 1.3 1.3 2.4-2.6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </span>
        <span class="sm-honor__ph-line" />
      </div>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleHonor：品牌素材里的「荣誉资质」展示组件，复用资质墙；无图时显示占位卡
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'
import StoreHonorWall from '~/components/store-tpl/StoreHonorWall.vue'

// props：images 为资质图地址数组，name 仅用于图片 alt 文案
const props = defineProps<{
  // images：资质图地址数组（对应商户端 form.honor）
  images?: string[]
  // name：店铺名，可选
  name?: string
}>()

// images：归一成字符串数组并过滤空值，兼容后端偶发返回单个字符串
const images = computed<string[]>(() => {
  // 数组直接用
  if (Array.isArray(props.images)) return props.images.filter(Boolean)
  // 单个字符串包成数组
  if (typeof props.images === 'string' && props.images) return [props.images]
  // 其它情况当没有配置
  return []
})
</script>

<style scoped>
.sm-honor__hint { color: #8b98a9; font-size: 12px; }
.sm-honor__ph { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
.sm-honor__ph-item { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 7px; height: 112px; padding: 10px; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; }
.sm-honor__ph-medal { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #fdf6e8; color: #c9973a; }
.sm-honor__ph-medal svg { width: 20px; height: 20px; }
.sm-honor__ph-line { display: block; width: 64%; height: 6px; border-radius: 3px; background: #e7edf4; }
@media (max-width: 900px) {
  .sm-honor__ph { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
  .sm-honor__ph-item { height: 92px; }
}
</style>
