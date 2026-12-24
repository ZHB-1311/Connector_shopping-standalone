// 购物车角标：复用站点配置里的 type1Cart / cartAmount（随登录态变化）。
// 加加入购物车统一走这里：未登录跳登录页，成功后刷新角标。
export function useCart() {
  const { config, load } = useSite()
  const { loggedIn } = useAuth()

  const count = computed(() => Number(config.value?.type1Cart || 0))
  const amount = computed(() => Number(config.value?.cartAmount || 0))

  async function refresh() {
    await load(true)
  }

  /** 加入购物车；num 缺省用最小起订量。返回 ok/msg/data（type=1 时 data 里有 cartlist，可查购物车记录 id），调用方自行提示。 */
  async function addToCart(goods: any, num?: number): Promise<{ ok: boolean; msg?: string; data?: any }> {
    // 未登录不弹窗，直接引导去登录页
    if (!loggedIn.value) {
      await navigateTo('/login')
      // 返回 ok=false 且无 msg，调用方据此知道已跳登录页、不再重复提示
      return { ok: false }
    }
    // 计算加购数量：调用方没给就用商品最小起订量，再兜底 1
    const n = Number(num ?? goods?.moq ?? 1) || 1
    try {
      // type=1 才是真正的购物车：不传后端会当成信息单/样品单/采购单（type 2/3/4），角标不变
      const data = await apiPost('/api/cart/add', { goods_id: goods?.id, num: n, type: 1 })
      // 加购成功后刷新站点配置，页头角标数字随之更新
      await refresh()
      // 把后端返回的 data 原样透传（含 cartlist），调用方要用它找购物车记录主键
      return { ok: true, data }
    } catch (e: any) {
      // 失败时把后端报错信息带回给调用方展示
      return { ok: false, msg: e?.message || '加入购物车失败' }
    }
  }

  /** 从购物车移除一条记录；cartId 是购物车记录主键（不是商品 id），成功后刷新角标。 */
  async function removeFromCart(cartId: number): Promise<{ ok: boolean; msg?: string }> {
    // 未登录时行为与加购保持一致：跳登录页
    if (!loggedIn.value) {
      await navigateTo('/login')
      return { ok: false }
    }
    try {
      // 后端 /api/cart/remove 按购物车记录主键 id 删除（Cart.php:56 → CartService::removeCartGoods）
      await apiGet('/api/cart/remove', { id: cartId })
      // 移除成功后刷新站点配置，页头角标数字随之减少
      await refresh()
      return { ok: true }
    } catch (e: any) {
      // 失败时把后端报错信息带回给调用方展示
      return { ok: false, msg: e?.message || '移除购物车失败' }
    }
  }

  return { count, amount, refresh, addToCart, removeFromCart }
}
