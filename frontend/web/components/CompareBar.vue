<template>
  <!-- 底部对比栏：有商品时固定吸底，最多 8 格；✕ 只是收起，加了新商品会再弹出 -->
  <Teleport to="body">
    <div v-if="isClient && visible && list.length" class="cmp-bar">
      <button type="button" class="cmp-bar__close" title="收起对比栏" @click="visible = false">✕</button>
      <div class="cmp-bar__slots">
        <div
          v-for="(slot, i) in slots"
          :key="i"
          class="cmp-bar__slot"
          :class="{ 'is-empty': !slot }"
        >
          <template v-if="slot">
            <span class="cmp-bar__no">{{ i + 1 }}</span>
            <div class="cmp-bar__info">
              <NuxtLink class="cmp-bar__name" :to="`/goods/${slot.id}`" target="_blank" :title="slot.name">{{ slot.name }}</NuxtLink>
              <span class="cmp-bar__brand" :title="slot.brand">{{ slot.brand || '-' }}</span>
            </div>
            <a class="cmp-bar__cancel" href="javascript:;" @click.prevent="onRemove(slot.id)">取消</a>
          </template>
          <template v-else>
            <span class="cmp-bar__no cmp-bar__no--dim">{{ i + 1 }}</span>
            <span class="cmp-bar__hint">您还可以继续添加</span>
          </template>
        </div>
      </div>
      <div class="cmp-bar__acts">
        <button type="button" class="cmp-bar__start" @click="openCompare">开始对比</button>
        <a class="cmp-bar__clear" href="javascript:;" @click.prevent="onClear">清空所有型号</a>
      </div>
    </div>
  </Teleport>

  <!-- 对比表：全屏遮罩 + 横向滚动表格 -->
  <CompareDialog v-model:show="showDialog" />
</template>

<script setup lang="ts">
// useApi 里没用到，这里仅引入项目既有的自动导入习惯；本组件只依赖 useCompare 状态
import { useCompare, removeCompare, clearCompare, COMPARE_MAX, useCompareVisible } from '~/composables/useCompare'
import type { CompareItem } from '~/composables/useCompare'

const emit = defineEmits<{
  (e: 'toast', msg: string): void
}>()

const list = useCompare()
// isClient：仅客户端挂载后才渲染对比栏（避免 SSR 阶段触碰 window/Teleport 报错）
const isClient = ref(false)
onMounted(() => {
  isClient.value = true
})
// visible：对比栏显示开关（来自共享状态，默认收起，不放默认展开）
const visible = useCompareVisible()
// route：当前商品详情路由；拿商品 id 参数，用于切商品时把对比栏收起
const route = useRoute()
// 每次进入/切换商品详情都把对比栏收起：传 immediate，组件重新挂载时立即收起，
// 避免从别的商品带来的展开状态残留（不刷新就不消失）；本页点「对比」会再展开，互不影响
watch(
  () => route.params.id,
  () => { visible.value = false },
  { immediate: true }
)
// showDialog：是否打开对比表弹窗
const showDialog = ref(false)

// slots：把不足 8 格的部分补成 null 占位，模板才能按固定 8 格渲染（两行四列）
const slots = computed<Array<CompareItem | null>>(() => {
  const out: Array<CompareItem | null> = []
  for (let i = 0; i < COMPARE_MAX; i++) out.push(list.value[i] || null)
  return out
})

// onRemove：点格子上的「取消」，把该商品移出对比栏
function onRemove(id: number) {
  removeCompare(id)
}

// onClear：点「清空所有型号」，一次清空并收起提示
function onClear() {
  if (!list.value.length) return
  clearCompare()
  emit('toast', '对比栏已清空')
}

// openCompare：点「开始对比」打开对比表；栏里一个商品都没有时提示先添加
function openCompare() {
  if (!list.value.length) {
    emit('toast', '请先添加要对比的商品')
    return
  }
  showDialog.value = true
}
</script>

<style scoped>
/* 底部对比栏：白色卡片吸底、整宽留 12px 边距，层级低于弹窗高于悬浮舱 */
.cmp-bar {
  position: fixed;
  left: 50%;
  bottom: 12px;
  z-index: 1200;
  transform: translateX(-50%);
  display: flex;
  align-items: flex-end;
  gap: 14px;
  width: min(1200px, calc(100vw - 24px));
  padding: 14px 16px 14px 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md, 10px);
  background: #fff;
  box-shadow: 0 10px 40px rgba(15, 23, 42, 0.16);
}
.cmp-bar__close {
  position: absolute;
  right: 8px;
  top: 6px;
  width: 22px;
  height: 22px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: #999;
  font-size: 13px;
  cursor: pointer;
}
.cmp-bar__close:hover {
  background: #f2f3f5;
  color: #333;
}
/* 格子区：固定 8 格、两行四列，格子之间浅灰分隔 */
.cmp-bar__slots {
  flex: 1 1 auto;
  min-width: 0;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 6px 10px;
}
.cmp-bar__slot {
  position: relative;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 8px;
  border-radius: 8px;
  background: #f6f7f9;
  min-width: 0;
}
.cmp-bar__no {
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: var(--c-accent, #0a6ed1);
  color: #fff;
  font-size: 12px;
  line-height: 20px;
  text-align: center;
  font-weight: 600;
}
/* 空格子的序号弱化为灰底 */
.cmp-bar__no--dim {
  background: #c9ced6;
}
.cmp-bar__info {
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 1px;
}
.cmp-bar__name {
  overflow: hidden;
  color: var(--c-ink, #1f2d3d);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.25;
  white-space: nowrap;
  text-overflow: ellipsis;
  text-decoration: none;
}
.cmp-bar__name:hover {
  color: var(--c-accent, #0a6ed1);
}
.cmp-bar__brand {
  overflow: hidden;
  color: #8a94a3;
  font-size: 11.5px;
  line-height: 1.25;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cmp-bar__cancel {
  flex: 0 0 auto;
  color: #8a94a3;
  font-size: 12px;
  text-decoration: none;
}
.cmp-bar__cancel:hover {
  color: var(--c-price, #e0342c);
}
/* 空格子：浅底灰字 */
.cmp-bar__slot.is-empty {
  background: #fafbfc;
  border: 1px dashed #e3e6eb;
}
.cmp-bar__hint {
  color: #9aa3af;
  font-size: 12.5px;
}
/* 右侧操作区：开始对比主按钮 + 清空链接 */
.cmp-bar__acts {
  flex: 0 0 auto;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding-right: 18px;
}
.cmp-bar__start {
  height: 38px;
  padding: 0 22px;
  border: 0;
  border-radius: 6px;
  background: var(--c-accent, #0a6ed1);
  color: #fff;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease;
}
.cmp-bar__start:hover {
  background: var(--c-accent-dark, #095bb0);
}
.cmp-bar__clear {
  color: var(--c-accent, #0a6ed1);
  font-size: 12px;
  text-decoration: none;
}
.cmp-bar__clear:hover {
  text-decoration: underline;
}
@media (max-width: 900px) {
  .cmp-bar {
    flex-direction: column;
    align-items: stretch;
  }
  .cmp-bar__slots {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .cmp-bar__acts {
    flex-direction: row;
    justify-content: space-between;
    padding-right: 18px;
  }
}
</style>
