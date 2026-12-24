<template>
  <section class="cbr" :class="`cbr--${tone}`">
    <div class="cbr__hd">
      <h2 class="cbr__ttl">分类浏览</h2>
      <span v-if="categories.length" class="cbr__meta">共 {{ categories.length }} 个分类</span>
      <div class="cbr__tools">
        <label class="cbr__srh">
          <svg class="cbr__srh-icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8" />
            <path d="m15.5 15.5 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
          </svg>
          <input v-model.trim="kw" type="text" :placeholder="placeholder" :aria-label="placeholder" />
          <button v-if="kw" type="button" class="cbr__srh-clear" title="清除分类搜索" @click="kw = ''">×</button>
        </label>
        <button v-if="!kw && categories.length > limit" class="cbr__toggle" type="button" @click="open = !open">
          {{ open ? '收起分类' : '展开全部分类' }}
          <svg viewBox="0 0 24 24" aria-hidden="true" :class="{ 'is-up': open }">
            <path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>
    </div>

    <div v-if="categories.length" class="cbr__chips">
      <button
        class="cbr__chip"
        :class="{ 'is-on': !modelValue }"
        type="button"
        @click="pick('')"
      >{{ allLabel }}</button>
      <button
        v-for="c in visible"
        :key="c.id"
        class="cbr__chip"
        :class="{ 'is-on': String(modelValue) === String(c.id) }"
        type="button"
        @click="pick(c.id)"
      >
        <span>{{ c.name }}</span>
        <em v-if="c.num != null">{{ c.num }}</em>
      </button>
    </div>

    <p v-if="!categories.length" class="cbr__empty">暂无分类</p>
    <p v-else-if="kw && !filtered.length" class="cbr__empty">
      没有匹配「{{ kw }}」的分类
      <button type="button" @click="kw = ''">清除搜索</button>
    </p>
  </section>
</template>

<script setup lang="ts">
type CateItem = { id: number | string; name: string; num?: number }

const props = withDefaults(defineProps<{
  categories?: CateItem[]
  modelValue?: string | number
  tone?: 'accent' | 'hot'
  limit?: number
  allLabel?: string
  placeholder?: string
}>(), {
  categories: () => [],
  modelValue: '',
  tone: 'accent',
  limit: 14,
  allLabel: '全部',
  placeholder: '搜索分类名称'
})
const emit = defineEmits<{
  (e: 'update:modelValue', v: string): void
  (e: 'change', v: string): void
}>()

const kw = ref('')
const open = ref(false)

const filtered = computed(() => {
  const k = kw.value.toLowerCase()
  if (!k) return props.categories
  return props.categories.filter((c) => String(c.name || '').toLowerCase().includes(k))
})

/* 搜索时始终展示全部命中项，避免「搜到了但被折叠」的困惑 */
const visible = computed(() => (kw.value || open.value ? filtered.value : filtered.value.slice(0, props.limit)))

function pick(id: string | number) {
  const v = id === '' || id == null ? '' : String(id)
  emit('update:modelValue', v)
  emit('change', v)
}

/* 「清除筛选」时由父级调用，连同分类搜索词一起还原 */
function resetSearch() {
  kw.value = ''
  open.value = false
}
defineExpose({ resetSearch })
</script>

<style scoped>
.cbr {
  padding: 18px 22px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.cbr--accent {
  --cbr-accent: var(--c-accent);
  --cbr-accent-dark: var(--c-accent-dark);
  --cbr-soft: var(--c-accent-soft);
  --cbr-ring: rgba(10, 111, 214, 0.09);
}
.cbr--hot {
  --cbr-accent: var(--c-hot);
  --cbr-accent-dark: var(--c-price);
  --cbr-soft: var(--c-hot-soft);
  --cbr-ring: rgba(217, 45, 32, 0.09);
}

.cbr__hd {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.cbr__ttl {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.cbr__ttl::before {
  content: '';
  width: 3px;
  height: 15px;
  border-radius: 2px;
  background: var(--cbr-accent);
}
.cbr__meta {
  color: var(--c-label);
  font-size: 12.5px;
}
.cbr__tools {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-left: auto;
}

.cbr__srh {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 210px;
  height: 34px;
  padding: 0 8px 0 10px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  transition: var(--ease);
}
.cbr__srh:focus-within {
  border-color: var(--cbr-accent);
  box-shadow: 0 0 0 3px var(--cbr-ring);
}
.cbr__srh-icon {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
}
.cbr__srh input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--c-ink);
  font-family: inherit;
  font-size: var(--fs-xs);
}
.cbr__srh input::placeholder {
  color: var(--c-label);
}
.cbr__srh-clear {
  flex: 0 0 auto;
  width: 18px;
  height: 18px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: 13.5px;
  line-height: 1;
  cursor: pointer;
}
.cbr__srh-clear:hover {
  background: var(--c-line);
  color: var(--c-ink-2);
}

.cbr__toggle {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 8px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--cbr-accent);
  font-family: inherit;
  font-size: var(--fs-xs);
  white-space: nowrap;
  cursor: pointer;
}
.cbr__toggle:hover {
  background: var(--cbr-soft);
}
.cbr__toggle svg {
  width: 14px;
  height: 14px;
  transition: transform 0.2s ease;
}
.cbr__toggle svg.is-up {
  transform: rotate(180deg);
}

.cbr__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 14px;
}
.cbr__chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 100%;
  padding: 6px 15px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-bg);
  color: var(--c-muted);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
  transition: var(--ease);
}
.cbr__chip span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.cbr__chip em {
  flex: 0 0 auto;
  min-width: 18px;
  padding: 0 5px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-label);
  font-style: normal;
  font-size: 11.5px;
  line-height: 16px;
  text-align: center;
}
.cbr__chip:hover {
  border-color: var(--cbr-accent);
  color: var(--cbr-accent);
}
.cbr__chip.is-on {
  border-color: var(--cbr-accent);
  background: var(--cbr-accent);
  color: #fff;
  font-weight: 600;
}
.cbr__chip.is-on em {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}

.cbr__empty {
  margin: 14px 0 0;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.cbr__empty button {
  margin-left: 6px;
  border: 0;
  background: none;
  color: var(--cbr-accent);
  font-family: inherit;
  font-size: var(--fs-xs);
  cursor: pointer;
}

@media (max-width: 640px) {
  .cbr {
    padding: 16px 14px 14px;
  }
  .cbr__tools {
    width: 100%;
    margin-left: 0;
  }
  .cbr__srh {
    flex: 1 1 auto;
    width: auto;
  }
  .cbr__toggle {
    padding-right: 0;
  }
}
</style>
