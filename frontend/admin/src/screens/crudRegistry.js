// 通用 CRUD 壳的「按屏幕」配置。key = 后端菜单里该屏的 component（如 'express/index'）。
// 只有登记在案的屏幕才会显示【新增/编辑/删除】，其余后端菜单一律为只读通用列表（安全，不猜字段写入）。
//
// 添加新屏步骤：先按 相应 admin/service 确认字段、add/edit/del 动作名与请求方式，再在此登记。
//   field.type: text | textarea | number | select | switch
//   delMethod: 'query' 表示删除走 GET {delUrl}?id=..（controller 里 input('param.id')）；
//              'body'   表示删除走 POST {delUrl} 且 body 带 id（input('post.id')）。

export const crudRegistry = {
  // 物流公司（已实测：sp_set_express；add POST name/code/status；del GET ?id=）
  'express/index': {
    canCreate: true,
    canEdit: true,
    canDelete: true,
    addUrl: '/admin/express/add',
    editUrl: '/admin/express/edit',
    delUrl: '/admin/express/del',
    delMethod: 'query',
    fields: [
      { key: 'name', label: '物流公司', type: 'text', required: true },
      { key: 'code', label: '编码', type: 'text', required: true },
      {
        key: 'status', label: '状态', type: 'select', required: true, default: 1,
        options: [[1, '启用'], [0, '停用']]
      }
    ]
  }
}
