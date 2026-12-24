<template>
  <SettingsPanel endpoint="/admin/system/index" title="系统设置" :sections="sections" />
</template>

<script setup>
import SettingsPanel from '@/components/SettingsPanel.vue'
import { pageSetting, refreshPageSetting } from '@/composables/usePageSetting'

const onOff = [
  { label: '开启', value: 1 },
  { label: '关闭', value: 2 }
]

// 字段与顺序对齐旧后台「系统设置」页（el-tabs 四段，每段独立保存）
const sections = [
  {
    key: 'base',
    label: '网站设置',
    labelWidth: '200px',
    fields: [
      { key: 'is_open', label: '站点开启', type: 'radio', valueType: 'number', options: onOff },
      { key: 'join_sms', label: '入驻审核短信', type: 'radio', valueType: 'number', options: onOff },
      { key: 'website_title', label: '网站名称', width: 500 },
      { key: 'website_url', label: '网站地址', width: 500 },
      { key: 'h5_domain', label: 'H5地址', width: 500 },
      { key: 'icp_no', label: 'ICP备案号', width: 500 },
      { key: 'police_no', label: '公安备案号', width: 500 },
      { key: 'address', label: '公司地址', type: 'textarea', rows: 3, width: 500 },
      { key: 'tel', label: '联系电话', width: 500 },
      { key: 'email', label: '邮箱', width: 500 },
      { key: 'website_key', label: '网站关键字', width: 500 },
      { key: 'website_desc', label: '网站描述', type: 'textarea', rows: 3, width: 500 },
      { key: 'census_code', label: '统计代码', type: 'textarea', rows: 3, width: 500 },
      { key: 'intcate', label: '积分商城产品分类', type: 'textarea', rows: 6, width: 500, hint: '一行一条，如 1,自有商品' },
      { key: 'xvni', label: '虚拟产品倍数', type: 'number', step: 0.01, width: 120, hint: '规则：数值为当前产品倍数，如当前产品3000个，总数即倍数*当前产品数' },
      { key: 'price1', label: '1+价格倍数', type: 'number', step: 0.01, width: 120 },
      { key: 'price100', label: '100+价格倍数', type: 'number', step: 0.01, width: 120 },
      { key: 'price1000', label: '1000+价格倍数', type: 'number', step: 0.01, width: 120 },
      { key: 'price10000', label: '10000+价格倍数', type: 'number', step: 0.01, width: 120 }
    ]
  },
  {
    key: 'shop_base',
    label: '商城基础设置',
    labelWidth: '220px',
    fields: [
      { key: 'auto_receive_time', label: '自动收货时间', type: 'number', suffix: '天', width: 160 },
      { key: 'auto_goods_appraise', label: '自动好评时间', type: 'number', suffix: '天', width: 160 },
      { key: 'warning_store', label: '警戒库存数', type: 'number', width: 160 },
      { key: 'com_unpaid_cancel_time', label: '普通商品未支付取消订单时间', type: 'number', suffix: '小时', width: 160 },
      { key: 'cut_unpaid_cancel_time', label: '砍价未支付取消订单时间', type: 'number', suffix: '小时', width: 160 },
      { key: 'seckill_unpaid_cancel_time', label: '秒杀未支付订单取消时间', type: 'number', suffix: '小时', width: 160 },
      { key: 'collage_unpaid_cancel_time', label: '拼团未支付取消订单时间', type: 'number', suffix: '小时', width: 160 },
      { key: 'recharge_balance_cancel_time', label: '余额充值未支付订单取消时间', type: 'number', suffix: '小时', width: 160 }
    ]
  },
  {
    key: 'shop_user_level',
    label: '用户等级配置',
    labelWidth: '200px',
    fields: [
      { key: 'user_level_open', label: '用户等级启用', type: 'radio', valueType: 'number', options: onOff },
      { key: 'give_points', label: '每消费1元赠送经验值', type: 'number', width: 160 }
    ]
  },
  {
    key: 'shop_refund',
    label: '售后退款配置',
    labelWidth: '180px',
    fields: [
      { key: 'refund_validate_day', label: '售后有效期', type: 'number', suffix: '天', width: 160 },
      { key: 'receive_user', label: '退货收货人姓名', width: 500 },
      { key: 'receive_address', label: '退货收货人地址', width: 500 },
      { key: 'receive_phone', label: '退货收货人电话', width: 500 },
      { key: 'only_refund', label: '仅退款原因', type: 'textarea', rows: 6, width: 500, hint: '一行一条' },
      { key: 'goods_refund', label: '退货退款原因', type: 'textarea', rows: 6, width: 500, hint: '一行一条' }
    ]
  }
]

