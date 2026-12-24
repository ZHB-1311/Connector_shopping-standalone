import request from '@/utils/request'

// aminui 后台接口契约（从线上编译包逆向确认）：
// 登录 POST /admin/login/doLogin，验证码 /admin/login/captcha，
// 鉴权 Authorization: Bearer <token>；核心 /admin/<ctrl>/<act>，插件 /addons/<名>/admin.xxx/<act>
export const login = (data) => request.post('/admin/login/doLogin', data)
export const captcha = () => request.get('/admin/login/captcha')
export const logout = () => request.post('/admin/login/logout')

export const getAdminList = (data) => request.post('/admin/admin/index', data)
export const getHomeStat = () => request.get('/admin/index')
