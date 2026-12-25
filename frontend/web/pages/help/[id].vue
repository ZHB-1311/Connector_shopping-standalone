<template>
  <div class="hp-page">
    <div class="container hp-wrap">
      <!-- 面包屑：首页 > 帮助中心 > 一级分类 > 当前内容 -->
      <nav class="hp-crumb" aria-label="面包屑">
        <NuxtLink to="/">首页</NuxtLink>
        <span class="hp-crumb__sep">&gt;</span>
        <NuxtLink to="/help">帮助中心</NuxtLink>
        <template v-if="group">
          <span class="hp-crumb__sep">&gt;</span>
          <NuxtLink :to="`/help/${group.id}`">{{ group.title }}</NuxtLink>
        </template>
        <template v-if="info">
          <span class="hp-crumb__sep">&gt;</span>
          <span class="hp-crumb__cur">{{ info.title }}</span>
        </template>
      </nav>

      <div class="hp-layout">
        <!-- 侧边导航：一级分类可折叠，二级内容点击进入详情 -->
        <aside class="hp-side">
          <h2 class="hp-side__title">帮助中心</h2>
          <nav class="hp-nav" aria-label="帮助分类">
            <div v-for="g in nav" :key="g.id" class="hp-group">
              <!-- 有子项的一级分类：点击只展开/收起，不跳转 -->
              <template v-if="g.children && g.children.length">
                <button
                  class="hp-group__head"
                  :class="{ 'is-active': groupId === g.id }"
                  type="button"
                  :aria-expanded="isOpen(g.id)"
                  @click="toggleGroup(g.id)"
                >
                  <span class="hp-group__name">{{ g.title }}</span>
                  <svg class="hp-group__arrow" :class="{ 'is-open': isOpen(g.id) }" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m7 10 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </button>
                <ul v-show="isOpen(g.id)" class="hp-group__list">
                  <li v-for="it in g.children" :key="it.id">
                    <NuxtLink class="hp-item" :class="{ 'is-active': currentId === it.id }" :to="`/help/${it.id}`">{{ it.title }}</NuxtLink>
                  </li>
                </ul>
              </template>
              <!-- 没有子项的一级分类本身就是内容，直接作为链接 -->
              <NuxtLink
                v-else
                class="hp-group__head hp-group__link"
                :class="{ 'is-active': currentId === g.id }"
                :to="`/help/${g.id}`"
              >
                <span class="hp-group__name">{{ g.title }}</span>
              </NuxtLink>
            </div>
            <p v-if="!nav.length" class="hp-nav__empty">暂无帮助分类</p>
          </nav>
        </aside>

        <!-- 右侧内容 -->
        <main class="hp-main">
          <article v-if="info" class="hp-article">
            <h1 class="hp-article__title">{{ info.title }}</h1>
            <div v-if="info.content" class="hp-article__body" v-html="info.content"></div>
            <p v-else class="hp-article__empty">暂无内容</p>

            <!-- 上下篇：同级内容之间切换 -->
            <nav v-if="prev || next" class="hp-pn" aria-label="上下篇">
              <NuxtLink v-if="prev" class="hp-pn__item" :to="`/help/${prev.id}`">
                <span class="hp-pn__label">上一篇</span>
                <span class="hp-pn__title">{{ prev.title }}</span>
              </NuxtLink>
              <span v-else class="hp-pn__item is-off">
                <span class="hp-pn__label">上一篇</span>
                <span class="hp-pn__title">没有了</span>
              </span>

              <NuxtLink v-if="next" class="hp-pn__item is-next" :to="`/help/${next.id}`">
                <span class="hp-pn__label">下一篇</span>
                <span class="hp-pn__title">{{ next.title }}</span>
              </NuxtLink>
              <span v-else class="hp-pn__item is-next is-off">
                <span class="hp-pn__label">下一篇</span>
                <span class="hp-pn__title">没有了</span>
              </span>
            </nav>
          </article>

          <!-- 内容不存在或接口异常时的空态 -->
          <div v-else class="hp-state">
            <p class="hp-state__title">内容不存在或已删除</p>
            <p class="hp-state__desc">请从左侧选择其他帮助内容。</p>
            <NuxtLink class="hp-state__btn" to="/help">返回帮助中心</NuxtLink>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 取当前路由，用于读取动态 id 参数
