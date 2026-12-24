<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">账号设置</h1>
        <p class="uc-head__sub">维护个人资料与登录密码</p>
      </div>
      <div class="uc-head__acts">
        <button class="u-btn is-primary" type="button" @click="showEdit = !showEdit">
          {{ showEdit ? '收起编辑' : '修改资料' }}
        </button>
      </div>
    </section>

    <!-- 个人资料 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>个人资料</h2></header>
      <div class="uc-card__bd">
        <div class="pf">
          <div class="pf__avatar">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8.4" r="3.6" fill="none" stroke="currentColor" stroke-width="1.4" /><path d="M5 20c.7-3.6 3.4-5.6 7-5.6s6.3 2 7 5.6" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" /></svg>
            <img :src="avatar" :alt="info.nickname || '会员'" />
          </div>
          <dl class="pf__list">
            <div class="pf__row">
              <dt>昵称</dt>
              <dd class="uc-strong">{{ info.nickname || '—' }}</dd>
            </div>
            <div class="pf__row">
              <dt>性别</dt>
              <dd>{{ info.sex || '未填写' }}</dd>
            </div>
            <div class="pf__row">
              <dt>生日</dt>
              <dd class="uc-num">{{ info.birthday || '未填写' }}</dd>
            </div>
            <div class="pf__row">
              <dt>手机号码</dt>
              <dd class="uc-num">{{ info.phone || '—' }}</dd>
            </div>
            <div class="pf__row">
              <dt>注册时间</dt>
              <dd class="uc-num">{{ info.register_time || info.create_time || '—' }}</dd>
            </div>
            <div class="pf__row">
              <dt>最近更新</dt>
              <dd class="uc-num">{{ info.update_time || '—' }}</dd>
            </div>
          </dl>
        </div>
      </div>
    </section>

    <!-- 编辑资料 -->
    <section v-if="showEdit" class="uc-card">
      <header class="uc-card__hd"><h2>修改资料</h2></header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label">昵称</label>
            <div class="uc-field__body">
              <input v-model="form.nickname" class="uc-input pf-in" type="text" placeholder="请输入昵称" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">头像</label>
            <div class="uc-field__body pf-up">
              <!-- 隐藏的原生文件选择框：点击圆形预览或「上传头像」按钮时触发 -->
              <input ref="avatarInput" class="pf-up__input" type="file" accept="image/*" @change="pickAvatar" />
              <!-- 点击圆形预览选图；有已选/已传头像时优先显示，否则显示当前头像 -->
              <button class="pf-up__pic" type="button" @click="avatarInput?.click()">
                <img :src="avatar" :alt="info.nickname || '会员'" />
                <span class="pf-up__mask">更换</span>
              </button>
              <button class="u-btn pf-up__btn" type="button" :disabled="uploading" @click="avatarInput?.click()">
                {{ uploading ? '上传中…' : '上传头像' }}
              </button>
              <p class="uc-field__hint">支持 jpg / png / webp，不超过 5MB；上传后需点「保存资料」才生效</p>
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="saveInfo">保存资料</button>
            <button class="u-btn" type="button" @click="cancelEdit">取消</button>
          </div>
        </div>
      </div>
    </section>

    <!-- 修改密码 -->
    <section class="uc-card">
      <header class="uc-card__hd"><h2>修改密码</h2></header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>旧密码</label>
            <div class="uc-field__body">
              <input v-model="pwd.old_pwd" class="uc-input pf-in" type="password" autocomplete="current-password" placeholder="请输入当前密码" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>新密码</label>
            <div class="uc-field__body">
              <input v-model="pwd.new_pwd" class="uc-input pf-in" type="password" autocomplete="new-password" placeholder="请输入新密码" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>确认密码</label>
            <div class="uc-field__body">
              <input v-model="pwd.re_pwd" class="uc-input pf-in" type="password" autocomplete="new-password" placeholder="请再次输入新密码" />
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="changePwd">提交修改</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const { user, fetchUser } = useAuth()
const showEdit = ref(false)
const form = reactive({ nickname: '', avatar: '' })
const pwd = reactive({ old_pwd: '', new_pwd: '', re_pwd: '' })

const info = computed<any>(() => user.value || {})
// avatar：预览头像——编辑区选了新图（form.avatar 有值）就优先显示，否则显示当前用户头像，都没有落默认图
const avatar = computed(() => form.avatar || user.value?.avatar || '/statics/home/default/image/avatar.jpeg')
// avatarInput：隐藏文件选择框的引用，点击圆形预览/按钮时用它打开系统选图窗口
const avatarInput = ref<HTMLInputElement | null>(null)
// uploading：头像上传进行中的开关，置 true 时禁用「上传头像」按钮防止重复上传
const uploading = ref(false)

