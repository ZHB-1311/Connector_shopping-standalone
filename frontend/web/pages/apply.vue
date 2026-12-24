<template>
  <div class="join-page">
    <!-- 通栏横幅：老站 join.jpg 背景图 + 白色大标题 -->
    <div class="jp-ban">
      <div class="container"><span class="jp-ban-txt">诚邀优秀供应商合作入驻</span></div>
    </div>

    <div class="container jp-wrap">
      <div class="jp-card">
        <div class="jp-card-hd">入驻申请</div>
        <div class="jp-card-bd">
          <!-- 已提交过申请：申请信息视图（对齐老站 /index/user/apply） -->
          <template v-if="applyLog">
            <div class="jp-item">
              <div class="jp-label">公司名称</div>
              <div class="jp-ctrl jp-value">{{ applyLog.seller_name || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">联系人名</div>
              <div class="jp-ctrl jp-value">{{ applyLog.contacts || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">手机号</div>
              <div class="jp-ctrl jp-value">{{ applyLog.phone || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">经营类型</div>
              <div class="jp-ctrl jp-value">{{ applyLog.type?.name || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">经营类目</div>
              <div class="jp-ctrl jp-value">{{ applyLog.cate?.name || applyLog.cate_name || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">店铺类型</div>
              <div class="jp-ctrl jp-value">{{ applyLog.apply_name || '—' }}</div>
            </div>
            <div v-if="Number(applyLog.apply_type) === 2" class="jp-item">
              <div class="jp-label">营业执照</div>
              <div class="jp-ctrl jp-value">
                <img v-if="applyLog.business_pic" class="jp-thumb" :src="applyLog.business_pic" alt="营业执照" @click="openPic(applyLog.business_pic)" />
                <span v-else>—</span>
              </div>
            </div>
            <template v-if="Number(applyLog.apply_type) === 1">
              <div class="jp-item">
                <div class="jp-label">身份证人像面</div>
                <div class="jp-ctrl jp-value">
                  <img v-if="applyLog.id_card_front" class="jp-thumb" :src="applyLog.id_card_front" alt="身份证人像面" @click="openPic(applyLog.id_card_front)" />
                  <span v-else>—</span>
                </div>
              </div>
              <div class="jp-item">
                <div class="jp-label">身份证国徽面</div>
                <div class="jp-ctrl jp-value">
                  <img v-if="applyLog.id_card_back" class="jp-thumb" :src="applyLog.id_card_back" alt="身份证国徽面" @click="openPic(applyLog.id_card_back)" />
                  <span v-else>—</span>
                </div>
              </div>
            </template>
            <div class="jp-item">
              <div class="jp-label">审核状态</div>
              <div class="jp-ctrl jp-value" :style="{ color: statusColor(applyLog.status) }">
                {{ applyLog.status_text || statusText(applyLog.status) }}
              </div>
            </div>
            <div class="jp-item">
              <div class="jp-label">审核意见</div>
              <div class="jp-ctrl jp-value">{{ applyLog.remark || '—' }}</div>
            </div>
            <div class="jp-item">
              <div class="jp-label">申请时间</div>
              <div class="jp-ctrl jp-value">{{ applyLog.create_time || '—' }}</div>
            </div>
            <!-- 审核通过后展示商户后台初始账号/密码（对齐老站：看初始密码需验登录密码） -->
            <template v-if="Number(applyLog.status) === 2 && applyLog.init_account">
              <div class="jp-item">
                <div class="jp-label">初始化账号</div>
                <div class="jp-ctrl jp-value">{{ applyLog.init_account }}</div>
              </div>
              <div class="jp-item">
                <div class="jp-label">初始化密码</div>
                <div class="jp-ctrl jp-value">
                  <template v-if="pwdVisible">{{ initPwd || '（未设置）' }}</template>
                  <template v-else>
                    ***
                    <a class="jp-pwd-see" href="javascript:;" @click="pwdInput = !pwdInput">查看</a>
                    <span v-if="pwdInput" class="jp-pwd-box">
                      <input v-model="loginPwd" class="jp-input jp-input-sm" type="password" placeholder="输入登录密码" />
                      <button class="jp-btn jp-btn-sm" type="button" @click="revealPwd">确定</button>
                    </span>
                  </template>
                </div>
              </div>
            </template>
            <div v-if="Number(applyLog.status) === 3" class="jp-item jp-actions">
              <div class="jp-ctrl">
                <button class="jp-btn jp-btn-red" type="button" @click="reapply">重新申请</button>
              </div>
            </div>
          </template>

          <!-- 未申请：入驻表单（版式对齐老站 index/seller.html） -->
          <form v-else class="jp-form" @submit.prevent="submit">
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 公司名称</label>
              <div class="jp-ctrl">
                <input v-model="form.seller_name" class="jp-input" type="text" placeholder="商户名称" autocomplete="off" />
              </div>
            </div>
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 联系人名</label>
              <div class="jp-ctrl">
                <input v-model="form.contacts" class="jp-input" type="text" placeholder="联系人名" autocomplete="off" />
              </div>
            </div>
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 手机号</label>
              <div class="jp-ctrl">
                <input v-model="form.phone" class="jp-input" type="text" placeholder="手机号" autocomplete="off" maxlength="11" />
              </div>
            </div>
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 经营类型</label>
              <div class="jp-ctrl jp-radios">
                <label class="jp-radio"><input v-model.number="form.apply_type" type="radio" :value="2" /><i></i>企业</label>
                <label class="jp-radio"><input v-model.number="form.apply_type" type="radio" :value="1" /><i></i>个人</label>
              </div>
            </div>
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 经营类目</label>
              <div class="jp-ctrl">
                <select v-model.number="form.cate_id" class="jp-input jp-select">
                  <option value="">请选择</option>
                  <option v-for="c in cates" :key="c.value" :value="c.value">{{ c.text }}</option>
                </select>
              </div>
            </div>
            <div class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 供应商类型</label>
              <div class="jp-ctrl jp-radios">
                <template v-if="types.length">
                  <label v-for="t in types" :key="t.value" class="jp-radio">
                    <input v-model.number="form.supplier_type" type="radio" :value="t.value" /><i></i>{{ t.text }}
                  </label>
                </template>
                <span v-else class="jp-hint">供应商类型加载失败，请刷新页面重试</span>
              </div>
            </div>
            <!-- 企业：营业执照上传；个人：身份证正反面上传（对齐老站 type-2/type-1 切换） -->
            <div v-show="Number(form.apply_type) === 2" class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 营业执照</label>
              <div class="jp-ctrl">
                <label class="jp-btn jp-upbtn">
                  <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M6.5 17a4.5 4.5 0 0 1-.4-8.98 6 6 0 0 1 11.7 1.08A3.75 3.75 0 0 1 17.25 17H13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 12v7M9.2 14.5 12 11.8l2.8 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  上传
                  <input type="file" accept="image/*" hidden @change="pickFile($event, 'business_pic')" />
                </label>
                <div class="jp-upload-box" :class="{ 'is-empty': !form.business_pic }">
                  <img v-if="form.business_pic" :src="form.business_pic" alt="营业执照" />
                  <button v-if="form.business_pic" class="jp-pic-del" type="button" title="移除" @click="form.business_pic = ''">×</button>
                </div>
              </div>
            </div>
            <div v-show="Number(form.apply_type) === 1" class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 身份证人像面</label>
              <div class="jp-ctrl">
                <label class="jp-btn jp-upbtn">
                  <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M6.5 17a4.5 4.5 0 0 1-.4-8.98 6 6 0 0 1 11.7 1.08A3.75 3.75 0 0 1 17.25 17H13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 12v7M9.2 14.5 12 11.8l2.8 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  上传
                  <input type="file" accept="image/*" hidden @change="pickFile($event, 'id_card_front')" />
                </label>
                <div class="jp-upload-box" :class="{ 'is-empty': !form.id_card_front }">
                  <img v-if="form.id_card_front" :src="form.id_card_front" alt="身份证人像面" />
                  <button v-if="form.id_card_front" class="jp-pic-del" type="button" title="移除" @click="form.id_card_front = ''">×</button>
                </div>
              </div>
            </div>
            <div v-show="Number(form.apply_type) === 1" class="jp-item">
              <label class="jp-label"><em class="jp-req">*</em> 身份证国徽面</label>
              <div class="jp-ctrl">
                <label class="jp-btn jp-upbtn">
                  <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M6.5 17a4.5 4.5 0 0 1-.4-8.98 6 6 0 0 1 11.7 1.08A3.75 3.75 0 0 1 17.25 17H13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 12v7M9.2 14.5 12 11.8l2.8 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  上传
                  <input type="file" accept="image/*" hidden @change="pickFile($event, 'id_card_back')" />
                </label>
                <div class="jp-upload-box" :class="{ 'is-empty': !form.id_card_back }">
                  <img v-if="form.id_card_back" :src="form.id_card_back" alt="身份证国徽面" />
                  <button v-if="form.id_card_back" class="jp-pic-del" type="button" title="移除" @click="form.id_card_back = ''">×</button>
                </div>
              </div>
            </div>
            <div class="jp-item jp-actions">
              <div class="jp-ctrl">
                <button class="jp-btn" type="submit" :disabled="submitting">{{ submitting ? '提交中…' : '提交申请' }}</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- 轻提示（替代老站 layer.msg） -->
    <Transition name="jp-fade">
      <div v-if="toast" class="jp-toast">{{ toast }}</div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
// 入驻申请需登录后操作（申请记录/类目下拉都要登录态），未登录访问直接跳登录页，登录后回跳本页
definePageMeta({ middleware: 'auth' })

useHead({ title: '商家入驻 - 电子元器件之家' })

const cates = ref<any[]>([])
const types = ref<any[]>([])
const applyLog = ref<any>(null)
const submitting = ref(false)
const toast = ref('')
let toastTimer: any = null
const form = reactive({
  seller_name: '',
  contacts: '',
  phone: '',
  apply_type: 2,
  cate_id: '' as string | number,
  supplier_type: 0,
  business_pic: '',
  id_card_front: '',
  id_card_back: ''
})

// 初始密码查看相关（对齐老站 showPwd：验登录密码后展示商户后台初始密码）
const pwdInput = ref(false)
const pwdVisible = ref(false)
const initPwd = ref('')
const loginPwd = ref('')

// showToast：页面顶部轻提示，2.2 秒后自动消失
function showToast(msg: string) {
  toast.value = msg
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = ''), 2200)
}

// statusText / statusColor：申请状态文案与颜色（通过绿、拒绝红，对齐老站）
function statusText(s: number) {
  return ({ 1: '待审核', 2: '审核通过', 3: '审核未通过' } as Record<number, string>)[Number(s)] || '待审核'
}
function statusColor(s: number) {
  const n = Number(s)
  return n === 2 ? '#16b777' : n === 3 ? '#ff5722' : ''
}

// openPic：点击缩略图在新窗口打开原图（替代老站 layer.photos）
function openPic(url: string) {
  if (url) window.open(url, '_blank')
}

// load：并行拉取当前用户申请记录与类目/供应商类型下拉数据。
// 两个请求必须在同一同步帧内发出——SSR 中首个 await 之后 Nuxt 上下文会丢失、useCookie 失效，
// 串行时第二个请求带不上登录态会 403（下拉框在服务端渲染为空）；并行则两个都带得上
async function load() {
  const [logRes, dataRes] = await Promise.allSettled([
    apiGet<any>('/api/user/applyLog'),
    apiGet<any>('/api/user/sellerData')
  ])
  if (logRes.status === 'fulfilled') {
    const d = logRes.value
    applyLog.value = d && d.id ? d : null
  } else {
    applyLog.value = null
  }
  if (dataRes.status === 'fulfilled') {
    const d = dataRes.value
    cates.value = d.cate || []
    types.value = d.type || []
    // 供应商类型默认选中最后一项（与老站 layui 渲染行为一致，图 1 中默认选中「国产」同理）
    if (!form.supplier_type && types.value.length) {
      form.supplier_type = types.value[types.value.length - 1].value
    }
  }
}

// pickFile：点「上传」选择图片后触发；校验类型/大小 → POST /api/common/uploadFile → 成功回填表单字段
async function pickFile(e: Event, key: 'business_pic' | 'id_card_front' | 'id_card_back') {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  if (!/^image\//.test(file.type)) return showToast('请选择图片文件')
  if (file.size > 10 * 1024 * 1024) return showToast('图片不能超过 10MB')
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd })
    if (res?.code === 0 && res?.data?.url) {
      form[key] = res.data.url
    } else {
      showToast(res?.msg || '上传失败')
    }
  } catch {
    showToast('上传失败，请稍后重试')
  }
}

// submit：校验必填（个人需身份证正反面、企业需营业执照）→ POST /api/user/apply → 成功后刷新为状态视图；
// 本页是公开落地页（对齐老站 /index/index/seller），未登录提交返回 403 时跳登录页、登录后回到本页
async function submit() {
  if (!form.seller_name.trim()) return showToast('请输入公司名称')
  if (!form.contacts.trim()) return showToast('请输入联系人名')
  if (!/^1\d{10}$/.test(form.phone)) return showToast('请输入有效的手机号')
  if (!form.cate_id) return showToast('请选择经营类目')
  if (!form.supplier_type) return showToast('请选择供应商类型')
  if (Number(form.apply_type) === 2 && !form.business_pic) return showToast('请上传营业执照')
  if (Number(form.apply_type) === 1 && (!form.id_card_front || !form.id_card_back)) return showToast('请上传身份证正反面')
  submitting.value = true
  try {
    await apiPost('/api/user/apply', { ...form })
    showToast('提交成功，请等待审核')
    await load()
  } catch (e: any) {
    if (Number(e?.code) === 403) {
      showToast('请先登录后再提交申请')
      setTimeout(() => navigateTo('/login?redirect=/apply'), 800)
      return
    }
    showToast(e?.message || '提交失败，请稍后重试')
  } finally {
    submitting.value = false
  }
}

// reapply：审核未通过时清空当前记录、回到表单重新填写（后端只挡「未删除且未拒绝」的重复申请，可重提）
function reapply() {
  applyLog.value = null
}

// revealPwd：输入登录密码换取商户后台初始密码（POST /api/user/showPwd）
async function revealPwd() {
  if (!loginPwd.value) return showToast('请输入登录密码')
  try {
    const d = await apiPost<any>('/api/user/showPwd', { pwd: loginPwd.value })
    initPwd.value = String(d ?? '')
    pwdVisible.value = true
  } catch (e: any) {
    showToast(e?.message || '密码错误')
  }
}

await load()
</script>

<style scoped>
/* 页面底色与横幅（数值取自老站 join.css） */
.join-page {
  min-height: 620px;
  padding-bottom: 30px;
  background: #f9f9f9;
}
.jp-ban {
  height: 400px;
  background: url("/statics/home/default/image/join.jpg") no-repeat center top;
}
.jp-ban-txt {
  display: block;
  padding-top: 100px;
  font-size: 40px;
  line-height: 1.4;
  color: #fff;
  text-align: center;
  text-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
}

/* 白卡：压在横幅下沿 200px 处（与老站 top:200px 视觉一致），居中放置 */
.jp-card {
  position: relative;
  width: 1000px;
  max-width: 100%;
  margin: -200px auto 30px;
  padding: 20px;
  border-radius: 20px;
  background: #fff;
  box-shadow: 5px 8px 10px 5px #d4d4d4;
  box-sizing: border-box;
}
.jp-card-hd {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 40px;
  border-bottom: 1px solid #efefef;
  color: #282828;
  font-size: 20px;
}
.jp-card-bd {
  padding: 40px;
}

/* 表单行：标签列 150px 右对齐 + 控件列 500px（老站布局值） */
.jp-item {
  display: flex;
  align-items: flex-start;
  margin-top: 30px;
}
.jp-form .jp-item:first-child,
.jp-item.jp-actions:first-child {
  margin-top: 0;
}
.jp-label {
  flex: 0 0 150px;
  /* 右侧留 15px 空隙，字段名不贴输入框（对齐 layui/图1 的 label 内边距） */
  padding: 9px 15px 9px 0;
  color: #282828;
  font-size: 14px;
  line-height: 20px;
  text-align: right;
}
.jp-req {
  color: red;
  font-style: normal;
  margin-right: 2px;
}
.jp-ctrl {
  width: 500px;
  max-width: 100%;
}
.jp-value {
  padding: 9px 0;
  color: #333;
  font-size: 14px;
  line-height: 22px;
  word-break: break-all;
}
.jp-hint {
  color: #999;
  font-size: 13px;
}

/* 输入框 / 下拉（layui 同款 38px 高、浅灰边） */
.jp-input {
  width: 100%;
  height: 38px;
  padding: 0 10px;
  border: 1px solid #eee;
  border-radius: 2px;
  background: #fff;
  color: #555;
  font-size: 14px;
  outline: none;
  box-sizing: border-box;
}
.jp-input:focus {
  border-color: #16b777;
}
.jp-select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 30px;
  cursor: pointer;
  background: #fff url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath d='m6 9 6 6 6-6' fill='none' stroke='%23999' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 10px center;
}

/* 绿色单选（layui radio 同款 #16b777） */
.jp-radios {
  display: flex;
  align-items: center;
  gap: 28px;
  flex-wrap: wrap;
  min-height: 38px;
}
.jp-radio {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #333;
  font-size: 14px;
  cursor: pointer;
}
.jp-radio input {
  position: absolute;
  opacity: 0;
}
.jp-radio i {
  position: relative;
  width: 16px;
  height: 16px;
  border: 1px solid #d2d2d2;
  border-radius: 50%;
  background: #fff;
  transition: border-color 0.2s;
}
.jp-radio input:checked + i {
  border-color: #16b777;
}
.jp-radio input:checked + i::after {
  content: "";
  position: absolute;
  left: 3px;
  top: 3px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #16b777;
}

/* 按钮（layui 默认绿 #16baaa） */
.jp-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  height: 38px;
  padding: 0 18px;
  border: none;
  border-radius: 2px;
  background: #16baaa;
  color: #fff;
  font-size: 14px;
  cursor: pointer;
}
.jp-btn:hover {
  filter: brightness(0.95);
}
.jp-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.jp-btn-red {
  background: #ff5722;
}
.jp-btn-sm {
  height: 32px;
  padding: 0 14px;
}

/* 上传预览框（老站 132×92） */
.jp-upload-box {
  position: relative;
  width: 132px;
  height: 92px;
  margin-top: 10px;
  border: 1px solid #eee;
  background: #fafafa;
  overflow: hidden;
}
.jp-upload-box.is-empty {
  border-style: dashed;
}
.jp-upload-box img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.jp-pic-del {
  position: absolute;
  top: -7px;
  right: -7px;
  width: 18px;
  height: 18px;
  border: none;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
  font-size: 14px;
  line-height: 16px;
  cursor: pointer;
}

/* 提交按钮与控件列左对齐（老站提交行 margin-top:50px，由 .jp-item 间距承担） */
.jp-actions .jp-btn {
  min-width: 97px;
}

/* 状态视图：缩略图 / 初始密码 */
.jp-thumb {
  width: 40px;
  height: 40px;
  border: 1px solid #eee;
  background: #fafafa;
  object-fit: cover;
  cursor: pointer;
}
.jp-pwd-see {
  margin-left: 10px;
  color: #1e9fff;
  font-size: 13px;
  text-decoration: none;
}
.jp-pwd-box {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-left: 10px;
}
.jp-input-sm {
  width: 180px;
  height: 32px;
}

/* 轻提示 */
.jp-toast {
  position: fixed;
  top: 84px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 9999;
  max-width: 80vw;
  padding: 10px 18px;
  border-radius: 4px;
  background: rgba(0, 0, 0, 0.75);
  color: #fff;
  font-size: 14px;
}
.jp-fade-enter-active,
.jp-fade-leave-active {
  transition: opacity 0.2s;
}
.jp-fade-enter-from,
.jp-fade-leave-to {
  opacity: 0;
}

/* 响应式（老站无适配，这里只做窄屏兜底） */
@media (max-width: 1100px) {
  .jp-ban {
    height: 320px;
  }
  .jp-ban-txt {
    padding-top: 80px;
    font-size: 30px;
  }
  .jp-card {
    width: auto;
    margin: -160px 16px 24px;
  }
}
@media (max-width: 760px) {
  .jp-card-bd {
    padding: 24px 16px;
  }
  .jp-item {
    display: block;
    margin-top: 22px;
  }
  .jp-label {
    width: auto;
    margin-bottom: 8px;
    text-align: left;
  }
  .jp-ctrl {
    width: 100%;
  }
  .jp-pwd-box {
    margin-left: 0;
  }
}
</style>
