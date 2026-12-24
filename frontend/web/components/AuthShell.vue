<template>
  <div class="auth">
    <aside class="auth-brand">
      <div class="auth-brand-bg"></div>
      <div class="auth-brand-inner">
        <div class="auth-logo"><img :src="logo" alt="电子元器件之家" /></div>
        <h2 class="auth-title">{{ brandTitle }}</h2>
        <p class="auth-slogan">专注连接器现货供应 · 一站式电子元器件采购平台</p>
        <ul class="auth-feats">
          <li><i class="layui-icon layui-icon-ok-circle"></i><span>品种齐全，购物轻松</span></li>
          <li><i class="layui-icon layui-icon-ok-circle"></i><span>多仓直发，极速配送</span></li>
          <li><i class="layui-icon layui-icon-ok-circle"></i><span>正品行货，精致服务</span></li>
          <li><i class="layui-icon layui-icon-ok-circle"></i><span>天天低价，畅选无忧</span></li>
        </ul>
      </div>
      <div class="auth-brand-foot">© 2026 {{ brandTitle }} · 版权所有</div>
    </aside>

    <main class="auth-main">
      <div class="auth-card">
        <div class="auth-tabs">
          <NuxtLink :to="`/login${redirectQuery}`" class="auth-tab" :class="{ on: active === 'login' }">登录</NuxtLink>
          <NuxtLink :to="`/register${redirectQuery}`" class="auth-tab" :class="{ on: active === 'register' }">注册</NuxtLink>
        </div>
        <div class="auth-body">
          <slot />
        </div>
      </div>
      <div class="auth-foot">Copyright © 2026. 本商城由 {{ brandTitle }} 驱动</div>
    </main>
  </div>
</template>

<script setup lang="ts">
defineProps<{ active: 'login' | 'register' }>()
const route = useRoute()
const redirectQuery = computed(() => {
  const r = route.query.redirect
  return r ? `?redirect=${encodeURIComponent(String(r))}` : ''
})
const logo = '/statics/home/default/image/logo.png'
const { conf } = useSite()
const brandTitle = computed(() => conf.value?.title || conf.value?.name || '电子元器件之家')
</script>

<style scoped>
.auth {
  min-height: 100vh;
  display: flex;
  background: var(--c-bg);
}
.auth-brand {
  position: relative;
  width: 44%;
  max-width: 620px;
  min-width: 380px;
  color: #fff;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.auth-brand-bg {
  position: absolute;
  inset: 0;
  background:
    radial-gradient(120% 90% at 15% 0%, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0) 55%),
    radial-gradient(90% 70% at 100% 100%, rgba(0, 190, 255, 0.35) 0%, rgba(0, 190, 255, 0) 60%),
    linear-gradient(158deg, #07406f 0%, #0a6bb4 48%, var(--c-accent) 100%);
}
.auth-brand-bg::after {
  content: '';
  position: absolute;
  inset: 0;
  background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'><g fill='none' stroke='rgba(255,255,255,0.09)' stroke-width='1'><path d='M0 30h120M0 60h120M0 90h120M30 0v120M60 0v120M90 0v120'/></g></svg>");
  opacity: 0.5;
}
.auth-brand-inner {
  position: relative;
  z-index: 1;
  padding: 0 56px;
}
.auth-logo {
  display: inline-block;
  background: #fff;
  border-radius: var(--r-md);
  padding: 12px 18px;
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.18);
}
.auth-logo img {
  height: 42px;
  display: block;
}
.auth-title {
  font-size: 34.5px;
  font-weight: 800;
  letter-spacing: 1px;
  margin: 26px 0 10px;
  color: #fff;
}
.auth-slogan {
  font-size: 15.5px;
  line-height: 1.7;
  color: rgba(255, 255, 255, 0.82);
  margin: 0 0 30px;
}
.auth-feats {
  list-style: none;
  margin: 0;
  padding: 0;
}
.auth-feats li {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 15.5px;
  color: rgba(255, 255, 255, 0.92);
  margin-bottom: 14px;
}
.auth-feats li i {
  font-size: 20.5px;
  color: #8fe0ff;
}
.auth-brand-foot {
  position: absolute;
  left: 56px;
  bottom: 26px;
  z-index: 1;
  font-size: 12.5px;
  color: rgba(255, 255, 255, 0.6);
}

