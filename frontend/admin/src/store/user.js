import { defineStore } from 'pinia'
import request from '@/utils/request'

export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('backend_token') || '',
    name: localStorage.getItem('backend_name') || '',
    avatar: '',
    userInfo: null,
    menu: []
  }),
  actions: {
    // data = login 成功返回的 data：{ token, userInfo:{...}, menu:[树] }
    setLogin(data) {
      this.token = data.token
      localStorage.setItem('backend_token', data.token)
      const ui = data.userInfo || {}
      this.userInfo = ui
      this.name = ui.userName || ui.nickname || ''
      this.avatar = ui.avatar || ''
      localStorage.setItem('backend_name', this.name)
      this.menu = data.menu || []
      localStorage.setItem('backend_menu', JSON.stringify(this.menu))
      localStorage.setItem('backend_menu_ver', '2')
    },
    /** 重新拉取菜单：服务端改了菜单名后，刷新页面即可生效（不依赖退出重登） */
    async refreshMenu() {
      try {
        const data = await request.get('/admin/index/menu')
        if (Array.isArray(data) && data.length) {
          this.menu = data
          localStorage.setItem('backend_menu', JSON.stringify(data))
          return true
        }
      } catch (e) {
        /* 拉取失败时退回本地缓存 */
      }
      return false
    },
    // 刷新页面后 token 仍在但 store 内存被清空：从 localStorage 还原菜单
    hydrate() {
      if (this.token && this.menu.length === 0) {
        try {
          const raw = localStorage.getItem('backend_menu')
          if (raw) this.menu = JSON.parse(raw)
        } catch (e) { this.menu = [] }
      }
    },
    logout() {
      this.token = ''
      this.name = ''
      this.userInfo = null
      this.menu = []
      localStorage.removeItem('backend_token')
      localStorage.removeItem('backend_name')
      localStorage.removeItem('backend_menu')
      localStorage.removeItem('backend_menu_ver')
      localStorage.removeItem('admin_tabs')
    }
  }
})
