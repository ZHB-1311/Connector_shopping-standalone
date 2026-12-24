<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">收货地址</h1>
        <p class="uc-head__sub">默认地址会在下单时自动选中</p>
      </div>
      <div class="uc-head__acts">
        <span class="uc-cnt">{{ list.length }} 个</span>
        <button class="u-btn is-primary" type="button" @click="openForm()">新增地址</button>
      </div>
    </section>

    <!-- 地址列表 -->
    <section class="uc-card">
      <div class="uc-card__bd">
        <div v-if="!list.length" class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s6-5.3 6-10a6 6 0 1 0-12 0c0 4.7 6 10 6 10Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><circle cx="12" cy="10.6" r="2.2" fill="none" stroke="currentColor" stroke-width="1.5" /></svg>
          </span>
          <p>还没有收货地址</p>
          <button class="u-btn" type="button" @click="openForm()">添加第一个地址</button>
        </div>

        <div v-else class="ad-grid">
          <article v-for="a in list" :key="a.id" class="ad" :class="{ 'is-default': a.is_default == 1 }">
            <header class="ad__hd">
              <span class="ad__name">{{ a.real_name }}</span>
              <span class="ad__tel uc-num">{{ a.phone }}</span>
              <span v-if="a.is_default == 1" class="uc-badge uc-badge--info">默认</span>
            </header>
            <p class="ad__con">
              <span>{{ a.province }}</span><span>{{ a.city }}</span><span>{{ a.county }}</span>
              <span class="ad__detail">{{ a.detail }}</span>
            </p>
            <footer class="ad__ft">
              <button v-if="a.is_default != 1" class="ad__link" type="button" @click="setDefault(a)">设为默认</button>
              <span v-else class="ad__link is-off">已是默认</span>
              <span class="ad__acts">
                <button class="ad__link" type="button" @click="openForm(a)">编辑</button>
                <button class="ad__link is-del" type="button" @click="del(a)">删除</button>
              </span>
            </footer>
          </article>
        </div>
      </div>
    </section>

    <!-- 表单 -->
    <section v-if="form.show" class="uc-card">
      <header class="uc-card__hd">
        <h2>{{ form.id ? '编辑地址' : '新增地址' }}</h2>
        <button class="u-btn" type="button" @click="form.show = false">关闭</button>
      </header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>收货人</label>
            <div class="uc-field__body">
              <input v-model="form.real_name" class="uc-input ad-in" type="text" placeholder="请输入收货人姓名" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>手机号</label>
            <div class="uc-field__body">
              <input v-model="form.phone" class="uc-input ad-in" type="text" placeholder="请输入手机号" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>所在地区</label>
            <div class="uc-field__body">
              <div ref="regionBox" class="ad-cascader" :class="{ 'is-open': region.open }">
                <!-- 点击展开省市区三栏面板；再次点击或点击面板外收起 -->
                <button class="uc-input ad-cascader__face" type="button" @click="toggleRegion">
                  <span v-if="form.province" class="ad-cascader__txt">{{ regionText }}</span>
                  <span v-else class="ad-cascader__ph">请选择省 / 市 / 区</span>
                  <svg class="ad-cascader__arrow" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </button>
                <div v-if="region.open" class="ad-cascader__panel">
                  <div class="ad-cascader__col">
                    <p class="ad-cascader__hd">省 / 直辖市</p>
                    <ul class="ad-cascader__list">
                      <li v-for="(p, i) in region.tree" :key="p.id" :class="{ 'is-act': i === region.pIdx }" @click="pickProvince(p, i)">{{ p.name }}</li>
                    </ul>
                  </div>
                  <div v-if="cityList.length" class="ad-cascader__col">
                    <p class="ad-cascader__hd">{{ isMuni ? '区 / 县' : '市' }}</p>
                    <ul class="ad-cascader__list">
                      <li v-for="(c, i) in cityList" :key="c.id" :class="{ 'is-act': i === region.cIdx }" @click="pickCity(c, i)">{{ c.name }}</li>
                    </ul>
                  </div>
                  <div v-if="countyList.length" class="ad-cascader__col">
                    <p class="ad-cascader__hd">区 / 县</p>
                    <ul class="ad-cascader__list">
                      <li v-for="(d, i) in countyList" :key="d.id" :class="{ 'is-act': i === region.dIdx }" @click="pickCounty(d, i)">{{ d.name }}</li>
                    </ul>
                  </div>
                  <p v-if="region.loading" class="ad-cascader__tip">地区数据加载中…</p>
                </div>
              </div>
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>详细地址</label>
            <div class="uc-field__body">
              <input v-model="form.detail" class="uc-input" type="text" placeholder="街道、门牌号等" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">默认设置</label>
            <div class="uc-field__body">
              <label class="uc-check">
                <input v-model="form.is_default" type="checkbox" :true-value="1" :false-value="0" />
                设为默认收货地址
              </label>
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="save">保存地址</button>
            <button class="u-btn" type="button" @click="form.show = false">取消</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const list = ref<any[]>([])
