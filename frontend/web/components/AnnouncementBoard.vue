<template>
  <section class="ab">
    <header class="ab__hd">
      <span class="ab__ico" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M4 9.5v5a1.5 1.5 0 0 0 1.5 1.5H8l5.2 3.6c.7.5 1.8 0 1.8-.9V5.3c0-.9-1.1-1.4-1.8-.9L8 8H5.5A1.5 1.5 0 0 0 4 9.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" /><path d="M18 9.2a4 4 0 0 1 0 5.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
      </span>
      <h2 class="ab__ttl">商城公告</h2>
      <span v-if="total" class="ab__cnt">共 {{ total }} 条</span>
      <NuxtLink class="ab__more" to="/promo/announcements">
        查看全部
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5.5 7 6.5-7 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
      </NuxtLink>
    </header>

    <div v-if="featured" class="ab__body">
      <!-- 首条：重点公告（整行，标题为主） -->
      <NuxtLink class="ab__feat" :to="`/promo/announcements/${featured.id}`">
        <span class="ab__feat-main">
          <span class="ab__tags">
            <em v-if="featured.is_top" class="is-top">置顶</em>
            <em class="is-latest">最新</em>
          </span>
          <strong class="ab__feat-ttl">{{ featured.title }}</strong>
          <span v-if="featured.summary" class="ab__feat-sum">{{ featured.summary }}</span>
        </span>
        <span class="ab__feat-side">
          <time>{{ dateOf(featured.create_time) }}</time>
          <span class="ab__feat-go">
            查看详情
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </span>
        </span>
      </NuxtLink>

      <!-- 其余公告：一条一行 -->
      <ul v-if="rest.length" class="ab__list">
        <li v-for="item in rest" :key="item.id" class="ab__item">
          <NuxtLink class="ab__row" :to="`/promo/announcements/${item.id}`" :title="item.title">
            <span class="ab__row-main">
              <span class="ab__row-ttl">
                <em v-if="item.is_top" class="ab__mini">置顶</em>{{ item.title }}
              </span>
              <span v-if="item.summary" class="ab__row-sum">{{ item.summary }}</span>
            </span>
            <time class="ab__row-date">{{ dateOf(item.create_time) }}</time>
            <svg class="ab__arrow" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m9 5.5 7 6.5-7 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </NuxtLink>
        </li>
      </ul>
    </div>

    <p v-else class="ab__empty">暂无公告</p>

    <footer v-if="total > items.length" class="ab__foot">
      <span>还有 {{ total - items.length }} 条公告</span>
      <NuxtLink to="/promo/announcements">去公告列表查看 →</NuxtLink>
    </footer>
  </section>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{ items: any[]; total?: number }>(), { items: () => [], total: 0 })

const featured = computed<any | null>(() => props.items[0] || null)
const rest = computed<any[]>(() => props.items.slice(1))

function dateOf(v: any): string {
  const s = String(v || '')
  return s.length >= 10 ? s.slice(0, 10) : ''
}
</script>

<style scoped>
.ab {
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.ab__hd {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 15px 22px;
  border-bottom: 1px solid var(--c-line-2);
  background: var(--c-accent-soft);
}
.ab__ico {
  display: inline-flex;
  width: 20px;
  height: 20px;
  color: var(--c-accent);
}
.ab__ico svg {
  width: 100%;
  height: 100%;
}
.ab__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 800;
  letter-spacing: -0.01em;
}
.ab__cnt {
  padding: 1px 8px;
  border-radius: var(--r-pill);
  background: rgba(10, 111, 214, 0.1);
  color: var(--c-accent);
  font-size: 12px;
}
.ab__more {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  margin-left: auto;
  color: var(--c-muted);
  font-size: 13px;
  text-decoration: none;
  transition: var(--ease);
}
.ab__more svg {
  width: 14px;
  height: 14px;
}
.ab__more:hover {
  color: var(--c-accent);
}

