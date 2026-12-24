// 兼容旧站 /cate/:id/:level 链接（level 在新站已无意义），301 到 /cate/:id
export default defineEventHandler((event) => {
  const path = getRequestURL(event).pathname
  const m = path.match(/^\/cate\/(\d+)\/\d+\/?$/)
  if (m) {
    return sendRedirect(event, `/cate/${m[1]}`, 301)
  }
})
