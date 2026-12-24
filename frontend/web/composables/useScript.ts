// 动态加载外部脚本（仅客户端），用于复用旧主题的 swiper 等库。
const cache: Record<string, Promise<void>> = {}

export function loadScript(src: string): Promise<void> {
  if (typeof window === 'undefined') return Promise.resolve()
  if (cache[src]) return cache[src]
  cache[src] = new Promise<void>((resolve, reject) => {
    const exist = document.querySelector(`script[src="${src}"]`) as HTMLScriptElement | null
    if (exist) {
      resolve()
      return
    }
    const s = document.createElement('script')
    s.src = src
    s.onload = () => resolve()
    s.onerror = () => reject(new Error(`加载脚本失败: ${src}`))
    document.head.appendChild(s)
  })
  return cache[src]
}
