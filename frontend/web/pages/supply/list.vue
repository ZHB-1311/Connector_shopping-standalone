<template>
  <div class="sl-page">
    <div class="sl-bar">
      <div class="container sl-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span>&gt;</span>
        <span class="sl-bar__cur">供应列表</span>
      </div>
    </div>

    <div class="container">
      <header class="sl-hero">
        <div>
          <h1 class="sl-hero__ttl">供应信息</h1>
          <p class="sl-hero__sub">供应商现货与报价信息（原「供应」模块）</p>
        </div>
        <form class="sl-srh" @submit.prevent="load">
          <input v-model.trim="keyword" type="text" placeholder="搜索供应标题" />
          <button type="submit">搜索</button>
        </form>
      </header>

      <div class="sl-layout">
        <aside class="sl-side">
          <h2 class="sl-side__ttl">分类</h2>
          <ul class="sl-cates">
            <li>
              <button class="sl-cate" :class="{ 'is-on': !cid }" type="button" @click="pickCate(0)">全部</button>
            </li>
            <li v-for="c in parentCates" :key="c.id">
              <button class="sl-cate" :class="{ 'is-on': Number(cid) === Number(c.id) }" type="button" @click="pickCate(c.id)">
                {{ cateName(c.name) }}
              </button>
            </li>
          </ul>
        </aside>

        <main class="sl-main">
          <div v-if="error" class="sl-error">加载失败，请稍后重试</div>
          <ul v-else-if="list.length" class="sl-list">
            <li v-for="p in list" :key="p.id" class="sl-item">
              <NuxtLink class="sl-item__ttl" :to="`/supply/${p.id}`">{{ p.title }}</NuxtLink>
              <p class="sl-item__meta">
                <span class="sl-price">{{ Number(p.price) > 0 ? `${p.price}/${p.unit || '件'}` : '面议' }}</span>
                <span>{{ (p.ctime || '').slice(0, 10) }}</span>
                <span>{{ p.province || '--' }}</span>
              </p>
              <NuxtLink class="sl-item__go" :to="`/supply/${p.id}`">查看详情</NuxtLink>
            </li>
          </ul>
          <div v-else class="sl-empty">{{ loading ? '加载中…' : '暂无供应信息' }}</div>

          <footer v-if="lastPage > 1" class="sl-pager">
            <Pagination :page="page" :last-page="lastPage" @change="go" />
          </footer>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { apiGet } from '~/composables/useApi'

const route = useRoute()
const router = useRouter()
const list = ref<any[]>([])
const parentCates = ref<any[]>([])
// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()
const lastPage = ref(1)
const loading = ref(false)
const error = ref(false)
const keyword = ref(String(route.query.keyword || ''))
const cid = computed(() => Number(route.query.cid || 0))
const page = computed(() => Math.max(1, Number(route.query.page || 1)))

async function load() {
  loading.value = true
  error.value = false
  try {
    const d: any = await apiGet('/api/webSupply/index', {
      page: page.value,
      limit: 20,
      cid: cid.value || undefined,
      keyword: keyword.value || undefined
    })
    list.value = d.list?.data || []
    lastPage.value = d.list?.last_page || 1
    parentCates.value = d.parentCategories || []
  } catch {
    error.value = true
    list.value = []
  } finally {
    loading.value = false
  }
}

function pickCate(id: number) {
  router.push({ path: '/supply/list', query: { ...route.query, cid: id || undefined, page: 1 } })
}
function go(p: number) {
  if (p < 1 || p > lastPage.value) return
  router.push({ query: { ...route.query, page: p } })
}

useHead({ title: '供应信息 - 电子元器件之家' })
await load()
watch(() => route.query, load)
</script>

<style scoped>
.sl-page {
  padding-bottom: 44px;
  background: var(--c-bg);
}
.sl-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.sl-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.sl-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.sl-bar__in a:hover {
  color: var(--c-accent);
}
.sl-bar__cur {
  color: var(--c-muted);
}
.sl-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin: 16px 0;
  padding: 22px 26px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sl-hero__ttl {
  margin: 0 0 6px;
  color: var(--c-ink);
  font-size: 24.5px;
  font-weight: 800;
}
.sl-hero__sub {
  margin: 0;
  color: var(--c-muted);
  font-size: 14px;
}
.sl-srh {
  display: flex;
  align-items: center;
  height: 40px;
  padding: 0 4px 0 14px;
  border: 1.5px solid var(--c-line);
  border-radius: var(--r-pill);
  background: var(--c-card);
}
.sl-srh:focus-within {
  border-color: var(--c-accent);
}
.sl-srh input {
  width: 240px;
  height: 100%;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--c-ink);
  font-family: inherit;
  font-size: 14px;
}
.sl-srh button {
  height: 32px;
  padding: 0 18px;
  border: 0;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 13.5px;
  cursor: pointer;
}
.sl-layout {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}
.sl-side {
  flex: 0 0 220px;
  padding: 16px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sl-side__ttl {
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 14.5px;
  font-weight: 700;
}
.sl-cates {
  margin: 0;
  padding: 0;
  list-style: none;
}
.sl-cate {
  display: block;
  width: 100%;
  padding: 7px 10px;
  border: 0;
  border-radius: var(--r-sm);
  background: transparent;
  color: var(--c-muted);
  font-family: inherit;
  font-size: 13.5px;
  text-align: left;
  cursor: pointer;
}
.sl-cate:hover {
  background: var(--c-bg);
  color: var(--c-accent);
}
.sl-cate.is-on {
  background: var(--c-accent);
  color: #fff;
  font-weight: 600;
}
.sl-main {
  flex: 1 1 auto;
  min-width: 0;
}
.sl-list {
  margin: 0;
  padding: 0;
  list-style: none;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sl-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px 20px;
  border-bottom: 1px dashed var(--c-line-2);
}
.sl-item:last-child {
  border-bottom: 0;
}
.sl-item__ttl {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}
.sl-item__ttl:hover {
  color: var(--c-accent);
}
.sl-item__meta {
  display: flex;
  gap: 14px;
  flex: 0 0 auto;
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
}
.sl-price {
  color: var(--c-price);
  font-weight: 700;
}
.sl-item__go {
  flex: 0 0 auto;
  padding: 6px 16px;
  border: 1px solid var(--c-accent);
  border-radius: var(--r-pill);
  color: var(--c-accent);
  font-size: 13px;
  text-decoration: none;
}
.sl-item__go:hover {
  background: var(--c-accent);
  color: #fff;
}
.sl-empty,
.sl-error {
  padding: 70px 20px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}
.sl-pager {
  display: flex;
  justify-content: center;
  margin-top: 22px;
}
@media (max-width: 900px) {
  .sl-layout {
    flex-direction: column;
  }
  .sl-side {
    width: 100%;
    flex-basis: auto;
  }
  .sl-item {
    flex-wrap: wrap;
  }
}
</style>
