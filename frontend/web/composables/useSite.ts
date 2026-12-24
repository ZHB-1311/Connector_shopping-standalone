// 站点公共数据：分类树 + 站点配置（页头/页脚/客服/热搜等），全局缓存于 useState。
export function useSite() {
  const cates = useState<any[]>('site-cates', () => [])
  const config = useState<any>('site-config', () => ({}))
  const loaded = useState<boolean>('site-loaded', () => false)
  // 本次请求（SSR）/本页（浏览器）唯一的 nuxtApp 实例：把「进行中的请求」挂在它身上做并发去重，
  // 既不会跨请求串数据（每次 SSR 请求都是新实例），也不会进 payload 序列化（Promise 不能被序列化）
  const nuxtApp = useNuxtApp()

  async function load(force = false) {
    if (loaded.value && !force) return
    // 并发去重：页头/页脚/组件同时触发 load() 时，第二个及之后的调用复用同一个 Promise，
    // 避免 webCommon/config 与 goodsCate/index 被重复拉取（实测曾一次首页拉 4 次 config）
    const inflight = (nuxtApp as any)._siteLoadP as Promise<void> | undefined
    if (inflight && !force) return inflight
    const p = (async () => {
      try {
        const [list, cfg] = await Promise.all([
          apiGet<any[]>('/api/goodsCate/index'),
          apiGet<any>('/api/webCommon/config')
        ])
        cates.value = Array.isArray(list) ? list : []
        config.value = cfg || {}
        loaded.value = true
      } catch {
        /* ignore：失败时保持 loaded=false，下次调用会重试 */
      } finally {
        // 完成后清掉进行中标记；只在仍是自己时清，避免误删后到的 force 请求
        if ((nuxtApp as any)._siteLoadP === p) (nuxtApp as any)._siteLoadP = undefined
      }
    })()
    // 先挂载再返回，保证「挂载」发生在任何 await 让出控制权之前（并发窗口只有同步段）
    ;(nuxtApp as any)._siteLoadP = p
    return p
  }

  const topCates = computed(() => cates.value.filter((c) => Number(c.pid) === 0))

  function childrenOf(id: number) {
    return cates.value.filter((c) => Number(c.pid) === Number(id))
  }

  const conf = computed(() => config.value?.conf || {})
  const hotlist = computed(() => config.value?.hotlist || [])
  const links = computed(() => config.value?.links || [])
  const cus = computed(() => config.value?.cus || [])
  const footlist = computed(() => config.value?.footlist || [])
  const top = computed(() => config.value?.top || {})
  const adv = computed(() => config.value?.adv || [])
  const zm = computed(() => config.value?.zm || [])
  const sz = computed(() => config.value?.sz || [])
  const posterCount = computed(() => Number(config.value?.posterCount || 0))
  const type2Cart = computed(() => Number(config.value?.type2Cart || 0))

  return { cates, config, topCates, childrenOf, load, conf, hotlist, links, cus, footlist, top, adv, zm, sz, posterCount, type2Cart }
}
