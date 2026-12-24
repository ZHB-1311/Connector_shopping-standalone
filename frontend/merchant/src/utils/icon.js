// 把后端 meta.icon（aminui 形如 'el-icon-HomeFilled' / 'el-icon-user'）映射到
// @element-plus/icons-vue 注册的组件名。无法匹配时返回 null（侧边栏不渲染图标）。
const aliases = {
  HomeFilled: 'HomeFilled', Home: 'Home', Histogram: 'Histogram',
  Goods: 'Goods', GoodsFilled: 'GoodsFilled', Briefcase: 'Briefcase',
  Search: 'Search', Comment: 'Comment', Notebook: 'Notebook',
  WalletFilled: 'WalletFilled', List: 'List', Shop: 'Shop', ShopFilled: 'ShopFilled',
  UserFilled: 'UserFilled', Avatar: 'Avatar', AvatarFilled: 'AvatarFilled',
  Menu: 'Menu', Ticket: 'Ticket', Timer: 'Timer', Coin: 'Coin',
  Monitor: 'Monitor', Setting: 'Setting', Tools: 'Tools',
  TrendCharts: 'TrendCharts', Money: 'Money', Reading: 'Reading',
  BrushFilled: 'BrushFilled', Cellphone: 'Cellphone', Iphone: 'Iphone',
  Bicycle: 'Bicycle', Van: 'Van', Cloudy: 'Cloudy', Collection: 'Collection',
  School: 'School', AlarmClock: 'AlarmClock', HelpFilled: 'HelpFilled',
  Checked: 'Checked', Promotion: 'Promotion', Odometer: 'Odometer',
  Scissor: 'Scissor', Headset: 'Headset', Picture: 'Picture',
  Film: 'Film', Position: 'Position', Memo: 'Memo', Medal: 'Medal',
  Postcard: 'Postcard', ChatDotRound: 'ChatDotRound', Rank: 'Rank',
  DataLine: 'DataLine', Grid: 'Grid', Operation: 'Operation', View: 'View',
  Star: 'Star', Flag: 'Flag', Bell: 'Bell', Refresh: 'Refresh'
}

function cap(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : s }

export function resolveIcon(name) {
  if (!name) return null
  let raw = String(name).replace(/^el-icon-/, '')
  if (aliases[raw]) return aliases[raw]
  const c = cap(raw)
  return aliases[c] || null
}
