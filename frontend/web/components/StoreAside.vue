<template>
  <!-- 旧版店铺页左栏：按商户装修模块拼装，各模块内部自行取 info 字段渲染 -->
  <aside class="sa">
    <StoreModuleProfile :info="info" />
    <StoreModuleCate :id="id" :clist="clist" />
    <StoreModuleAdvantage :info="info" />
  </aside>
</template>

<script setup lang="ts">
// StoreAside：旧版店铺页左栏容器，只负责把三个展示模块按顺序拼装，不再内嵌具体卡片
import StoreModuleProfile from '~/components/store-modules/StoreModuleProfile.vue'
import StoreModuleCate from '~/components/store-modules/StoreModuleCate.vue'
import StoreModuleAdvantage from '~/components/store-modules/StoreModuleAdvantage.vue'

defineProps<{
  // id：店铺 id，传给产品分类模块拼链接
  id: number
  // info：店铺详情，传给诚信档案与优势模块
  info?: any
  // clist：店铺自定义分类树
  clist?: any[]
}>()
</script>

<style scoped>
.sa {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}
@media (max-width: 1000px) {
  .sa { gap: 14px; }
}
</style>
