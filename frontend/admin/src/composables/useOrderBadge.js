// useOrderBadge：侧边栏「订单管理」待发货角标的全站共享状态。
// 布局层挂载时启动轮询 /admin/order/summary，取 unDelivery（待发货单数）；
// 订单页发货/批量发货后可调 refreshOrderBadge 让角标立刻跟上
import { ref } from 'vue'
import request from '@/utils/request'

// 模块级单例：所有引入处共享同一个响应式值
const pending = ref(0)
let timer = null

// refreshOrderBadge：向服务端查一次待发货单数并更新角标
export async function refreshOrderBadge() {
  try {
    // 与订单页 loadSummary 同一请求方式（GET + param），保证字段口径一致
    const data = await request.get('/admin/order/summary')
    // summary 顶层有 unDelivery；个别环境只回 by_status 时兜底取「3=待发货」的 count
    const n = data?.unDelivery ?? data?.by_status?.[3]?.count ?? data?.by_status?.['3']?.count ?? 0
    pending.value = Number(n || 0)
  } catch (e) {
    // 静默失败：下一轮轮询会再查
  }
}

// startOrderBadgePoll：布局挂载时启动轮询（60 秒一轮，幂等）
export function startOrderBadgePoll() {
  // 已在轮询就不重复起定时器
  if (timer) return
  refreshOrderBadge()
  timer = setInterval(refreshOrderBadge, 60000)
}

export function stopOrderBadgePoll() {
  // 卸载时清理定时器
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

export function useOrderBadge() {
  // 供组件读取响应式待发货数
  return { pending }
}
