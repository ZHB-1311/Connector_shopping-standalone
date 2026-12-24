<template>
  <el-container class="layout">
    <el-aside width="230px">
      <div class="logo">{{ config.APP_NAME }}</div>
      <el-scrollbar class="side-scroll">
        <el-menu :default-active="$route.path" @select="onSelect" background-color="#001529"
          text-color="rgba(255,255,255,0.68)" active-text-color="#fff" unique-opened>
          <sidebar-item v-for="m in menuTree" :key="m.title + (m.path || m.title)" :item="m" />
        </el-menu>
      </el-scrollbar>
    </el-aside>
    <el-container>
      <el-header class="header">
        <el-breadcrumb separator="/">
          <el-breadcrumb-item>{{ config.APP_NAME }}</el-breadcrumb-item>
          <el-breadcrumb-item v-if="$route.meta?.title">{{ $route.meta.title }}</el-breadcrumb-item>
        </el-breadcrumb>
        <el-dropdown @command="onCommand">
          <span class="user"><el-icon><User /></el-icon> {{ userStore.name || 'admin' }}</span>
          <template #dropdown>
            <el-dropdown-menu>
              <el-dropdown-item command="logout">退出登录</el-dropdown-item>
            </el-dropdown-menu>
          </template>
        </el-dropdown>
      </el-header>
      <PageTabs />
      <!-- 编辑类整页（商品新增/编辑）去掉 el-main 的 20px 内边距，让内容铺满页签下方区域 -->
      <el-main class="main" :class="{ 'main--flush': isEditorPage }">
        <!-- keep-alive 保活编辑页：切到别的页签再回来，未保存的编辑数据不丢。
             include 只缓存 GoodsEditRoute；key 用 fullPath 区分不同 id 的编辑页签 -->
        <router-view v-slot="{ Component, route: r }">
          <keep-alive include="GoodsEditRoute" :max="10">
            <component :is="Component" :key="r.fullPath" />
          </keep-alive>
        </router-view>
      </el-main>
    </el-container>

    <!-- 全局产品导入弹窗：挂在布局层，切菜单不销毁（最小化后的后台进度与轮询一直保留） -->
    <ImportProductsDialog v-model="importDialogVisible" @success="runImportRefresh" />
  </el-container>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import { appConfig } from '@/config'
import { useUserStore } from '@/store/user'
import { buildMenuTree } from '@/utils/menu'
import { logout } from '@/api/admin'
import SidebarItem from './SidebarItem.vue'
import PageTabs from './PageTabs.vue'
// 客服工作台未读角标：布局层负责轮询，侧边栏组件读共享状态
import { startChatUnreadPoll, stopChatUnreadPoll } from '@/composables/useChatUnread'
// 订单管理待发货角标：同样由布局层轮询
import { startOrderBadgePoll, stopOrderBadgePoll } from '@/composables/useOrderBadge'
// 产品导入弹窗的全局开关（跨页面存活）
import { importDialogVisible, runImportRefresh } from '@/composables/useImportDialog'
import ImportProductsDialog from '@/views/goods/components/ImportProductsDialog.vue'

const config = appConfig
const userStore = useUserStore()
const route = useRoute()
const router = useRouter()

const menuTree = computed(() => buildMenuTree(userStore.menu))
// isEditorPage：当前是否是「整页编辑器」路由（新增/编辑商品），用于去掉内容区内边距
const isEditorPage = computed(() => ['goods-add', 'goods-edit'].includes(String(route.name)))

function onSelect(index) {
  if (!index) return
  if (index.startsWith('ext:')) { window.open(index.slice(4), '_blank'); return }
  if (route.path !== index) router.push(index)
}

async function onCommand(cmd) {
  if (cmd === 'logout') {
    await ElMessageBox.confirm('确定退出登录？', '提示', { type: 'warning' })
    try { await logout() } catch (e) { /* ignore */ }
    userStore.logout()
    // 退出时清掉页签，避免下次登录沿用上一个账号打开的页面
    localStorage.removeItem('admin_tabs')
    stopChatUnreadPoll()
    stopOrderBadgePoll()
    router.replace('/login')
  }
}

// 进入布局即开始轮询客服未读（20 秒一轮）与待发货单数（60 秒一轮），退出登录时停止
onMounted(() => {
  startChatUnreadPoll()
  startOrderBadgePoll()
})
onBeforeUnmount(() => {
  stopChatUnreadPoll()
  stopOrderBadgePoll()
})
</script>

<style scoped>
.layout { height: 100vh; }
.logo { height: 60px; line-height: 60px; text-align: center; color: #fff; font-weight: 600; background: #002140; overflow: hidden; white-space: nowrap; }
.side-scroll { background: #001529; height: calc(100vh - 60px); }
.header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; background: #fff; }
.user { cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
.main { background: #f0f2f5; }
/* 编辑整页：铺满、白底、滚动交给编辑器内部（避免外面再出一根滚动条） */
.main--flush { padding: 0; overflow: hidden; background: #fff; }
</style>
