// usePageSetting：后台分页设置全局缓存，供分页条显示当前每页条数与可选档位
import { reactive } from 'vue'
import request from '@/utils/request'

// pageSetting：key 形如 page_admin_goods_index，值是每页条数；page_size_options 是候选项数组
export const pageSetting = reactive({})

// loadPageSetting：从系统设置接口读 page 分组，失败时保留旧值不阻断页面
export async function loadPageSetting() {
  try {
    // 系统设置接口在 GET 时已经返回 page 分组
    const data = await request.get('/admin/system/index')
    // 先合并原始分组，里面含各模块条数与候选项 JSON
    Object.assign(pageSetting, data?.page || {})
    // 候选项在库里都是 JSON 字符串：全局的 page_size_options + 各模块 page_<模块>_options
    for (const key of Object.keys(pageSetting)) {
      // 只处理档位键，避免动 page_admin_goods_index 这类纯数字配置
      if (key !== 'page_size_options' && !key.endsWith('_options')) continue
      // 取出原始值
      const raw = pageSetting[key]
      try {
        // 字符串要 parse，数组直接用，异常按空数组处理
        pageSetting[key] = typeof raw === 'string' ? JSON.parse(raw || '[]') : (raw || [])
      } catch (e) {
        // 解析失败不影响其它配置
        pageSetting[key] = []
      }
    }
  } catch (e) { /* 读取失败不影响列表 */ }
}

// refreshPageSetting：保存分页设置后重新拉取，让分页条显示值同步更新
export async function refreshPageSetting() {
  // 复用同一套读取逻辑，避免两处口径不一致
  await loadPageSetting()
}
