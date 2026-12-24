import { effectScope, nextTick, watch } from 'vue'

// 对比快照：加入对比栏那一刻从商品 detail 里抽出的字段，之后详情变动不影响已加入的项
export interface CompareItem {
  id: number
  name: string
  sku: string
  sellerId: number
  brand: string
  image: string
  pdf: string
  cate: string
  pack: string
  // originalPrice：加入对比时从详情 sp_goods.original_price 取的原价，对比表「交期」行展示
  originalPrice: string
  // moq：加入对比时的最小起订量（sp_goods.moq），对比表「起订量」行展示
  moq: string
  // weight：加入对比时的商品毛重（sp_goods.weight），对比表「商品毛重」行展示
  weight: string
  // ladder：加入对比那一刻的完整价格梯度（[{num:'1',price:'0.075'},...]），
  // 对比表「价格」行逐档展示；price 为空串表示该档面议
  ladder: Array<{ num: string; price: string }>
  // stock：加入对比那一刻的库存数量（数字），对比表「库存」行直接取它
  stock: number
  desc: string
  attrs: Array<{ name: string; value: string }>
}

// COMPARE_MAX：对比栏最多放 8 个商品（底部两行四列的格子数）
export const COMPARE_MAX = 8

// COMPARE_STORAGE_KEY：对比栏持久化键。用 localStorage 而非 sessionStorage——
// sessionStorage 按标签页隔离，对比表 target="_blank" 打开的新标签页读不到，
// 会被当成空栏，用户再点「对比」就变成「重新开始」。localStorage 同源跨标签共享。
const COMPARE_STORAGE_KEY = 'gd-compare-list'

// __compareInited：整个应用只初始化一次，避免每个组件调用 useCompare() 都重复注册 watch / storage 监听
let __compareInited = false

// readSaved：读取持久化快照；顺带把老版本存在 sessionStorage 的数据迁移到 localStorage（只迁一次）
function readSaved(): CompareItem[] {
  try {
    // 优先读 localStorage（新存储）
    const raw = localStorage.getItem(COMPARE_STORAGE_KEY)
    if (raw) {
      const arr = JSON.parse(raw)
      return Array.isArray(arr) ? arr : []
    }
    // localStorage 为空时，尝试把旧 sessionStorage 的存档搬过来，避免升级后已选商品丢失
    const old = sessionStorage.getItem(COMPARE_STORAGE_KEY)
    if (old) {
      const arr = JSON.parse(old)
      if (Array.isArray(arr) && arr.length) {
        localStorage.setItem(COMPARE_STORAGE_KEY, JSON.stringify(arr))
        return arr
      }
    }
  } catch {
    /* 存的是脏数据或存储被禁用就当没存过 */
  }
  return []
}

// writeSaved：把当前列表写回 localStorage，供刷新/跳页/新标签页读取
function writeSaved(v: CompareItem[]) {
  try {
    const s = JSON.stringify(v)
    // 值没变就不写：storage 事件会把改动广播给别的标签页，对方同步后又写回，
    // 若不去重会 A→B→A 无限来回触发
    if (localStorage.getItem(COMPARE_STORAGE_KEY) !== s) {
      localStorage.setItem(COMPARE_STORAGE_KEY, s)
    }
  } catch {
    /* 隐私模式/配额满时忽略，不影响当前会话内的对比 */
  }
}

// useCompare：全局对比栏状态（useState 跨组件共享 + localStorage 持久化 + 跨标签同步）
export function useCompare() {
  const list = useState<CompareItem[]>('gd-compare', () => [])
  if (import.meta.client && !__compareInited) {
    __compareInited = true
    // 恢复延到 nextTick（hydration 完成之后）：SSR 首帧对比栏为空，若同步灌数据，
    // 详情页「已加入对比栏」会在客户端首帧与 SSR 不一致，重现 hydration 错乱
    nextTick(() => {
      const saved = readSaved()
      // 只在当前列表为空时补齐，避免覆盖别的组件已经加过的商品
      if (!list.value.length && saved.length) list.value.push(...saved)
    })
    // 独立作用域注册持久化 watch：不绑到某个组件实例上，组件卸载也不会停掉写入
    const scope = effectScope(true)
    scope.run(() => {
      watch(list, (v) => writeSaved(v), { deep: true })
    })
    // 其它标签页改动对比栏时同步过来（storage 事件只在别的标签页触发，不会自触发）
    window.addEventListener('storage', (e) => {
      if (e.key !== COMPARE_STORAGE_KEY) return
      try {
        const arr = JSON.parse(e.newValue || '[]')
        if (!Array.isArray(arr)) return
        // 整体替换成对方的最新列表（用 splice 保持同一个响应式数组引用）
        list.value.splice(0, list.value.length, ...arr)
      } catch {
        /* 脏数据忽略 */
      }
    })
  }
  return list
}

// addCompare：向对比栏追加一个商品；已存在返回 'exists'（不重复加），满了返回 'full'，成功返回 'added'
export function addCompare(item: CompareItem): 'added' | 'exists' | 'full' {
  // 拿到全局数组后按 id 查重，避免同一商品被点多次占多个格子
  const list = useCompare().value
  if (list.some((i) => Number(i.id) === Number(item.id))) return 'exists'
  // 满 8 个就拒绝，提示去对比栏取消一个再加
  if (list.length >= COMPARE_MAX) return 'full'
  list.push(item)
  return 'added'
}

// updateCompare：用最新数据就地覆盖对比栏里同一商品的快照（按 id 找位置）；商品不在栏里就什么都不做
export function updateCompare(item: CompareItem) {
  // 拿到全局对比列表，按 id 定位已存在的那个快照
  const list = useCompare().value
  // 用 Number 兜底：商品 id 可能是字符串也可能是数字，统一转数字再比，避免 2869 与 '2869' 判不中
  const at = list.findIndex((i) => Number(i.id) === Number(item.id))
  // 找不到说明它已被移出对比栏，直接返回，不新增、不报错
  if (at < 0) return
  // 整体替换该位置的快照，封装/描述/图片/参数等字段随之变成最新值
  list[at] = item
}

// removeCompare：按 id 从对比栏移除一个商品（格子上「取消」与对比表头 ✕ 共用）
export function removeCompare(id: number) {
  const list = useCompare().value
  const at = list.findIndex((i) => Number(i.id) === Number(id))
  // 找不到说明已被别处删掉，静默返回即可
  if (at < 0) return
  list.splice(at, 1)
}

// clearCompare：清空对比栏（底部栏「清空所有型号」用）
export function clearCompare() {
  useCompare().value.splice(0)
}

// inCompare：判断某商品是否已在对比栏（按钮高亮/点击提示用）
export function inCompare(id: number): boolean {
  return useCompare().value.some((i) => Number(i.id) === Number(id))
}

// useCompareVisible：对比栏展开/收起开关（默认收起）
// 只靠 useState 跨组件共享、默认 false，不写 sessionStorage——
// 这样刷新页面或切到另一个商品详情时，对比栏不会自动弹出（只有在本页点「对比」才展开）
export function useCompareVisible() {
  return useState<boolean>('gd-compare-bar-visible', () => false)
}
