// 把后端登录返回的菜单树转换为「侧边栏结构」与「可动态注册的路由叶子」。
// 后端菜单节点结构（实测）：
//   { id, pid, name:'菜单标题/component', auth, path, icon, hidden:1|2, meta:{title,icon,type:'menu'|'iframe',hidden}, component, children[] }
// 约定：hidden===1 表示不展示的操作路由（新增/编辑等弹窗页），隐藏；余下作为可见菜单。

// 可见性：隐藏操作路由。容器节点（有 children 且无 component）作为子菜单分组。
export function visibleChildren(node) {
  if (!node || !Array.isArray(node.children)) return []
  return node.children.filter((c) => Number(c.hidden) !== 1 && !(c.meta && c.meta.hidden === true))
}

function getMeta(node) {
  const m = node.meta || {}
  return {
    title: m.title || String(node.name || '').split('/')[0] || '',
    icon: m.icon || node.icon || '',
    type: m.type || 'menu'
  }
}

// 是否为「真实页面」叶子：有 component 且是菜单（非 iframe/外链）
export function isPageLeaf(node) {
  const t = getMeta(node).type
  if (t === 'iframe') return false
  if (node.component && String(node.component).trim() !== '') return true
  return false
}

// 是否是外链/iframe（点击应新开标签，而非前端路由）
export function isExternal(node) {
  const p = String(node.path || '')
  const t = getMeta(node).type
  if (t === 'iframe') return true
  return /^https?:\/\//.test(p)
}

// 由 auth / component 推导后台接口地址（商户端 /merchant）：
//   auth:'goods/index' -> '/merchant/goods/index'
//   auth:'addons/census/admin.census/goods' -> '/addons/census/admin.census/goods'
//   auth 为空 -> 由 component 'goods/index' 兜底 '/merchant/goods/index'
export function resolveEndpoint(node) {
  const auth = String(node.auth || '').trim()
  if (auth) {
    if (/^addons\//.test(auth)) return '/' + auth.replace(/^addons\//, 'addons/')
    if (!/^\//.test(auth)) return '/merchant/' + auth
    return auth
  }
  const comp = String(node.component || '').trim().replace(/^\//, '')
  if (comp) return '/merchant/' + comp.split('?')[0]
  return ''
}

// 递归拉平出「可注册为动态路由」的页面叶子，供 addRoute 使用。
export function collectPageLeaves(nodes) {
  const out = []
  const walk = (list) => {
    for (const n of list) {
      if (isPageLeaf(n) && n.path && !isExternal(n)) {
        out.push(n)
      }
      if (n.children && n.children.length) walk(visibleChildren(n))
    }
  }
  walk(visibleChildren({ children: nodes }))
  return out
}

// 侧边栏白名单：键为顶层菜单标题，值为允许保留的子项标题（null 表示全部保留）
// 只展示「首页 / 商品 / 店铺装修」三项，且「商品」下只保留「商品管理」，其余一律不渲染
const MENU_WHITELIST = {
  首页: null,
  商品: ['商品管理'],
  店铺装修: null,
}

// 组装 el-menu 需要的结构：{ title, icon, path?, external, isGroup, children:[] }
// 只保留白名单内的可见节点；容器成为分组（递归）。
export function buildMenuTree(nodes) {
  // 只保留白名单里登记的顶层菜单
  const filtered = nodes.filter((n) => MENU_WHITELIST[getMeta(n).title] !== undefined)
  const build = (list, parentTitle) => {
    // 当前层级允许保留的子项标题（来自父级白名单，null = 不限制）
    const allow = parentTitle ? MENU_WHITELIST[parentTitle] : null
    let items = list
    // 父级限定了子项白名单时，按标题过滤子节点
    if (allow) items = items.filter((n) => allow.includes(getMeta(n).title))
    return items
      .map((n) => {
        // 取当前节点的标题与图标，作为侧边栏展示内容
        const { title, icon } = getMeta(n)
        // 递归处理子节点，并把自身标题往下传作为过滤依据
        const kids = build(visibleChildren(n), title)
        // 判断自己是否为真实页面叶子（有 component）
        const hasPage = isPageLeaf(n)
        // 自身无页面但有子级时，渲染为可展开分组
        const isGroup = !hasPage && kids.length > 0
        // 组装 el-menu 需要的节点结构
        const node = { title, icon, path: n.path || '', external: isExternal(n), isGroup }
        // 标记为真实页面，供过滤条件使用
        if (hasPage) node.isPage = true
        // 有子级就挂上 children
        if (kids.length) node.children = kids
        return node
      })
      .filter((n) => n.isGroup || n.isPage || (n.children && n.children.length))
  }
  return build(filtered, '')
}
