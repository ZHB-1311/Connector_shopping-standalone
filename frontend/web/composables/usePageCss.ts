// 按页加载旧主题的页面级 CSS（避免把各页 CSS 全局加载造成选择器冲突）。
// token-bridge.css 恒排最后：它把旧主题的硬编码色值/圆角/5 套冲突 :root
// 变量收敛到设计令牌，必须晚于页面 CSS 才能覆盖（变量块另用 html:root 提权）。
export function usePageCss(...names: string[]) {
  useHead({
    link: [
      ...names.map((n) => ({
        rel: 'stylesheet',
        href: `/statics/home/default/css/${n}.css`
      })),
      { rel: 'stylesheet', href: '/token-bridge.css' }
    ]
  })
}
