<template>
  <nav v-if="lastPage > 1 || sizes.length" class="list_pagination" aria-label="分页">
    <div class="pg">
      <ul class="pagination">
        <li :class="{ disabled: page <= 1 }">
          <a href="javascript:;" @click.prevent="go(page - 1)">上一页</a>
        </li>
        <li v-for="(p, i) in pages" :key="i" :class="{ active: p === page, disabled: p === '...' }">
          <span v-if="p === '...'" class="delimiter">…</span>
          <a v-else href="javascript:;" @click.prevent="go(p)">{{ p }}</a>
        </li>
        <li :class="{ disabled: page >= lastPage }">
          <a href="javascript:;" @click.prevent="go(page + 1)">下一页</a>
        </li>
      </ul>
      <!-- 每页条数：只有传了 sizes 才显示（其它页面不传，保持原样） -->
      <label v-if="sizes.length" class="page-size">
        <span>每页</span>
        <select :value="size" @change="changeSize">
          <option v-for="n in sizes" :key="n" :value="n">{{ n }}</option>
        </select>
        <span>条</span>
      </label>
      <!-- 跳页：与分页同一行展示，输入页码回车或点跳转 -->
      <div class="page-jump">
        <span>共 {{ lastPage }} 页</span>
        <input v-model="jump" type="text" inputmode="numeric" aria-label="页码" @keyup.enter="doJump">
        <button type="button" @click="doJump">跳转</button>
      </div>
    </div>
  </nav>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{ page: number; lastPage: number; size?: number; sizes?: number[] }>(),
  { page: 1, lastPage: 1, size: 0, sizes: () => [] }
)
const emit = defineEmits<{ (e: 'change', p: number): void; (e: 'size-change', n: number): void }>()

const pages = computed<(number | '...')[]>(() => {
  const last = Math.max(1, props.lastPage || 1)
  const cur = Math.min(Math.max(1, props.page || 1), last)
  const out: (number | '...')[] = []
  const push = (n: number | '...') => {
    if (out[out.length - 1] !== n) out.push(n)
  }
  for (let p = 1; p <= last; p++) {
    if (p === 1 || p === last || Math.abs(p - cur) <= 2) push(p)
    else push('...')
  }
  return out
})

function go(p: number) {
  if (p >= 1 && p <= (props.lastPage || 1) && p !== props.page) emit('change', p)
}

/* 切换每页条数：值没变就不触发，避免无谓请求 */
function changeSize(e: Event) {
  const n = Number((e.target as HTMLSelectElement).value)
  if (Number.isFinite(n) && n > 0 && n !== props.size) emit('size-change', n)
}

/* 跳页输入：非法值忽略，超范围收敛到 [1, lastPage] */
const jump = ref('')
function doJump() {
  const n = Number(String(jump.value).trim())
  jump.value = ''
  if (!Number.isFinite(n) || n <= 0) return
  const last = Math.max(1, props.lastPage || 1)
  go(Math.min(Math.max(1, Math.trunc(n)), last))
}
</script>

<style scoped>
/* 分页 + 跳页：始终单行居中，不换行 */
.list_pagination {
  display: flex;
  justify-content: center;
  margin: 14px 0 4px;
}
.pg {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: nowrap;
  gap: 12px;
  max-width: 100%;
}
.pg .pagination {
  display: flex;
  align-items: center;
  flex-wrap: nowrap;
  margin: 0;
  padding: 0;
  list-style: none;
}
.pg .pagination > li {
  float: none;
}
.page-jump {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
  white-space: nowrap;
  color: var(--c-label);
  font-size: 13.5px;
}
.page-jump input {
  width: 50px;
  height: 30px;
  padding: 0 6px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
  text-align: center;
  outline: 0;
  transition: border-color 0.2s ease;
}
.page-jump input:focus {
  border-color: var(--c-accent);
}
.page-jump button {
  height: 30px;
  padding: 0 14px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-sm);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 13.5px;
  cursor: pointer;
  transition: background 0.2s ease, border-color 0.2s ease;
}
.page-jump button:hover {
  background: var(--c-accent-dark);
  border-color: var(--c-accent-dark);
}

/* 响应式：窄屏只缩小尺寸与间距，仍保持一行 */
@media (max-width: 760px) {
  .pg {
    gap: 8px;
  }
  .page-jump span:first-child {
    display: none;
  }
  .site .list_pagination ul.pagination > li > a {
    min-width: 30px;
    height: 30px;
    padding: 0 8px;
  }
}
@media (max-width: 480px) {
  .pg {
    gap: 6px;
  }
  .site .list_pagination ul.pagination > li > a {
    min-width: 26px;
    height: 26px;
    font-size: 12.5px;
    padding: 0 6px;
  }
  .page-jump {
    font-size: 12.5px;
  }
  .page-jump input {
    width: 42px;
    height: 26px;
  }
  .page-jump button {
    height: 26px;
    padding: 0 10px;
  }
}
.page-size {
  display: flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
  white-space: nowrap;
  color: var(--c-label);
  font-size: 13.5px;
}
.page-size select {
  height: 30px;
  padding: 0 22px 0 8px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: #fff;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
  outline: 0;
  cursor: pointer;
  transition: border-color 0.2s ease;
}
.page-size select:focus {
  border-color: var(--c-accent);
}
</style>
