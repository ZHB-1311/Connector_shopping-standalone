<template>
  <div class="page-tabs">
    <el-tabs
      v-model="activePath"
      type="card"
      class="tabs"
      @tab-click="onTabClick"
      @tab-remove="onTabRemove"
    >
      <el-tab-pane
        v-for="t in tabs"
        :key="t.path"
        :name="t.path"
        :closable="t.path !== homePath || tabs.length > 1"
      >
        <template #label>
          <el-dropdown trigger="contextmenu" @command="(cmd) => onTabCommand(cmd, t)">
            <span class="tab-label" :title="t.title">{{ t.title }}</span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="closeOthers">关闭其他</el-dropdown-item>
                <el-dropdown-item command="closeAll">关闭全部</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </template>
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { registerTabCloser, markClosed } from '@/composables/useTabClose'

/**
 * 后台多页签导航（对齐 test 旧后台的页签跳转）：
 * - 走路由的页面自动开页签，可单个关闭（关闭后落到相邻页签）
 * - 「首页概览」固定保留不可关
 * - 页签上右键可「关闭其他 / 关闭全部」
 * - 页签持久化到 localStorage，刷新后恢复；恢复时会校验该页面是否仍然注册，
 *   无效页签直接丢弃（比如菜单变了 / 退出重登）
 */
const STORAGE_KEY = 'admin_tabs'
const HOME = '/dashboard'

const route = useRoute()
const router = useRouter()

const homePath = HOME
const activePath = ref(HOME)
const tabs = ref([])

function homeTab() {
  const title = router.resolve(HOME).meta?.title || '首页概览'
  return { path: HOME, title }
}

function ensureHome() {
  if (!tabs.value.some((t) => t.path === HOME)) tabs.value.unshift(homeTab())
}

function save() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(tabs.value))
  } catch (e) {
    /* 忽略存储异常 */
  }
}

function addTab(path, title) {
  if (!path || path === '/login' || !title) return
  if (!tabs.value.some((t) => t.path === path)) tabs.value.push({ path, title })
}

/* 先恢复上一次的页签，再做「跟随路由」的监听：
   监听是 immediate 的，会立刻 save() 一次，若放在恢复之前就会把已存的页签冲掉。
   恢复时只保留仍能解析到已注册路由的页签（菜单变了 / 换账号后自动丢弃）。 */
function restore() {
  let list = []
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (raw) {
      const parsed = JSON.parse(raw)
      if (Array.isArray(parsed)) list = parsed
    }
  } catch (e) {
    list = []
  }
  tabs.value = list
    .filter((t) => t && t.path && router.resolve(t.path).matched.length > 0)
    // 标题以当前路由 meta 为准：菜单名在服务端修好后，旧页签标题也会自动更新
    .map((t) => {
      const cur = router.resolve(t.path)
      return { path: t.path, title: cur.meta?.title || t.title }
    })
}
restore()
ensureHome()

watch(
  () => route.fullPath,
  () => {
    if (route.path === '/login') return
    addTab(route.fullPath, route.meta?.title || String(route.name || route.path))
    ensureHome()
    activePath.value = route.fullPath
    save()
  },
  { immediate: true }
)

function onTabClick(pane) {
  const path = pane?.paneName
  if (path && path !== route.fullPath) router.push(path)
}

// removeTab：只把页签从列表里删掉（不跳路由），给「页面自己关自己」和点 × 关闭共用
function removeTab(path) {
  // 找不到对应页签就什么都不做（例如首页本来就不允许关）
  const idx = tabs.value.findIndex((t) => t.path === path)
  // idx=-1 说明该页签已不存在，直接退出
  if (idx === -1) return false
  // 从页签列表移除
  tabs.value.splice(idx, 1)
  // 记下「这个页面被关过」，页面下次激活时会丢弃 keep-alive 里的旧表单
  markClosed(path)
  // 持久化，刷新后不再恢复
  save()
  // 返回 true 表示确实关掉了一个页签
  return true
}

// 页面（商品编辑）点「取消/保存」后调 closeTab(fullPath) 会走到这里，只关页签不跳转
onMounted(() => {
  // 注册后，useTabClose 的 closeTab 就能操作本组件的页签列表
  unregisterCloser = registerTabCloser(removeTab)
})
// unregisterCloser：卸载时取消注册，防止重复注册
let unregisterCloser = () => {}
onBeforeUnmount(() => {
  // 调用取消注册，清掉集合里的引用
  unregisterCloser()
})

function onTabRemove(path) {
  // 点页签上的 ×：先看它是不是当前页，决定关完要跳到哪
  const isActive = path === route.fullPath
  // next：关闭后要落到的页签，用关闭前的相邻项算
  const idx = tabs.value.findIndex((t) => t.path === path)
  // 已经不存在就直接退出
  if (idx === -1) return
  // 走统一的移除逻辑（内部会 markClosed + save）
  removeTab(path)
  // 关的是当前页才需要跳走
  if (isActive) {
    // 优先落在左边的页签，没有就右边，再没有就回首页
    const next = tabs.value[idx - 1] || tabs.value[idx] || homeTab()
    router.push(next.path)
  }
}

function onTabCommand(cmd, tab) {
  if (cmd === 'closeOthers') {
    // 被关掉的其它页签都要标记关闭，避免下次进入拿到缓存的旧状态
    tabs.value.filter((t) => t.path !== tab.path && t.path !== HOME).forEach((t) => markClosed(t.path))
    tabs.value = tabs.value.filter((t) => t.path === tab.path || t.path === HOME)
    if (route.fullPath !== tab.path) router.push(tab.path)
  } else if (cmd === 'closeAll') {
    // 除首页外全部标记关闭
    tabs.value.filter((t) => t.path !== HOME).forEach((t) => markClosed(t.path))
    tabs.value = [homeTab()]
    if (route.fullPath !== HOME) router.push(HOME)
  }
  save()
}
</script>

<style scoped>
.page-tabs {
  flex: 0 0 auto;
  padding: 6px 12px 0;
  border-bottom: 1px solid var(--el-border-color-lighter);
  background: #fff;
}
.tabs :deep(.el-tabs__header) {
  margin: 0;
}
.tabs :deep(.el-tabs__content) {
  display: none;
}
.tabs :deep(.el-tabs__item) {
  height: 32px;
  line-height: 32px;
  font-size: 13.5px;
}
.tabs :deep(.el-tabs--card > .el-tabs__header),
.tabs :deep(.el-tabs__nav) {
  border-bottom: 0;
}
.tabs :deep(.el-tabs__nav-wrap::after) {
  display: none;
}
.tab-label {
  display: inline-block;
  max-width: 140px;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  outline: none;
}
</style>
