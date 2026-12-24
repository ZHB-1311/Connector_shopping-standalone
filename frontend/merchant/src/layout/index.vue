<template>
  <el-container class="layout">
    <el-aside :width="collapsed ? '64px' : '200px'" class="aside">
      <div class="logo">
        <span class="logo__mark">S</span>
        <span v-if="!collapsed" class="logo__txt">供应商中心</span>
      </div>
      <el-scrollbar class="side-scroll">
        <el-menu :default-active="$route.path" :collapse="collapsed" :collapse-transition="false"
          background-color="#1e2b3c" text-color="rgba(255,255,255,0.72)" active-text-color="#ffffff"
          unique-opened @select="onSelect">
          <sidebar-item v-for="m in menuTree" :key="m.title + (m.path || m.title)" :item="m" />
        </el-menu>
      </el-scrollbar>
    </el-aside>

    <el-container class="body">
      <el-header class="header">
        <div class="header__left">
          <el-icon class="collapse" @click="collapsed = !collapsed">
            <Expand v-if="collapsed" />
            <Fold v-else />
          </el-icon>
          <el-breadcrumb separator="/">
            <el-breadcrumb-item v-if="$route.meta?.group">{{ $route.meta.group }}</el-breadcrumb-item>
            <el-breadcrumb-item>{{ $route.meta?.title || '首页' }}</el-breadcrumb-item>
          </el-breadcrumb>
        </div>
        <div class="header__right">
          <a class="store-link" :href="storeUrl" target="_blank" rel="noopener">店铺首页</a>
          <span class="divider" />
          <el-dropdown @command="onCommand">
            <span class="user">
              <span class="user__name">{{ sellerName }}</span>
              <el-avatar :size="26" class="user__avatar">{{ avatarText }}</el-avatar>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="password">修改密码</el-dropdown-item>
                <el-dropdown-item command="logout" divided>退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </el-header>

      <PageTabs />

      <el-main class="main"><router-view /></el-main>
    </el-container>

    <el-dialog v-model="pwdVisible" title="修改密码" width="420px" destroy-on-close>
      <el-form :model="pwdForm" label-width="90px">
        <el-form-item label="原密码"><el-input v-model="pwdForm.old_pwd" type="password" show-password /></el-form-item>
        <el-form-item label="新密码"><el-input v-model="pwdForm.new_pwd" type="password" show-password /></el-form-item>
        <el-form-item label="确认新密码"><el-input v-model="pwdForm.confirm_pwd" type="password" show-password /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="pwdVisible = false">取消</el-button>
        <el-button type="primary" :loading="pwdSaving" @click="savePassword">确定</el-button>
      </template>
    </el-dialog>
  </el-container>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Expand, Fold } from '@element-plus/icons-vue'
import { useUserStore } from '@/store/user'
import { buildMenuTree } from '@/utils/menu'
import SidebarItem from './SidebarItem.vue'
import PageTabs from './PageTabs.vue'
import request from '@/utils/request'

const userStore = useUserStore()
const route = useRoute()
const router = useRouter()

const collapsed = ref(false)
const menuTree = computed(() => buildMenuTree(userStore.menu))
const sellerName = computed(() => userStore.userInfo?.seller_name || userStore.name || '当前商户')
const sellerId = computed(() => Number(userStore.userInfo?.seller_id || 0))
const avatarText = computed(() => String(sellerName.value || 'S').slice(0, 1))
const storeUrl = computed(() => `${window.location.origin}/store/${sellerId.value || 0}`)

const pwdVisible = ref(false)
const pwdSaving = ref(false)
const pwdForm = reactive({ old_pwd: '', new_pwd: '', confirm_pwd: '' })

function onSelect(index) {
  if (!index) return
  if (index.startsWith('ext:')) { window.open(index.slice(4), '_blank'); return }
  if (route.path !== index) router.push(index)
}

async function onCommand(cmd) {
  if (cmd === 'password') {
    Object.assign(pwdForm, { old_pwd: '', new_pwd: '', confirm_pwd: '' })
    pwdVisible.value = true
    return
  }
  if (cmd === 'logout') {
    await ElMessageBox.confirm('确定退出登录？', '提示', { type: 'warning' })
    userStore.logout()
    localStorage.removeItem('merchant_tabs')
    // logoutFresh：退出整页刷新到登录页，清掉内存里的页面缓存/动态路由/页签，
    // 避免下一个账号登录后残留上一个账号打开过的页面
    location.hash = '#/login'
    location.reload()
  }
}

async function savePassword() {
  if (!pwdForm.old_pwd || !pwdForm.new_pwd) return ElMessage.warning('请填写原密码和新密码')
  if (pwdForm.new_pwd !== pwdForm.confirm_pwd) return ElMessage.warning('两次输入的新密码不一致')
  pwdSaving.value = true
  try {
    await request.post('/merchant/index/password', { old_pwd: pwdForm.old_pwd, new_pwd: pwdForm.new_pwd })
    ElMessage.success('密码修改成功')
    pwdVisible.value = false
  } catch (e) { /* 拦截器已提示 */ } finally { pwdSaving.value = false }
}
</script>

<style scoped>
.layout { height: 100vh; }
.aside { background: var(--m-sidebar); transition: width .2s; overflow: hidden; }
.logo {
  height: 60px; display: flex; align-items: center; gap: 8px; padding-left: 16px;
  background: var(--m-sidebar-deep); color: #fff; overflow: hidden; white-space: nowrap;
}
.logo__mark {
  width: 28px; height: 28px; border-radius: 6px; background: #3b82f6; color: #fff;
  display: inline-flex; align-items: center; justify-content: center; font-weight: 700;
}
.logo__txt { font-size: 15px; font-weight: 600; letter-spacing: 1px; }
.side-scroll { height: calc(100vh - 60px); }
.side-scroll :deep(.el-menu) { border-right: 0; }
.side-scroll :deep(.el-menu-item.is-active) { background: var(--m-sidebar-active) !important; }
.side-scroll :deep(.el-menu-item),
.side-scroll :deep(.el-sub-menu__title) { height: 46px; line-height: 46px; }
.body { min-width: 0; }
.header {
  height: 50px; display: flex; justify-content: space-between; align-items: center;
  background: #fff; border-bottom: 1px solid var(--m-border); padding: 0 16px;
}
.header__left { display: flex; align-items: center; gap: 12px; }
.collapse { font-size: 18px; cursor: pointer; color: #606266; }
.header__right { display: flex; align-items: center; gap: 10px; }
.store-link { color: #606266; text-decoration: none; font-size: 13px; }
.store-link:hover { color: var(--m-primary); }
.divider { width: 1px; height: 16px; background: var(--m-border); }
.user { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; color: #303133; outline: none; }
.user__name { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.user__avatar { background: #3b82f6; color: #fff; font-size: 13px; }
.main { background: var(--m-bg); padding: 0; overflow: auto; }
</style>
