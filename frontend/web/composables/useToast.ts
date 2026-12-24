// 站内轻提示：非阻塞，1.8s 后自动消失，无需点击确定。
// 供「已加入购物车」等操作反馈复用（SSR 下不执行）。
let wrap: HTMLElement | null = null

function ensureWrap(): HTMLElement {
  if (!wrap || !document.body.contains(wrap)) {
    wrap = document.createElement('div')
    wrap.style.cssText =
      'position:fixed;top:24px;left:50%;transform:translateX(-50%);z-index:9999;' +
      'display:flex;flex-direction:column;gap:8px;align-items:center;pointer-events:none'
    document.body.appendChild(wrap)
  }
  return wrap
}

export function toast(msg: string, type: 'success' | 'error' = 'success') {
  if (import.meta.server || !msg) return
  const el = document.createElement('div')
  // 成功提示改用绿色令牌（--c-green），失败仍用红色，避免左侧蓝条被误读成失败
  const bar = type === 'error' ? '#f5222d' : 'var(--c-green)'
  el.textContent = msg
  el.style.cssText =
    `padding:9px 18px;border-radius:999px;background:rgba(17,24,39,.92);color:#fff;` +
    `font-size:13.5px;line-height:1.4;box-shadow:0 10px 30px rgba(0,0,0,.22);` +
    `border-left:3px solid ${bar};opacity:0;transform:translateY(-8px);` +
    `transition:opacity .25s ease,transform .25s ease`
  ensureWrap().appendChild(el)
  requestAnimationFrame(() => {
    el.style.opacity = '1'
    el.style.transform = 'translateY(0)'
  })
  setTimeout(() => {
    el.style.opacity = '0'
    el.style.transform = 'translateY(-8px)'
    setTimeout(() => el.remove(), 300)
  }, 1800)
}
