<template>
  <AuthShell active="login">
    <form class="af-form" @submit.prevent="submit">
      <div class="af-field">
        <i class="layui-icon layui-icon-username af-icon"></i>
        <input
          v-model.trim="form.phone"
          type="text"
          class="af-input login_phone"
          placeholder="手机号 / 用户名 / 邮箱"
          autocomplete="username"
        />
      </div>

      <div v-if="mode === 'account'" class="af-field">
        <i class="layui-icon layui-icon-password af-icon"></i>
        <input v-model="form.password" type="password" class="af-input login_pwd" placeholder="请输入密码" autocomplete="current-password" />
      </div>

      <div v-else class="af-field">
        <i class="layui-icon layui-icon-vercode af-icon"></i>
        <input v-model.trim="form.code" type="text" class="af-input login_code" placeholder="短信验证码" autocomplete="one-time-code" />
        <button type="button" class="af-code" :disabled="counting" @click="sendCode">
          {{ counting ? `${seconds}s` : '获取验证码' }}
        </button>
      </div>

      <p v-if="error" class="af-error">{{ error }}</p>

      <button type="submit" class="af-submit login_btn" :disabled="loading">
        {{ loading ? '登录中...' : '登 录' }}
      </button>

      <div class="af-links">
        <NuxtLink to="/login">忘记密码？</NuxtLink>
        <a href="javascript:;" @click="toggleMode">{{ mode === 'account' ? '免密码登录' : '密码登录' }}</a>
      </div>
    </form>
  </AuthShell>
</template>

<script setup lang="ts">
definePageMeta({ layout: 'blank' })
useHead({ title: '用户登录 - 电子元器件之家' })
const route = useRoute()
const { loginByAccount, loginBySms, sendSms, fetchUser } = useAuth()

const mode = ref<'account' | 'sms'>('account')
const form = reactive({ phone: '', password: '', code: '' })
const loading = ref(false)
const error = ref('')
const counting = ref(false)
const seconds = ref(60)

function toggleMode() {
  mode.value = mode.value === 'account' ? 'sms' : 'account'
  error.value = ''
}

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
    await sendSms(form.phone, 'login_sms_code')
  } catch (e: any) {
    clearInterval(t)
    counting.value = false
    error.value = e?.message || '验证码发送失败'
  }
}

async function submit() {
  error.value = ''
  loading.value = true
  try {
    if (mode.value === 'account') {
      if (!form.phone || !form.password) throw new Error('请填写完整信息')
      await loginByAccount(form.phone, form.password)
    } else {
      if (!form.phone || !form.code) throw new Error('请填写完整信息')
      await loginBySms(form.phone, form.code, 'login_sms_code')
    }
    await fetchUser(true)
    await navigateTo(safeRedirect(route.query.redirect))
  } catch (e: any) {
    error.value = e?.message || '登录失败'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
/* 窄屏：登录表单字号、按钮高度略收，底部链接允许换行 */
@media (max-width: 480px) {
  .af-form .af-input {
    font-size: 14.5px;
  }
  .af-form .af-submit {
    height: 44px;
    font-size: 15.5px;
    letter-spacing: 1px;
  }
  .af-form .af-links {
    flex-wrap: wrap;
    gap: 8px;
  }
}
</style>
