// useTabClose：页签与页面之间的双向协作。
// ① PageTabs 注册自己的移除函数，页面调用 closeTab(fullPath) 关掉自己的页签；
// ② PageTabs 关页签时标记该路径「已关闭」，页面重新进入时一次性消费该标记，
//    用来丢弃 keep-alive 里可能残留的旧表单（取消/保存/点 × 都算关闭）。

// closers：已注册的「关页签」回调集合（正常只有一个 = PageTabs）
const closers = new Set()
// closedPaths：被关过的页签 fullPath 集合，页面激活时消费掉
const closedPaths = new Set()

// registerTabCloser：PageTabs 挂载时注册自己的移除函数，返回取消注册的函数
export function registerTabCloser(fn) {
  // 类型不对就当没注册，避免运行时把别的函数也拉进来
  if (typeof fn !== 'function') return () => {}
  // 放进集合，卸载时按引用删掉
  closers.add(fn)
  // 组件卸载时调用，防止热更新/重新挂载后重复注册
  return () => closers.delete(fn)
}

// closeTab：按 fullPath 关掉对应页签；只删页签不跳路由，调用方自己决定回到哪一页
export function closeTab(path) {
  // 路径为空直接返回，避免误删首页
  if (!path) return
  // 依次通知所有注册者（当前只有 PageTabs）
  for (const fn of closers) {
    // fn 内部自己会做「找不到就忽略」的兜底
    fn(path)
  }
}

// markClosed：PageTabs 删掉某个页签后调用，记下它，供页面下次激活时判断要不要重载
export function markClosed(path) {
  // 空路径不记，避免把首页之类的标记成待重载
  if (path) closedPaths.add(path)
}

// consumeClosed：页面激活时调用——返回该路径是否被关闭过，并把标记消费掉（只生效一次）
export function consumeClosed(path) {
  // 直接 delete 的返回值就是「之前是否存在」，天然实现一次性消费
  return closedPaths.delete(path)
}
