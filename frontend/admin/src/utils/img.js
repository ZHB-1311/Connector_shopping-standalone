// toThumb：把本站原图 URL 转成 /img_cache/220/...webp 缩略图地址（与商城前台 JournalService 同一套规则），
// 列表里只下 220px 的 webp（约 10~20KB），整页图片体积大幅下降，卡顿消失。
// 非本站图 / 已是缩略图 / 解析失败 → 原样返回，保证不出现裂图。
const THUMB_W = 220
export function toThumb(url) {
  if (!url || typeof url !== 'string') return url || ''
  try {
    const u = new URL(url, window.location.origin)
    if (u.host !== window.location.host) return url            // 只处理本站图片
    if (u.pathname.startsWith('/img_cache/')) return url      // 已是缩略图则不再套
    const path = decodeURIComponent(u.pathname).replace(/\.[^./\\]+$/, '') // 去扩展名
    if (!path) return url
    return `/img_cache/${THUMB_W}${path}.webp`
  } catch (e) {
    return url
  }
}

// LIVE_THUMB_W：后台现场生成缩略图的默认宽度（素材库 120px 格子、海报 280px 卡片，2x 屏够用）
const LIVE_THUMB_W = 220
// toThumbLive：转成「按需生成」的缩略图地址 /storage/thumb/<宽>/<相对路径>.webp（对应后端 ThumbService）。
// 与 toThumb 的区别：/img_cache 只有预先生成过的图才有，素材库/期刊这类没预生成的会 404；
// 这条第一次访问由 PHP 现场缩放成 webp 落盘，之后由 Apache 直接静态返回（30 天缓存）。
// 非本站图 / 非 /storage 路径 / 已是缩略图 / 非图片后缀 → 原样返回，避免裂图。
export function toThumbLive(url, width = LIVE_THUMB_W) {
  // 空值兜底，返回空串而不是 undefined，img 的 src 才不会显示 "undefined"
  if (!url || typeof url !== 'string') return url || ''
  try {
    // 以当前站点为基准解析，兼容 /storage/xxx 这种相对地址
    const u = new URL(url, window.location.origin)
    // 只处理本站图片，外链原样返回
    if (u.host !== window.location.host) return url
    // 已经是缩略图地址就不再套一层
    if (u.pathname.startsWith('/storage/thumb/')) return url
    // 非 /storage 路径（statics/backend 等）不处理
    if (!u.pathname.startsWith('/storage/')) return url
    // 去掉 /storage/ 前缀，得到 ThumbService 需要的相对路径
    const rel = decodeURIComponent(u.pathname.slice('/storage/'.length))
    // 只处理 ThumbService 支持的图片格式（svg/bmp 不在白名单，返回原图）
    if (!/\.(jpe?g|png|gif|webp)$/i.test(rel)) return url
    // 逐段编码，和 PHP 的 encodePath 对齐，避免中文/空格路径被 Apache 拒绝（AH10411 → 403）
    const safe = rel.split('/').map((seg) => encodeURIComponent(seg)).join('/')
    // 拼出缩略图地址
    return `/storage/thumb/${width}/${safe}.webp`
  } catch (e) {
    // 解析失败（脏数据、非法 % 编码）直接返回原地址
    return url
  }
}
