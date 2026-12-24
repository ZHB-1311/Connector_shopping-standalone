<template>
  <el-sub-menu v-if="item.isGroup && item.children && item.children.length" :index="item.title">
    <template #title>
      <el-icon v-if="icon"><component :is="icon" /></el-icon>
      <span>{{ item.title }}</span>
      <!-- 一级分组里包含客服工作台时，显示未读总数角标 -->
      <span v-if="groupBadge" class="menu-badge">{{ groupBadge > 99 ? '99+' : groupBadge }}</span>
    </template>
    <sidebar-item v-for="c in item.children" :key="c.title + (c.path || c.title)" :item="c" />
  </el-sub-menu>
  <el-menu-item v-else :index="(item.external ? 'ext:' : '') + (item.path || '/')">
    <el-icon v-if="icon"><component :is="icon" /></el-icon>
    <span>{{ item.title }}</span>
    <!-- 客服工作台菜单项的未读角标 -->
    <span v-if="leafBadge" class="menu-badge">{{ leafBadge > 99 ? '99+' : leafBadge }}</span>
  </el-menu-item>
</template>

<script setup>
import { computed } from 'vue'
import { resolveIcon } from '@/utils/icon'
// 客服工作台未读总数（布局层轮询维护）
import { useChatUnread } from '@/composables/useChatUnread'
// 待发货订单数（布局层轮询维护）
import { useOrderBadge } from '@/composables/useOrderBadge'

const props = defineProps({ item: { type: Object, required: true } })
const icon = computed(() => resolveIcon(props.item.icon))
// 客服工作台的固定路由（菜单节点 path）
const CHAT_PATH = '/chat/index'
// 订单管理菜单的固定路由（后端菜单 path 可能带或不带首斜杠，归一后再比）
const ORDER_PATH = 'order/index'
const { total } = useChatUnread()
const { pending } = useOrderBadge()

// normalizePath：去掉首斜杠，统一 path 比较口径
function normalizePath(p) {
  return String(p || '').replace(/^\//, '')
}

// leafBadge：叶子菜单角标——客服工作台=未读总数，订单管理=待发货单数
const leafBadge = computed(() => {
  if (props.item.path === CHAT_PATH && total.value > 0) return total.value
  if (normalizePath(props.item.path) === ORDER_PATH && pending.value > 0) return pending.value
  return 0
})

// groupBadge：一级分组的角标——子项里有客服工作台则显示未读总数，
// 有订单管理则显示待发货单数（两者都挂在同一分组时求和，如「首页」不会同时包含订单）
const groupBadge = computed(() => {
  const children = props.item.children || []
  // 分组里包含客服工作台
  const hasChat = children.some((c) => c.path === CHAT_PATH)
  // 分组里包含订单管理（path 归一后比较，「订单」一级菜单的 path 是 /order、子项是 /order/index）
  const hasOrder = children.some((c) => normalizePath(c.path) === ORDER_PATH)
  // 各算各的，未读与待发货应互不遮盖
  const chatPart = hasChat ? total.value : 0
  const orderPart = hasOrder ? pending.value : 0
  // 两者都无则不出角标
  if (chatPart <= 0 && orderPart <= 0) return 0
  return chatPart + orderPart
})
</script>

<style scoped>
/* 菜单角标：红色小胶囊，靠右；el-menu-item/el-sub-menu__title 都是 flex，margin-left:auto 即可贴右 */
.menu-badge {
  flex: 0 0 auto;
  margin-left: auto;
  margin-right: 10px;
  min-width: 16px;
  height: 16px;
  padding: 0 5px;
  border-radius: 8px;
  background: #fa541c;
  color: #fff;
  font-size: 11px;
  font-weight: 600;
  line-height: 16px;
  text-align: center;
  font-variant-numeric: tabular-nums;
  box-shadow: 0 2px 6px rgba(250, 84, 28, 0.45);
}
</style>