/* ---------- 首条重点公告 ---------- */
.ab__feat {
  position: relative;
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 18px 24px 18px 27px;
  border-bottom: 1px solid var(--c-line-2);
  background: linear-gradient(110deg, var(--c-accent-soft), #fff 72%);
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
/* 左侧细色条强调，而不是放大日期 */
.ab__feat::before {
  content: '';
  position: absolute;
  left: 0;
  top: 14px;
  bottom: 14px;
  width: 3px;
  border-radius: 0 2px 2px 0;
  background: var(--c-accent);
}
.ab__feat:hover {
  background: linear-gradient(110deg, #dce9fb, #fff 72%);
}
.ab__feat-main {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}
.ab__tags {
  display: inline-flex;
  gap: 6px;
}
.ab__tags em {
  padding: 1px 7px;
  border-radius: var(--r-xs);
  font-size: 11.5px;
  font-style: normal;
  font-weight: 700;
  line-height: 1.6;
}
.ab__tags .is-top {
  background: var(--c-accent);
  color: #fff;
}
.ab__tags .is-latest {
  border: 1px solid var(--c-accent);
  color: var(--c-accent);
}
.ab__feat-ttl {
  display: -webkit-box;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 17.5px;
  font-weight: 800;
  line-height: 1.45;
  letter-spacing: -0.01em;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  word-break: break-word;
}
.ab__feat:hover .ab__feat-ttl {
  color: var(--c-accent);
}
.ab__feat-sum {
  overflow: hidden;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.7;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ab__feat-side {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
}
.ab__feat-side time {
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12px;
}
.ab__feat-go {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--c-accent);
  font-size: 13px;
  font-weight: 600;
}
.ab__feat-go svg {
  width: 15px;
  height: 15px;
  transition: var(--ease);
}
.ab__feat:hover .ab__feat-go svg {
  transform: translateX(3px);
}

/* ---------- 其余公告：单列逐条 ---------- */
.ab__list {
  margin: 0;
  padding: 2px 0;
  list-style: none;
}
.ab__item + .ab__item {
  border-top: 1px dashed var(--c-line-2);
}
.ab__row {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 24px;
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
.ab__row:hover {
  background: var(--c-bg);
  box-shadow: inset 2px 0 0 var(--c-accent);
}
.ab__row-main {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}
.ab__row-ttl {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 600;
  line-height: 1.5;
  white-space: nowrap;
  text-overflow: ellipsis;
  transition: var(--ease);
}
.ab__row:hover .ab__row-ttl {
  color: var(--c-accent);
}
.ab__mini {
  display: inline-block;
  margin-right: 5px;
  padding: 0 5px;
  border-radius: var(--r-xs);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-size: 11px;
  font-style: normal;
  font-weight: 700;
  vertical-align: 1px;
}
.ab__row-sum {
  overflow: hidden;
  color: var(--c-label);
  font-size: 12px;
  line-height: 1.6;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.ab__row-date {
  flex: 0 0 auto;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12px;
}
.ab__arrow {
  flex: 0 0 auto;
  width: 14px;
  height: 14px;
  color: var(--c-line);
  transition: var(--ease);
}
.ab__row:hover .ab__arrow {
  color: var(--c-accent);
  transform: translateX(2px);
}

/* ---------- 空态 / 底部 ---------- */
.ab__empty {
  margin: 0;
  padding: 44px 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
.ab__foot {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 22px;
  border-top: 1px solid var(--c-line-2);
  background: var(--c-bg);
  color: var(--c-label);
  font-size: 12.5px;
}
.ab__foot a {
  color: var(--c-accent);
  text-decoration: none;
}
.ab__foot a:hover {
  text-decoration: underline;
  text-underline-offset: 3px;
}

/* ---------- 响应式 ---------- */
@media (max-width: 760px) {
  .ab__hd,
  .ab__feat,
  .ab__row,
  .ab__foot {
    padding-left: 16px;
    padding-right: 16px;
  }
  .ab__feat {
    padding-left: 19px;
  }
  .ab__feat-go {
    display: none;
  }
  .ab__row-sum {
    display: none;
  }
  .ab__row {
    gap: 10px;
  }
  .ab__row-date {
    font-size: 11.5px;
  }
}
@media (max-width: 480px) {
  .ab__row-date {
    display: none;
  }
}
</style>
