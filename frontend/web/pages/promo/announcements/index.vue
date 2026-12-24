<template>
  <div class="al-page">
    <div class="al-bar">
      <div class="container al-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="al-bar__sep">&gt;</span>
        <NuxtLink to="/promo">宣传栏</NuxtLink>
        <span class="al-bar__sep">&gt;</span>
        <span class="al-bar__cur">商城公告</span>
      </div>
    </div>

    <div class="container al-wrap">
      <section class="al-sec">
        <header class="al-hd">
          <div class="al-hd__main">
            <span class="al-hd__ico" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M4 9.5v5a1.5 1.5 0 0 0 1.5 1.5H8l5.2 3.6c.7.5 1.8 0 1.8-.9V5.3c0-.9-1.1-1.4-1.8-.9L8 8H5.5A1.5 1.5 0 0 0 4 9.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" /><path d="M18 9.2a4 4 0 0 1 0 5.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
            </span>
            <div>
              <h1 class="al-hd__ttl">商城公告</h1>
              <p class="al-hd__sub">平台动态、系统维护与活动通知</p>
            </div>
          </div>
          <span v-if="!pending && !failed && total" class="al-hd__count">共 {{ total }} 条</span>
        </header>

        <ul v-if="list.length" class="al-list">
          <li v-for="item in list" :key="item.id" class="al-item">
            <NuxtLink
              class="al-link"
              :to="{ path: `/promo/announcements/${item.id}`, query: { back: String(page) } }"
            >
              <span class="al-main">
                <span class="al-titleline">
                  <em v-if="item.is_top" class="al-top">置顶</em>
                  <span class="al-name" :title="item.title">{{ item.title }}</span>
                </span>
                <span v-if="item.summary" class="al-sum">{{ item.summary }}</span>
              </span>
              <time class="al-date">{{ dateOf(item.create_time) }}</time>
              <span class="al-cta">
                查看
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5.5 7 6.5-7 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </span>
            </NuxtLink>
          </li>
        </ul>

        <div v-else-if="pending" class="al-skeleton" aria-busy="true">
          <span v-for="i in 6" :key="i" class="al-skeleton__row" />
        </div>

        <div v-else-if="failed" class="al-state">
          <p>公告加载失败，请稍后重试</p>
          <button class="al-state__btn" type="button" @click="retry">重新加载</button>
        </div>

        <div v-else class="al-state al-state--empty">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5v5A1.5 1.5 0 0 0 5.5 16H8l5.2 3.6c.7.5 1.8 0 1.8-.9V5.3c0-.9-1.1-1.4-1.8-.9L8 8H5.5A1.5 1.5 0 0 0 4 9.5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
          <p>暂无公告</p>
        </div>

        <footer v-if="lastPage > 1" class="al-pager">
          <Pagination :page="page" :last-page="lastPage" @change="go" />
        </footer>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
useHead({
  title: '商城公告 - 电子元器件之家',
  meta: [{ name: 'description', content: '电子元器件之家商城公告列表。' }]
})

const route = useRoute()
const router = useRouter()

const page = computed(() => Math.max(1, Number(route.query.page || 1)))

const { data, pending, refresh } = await useAsyncData(
  'announcement-list',
  async () => {
    try {
      const d: any = await apiGet('/api/webAnnouncement/index', { page: page.value, pageSize: 10 })
      return {
        list: d.list || [],
        total: Number(d.total || 0),
        totalPages: Number(d.total_pages || 1),
        failed: false
      }
    } catch {
      return { list: [], total: 0, totalPages: 1, failed: true }
    }
  },
  { watch: [page] }
)

const list = computed<any[]>(() => data.value?.list || [])
const total = computed(() => Number(data.value?.total || 0))
const lastPage = computed(() => Number(data.value?.totalPages || 1))
const failed = computed(() => !!data.value?.failed)

function dateOf(v: any): string {
  const s = String(v || '')
  return s.length >= 10 ? s.slice(0, 10) : ''
}

