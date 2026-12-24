import { defineStore } from 'pinia'

// 首页标签（可关闭；全部关闭后会自动补回，保证至少有一个标签）
const HOME = { path: '/dashboard', title: '首页概览', name: 'dashboard', closable: true }

// 顶部多标签栏状态。tabs 为打开顺序；cached 供 keep-alive :include 使用。
export const useTabsStore = defineStore('tabs', {
  state: () => ({ tabs: [{ ...HOME }] }),
  getters: {
    cached: (s) => s.tabs.map((t) => t.name).filter(Boolean)
  },
  actions: {
    addTab(tab) {
      if (!tab || !tab.path) return
      const exist = this.tabs.find((t) => t.path === tab.path)
      if (exist) {
        if (tab.title && exist.title !== tab.title && tab.path !== HOME.path) exist.title = tab.title
        return
      }
      this.tabs.push({
        path: tab.path,
        title: tab.title || tab.path,
        name: tab.name || tab.path,
        closable: true
      })
    },
    // 关闭标签；若关闭的是当前标签，返回应切换到的路径，否则返回 null
    closeTab(path, activePath) {
      const i = this.tabs.findIndex((t) => t.path === path)
      if (i < 0) return null
      const wasActive = path === activePath
      this.tabs.splice(i, 1)
      // 全部关完则补回首页，保证始终有一个标签
      if (this.tabs.length === 0) {
        this.tabs.push({ ...HOME })
        // 关的是当前标签：需要跳到首页，否则会出现「标签显示首页、内容仍是原页」
        return wasActive ? HOME.path : null
      }
      if (!wasActive) return null
      const next = this.tabs[i - 1] || this.tabs[i] || HOME
      return next.path
    },
    // 关闭除当前页与首页外的全部标签
    closeOthers(path) {
      this.tabs = this.tabs.filter((t) => t.path === path || t.path === HOME.path)
    },
    // 关闭全部，仅保留首页
    closeAll() {
      this.tabs = [{ ...HOME }]
    },
    reset() {
      this.tabs = [{ ...HOME }]
    }
  }
})
