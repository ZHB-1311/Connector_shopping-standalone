<template>
  <div class="container sn">
    <!-- 详情 -->
    <template v-if="nid > 0">
      <article class="sn-card">
        <header class="sn-art__hd">
          <h1 class="sn-art__ttl">{{ ainfo?.title || '资讯详情' }}</h1>
          <div class="sn-art__meta">
            <span>
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M3.5 9.5h17M8 3.5v3M16 3.5v3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
              {{ ainfo?.create_time }}
            </span>
            <span>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.8 12S6.4 5.8 12 5.8 21.2 12 21.2 12 17.6 18.2 12 18.2 2.8 12 2.8 12Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
              <span class="num">{{ ainfo?.views }}</span>
            </span>
            <NuxtLink class="sn-art__back" :to="`/store/${id}/news`">返回列表</NuxtLink>
          </div>
        </header>

        <div class="sn-art__body" v-html="ainfo?.content || ainfo?.desc || ''" />

        <nav class="sn-pn">
          <NuxtLink v-if="hasPrev" class="sn-pn__item" :to="`/store/${id}/news?news-id=${prev.id}`">
            <span class="sn-pn__label">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
              上一篇
            </span>
            <span class="sn-pn__ttl">{{ prev.title }}</span>
          </NuxtLink>
          <span v-else class="sn-pn__item is-off">
            <span class="sn-pn__label">上一篇</span>
            <span class="sn-pn__ttl">没有了</span>
          </span>

          <NuxtLink v-if="hasNext" class="sn-pn__item is-next" :to="`/store/${id}/news?news-id=${next.id}`">
            <span class="sn-pn__label">
              下一篇
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            <span class="sn-pn__ttl">{{ next.title }}</span>
          </NuxtLink>
          <span v-else class="sn-pn__item is-next is-off">
            <span class="sn-pn__label">下一篇</span>
            <span class="sn-pn__ttl">没有了</span>
          </span>
        </nav>
      </article>
    </template>

    <!-- 列表 -->
    <template v-else>
      <section class="sn-card">
        <header class="sn-card__hd">
          <h2 class="u-section-title">店铺资讯</h2>
          <span class="sn-card__hint">共 {{ total }} 条</span>
        </header>

        <ul v-if="list.length" class="sn-list">
          <li v-for="n in list" :key="n.id" class="sn-item">
            <div class="sn-item__body">
              <h3 class="sn-item__ttl">
                <NuxtLink :to="`/store/${id}/news?news-id=${n.id}`" :title="n.title">{{ n.title }}</NuxtLink>
              </h3>
              <p v-if="n.desc" class="sn-item__desc">{{ n.desc }}</p>
              <div class="sn-item__meta">
                <span>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2" fill="none" stroke="currentColor" stroke-width="1.5" /><path d="M3.5 9.5h17M8 3.5v3M16 3.5v3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                  {{ String(n.create_time || '').slice(0, 10) }}
                </span>
                <span>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.8 12S6.4 5.8 12 5.8 21.2 12 21.2 12 17.6 18.2 12 18.2 2.8 12 2.8 12Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
                  <span class="num">{{ n.views }}</span>
                </span>
              </div>
            </div>
            <NuxtLink class="sn-item__go" :to="`/store/${id}/news?news-id=${n.id}`">
              阅读
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </NuxtLink>
          </li>
        </ul>

        <p v-else class="sn-empty">该店铺暂无资讯</p>

        <nav v-if="lastPage > 1" class="list_pagination">
          <ul class="pagination">
            <li :class="{ disabled: page <= 1 }"><a href="javascript:;" @click="go(page - 1)">上一页</a></li>
            <li v-for="p in pageList" :key="p" :class="{ active: p === page }"><a href="javascript:;" @click="go(p)">{{ p }}</a></li>
            <li :class="{ disabled: page >= lastPage }"><a href="javascript:;" @click="go(page + 1)">下一页</a></li>
          </ul>
        </nav>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff', storeSite: true })
const route = useRoute()
const router = useRouter()
const id = computed(() => Number(route.params.id))
const nid = computed(() => Number(route.query['news-id'] || 0))
const page = computed(() => Number(route.query.page || 1))

const { data } = await useAsyncData(
  () => `store-news-${id.value}-${nid.value}-${page.value}`,
  async () => {
    try {
      return await apiGet<any>('/api/webStore/news', { id: id.value, 'news-id': nid.value, page: page.value })
    } catch {
      return {}
    }
  }
)

const list = computed<any[]>(() => data.value?.list || [])
const ainfo = computed(() => (nid.value ? data.value?.ainfo : null))
const prev = computed(() => (isArticle(data.value?.prev) ? data.value.prev : null))
const next = computed(() => (isArticle(data.value?.next) ? data.value.next : null))
const hasPrev = computed(() => !!prev.value)
const hasNext = computed(() => !!next.value)
const total = computed(() => Number(data.value?.count ?? list.value.length))
const lastPage = computed(() => Number(data.value?.last_page || 1))

