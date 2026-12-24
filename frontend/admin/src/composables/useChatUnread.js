// useChatUnread：客服工作台未读总数的全站共享状态。
// 布局层（任意后台页面）用它渲染侧边栏「首页/客服工作台」菜单角标；
// 工作台页读写会话后调用 refreshMenuBadge 让角标立刻跟上
import { ref } from 'vue'
import request from '@/utils/request'

// 模块级单例：所有引入处共享同一个响应式值
const total = ref(0)
let timer = null

// refreshMenuBadge：向服务端查一次未读总数并更新角标
export async function refreshMenuBadge() {
  try {
    // 接口未读总数（当前管理员名下所有会话的 unread 之和）
    const data = await request.get('/addons/chat/admin.index/unreadTotal')
    total.value = Number(data?.total || 0)
  } catch (e) {
    // 静默失败：下一轮轮询会再查
  }
}

// startChatUnreadPoll：布局挂载时启动轮询（20 秒一轮，幂等）
export function startChatUnreadPoll() {
  // 已在轮询就不重复起定时器
  if (timer) return
  refreshMenuBadge()
  timer = setInterval(refreshMenuBadge, 20000)
}

export function stopChatUnreadPoll() {
  // 卸载时清理定时器
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

export function useChatUnread() {
  // 供组件读取响应式总数
  return { total }
}
