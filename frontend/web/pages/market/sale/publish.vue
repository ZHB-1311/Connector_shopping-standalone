<template>
  <div class="sp-page">
    <div class="sp-bar">
      <div class="container sp-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/market/sale">用户出售</NuxtLink>
        <span>&gt;</span>
        <span class="sp-bar__cur">{{ isEdit ? '编辑出售' : '发布出售' }}</span>
      </div>
    </div>

    <div class="container sp-wrap">
      <header class="sp-head">
        <h1>{{ isEdit ? '编辑出售信息' : '发布出售信息' }}</h1>
        <p>发布即展示，无需审核。请如实填写型号与数量，交易由买卖双方线下完成。</p>
      </header>

      <div class="sp-layout">
        <form class="sp-form" @submit.prevent="submit">
          <section class="sp-sec">
            <h2>基本信息</h2>
            <div class="sp-row">
              <label class="sp-field sp-field--full">
                <span>商品名称 <b>*</b></span>
                <input v-model.trim="form.title" maxlength="60" placeholder="2–60 字，如：TI 原装 LM358 运算放大器" />
              </label>
            </div>
            <div class="sp-row">
              <div class="sp-field sp-field--full">
                <span>商品分类 <b>*</b></span>
                <CateCascader v-model="form.cate_id" :options="cateTree" :loading="cateLoading" placeholder="请选择末级分类" />
              </div>
            </div>
            <div class="sp-row">
              <label class="sp-field">
                <span>型号 <b>*</b></span>
                <input v-model.trim="form.sku" maxlength="100" placeholder="自由填写，2–100 字" />
              </label>
              <label class="sp-field">
                <span>品牌</span>
                <input v-model.trim="form.brand" maxlength="50" placeholder="选填" />
              </label>
            </div>
            <div class="sp-row">
              <label class="sp-field">
                <span>成色 <b>*</b></span>
                <select v-model.number="form.type">
                  <option :value="1">二手</option>
                  <option :value="0">全新</option>
                </select>
              </label>
              <label class="sp-field">
                <span>可供数量 <b>*</b></span>
                <input v-model.number="form.num" type="number" min="1" max="999999999" />
              </label>
              <label class="sp-field">
                <span>库存单位 <b>*</b></span>
                <select v-model="form.unit">
                  <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                </select>
              </label>
            </div>
            <label class="sp-field sp-field--full">
              <span>商品描述</span>
              <textarea v-model.trim="form.miaoshu" maxlength="500" rows="3" placeholder="≤500 字，如成色、批次、包装等" />
            </label>
          </section>

          <section class="sp-sec">
            <h2>价格与交易</h2>
            <div class="sp-radio">
              <button v-for="q in quoteTypes" :key="q.value" type="button" class="sp-radio__btn" :class="{ 'is-on': form.quote_type === q.value }" @click="setQuoteType(q.value)">
                {{ q.label }}
              </button>
            </div>
            <div v-if="form.quote_type !== 3" class="sp-row">
              <label class="sp-field">
                <span>{{ form.quote_type === 1 ? '单价' : '整批总价' }} <b>*</b></span>
                <input v-model="form.price" type="number" min="0.01" step="0.01" placeholder="0.00" />
              </label>
              <label v-if="form.quote_type === 1" class="sp-field">
                <span>计价单位 <b>*</b></span>
                <select v-model="form.price_unit">
                  <option value="">请选择</option>
                  <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                </select>
              </label>
              <p v-else class="sp-hint">{{ form.num || 0 }}{{ form.unit }} 整批总价</p>
            </div>
            <div class="sp-row">
              <label class="sp-field">
                <span>是否接受部分交易</span>
                <select v-model.number="form.partial_trade">
                  <option :value="0">仅整批</option>
                  <option :value="1">可部分交易</option>
                </select>
              </label>
              <label v-if="form.partial_trade === 1" class="sp-field">
                <span>最低起订量</span>
                <input v-model.number="form.min_qty" type="number" min="1" :max="form.num" />
              </label>
            </div>
          </section>

          <section class="sp-sec">
            <h2>图片 <small>最多 9 张，首图为主图</small></h2>
            <div class="sp-pics">
              <div v-for="(p, i) in form.pics" :key="p" class="sp-pic">
                <img :src="p" alt="" />
                <span v-if="i === 0" class="sp-pic__main">主图</span>
                <div class="sp-pic__ops">
                  <button type="button" :disabled="i === 0" @click="movePic(i, -1)">←</button>
                  <button type="button" :disabled="i === form.pics.length - 1" @click="movePic(i, 1)">→</button>
                  <button type="button" class="is-del" @click="form.pics.splice(i, 1)">×</button>
                </div>
              </div>
              <label v-if="form.pics.length < 9" class="sp-upload">
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple @change="onPickPics" />
                <span>{{ uploading ? '上传中…' : '+ 上传图片' }}</span>
              </label>
            </div>
            <p class="sp-hint">支持 jpg / png / webp，单张 ≤5MB。<template v-if="picRequired">当前分类发布需至少 1 张图片。</template></p>
          </section>

          <section class="sp-sec">
            <h2>技术资料 <small>可选，仅 PDF，最多 5 个</small></h2>
            <ul v-if="form.tech_files.length" class="sp-files">
              <li v-for="(f, i) in form.tech_files" :key="i">
                <span class="sp-files__type">PDF</span>
                <a :href="f.url" target="_blank" rel="noopener">{{ f.name }}</a>
                <button type="button" @click="form.tech_files.splice(i, 1)">删除</button>
              </li>
            </ul>
            <label v-if="form.tech_files.length < 5" class="sp-upload sp-upload--file">
              <input type="file" accept="application/pdf,.pdf" @change="onPickPdf" />
              <span>{{ uploadingFile ? '上传中…' : '+ 上传 PDF 资料' }}</span>
            </label>
          </section>

          <section class="sp-sec">
            <h2>联系方式 <small>至少勾选一项公开</small></h2>
            <div class="sp-contacts">
              <div v-for="ct in contactTypes" :key="ct.value" class="sp-contact">
                <label class="sp-contact__chk">
                  <input v-model="contactOn[ct.value]" type="checkbox" />
                  {{ ct.label }}
                </label>
                <input v-model.trim="contactVal[ct.value]" :disabled="!contactOn[ct.value]" :placeholder="ct.placeholder" />
                <label class="sp-contact__pub">
                  <input v-model="contactPublic[ct.value]" type="checkbox" :disabled="!contactOn[ct.value]" />
                  公开
                </label>
              </div>
            </div>
            <p class="sp-hint">公开的联系方式会展示在详情页，供买家直接联系；未勾选「公开」的仅自己可见。</p>
          </section>

          <section class="sp-sec">
            <h2>其他</h2>
            <div class="sp-field sp-field--full sp-region">
              <span>所在地区</span>
              <RegionCascader v-model="region" placeholder="请选择省 / 市 / 区（可选）" />
            </div>
            <label class="sp-field sp-field--full">
              <span>详细说明</span>
              <textarea v-model="form.content" maxlength="2000" rows="4" placeholder="≤2000 字，支持换行，不支持 HTML" />
            </label>
            <div class="sp-ref">
              <span>参考商品（可选）：</span>
              <input v-model.trim="refKeyword" placeholder="输入商城商品名 / SKU 搜索" @keyup.enter.prevent="searchRef" />
              <button type="button" @click="searchRef">搜索</button>
              <div v-if="refResults.length" class="sp-ref__list">
                <button v-for="g in refResults" :key="g.id" type="button" @click="pickRef(g)">
                  <img v-if="g.logoimg" :src="g.logoimg" alt="" />
                  <span>{{ g.name }}<em>{{ g.sku }}</em></span>
                </button>
              </div>
              <p v-if="form.ref_goods_id" class="sp-hint">
                已关联参考商品 #{{ form.ref_goods_id }} <button type="button" class="sp-link" @click="form.ref_goods_id = 0">清除</button>
              </p>
            </div>
          </section>

          <p v-if="errMsg" class="sp-err">{{ errMsg }}</p>
          <div class="sp-actions">
            <NuxtLink to="/market/sale" class="sp-btn">取消</NuxtLink>
            <button class="sp-btn sp-btn--primary" type="submit" :disabled="saving">{{ saving ? '提交中…' : (isEdit ? '保存修改' : '立即发布') }}</button>
          </div>
        </form>

        <aside class="sp-aside">
          <h3>发布须知</h3>
          <ol>
            <li>平台仅提供信息展示，不参与交易、不担保真实性。</li>
            <li>型号可自由填写，平台不校验型号库。</li>
            <li>数量为发布者申报，平台不核验、不扣减。</li>
            <li>交易请通过公开联系方式线下沟通，自行核实。</li>
            <li>违规信息将被管理员下架，并可能限制发布。</li>
          </ol>
        </aside>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { apiGet, apiPost } from '~/composables/useApi'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const isEdit = computed(() => Number(route.query.id || 0) > 0)