const route = useRoute()
// 从路由参数取帮助 id 并转数字，路由参数本身是字符串
const id = computed(() => Number(route.params.id))
// 取详情数据，SSR 首屏直接渲染，refresh 留给同页切换内容
const { data, refresh } = await useAsyncData(`help-${id.value}`, async () => {
  // 接口异常不能让整页报错，返回空对象走空态
  try {
    // 调帮助详情接口，id 为 sp_help 主键
    return await apiGet<any>('/api/help/detail', { id: id.value })
  } catch {
    // 返回空对象，模板显示内容不存在
    return {}
  }
})
// 当前帮助内容
const info = computed(() => data.value?.info || null)
// 所属一级分类，顶级内容为 null
const group = computed(() => data.value?.group || null)
// 当前内容的启用子项，用于一级分类自动跳到第一个子项
const children = computed<any[]>(() => data.value?.children || [])
// 侧边导航树
const nav = computed<any[]>(() => data.value?.nav || [])
// 上一篇
const prev = computed(() => data.value?.prev || null)
// 下一篇
const next = computed(() => data.value?.next || null)
// 当前高亮的内容 id
const currentId = computed(() => Number(info.value?.id || 0))
// 当前内容所属分类 id：子项取父级，顶级取自身
const groupId = computed(() => Number(info.value?.pid || 0) || Number(info.value?.id || 0))
// 展开状态：key 为一级分类 id，true 表示展开
const openMap = reactive<Record<number, boolean>>({})

// isOpen：判断某个分类是否展开，模板用来控制子菜单显示
function isOpen(gid: number): boolean {
  // 没记录过就视为收起
  return !!openMap[gid]
}

// toggleGroup：点分类标题时翻转展开状态；谁触发=用户点击，效果=子菜单显示/隐藏
function toggleGroup(gid: number) {
  // 取反当前状态并写回
  openMap[gid] = !openMap[gid]
}

// ensureGroupOpen：把当前内容所属的一级分类设为展开，避免刷新后看不到高亮项
function ensureGroupOpen() {
  // 子内容的 pid 就是一级分类 id
  const gid = Number(info.value?.pid || 0)
  // 只有子内容才需要展开父级
  if (gid > 0) openMap[gid] = true
}

// redirectIfGroup：访问的是一级分类且有子项、自身又没有内容时，跳到第一个子项
async function redirectIfGroup() {
  // 没有内容或没有子项就不用处理
  if (!info.value || !children.value.length) return
  // 分类本身写了内容就照常展示，不跳转
  if (info.value.content) return
  // 跳到第一个子项并替换当前历史记录
  await navigateTo(`/help/${children.value[0].id}`, { replace: true })
}

// 首次进入先把当前分类展开
ensureGroupOpen()
// 首次进入检查是否需要从分类跳到第一个子项
await redirectIfGroup()
// 同页切换内容时重新取数，避免仍显示上一条内容
watch(id, async () => {
  // 用新的 id 重新拉详情
  await refresh()
  // 新内容所属分类也要展开
  ensureGroupOpen()
  // 新内容如果是一级分类则继续跳第一个子项
  await redirectIfGroup()
})
// 页面标题：内容标题 + 帮助中心 + 站点名
useHead(() => ({ title: `${info.value?.title || '帮助中心'} - 帮助中心 - 电子元器件之家` }))
</script>

<style scoped>
/* ---------- 页面骨架 ---------- */
.hp-page {
  padding: 20px 0 56px;
  background: var(--c-bg);
  color: var(--c-ink-2);
}

