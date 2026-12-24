<template>
  <div class="container sj">
    <section class="sj-card">
      <header class="sj-card__hd">
        <h2 class="u-section-title">店铺期刊</h2>
        <span class="sj-card__hint">共 {{ total }} 期</span>
      </header>

      <ul v-if="list.length" class="sj-list">
        <li v-for="j in list" :key="j.id" class="sj-item">
          <NuxtLink class="sj-item__link" :to="`/journal/${j.id}`" target="_blank">
            <span class="sj-item__pic">
              <img v-if="j.pic && !imgFail[j.id]" :src="j.pic" :alt="j.name" loading="lazy" @error="imgFail[j.id] = true" />
              <span v-else class="sj-item__ph">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h8l4 4v13h-12z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M14.5 3.5v4h4M9.5 12.5h5M9.5 16h3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
              </span>
            </span>
            <span class="sj-item__body">
              <span class="sj-item__name" :title="j.name">{{ j.name }}</span>
              <span class="sj-item__meta">
                <span v-if="j.count" class="sj-item__cnt"><b class="num">{{ j.count }}</b> 家企业</span>
                <span class="sj-item__go">
                  查看
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
              </span>
            </span>
          </NuxtLink>
        </li>
      </ul>

      <p v-else class="sj-empty">该店铺暂无期刊</p>

      <nav v-if="lastPage > 1" class="list_pagination">
        <ul class="pagination">
          <li :class="{ disabled: page <= 1 }"><a href="javascript:;" @click="go(page - 1)">上一页</a></li>
          <li v-for="p in pageList" :key="p" :class="{ active: p === page }"><a href="javascript:;" @click="go(p)">{{ p }}</a></li>
          <li :class="{ disabled: page >= lastPage }"><a href="javascript:;" @click="go(page + 1)">下一页</a></li>
        </ul>
      </nav>
    </section>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff', storeSite: true })
const route = useRoute()
const router = useRouter()
const id = computed(() => Number(route.params.id))
const page = computed(() => Number(route.query.page || 1))

const list = ref<any[]>([])
const lastPage = ref(1)
const total = ref(0)
const imgFail = ref<Record<number, boolean>>({})

const pageList = computed<number[]>(() => {
  const last = lastPage.value || 1
  const cur = page.value
  let start = Math.max(1, cur - 3)
  const end = Math.min(last, start + 6)
  start = Math.max(1, end - 6)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

async function load() {
  try {
    const d = await apiGet<any>('/api/webStore/journal', { id: id.value, page: page.value })
    const p = d.list
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
    total.value = p?.total ?? list.value.length
  } catch {
    list.value = []
    total.value = 0
  }
}

function go(p: number) {
  if (p < 1 || p > (lastPage.value || 1)) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

await load()
watch(() => route.query, load)
</script>

<style scoped>
.sj {
  min-width: 0;
  padding: 16px 0 30px;
}
.sj-card {
  padding: 22px 24px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.sj-card__hd {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--c-line-2);
}
.sj-card__hd .u-section-title {
  font-size: 18.5px;
  padding-left: 12px;
}
.sj-card__hd .u-section-title::before {
  width: 3px;
  height: 18px;
}
.sj-card__hint {
  margin-left: auto;
  color: var(--c-label);
  font-size: 13px;
}

.sj-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
  gap: 16px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.sj-item__link {
  display: flex;
  flex-direction: column;
  height: 100%;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  overflow: hidden;
  text-decoration: none;
  transition: var(--ease);
}
.sj-item__link:hover {
  border-color: var(--c-accent);
  box-shadow: var(--sh-soft-hover);
  transform: translateY(-2px);
}
.sj-item__pic {
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 3 / 4;
  background: var(--c-bg);
  overflow: hidden;
}
.sj-item__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.4s ease;
}
.sj-item__link:hover .sj-item__pic img {
  transform: scale(1.04);
}
.sj-item__ph {
  display: inline-flex;
  width: 34px;
  height: 34px;
  color: var(--c-label);
  opacity: 0.45;
}
.sj-item__ph svg {
  width: 100%;
  height: 100%;
}
.sj-item__body {
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1 1 auto;
  padding: 12px 14px 14px;
}
.sj-item__name {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 40px;
  color: var(--c-ink);
  font-size: 14px;
  font-weight: 600;
  line-height: 1.5;
}
.sj-item__meta {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: auto;
  padding-top: 9px;
  border-top: 1px dashed var(--c-line-2);
}
.sj-item__cnt {
  color: var(--c-label);
  font-size: 12px;
}
.sj-item__cnt b {
  color: var(--c-accent);
}
.sj-item__go {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  margin-left: auto;
  color: var(--c-label);
  font-size: 12.5px;
  transition: var(--ease);
}
.sj-item__go svg {
  width: 13px;
  height: 13px;
}
.sj-item__link:hover .sj-item__go {
  color: var(--c-accent);
}

.sj-empty {
  margin: 0;
  padding: 70px 0;
  color: var(--c-label);
  font-size: 14px;
  text-align: center;
}

@media (max-width: 760px) {
  .sj-card {
    padding: 16px;
  }
  .sj-list {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
}
</style>