.auth-main {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
}
.auth-card {
  width: 100%;
  max-width: 430px;
  background: #fff;
  border-radius: var(--r-md);
  padding: 30px 34px 34px;
  box-shadow: 0 24px 60px rgba(11, 62, 105, 0.14);
}
.auth-tabs {
  display: flex;
  gap: 26px;
  border-bottom: 1px solid #eef0f3;
  margin-bottom: 26px;
}
.auth-tab {
  position: relative;
  padding: 6px 2px 14px;
  font-size: 21.5px;
  font-weight: 700;
  color: var(--c-label);
  text-decoration: none;
}
.auth-tab.on {
  color: #1f2329;
}
.auth-tab.on::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -1px;
  height: 3px;
  border-radius: var(--r-xs);
  background: linear-gradient(90deg, var(--c-accent), #35baf6);
}
.auth-foot {
  margin-top: 22px;
  font-size: 12.5px;
  color: var(--c-label);
}
/* ---- 表单（作用于插槽内容） ---- */
.auth-body :deep(.af-field) {
  display: flex;
  align-items: center;
  height: 48px;
  border: 1px solid #e3e8ee;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
  margin-bottom: 16px;
  overflow: hidden;
}
.auth-body :deep(.af-field:focus-within) {
  border-color: var(--c-accent);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(0, 148, 232, 0.12);
}
.auth-body :deep(.af-icon) {
  flex: none;
  padding-left: 14px;
  font-size: 18.5px;
  color: var(--c-label);
}
.auth-body :deep(.af-input) {
  flex: 1;
  min-width: 0;
  height: 100%;
  border: none;
  outline: none;
  background: transparent;
  padding: 0 14px;
  font-size: 15.5px;
  color: #1f2329;
}
.auth-body :deep(.af-input::placeholder) {
  color: var(--c-label);
}
.auth-body :deep(.af-code) {
  flex: none;
  align-self: stretch;
  border: none;
  border-left: 1px solid #e3e8ee;
  background: transparent;
  padding: 0 16px;
  font-size: 14.5px;
  color: var(--c-accent);
  cursor: pointer;
}
.auth-body :deep(.af-code:disabled) {
  color: var(--c-label);
  cursor: not-allowed;
}
.auth-body :deep(.af-error) {
  color: #e93323;
  font-size: 13.5px;
  margin: 0 0 12px;
}
.auth-body :deep(.af-submit) {
  width: 100%;
  height: 48px;
  border: none;
  border-radius: var(--r-sm);
  background: linear-gradient(90deg, var(--c-accent), #35baf6);
  color: #fff;
  font-size: 16.5px;
  font-weight: 600;
  letter-spacing: 2px;
  cursor: pointer;
  box-shadow: 0 10px 22px rgba(0, 148, 232, 0.28);
  transition: filter 0.15s, transform 0.05s;
}
.auth-body :deep(.af-submit:hover) {
  filter: brightness(1.05);
}
.auth-body :deep(.af-submit:active) {
  transform: translateY(1px);
}
.auth-body :deep(.af-submit:disabled) {
  opacity: 0.6;
  cursor: not-allowed;
  box-shadow: none;
}
.auth-body :deep(.af-links) {
  display: flex;
  justify-content: space-between;
  margin-top: 16px;
  font-size: 13.5px;
}
.auth-body :deep(.af-links a) {
  color: var(--c-accent);
  text-decoration: none;
}
.auth-body :deep(.af-links a:hover) {
  text-decoration: underline;
}
.auth-body :deep(.af-agree) {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 4px 0 16px;
  font-size: 13.5px;
  color: #646a73;
  line-height: 1.5;
}
.auth-body :deep(.af-agree input) {
  width: 16px;
  height: 16px;
  flex: none;
}
.auth-body :deep(.af-agree a) {
  color: var(--c-accent);
  text-decoration: none;
}

@media (max-width: 900px) {
  .auth-brand {
    display: none;
  }
  .auth-main {
    padding: 30px 16px;
  }
}
</style>
