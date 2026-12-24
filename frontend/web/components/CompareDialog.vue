<template>
  <!-- 对比表弹窗：遮罩层 + 居中容器，表格横向滚动（列数随对比商品数变化） -->
  <Teleport to="body">
    <div v-if="show" class="cmp-mask" @click.self="close">
      <div class="cmp-dialog">
        <div class="cmp-dialog__head">
          <span class="cmp-dialog__title">商品对比</span>
          <button type="button" class="cmp-dialog__close" title="关闭" @click="close">✕</button>
        </div>

        <div class="cmp-dialog__body">
          <table class="cmp-table">
            <thead>
              <tr>
                <!-- 首列表头写「型号」，与立创一致；其余每列一个商品，✕ 可从对比栏移除 -->
                <th class="cmp-table__label">型号</th>
                <th v-for="g in list" :key="g.id" class="cmp-table__col">
                  <NuxtLink class="cmp-table__name" :to="`/goods/${g.id}`" target="_blank" :title="g.name">{{ g.name }}</NuxtLink>
                  <button type="button" class="cmp-table__del" title="移出对比" @click="onRemove(g.id)">✕</button>
                </th>
              </tr>
            </thead>
            <tbody>
              <!-- 价格行：放在原来「品牌」的位置，逐档展示完整价格梯度（1+/10+/100+…） -->
              <tr>
                <th class="cmp-table__label">价格</th>
                <td v-for="g in list" :key="g.id">
                  <ul v-if="g.ladder && g.ladder.length" class="cmp-table__ladder">
                    <li v-for="(t, i) in g.ladder" :key="i">
                      <span class="cmp-table__lq">{{ t.num }}+</span>
                      <span class="cmp-table__lp">{{ t.price ? '¥' + t.price : '面议' }}</span>
                    </li>
                  </ul>
                  <span v-else class="cmp-table__dim">-</span>
                </td>
              </tr>
              <tr>
                <th class="cmp-table__label">图片</th>
                <td v-for="g in list" :key="g.id" class="cmp-table__imgcell">
                  <img v-if="g.image" class="cmp-table__img" :src="g.image" :alt="g.name" />
                  <span v-else class="cmp-table__dim">-</span>
                </td>
              </tr>
              <tr>
                <th class="cmp-table__label">数据手册</th>
                <td v-for="g in list" :key="g.id">
                  <a v-if="g.pdf" class="cmp-table__pdf" :href="g.pdf" target="_blank">数据手册</a>
                  <span v-else class="cmp-table__dim">暂无</span>
                </td>
              </tr>
              <tr>
                <th class="cmp-table__label">类目</th>
                <td v-for="g in list" :key="g.id">{{ g.cate || '-' }}</td>
              </tr>
              <tr>
                <th class="cmp-table__label">包装方式</th>
                <td v-for="g in list" :key="g.id">{{ g.pack || '-' }}</td>
              </tr>
              <tr>
                <th class="cmp-table__label">交期</th>
                <td v-for="g in list" :key="g.id">{{ g.originalPrice || '-' }}</td>
              </tr>
              <tr>
                <th class="cmp-table__label">起订量</th>
                <td v-for="g in list" :key="g.id">{{ g.moq || '-' }}</td>
              </tr>
              <tr>
                <th class="cmp-table__label">商品毛重</th>
                <td v-for="g in list" :key="g.id">{{ g.weight || '-' }}</td>
              </tr>
              <!-- 库存行：紧跟在包装方式下面（顺序约定：包装方式 → 库存 → 描述） -->
              <tr>
                <th class="cmp-table__label">库存</th>
                <td v-for="g in list" :key="g.id">
                  <span v-if="g.stock !== undefined && g.stock !== null">{{ g.stock }}</span>
                  <span v-else class="cmp-table__dim">-</span>
                </td>
              </tr>
              <tr>
                <th class="cmp-table__label">描述</th>
                <td v-for="g in list" :key="g.id" class="cmp-table__desc">{{ g.desc || '-' }}</td>
              </tr>

              <!-- 核心参数：取全部商品参数名的并集做行，商品缺该项则显示 - -->
              <tr class="cmp-table__section">
                <th :colspan="1 + list.length">核心参数</th>
              </tr>
              <tr v-for="row in paramRows" :key="row.name">
                <th class="cmp-table__label">{{ row.name }}</th>
                <td v-for="g in list" :key="g.id">{{ row.values[g.id] || '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { useCompare, removeCompare } from '~/composables/useCompare'
import type { CompareItem } from '~/composables/useCompare'

const props = defineProps<{ show: boolean }>()
const emit = defineEmits<{
  (e: 'update:show', v: boolean): void
}>()

const list = useCompare()

// close：关闭弹窗（点遮罩或右上角 ✕）
function close() {
  emit('update:show', false)
}

// onRemove：对比表头 ✕ 把该商品移出对比栏；清空后自动关掉弹窗
function onRemove(id: number) {
  removeCompare(id)
  if (!list.value.length) close()
}

// paramRows：参数名并集 → 每行 { name, values: { 商品id: 参数值 } }，空值统一显示 -
const paramRows = computed(() => {
  // 先收集所有商品出现过的参数名（去重保序：先出现者排前面）
  const names: string[] = []
  for (const g of list.value as CompareItem[]) {
    for (const a of g.attrs || []) {
      if (!names.includes(a.name)) names.push(a.name)
    }
  }
  // 再按名字逐个把各商品的参数值拼成 map，键用商品 id
  return names.map((name) => {
    const values: Record<number, string> = {}
    for (const g of list.value as CompareItem[]) {
      const hit = (g.attrs || []).find((a) => a.name === name)
      values[g.id] = hit?.value || ''
    }
    return { name, values }
  })
})

// 弹窗打开期间锁住页面滚动，避免背景跟着滚
watch(
  () => props.show,
  (v) => {
    if (import.meta.client) document.body.style.overflow = v ? 'hidden' : ''
  }
)
onUnmounted(() => {
  if (import.meta.client) document.body.style.overflow = ''
})
</script>

<style scoped>
/* 遮罩：半透明黑，弹窗居中 */
.cmp-mask {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(15, 23, 42, 0.5);
}
.cmp-dialog {
  display: flex;
  flex-direction: column;
  width: min(1280px, 100%);
  max-height: 86vh;
  border-radius: 10px;
  background: #fff;
  overflow: hidden;
}
.cmp-dialog__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 18px;
  border-bottom: 1px solid #eceff3;
}
.cmp-dialog__title {
  color: var(--c-ink, #1f2d3d);
  font-size: 16px;
  font-weight: 700;
}
.cmp-dialog__close {
  width: 28px;
  height: 28px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: #8a94a3;
  font-size: 14px;
  cursor: pointer;
}
.cmp-dialog__close:hover {
  background: #f2f3f5;
  color: #333;
}
.cmp-dialog__body {
  flex: 1 1 auto;
  overflow: auto;
}
/* 对比表：首列固定宽，其余列等分；分区行整行浅蓝底 */
.cmp-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  font-size: 13px;
}
.cmp-table th,
.cmp-table td {
  border: 1px solid #eceff3;
  padding: 10px 12px;
  vertical-align: top;
  text-align: left;
  color: var(--c-ink, #1f2d3d);
  word-break: break-word;
}
.cmp-table__label {
  width: 130px;
  background: #f8f9fb;
  color: #5b6673 !important;
  font-weight: 600;
  word-break: break-all;
}
/* 表头行固定：纵向滚动时「型号 / 商品名」这一行钉在容器顶部不跟着滚 */
.cmp-table thead th {
  position: sticky;
  top: 0;
  z-index: 3;
  /* collapse 下边框归表格所有、不随 sticky 单元格移动，用阴影补一条底边线 */
  box-shadow: 0 1px 0 #eceff3;
}
.cmp-table__col {
  background: #fff;
}
.cmp-table__name {
  color: var(--c-accent, #0a6ed1);
  font-weight: 600;
  text-decoration: none;
  word-break: break-all;
}
.cmp-table__name:hover {
  text-decoration: underline;
}
.cmp-table__del {
  float: right;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: #b0b7c0;
  font-size: 12px;
  line-height: 20px;
  cursor: pointer;
}
.cmp-table__del:hover {
  background: #fdecec;
  color: var(--c-price, #e0342c);
}
/* 图片行单元格：去掉内边距，让图片顶到格边、铺满整格 */
.cmp-table__imgcell {
  padding: 0;
}
.cmp-table__img {
  display: block;           /* 去掉行内元素底部空隙 */
  width: 100%;              /* 宽度撑满整列 */
  aspect-ratio: 1 / 1;      /* 固定正方形，各商品图片等高、不会把表格行撑歪 */
  object-fit: cover;        /* 铺满不留白，按比例裁切 */
  border: 0;                /* 去掉缩略图边框/圆角，避免铺满时出现内框 */
  border-radius: 0;
  background: #fff;
}
.cmp-table__pdf {
  color: var(--c-accent, #0a6ed1);
  text-decoration: none;
}
.cmp-table__pdf:hover {
  text-decoration: underline;
}
.cmp-table__desc {
  color: #5b6673;
  line-height: 1.7;
}
/* .cmp-table__ladder：对比表价格梯度列表，每档一行「1+  ¥0.075」 */
.cmp-table__ladder {
  margin: 0;
  padding: 0;
  list-style: none;
}
.cmp-table__ladder li {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 8px;
  padding: 1px 0;
}
.cmp-table__lq {
  color: #8a94a3;
  white-space: nowrap;
}
.cmp-table__lp {
  color: var(--c-price, #e0342c);
  font-weight: 700;
  white-space: nowrap;
}
.cmp-table__dim {
  color: #b0b7c0;
}
/* 核心参数分区行：浅蓝底、左对齐加粗 */
.cmp-table__section th {
  background: #eef4fd;
  color: var(--c-ink, #1f2d3d) !important;
  font-size: 14px;
  font-weight: 700;
  padding: 10px 12px;
}
@media (max-width: 900px) {
  .cmp-mask {
    padding: 10px;
  }
}
</style>
