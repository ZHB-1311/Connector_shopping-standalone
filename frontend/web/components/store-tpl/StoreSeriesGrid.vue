<template>
  <!-- 产品系列陈列：等宽卡片墙，卡片 = 浅蓝底产品图 + 型号 + 名称 + 价格
       数据由父级整理好传入，组件只管展示，换布局时只改这里 -->
  <div class="ssg" :class="`ssg--${cols}`">
    <NuxtLink v-for="it in items" :key="it.id" class="ssg__card" :to="`/goods/${it.id}`">
      <span class="ssg__pic">
        <img v-if="it.img" :src="it.img" :alt="it.name || it.sku" loading="lazy">
        <span v-else class="ssg__ph">{{ (it.name || it.sku || '?').slice(0, 1) }}</span>
        <em v-if="it.stock !== undefined && it.stock <= 0" class="ssg__out">缺货</em>
      </span>
      <span class="ssg__body">
        <span class="ssg__name" :title="it.name">{{ it.name || it.sku }}</span>
        <span class="ssg__meta">
          <span class="ssg__sku num">{{ it.sku }}</span>
          <span v-if="it.cate" class="ssg__cate" :title="it.cate">{{ it.cate }}</span>
        </span>
        <span class="ssg__foot">
          <span class="ssg__price">￥<b class="num">{{ it.price }}</b><i v-if="it.unit">/{{ it.unit }}</i></span>
          <span class="ssg__go">详情</span>
        </span>
      </span>
    </NuxtLink>

    <p v-if="!items.length" class="ssg__empty">{{ emptyText }}</p>
  </div>
</template>

<script setup lang="ts">
// StoreSeriesGrid：官网模板的「产品系列」卡片墙。
// 传入已裁剪好的商品数组即可，列数用 cols 控制（4 列最接近参考图，3 列用于侧栏较宽的场景）
interface SeriesItem {
  // id：商品 id，卡片点击跳 /goods/{id}
  id: number
  // sku：料号，等宽字体显示
  sku?: string
  // name：商品名
  name?: string
  // cate：所属类目摘要，一行截断
  cate?: string
  // img：主图，空则显示首字占位
  img?: string
  // price：已格式化好的价格字符串（保留两位小数）
  price?: string
  // unit：计价单位，如 PCS
  unit?: string
  // stock：库存，<=0 时打「缺货」标
  stock?: number
}

withDefaults(
  defineProps<{
    // items：商品卡片数据
    items: SeriesItem[]
    // cols：桌面端列数
    cols?: 3 | 4
    // emptyText：无商品时的提示文案
    emptyText?: string
  }>(),
  // 4 列是参考图的排法；无数据给通用提示
  { cols: 4, emptyText: '该店铺暂无可展示的产品' }
)
</script>

<style scoped>
.ssg { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.ssg--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }

.ssg__card { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); text-decoration: none; transition: var(--ease); }
.ssg__card:hover { border-color: var(--c-accent); box-shadow: var(--sh-soft-hover); transform: translateY(-3px); }

/* 图片区：浅蓝底对齐参考图的产品陈列感，图按 contain 完整显示 */
.ssg__pic { position: relative; display: flex; align-items: center; justify-content: center; height: 168px; padding: 14px; background: linear-gradient(180deg, #eef5fd 0%, #e4eefa 100%); }
.ssg__pic img { max-width: 100%; max-height: 100%; object-fit: contain; mix-blend-mode: multiply; }
.ssg__ph { color: var(--c-accent); font-size: 34px; font-weight: 800; opacity: .5; }
.ssg__out { position: absolute; right: 10px; top: 10px; padding: 2px 8px; border-radius: var(--r-pill); background: var(--c-hot-soft); color: var(--c-hot); font-size: 12px; font-style: normal; }

.ssg__body { display: flex; flex: 1 1 auto; flex-direction: column; padding: 14px 16px 16px; }
.ssg__name { display: -webkit-box; overflow: hidden; height: 3em; color: var(--c-ink); font-size: var(--fs-sm); font-weight: 700; line-height: 1.5; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.ssg__meta { display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 12.5px; }
.ssg__sku { flex: 0 0 auto; color: var(--c-accent); }
.ssg__cate { overflow: hidden; color: var(--c-label); white-space: nowrap; text-overflow: ellipsis; }
.ssg__foot { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 12px; }
.ssg__price { color: var(--c-price); font-size: var(--fs-xs); }
.ssg__price b { font-size: var(--fs-md); }
.ssg__price i { color: var(--c-label); font-size: 12px; font-style: normal; }
.ssg__go { color: var(--c-label); font-size: 12.5px; transition: var(--ease); }
.ssg__card:hover .ssg__go { color: var(--c-accent); }

.ssg__empty { grid-column: 1 / -1; margin: 0; padding: 46px 0; color: var(--c-label); font-size: var(--fs-sm); text-align: center; }

@media (max-width: 1200px) {
  .ssg, .ssg--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .ssg, .ssg--3 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
  .ssg__pic { height: 132px; }
  .ssg__name { font-size: var(--fs-xs); }
}
</style>
