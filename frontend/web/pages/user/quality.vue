<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">认证信息</h1>
        <p class="uc-head__sub">营业执照 / 身份实名认证，审核通过后可参与求购报价</p>
      </div>
      <div class="uc-head__acts">
        <button v-if="info && !form.show" class="u-btn is-primary" type="button" @click="openForm">重新认证</button>
      </div>
    </section>

    <!-- 已有认证记录：只读查看 -->
    <section v-if="info && !form.show" class="uc-card">
      <header class="uc-card__hd">
        <h2>认证状态</h2>
        <span class="ql-badge" :class="'is-s' + status">{{ statusTxt }}</span>
      </header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label">认证类型</label>
            <div class="uc-field__body ql-txt">{{ Number(info.type) === 2 ? '企业认证' : '个人认证' }}</div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">{{ Number(info.type) === 2 ? '公司名称' : '姓名' }}</label>
            <div class="uc-field__body ql-txt">{{ info.corpname || '—' }}</div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">{{ Number(info.type) === 2 ? '统一社会信用代码' : '身份证号' }}</label>
            <div class="uc-field__body ql-txt">{{ info.regcode || '—' }}</div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">证照图片</label>
            <div class="uc-field__body ql-pics">
              <a v-if="info.license_image" :href="info.license_image" target="_blank" class="ql-thumb">
                <img :src="info.license_image" alt="证照正面" />
              </a>
              <a v-if="info.license_image1" :href="info.license_image1" target="_blank" class="ql-thumb">
                <img :src="info.license_image1" alt="证照背面" />
              </a>
              <span v-if="!info.license_image && !info.license_image1" class="ql-txt">—</span>
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">提交时间</label>
            <div class="uc-field__body ql-txt">{{ info.create_time || '—' }}</div>
          </div>
          <div v-if="status === 2 && info.note" class="uc-field">
            <label class="uc-field__label">审核意见</label>
            <div class="uc-field__body ql-txt ql-note">{{ info.note }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 暂无记录：引导提交 -->
    <section v-if="!info && !form.show" class="uc-card">
      <div class="uc-card__bd">
        <div class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 14.6 6l3.5-.3.6 3.4 2.6 2.4-2 2.8.6 3.4-3.4.6L12 21l-2.4-2.7-3.4-.6.6-3.4-2-2.8L7.3 9l.6-3.4L11.4 6z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /></svg>
          </span>
          <p>还没有提交认证信息</p>
          <button class="u-btn is-primary" type="button" @click="openForm">立即认证</button>
        </div>
      </div>
    </section>

    <!-- 填写表单 -->
    <section v-if="form.show" class="uc-card">
      <header class="uc-card__hd">
        <h2>{{ info ? '重新认证' : '提交认证' }}</h2>
        <button class="u-btn" type="button" @click="form.show = false">取消</button>
      </header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>认证类型</label>
            <div class="uc-field__body">
              <div class="uc-radios">
                <label><input v-model.number="form.apply_type" type="radio" :value="2" />企业认证</label>
                <label><input v-model.number="form.apply_type" type="radio" :value="1" />个人认证</label>
              </div>
            </div>
          </div>

          <template v-if="Number(form.apply_type) === 2">
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>公司名称</label>
              <div class="uc-field__body">
                <input v-model="form.corpname" class="uc-input ql-in" type="text" placeholder="请输入营业执照上的公司名称" />
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>统一社会信用代码</label>
              <div class="uc-field__body">
                <input v-model="form.regcode" class="uc-input ql-in" type="text" placeholder="18 位统一社会信用代码" />
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>营业执照</label>
              <div class="uc-field__body">
                <label class="ql-up">
                  <input type="file" accept="image/*" style="display: none" @change="pickFile($event, 'business_pic')" />
                  <img v-if="form.business_pic" :src="form.business_pic" class="ql-thumb" alt="营业执照" />
                  <span v-else class="ql-up__txt">点击上传</span>
                </label>
              </div>
            </div>
          </template>

          <template v-else>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>姓名</label>
              <div class="uc-field__body">
                <input v-model="form.seller_name" class="uc-input ql-in" type="text" placeholder="请输入真实姓名" />
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>身份证号</label>
              <div class="uc-field__body">
                <input v-model="form.id_card" class="uc-input ql-in" type="text" placeholder="请输入身份证号" />
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>身份证正反面</label>
              <div class="uc-field__body ql-pics">
                <label class="ql-up">
                  <input type="file" accept="image/*" style="display: none" @change="pickFile($event, 'id_card_front')" />
                  <img v-if="form.id_card_front" :src="form.id_card_front" class="ql-thumb" alt="身份证正面" />
                  <span v-else class="ql-up__txt">正面</span>
                </label>
                <label class="ql-up">
                  <input type="file" accept="image/*" style="display: none" @change="pickFile($event, 'id_card_back')" />
                  <img v-if="form.id_card_back" :src="form.id_card_back" class="ql-thumb" alt="身份证背面" />
                  <span v-else class="ql-up__txt">背面</span>
                </label>
              </div>
            </div>
          </template>

          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" :disabled="saving" @click="submitQuality">
              {{ saving ? '提交中…' : '提交认证' }}
            </button>
            <button class="u-btn" type="button" @click="form.show = false">取消</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')

const info = ref<any>(null)
const saving = ref(false)
// form.apply_type/business_pic 等字段名对齐后端 UserService::setQuality（读 apply_type，不是 type），不要改名
const form = reactive<any>({
  show: false,
  apply_type: 2,
  corpname: '',
  regcode: '',
  business_pic: '',
  seller_name: '',
  id_card: '',
  id_card_front: '',
  id_card_back: ''
})

const status = computed(() => Number(info.value?.status ?? 0))
const statusTxt = computed(() => (status.value === 1 ? '已通过' : status.value === 2 ? '未通过' : '待审核'))

// loadQuality：读取当前登录用户的认证记录（/api/webUser/quality 无记录时返回 null，有记录直接返回行对象）
async function loadQuality() {
  try {
    const d = await apiGet<any>('/api/webUser/quality')
    info.value = d && d.id ? d : null
  } catch {
    info.value = null
  }
}

// openForm：点「立即认证/重新认证」进入填写态；已有记录时把库里的值回填表单（个人认证的正面图存在 license_image）
function openForm() {
  Object.assign(form, {
    show: true,
    apply_type: info.value ? Number(info.value.type) : 2,
    corpname: info.value?.corpname || '',
    regcode: info.value?.regcode || '',
    business_pic: info.value?.license_image || '',
    seller_name: info.value?.corpname || '',
    id_card: info.value?.regcode || '',
    id_card_front: info.value?.license_image || '',
    id_card_back: info.value?.license_image1 || ''
  })
}

// pickFile：选图后上传 /api/common/uploadFile，成功把返回的 url 写进对应表单字段
async function pickFile(e: Event, key: 'business_pic' | 'id_card_front' | 'id_card_back') {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  if (!/^image\//.test(file.type)) return toast('请选择图片文件', 'error')
  if (file.size > 10 * 1024 * 1024) return toast('图片不能超过 10MB', 'error')
  const fd = new FormData()
  fd.append('file', file)
  try {
    const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd })
    if (res?.code === 0 && res?.data?.url) {
      form[key] = res.data.url
    } else {
      toast(res?.msg || '上传失败', 'error')
    }
  } catch {
    toast('上传失败，请稍后重试', 'error')
  }
}