const editId = computed(() => Number(route.query.id || 0))

const units = ref<string[]>(['颗', '个', '片', '盘', '卷', '盒', '包', '管', '托', '批'])
const contactTypes = [
  { value: 1, label: '手机', placeholder: '手机号' },
  { value: 2, label: '微信', placeholder: '微信号' },
  { value: 3, label: 'QQ', placeholder: 'QQ 号' },
  { value: 4, label: '邮箱', placeholder: '邮箱地址' },
]
const quoteTypes = [
  { value: 1, label: '单价' },
  { value: 2, label: '整批总价' },
  { value: 3, label: '面议' },
]

const form = reactive<any>({
  title: '',
  cate_id: '',
  sku: '',
  brand: '',
  type: 1,
  num: 1,
  unit: '个',
  miaoshu: '',
  quote_type: 1,
  price: '',
  price_unit: '个',
  partial_trade: 0,
  min_qty: 1,
  pics: [] as string[],
  tech_files: [] as any[],
  province: '',
  city: '',
  county: '',
  content: '',
  ref_goods_id: 0,
})
/* 省 / 市 / 区级联：组件用数组，表单仍按三个字符串提交 */
const region = computed<string[]>({
  get: () => [form.province || '', form.city || '', form.county || ''],
  set: (v) => {
    form.province = v?.[0] || ''
    form.city = v?.[1] || ''
    form.county = v?.[2] || ''
  }
})

