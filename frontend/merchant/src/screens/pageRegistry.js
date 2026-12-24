// 菜单 component → 真实业务页。未登记的菜单落到「建设中」占位页。
// 新增业务页时在这里登记（key = 后端 sp_seller_node.component）。
export const pageRegistry = {
  'index/home': () => import('@/views/home/index.vue'),
  'goods/index': () => import('@/views/goods/index.vue'),
  // store/site：店铺装修（三套官网模板选择 + 品牌素材/联系方式），menu 节点 id=292
  'store/site': () => import('@/views/store/site.vue')
}
