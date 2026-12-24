<template>
  <div class="ad-page">
    <div class="container">
      <!-- 面包屑：层级与旧版一致，便于用户回到分类 -->
      <nav class="ad-crumb" aria-label="面包屑">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="ad-crumb__sep">&gt;</span>
        <NuxtLink to="/article">新闻资讯</NuxtLink>
        <template v-if="cateinfo?.name">
          <span class="ad-crumb__sep">&gt;</span>
          <NuxtLink :to="`/article?cid=${cateinfo.id}`">{{ cateinfo.name }}</NuxtLink>
        </template>
        <template v-if="info?.title">
          <span class="ad-crumb__sep">&gt;</span>
          <span class="ad-crumb__cur">{{ info.title }}</span>
        </template>
      </nav>

      <!-- 文章不存在或接口异常时的空态 -->
      <div v-if="!info" class="ad-state">
        <p class="ad-state__title">文章不存在或已删除</p>
        <p class="ad-state__desc">可以回到资讯列表继续浏览。</p>
        <NuxtLink class="ad-state__btn" to="/article">返回新闻资讯</NuxtLink>
      </div>

      <div v-else class="ad-layout">
        <!-- 主栏：标题区、题图、正文与上下篇 -->
        <main class="ad-main">
          <article class="ad-article">
            <header class="ad-article__head">
              <div class="ad-article__meta">
                <NuxtLink v-if="cateinfo?.name" class="ad-article__cate" :to="`/article?cid=${cateinfo.id}`">{{ cateinfo.name }}</NuxtLink>
                <time v-if="info.create_time">{{ info.create_time }}</time>
                <span>阅读 <span class="num">{{ info.views }}</span></span>
              </div>
              <h1 class="ad-article__title">{{ info.title }}</h1>
              <div v-if="tags.length" class="ad-article__tags">
                <NuxtLink v-for="(t, i) in tags" :key="i" class="ad-tag" :to="`/article?word=${encodeURIComponent(t)}`"># {{ t }}</NuxtLink>
              </div>
            </header>

            <!-- 题图只取接口已有字段，失败时换占位图 -->
            <figure v-if="info.img" class="ad-article__cover">
              <img :src="cover" :alt="info.title" @error="coverFail = true" />
            </figure>

            <p v-if="info.desc" class="ad-article__lede">{{ info.desc }}</p>

            <div class="ad-article__body" v-html="info.content || ''"></div>

            <footer class="ad-article__foot">
              <NuxtLink class="ad-article__back" to="/article">返回资讯列表</NuxtLink>
            </footer>
          </article>

          <!-- 上一篇 / 下一篇：无数据时保留占位卡，位置不跳动 -->
          <nav class="ad-pn" aria-label="上下篇">
            <NuxtLink v-if="hasArticle(prev)" class="ad-pn__item" :to="`/article/${prev.id}`">
              <span class="ad-pn__label">上一篇</span>
              <span class="ad-pn__title">{{ prev.title }}</span>
            </NuxtLink>
            <span v-else class="ad-pn__item is-off">
              <span class="ad-pn__label">上一篇</span>
              <span class="ad-pn__title">没有了</span>
            </span>

            <NuxtLink v-if="hasArticle(next)" class="ad-pn__item is-next" :to="`/article/${next.id}`">
              <span class="ad-pn__label">下一篇</span>
              <span class="ad-pn__title">{{ next.title }}</span>
            </NuxtLink>
            <span v-else class="ad-pn__item is-next is-off">
              <span class="ad-pn__label">下一篇</span>
              <span class="ad-pn__title">没有了</span>
            </span>
          </nav>
        </main>

        <!-- 侧栏：热门文章、最新文章，桌面端随页面滚动吸附 -->
        <aside class="ad-side">
          <section class="ad-sideblock">
            <h2 class="ad-sideblock__title">热门文章</h2>
            <ol v-if="hotnews.length" class="ad-rank">
              <li v-for="(s, i) in hotnews.slice(0, 8)" :key="s.id" class="ad-rank__item">
                <span class="ad-rank__no" :class="{ 'is-top': i < 3 }">{{ i + 1 }}</span>
                <NuxtLink class="ad-rank__link" :to="`/article/${s.id}`" :title="s.title">{{ s.title }}</NuxtLink>
              </li>
            </ol>
            <p v-else class="ad-sideblock__empty">暂无数据</p>
          </section>

          <section class="ad-sideblock">
            <h2 class="ad-sideblock__title">最新文章</h2>
            <ol v-if="newnews.length" class="ad-latest">
              <li v-for="s in newnews.slice(0, 8)" :key="s.id" class="ad-latest__item">
                <NuxtLink class="ad-latest__link" :to="`/article/${s.id}`" :title="s.title">{{ s.title }}</NuxtLink>
              </li>
            </ol>
            <p v-else class="ad-sideblock__empty">暂无数据</p>
          </section>
        </aside>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 详情页只用站点设计令牌与自有类名，不再加载旧主题 news.css / gong.css
