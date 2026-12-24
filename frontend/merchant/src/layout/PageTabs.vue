<template>
  <div class="page-tabs">
    <el-tabs v-model="activePath" type="card" class="tabs" @tab-click="onTabClick" @tab-remove="onTabRemove">
      <el-tab-pane v-for="t in tabs" :key="t.path" :name="t.path"
        :closable="t.path !== homePath || tabs.length > 1">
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
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

/**
 * 商户端多页签（对齐旧站 SCUI 的页签导航）：
 * - 走路由的页面自动开页签，可单个关闭；首页固定保留
 * - 页签上右键「关闭其他 / 关闭全部」
 * - 持久化到 localStorage，刷新后恢复，失效页面自动丢弃
 */
const STORAGE_KEY = 'merchant_tabs'
const HOME = '/index/home'

const route = useRoute()
const router = useRouter()

const homePath = HOME
const activePath = ref(HOME)
const tabs = ref([])

function homeTab() {
  return { path: HOME, title: router.resolve(HOME).meta?.title || '首页预览' }
}
function ensureHome() {
  if (!tabs.value.some((t) => t.path === HOME)) tabs.value.unshift(homeTab())
}
function save() {
  try { localStorage.setItem(STORAGE_KEY, JSON.stringify(tabs.value)) } catch (e) { /* 忽略 */ }
}
function addTab(path, title) {
  if (!path || path === '/login' || !title) return
  if (!tabs.value.some((t) => t.path === path)) tabs.value.push({ path, title })
}

/* 先恢复再启动立即执行的 watch，否则第一次 save() 会把存储覆盖掉 */
function restore() {
  let list = []
  try {
    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]')
    if (Array.isArray(parsed)) list = parsed
  } catch (e) { list = [] }
  tabs.value = list
    .filter((t) => t && t.path && router.resolve(t.path).matched.length > 0)
    .map((t) => ({ path: t.path, title: router.resolve(t.path).meta?.title || t.title }))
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
function onTabRemove(path) {
  const idx = tabs.value.findIndex((t) => t.path === path)
  if (idx === -1) return
  tabs.value.splice(idx, 1)
  if (path === route.fullPath) {
    const next = tabs.value[idx - 1] || tabs.value[idx] || homeTab()
    router.push(next.path)
  }
  save()
}
function onTabCommand(cmd, tab) {
  if (cmd === 'closeOthers') {
    tabs.value = tabs.value.filter((t) => t.path === tab.path || t.path === HOME)
    if (route.fullPath !== tab.path) router.push(tab.path)
  } else if (cmd === 'closeAll') {
    tabs.value = [homeTab()]
    if (route.fullPath !== HOME) router.push(HOME)
  }
  save()
}
</script>

<style scoped>
.page-tabs { flex: 0 0 auto; padding: 6px 12px 0; border-bottom: 1px solid #e4e7ed; background: #fff; }
.tabs :deep(.el-tabs__header) { margin: 0; }
.tabs :deep(.el-tabs__content) { display: none; }
.tabs :deep(.el-tabs__item) { height: 32px; line-height: 32px; font-size: 13px; }
.tabs :deep(.el-tabs--card > .el-tabs__header),
.tabs :deep(.el-tabs__nav) { border-bottom: 0; }
.tabs :deep(.el-tabs__nav-wrap::after) { display: none; }
.tab-label { display: inline-block; max-width: 150px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; outline: none; }
</style>