// submitQuality：按认证类型校验必填 → POST /api/webUser/qualitySave（后端会把状态重置为待审核）→ 回到查看态
async function submitQuality() {
  if (Number(form.apply_type) === 2) {
    if (!form.corpname.trim()) return toast('请输入公司名称', 'error')
    if (!form.regcode.trim()) return toast('请输入统一社会信用代码', 'error')
    if (!form.business_pic) return toast('请上传营业执照', 'error')
  } else {
    if (!form.seller_name.trim()) return toast('请输入姓名', 'error')
    if (!form.id_card.trim()) return toast('请输入身份证号', 'error')
    if (!form.id_card_front || !form.id_card_back) return toast('请上传身份证正反面', 'error')
  }
  saving.value = true
  try {
    const payload =
      Number(form.apply_type) === 2
        ? { apply_type: 2, corpname: form.corpname, regcode: form.regcode, business_pic: form.business_pic }
        : { apply_type: 1, seller_name: form.seller_name, id_card: form.id_card, id_card_front: form.id_card_front, id_card_back: form.id_card_back }
    await apiPost('/api/webUser/qualitySave', payload)
    toast('已提交，请等待审核')
    form.show = false
    await loadQuality()
  } catch (e: any) {
    toast(e?.message || '提交失败，请稍后重试', 'error')
  } finally {
    saving.value = false
  }
}

useHead({ title: '认证信息 - 电子元器件之家' })
await loadQuality()
</script>

<style scoped>
.ql-txt {
  line-height: 2;
  color: var(--c-ink);
}
.ql-note {
  color: var(--c-hot);
}
.ql-in {
  max-width: 420px;
}
.ql-badge {
  display: inline-block;
  padding: 3px 12px;
  border-radius: 999px;
  font-size: 12.5px;
}
.ql-badge.is-s0 {
  color: var(--c-warn);
  background: var(--c-warn-soft);
}
.ql-badge.is-s1 {
  color: var(--c-green);
  background: var(--c-green-soft);
}
.ql-badge.is-s2 {
  color: var(--c-hot);
  background: var(--c-hot-soft);
}
.ql-pics {
  display: flex;
  gap: 10px;
}
.ql-thumb {
  display: block;
  width: 130px;
  height: 90px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  background: var(--c-line-2);
}
.ql-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.ql-up {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 130px;
  height: 90px;
  border: 1px dashed var(--c-line);
  border-radius: var(--r-sm);
  cursor: pointer;
  color: var(--c-label);
  font-size: 13px;
}
.ql-up:hover {
  border-color: var(--c-accent);
  color: var(--c-accent);
}

/* 响应式 */
@media (max-width: 760px) {
  .ql-in {
    max-width: 100%;
  }
  .uc-head {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
}
@media (max-width: 480px) {
  .uc-field {
    flex-direction: column;
    gap: 6px;
  }
  .uc-field__label {
    width: auto;
    padding-top: 0;
    text-align: left;
  }
  .uc-radios {
    flex-direction: column;
    align-items: flex-start;
    height: auto;
    gap: 8px;
  }
  .uc-form__acts {
    flex-wrap: wrap;
  }
}
</style>
