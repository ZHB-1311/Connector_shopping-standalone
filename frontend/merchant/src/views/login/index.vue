<template>
  <div class="login">
    <div class="login-card">
      <div class="brand">
        <div class="brand__mark">S</div>
        <h1>供应商中心</h1>
        <p>管理商品、订单与店铺数据</p>
      </div>
      <div class="form-side">
        <h2>账号登录</h2>
        <el-form :model="form" @keyup.enter="submit">
          <el-form-item>
            <el-input v-model="form.username" size="large" placeholder="账号 / 手机号" :prefix-icon="User" />
          </el-form-item>
          <el-form-item>
            <el-input v-model="form.password" size="large" type="password" placeholder="密码" :prefix-icon="Lock" show-password />
          </el-form-item>
          <el-form-item v-if="needCaptcha">
            <div class="cap-row">
              <el-input v-model="form.captcha" size="large" placeholder="验证码" style="flex:1" />
              <img :src="capImg" class="cap" title="点击刷新" @click="loadCaptcha" />
            </div>
          </el-form-item>
          <el-button type="primary" size="large" class="submit" :loading="loading" @click="submit">登 录</el-button>
          <p v-if="errMsg" class="err">{{ errMsg }}</p>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { User, Lock } from '@element-plus/icons-vue'
import { useUserStore } from '@/store/user'
import { login, captcha } from '@/api/admin'

const router = useRouter()
const userStore = useUserStore()

const form = reactive({ username: '', password: '', captcha: '', key: '' })
const loading = ref(false)
const needCaptcha = ref(true)
const capImg = ref('')
const errMsg = ref('')

async function loadCaptcha() {
  try {
    const d = await captcha()
    capImg.value = 'data:image/png;base64,' + d.img
    form.key = d.key
    form.captcha = ''
  } catch (e) { needCaptcha.value = false }
}

async function submit() {
  errMsg.value = ''
  if (!form.username || !form.password) return ElMessage.warning('请输入账号密码')
  loading.value = true
  try {
    const data = await login({
      username: form.username,
      password: form.password,
      captcha: form.captcha,
      key: form.key
    })
    userStore.setLogin(data)
    ElMessage.success('登录成功')
    // loginFresh：登录成功后整页刷新进首页。SPA 内跳转会保留上一个账号的
    // 内存状态（页面缓存/动态路由/页签），切换账号必须整页重新引导
    location.hash = '#/'
    location.reload()
  } catch (e) {
    errMsg.value = e?.msg || '登录失败'
    loadCaptcha()
  } finally { loading.value = false }
}

onMounted(loadCaptcha)
</script>

<style scoped>
.login {
  height: 100vh; display: flex; align-items: center; justify-content: center;
  background: radial-gradient(circle at 20% 20%, #24405c 0, #1e2b3c 45%, #141d28 100%);
}
.login-card {
  width: 760px; max-width: 92vw; min-height: 380px; display: flex; background: #fff;
  border-radius: 6px; overflow: hidden; box-shadow: 0 12px 40px rgba(0, 0, 0, .35);
}
.brand {
  width: 320px; padding: 44px 34px; color: #fff;
  background: linear-gradient(160deg, #2f6fed 0%, #1b4bb8 100%);
  display: flex; flex-direction: column;
}
.brand__mark {
  width: 46px; height: 46px; border-radius: 10px; background: rgba(255, 255, 255, .18);
  display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 700;
}
.brand h1 { margin: 22px 0 8px; font-size: 24px; letter-spacing: 2px; }
.brand p { margin: 0; color: rgba(255, 255, 255, .78); font-size: 13px; }
.form-side { flex: 1; padding: 44px 46px; }
.form-side h2 { margin: 0 0 26px; font-size: 18px; color: #303133; font-weight: 600; }
.cap-row { display: flex; gap: 10px; width: 100%; }
.cap { height: 40px; width: 120px; cursor: pointer; border: 1px solid #dcdfe6; border-radius: 3px; }
.submit { width: 100%; margin-top: 6px; }
.err { color: #f56c6c; font-size: 12px; margin: 10px 0 0; }
@media (max-width: 820px) {
  .brand { display: none; }
  .login-card { width: 420px; }
}
</style>
