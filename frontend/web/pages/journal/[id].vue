<template>
  <div class="jv-page">
    <JournalInfo
      v-if="info"
      :info="info"
      :crumbs="crumbs"
      :ord="ord"
      :clist="clist"
      :zs="zs"
      @sort="toggleSort"
    />
    <div v-else class="jv-loading">加载中…</div>
  </div>
</template>

<script setup lang="ts">
// 品牌专区/行业期刊仅 管理员(group_id=1)/运维(2) 可见
definePageMeta({ middleware: 'staff' })
usePageCss('journal', 'index')
const route = useRoute()
const router = useRouter()
const id = computed(() => Number(route.params.id))
const ord = computed(() => String(route.query.ord || 'new'))

const info = ref<any>(null)
const cate = ref<any>(null)
const clist = ref<any[]>([])
const zs = ref(0)

const crumbs = computed<Array<{ label: string; to?: string }>>(() => {
  const arr: Array<{ label: string; to?: string }> = [
    { label: '首页', to: '/' },
    { label: '期刊', to: '/journal' }
  ]
  if (cate.value?.id > 0) arr.push({ label: cate.value.name, to: `/journal?cid=${cate.value.id}` })
  arr.push({ label: info.value?.name || '期刊' })
  return arr
})

async function load() {
  try {
    const d = await apiGet<any>('/api/webJournal/info', { id: id.value, ord: ord.value })
    info.value = d.info
    cate.value = d.cate
    clist.value = d.clist || []
    zs.value = d.zs || 0
  } catch {
    info.value = null
  }
}
function toggleSort() {
  router.push({ query: { ...route.query, ord: ord.value === 'old' ? 'new' : 'old' } })
}

useHead(() => ({ title: info.value?.name || '期刊' }))
await load()
watch([id, ord], load)
</script>

<style scoped>
.jv-page {
  min-height: 60vh;
  background: #f9f9f9;
}
.jv-loading {
  padding: 120px 0;
  color: #999;
  text-align: center;
}
</style>