const regionBox = ref<HTMLElement | null>(null)
const form = reactive<any>({
  show: false,
  id: 0,
  real_name: '',
  phone: '',
  province: '',
  city: '',
  county: '',
  detail: '',
  is_default: 0
})
// region：省市区级联选择器的状态（树数据、三栏当前选中下标、面板开关）
const region = reactive<any>({ open: false, loading: false, tree: [], pIdx: -1, cIdx: -1, dIdx: -1 })
// cityList：当前选中省的下一级列表（直辖市的第二栏直接是区县）
const cityList = computed<any[]>(() => (region.pIdx >= 0 ? region.tree[region.pIdx]?.children || [] : []))
// isMuni：是否直辖市（第二栏是区县、没有第三栏），依据：其子节点没有下级
const isMuni = computed(() => {
  if (region.pIdx < 0) return false
  const c = region.tree[region.pIdx]?.children || []
  return c.length > 0 && !(c[0]?.children || []).length
})
// countyList：当前选中市的下一级区县列表（普通省份的第三栏）
const countyList = computed<any[]>(() => (!isMuni.value && region.cIdx >= 0 ? cityList.value[region.cIdx]?.children || [] : []))
// regionText：输入框上回显的完整地区文本（直辖市 county 为空也不显示多余空格）
const regionText = computed(() => [form.province, form.city, form.county].filter(Boolean).join(' '))

// loadArea：首次展开面板时拉取省市区树（接口 /api/address/area 对游客公开）
async function loadArea() {
  if (region.tree.length || region.loading) return
  region.loading = true
  try {
    const d = await apiGet<any[]>('/api/address/area')
    region.tree = Array.isArray(d) ? d : []
  } catch {
    region.tree = []
  }
  region.loading = false
  syncIdxFromForm()
}
// syncIdxFromForm：编辑回显——按表单里的省市区名称反查三栏选中下标（查不到就归 -1）
function syncIdxFromForm() {
  region.pIdx = region.tree.findIndex((p: any) => p.name === form.province)
  region.cIdx = region.dIdx = -1
  if (region.pIdx >= 0) {
    const cs = region.tree[region.pIdx]?.children || []
    region.cIdx = cs.findIndex((c: any) => c.name === form.city)
    if (region.cIdx >= 0 && !isMuni.value) {
      const ds = cs[region.cIdx]?.children || []
      region.dIdx = ds.findIndex((d: any) => d.name === form.county)
    }
  }
}
// toggleRegion：点地区框时展开/收起面板；首次展开拉数据，展开时按已有值回显选中
async function toggleRegion() {
  region.open = !region.open
  if (region.open) {
    await loadArea()
    syncIdxFromForm()
    document.addEventListener('click', onDocClick)
  } else {
    document.removeEventListener('click', onDocClick)
  }
}
// onDocClick：点击面板与输入框以外的区域时收起面板（谁触发：document click；效果：面板关闭并解绑监听）
function onDocClick(e: MouseEvent) {
  if (regionBox.value && !regionBox.value.contains(e.target as Node)) {
    region.open = false
    document.removeEventListener('click', onDocClick)
  }
}
// pickProvince：选省——重置市/区两栏；直辖市下一栏直接是区县
function pickProvince(p: any, i: number) {
  region.pIdx = i
  region.cIdx = region.dIdx = -1
  form.province = p.name
  form.city = ''
  form.county = ''
}
// pickCity：选市——普通省份继续展开第三栏；直辖市到此选完（区县落在 city 上，与 H5 端口径一致）自动收起
function pickCity(c: any, i: number) {
  region.cIdx = i
  region.dIdx = -1
  form.city = c.name
  form.county = ''
  if (isMuni.value || !(c.children || []).length) {
    region.open = false
    document.removeEventListener('click', onDocClick)
  }
}
// pickCounty：选区县——三栏选完，自动收起面板
function pickCounty(d: any, i: number) {
  region.dIdx = i
  form.county = d.name
  region.open = false
  document.removeEventListener('click', onDocClick)
}

