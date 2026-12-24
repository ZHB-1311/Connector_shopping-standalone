<template>
  <form class="kw" :class="`kw--${tone}`" role="search" @submit.prevent="submit">
    <svg class="kw__icon" viewBox="0 0 24 24" aria-hidden="true">
      <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8" />
      <path d="m15.5 15.5 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </svg>
    <input
      :value="modelValue"
      type="text"
      :placeholder="placeholder"
      :aria-label="placeholder"
      @input="onInput"
    />
    <button v-if="modelValue" type="button" class="kw__clear" title="清除关键词" @click="clear">×</button>
    <button type="submit" class="kw__btn">{{ buttonLabel }}</button>
  </form>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  modelValue?: string
  placeholder?: string
  buttonLabel?: string
  tone?: 'accent' | 'hot'
}>(), {
  modelValue: '',
  placeholder: '搜索商品',
  buttonLabel: '搜索',
  tone: 'accent'
})
const emit = defineEmits<{
  (e: 'update:modelValue', v: string): void
  (e: 'search', v: string): void
}>()

function onInput(ev: Event) {
  emit('update:modelValue', (ev.target as HTMLInputElement).value)
}
function submit() {
  emit('search', props.modelValue)
}
function clear() {
  emit('update:modelValue', '')
  emit('search', '')
}
</script>

<style scoped>
.kw {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  height: 40px;
  padding: 0 4px 0 12px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  transition: var(--ease);
}
.kw--accent {
  --kw-accent: var(--c-accent);
  --kw-accent-dark: var(--c-accent-dark);
  --kw-ring: rgba(10, 111, 214, 0.09);
}
.kw--hot {
  --kw-accent: var(--c-hot);
  --kw-accent-dark: var(--c-price);
  --kw-ring: rgba(217, 45, 32, 0.09);
}
.kw:focus-within {
  border-color: var(--kw-accent);
  box-shadow: 0 0 0 3px var(--kw-ring);
}
.kw__icon {
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
}
.kw input {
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
.kw input::placeholder {
  color: var(--c-label);
}
.kw__clear {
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
.kw__clear:hover {
  background: var(--c-line);
  color: var(--c-ink-2);
}
.kw__btn {
  flex: 0 0 auto;
  height: 32px;
  padding: 0 20px;
  border: 0;
  border-radius: var(--r-sm);
  background: var(--kw-accent);
  color: #fff;
  font-family: inherit;
  font-size: var(--fs-xs);
  font-weight: 600;
  cursor: pointer;
  transition: var(--ease);
}
.kw__btn:hover {
  background: var(--kw-accent-dark);
}
</style>
