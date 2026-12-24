// useStoreDetail：店铺页共用的店铺基础信息读取（名称/Logo/简介/官网/关注态）。
// 页面壳（面包屑）与 StoreHeader 都调用它，Nuxt 按 key 去重，同一次渲染只发一次请求。
export async function useStoreDetail() {
  const route = useRoute()
  const id = computed(() => Number(route.params.id) || 0)

  const { data } = await useAsyncData(
    () => `store-detail-${id.value}`,
    () => apiGet<any>('/api/webStore/detail', { id: id.value }),
    { watch: [id] }
  )

  const info = computed<any>(() => data.value?.info || null)
  // cate：店铺自定义分类树（商户后台维护），店铺首页左栏「产品分类」用
  const cate = computed<any[]>(() => data.value?.cate || [])
  const isFollow = computed(() => !!data.value?.isFollow)

  // refreshStoreDetail：关注/取消关注后重新拉取，保证按钮与关注数同步
  async function refreshStoreDetail() {
    await refreshNuxtData(`store-detail-${id.value}`)
  }

  return { id, info, cate, isFollow, refreshStoreDetail }
}
