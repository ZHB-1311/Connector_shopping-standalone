<template>
  <div class="ad-page">
    <div class="ad-bar">
      <div class="container ad-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="ad-bar__sep">&gt;</span>
        <NuxtLink to="/promo">宣传栏</NuxtLink>
        <span class="ad-bar__sep">&gt;</span>
        <NuxtLink to="/promo/announcements">商城公告</NuxtLink>
        <span class="ad-bar__sep">&gt;</span>
        <span class="ad-bar__cur">正文</span>
      </div>
    </div>

    <div class="container ad-wrap">
      <article v-if="status === 'ok'" class="ad-sec">
        <header class="ad-hd">
          <span v-if="item.is_top" class="ad-top">置顶</span>
          <h1 class="ad-ttl">{{ item.title }}</h1>
          <p class="ad-meta">
            <span>发布时间：{{ item.create_time }}</span>
          </p>
        </header>

        <div v-if="item.content" class="ad-body" v-html="item.content" />
        <p v-else class="ad-empty-body">暂无内容</p>

        <footer class="ad-foot">
          <button class="ad-back" type="button" @click="goBack">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5.5 8 12l7 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            返回公告列表
          </button>
        </footer>
      </article>

      <div v-else-if="status === 'loading'" class="ad-sec ad-state" aria-busy="true">
        <span class="ad-spinner" />
        <p>公告加载中…</p>
      </div>

      <div v-else-if="status === 'missing'" class="ad-sec ad-state">
        <p>公告不存在或已删除</p>
        <NuxtLink class="ad-state__btn" to="/promo/announcements">返回公告列表</NuxtLink>
      </div>

      <div v-else class="ad-sec ad-state">
        <p>公告加载失败，请稍后重试</p>
        <button class="ad-state__btn" type="button" @click="load">重新加载</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

const route = useRoute()
const router = useRouter()
const id = Math.max(1, Number(route.params.id || 0))

const item = ref<any>(null)
const status = ref<'loading' | 'ok' | 'missing' | 'error'>('loading')

async function load() {
  status.value = 'loading'
  try {
    item.value = await apiGet('/api/webAnnouncement/detail', { id })
    status.value = 'ok'
  } catch (e: any) {
    const code = Number(e?.code || 0)
    if (code === 401) {
      await navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
      return
    }
    item.value = null
    status.value = code === -1 ? 'missing' : 'error'
  }
}
await load()

useHead(() => ({
  title: item.value?.title ? `${item.value.title} - 商城公告 - 电子元器件之家` : '商城公告 - 电子元器件之家'
}))

function goBack() {
  const back = Number(route.query.back || 0)
  if (import.meta.client && window.history.length > 1) {
    router.back()
    return
  }
  router.push('/promo/announcements' + (back > 0 ? `?page=${back}` : ''))
}
</script>

<style scoped>
.ad-page {
  padding-bottom: 56px;
  background: var(--c-bg);
}

/* ---------- 面包屑 ---------- */
.ad-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.ad-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.ad-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.ad-bar__in a:hover {
  color: var(--c-accent);
}
.ad-bar__sep {
  color: var(--c-line);
}
.ad-bar__cur {
  color: var(--c-muted);
}

.ad-wrap {
  margin-top: 20px;
}

.ad-sec {
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}

/* ---------- 头部 ---------- */
.ad-hd {
  padding: 28px 32px 20px;
  border-bottom: 1px solid var(--c-line-2);
}
.ad-top {
  display: inline-block;
  margin-bottom: 10px;
  padding: 1px 8px;
  border-radius: var(--r-xs);
  background: var(--c-accent);
  color: #fff;
  font-size: 12px;
  font-weight: 700;
}
.ad-ttl {
  margin: 0;
  color: var(--c-ink);
  font-size: 24.5px;
  font-weight: 800;
  line-height: 1.45;
  letter-spacing: -0.01em;
  word-break: break-word;
}
.ad-meta {
  margin: 10px 0 0;
  color: var(--c-label);
  font-family: var(--font-mono);
  font-size: 13px;
}

/* ---------- 正文 ---------- */
.ad-body {
  padding: 24px 32px 8px;
  color: var(--c-muted);
  font-size: 15.5px;
  line-height: 1.9;
  word-break: break-word;
}
.ad-body :deep(h1),
.ad-body :deep(h2),
.ad-body :deep(h3),
.ad-body :deep(h4),
.ad-body :deep(h5),
.ad-body :deep(h6) {
  margin: 24px 0 12px;
  color: var(--c-ink);
  font-weight: 700;
  line-height: 1.45;
}
.ad-body :deep(h1) { font-size: 22.5px; }
.ad-body :deep(h2) { font-size: 19.5px; }
.ad-body :deep(h3) { font-size: 17.5px; }
.ad-body :deep(h4),
.ad-body :deep(h5),
.ad-body :deep(h6) { font-size: 15.5px; }
.ad-body :deep(p) {
  margin: 0 0 14px;
}
.ad-body :deep(ul),
.ad-body :deep(ol) {
  margin: 0 0 14px;
  padding-left: 22px;
}
.ad-body :deep(li) {
  margin: 4px 0;
}
.ad-body :deep(blockquote) {
  margin: 0 0 14px;
  padding: 10px 16px;
  border-left: 3px solid var(--c-accent-light);
  background: var(--c-bg);
  color: var(--c-muted);
}
.ad-body :deep(a) {
  color: var(--c-accent);
  text-decoration: underline;
  text-underline-offset: 3px;
}
.ad-body :deep(a:hover) {
  color: var(--c-accent-dark);
}
.ad-body :deep(hr) {
  height: 1px;
  margin: 20px 0;
  border: 0;
  background: var(--c-line-2);
}
.ad-body :deep(strong),
.ad-body :deep(b) {
  color: var(--c-ink);
  font-weight: 700;
}
/* 正文图片：宽高自适应内容区，服务端已做地址白名单与事件属性清洗 */
.ad-body :deep(img) {
  display: block;
  max-width: 100%;
  height: auto;
  margin: 12px 0;
  border-radius: var(--r-xs);
}
.ad-empty-body {
  margin: 0;
  padding: 40px 32px;
  color: var(--c-label);
  font-size: 14.5px;
}

/* ---------- 返回 ---------- */
.ad-foot {
  padding: 16px 32px 28px;
}
.ad-back {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 38px;
  padding: 0 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 14px;
  cursor: pointer;
  transition: var(--ease);
}
.ad-back svg {
  width: 15px;
  height: 15px;
}
.ad-back:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}

/* ---------- 状态 ---------- */
.ad-state {
  padding: 72px 24px;
  color: var(--c-label);
  font-size: 14.5px;
  text-align: center;
}
.ad-state p {
  margin: 0 0 14px;
}
.ad-state__btn {
  display: inline-block;
  height: 36px;
  padding: 0 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-card);
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13.5px;
  line-height: 34px;
  text-decoration: none;
  cursor: pointer;
  transition: var(--ease);
}
.ad-state__btn:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}
.ad-spinner {
  display: inline-block;
  width: 22px;
  height: 22px;
  margin-bottom: 10px;
  border: 2px solid var(--c-line-2);
  border-top-color: var(--c-accent);
  border-radius: 50%;
  animation: ad-spin 0.8s linear infinite;
}
@keyframes ad-spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 760px) {
  .ad-hd,
  .ad-body,
  .ad-foot,
  .ad-empty-body {
    padding-left: 18px;
    padding-right: 18px;
  }
  .ad-ttl {
    font-size: 20.5px;
  }
}
</style>
