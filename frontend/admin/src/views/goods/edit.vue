<template>
  <!-- 商品新增/编辑整页：作为后台顶部页签打开，切到别的页签再回来靠 layout 的 keep-alive 保住数据 -->
  <div class="goods-edit-route">
    <!-- key 用 reloadKey：取消/保存后关掉页签，下次再进同一商品时强制重挂编辑器，避免复用旧表单 -->
    <GoodsEditor :key="reloadKey" :row="row" :latest-glm="latestGlm" :cate-version="cateVersion" @close="onEditorClose" />
  </div>
</template>

<script setup>
// defineOptions：固定组件名，供 layout 的 keep-alive include 按名字缓存这个路由页
defineOptions({ name: 'GoodsEditRoute' })
// ref：保存 reloadKey 与分类版本号；computed：从路由取 id 与盖楼码；onActivated/生命周期：缓存页激活与跨标签页同步
import { ref, computed, onActivated, onMounted, onBeforeUnmount } from 'vue'
// useRoute 取查询参数，useRouter 负责跳转
import { useRoute, useRouter } from 'vue-router'
// closeTab：把本页对应的顶部页签一起关掉，不留残页签；consumeClosed：判断本页上次是否被关过
import { closeTab, consumeClosed } from '@/composables/useTabClose'
// 编辑器主体：字段表单 + PIN 位 + 图片附件
import GoodsEditor from './components/GoodsEditor.vue'

// route/router：页面上下文与跳转能力
const route = useRoute()
const router = useRouter()

// row：带 id 时是编辑，没带是新增；用 computed 让同一页签改 query 时编辑器能重新加载
const row = computed(() => {
  // 取查询参数 id，空串当 0
  const id = Number(route.query.id) || 0
  // 新增时传 null，编辑时传只含 id 的对象（编辑器自己按 id 拉详情）
  return id ? { id } : null
})

// latestGlm：商品列表带过来的「最新盖楼码」，仅用于页头展示；直达链接没有就是空
const latestGlm = computed(() => String(route.query.glm || ''))

// reloadKey：编辑器实例的 key，自增一次就让 GoodsEditor 重新挂载（重新拉详情）
const reloadKey = ref(0)
// cateVersion：分类版本号；分类页新增/改分类后会更新 localStorage，这里在页面激活时同步给编辑器
const cateVersion = ref(Number(localStorage.getItem('admin_cate_version') || 0))
// syncCateVersion：读取 localStorage 里的分类版本号；只要变大就通知编辑器刷新分类下拉
function syncCateVersion() {
  // 从 localStorage 取最新版本号；没有记录时按 0 处理
  const latest = Number(localStorage.getItem('admin_cate_version') || 0)
  // 只有版本号变大才写回，避免重复触发编辑器里的监听
  if (latest > cateVersion.value) cateVersion.value = latest
}

// onEditorClose：编辑器「取消」或保存成功时触发——先关掉自己的页签，再回到商品管理
function onEditorClose() {
  // 关掉当前编辑页签（PageTabs 会同时记下「这个页面被关过」）
  closeTab(route.fullPath)
  // 回商品管理；该页没有缓存，进入即重新拉列表
  router.push('/goods/index')
}

// onActivated：keep-alive 页面被重新激活时触发（首次挂载后也会触发一次）
onActivated(() => {
  // 同一切页签切回来时先同步分类版本号
  syncCateVersion()
  // 只有「上次这个页签被关过」才丢弃旧表单；单纯切页签回来要保留未保存内容
  if (!consumeClosed(route.fullPath)) return
  // 自增 key 让编辑器重新挂载，onMounted 里会重新拉一次商品详情
  reloadKey.value += 1
})
// onPageVisible：从别的浏览器标签页切回来时触发 visibilitychange，补一次分类版本同步
function onPageVisible() {
  // 只有页面重新可见才检查，隐藏时不做无谓操作
  if (document.visibilityState === 'visible') syncCateVersion()
}
// onStorageChange：同一浏览器另一个标签页写 localStorage 时会触发 storage 事件
function onStorageChange(e) {
  // 只关心分类版本号这个键，其它 localStorage 变化直接忽略
  if (e.key !== 'admin_cate_version') return
  // 值来自另一个标签页，直接同步版本号
  syncCateVersion()
}
onMounted(() => {
  // 挂载后监听标签页可见性变化，覆盖跨浏览器标签页新建分类的场景
  document.addEventListener('visibilitychange', onPageVisible)
  // 同时监听 storage，另一个标签页写完版本号后当前页能立刻知道
  window.addEventListener('storage', onStorageChange)
})
onBeforeUnmount(() => {
  // 页面卸载时移除可见性监听，避免内存泄漏
  document.removeEventListener('visibilitychange', onPageVisible)
  // 移除 storage 监听，避免后续页面收到旧回调
  window.removeEventListener('storage', onStorageChange)
})
</script>

<style scoped>
.goods-edit-route {
  /* 路由页内容区：撑满父级高度，让编辑器内部自己滚动 */
  height: 100%;
  min-height: 0;
  box-sizing: border-box;
}
</style>
