// 读取运行时 config.js（window.APP_CONFIG，见 public/config.js），带本地默认值
// 生产：config.js 由部署方覆盖；开发：未加载时回退到此默认
const defaults = {
  APP_NAME: '商城系统',
  API_URL: '/'
}

function load() {
  const w = window.APP_CONFIG || {}
  return {
    APP_NAME: w.APP_NAME || defaults.APP_NAME,
    API_URL: (w.API_URL || defaults.API_URL).replace(/\/+$/, '')
  }
}

export const appConfig = load()