const contactOn = reactive<any>({ 1: true, 2: false, 3: false, 4: false })
const contactVal = reactive<any>({ 1: '', 2: '', 3: '', 4: '' })
const contactPublic = reactive<any>({ 1: true, 2: true, 3: true, 4: true })
/** 分类走公开接口 /api/goodsCate/index（扁平 pid 列表），前端拼成级联树 */
const cateRows = ref<any[]>([])
const cateLoading = ref(false)
const picRequired = ref(false)
const saving = ref(false)
const uploading = ref(false)
const uploadingFile = ref(false)
const errMsg = ref('')
const refKeyword = ref('')
const refResults = ref<any[]>([])

const cateTree = computed(() => {
  const map = new Map<string, any>()
  for (const r of cateRows.value) map.set(String(r.id), { id: Number(r.id), name: r.name, pid: Number(r.pid || 0), children: [] })
  const roots: any[] = []
  for (const r of cateRows.value) {
    const node = map.get(String(r.id))
    const parent = map.get(String(r.pid || 0))
    if (parent) parent.children.push(node)
    else roots.push(node)
  }
  return roots
})

async function loadCates() {
  cateLoading.value = true
  try {
    const rows: any = await apiGet('/api/goodsCate/index')
    if (Array.isArray(rows)) cateRows.value = rows
  } catch {
    cateRows.value = []
  } finally {
    cateLoading.value = false
  }
}

async function loadForm() {
  try {
    const d: any = await apiGet('/api/webMarket/saleForm')
    units.value = d.units || units.value
  } catch {}
}

async function loadEdit() {
  if (!editId.value) return
  try {
    const d: any = await apiGet('/api/webMarket/saleMyEdit', { id: editId.value })
    Object.assign(form, {
      title: d.title || '',
      cate_id: String(d.cate_id || ''),
      sku: d.sku || '',
      brand: d.brand || '',
      type: Number(d.type ?? 1),
      num: Number(d.num || 1),
      unit: d.unit || '个',
      miaoshu: d.description || '',
      quote_type: Number(d.quote_type || 1),
      price: d.price ? String(d.price) : '',
      price_unit: d.price_unit || d.unit || '个',
      partial_trade: Number(d.partial_trade || 0),
      min_qty: Number(d.min_qty || 1),
      pics: Array.isArray(d.pics) ? d.pics : [],
      tech_files: Array.isArray(d.tech_files) ? d.tech_files : [],
      province: d.province || '',
      city: d.city || '',
      county: d.county || '',
      content: d.content || '',
    })
    const contacts = Array.isArray(d.contacts) ? d.contacts : []
    for (const c of contacts) {
      const t = Number(c.type)
      if (!contactOn[t]) continue
      contactOn[t] = true
      contactVal[t] = c.value || ''
      contactPublic[t] = Number(c.is_public) === 1
    }
  } catch (e: any) {
    errMsg.value = e?.message || '加载失败'
  }
}

