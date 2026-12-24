import { ref } from 'vue'

/**
 * 产品导入弹窗的全局开关（跨页面存活）
 *
 * 为什么放全局：弹窗原本挂在「商品管理」页面内，切到别的菜单时整个页面被卸载，
 * 最小化状态、后台轮询、已载入的日志全部丢失（用户反馈「点回来弹窗不见了」）。
 * 现在弹窗挂在 layout 层（全局唯一实例），任意页面点「产品导入」都打开同一实例。
 */
export const importDialogVisible = ref(false)
// 打开时若需要触发列表刷新：记住发起页面的回调（离开页面后回调失效则忽略）
let refreshHandler = null

/**
 * openImportDialog：打开全局产品导入弹窗
 * @param {Function} onSuccess 导入完成后期望执行的刷新回调（可选，通常传列表 load）
 */
export function openImportDialog(onSuccess) {
  refreshHandler = typeof onSuccess === 'function' ? onSuccess : null
  importDialogVisible.value = true
}

/** runImportRefresh：弹窗导入成功后回调发起页面刷新（页面已卸载时安全跳过） */
export function runImportRefresh() {
  if (refreshHandler) {
    try {
      refreshHandler()
    } catch (e) {
      // 页面已卸载导致回调失效，忽略即可
    }
  }
}
