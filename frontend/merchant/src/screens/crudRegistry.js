// 商户端通用 CRUD 壳的「按屏幕」配置。key = 商户菜单该屏 component（如 'goods/index'）。
// 只有登记在案的屏幕才会显示【新增/编辑/删除】，其余商户菜单一律为只读通用列表（安全）。
// 需要新增的屏：先对照 app/merchant/service 确认字段与 add/edit/del 动作，再在此登记。
export const crudRegistry = {
  // 示例结构见 frontend-admin/src/screens/crudRegistry.js（商户端按需逐个补充）
}