function setQuoteType(v: number) {
  form.quote_type = v
}
function movePic(i: number, delta: number) {
  const j = i + delta
  if (j < 0 || j >= form.pics.length) return
  const arr = form.pics
  ;[arr[i], arr[j]] = [arr[j], arr[i]]
}

async function uploadOne(file: File): Promise<string> {
  const fd = new FormData()
  fd.append('file', file)
  const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd })
  if (res?.code === 0 && res?.data?.url) return res.data.url
  throw new Error(res?.msg || '上传失败')
}

async function onPickPics(ev: Event) {
  const input = ev.target as HTMLInputElement
  const files = Array.from(input.files || [])
  uploading.value = true
  errMsg.value = ''
  try {
    for (const f of files) {
      if (form.pics.length >= 9) break
      if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { errMsg.value = '仅支持 jpg/png/webp'; continue }
      if (f.size > 5 * 1024 * 1024) { errMsg.value = '单张图片不能超过 5MB'; continue }
      form.pics.push(await uploadOne(f))
    }
  } catch (e: any) {
    errMsg.value = e?.message || '上传失败'
  } finally {
    uploading.value = false
    input.value = ''
  }
}

async function onPickPdf(ev: Event) {
  const input = ev.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') {
    errMsg.value = '技术资料仅支持 PDF'
    input.value = ''
    return
  }
  if (file.size > 20 * 1024 * 1024) {
    errMsg.value = '单个 PDF 不能超过 20MB'
    input.value = ''
    return
  }
  uploadingFile.value = true
  errMsg.value = ''
  try {
    const url = await uploadOne(file)
    form.tech_files.push({ url, name: file.name, type: 'PDF' })
  } catch (e: any) {
    errMsg.value = e?.message || '上传失败'
  } finally {
    uploadingFile.value = false
    input.value = ''
  }
}

async function searchRef() {
  if (!refKeyword.value) return
  try {
    const d: any = await apiGet('/api/webMarket/saleForm', { ref_keyword: refKeyword.value })
    refResults.value = d.ref_goods || []
  } catch {
    refResults.value = []
  }
}
function pickRef(g: any) {
  form.ref_goods_id = Number(g.id)
  refResults.value = []
  refKeyword.value = ''
}

function buildContacts() {
  const out: any[] = []
  for (const t of [1, 2, 3, 4]) {
    const v = String(contactVal[t] || '').trim()
    if (contactOn[t] && v) out.push({ type: t, value: v, is_public: contactPublic[t] ? 1 : 0 })
  }
  return out
}

function validate() {
  if (form.title.length < 2 || form.title.length > 60) return '商品名称需 2–60 字'
  if (!form.cate_id) return '请选择商品分类'
  if (form.sku.length < 2 || form.sku.length > 100) return '型号需 2–100 字'
  if (!form.num || form.num < 1) return '请填写可供数量'
  if (!units.value.includes(form.unit)) return '请选择库存单位'
  if (form.quote_type !== 3) {
    if (!form.price || Number(form.price) <= 0) return '请填写大于 0 的价格'
    if (form.quote_type === 1 && !form.price_unit) return '请选择计价单位'
  }
  if (form.partial_trade === 1 && (!form.min_qty || form.min_qty > form.num)) return '最低起订量需在 1 与可供数量之间'
  if (picRequired.value && !form.pics.length) return '该分类发布需至少上传 1 张图片'
  const contacts = buildContacts()
  if (!contacts.length) return '请至少填写一种联系方式'
  if (!contacts.some((c) => c.is_public === 1)) return '至少需要一个公开联系方式'
  return ''
}

