// 定制页注册表：key = 后端菜单叶子的 component 字段，value = 该屏的 Vue 组件 import。
// router/dynamic.js 注册动态路由时会优先查这里：命中则用定制页，未命中仍回退到通用壳 ListPage.vue。
//
// 这就是「逐屏定制实现」的入口：每新增一屏定制源码，就在此登记一条。
// 顺序按业务分组排列，便于查找。
//
// 命名约定：键名与后端 sp_admin_node.component 完全一致（已查库核对，无前导斜杠）；
// 文件路径用 views/<component-dir>/index.vue（system/* 等多叶子场景视情况细分）。
export const customScreens = {
  // ============ 运费管理（独立模块，2026-12-22） ============
  // 运费管理页：Tab 聚合运费模板 / 运费券 / 运费补差
  'freight/index': () => import('@/views/freight/index.vue'),

  // ============ 设置（13） ============
  'express/index': () => import('@/views/express/index.vue'),
  'shipping/index': () => import('@/views/shipping/index.vue'),
  'sellerType/index': () => import('@/views/sellerType/index.vue'),
  'city/index': () => import('@/views/city/index.vue'),
  'comImages/index': () => import('@/views/comImages/index.vue'),
  'crontabApi/index': () => import('@/views/crontabApi/index.vue'),
  'customer/index': () => import('@/views/customer/index.vue'),
  // 设置-系统配置（9 屏，统一走 SystemSettings 通用配置壳，按 settingType 区分）
  'system/index': () => import('@/views/system/settingsIndex.vue'),
  'system/sms': () => import('@/views/system/settingsSms.vue'),
  'system/poster': () => import('@/views/system/settingsPoster.vue'),
  'system/pay': () => import('@/views/system/settingsPay.vue'),
  'system/express': () => import('@/views/system/settingsExpress.vue'),
  'system/agreement': () => import('@/views/system/settingsAgreement.vue'),
  'system/store': () => import('@/views/system/settingsStore.vue'),
  'system/temp': () => import('@/views/system/settingsTemp.vue'),

  // ============ 网站（13） ============
  'admin/index': () => import('@/views/admin/index.vue'),
  'role/index': () => import('@/views/role/index.vue'),
  'menu/index': () => import('@/views/menu/index.vue'),
  'articleCate/index': () => import('@/views/articleCate/index.vue'),
  'article/index': () => import('@/views/article/index.vue'),
  'help/index': () => import('@/views/help/index.vue'),
  'newsArticle/index': () => import('@/views/newsArticle/index.vue'),
  'announcement/index': () => import('@/views/announcement/index.vue'),
  'map/index': () => import('@/views/sitemap/index.vue'),
  'partner/index': () => import('@/views/partner/index.vue'),
  'adv/index': () => import('@/views/adv/index.vue'),
  'slider/index': () => import('@/views/slider/index.vue'),
  'decoration/index': () => import('@/views/decoration/index.vue'),
  // 热销品牌管理：component 与 sp_admin_node 登记值一致，漏登记会回退通用壳并 500
  'hotBrand/index': () => import('@/views/hotBrand/index.vue'),
  // 宣传栏管理：维护 sp_promo（前台 /promo 宣传栏卡片数据源）
  'promo/index': () => import('@/views/promo/index.vue'),
  'links/index': () => import('@/views/links/index.vue'),
  'goodsAdv/index': () => import('@/views/goodsAdv/index.vue'),
  'search/index': () => import('@/views/search/index.vue'),

  // ============ 商品（6） ============
  'goodsCate/index': () => import('@/views/goodsCate/index.vue'),
  'goodsAttr/index': () => import('@/views/goodsAttr/index.vue'),
  'goodsRule/index': () => import('@/views/goodsRule/index.vue'),
  'goods/index': () => import('@/views/goods/index.vue'),
  'poster/index': () => import('@/views/poster/index.vue'),

  // ============ 用户（7） ============
  'userGroup/index': () => import('@/views/userGroup/index.vue'),
  'userLevel/index': () => import('@/views/userLevel/index.vue'),
  'label/index': () => import('@/views/label/index.vue'),
  'user/index': () => import('@/views/user/index.vue'),
  'message/index': () => import('@/views/message/index.vue'),
  // 用户日志：key 必须与 sp_admin_node.component 完全一致，漏登记会回退通用壳并 500
  'userLog/index': () => import('@/views/userLog/index.vue'),

  // ============ 商户（6） ============
  // 每个 key 与 sp_admin_node.component 严格一致，漏登记会回退通用壳并 500
  'sellerMenu/index': () => import('@/views/sellerMenu/index.vue'),
  'seller/index': () => import('@/views/seller/index.vue'),
  'seller/apply': () => import('@/views/sellerApply/index.vue'),
  'seller/pageReg': () => import('@/views/sellerReg/index.vue'),
  'quality/index': () => import('@/views/quality/index.vue'),
  // 商户管理 → 新商品审核：专用审核页，复用 /admin/goods/index + /admin/goods/examine
  'goodsNewCheck/index': () => import('@/views/goodsNewCheck/index.vue'),

  // ============ 订单/财务（5） ============
  'order/index': () => import('@/views/order/index.vue'),
  'refund/index': () => import('@/views/refund/index.vue'),
  'financeLog/index': () => import('@/views/financeLog/index.vue'),
  'financeLog/withdraw': () => import('@/views/financeLog/withdraw.vue'),
  'financeLog/applyLog': () => import('@/views/financeLog/applyLog.vue'),

  // ============ 供采 ============
  // 用户出售 / 用户求购（含求购状态筛选与回收站） / 商城清仓 三个 Tab 同页
  'market/content': () => import('@/views/market/content.vue'),
  // 供应求购下的三个定制模块（BOM / 报价单 / 信息单）：漏登记会回退通用壳并 500
  'bom/index': () => import('@/views/bom/index.vue'),
  'quotation/index': () => import('@/views/quotation/index.vue'),
  'cart/index': () => import('@/views/cart/index.vue'),

  // ============ 期刊（3） ============
  'journal/index': () => import('@/views/journal/index.vue'),
  'journal/cates': () => import('@/views/journalCates/index.vue'),
  // 海报列表（菜单 node 354 /journal/posters）：漏登记会回退通用壳并请求 /admin/journal/posters（该动作不存在）
  'journal/posters': () => import('@/views/journal/posters.vue'),

  // ============ 首页（1） ============
  'index/home': () => import('@/views/home/index.vue'),

  // ============ 营销-优惠券（4） ============
  'coupon/index': () => import('@/views/coupon/index.vue'),
  'coupon/receive': () => import('@/views/couponReceive/index.vue'),
  'platformCoupon/index': () => import('@/views/platformCoupon/index.vue'),
  'platformCoupon/receive': () => import('@/views/platformCouponReceive/index.vue'),

  // ============ 营销-秒杀（2） ============
  'seckill/index': () => import('@/views/seckill/index.vue'),
  'seckill/time': () => import('@/views/seckillTime/index.vue'),

  // ============ 营销-拼团（2） ============
  'groupon/goods': () => import('@/views/grouponGoods/index.vue'),
  'groupon/order': () => import('@/views/grouponOrder/index.vue'),

  // ============ 营销-砍价（2） ============
  'bargain/goods': () => import('@/views/bargainGoods/index.vue'),
  'bargain/order': () => import('@/views/bargainOrder/index.vue'),

  // ============ 营销-会员（2） ============
  'vip/index': () => import('@/views/vipCard/index.vue'),
  'vip/order': () => import('@/views/vipOrder/index.vue'),

  // ============ 营销-积分（4） ============
  'integral/set': () => import('@/views/integralSet/index.vue'),
  'integral/sign': () => import('@/views/integralSign/index.vue'),
  'integral/goods': () => import('@/views/integralGoods/index.vue'),
  'integral/order': () => import('@/views/integralOrder/index.vue'),

  // ============ 分销（4） ============
  'agent/user': () => import('@/views/agentUser/index.vue'),
  'agent/goods': () => import('@/views/agentGoods/index.vue'),
  'agent/level': () => import('@/views/agentLevel/index.vue'),
  'agent/setting': () => import('@/views/agentSetting/index.vue'),

  // ============ 微信公众号（4） ============
  'wechat/index': () => import('@/views/wechat/index.vue'),
  'wechat/menu': () => import('@/views/wechat/menu.vue'),
  'wechat/reply': () => import('@/views/wechat/reply.vue'),
  'wechat/imageText': () => import('@/views/wechatImageText/index.vue'),

  // ============ 统计（2） ============
  'census/goods': () => import('@/views/census/index.vue'),
  'census/search': () => import('@/views/census/search.vue'),

  // ============ 商品扩展（4） ============
  'goodsBrands/index': () => import('@/views/goodsBrands/index.vue'),
  'goodsEnsure/index': () => import('@/views/goodsEnsure/index.vue'),
  'goodsAttr/seller': () => import('@/views/goodsAttrSeller/index.vue'),
  'good/index': () => import('@/views/good/index.vue'),

  // ============ 评价/客服（2） ============
  'appraise/index': () => import('@/views/appraise/index.vue'),
  'chat/index': () => import('@/views/chat/index.vue')
}
