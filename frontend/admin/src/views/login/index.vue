<template>
  <div class="login_bg">
    <div class="login_adv" :style="{ backgroundImage: `url(${authBanner})` }">
      <div class="login_adv__title">
        <h2>电子元件之家</h2>
        <h4>高性能 / 精致 / 优雅</h4>
      </div>
      <div class="login_adv__mask"></div>
      <div class="login_adv__bottom">© V1.0.1</div>
    </div>
    <div class="login_main">
      <div class="login-form">
        <div class="login-header">
          <div class="logo">
            <img :src="logo" alt="电子元件之家" />
            <label>电子元件之家</label>
          </div>
        </div>
        <el-form ref="formRef" :model="form" :rules="rules" size="large" label-width="0">
          <el-form-item prop="username">
            <el-input v-model="form.username" placeholder="用户名 / 手机 / 邮箱" :prefix-icon="User" size="large" />
          </el-form-item>
          <el-form-item prop="password">
            <el-input v-model="form.password" type="password" placeholder="请输入密码" :prefix-icon="Lock" size="large" show-password @keyup.enter="submit" />
          </el-form-item>
          <el-form-item prop="captcha">
            <div class="captcha-row">
              <el-input v-model="form.captcha" placeholder="请输入验证码" :prefix-icon="Key" size="large" @keyup.enter="submit" />
              <img v-if="captchaImg" class="captcha-img" :src="captchaImg" title="点击刷新" @click="loadCaptcha" />
              <div v-else class="captcha-img captcha-img--empty" title="点击刷新" @click="loadCaptcha">点击获取</div>
            </div>
          </el-form-item>
          <el-form-item>
            <el-button class="login-btn" size="large" :loading="loading" @click="submit">登 录</el-button>
          </el-form-item>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { User, Lock, Key } from '@element-plus/icons-vue'
import { useUserStore } from '@/store/user'
import { captcha as fetchCaptcha } from '@/api/admin'
import request from '@/utils/request'
import authBanner from '@/assets/auth_banner.jpg'
import logo from '@/assets/logo.png'

const router = useRouter()
const userStore = useUserStore()
const formRef = ref()
const loading = ref(false)
const captchaImg = ref('')
const captchaReady = ref(false)
const form = reactive({ username: '', password: '', captcha: '', key: '' })
const rules = {
  username: [{ required: true, message: '请输入账号', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }]
}

async function loadCaptcha() {
  try {
    const d = await fetchCaptcha()
    if (d && d.img) {
      captchaImg.value = 'data:image/png;base64,' + d.img
      form.key = d.key
      form.captcha = ''
      captchaReady.value = true
    } else {
      captchaReady.value = false
    }
  } catch (e) {
    captchaReady.value = false
  }
}

async function submit() {
  try { await formRef.value.validate() } catch (e) { return }
  loading.value = true
  try {
    const body = { username: form.username, password: form.password }
    if (captchaReady.value) {
      body.captcha = form.captcha
      body.key = form.key
    } else {
      body._skip_cap = 1
    }
    const res = await request.post('/admin/login/doLogin', body)
    const data = res || {}
    const token = data.token
    if (!token) throw new Error('登录失败')
    userStore.setLogin(data)
    ElMessage.success('登录成功')
    router.push('/')
  } catch (e) {
    ElMessage.error(e?.message || '登录失败')
    loadCaptcha()
  } finally { loading.value = false }
}

onMounted(loadCaptcha)
</script>

<style scoped>
.login_bg {
  display: flex;
  height: 100vh;
  overflow: hidden;
  background: #fff;
}
.login_adv {
  flex: 1;
  position: relative;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  color: #fff;
}
.login_adv__mask {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0, 0, 0, 0.35) 0%, rgba(0, 0, 0, 0.15) 40%, rgba(0, 0, 0, 0.55) 100%);
}
.login_adv__title {
  position: absolute;
  top: 50px;
  left: 50px;
  z-index: 2;
}
.login_adv__title h2 {
  margin: 0;
  font-size: 40.5px;
  font-weight: 600;
  letter-spacing: 2px;
}
.login_adv__title h4 {
  margin: 12px 0 0;
  font-size: 16.5px;
  font-weight: 400;
  letter-spacing: 1px;
  opacity: 0.85;
}
.login_adv__bottom {
  position: absolute;
  left: 50px;
  bottom: 30px;
  z-index: 2;
  font-size: 13.5px;
  opacity: 0.75;
}
.login_main {
  width: 46%;
  min-width: 480px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.login-form {
  width: 440px;
  padding: 0 20px;
}
.login-header {
  margin-bottom: 40px;
}
.login-header .logo {
  display: flex;
  align-items: center;
  gap: 10px;
}
.login-header .logo img {
  width: 42px;
  height: 42px;
  object-fit: contain;
}
.login-header .logo label {
  font-size: 24.5px;
  font-weight: 600;
  color: #181c1e;
}
.captcha-row {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
}
.captcha-row .el-input {
  flex: 1;
}
.captcha-img {
  width: 120px;
  height: 40px;
  border-radius: 4px;
  cursor: pointer;
  object-fit: cover;
  flex-shrink: 0;
}
.captcha-img--empty {
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12.5px;
  color: #909399;
  background: #f5f7fa;
  border: 1px solid #dcdfe6;
}
.login-btn {
  width: 100%;
  height: 44px;
  font-size: 16.5px;
  letter-spacing: 4px;
  color: #fff;
  background: #536dfe;
  border-color: #536dfe;
}
.login-btn:hover,
.login-btn:focus {
  background: #4257cb;
  border-color: #4257cb;
  color: #fff;
}
@media (max-width: 900px) {
  .login_adv {
    display: none;
  }
  .login_main {
    width: 100%;
    min-width: 0;
  }
}
</style>
