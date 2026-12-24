<template>
  <div class="jn-page">
    <div class="container">
      <!-- 分类筛选（旧站 journal/index.html 结构） -->
      <nav class="journal-filter-nav" aria-label="期刊分类筛选">
        <h2 class="journal-title__text">期刊分类</h2>
        <div class="clear"></div>
        <div class="journal-filter-container">
          <ul class="journal-filter-list">
            <li class="journal-filter-item" :class="{ 'journal-filter-item--active': cid < 1 }">
              <NuxtLink to="/journal" class="journal-filter-link" title="全部期刊">全部 ({{ zs }}) </NuxtLink>
            </li>
            <li
              v-for="c in clist"
              :key="c.id"
              class="journal-filter-item"
              :class="{ 'journal-filter-item--active': Number(c.id) === cid }"
              :data-num="c.count"
            >
              <NuxtLink :to="`/journal?cid=${c.id}`" class="journal-filter-link" :title="`${c.name} (${c.count})`">{{ c.name }}  ({{ c.count }}) </NuxtLink>
            </li>
          </ul>
        </div>
      </nav>

      <!-- 期刊推荐 -->
      <section class="journal-recommendations">
        <template v-if="cid > 0">
          <div class="header-jour-two">
            <div class="header-jour-cont-two">
              <span> {{ name }}<b>({{ ocount }})</b> </span>
              <NuxtLink to="/journal/all" class="journal-view-all">全部海报</NuxtLink>
            </div>
            <ul>
              <li v-for="c in conlist" :key="c.id" :class="{ cur: Number(c.id) === cid }">
                <NuxtLink :to="`/journal?cid=${c.id}`" :title="c.name">{{ c.name }} ({{ c.count }}) </NuxtLink>
              </li>
            </ul>
          </div>
          <div class="clear"></div>
        </template>
        <div v-else class="header-jour">
          <div class="header-jour-cont">
            <span> 全部期刊 </span>
            <NuxtLink to="/journal/all" class="journal-view-all">全部海报</NuxtLink>
          </div>
        </div>

        <ul class="journal-grid">
          <li v-for="(l, key) in list" :key="l.id" class="journal-card" :class="{ 'journal-card--last-in-row': (key + 1) % 7 === 0 }">
            <NuxtLink :to="`/journal/${l.id}`" class="journal-card__link">
              <figure class="journal-card__figure" :class="{ loaded: loadedIds.has(l.pic) }">
                <div class="journal-card__image-container">
                  <img :src="l.pic" :alt="`${l.name}封面`" loading="lazy" class="journal-card__image" width="220" height="300" @load="loadedIds.add(l.pic)" />
                  <div class="journal-card__loader">
                    <div class="journal-spinner"></div>
                  </div>
                </div>
                <figcaption class="journal-card__caption">
                  <h4 class="journal-card__title">{{ l.name }}({{ l.count }})</h4>
                  <p v-if="l.issn" class="journal-card__meta">ISSN: {{ l.issn }}</p>
                </figcaption>
              </figure>
            </NuxtLink>
            <span class="progress"></span>
          </li>
        </ul>
      </section>

      <div class="pc-more-goods" style="width: 100%">
        <ul v-if="lastPage > 1" class="pagination">
          <li v-if="page > 1"><a href="javascript:;" @click="go(1)">首页</a></li>
          <li v-if="page > 1"><a href="javascript:;" @click="go(page - 1)">上一页</a></li>
          <li v-for="p in pageList" :key="p" :class="{ active: p === page }">
            <a v-if="p !== page" href="javascript:;" @click="go(p)">{{ p }}</a>
            <span v-else>{{ p }}</span>
          </li>
          <li v-if="page < lastPage"><a href="javascript:;" @click="go(page + 1)">下一页</a></li>
          <li v-if="page < lastPage"><a href="javascript:;" @click="go(lastPage)">尾页</a></li>
        </ul>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff' })
usePageCss('journal', 'index')
const route = useRoute()
const router = useRouter()
const cid = computed(() => Number(route.query.cid || 0))
const page = computed(() => Number(route.query.page || 1))

const list = ref<any[]>([])
const clist = ref<any[]>([])
const conlist = ref<any[]>([])
const name = ref('')
const ocount = ref(0)
const zs = ref(0)
const lastPage = ref(1)
const loadedIds = reactive(new Set<string>())

const pageList = computed<number[]>(() => {
  const last = lastPage.value || 1
  const cur = page.value
  let start = Math.max(1, cur - 4)
  const end = Math.min(last, start + 8)
  start = Math.max(1, end - 8)
  const arr: number[] = []
  for (let i = start; i <= end; i++) arr.push(i)
  return arr
})

async function load() {
  try {
    const d = await apiGet<any>('/api/webJournal/index', { cid: cid.value, page: page.value })
    const p = d.list
    list.value = p?.data || []
    lastPage.value = p?.last_page || 1
    clist.value = d.clist || []
    conlist.value = d.conlist || []
    name.value = d.name || ''
    ocount.value = d.ocount || 0
    zs.value = d.zs || 0
  } catch {
    list.value = []
  }
}

function go(p: number) {
  if (p < 1 || p > (lastPage.value || 1)) return
  router.push({ query: { ...route.query, page: p } })
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

useHead({ title: '期刊分类' })
await load()
watch(() => route.query, load)

/* SSR 渲染的封面图可能在 hydration 前已加载完（@load 不会触发），这里补一遍检测 */
onMounted(() => {
  document.querySelectorAll<HTMLImageElement>('.journal-card__image').forEach((img) => {
    const src = img.getAttribute('src') || ''
    if (img.complete && img.naturalWidth > 0 && src) loadedIds.add(src)
  })
})
</script>

<style scoped>
</style>
