// 生产环境运行时可覆盖运行配置（会被构建原样拷贝到 dist/config.js）
// 详情见 src/config/index.js
window.APP_CONFIG = {
  APP_NAME: '商户中心',
  // API_URL 留空 = 同源：商户后台页与 /merchant API 在同一站点（同源）上
  API_URL: ''
}
