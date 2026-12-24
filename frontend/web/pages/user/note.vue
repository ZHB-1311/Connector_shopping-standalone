<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">消息中心</h1>
        <p class="uc-head__sub">
          共 <b class="uc-num">{{ list.length }}</b> 条消息，<b class="uc-num">{{ unreadCount }}</b> 条未读
        </p>
      </div>
      <div class="uc-head__acts">
        <button class="u-btn" type="button" :disabled="!unreadCount" @click="markAll">全部标记已读</button>
      </div>
    </section>

    <section class="uc-card">
      <header class="uc-card__hd">
        <div class="uc-tabs">
          <button
            v-for="t in tabs"
            :key="t.value"
            type="button"
            class="uc-tabs__btn"
            :class="{ 'is-on': type === t.value }"
            @click="setType(t.value)"
          >
            {{ t.label }}<i v-if="t.value === 'unread' && unreadCount">{{ unreadCount }}</i>
          </button>
        </div>
        <div class="nt-search">
          <svg class="nt-search__ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.6" fill="none" stroke="currentColor" stroke-width="1.9" /><path d="m16.2 16.2 4 4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
          <input v-model.trim="kw" type="text" placeholder="搜索消息" autocomplete="off">
          <button v-if="kw" type="button" class="nt-search__clear" aria-label="清空" @click="kw = ''">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
          </button>
        </div>
      </header>

      <div class="uc-card__bd uc-card__bd--flush">
        <div v-if="!filtered.length" class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 5.5h15v10h-9l-4 3.4v-3.4h-2z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <p>{{ kw ? '没有匹配的消息' : '暂无消息' }}</p>
        </div>

        <div v-else class="nt-body">
          <!-- 列表 -->
          <ul class="nt-list">
            <li v-for="m in filtered" :key="m.id">
              <button
                type="button"
                class="nt-item"
                :class="{ 'is-on': current?.id === m.id, 'is-unread': isUnread(m) }"
                @click="open(m)"
              >
                <span class="nt-item__hd">
                  <span class="nt-item__from">{{ m.sender_id == 0 ? '系统管理员' : m.sender_name || '—' }}</span>
                  <time class="nt-item__time">{{ m.created_at || m.create_time }}</time>
                </span>
                <span class="nt-item__ttl" :title="m.title">{{ m.title }}</span>
                <span class="nt-item__prev">{{ m.txt || m.content }}</span>
              </button>
            </li>
          </ul>

          <!-- 详情 -->
          <div class="nt-detail">
            <template v-if="current">
              <h3 class="nt-detail__ttl">{{ current.title }}</h3>
              <div class="nt-detail__meta">
                <span>{{ current.sender_id == 0 ? '系统管理员' : current.sender_name || '—' }}</span>
                <span class="uc-muted uc-num">{{ current.created_at || current.create_time }}</span>
              </div>
              <div class="nt-detail__content" v-html="current.content"></div>
              <div class="nt-detail__acts">
                <button class="u-btn" type="button" :disabled="!isUnread(current)" @click="markRead(current)">标记为已读</button>
                <button class="u-btn nt-del" type="button" @click="del(current)">删除</button>
              </div>
            </template>
            <div v-else class="nt-detail__empty">
              <span class="uc-empty__ico">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 6.5h17v11h-17z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="m3.5 7.5 8.5 6 8.5-6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
              </span>
              <p>选择左侧一条消息查看详情</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const type = ref('all')
const kw = ref('')
const list = ref<any[]>([])
const current = ref<any>(null)
const tabs = [
  { label: '全部消息', value: 'all' },
  { label: '未读', value: 'unread' },
  { label: '已读', value: 'read' }
]

const isUnread = (m: any) => m?.is_read == 0 || m?.is_read == null
const unreadCount = computed(() => list.value.filter(isUnread).length)
const filtered = computed(() => {
  let arr = list.value
  if (type.value === 'unread') arr = arr.filter(isUnread)
  else if (type.value === 'read') arr = arr.filter((m) => m.is_read == 1)
  if (kw.value) {
    const k = kw.value.toLowerCase()
    arr = arr.filter(
      (m) => String(m.title || '').toLowerCase().includes(k) || String(m.content || '').toLowerCase().includes(k)
    )
  }
  return arr
})

function setType(t: string) {
  type.value = t
}
function open(m: any) {
  current.value = m
  if (isUnread(m)) markRead(m)
}