// 取当前路由，用于读取动态 id 参数
const route = useRoute()
// 从路由参数取文章 id 并转数字，路由参数本身是字符串
const id = computed(() => Number(route.params.id))
// 取详情数据，SSR 首屏直接渲染，刷新函数留给同页切换文章
const { data, refresh } = await useAsyncData(`article-${id.value}`, async () => {
  // 接口异常不能让整页报错，返回空对象走空态
  try {
    // 调详情接口，参数与旧版一致
    return await apiGet<any>('/api/article/detail', { id: id.value })
  } catch {
    // 返回空对象，模板显示文章不存在
    return {}
  }
})
// 文章正文数据
const info = computed(() => data.value?.info)
// 文章分类信息
const cateinfo = computed(() => data.value?.cateinfo)
// 上一篇数据，接口无数据时是字符串
const prev = computed(() => data.value?.prev)
// 下一篇数据，接口无数据时是字符串
const next = computed(() => data.value?.next)
// 热门文章列表
const hotnews = computed<any[]>(() => data.value?.hotnews || [])
// 最新文章列表
const newnews = computed<any[]>(() => data.value?.newnews || [])
// 标签数组，接口里可能是字符串或 null
const tags = computed<any[]>(() => {
  // 先从正文数据里取 tag 字段
  const t = info.value?.tag
  // 只有数组才渲染，并过滤掉空值
  return Array.isArray(t) ? t.filter(Boolean) : []
})
// 题图是否加载失败，失败后换占位图
const coverFail = ref(false)
// 占位图路径，接口没返回封面时使用
const noPic = '/statics/home/default/image/no-pic.jpg'
// 题图地址，失败后回退占位图
const cover = computed(() => (!coverFail.value && info.value?.img) || noPic)
// 判断上一篇或下一篇是否真有文章对象，避免把字符串「无」当链接
function hasArticle(v: any): boolean {
  // 必须是非空对象且带 id 才能生成详情页链接
  return !!v && typeof v === 'object' && !!v.id
}
// 页面标题沿用旧版，避免 SEO 波动
useHead(() => ({ title: `${info.value?.title || '文章'} - 电子元器件之家` }))
// 同页切换文章时重新取数，避免仍显示上一篇的正文
watch(id, async () => {
  // 切换文章时重置题图失败标记，让新封面有机会正常显示
  coverFail.value = false
  // 用新的 id 重新拉取详情数据
  await refresh()
})
</script>

<style scoped>
/* ---------- 页面骨架 ---------- */
.ad-page {
  padding: 20px 0 56px;
  background: var(--c-bg);
  color: var(--c-ink-2);
}

/* ---------- 面包屑 ---------- */
.ad-crumb {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  margin-bottom: 20px;
  padding: 0 16px;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  color: var(--c-label);
  font-size: var(--fs-xs);
  white-space: nowrap;
}
.ad-crumb a {
  flex: 0 0 auto;
  color: var(--c-muted);
  text-decoration: none;
  transition: color 0.2s ease;
}
.ad-crumb a:hover {
  color: var(--c-accent);
}
.ad-crumb__sep {
  flex: 0 0 auto;
  color: var(--c-line);
}
.ad-crumb__cur {
  overflow: hidden;
  color: var(--c-ink-2);
  text-overflow: ellipsis;
}