function go(p: number) {
  if (p < 1 || p > (lastPage.value || 1) || p === page.value) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

function retry() {
  refresh()
}
</script>

<style scoped>
.al-page {
  padding-bottom: 48px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.al-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.al-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.al-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.al-bar__in a:hover {
  color: var(--c-accent);
}
.al-bar__sep {
  color: var(--c-line);
}
.al-bar__cur {
  color: var(--c-muted);
}

.al-wrap {
  margin-top: 20px;
}

/* ---------- 卡片与头部 ---------- */
.al-sec {
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.al-hd {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px 26px;
  border-bottom: 1px solid var(--c-line-2);
  background: linear-gradient(120deg, var(--c-accent-soft), #fff 62%);
}
.al-hd__main {
  display: flex;
  align-items: center;
  gap: 12px;
}
.al-hd__ico {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-accent);
  box-shadow: 0 1px 3px rgba(11, 31, 51, 0.08);
}
.al-hd__ico svg {
  width: 21px;
  height: 21px;
}
.al-hd__ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 20.5px;
  font-weight: 800;
  line-height: 1.3;
  letter-spacing: -0.01em;
}
.al-hd__sub {
  margin: 3px 0 0;
  color: var(--c-label);
  font-size: 12.5px;
}
.al-hd__count {
  margin-left: auto;
  padding: 3px 10px;
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-size: 12.5px;
}

/* ---------- 列表：标题优先，日期弱化 ---------- */
.al-list {
  margin: 0;
  padding: 4px 0;
  list-style: none;
}
.al-item + .al-item {
  border-top: 1px dashed var(--c-line-2);
}
.al-link {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 26px;
  color: inherit;
  text-decoration: none;
  transition: var(--ease);
}
.al-link:hover {
  background: var(--c-bg);
  box-shadow: inset 2px 0 0 var(--c-accent);
}
.al-main {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}
.al-titleline {
  display: flex;
  align-items: center;
  gap: 7px;
  min-width: 0;
}
.al-top {
  flex: 0 0 auto;
  padding: 1px 7px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-size: 11.5px;
  font-style: normal;
  font-weight: 700;
  line-height: 1.6;
}
.al-name {
  overflow: hidden;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.5;
  white-space: nowrap;
  text-overflow: ellipsis;
  transition: var(--ease);
}
.al-link:hover .al-name {
  color: var(--c-accent);
}
.al-sum {
  overflow: hidden;
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 1.6;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.al-date {
  flex: 0 0 auto;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 12px;
}
.al-cta {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  gap: 1px;
  color: var(--c-label);
  font-size: 12.5px;
  opacity: 0;
  transform: translateX(-4px);
  transition: var(--ease);
}
.al-cta svg {
  width: 14px;
  height: 14px;
}
.al-link:hover .al-cta {
  color: var(--c-accent);
  opacity: 1;
  transform: translateX(0);
}

/* ---------- 状态 ---------- */
.al-skeleton {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 6px 26px;
}
.al-skeleton__row {
  height: 52px;
  border-radius: var(--r-xs);
  background: linear-gradient(90deg, var(--c-line-2) 25%, var(--c-bg) 37%, var(--c-line-2) 63%);
  background-size: 400% 100%;
  animation: al-shimmer 1.4s ease infinite;
}
@keyframes al-shimmer {
  from { background-position: 100% 50%; }
  to { background-position: 0 50%; }
}
.al-state {
  padding: 64px 20px;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}
.al-state p {
  margin: 0 0 14px;
}
.al-state--empty svg {
  width: 40px;
  height: 40px;
  margin-bottom: 10px;
  color: var(--c-line);
}
.al-state__btn {
  display: inline-block;
  height: 34px;
  padding: 0 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13.5px;
  line-height: 32px;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.al-state__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.al-pager {
  padding: 6px 20px 16px;
  border-top: 1px solid var(--c-line-2);
}

/* ---------- 响应式 ---------- */
@media (max-width: 760px) {
  .al-hd,
  .al-link,
  .al-skeleton {
    padding-left: 16px;
    padding-right: 16px;
  }
  .al-hd__ico {
    display: none;
  }
  .al-hd__ttl {
    font-size: 18.5px;
  }
  .al-link {
    gap: 10px;
  }
  .al-cta {
    display: none;
  }
  .al-name {
    font-size: 14px;
  }
  .al-sum {
    display: none;
  }
}
@media (max-width: 480px) {
  .al-date {
    display: none;
  }
}
</style>