async function load() {
  try {
    const d = await apiGet<any>('/api/webMessage/list', { type: type.value })
    const p = d.list || d
    list.value = p?.data || (Array.isArray(p) ? p : [])
  } catch {
    list.value = []
  }
}
async function markRead(m: any) {
  if (!m || !isUnread(m)) return
  try {
    await apiGet('/api/webMessage/markRead', { id: m.id })
    m.is_read = 1
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
async function markAll() {
  const targets = list.value.filter(isUnread)
  if (!targets.length) return
  for (const m of targets) await markRead(m)
}
async function del(m: any) {
  if (!m) return
  if (!confirm('确认删除该消息？')) return
  try {
    await apiGet('/api/webMessage/delete', { id: m.id })
    list.value = list.value.filter((x) => x.id !== m.id)
    if (current.value?.id === m.id) current.value = null
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
useHead({ title: '我的消息 - 电子元器件之家' })
await load()
watch(type, load)
</script>

<style scoped>
/* 消息检索 */
.nt-search {
  position: relative;
  display: flex;
  align-items: center;
  width: 220px;
  height: 36px;
  padding: 0 10px 0 13px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.nt-search:hover {
  border-color: #bcd6f0;
}
.nt-search:focus-within {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 4px rgba(10, 111, 214, 0.1);
}
.nt-search__ico {
  flex: 0 0 auto;
  width: 15px;
  height: 15px;
  color: var(--c-label);
  transition: color 0.2s ease;
}
.nt-search:focus-within .nt-search__ico {
  color: var(--c-accent);
}
.nt-search input {
  flex: 1 1 auto;
  min-width: 0;
  height: 100%;
  padding: 0 8px;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-family: inherit;
  font-size: 13.5px;
}
.nt-search input::placeholder {
  color: #a7b4c4;
}
.nt-search__clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 20px;
  height: 20px;
  border: 0;
  border-radius: 50%;
  background: var(--c-line-2);
  color: var(--c-muted);
  cursor: pointer;
  transition: var(--ease);
}
.nt-search__clear:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.nt-search__clear svg {
  width: 12px;
  height: 12px;
}

/* 列表 + 详情 */
.nt-body {
  display: grid;
  grid-template-columns: 372px minmax(0, 1fr);
}
.nt-list {
  max-height: 520px;
  margin: 0;
  padding: 8px;
  overflow-y: auto;
  border-right: 1px solid var(--c-line);
  list-style: none;
}
.nt-item {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 6px;
  width: 100%;
  padding: 11px 13px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  text-align: left;
  cursor: pointer;
  transition: background 0.2s ease;
}
.nt-item:hover {
  background: var(--c-bg);
}
.nt-item.is-on {
  background: var(--c-accent-soft);
}
.nt-item.is-unread::before {
  content: '';
  position: absolute;
  left: 5px;
  top: 15px;
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--c-hot);
}
.nt-item__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.nt-item__from {
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.nt-item.is-unread .nt-item__from {
  color: var(--c-hot);
}
.nt-item__time {
  flex: 0 0 auto;
  color: var(--c-label);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
}
.nt-item__ttl {
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.nt-item__prev {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 1.6;
}
.nt-detail {
  display: flex;
  flex-direction: column;
  min-height: 420px;
  padding: 20px 24px;
}
.nt-detail__ttl {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 700;
}
.nt-detail__meta {
  display: flex;
  align-items: center;
  gap: 14px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line);
  color: var(--c-muted);
  font-size: 13px;
}
.nt-detail__content {
  flex: 1 1 auto;
  padding: 16px 0;
  color: var(--c-ink-2);
  font-size: 14px;
  line-height: 1.85;
  word-break: break-word;
}
.nt-detail__content :deep(img) {
  max-width: 100%;
  height: auto;
}
.nt-detail__acts {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-top: 14px;
  border-top: 1px solid var(--c-line);
}
.nt-detail__acts .u-btn[disabled] {
  opacity: 0.5;
  cursor: not-allowed;
}
.nt-del:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}
.nt-detail__empty {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 0;
  text-align: center;
}
.nt-detail__empty p {
  margin: 0;
  color: var(--c-label);
  font-size: 13.5px;
}

@media (max-width: 1100px) {
  .nt-body {
    grid-template-columns: minmax(0, 1fr);
  }
  .nt-list {
    max-height: 320px;
    border-right: 0;
    border-bottom: 1px solid var(--c-line);
  }
}
</style>
