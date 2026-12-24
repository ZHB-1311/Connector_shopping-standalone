<template>
  <div class="content_detail uc-stack">
    <section class="uc-head">
      <div class="uc-head__txt">
        <h1 class="uc-head__ttl">{{ id ? '编辑供应' : '发布供应' }}</h1>
        <p class="uc-head__sub">填写可供货的产品与联系方式，审核通过后展示给采购方</p>
      </div>
      <div class="uc-head__acts">
        <NuxtLink class="u-btn" to="/user/supply">返回列表</NuxtLink>
      </div>
    </section>

    <form class="uc-stack" @submit.prevent="save">
      <!-- 标题 -->
      <section class="uc-card">
        <header class="uc-card__hd"><h2>供应标题</h2></header>
        <div class="uc-card__bd">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>标题</label>
            <div class="uc-field__body">
              <input v-model="form.title" class="uc-input" type="text" autocomplete="off" placeholder="请输入供应的主要内容" />
            </div>
          </div>
        </div>
      </section>

      <!-- 供应产品 -->
      <section class="uc-card">
        <header class="uc-card__hd"><h2>供应产品</h2></header>
        <div class="uc-card__bd">
          <div class="uc-form">
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>产品分类</label>
              <div class="uc-field__body">
                <div class="su-cates">
                  <select v-model.number="form.cateid" class="uc-select" @change="form.category_id = 0">
                    <option :value="0">请选择一级分类</option>
                    <option v-for="c in topCates" :key="c.id" :value="c.id">{{ cateName(c.name) }}</option>
                  </select>
                  <select v-model.number="form.category_id" class="uc-select">
                    <option :value="0">请选择二级分类</option>
                    <option v-for="c in childrenOf(form.cateid)" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>单价(元)</label>
              <div class="uc-field__body uc-field--sm">
                <input v-model="form.price" class="uc-input" type="text" autocomplete="off" placeholder="填 0 则为面议" />
              </div>
            </div>
            <div class="uc-field">
              <label class="uc-field__label"><span class="uc-req">*</span>供应数量</label>
              <div class="uc-field__body uc-field--sm">
                <input v-model="form.num" class="uc-input" type="text" autocomplete="off" placeholder="请输入可供货数量" />
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 联系人 -->
      <section class="uc-card">
        <header class="uc-card__hd"><h2>联系人</h2></header>
        <div class="uc-card__bd">
          <div class="uc-field">
            <label class="uc-field__label"><span class="uc-req">*</span>联系电话</label>
            <div class="uc-field__body uc-field--sm">
              <input v-model="form.tel" class="uc-input" type="text" autocomplete="off" placeholder="请输入手机号" />
            </div>
          </div>
        </div>
      </section>

      <!-- 详情 -->
      <section class="uc-card">
        <header class="uc-card__hd"><h2>产品详情</h2></header>
        <div class="uc-card__bd">
          <div class="uc-field">
            <label class="uc-field__label">详情描述</label>
            <div class="uc-field__body">
              <textarea v-model="form.content" class="uc-textarea" rows="7" placeholder="封装、品牌、批次、交期等"></textarea>
            </div>
          </div>
        </div>
        <footer class="uc-card__ft">
          <NuxtLink class="u-btn" to="/user/supply">取消</NuxtLink>
          <button class="u-btn is-primary" type="submit">立即提交</button>
        </footer>
      </section>
    </form>
  </div>
</template>

<script setup lang="ts">
usePageCss('user')
const route = useRoute()
const { topCates, childrenOf, load: loadSite } = useSite()
// 分类名改写统一走公共 composable：普通用户隐藏字母前缀，员工侧看原名
const cateName = useCateName()
const id = computed(() => Number(route.query.id || 0))
const form = reactive<any>({ title: '', price: '', num: '', cateid: 0, category_id: 0, tel: '', content: '' })

async function load() {
  await loadSite()
  if (!id.value) return
  try {
    const d = await apiGet<any>('/api/webSupply/myEdit', { id: id.value })
    const info = d.info || d
    Object.assign(form, {
      title: info.title,
      price: info.price,
      num: info.num,
      tel: info.tel,
      content: info.content,
      cateid: Array.isArray(info.cid) ? info.cid[0] : Number(info.cate_id || 0),
      category_id: Array.isArray(info.cid) ? info.cid[1] : 0
    })
  } catch {
    /* ignore */
  }
}
async function save() {
  if (!form.title) return alert('请填写供应标题')
  if (!form.cateid) return alert('请选择产品分类')
  if (!form.price) return alert('请填写单价，面议请填 0')
  if (!form.num) return alert('请填写供应数量')
  if (!form.tel) return alert('请填写联系电话')
  try {
    if (id.value) (form as any).id = id.value
    await apiPost('/api/webSupply/mySave', { ...form })
    alert('保存成功')
    await navigateTo('/user/supply')
  } catch (e: any) {
    alert(e?.message || '保存失败')
  }
}
useHead({ title: '发布供货 - 电子元器件之家' })
await load()
</script>

<style scoped>
.su-cates {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
  max-width: 460px;
}

/* 响应式：窄屏页头换行、表单标签改上下排布、小控件满宽，避免横向溢出 */
@media (max-width: 980px) {
  .uc-head {
    flex-wrap: wrap;
  }
  .uc-field {
    flex-direction: column;
    gap: 6px;
  }
  .uc-field__label {
    width: auto;
    padding-top: 0;
    text-align: left;
  }
  .uc-field--sm .uc-input,
  .uc-field--sm .uc-select {
    width: 100%;
  }
  .su-cates {
    max-width: none;
  }
}
/* 响应式：收小卡片内边距 */
@media (max-width: 760px) {
  .uc-card__bd {
    padding: 14px;
  }
  .uc-card__hd,
  .uc-card__ft {
    padding-left: 14px;
    padding-right: 14px;
  }
}
/* 响应式：分类选择器单列、底部按钮可换行 */
@media (max-width: 480px) {
  .su-cates {
    grid-template-columns: 1fr;
  }
  .uc-card__ft {
    flex-wrap: wrap;
  }
}
</style>
