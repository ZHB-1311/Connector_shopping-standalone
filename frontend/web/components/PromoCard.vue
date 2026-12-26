<template>
  <NuxtLink class="pm-card" :to="`/promo/${promo.id}`">
    <!-- 图区：竖长比例（3:4），整卡尺寸放大约 3 倍，一排 3 个；整卡可点进详情页 -->
    <div class="pm-media-wrap">
      <div class="pm-media">
        <!-- 当前展示的图片；加载失败时切成占位文案 -->
        <img
          v-if="currentImage && !imgFail"
          :src="currentImage"
          :alt="plainTitle"
          loading="lazy"
          decoding="async"
          @error="imgFail = true"
        >
        <!-- 没有图片或图片挂掉时的占位 -->
        <span v-else class="pm-noimg">暂无图片</span>
        <!-- 多图时才显示左右切换按钮与页码 -->
        <template v-if="images.length > 1">
          <!-- 上一张：循环切换，到头回到最后一张 -->
          <button type="button" class="pm-nav pm-nav--prev" aria-label="上一张" @click="prev">‹</button>
          <!-- 下一张：循环切换，到尾回到第一张 -->
          <button type="button" class="pm-nav pm-nav--next" aria-label="下一张" @click="next">›</button>
          <!-- 页码角标：当前第几张 / 共几张 -->
          <span class="pm-count">{{ index + 1 }} / {{ images.length }}</span>
        </template>
      </div>
    </div>

    <!-- 文字区：标题 + 描述，对应 ProductTile 的名称 / 料号区 -->
    <div class="pm-body">
      <!-- 标题：超长省略，hover 看全 -->
      <h3 class="pm-title" :title="plainTitle">{{ plainTitle || '—' }}</h3>
      <!-- 描述：没有就不占位 -->
      <p v-if="promo.description" class="pm-desc">{{ promo.description }}</p>
    </div>
  </NuxtLink>
</template>

<script setup lang="ts">
// props：promo 来自 /api/webPromo/promo，字段为 id / title / description / images
const props = defineProps<{
  // 一条宣传栏卡片数据
  promo: any
}>()

// images：把接口返回的 images（可能是数组或 JSON 字符串）统一成非空字符串数组
const images = computed<string[]>(() => {
  // 先取原始值，可能为空
  const raw = props.promo?.images
  // 已经是数组就直接过滤空串
  if (Array.isArray(raw)) {
    // 逐项转字符串去空白，过滤空值
    return raw.map((u: any) => String(u || '').trim()).filter(Boolean)
  }
  // 字符串就尝试按 JSON 解析（兼容旧数据）
  if (typeof raw === 'string' && raw) {
    try {
      // 解析 JSON
      const d = JSON.parse(raw)
      // 解析出数组时过滤空串返回
      if (Array.isArray(d)) return d.map((u: any) => String(u || '').trim()).filter(Boolean)
    } catch {
      // 不是合法 JSON，按空数组处理
    }
  }
  // 其余情况返回空数组
  return []
})

// index：当前展示第几张图（多图轮播用）
const index = ref(0)
// imgFail：当前这张图加载失败标记，切图时重置
const imgFail = ref(false)
// currentImage：当前展示的图片地址
const currentImage = computed(() => images.value[index.value] || '')
// plainTitle：标题纯文本，给 title / alt 用
const plainTitle = computed(() => String(props.promo?.title ?? '').trim())

// prev：点「上一张」时往前切，第一张再往前回到最后一张
function prev() {
  // 没有多图就不处理
  if (images.value.length <= 1) return
  // 下标减 1，小于 0 时绕到最后一张
  index.value = (index.value - 1 + images.value.length) % images.value.length
  // 切图后重置失败标记，避免新图被旧状态挡住
  imgFail.value = false
}

// next：点「下一张」时往后切，最后一张再往后回到第一张
function next() {
  // 没有多图就不处理
  if (images.value.length <= 1) return
  // 下标加 1 并对总数取余，实现循环
  index.value = (index.value + 1) % images.value.length
  // 切图后重置失败标记
  imgFail.value = false
}

// 卡片数据变化时把轮播重置回第一张
watch(images, () => {
  // 下标归零
  index.value = 0
  // 失败标记清掉
  imgFail.value = false
})
</script>

<style scoped>
/* 宣传栏大卡片：沿用 ProductTile 的「图上文下」结构，整卡约为其 3 倍大，3 列展示 */
.pm-card {
  position: relative;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  cursor: pointer;
  text-decoration: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}
.pm-card:hover {
  transform: translateY(-3px);
  border-color: var(--c-accent);
  box-shadow: var(--sh-hover);
}
.pm-media-wrap {
  position: relative;
}
.pm-media {
  position: relative;
  display: block;
  aspect-ratio: 3 / 4;
  overflow: hidden;
  background: #fff;
}
.pm-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.35s ease;
}
.pm-card:hover .pm-media img {
  transform: scale(1.04);
}
.pm-noimg {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--c-label);
  font-size: 16px;
}
.pm-nav {
  position: absolute;
  top: 50%;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 50%;
  background: rgba(11, 31, 51, 0.45);
  color: #fff;
  font-size: 24px;
  line-height: 1;
  cursor: pointer;
  transform: translateY(-50%);
  transition: background 0.18s ease;
}
.pm-nav:hover {
  background: rgba(11, 31, 51, 0.7);
}
.pm-nav--prev {
  left: 12px;
}
.pm-nav--next {
  right: 12px;
}
.pm-count {
  position: absolute;
  right: 12px;
  bottom: 12px;
  z-index: 2;
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: rgba(11, 31, 51, 0.55);
  color: #fff;
  font-size: 12.5px;
  line-height: 20px;
}
.pm-body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  padding: 16px 20px 20px;
}
.pm-title {
  margin: 0;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 26px;
  font-weight: 700;
  line-height: 1.35;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.pm-desc {
  margin: 10px 0 0;
  color: var(--c-muted);
  font-size: 15.5px;
  line-height: 1.65;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
@media (max-width: 760px) {
  .pm-title {
    font-size: 20px;
  }
  .pm-desc {
    font-size: 14px;
  }
  .pm-body {
    padding: 12px 14px 16px;
  }
}
</style>