async function load() {
  await fetchUser(true)
  form.nickname = user.value?.nickname || ''
  form.avatar = user.value?.avatar || ''
}
// pickAvatar：选完图片后触发；校验类型/大小 → POST /api/common/uploadFile → 成功后把相对路径回填 form.avatar 供预览与保存
async function pickAvatar(e: Event) {
  // 拿到原生文件选择框并清空 value，保证下次再选同一张图也能触发 change
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  // 没选文件直接退出
  if (!file) return
  // 只允许图片类型，防止改名伪装的可执行/脚本文件混进来
  if (!/^image\//.test(file.type)) return alert('请选择图片文件')
  // 头像用不了原图尺寸，限制 5MB 避免上传超时/浪费带宽
  if (file.size > 5 * 1024 * 1024) return alert('图片不能超过 5MB')
  // 进入上传中状态，禁用按钮防重复点击
  uploading.value = true
  try {
    // FormData 字段名必须是 file，与后端 request()->file('file') 对应
    const fd = new FormData()
    fd.append('file', file)
    // FormData 上传走 $fetch 直连（apiPost 只收 JSON body），带反爬 token 与登录头
    const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd, headers: csrfHeaders() })
    // 接口约定 code=0 才算成功，取 data.url
    if (res?.code === 0 && res?.data?.url) {
      // 后端返回带域名的绝对地址，剥成相对路径入库，与既有头像（/storage/home/...）口径一致，换域名/协议不会死链
      try {
        form.avatar = new URL(res.data.url).pathname
      } catch {
        // 已经是相对路径时 new URL 会抛错，原样使用
        form.avatar = res.data.url
      }
    } else {
      alert(res?.msg || '上传失败')
    }
  } catch {
    alert('上传失败，请稍后重试')
  } finally {
    // 无论成败都恢复按钮可点
    uploading.value = false
  }
}
// cancelEdit：点「取消」收起编辑区并把表单回滚成当前用户信息，避免未保存的昵称/头像残留在预览里
function cancelEdit() {
  showEdit.value = false
  form.nickname = user.value?.nickname || ''
  form.avatar = user.value?.avatar || ''
}
async function saveInfo() {
  try {
    await apiPost('/api/user/update', { nickname: form.nickname, avatar: form.avatar })
    await fetchUser(true)
    showEdit.value = false
    alert('保存成功')
  } catch (e: any) {
    alert(e?.message || '保存失败')
  }
}
async function changePwd() {
  if (!pwd.old_pwd) return alert('请输入旧密码')
  if (!pwd.new_pwd) return alert('请输入新密码')
  if (pwd.new_pwd !== pwd.re_pwd) return alert('两次输入的新密码不一致')
  try {
    await apiPost('/api/webUser/password', { ...pwd })
    alert('修改成功')
    pwd.old_pwd = pwd.new_pwd = pwd.re_pwd = ''
  } catch (e: any) {
    alert(e?.message || '修改失败')
  }
}
useHead({ title: '账号设置 - 电子元器件之家' })
await load()
</script>

<style scoped>
.pf {
  display: flex;
  align-items: flex-start;
  gap: 26px;
}
.pf__avatar {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 108px;
  height: 108px;
  overflow: hidden;
  border-radius: 50%;
  background: var(--c-bg);
  color: var(--c-line);
}
.pf__avatar svg {
  width: 48px;
  height: 48px;
}
.pf__avatar img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.pf__list {
  flex: 1 1 auto;
  min-width: 0;
  margin: 0;
}
.pf__row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 8px 0;
}
.pf__row + .pf__row {
  border-top: 1px dashed var(--c-line);
}
.pf__row dt {
  flex: 0 0 auto;
  width: 84px;
  color: var(--c-label);
  font-size: 13px;
}
.pf__row dd {
  flex: 1 1 auto;
  min-width: 0;
  margin: 0;
  color: var(--c-ink-2);
  font-size: 14px;
  word-break: break-all;
}
.pf-in {
  max-width: 300px;
}
/* 头像上传控件：圆形可点预览 + 按钮，hover 提示「更换」 */
.pf-up {
  flex-wrap: wrap;
}
.pf-up__input {
  display: none;
}
.pf-up__pic {
  position: relative;
  flex: 0 0 auto;
  width: 72px;
  height: 72px;
  padding: 0;
  overflow: hidden;
  border: 1px solid var(--c-line);
  border-radius: 50%;
  background: var(--c-bg);
  cursor: pointer;
}
.pf-up__pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.pf-up__mask {
  position: absolute;
  inset: auto 0 0 0;
  padding: 3px 0;
  color: #fff;
  font-size: 11px;
  text-align: center;
  background: rgba(0, 0, 0, 0.45);
  opacity: 0;
  transition: opacity 0.2s ease;
}
.pf-up__pic:hover .pf-up__mask {
  opacity: 1;
}
.pf-up__btn {
  flex: 0 0 auto;
}

@media (max-width: 1100px) {
  .pf {
    flex-direction: column;
    align-items: center;
  }
}
</style>
