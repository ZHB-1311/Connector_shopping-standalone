<template>
  <!-- 资质墙：等宽小卡，图片按 contain 完整显示
       点卡片打开大图预览（单张遮罩层，不引第三方灯箱） -->
  <ul class="shw">
    <li v-for="(h, i) in images.slice(0, max)" :key="h + i">
      <button class="shw__btn" type="button" :aria-label="`查看第 ${i + 1} 张资质`" @click="preview = h">
        <img :src="h" :alt="`${name || '店铺'} 资质 ${i + 1}`" loading="lazy">
      </button>
    </li>
  </ul>

  <Teleport v-if="preview" to="body">
    <div class="shw-lb" @click="preview = ''">
      <img :src="preview" alt="资质大图">
    </div>
  </Teleport>
</template>

<script setup lang="ts">
// StoreHonorWall：官网模板的「资质荣誉」图片墙组件。
// 传图片数组即可，点击放大查看；超过 max 张自动截断，避免首页过长
withDefaults(
  defineProps<{
    // images：资质图片地址
    images: string[]
    // name：店铺名，仅用于 alt 文本辅助阅读
    name?: string
    // max：最多展示几张
    max?: number
  }>(),
  // 默认最多 6 张，一屏内可完整看到
  { max: 6 }
)

// preview：当前放大的图片地址，空串表示关闭
const preview = ref('')
</script>

<style scoped>
.shw { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin: 0; padding: 0; list-style: none; }

.shw__btn { display: flex; align-items: center; justify-content: center; width: 100%; height: 112px; padding: 8px; border: 1px solid var(--c-line); border-radius: 4px; background: var(--c-card); cursor: zoom-in; transition: var(--ease); }
.shw__btn:hover { border-color: var(--c-accent); box-shadow: var(--sh-soft-hover); }
.shw__btn img { max-width: 100%; max-height: 100%; object-fit: contain; }

/* 大图预览层：固定在视口上层，点任意处关闭 */
.shw-lb { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 40px; background: rgba(4, 14, 24, .86); cursor: zoom-out; }
.shw-lb img { max-width: 92vw; max-height: 90vh; border-radius: var(--r-sm); background: #fff; object-fit: contain; }

@media (max-width: 900px) {
  .shw { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
  .shw__btn { height: 90px; }
}
</style>