// 水印设置（2026-11-16）：图片 / PDF 各一个开关按钮，拨动即保存、即时生效。
// 关闭后普通用户直接看到 /storage 下的原图与原 PDF，不再请求/生成 watermark_image_cache；
// 已有缓存文件保留，重新打开立即可用。后台/商户端本来就显示原图，不受影响。
sections.push({
  key: 'watermark',
  label: '水印设置',
  labelWidth: '160px',
  fields: [
    {
      key: 'wm_image_open', label: '图片水印', type: 'switch',
      hint: '关闭后，前台商品图直接显示原图（不做水印），列表缩略图同样跟随'
    },
    {
      key: 'wm_pdf_open', label: 'PDF 水印', type: 'switch',
      hint: '关闭后，前台下载的数据手册/工程图 PDF 直接给原文件，不再加水印'
    }
  ],
  // beforeSave：整段保存时补齐缺失的键（值是 undefined 时 buildPayload 会提交空串，
  // 后端 saveSystem 会把空串写进库 → switchOpen 读到空值，开关状态就乱了）。
  // 这里统一兜底成 '1'（开启），与「缺配置按开启」的后端口径一致。
  transformPayload(form) {
    // 只提交本页两个键，缺的补 1
    return {
      wm_image_open: form.wm_image_open ?? 1,
      wm_pdf_open: form.wm_pdf_open ?? 1
    }
  }
})

// 会员配置（2026-11-16）：设置普通用户可免费浏览的翻页数量；0 表示不限制，会员不受限制。
// 首次保存时后端会自动补插 sp_sys_setting 配置行（saveSystem 本身只 UPDATE）。
sections.push({
  key: 'member',
  label: '会员配置',
  labelWidth: '180px',
  fields: [
    // free_view_pages：整数页数，min=0 允许填 0 关闭限制
    { key: 'free_view_pages', label: '展示翻页数量', type: 'number', valueType: 'number',
      min: 0, step: 1, precision: 0, width: 180, suffix: '页',
      hint: '普通用户/游客最多可浏览的页数；0 表示不限制。会员（VIP 或员工）不受限制。' }
  ]
})

// 其他设置（2026-11-24）：分类页列表视图的优惠券列默认显隐；开关拨动即保存
sections.push({
  // key 必须和后端 GET 返回的分组名一致，否则面板取不到值、开关一律显示关闭
  key: 'other',
  // 页签标题
  label: '其他设置',
  // 标签宽度，和会员配置保持同一节奏
  labelWidth: '180px',
  // 本段两个开关：券列显隐 + 日期筛选显隐
  fields: [
    // 开关字段：拨动即保存，1=显示优惠券列、2=整列隐藏
    {
      // 写库用的配置键，后端按它补插/更新 sp_sys_setting
      key: 'coupon_col_show',
      // 表单文案
      label: '商品列表优惠券列',
      // 用 el-switch，SettingsSection 拨动后会自动 emit('save')
      type: 'switch',
      // 开启时文字
      activeText: '显示',
      // 关闭时文字
      inactiveText: '隐藏',
      // 帮助文案：前台按钮已移除，开关就是最终口径，不再提「用户可临时切换」
      hint: '控制分类页列表视图的优惠券列显隐；关闭后列表不显示券胶囊，前台不再提供临时切换按钮。'
    },
    // 新增：日期筛选开关，1=前台显示「添加时间」、2=完全不渲染
    {
      // 新配置键，和 coupon_col_show 同属 other 分组
      key: 'cate_date_filter_open',
      // 运营看到的标签，与优惠券列并列
      label: '商品列表日期筛选',
      // 复用同一个 el-switch 壳子，值同样是 1/2
      type: 'switch',
      // 开启时文案
      activeText: '显示',
      // 关闭时文案
      inactiveText: '隐藏',
      // 帮助文案写清筛选字段与位置，避免运营猜
      hint: '控制分类页工具栏「添加时间」起止日期；按商品创建时间筛选，关闭后前台不显示该控件。'
    }
  ],
  // transformPayload：本段两个开关一起提交，缺值都按 1（显示）兜底，避免空串覆盖已有配置
  transformPayload(form) {
    // 返回值就是 POST /admin/system/index 的整个 payload
    return {
      // 没取到值时按 1（显示）兜底，避免 undefined 被写成空串
      coupon_col_show: form.coupon_col_show ?? 1,
      // 新开关同理：未配置时按显示，和 WebCommon 的缺省口径一致
      cate_date_filter_open: form.cate_date_filter_open ?? 1
    }
  }
})

