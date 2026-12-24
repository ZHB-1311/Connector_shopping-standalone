<template>
  <!-- 应用/方案横排卡：一列一张竖图卡，左上角编号，底部压标题与计数
       类目没有配图时用深蓝渐变兜底，编号仍然清晰可读 -->
  <ul class="suc">
    <li v-for="it in items" :key="it.no">
      <NuxtLink class="suc__card" :to="it.to">
        <span v-if="it.img" class="suc__bg" :style="{ backgroundImage: `url('${it.img}')` }" />
        <span class="suc__mask" />
        <span class="suc__no num">{{ it.no }}</span>
        <span class="suc__txt">
          <b class="suc__ttl">{{ it.title }}</b>
          <i v-if="it.desc" class="suc__desc">{{ it.desc }}</i>
        </span>
      </NuxtLink>
    </li>
  </ul>
</template>

<script setup lang="ts">
// StoreUseCaseRail：官网模板的「应用解决方案」横排卡组件。
// 一般喂店铺的一级类目（编号 + 类目名 + 在售数量），点击进产品中心并带上 cid 过滤
interface UseCaseItem {
  // no：展示编号，已补零，如 '01'
  no: string
  // title：卡片主标题
  title: string
  // desc：副信息，通常是「N 个型号」
  desc?: string
  // img：底图，空则渐变兜底
  img?: string
  // to：点击跳转地址
  to: string
}

defineProps<{
  // items：方案卡数组，建议 5~8 条，超过 8 条横排会过窄
  items: UseCaseItem[]
}>()
</script>

<style scoped>
.suc { display: grid; grid-auto-columns: minmax(0, 1fr); grid-auto-flow: column; gap: 12px; margin: 0; padding: 0; list-style: none; }

.suc__card { position: relative; display: block; overflow: hidden; height: 300px; border-radius: var(--r-md); background: linear-gradient(160deg, #12324f 0%, #0b1f33 55%, #0a2f52 100%); text-decoration: none; transition: var(--ease); }
.suc__card:hover { transform: translateY(-4px); box-shadow: var(--sh-soft-hover); }
.suc__bg { position: absolute; inset: 0; background-position: center; background-size: cover; transition: transform .5s ease; }
.suc__card:hover .suc__bg { transform: scale(1.06); }
.suc__mask { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(6, 20, 34, .18) 0%, rgba(6, 20, 34, .58) 58%, rgba(6, 20, 34, .9) 100%); }

.suc__no { position: absolute; top: 14px; left: 16px; color: rgba(255, 255, 255, .92); font-size: var(--fs-md); font-weight: 700; letter-spacing: 1px; }
.suc__txt { position: absolute; right: 14px; bottom: 16px; left: 16px; display: flex; flex-direction: column; gap: 5px; }
.suc__ttl { color: #fff; font-size: var(--fs-sm); font-weight: 700; line-height: 1.45; }
.suc__desc { color: var(--c-dark-ink); font-size: 12.5px; font-style: normal; }

@media (max-width: 1200px) {
  .suc { grid-auto-flow: row; grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .suc__card { height: 240px; }
}
@media (max-width: 900px) {
  .suc { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
  .suc__card { height: 180px; }
}
</style>