/* ---------- 面包屑 ---------- */
.hp-crumb {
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
.hp-crumb a {
  flex: 0 0 auto;
  color: var(--c-muted);
  text-decoration: none;
  transition: color 0.2s ease;
}
.hp-crumb a:hover {
  color: var(--c-accent);
}
.hp-crumb__sep {
  flex: 0 0 auto;
  color: var(--c-line);
}
.hp-crumb__cur {
  overflow: hidden;
  color: var(--c-ink-2);
  text-overflow: ellipsis;
}

/* ---------- 两栏布局 ---------- */
.hp-layout {
  display: grid;
  grid-template-columns: 240px minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

/* ---------- 侧边导航 ---------- */
.hp-side {
  position: sticky;
  top: 20px;
  min-width: 0;
  padding: 18px 0 14px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.hp-side__title {
  margin: 0 0 10px;
  padding: 0 20px 14px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.hp-nav {
  display: flex;
  flex-direction: column;
}
.hp-nav__empty {
  margin: 0;
  padding: 10px 20px;
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.hp-group__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  width: 100%;
  padding: 10px 20px;
  border: 0;
  background: transparent;
  color: var(--c-ink-2);
  font-size: var(--fs-sm);
  font-weight: 600;
  text-align: left;
  text-decoration: none;
  cursor: pointer;
  transition: color 0.2s ease, background 0.2s ease;
}
.hp-group__head:hover {
  color: var(--c-accent);
}
.hp-group__head.is-active {
  color: var(--c-accent);
}
.hp-group__arrow {
  flex: 0 0 auto;
  width: 16px;
  height: 16px;
  color: var(--c-label);
  transition: transform 0.2s ease;
}
.hp-group__arrow.is-open {
  transform: rotate(180deg);
}
.hp-group__list {
  margin: 0;
  padding: 0 0 6px;
  list-style: none;
}
.hp-item {
  display: block;
  padding: 8px 20px 8px 34px;
  border-left: 3px solid transparent;
  color: var(--c-muted);
  font-size: var(--fs-xs);
  line-height: 1.5;
  text-decoration: none;
  transition: color 0.2s ease, background 0.2s ease, border-color 0.2s ease;
}
.hp-item:hover {
  color: var(--c-accent);
}
.hp-item.is-active {
  border-left-color: var(--c-accent);
  background: var(--c-accent-soft);
  color: var(--c-accent);
  font-weight: 600;
}

/* ---------- 内容卡 ---------- */
.hp-main {
  min-width: 0;
}
.hp-article {
  min-height: 520px;
  padding: 30px 34px 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.hp-article__title {
  margin: 0 0 22px;
  padding-bottom: 18px;
  border-bottom: 1px solid var(--c-line);
  color: var(--c-ink);
  font-size: var(--fs-lg);
  font-weight: 600;
  line-height: 1.45;
}
.hp-article__empty {
  margin: 0;
  padding: 40px 0;
  color: var(--c-label);
  font-size: var(--fs-sm);
  text-align: center;
}
.hp-article__body {
  color: var(--c-ink-2);
  font-size: var(--fs-sm);
  line-height: 1.95;
  word-break: break-word;
}
.hp-article__body :deep(p) {
  margin: 0 0 16px;
}
.hp-article__body :deep(img) {
  display: block;
  max-width: 100%;
  height: auto;
  margin: 10px 0;
  border-radius: var(--r-sm);
}
/* 后台「居中」按钮写在图片父级的 text-align 上；块级图片需左右 auto 才能真正居中 */
.hp-article__body :deep([style*="text-align: center"] img),
.hp-article__body :deep([align="center"] img) {
  margin-left: auto;
  margin-right: auto;
}
.hp-article__body :deep(h2),
.hp-article__body :deep(h3),
.hp-article__body :deep(h4) {
  margin: 26px 0 12px;
  color: var(--c-ink);
  font-weight: 700;
  line-height: 1.5;
}
.hp-article__body :deep(h2) {
  font-size: var(--fs-lg);
}
.hp-article__body :deep(h3) {
  font-size: var(--fs-md);
}
.hp-article__body :deep(a) {
  color: var(--c-accent);
  text-decoration: none;
}
.hp-article__body :deep(a:hover) {
  text-decoration: underline;
}
.hp-article__body :deep(ul),
.hp-article__body :deep(ol) {
  margin: 0 0 16px;
  padding-left: 24px;
}
.hp-article__body :deep(ul) {
  list-style: disc;
}
.hp-article__body :deep(ol) {
  list-style: decimal;
}
.hp-article__body :deep(li) {
  margin-bottom: 6px;
}
.hp-article__body :deep(blockquote) {
  margin: 0 0 16px;
  padding: 12px 18px;
  border-left: 3px solid var(--c-line);
  border-radius: var(--r-xs);
  background: var(--c-bg);
  color: var(--c-muted);
}
.hp-article__body :deep(table) {
  display: block;
  max-width: 100%;
  margin: 0 0 16px;
  overflow-x: auto;
  border-collapse: collapse;
}
.hp-article__body :deep(th),
.hp-article__body :deep(td) {
  padding: 8px 12px;
  border: 1px solid var(--c-line);
  font-size: var(--fs-xs);
}
.hp-article__body :deep(th) {
  background: var(--c-bg);
  color: var(--c-muted);
  font-weight: 600;
}
.hp-article__body :deep(pre) {
  padding: 14px 16px;
  overflow-x: auto;
  border-radius: var(--r-sm);
  background: var(--c-dark);
  color: var(--c-dark-ink);
  font-family: var(--font-mono);
  font-size: var(--fs-xs);
}
.hp-article__body :deep(code) {
  font-family: var(--font-mono);
  font-size: 0.94em;
}
.hp-article__body :deep(hr) {
  margin: 24px 0;
  border: 0;
  border-top: 1px solid var(--c-line);
}

/* ---------- 上下篇 ---------- */
.hp-pn {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin-top: 30px;
  padding-top: 18px;
  border-top: 1px solid var(--c-line-2);
}
.hp-pn__item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  padding: 12px 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  background: var(--c-card);
  text-decoration: none;
  transition: var(--ease);
}
.hp-pn__item.is-next {
  text-align: right;
}
.hp-pn__item:not(.is-off):hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
}
.hp-pn__item.is-off {
  border-style: dashed;
  cursor: default;
}
.hp-pn__label {
  color: var(--c-label);
  font-size: var(--fs-xs);
}
.hp-pn__title {
  display: -webkit-box;
  overflow: hidden;
  color: var(--c-ink-2);
  font-size: var(--fs-xs);
  line-height: 1.5;
  -webkit-line-clamp: 1;
  line-clamp: 1;
  -webkit-box-orient: vertical;
}
.hp-pn__item.is-off .hp-pn__title {
  color: var(--c-label);
}

/* ---------- 空态 ---------- */
.hp-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 90px 20px 100px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  text-align: center;
}
.hp-state__title {
  margin: 0 0 8px;
  color: var(--c-ink);
  font-size: var(--fs-md);
  font-weight: 700;
}
.hp-state__desc {
  margin: 0 0 22px;
  color: var(--c-muted);
  font-size: var(--fs-sm);
}
.hp-state__btn {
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
.hp-state__btn:hover {
  background: var(--c-accent-dark);
}

/* ---------- 响应式 ---------- */
@media (max-width: 960px) {
  .hp-layout {
    grid-template-columns: minmax(0, 1fr);
  }
  .hp-side {
    position: static;
  }
}
@media (max-width: 760px) {
  .hp-page {
    padding-top: 12px;
  }
  .hp-article {
    padding: 20px 16px;
  }
  .hp-article__title {
    font-size: var(--fs-md);
  }
  .hp-pn {
    grid-template-columns: minmax(0, 1fr);
  }
  .hp-pn__item.is-next {
    text-align: left;
  }
}
@media (prefers-reduced-motion: reduce) {
  .hp-crumb a,
  .hp-group__head,
  .hp-group__arrow,
  .hp-item,
  .hp-pn__item,
  .hp-state__btn {
    transition: none;
  }
}
</style>
