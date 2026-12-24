import { createApp } from 'vue'
import { createPinia } from 'pinia'
import ElementPlus from 'element-plus'
import zhCn from 'element-plus/es/locale/lang/zh-cn'
import 'element-plus/dist/index.css'
import * as ElementPlusIconsVue from '@element-plus/icons-vue'

import App from './App.vue'
import router from './router'
import './config' // 确保读取 window.APP_CONFIG
import './styles/admin-font.css' // 字号基线（必须在 element-plus/dist/index.css 之后）

const app = createApp(App)
for (const [name, comp] of Object.entries(ElementPlusIconsVue)) app.component(name, comp)

app.use(createPinia())
app.use(router)
app.use(ElementPlus, { locale: zhCn })
app.mount('#app')
