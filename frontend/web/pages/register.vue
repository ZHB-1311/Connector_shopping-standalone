<template>
  <AuthShell active="register">
    <form class="af-form" @submit.prevent="submit">
      <div class="af-field">
        <i class="layui-icon layui-icon-cellphone af-icon"></i>
        <input v-model.trim="form.phone" type="text" class="af-input reg_phone" placeholder="请输入手机号" autocomplete="tel" />
      </div>

      <div class="af-field">
        <i class="layui-icon layui-icon-password af-icon"></i>
        <input v-model="form.password" type="password" class="af-input reg_pwd" placeholder="设置登录密码（6-20位）" autocomplete="new-password" />
      </div>

      <div class="af-field">
        <i class="layui-icon layui-icon-password af-icon"></i>
        <input v-model="form.repassword" type="password" class="af-input reg_rpwd1" placeholder="请再次输入密码" autocomplete="new-password" />
      </div>

      <div class="af-field">
        <i class="layui-icon layui-icon-vercode af-icon"></i>
        <input v-model.trim="form.code" type="text" class="af-input reg_code" placeholder="短信验证码" autocomplete="one-time-code" />
        <button type="button" class="af-code" :disabled="counting" @click="sendCode">
          {{ counting ? `${seconds}s` : '获取验证码' }}
        </button>
      </div>

      <label class="af-agree">
        <input v-model="agree" type="checkbox" class="agree" />
        <span>
          已阅读并同意
          <a target="_blank" rel="noopener noreferrer" href="/agreement?type=1">用户协议</a> 和
          <a target="_blank" rel="noopener noreferrer" href="/agreement?type=2">隐私政策</a>
        </span>
      </label>

      <p v-if="error" class="af-error">{{ error }}</p>

      <button type="submit" class="af-submit reg_btn" :disabled="loading">
        {{ loading ? '注册中...' : '注 册' }}
      </button>
    </form>
  </AuthShell>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'blank' })
useHead({ title: '用户注册 - 电子元器件之家' })
const { register, sendSms, loginByAccount } = useAuth()
const route = useRoute()

const form = reactive({ phone: '', code: '', password: '', repassword: '' })
const loading = ref(false)
const error = ref('')
const agree = ref(false)
const counting = ref(false)
const seconds = ref(60)

async function sendCode() {
  if (!form.phone) {
    error.value = '请先填写手机号'
    return
  }
  if (counting.value) return
  error.value = ''
  // 先进入倒计时并禁用按钮，避免请求在途期间重复点击造成重复发短信
  counting.value = true
  seconds.value = 60
  const t = setInterval(() => {
    seconds.value--
    if (seconds.value <= 0) {
      clearInterval(t)
      counting.value = false
    }
  }, 1000)
  try {
    await sendSms(form.phone, 'reg_sms_code')
  } catch (e: any) {
    clearInterval(t)
    counting.value = false
    error.value = e?.message || '验证码发送失败'
  }
}

async function submit() {
  error.value = ''
  if (!form.phone || !form.code || !form.password) {
    error.value = '请填写完整信息'
    return
  }
  if (form.password !== form.repassword) {
    error.value = '两次输入的密码不一致'
    return
  }
  if (!agree.value) {
    error.value = '请先阅读并同意用户协议和隐私政策'
    return
  }
  loading.value = true
  try {
    await register(form.phone, form.password, form.code, 'reg_sms_code')
    await loginByAccount(form.phone, form.password)
    await navigateTo(safeRedirect(route.query.redirect))
  } catch (e: any) {
    error.value = e?.message || '注册失败'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
/* 窄屏：注册表单字号、按钮高度略收，协议行改为顶部对齐避免错位 */
@media (max-width: 480px) {
  .af-form .af-input {
    font-size: 14.5px;
  }
  .af-form .af-submit {
    height: 44px;
    font-size: 15.5px;
    letter-spacing: 1px;
  }
  .af-form .af-agree {
    align-items: flex-start;
    font-size: 12.5px;
  }
}
</style>