async function submit() {
  errMsg.value = validate()
  if (errMsg.value) return
  saving.value = true
  try {
    const body: any = {
      title: form.title,
      cate_id: form.cate_id,
      sku: form.sku,
      brand: form.brand,
      type: form.type,
      num: form.num,
      unit: form.unit,
      miaoshu: form.miaoshu,
      quote_type: form.quote_type,
      price: form.quote_type === 3 ? 0 : form.price,
      price_unit: form.quote_type === 1 ? form.price_unit : '',
      partial_trade: form.partial_trade,
      min_qty: form.partial_trade === 1 ? form.min_qty : 0,
      pics: form.pics,
      tech_files: form.tech_files,
      province: form.province,
      city: form.city,
      county: form.county,
      content: form.content,
      ref_goods_id: form.ref_goods_id,
      contacts: buildContacts(),
    }
    if (isEdit.value) body.id = editId.value
    const d: any = await apiPost('/api/webMarket/saleSave', body)
    await navigateTo(`/market/sale/${d.id}`)
  } catch (e: any) {
    errMsg.value = e?.message || '提交失败'
  } finally {
    saving.value = false
  }
}

function syncPicRequired() {
  const row = cateRows.value.find((c: any) => Number(c.id) === Number(form.cate_id))
  picRequired.value = Number(row?.market_pic_required || 0) === 1
}

watch(() => form.cate_id, syncPicRequired)

await Promise.all([loadForm(), loadCates()])
await loadEdit()
syncPicRequired()
useHead({ title: `${isEdit.value ? '编辑出售' : '发布出售'} - 供应求购 | 电子元器件之家`, meta: [{ name: 'robots', content: 'noindex,follow' }] })
</script>

