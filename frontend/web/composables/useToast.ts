// 站内轻提示：非阻塞，1.8s 后自动消失，无需点击确定。
// 供「已加入购物车」等操作反馈复用（SSR 下不执行）。
let wrap: HTMLElement | null = null

// ensureWrap：懒创建所有 toast 共用的顶部容器，避免每条提示各自定位导致互相重叠
function ensureWrap(): HTMLElement {
  // 容器不存在或已被移出文档时重新创建
  if (!wrap || !document.body.contains(wrap)) {
    // 创建固定定位的外层容器
    wrap = document.createElement('div')
    // 顶部居中、逐条纵向排列；pointer-events:none 不挡页面点击
    wrap.style.cssText =
      'position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:9999;' +
      'display:flex;flex-direction:column;gap:8px;align-items:center;pointer-events:none'
    // 挂到 body 末尾，保证层级高于页面内容
    document.body.appendChild(wrap)
  }
  // 返回可用的容器
  return wrap
}

// toast：在页面顶部弹出一条提示；type=error 显示红色圆点，其余显示绿色圆点，1.8 秒后淡出
export function toast(msg: string, type: 'success' | 'error' = 'success') {
  // SSR 阶段没有 document 或文案为空时直接忽略
  if (import.meta.server || !msg) return
  // 创建胶囊提示元素
  const el = document.createElement('div')
  // 横向居中布局：状态圆点 + 文案；不再用 border-left，避免在胶囊圆角上露出红色弧线
  el.style.cssText =
    'display:flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;' +
    'background:rgba(17,24,39,.92);color:#fff;font-size:13.5px;line-height:1.4;' +
    'box-shadow:0 10px 30px rgba(0,0,0,.22);opacity:0;transform:translateY(-8px);' +
    'transition:opacity .25s ease,transform .25s ease'
  // 创建状态圆点节点
  const dot = document.createElement('span')
  // 固定 6px 圆点，不随文字收缩；错误用亮红色、成功用亮绿色，深色背景上也清晰
  dot.style.cssText =
    'width:6px;height:6px;border-radius:50%;flex:0 0 auto;background:' +
    (type === 'error' ? '#ff5a52' : '#3ddc97')
  // 创建文案节点
  const text = document.createElement('span')
  // 用 textContent 写入文案，避免把内容当 HTML 解析
  text.textContent = msg
  // 依次把圆点和文案放进胶囊
  el.append(dot, text)
  // 追加到顶部容器
  ensureWrap().appendChild(el)
  // 下一帧再切换到目标样式，保证过渡动画能触发
  requestAnimationFrame(() => {
    // 淡入显示
    el.style.opacity = '1'
    // 上移到位
    el.style.transform = 'translateY(0)'
  })
  // 1.8 秒后自动收起
  setTimeout(() => {
    // 淡出隐藏
    el.style.opacity = '0'
    // 向上移动一点
    el.style.transform = 'translateY(-8px)'
    // 等过渡动画结束再移除节点，避免闪断
    setTimeout(() => el.remove(), 300)
  }, 1800)
}