/* ---------- 两栏布局 ---------- */
.ad-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 24px;
  align-items: start;
}
.ad-main {
  min-width: 0;
}

/* ---------- 正文卡 ---------- */
.ad-article {
  padding: 32px 36px 28px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.ad-article__head {
  max-width: 760px;
  margin: 0 auto 22px;
}
.ad-article__meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.ad-article__meta .num {
  font-variant-numeric: tabular-nums;
}
.ad-article__cate {
  padding: 3px 12px;
  border-radius: var(--r-pill);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
  text-decoration: none;
  transition: var(--ease);
}
.ad-article__cate:hover {
  background: var(--c-accent);
  color: var(--c-card);
}
.ad-article__title {
  max-width: 760px;
  margin: 0;
  color: var(--c-ink);
  font-size: var(--fs-xl);
  font-weight: 700;
  line-height: 1.42;
  letter-spacing: -0.015em;
}
.ad-article__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 16px;
}
.ad-tag {
  padding: 3px 12px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-size: var(--fs-xs);
  text-decoration: none;
  transition: var(--ease);
}
.ad-tag:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ad-article__cover {
  overflow: hidden;
  max-width: 760px;
  margin: 0 auto 24px;
  border-radius: var(--r-md);
  background: var(--c-line-2);
}
.ad-article__cover img {
  display: block;
  width: 100%;
  max-height: 420px;
  object-fit: cover;
}
.ad-article__lede {
  max-width: 760px;
  margin: 0 auto 24px;
  padding: 14px 18px;
  border-left: 3px solid var(--c-accent);
  border-radius: var(--r-xs);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: var(--fs-sm);
  line-height: 1.85;
}
.ad-article__body {
  max-width: 760px;
  margin: 0 auto;
  color: var(--c-ink-2);
  font-size: var(--fs-sm);
  line-height: 2;
  word-break: break-word;
}
.ad-article__body :deep(p) {
  margin: 0 0 18px;
}
.ad-article__body :deep(img) {
  display: block;
  max-width: 100%;
  height: auto;
  margin: 10px 0;
  border-radius: var(--r-sm);
}
/* 后台「居中」按钮写在图片父级的 text-align 上；块级图片需左右 auto 才能真正居中 */
.ad-article__body :deep([style*="text-align: center"] img),
.ad-article__body :deep([align="center"] img) {
  margin-left: auto;
  margin-right: auto;
}
.ad-article__body :deep(h2),
.ad-article__body :deep(h3),
.ad-article__body :deep(h4) {
  margin: 28px 0 12px;
  color: var(--c-ink);
  font-weight: 700;
  line-height: 1.5;
}
.ad-article__body :deep(h2) {
  font-size: var(--fs-lg);
}
.ad-article__body :deep(h3) {
  font-size: var(--fs-md);
}
.ad-article__body :deep(a) {
  color: var(--c-accent);
  text-decoration: none;
}
.ad-article__body :deep(a:hover) {
  text-decoration: underline;
}
.ad-article__body :deep(ul),
.ad-article__body :deep(ol) {
  margin: 0 0 18px;
  padding-left: 24px;
}
.ad-article__body :deep(li) {
  margin-bottom: 6px;
}
.ad-article__body :deep(blockquote) {
  margin: 0 0 18px;
  padding: 12px 18px;
  border-left: 3px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-bg);
  color: var(--c-muted);
}
.ad-article__body :deep(table) {
  display: block;
  max-width: 100%;
  margin: 0 0 18px;
  overflow-x: auto;
  border-collapse: collapse;
}
.ad-article__body :deep(th),
.ad-article__body :deep(td) {
  padding: 8px 12px;
  border: 1px solid var(--c-line);
  font-size: var(--fs-xs);
}
.ad-article__body :deep(th) {
  background: var(--c-bg);
  color: var(--c-muted);
  font-weight: 600;
}
.ad-article__body :deep(pre) {
  padding: 14px 16px;
  overflow-x: auto;
  border-radius: var(--r-sm);
  background: var(--c-dark);
  color: var(--c-dark-ink);
  font-family: var(--font-mono);
  font-size: var(--fs-xs);
}
.ad-article__body :deep(code) {
  font-family: var(--font-mono);
  font-size: 0.94em;
}
.ad-article__body :deep(hr) {
  margin: 28px 0;
  border: 0;
  border-top: 1px solid var(--c-line);
}
.ad-article__foot {
  max-width: 760px;
  margin: 30px auto 0;
  padding-top: 18px;
  border-top: 1px solid var(--c-line-2);
}
.ad-article__back {
  display: inline-flex;
  align-items: center;
  color: var(--c-accent);
  font-size: var(--fs-sm);
  font-weight: 600;
  text-decoration: none;
  transition: color 0.2s ease;
}
.ad-article__back:hover {
  color: var(--c-accent-dark);
}