<style scoped>
.sp-page { padding-bottom: 44px; background: var(--c-bg); }
.sp-bar { background: var(--c-card); border-bottom: 1px solid var(--c-line); }
.sp-bar__in { display: flex; gap: 8px; padding: 10px 0; font-size: var(--fs-xs); color: var(--c-muted); }
.sp-wrap { padding-top: 18px; }
.sp-head h1 { margin: 0; font-size: var(--fs-xl); color: var(--c-ink); }
.sp-head p { margin: 8px 0 18px; color: var(--c-muted); font-size: var(--fs-xs); }
.sp-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 20px; align-items: start; }
.sp-form { display: flex; flex-direction: column; gap: 14px; }
.sp-sec { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--r-md); padding: 18px 20px; }
.sp-sec h2 { margin: 0 0 14px; font-size: var(--fs-sm); color: var(--c-ink); }
.sp-sec h2 small { font-size: 12.5px; color: var(--c-label); font-weight: 400; margin-left: 8px; }
.sp-row { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 12px; }
.sp-field { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 160px; font-size: var(--fs-xs); color: var(--c-muted); }
.sp-field--full { width: 100%; margin-bottom: 12px; }
.sp-field > span b { color: var(--c-hot); }
.sp-field input, .sp-field select, .sp-field textarea { border: 1px solid var(--c-line); border-radius: var(--r-sm); padding: 9px 11px; font-size: var(--fs-xs); color: var(--c-ink); outline: none; background: #fff; font-family: inherit; }
.sp-field input:focus, .sp-field select:focus, .sp-field textarea:focus { border-color: var(--c-accent); box-shadow: 0 0 0 3px var(--c-accent-soft); }
.sp-field textarea { resize: vertical; }
.sp-radio { display: flex; gap: 8px; margin-bottom: 14px; }
.sp-radio__btn { border: 1px solid var(--c-line); background: #fff; border-radius: var(--r-sm); padding: 8px 20px; cursor: pointer; font-size: var(--fs-xs); color: var(--c-muted); }
.sp-radio__btn.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent-dark); font-weight: 600; }
.sp-hint { font-size: 12.5px; color: var(--c-label); margin: 6px 0 0; }
.sp-pics { display: flex; flex-wrap: wrap; gap: 10px; }
.sp-pic { position: relative; width: 104px; height: 104px; border: 1px solid var(--c-line); border-radius: var(--r-sm); overflow: hidden; background: #fff; }
.sp-pic img { width: 100%; height: 100%; object-fit: contain; }
.sp-pic__main { position: absolute; left: 0; top: 0; background: var(--c-accent); color: #fff; font-size: 11.5px; padding: 1px 6px; border-radius: 0 0 var(--r-xs) 0; }
.sp-pic__ops { position: absolute; inset: auto 0 0 0; display: flex; background: rgba(11,31,51,.72); }
.sp-pic__ops button { flex: 1; border: 0; background: none; color: #fff; cursor: pointer; font-size: 12.5px; padding: 3px 0; }
.sp-pic__ops button:disabled { opacity: .3; cursor: default; }
.sp-pic__ops .is-del { color: #ffb4ab; }
.sp-upload { width: 104px; height: 104px; border: 1px dashed var(--c-line); border-radius: var(--r-sm); display: grid; place-items: center; color: var(--c-muted); font-size: var(--fs-xs); cursor: pointer; background: #fafcfe; }
.sp-upload input { display: none; }
.sp-upload--file { width: auto; height: 40px; padding: 0 18px; display: inline-grid; }
.sp-files { list-style: none; margin: 0 0 10px; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.sp-files li { display: flex; align-items: center; gap: 10px; font-size: var(--fs-xs); }
.sp-files__type { background: var(--c-hot-soft); color: var(--c-hot); border-radius: var(--r-xs); padding: 1px 7px; }
.sp-files a { color: var(--c-accent-dark); }
.sp-files button { margin-left: auto; border: 0; background: none; color: var(--c-hot); cursor: pointer; }
.sp-contacts { display: flex; flex-direction: column; gap: 10px; }
.sp-contact { display: flex; gap: 10px; align-items: center; font-size: var(--fs-xs); }
.sp-contact__chk { width: 72px; display: flex; align-items: center; gap: 6px; color: var(--c-ink-2); }
.sp-contact input[type="text"], .sp-contact > input { flex: 1; border: 1px solid var(--c-line); border-radius: var(--r-sm); padding: 8px 11px; font-size: var(--fs-xs); outline: none; }
.sp-contact > input:disabled { background: #f5f7fa; }
.sp-contact__pub { display: flex; align-items: center; gap: 5px; color: var(--c-accent-dark); white-space: nowrap; }
.sp-ref { font-size: var(--fs-xs); color: var(--c-muted); }
.sp-ref > input { border: 1px solid var(--c-line); border-radius: var(--r-sm); padding: 8px 11px; font-size: var(--fs-xs); width: 240px; margin: 0 6px; }
.sp-ref > button { border: 1px solid var(--c-line); background: #fff; border-radius: var(--r-sm); padding: 8px 14px; cursor: pointer; }
.sp-ref__list { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
.sp-ref__list button { display: flex; gap: 10px; align-items: center; border: 1px solid var(--c-line); background: #fff; border-radius: var(--r-sm); padding: 6px 10px; cursor: pointer; text-align: left; }
.sp-ref__list img { width: 32px; height: 32px; object-fit: contain; }
.sp-ref__list em { display: block; font-style: normal; color: var(--c-label); font-family: var(--font-mono); font-size: 12.5px; }
.sp-link { border: 0; background: none; color: var(--c-accent-dark); cursor: pointer; }
.sp-err { background: var(--c-hot-soft); color: var(--c-hot); border-radius: var(--r-sm); padding: 10px 14px; font-size: var(--fs-xs); }
.sp-actions { display: flex; justify-content: flex-end; gap: 12px; }
.sp-btn { border: 1px solid var(--c-line); background: #fff; color: var(--c-ink-2); border-radius: var(--r-sm); padding: 11px 26px; font-size: var(--fs-sm); cursor: pointer; text-decoration: none; }
.sp-btn--primary { background: var(--c-accent); border-color: var(--c-accent); color: #fff; }
.sp-btn--primary:disabled { opacity: .6; }
.sp-aside { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--r-md); padding: 18px; position: sticky; top: 16px; }
.sp-aside h3 { margin: 0 0 10px; font-size: var(--fs-sm); }
.sp-aside ol { margin: 0; padding-left: 18px; color: var(--c-muted); font-size: var(--fs-xs); line-height: 2; }
@media (max-width: 900px) { .sp-layout { grid-template-columns: 1fr; } .sp-aside { position: static; } }
</style>

<style scoped>
/* 与采购单统一：分区标题左侧主色竖条，输入控件与主按钮视觉保持一致 */
.sp-sec h2 { display: flex; align-items: center; gap: 8px; }
.sp-sec h2::before { content: ''; width: 3px; height: 15px; border-radius: 2px; background: var(--c-accent); }
.sp-sec { padding: 18px 20px 22px; }
.sp-btn { border-radius: var(--r-sm); }
.sp-btn--primary { background: var(--c-accent); border-color: var(--c-accent); color: #fff; }
</style>
