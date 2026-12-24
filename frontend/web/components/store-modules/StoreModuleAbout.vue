<template>
  <!-- 公司介绍：紧凑正文区块；没有内容时展示占位说明，不整块消失 -->
  <StoreModuleCard id="company" title="公司介绍" subtitle="了解商家的主营业务与企业实力">
    <template #extra>
      <span v-if="tagline" class="sm-about__badge">{{ tagline }}</span>
    </template>

    <template v-if="desc">
      <div class="sm-about__desc" v-html="desc" />
    </template>

    <div v-else class="sm-about__ph">
      <span class="sm-about__ph-ico">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V6.8L12 3l8 3.8V20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M9 20v-5h6v5M8.5 9h1M14.5 9h1M8.5 12h1M14.5 12h1" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
      </span>
      <div class="sm-about__ph-txt">
        <h3>{{ tagline || '商家暂未完善公司介绍' }}</h3>
        <p>您可以通过页面下方联系方式直接咨询商家，或进入产品中心查看在售型号。</p>
      </div>
      <NuxtLink class="sm-about__ph-btn" :to="`/store/${id}/product`">查看产品中心</NuxtLink>
    </div>
  </StoreModuleCard>
</template>

<script setup lang="ts">
// StoreModuleAbout：公司与文案模块，展示商户在店铺装修里填的一句话卖点与公司简介
import StoreModuleCard from '~/components/store-modules/StoreModuleCard.vue'

// props：ys 为公司优势一句话，desc 为公司简介原文（可含 HTML），id 用于空态按钮跳转
const props = defineProps<{
  // ys：一句话卖点（对应商户端 form.ys）
  ys?: string
  // desc：公司简介原文（对应商户端 form.desc）
  desc?: string
  // id：店铺 id
  id?: number
}>()

// tagline：卖点去掉首尾空白，空串时不渲染
const tagline = computed(() => String(props.ys || '').trim())
// desc：简介去掉首尾空白，空串时走占位区
const desc = computed(() => String(props.desc || '').trim())
</script>

<style scoped>
.sm-about__badge { display: inline-block; max-width: 360px; overflow: hidden; padding: 2px 10px; border-radius: 3px; background: #eaf6fe; color: #0094e7; font-size: 12px; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
.sm-about__desc { color: #5a6b80; font-size: 14px; line-height: 1.9; word-break: break-word; columns: 2; column-gap: 32px; }
.sm-about__desc :deep(img) { max-width: 100%; height: auto; margin: 4px 0; border-radius: 3px; }
.sm-about__desc :deep(p) { margin: 0 0 8px; break-inside: avoid; }
.sm-about__desc :deep(p:last-child) { margin-bottom: 0; }
.sm-about__ph { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 14px 16px; border: 1px dashed #dbe4ee; border-radius: 4px; background: #fafcfe; }
.sm-about__ph-ico { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 6px; background: #eaf6fe; color: #0094e7; }
.sm-about__ph-ico svg { width: 22px; height: 22px; }
.sm-about__ph-txt { flex: 1 1 200px; min-width: 0; }
.sm-about__ph-txt h3 { margin: 0 0 3px; color: #16324d; font-size: 14px; font-weight: 700; }
.sm-about__ph-txt p { margin: 0; color: #7a8a9c; font-size: 12.5px; line-height: 1.65; }
.sm-about__ph-btn { display: inline-flex; align-items: center; height: 32px; padding: 0 14px; border-radius: 4px; background: #0094e7; color: #fff; font-size: 12.5px; font-weight: 600; text-decoration: none; }
.sm-about__ph-btn:hover { background: #007fc7; }
@media (max-width: 900px) {
  .sm-about__desc { columns: 1; font-size: 13.5px; line-height: 1.8; }
}
</style>