// 各端原生档位：后台/前台其它页面用 10/20/50，商户端多一档 100，分类页用前台的 72/102/126
const ADMIN_SIZES = [10, 20, 50]
const MERCHANT_SIZES = [10, 20, 50, 100]
const CATE_SIZES = [72, 102, 126]

// PAGE_MODULES：项目里有分页的模块登记表；sizes 是该模块自己的下拉档位
const PAGE_MODULES = [
  // 后台：商品/订单/用户/商户申请/退款/询价/BOM/信息单/评价/日志等
  { key: 'admin_goods_index', label: '后台 · 商品管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_order_index', label: '后台 · 订单管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_user_index', label: '后台 · 用户管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_seller_apply', label: '后台 · 商户申请', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_refund_index', label: '后台 · 退款管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_quotation_index', label: '后台 · 询价管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_bom_index', label: '后台 · BOM 管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_cart_index', label: '后台 · 信息单管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_appraise_index', label: '后台 · 评价管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_user_log_index', label: '后台 · 操作日志', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_article_index', label: '后台 · 文章管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_message_index', label: '后台 · 消息管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_announcement_index', label: '后台 · 公告管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_com_images_index', label: '后台 · 素材图片', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_journal_index', label: '后台 · 期刊管理', size: 20, sizes: ADMIN_SIZES },
  { key: 'admin_poster_index', label: '后台 · 海报设置', size: 20, sizes: ADMIN_SIZES },
  // 前台：分类商品用前台同款 72/102/126，其余用 10/20/50
  { key: 'api_web_cate_goods', label: '前台 · 分类商品（上限随候选项）', size: 72, sizes: CATE_SIZES },
  { key: 'api_web_supply_index', label: '前台 · 供应列表', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_market_saleIndex', label: '前台 · 市场出售', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_purchase_index', label: '前台 · 求购列表', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_journal_index', label: '前台 · 行业期刊', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_journal_cate', label: '前台 · 期刊分类', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_article_index', label: '前台 · 文章列表', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_store_product', label: '前台 · 店铺商品', size: 20, sizes: ADMIN_SIZES },
  { key: 'api_web_integral_index', label: '前台 · 积分商城', size: 20, sizes: ADMIN_SIZES },
  // 商户端
  { key: 'merchant_goods_index', label: '商户 · 商品管理', size: 20, sizes: MERCHANT_SIZES },
  { key: 'merchant_order_index', label: '商户 · 订单管理', size: 20, sizes: MERCHANT_SIZES }
]

// moduleSizes：取某个模块自己的档位；后台存过就用存过的，没存过用该模块原生档位
function moduleSizes(m) {
  // 每个模块的档位单独存一个配置键，避免所有模块共用一套
  const key = 'page_' + m.key + '_options'
  // 后台下发的是数组，空数组视为没配过
  const raw = Array.isArray(pageSetting[key]) && pageSetting[key].length ? [...pageSetting[key]] : [...m.sizes]
  // 分类页再并入公共档位，历史数据只存了 page_size_options 时也能看到 1000
  if (m.key === 'api_web_cate_goods' && Array.isArray(pageSetting.page_size_options)) {
    raw.push(...pageSetting.page_size_options)
  }
  // 已保存的当前值必须出现在下拉里，否则设置 1000 后回显会丢
  const current = Number(pageSetting['page_' + m.key])
  if (Number.isInteger(current) && current >= 5 && current <= 1000) raw.push(current)
  // 转数字、过滤非法值、去重排序
  return Array.from(new Set(raw.map(Number)))
    .filter((n) => Number.isInteger(n) && n >= 5 && n <= 1000)
    .sort((a, b) => a - b)
}

// moduleOptions：某个模块的下拉档位，底部保留添加入口；每行带行内删除图标
function moduleOptions(m) {
  // 只把这个模块自己的档位转成 el-option，deletable 控制行尾垃圾桶
  const normal = moduleSizes(m).map((n) => ({ label: n + ' 条/页', value: n, deletable: true }))
  // 添加入口固定在最底下
  return [...normal, { label: '＋ 添加自定义条数', value: '__add_custom__' }]
}

// addCustomSize：给指定模块追加自定义档位，只影响这个模块的下拉框
function addCustomSize(m, n) {
  // 每个模块独立的配置键
  const key = 'page_' + m.key + '_options'
  // 取该模块当前档位
  const list = moduleSizes(m)
  // 已经有就不重复加
  if (list.includes(n)) return
  // 写回该模块的响应式缓存，只这里立即出现新档位
  pageSetting[key] = [...list, n].sort((a, b) => a - b)
}

// deleteCustomSize：删掉某个模块的档位；至少保留一项，避免下拉为空
function deleteCustomSize(m, n) {
  // 每个模块独立的配置键
  const key = 'page_' + m.key + '_options'
  // 取该模块当前档位
  const list = moduleSizes(m)
  // 不存在就提示，避免静默失败
  if (!list.includes(n)) return { ok: false, msg: '候选项里没有 ' + n }
  // 至少保留一个档位，否则下拉无法选择
  if (list.length <= 1) return { ok: false, msg: '至少保留一个档位' }
  // 写回删掉后的档位
  const next = list.filter((x) => x !== n)
  pageSetting[key] = next
  // 当前模块如果正选中被删的值，回退到剩余档位的第一项
  let fallback
  if (Number(pageSetting['page_' + m.key]) === n) {
    pageSetting['page_' + m.key] = next[0]
    fallback = next[0]
  }
  return { ok: true, fallback, msg: '已删除 ' + n + '，点「立即保存」后生效' }
}

// 把登记表转成 SettingsPanel 认识的字段：每个模块一个可编辑的下拉框
sections.push({
  // key 决定从后端 data.page 分组取值，必须叫 page
  key: 'page',
  // 页签标题
  label: '分页设置',
  // 标签宽度，模块名较长
  labelWidth: '300px',
  // 操作提示
  tips: ['每个模块只显示自己的档位；下拉每行悬浮显示红色垃圾桶可删除，底部「＋ 添加自定义条数」可新增。保存后立即生效。'],
  // 每个模块生成一个下拉字段
  fields: PAGE_MODULES.map((m) => ({
    // 提交给后端的配置键
    key: 'page_' + m.key,
    // 页面显示的模块名
    label: m.label,
    // 用下拉框选，避免手输非法值
    type: 'select',
    // 让表单拿到数字而不是字符串
    valueType: 'number',
    // 没保存过就按该模块原来的默认值
    default: m.size,
    // 选项函数：该模块自己的档位 + 最底下的添加入口
    options: () => moduleOptions(m),
    // 标记这个下拉框支持添加/删除自定义档位
    addCustom: true,
    // 新增档位只写回当前模块
    onAdd: (n) => addCustomSize(m, n),
    // 删除自定义档位，返回是否成功及选中值回退
    onDelete: (n) => deleteCustomSize(m, n)
  })),
  // transformPayload：只提交本页配置，避免带进 base.default_price_mode 触发全库重算
  transformPayload(form) {
    // 收集本页所有模块的值
    const payload = {}
    // 同时收集每个模块自己的档位
    const optionPayload = {}
    // 逐个模块校验后写入
    for (const m of PAGE_MODULES) {
      // 拼出配置键
      const key = 'page_' + m.key
      // 表单里是数字，Number 兜底
      const n = Number(form[key])
      // 非法值退回登记表的默认值
      payload[key] = Number.isInteger(n) && n >= 5 && n <= 1000 ? n : m.size
      // 各模块档位单独存，后面整体 JSON 字符串提交
      optionPayload[key + '_options'] = moduleSizes(m)
    }
    // 同一次提交把档位也存下来，新增的档位下次刷新仍在
    return {
      // request.js 用 URLSearchParams 提交，对象必须自己 stringify，否则后端只收到 [object Object]
      page_settings: JSON.stringify(payload),
      // 各模块自己的下拉档位，同样整体 stringify
      page_option_settings: JSON.stringify(optionPayload),
      // 分类页公共配置仍用这一个键，供前台直接使用
      page_size_options: JSON.stringify(moduleSizes(PAGE_MODULES.find((m) => m.key === 'api_web_cate_goods')))
    }
  },
  // afterSave：保存成功后刷新全局缓存，分页条显示值跟着变
  afterSave() {
    // 重新拉一次 page 分组
    refreshPageSetting()
  }
})
</script>
