<template>
  <div class="tabs-bar">
    <div class="scroll">
      <div v-for="t in tabs" :key="t.path" class="tab" :class="{ active: t.path === route.path }"
        @click="go(t)">
        <span class="title">{{ t.title }}</span>
        <el-icon v-if="t.closable" class="close" @click.stop="close(t)"><Close /></el-icon>
      </div>
    </div>
    <div class="actions">
      <el-tooltip content="刷新当前页" placement="bottom">
        <el-icon class="act" @click="refresh"><Refresh /></el-icon>
      </el-tooltip>
      <el-dropdown trigger="click" @command="onCommand">
        <el-icon class="act"><ArrowDown /></el-icon>
        <template #dropdown>
          <el-dropdown-menu>
            <el-dropdown-item command="others">关闭其他</el-dropdown-item>
            <el-dropdown-item command="all">关闭全部</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Close, Refresh, ArrowDown } from '@element-plus/icons-vue'
import { useTabsStore } from '@/store/tabs'

const route = useRoute()
const router = useRouter()
const tabsStore = useTabsStore()
const tabs = computed(() => tabsStore.tabs)

function go(t) {
  if (t.path !== route.path) router.push(t.path)
}
function close(t) {
  const next = tabsStore.closeTab(t.path, route.path)
  if (next && next !== route.path) router.push(next)
}
function refresh() {
  window.location.reload()
}
function onCommand(cmd) {
  if (cmd === 'others') {
    tabsStore.closeOthers(route.path)
  } else if (cmd === 'all') {
    tabsStore.closeAll()
    if (route.path !== '/dashboard') router.push('/dashboard')
  }
}
</script>

<style scoped>
.tabs-bar { display: flex; align-items: center; height: 40px; padding: 0 8px 0 12px;
  background: #fff; border-bottom: 1px solid #e4e7ed; }
.scroll { flex: 1; min-width: 0; display: flex; align-items: center; gap: 6px;
  overflow-x: auto; overflow-y: hidden; white-space: nowrap; scrollbar-width: thin; }
.scroll::-webkit-scrollbar { height: 6px; }
.scroll::-webkit-scrollbar-thumb { background: #d0d3d9; border-radius: 3px; }
.scroll::-webkit-scrollbar-thumb:hover { background: #b4b8c0; }
.tab { display: inline-flex; align-items: center; gap: 4px; flex: 0 0 auto; max-width: 180px;
  height: 28px; padding: 0 10px; font-size: 13.5px; color: #606266; background: #f4f4f5;
  border: 1px solid #e4e7ed; border-radius: 4px; cursor: pointer; user-select: none; }
.tab .title { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tab:hover { color: #409eff; }
.tab.active { color: #fff; background: #409eff; border-color: #409eff; }
.tab .close { flex: 0 0 auto; font-size: 12.5px; border-radius: 50%; }
.tab .close:hover { background: rgba(0, 0, 0, 0.15); }
.tab.active .close:hover { background: rgba(255, 255, 255, 0.3); }
.actions { flex: 0 0 auto; display: flex; align-items: center; gap: 12px; padding-left: 10px;
  margin-left: 6px; border-left: 1px solid #eef0f3; }
.act { font-size: 15.5px; color: #606266; cursor: pointer; outline: none; }
.act:hover { color: #409eff; }
</style>
