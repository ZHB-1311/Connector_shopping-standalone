<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">开票资料</h1>
        <p class="uc-head__sub">维护发票抬头信息，下单时可选用</p>
      </div>
      <div class="uc-head__acts">
        <button class="u-btn is-primary" type="button" @click="openForm(tab)">新增{{ tab === 1 ? '普通' : '专用' }}发票</button>
      </div>
    </section>

    <section class="uc-card">
      <header class="uc-card__hd">
        <div class="uc-tabs">
          <button type="button" class="uc-tabs__btn" :class="{ 'is-on': tab === 1 }" @click="tab = 1">
            增值税普通发票<i v-if="countOf(1)">{{ countOf(1) }}</i>
          </button>
          <button type="button" class="uc-tabs__btn" :class="{ 'is-on': tab === 2 }" @click="tab = 2">
            增值税专用发票<i v-if="countOf(2)">{{ countOf(2) }}</i>
          </button>
        </div>
      </header>

      <div class="uc-card__bd uc-card__bd--flush">
        <table v-if="filtered.length" class="uc-table">
          <thead>
            <tr>
              <th>发票抬头</th>
              <th>税号</th>
              <th>内容</th>
              <th style="width: 150px">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="i in filtered" :key="i.id">
              <td class="uc-strong">{{ i.title }}</td>
              <td class="sku">{{ i.tax_no || '—' }}</td>
              <td class="uc-muted">{{ i.content || '—' }}</td>
              <td class="uc-col-act">
                <button class="u-btn" type="button" @click="openForm(i.type, i)">编辑</button>
                <button class="u-btn iv-del" type="button" @click="del(i)">删除</button>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-else class="uc-empty">
          <span class="uc-empty__ico">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h7L19 9v11.5H6.5z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M13 3.5V9h6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><path d="M9.5 13h6M9.5 16.5h4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
          </span>
          <p>暂无{{ tab === 1 ? '普通' : '专用' }}发票信息</p>
          <button class="u-btn" type="button" @click="openForm(tab)">立即新增</button>
        </div>
      </div>
    </section>

    <!-- 表单 -->
    <section v-if="form.show" class="uc-card">
      <header class="uc-card__hd">
        <h2>{{ form.id ? '编辑发票' : '新增发票' }}</h2>
        <button class="u-btn" type="button" @click="form.show = false">关闭</button>
      </header>
      <div class="uc-card__bd">
        <div class="uc-form">
          <div class="uc-field">
            <label class="uc-field__label">发票类型</label>
            <div class="uc-field__body">
              <div class="uc-radios">
                <label><input v-model.number="form.type" type="radio" :value="1" />增值税普通发票</label>
                <label><input v-model.number="form.type" type="radio" :value="2" />增值税专用发票</label>
              </div>
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>发票抬头</label>
            <div class="uc-field__body">
              <input v-model="form.title" class="uc-input iv-in" type="text" placeholder="请输入发票抬头" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">税号</label>
            <div class="uc-field__body">
              <input v-model="form.tax_no" class="uc-input iv-in" type="text" placeholder="纳税人识别号" />
            </div>
          </div>
          <div class="uc-field">
            <label class="uc-field__label">内容</label>
            <div class="uc-field__body">
              <input v-model="form.content" class="uc-input iv-in" type="text" placeholder="如：明细" />
            </div>
          </div>
          <div class="uc-form__acts">
            <button class="u-btn is-primary" type="button" @click="save">保存</button>
            <button class="u-btn" type="button" @click="form.show = false">取消</button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const tab = ref(1)
const list = ref<any[]>([])
const form = reactive<any>({ show: false, id: 0, type: 1, title: '', tax_no: '', content: '' })

const filtered = computed(() => list.value.filter((i) => Number(i.type) === tab.value))
const countOf = (t: number) => list.value.filter((i) => Number(i.type) === t).length

async function load() {
  try {
    const d = await apiGet<any>('/api/webUser/invoiceList')
    list.value = Array.isArray(d) ? d : d?.list || []
  } catch {
    list.value = []
  }
}
function openForm(type: number, i?: any) {
  Object.assign(
    form,
    i ? { ...i, show: true } : { show: true, id: 0, type, title: '', tax_no: '', content: '' }
  )
}
async function save() {
  if (!form.title) return alert('请填写发票抬头')
  try {
    await apiPost('/api/webUser/invoiceSave', { ...form })
    form.show = false
    await load()
  } catch (e: any) {
    alert(e?.message || '保存失败')
  }
}
async function del(i: any) {
  if (!confirm('确认删除该发票信息？')) return
  try {
    await apiGet('/api/webUser/invoiceDel', { id: i.id })
    await load()
  } catch (e: any) {
    alert(e?.message || '删除失败')
  }
}
useHead({ title: '发票管理 - 电子元器件之家' })
await load()
</script>

<style scoped>
.iv-in {
  max-width: 420px;
}
.iv-del:hover {
  border-color: var(--c-hot);
  color: var(--c-hot);
}

/* 响应式 */
@media (max-width: 980px) {
  /* 页头竖排，Tab 与操作可换行 */
  .uc-head {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .uc-head__acts {
    width: 100%;
    flex-wrap: wrap;
    justify-content: flex-start;
  }
  .uc-tabs {
    flex-wrap: wrap;
  }
}
@media (max-width: 760px) {
  /* 输入框占满宽度，发票表格横向滚动 */
  .iv-in {
    max-width: 100%;
  }
  .uc-card__bd--flush {
    overflow-x: auto;
  }
  .uc-table {
    min-width: 560px;
  }
}
@media (max-width: 480px) {
  /* 表单项标签与内容竖排；单选框竖排 */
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