/* ---------- 上下篇 ---------- */
.ad-pn {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin-top: 16px;
}
.ad-pn__item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  padding: 16px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  text-decoration: none;
  transition: var(--ease);
}
.ad-pn__item.is-next {
  text-align: right;
}
.ad-pn__item:not(.is-off):hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
}
.ad-pn__item.is-off {
  border-style: dashed;
  cursor: default;
}
.ad-pn__label {
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.ad-pn__title {
  display: -webkit-box;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: var(--fs-sm);
  line-height: 1.5;
  -webkit-line-clamp: 1;
  line-clamp: 1;
  -webkit-box-orient: vertical;
}
.ad-pn__item.is-off .ad-pn__title {
  color: var(--c-label);
}

/* ---------- 侧栏 ---------- */
.ad-side {
  position: sticky;
  top: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}
.ad-sideblock {
  padding: 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
}
.ad-sideblock__title {
  margin: 0 0 14px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: var(--fs-sm);
  font-weight: 700;
}
.ad-sideblock__empty {
  margin: 0;
  color: var(--c-label);
  font-size: var(--fs-xs);
  text-align: center;
}
.ad-rank,
.ad-latest {
  margin: 0;
  padding: 0;
  list-style: none;
}
.ad-rank__item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 7px 0;
}
.ad-rank__no {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 22px;
  height: 22px;
  border-radius: var(--r-pill);
  background: var(--c-line-2);
  color: var(--c-muted);
  font-family: var(--font-mono);
  font-size: var(--fs-xs);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  line-height: 1;
}
.ad-rank__no.is-top {
  background: linear-gradient(135deg, var(--c-price-soft), var(--c-warn-soft));
  color: var(--c-price);
  font-weight: 700;
}
.ad-rank__link,
.ad-latest__link {
  display: -webkit-box;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  line-height: 1.6;
  text-decoration: none;
  transition: color 0.2s ease;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
}
.ad-rank__link:hover,
.ad-latest__link:hover {
  color: var(--c-accent);
}
.ad-latest__item {
  padding: 7px 0;
}
/* ---------- 空态 ---------- */
.ad-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 90px 20px 100px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-lg);
  background: var(--c-card);
  text-align: center;
}
.ad-state__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.ad-state__desc {
  margin: 0 0 22px;
  color: var(--c-muted);
  font-size: var(--fs-sm);
}
.ad-state__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 38px;
  padding: 0 24px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: var(--c-card);
  font-size: var(--fs-sm);
  font-weight: 600;
  text-decoration: none;
  transition: background 0.2s ease;
}
.ad-state__btn:hover {
  background: var(--c-accent-dark);
}

/* ---------- 响应式 ---------- */
@media (max-width: 1080px) {
  .ad-layout {
    grid-template-columns: minmax(0, 1fr);
  }
  .ad-side {
    position: static;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 760px) {
  .ad-page {
    padding-top: 12px;
  }
  .ad-article {
    padding: 20px 16px;
  }
  .ad-article__title {
    font-size: var(--fs-lg);
  }
  .ad-pn {
    grid-template-columns: minmax(0, 1fr);
  }
  .ad-pn__item.is-next {
    text-align: left;
  }
  .ad-side {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (prefers-reduced-motion: reduce) {
  .ad-crumb a,
  .ad-article__cate,
  .ad-tag,
  .ad-pn__item,
  .ad-state__btn {
    transition: none;
  }
}
</style>
