import { defineStore } from 'pinia'

function readUser() {
  try { return JSON.parse(localStorage.getItem('merchant_user') || 'null') } catch (e) { return null }
}

export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('merchant_token') || '',
    name: localStorage.getItem('merchant_name') || '',
    avatar: '',
    userInfo: readUser(),
    menu: []
  }),
  actions: {
    // data = login 成功返回的 data：{ token, userInfo:{...}, menu:[树] }
    setLogin(data) {
      this.token = data.token
      localStorage.setItem('merchant_token', data.token)
      // merchant_bound：记录登录那一刻的 PC 站登录态（cookie token，未登录 PC 记 anon）。
      // 路由守卫据此检测 PC 账号是否切换/登出，变了就作废商户会话
      localStorage.setItem('merchant_bound', document.cookie.match(/(?:^|;\s*)token=([^;]+)/)?.[1] || 'anon')
      const ui = data.userInfo || {}
      this.userInfo = ui
      this.name = ui.userName || ui.nickname || ''
      this.avatar = ui.avatar || ''
      localStorage.setItem('merchant_name', this.name)
      localStorage.setItem('merchant_user', JSON.stringify(ui))
      this.menu = data.menu || []
      localStorage.setItem('merchant_menu', JSON.stringify(this.menu))
    },
    // 刷新页面后 token 仍在但 store 内存被清空：从 localStorage 还原菜单与商户信息
    hydrate() {
      if (this.token && this.menu.length === 0) {
        try {
          const raw = localStorage.getItem('merchant_menu')
          if (raw) this.menu = JSON.parse(raw)
        } catch (e) { this.menu = [] }
      }
      if (this.token && !this.userInfo) this.userInfo = readUser()
    },
    logout() {
      this.token = ''
      this.name = ''
      this.userInfo = null
      this.menu = []
      localStorage.removeItem('merchant_token')
      localStorage.removeItem('merchant_name')
      localStorage.removeItem('merchant_user')
      localStorage.removeItem('merchant_menu')
      localStorage.removeItem('merchant_bound')
    }
  }
})