async function load() {
  try {
    const d = await apiGet<any>('/api/address/getUserAddress')
    list.value = Array.isArray(d) ? d : d?.list || []
  } catch {
    list.value = []
  }
}
function openForm(a?: any) {
  Object.assign(
    form,
    a ? { ...a, show: true } : { show: true, id: 0, real_name: '', phone: '', province: '', city: '', county: '', detail: '', is_default: 0 }
  )
  // 打开表单时收起可能残留的地区下拉，编辑时由 syncIdxFromForm 重新回显
  region.open = false
  document.removeEventListener('click', onDocClick)
}
async function save() {
  if (!form.real_name) return alert('请填写收货人')
  if (!form.phone) return alert('请填写手机号')
  if (!form.province || !form.city) return alert('请选择所在地区')
  if (!form.detail) return alert('请填写详细地址')
  try {
    const url = form.id ? '/api/address/edit' : '/api/address/add'
    // payload：只挑 sp_user_address 真实存在的列。
    // form.show 是控制面板显隐的纯前端开关，传给后端会报「字段不存在: show」
    const payload = {
      id: form.id,
      real_name: form.real_name,
      phone: form.phone,
      province: form.province,
      city: form.city,
      county: form.county,
      detail: form.detail,
      // 复选框是 true-value=1 / false-value=0，这里统一成 1 或 0
      is_default: Number(form.is_default) === 1 ? 1 : 0
    }
    await apiPost(url, payload)
    form.show = false
    await load()
  } catch (e: any) {
    alert(e?.message || '保存失败')
  }
}
async function del(a: any) {
  if (!confirm('确认删除该地址？')) return
  try {
    await apiGet('/api/address/del', { id: a.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
async function setDefault(a: any) {
  try {
    await apiGet('/api/address/setDefault', { id: a.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '操作失败')
  }
}
useHead({ title: '收货地址 - 电子元器件之家' })
await load()
</script>

<style scoped>
.ad-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}
.ad {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  transition: border-color 0.22s ease, box-shadow 0.22s ease;
}
.ad:hover {
  border-color: #d3e2f2;
  box-shadow: var(--sh-soft);
}
.ad.is-default {
  border-color: #bcd6f0;
  background: linear-gradient(180deg, var(--c-accent-soft), var(--c-card) 42%);
}
.ad__hd {
  display: flex;
  align-items: center;
  gap: 9px;
}
.ad__name {
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 700;
}
.ad__tel {
  color: var(--c-muted);
  font-size: 13px;
}
.ad__con {
  flex: 1 1 auto;
  margin: 0;
  color: var(--c-muted);
  font-size: 13.5px;
  line-height: 1.7;
  word-break: break-word;
}
.ad__con span {
  margin-right: 2px;
}
.ad__detail {
  display: block;
}
.ad__ft {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 11px;
  border-top: 1px dashed var(--c-line);
}
.ad__acts {
  display: flex;
  align-items: center;
  gap: 14px;
}
.ad__link {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--c-accent);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: color 0.2s ease;
}
.ad__link:hover {
  color: var(--c-accent-dark);
  text-decoration: underline;
}
.ad__link.is-del:hover {
  color: var(--c-hot);
}
.ad__link.is-off {
  color: var(--c-label);
  cursor: default;
}
.ad__link.is-off:hover {
  color: var(--c-label);
  text-decoration: none;
}

/* 表单 */
.ad-in {
  max-width: 260px;
}

/* 省市区级联选择器 */
.ad-cascader {
  position: relative;
  max-width: 360px;
}
.ad-cascader__face {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  text-align: left;
  cursor: pointer;
}
.ad-cascader.is-open .ad-cascader__face,
.ad-cascader__face:focus {
  border-color: var(--c-accent);
  box-shadow: 0 0 0 3px rgba(10, 111, 214, 0.1);
  outline: 0;
}
.ad-cascader__txt {
  color: var(--c-ink-2);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ad-cascader__ph {
  color: #a7b4c4;
}
.ad-cascader__arrow {
  flex: 0 0 auto;
  width: 12px;
  height: 12px;
  color: var(--c-label);
  transition: transform 0.2s ease;
}
.ad-cascader.is-open .ad-cascader__arrow {
  transform: rotate(180deg);
}
.ad-cascader__panel {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  z-index: 30;
  display: flex;
  width: min(560px, 72vw);
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft-hover);
}
.ad-cascader__col {
  flex: 1 1 0;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.ad-cascader__col + .ad-cascader__col {
  border-left: 1px solid var(--c-line);
}
.ad-cascader__hd {
  margin: 0;
  padding: 9px 12px;
  border-bottom: 1px solid var(--c-line);
  color: var(--c-label);
  font-size: 12.5px;
  background: var(--c-accent-soft);
}
.ad-cascader__list {
  margin: 0;
  padding: 4px 0;
  list-style: none;
  max-height: 252px;
  overflow-y: auto;
}
.ad-cascader__list li {
  padding: 7px 12px;
  color: var(--c-ink-2);
  font-size: 13.5px;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}
.ad-cascader__list li:hover {
  background: var(--c-accent-soft);
  color: var(--c-accent);
}
.ad-cascader__list li.is-act {
  background: var(--c-accent);
  color: #fff;
}
.ad-cascader__tip {
  margin: 0;
  padding: 16px 14px;
  color: var(--c-label);
  font-size: 13px;
}

@media (max-width: 1100px) {
  .ad-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