const pageList = computed<number[]>(() => {
  const last = lastPage.value
  const cur = page.value
  let start = Math.max(1, cur - 3)
  const end = Math.min(last, start + 6)
  start = Math.max(1, end - 6)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

function isArticle(v: any): boolean {
  return !!v && typeof v === 'object' && !!v.id
}
function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<style scoped>
.sn {
  min-width: 0;
  padding: 16px 0 30px;
}
.sn-card {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sn-card__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 8px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
}
.sn-card__hd .u-section-title {
  font-size: 18.5px;
  padding-left: 12px;
}
.sn-card__hd .u-section-title::before {
  width: 3px;
  height: 18px;
}
.sn-card__hint {
  margin-left: auto;
  color: var(--c-label);
  font-size: 13px;
}

/* ---------- 列表 ---------- */
.sn-list {
  margin: 0;
  padding: 0;
  list-style: none;
}
.sn-item {
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 20px 0;
  border-bottom: 1px solid var(--c-line-2);
}
.sn-item:last-child {
  border-bottom: 0;
}
.sn-item__body {
  flex: 1 1 auto;
  min-width: 0;
}
.sn-item__ttl {
  margin: 0 0 8px;
  font-size: 16.5px;
  font-weight: 700;
  line-height: 1.45;
}
.sn-item__ttl a {
  color: var(--c-ink);
  text-decoration: none;
  transition: color 0.18s ease;
}
.sn-item__ttl a:hover {
  color: var(--c-accent);
}
.sn-item__desc {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  margin: 0 0 10px;
  color: var(--c-muted);
  font-size: 14px;
  line-height: 1.7;
}
.sn-item__meta {
  display: flex;
  align-items: center;
  gap: 18px;
}
.sn-item__meta span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--c-label);
  font-size: 13px;
}
.sn-item__meta svg {
  width: 14px;
  height: 14px;
}
.sn-item__go {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 34px;
  padding: 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  color: var(--c-muted);
  font-size: 13.5px;
  text-decoration: none;
  transition: var(--ease);
}
.sn-item__go svg {
  width: 15px;
  height: 15px;
}
.sn-item__go:hover {
  border-color: var(--c-accent);
  background: var(--c-accent);
  color: #fff;
}
.sn-empty {
  margin: 0;
  padding: 70px 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}

/* ---------- 详情 ---------- */
.sn-art__hd {
  padding-bottom: 18px;
  margin-bottom: 22px;
  border-bottom: 1px solid var(--c-line-2);
}
.sn-art__ttl {
  margin: 0 0 14px;
  color: var(--c-ink);
  font-size: 24.5px;
  font-weight: 800;
  line-height: 1.45;
  letter-spacing: -0.01em;
}
.sn-art__meta {
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}
.sn-art__meta span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--c-label);
  font-size: 13px;
}
.sn-art__meta svg {
  width: 14px;
  height: 14px;
}
.sn-art__back {
  margin-left: auto;
  color: var(--c-accent);
  font-size: 13px;
  text-decoration: none;
}
.sn-art__back:hover {
  text-decoration: underline;
}
.sn-art__body {
  color: var(--c-muted);
  font-size: 15px;
  line-height: 2;
  word-break: break-word;
}
.sn-art__body :deep(img) {
  max-width: 100%;
  height: auto;
  border-radius: var(--r-sm);
}
.sn-art__body :deep(p) {
  margin: 0 0 14px;
}
.sn-art__body :deep(h2),
.sn-art__body :deep(h3) {
  color: var(--c-ink-2);
  margin: 22px 0 10px;
}
.sn-art__body :deep(table) {
  max-width: 100%;
  border-collapse: collapse;
}
.sn-art__body :deep(td),
.sn-art__body :deep(th) {
  border: 1px solid var(--c-line);
  padding: 6px 10px;
}

.sn-pn {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin-top: 30px;
  padding-top: 20px;
  border-top: 1px solid var(--c-line-2);
}
.sn-pn__item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 14px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  text-decoration: none;
  transition: var(--ease);
}
.sn-pn__item.is-next {
  text-align: right;
}
.sn-pn__item:not(.is-off):hover {
  border-color: var(--c-accent);
  background: var(--c-accent-soft);
}
.sn-pn__item.is-off {
  border-style: dashed;
  background: var(--c-card);
  cursor: default;
}
.sn-pn__label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--c-label);
  font-size: 12.5px;
}
.sn-pn__item.is-next .sn-pn__label {
  justify-content: flex-end;
}
.sn-pn__label svg {
  width: 14px;
  height: 14px;
}
.sn-pn__ttl {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: 14px;
}
.sn-pn__item.is-off .sn-pn__ttl {
  color: var(--c-label);
}

@media (max-width: 760px) {
  .sn-card {
    padding: 16px;
  }
  .sn-art__ttl {
    font-size: 19.5px;
  }
  .sn-item__go {
    display: none;
  }
  .sn-pn {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
