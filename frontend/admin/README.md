# frontend-admin — 自建管理后台源

由于线上 `public/backend` 的 aminui 后台源已不可得，本项目从零搭一套
**Vue3 + Element Plus + Vite、config 驱动**的管理后台，对接本机后端接口，
作为可维护的替代源。**分阶段推进，先有可运行骨架，再逐屏补业务。**

## 它对应线上什么
- 产物目录：构建输出 `dist/` 部署后覆盖线上 `public/backend/`（见下方部署）。
- 运行时配置：`public/config.js` → `window.APP_CONFIG`（生产可被服务器覆盖，逻辑同 aminui）。

## 技术栈
Vue3 / vue-router(hash) / pinia / Element Plus / axios / Vite

## 后端接口契约（已从线上 aminui 编译包 + 实机往返确认）
- 验证码：`GET {API_URL}/admin/login/captcha` → `{code:0, data:{img(base64 png), key}}`
- 登录：`POST {API_URL}/admin/login/doLogin`，body=`username/password/captcha/key`
  （`captcha`+`key` 必填，`_skip_cap` 无效）→ 成功 `code:0`、`data:{ token, userInfo:{...}, menu:[树] }`
- 鉴权：请求头 `Authorization: Bearer <token>`
- 后台核心：`{API_URL}/admin/<controller>/<action>`
- 插件模块：`{API_URL}/addons/<插件名>/admin.xxx/<action>`
- 统一返回：`code==0` 成功(拦截器取 data)；负码为业务错误(拦截器提示 msg 并 reject)

## 常用命令
```bash
cd frontend-admin
npm install          # 首次
npm run dev          # 本地开发（已配 proxy 指向线上，/admin /login /addons 转发）
npm run build        # 产出 dist/
```

## 部署（dist → public/backend）
新源产物结构与线上 backend 布局一致（index.html + config.js 留在根，js 进 js/）。
上线方式建议：先在本机 `npm run build`，把 `dist/` 下内容整份传服务器覆盖
`public/backend/`（保持 config.js 的同源默认值），
然后清前端缓存/强刷。

> 注意：源与产物只在"我们的源能构建出的后台"这个层面上与 aminui 等价，
> 不是 aminui 逐字节复刻。业务屏需按后端返回的菜单/接口逐步补。

## 当前进度（Phase 1 骨架）
- [x] 工程配置（vite/入口/config 加载/路由/状态/axios）
- [x] 登录页、主布局(侧边菜单)、仪表盘占位、退出
- [ ] 后端真实菜单动态路由
- [ ] 各业务模块屏（商品/订单/商户/采购/BOM/报价/供货 等，逐项接入 /admin、/addons 接口）
