// 固定排在最前的规格项：品牌归属地（兼容旧名「品牌属地」）、包装/方式；品牌单独展示，不在此列
export const PINNED_SPEC_TITLES = ['品牌归属地', '品牌属地', '包装/方式']

// sortSpecsForPanel：统一排序器——固定项置顶，其余按名称 A-Z（中文取拼音首字母）；同时兼容筛选项的 title 与参数行的 name
export function sortSpecsForPanel(list: any[]): any[] {
  // 用 zh-CN 拼音排序器：中文按全拼比较（等价于先比首字母），英文按字母序，数字按数值
  const collator = new Intl.Collator('zh-CN-u-co-pinyin', { sensitivity: 'base', numeric: true })
  // 复制一份再排，避免就地修改接口返回的原始数据
  return [...(list || [])].sort((a, b) => {
    // 优先取筛选项的 title，参数行则回退到 name，空值兜底成空串
    const ta = String(a?.title ?? a?.name ?? '')
    // 同理取另一项的名称
    const tb = String(b?.title ?? b?.name ?? '')
    // 查 a 在固定序列中的位置，-1 表示普通项
    const pa = PINNED_SPEC_TITLES.indexOf(ta)
    // 查 b 在固定序列中的位置
    const pb = PINNED_SPEC_TITLES.indexOf(tb)
    // 两项都固定：按常量里的先后顺序排
    if (pa !== -1 && pb !== -1) return pa - pb
    // 只有 a 固定：a 排前面
    if (pa !== -1) return -1
    // 只有 b 固定：b 排前面
    if (pb !== -1) return 1
    // 都是普通项：用拼音/字母序比较，实现「按 A-Z，中文取首字母」
    return collator.compare(ta, tb)
  })
}
