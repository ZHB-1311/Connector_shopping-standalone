<template>
  <!-- 公司实景：紧凑 4 列实景墙，无图展示 4 格占位框，保持版面完整 -->
  <StoreModuleCard id="gallery" title="公司实景" subtitle="工厂 / 产线 / 仓储环境">
    <template #extra>
      <span v-if="images.length" class="sm-gallery__hint">共 {{ images.length }} 张</span>
    </template>

    <ul v-if="images.length" class="sm-gallery">
      <li v-for="(img, i) in images" :key="img + i" class="sm-gallery__item">
        <button class="sm-gallery__btn" type="button" :aria-label="`查看第 ${i + 1} 张实景`" @click="preview = img">
          <img :src="img" :alt="`${name || '店铺'} 实景 ${i + 1}`" loading="lazy">
        </button>
      </li>
    </ul>

    <div v-else class="sm-gallery__ph">
      <div v-for="n in 4" :key="n" class="sm-gallery__ph-item">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><circle cx="9" cy="10.5" r="1.6" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="m4.5 17 4.6-4.2 3.4 3 3-2.6 4 3.8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
        <span>实景照片待商家上传</span>
      </div>
    </div>

    <Teleport v-if="preview" to="body">
      <div class="sm-gallery__lb" @click="preview = ''">
        <img :src="preview" alt="实景大图">
      </div>
    </Teleport>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleGallery：品牌素材里的「公司实景」图片墙，点击放大查看；无图时展示占位框
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：images 为实景图地址数组，name 仅用于图片 alt 文案
const props = defineProps<{
  // images：实景图地址数组（对应商户端 form.shop_pic）
  images?: string[]
  // name：店铺名，可选
  name?: string
}>()

// preview：当前放大的图片地址，空串表示关闭
const preview = ref('')

// images：归一成字符串数组并过滤空值
const images = computed<string[]>(() => {
  // 入参不是数组就当没有配置
  const raw = props.images
  // 过滤空串返回新数组
  return Array.isArray(raw) ? raw.filter(Boolean) : []
})
</script>

<style scoped>
.sm-gallery { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 0; padding: 0; list-style: none; }
.sm-gallery__btn { display: flex; align-items: center; justify-content: center; width: 100%; aspect-ratio: 4 / 3; padding: 0; overflow: hidden; border: 1px solid #e4eaf1; border-radius: 4px; background: #f7f9fc; cursor: zoom-in; transition: var(--ease); }
.sm-gallery__btn:hover { border-color: #0094e7; }
.sm-gallery__btn img { display: block; width: 100%; height: 100%; object-fit: cover; transition: transform .3s ease; }
.sm-gallery__btn:hover img { transform: scale(1.03); }
.sm-gallery__hint { color: #8b98a9; font-size: 12px; }
.sm-gallery__ph { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.sm-gallery__ph-item { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; aspect-ratio: 16 / 9; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; color: #a8b8c9; }
.sm-gallery__ph-item svg { width: 26px; height: 26px; }
.sm-gallery__ph-item span { color: #8b98a9; font-size: 11.5px; }
.sm-gallery__lb { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 40px; background: rgba(4, 14, 24, .86); cursor: zoom-out; }
.sm-gallery__lb img { max-width: 92vw; max-height: 90vh; border-radius: 3px; background: #fff; object-fit: contain; }
@media (max-width: 900px) {
  .sm-gallery, .sm-gallery__ph { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
}
</style>
