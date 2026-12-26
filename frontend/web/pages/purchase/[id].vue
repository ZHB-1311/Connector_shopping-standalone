<template>
  <div v-if="!info" class="pd-empty">
    <p>该求购信息不存在、已关闭或已删除</p>
    <NuxtLink to="/purchase">返回求购列表</NuxtLink>
  </div>

  <div v-else class="pd-page">
    <div class="pd-bar">
      <div class="container pd-bar__in">
        <NuxtLink to="/">首页</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/market">供应求购</NuxtLink>
        <span>&gt;</span>
        <NuxtLink to="/purchase">求购需求</NuxtLink>
        <span>&gt;</span>
        <span class="pd-bar__cur">需求详情</span>
      </div>
    </div>

    <div class="container pd-layout">
      <main class="pd-main">
        <header class="pd-head">
          <h1 class="pd-head__ttl">{{ info.title }}</h1>
          <div class="pd-head__meta">
            <span class="pd-badge">{{ info.status_text }}</span>
            <span>{{ fmtDate(info.creat_time) }} 发布</span>
            <span>分类：{{ info.cate_name || '未分类' }}</span>
            <span>浏览 {{ info.views || 0 }} · 收藏 {{ info.collect_count || 0 }}</span>
          </div>
        </header>

        <!-- 顶部大图展示：优先展示产品/需求图片，多图时可点击缩略图切换 -->
        <section v-if="gallery.length" class="pd-card pd-gallery">
          <div class="pd-gallery__stage">
            <img :src="activePic" :alt="info.title || '求购图片'" />
          </div>
          <div v-if="gallery.length > 1" class="pd-gallery__thumbs">
            <button
              v-for="(src, idx) in gallery"
              :key="idx"
              type="button"
              class="pd-gallery__thumb"
              :class="{ 'is-on': src === activePic }"
              @click="activePic = src"
            >
              <img :src="src" :alt="`图片 ${idx + 1}`" loading="lazy" />
            </button>
          </div>
        </section>

        <section class="pd-card">
          <h2 class="pd-card__ttl">需求信息</h2>
          <table class="pd-table">
            <tbody>
              <tr>
                <th>商品名称</th>
                <td>{{ info.product_name || '—' }}</td>
              </tr>
              <tr v-if="!multiItems">
                <th>型号</th>
                <td>{{ info.model || '—' }}</td>
              </tr>
              <tr>
                <th>采购类型</th>
                <td>{{ typeText(info.type) }}</td>
              </tr>
              <tr>
                <th>是否需要发票</th>
                <td>{{ invoiceText(info.fapiao) }}</td>
              </tr>
              <tr>
                <th>成色要求</th>
                <td>{{ conditionText(info.condition_require) }}</td>
              </tr>
              <tr v-if="!multiItems">
                <th>需求数量</th>
                <td>{{ qtyText(info.qty, info.unit) }}</td>
              </tr>
              <tr v-else>
                <th>料号明细</th>
                <td>
                  <div class="pd-items">
                    <div class="pd-items__hd">
                      <span>#</span><span>型号 / 料号</span><span>数量</span><span>备注</span><span>图片</span>
                    </div>
                    <div v-for="(it, i) in info.items" :key="i" class="pd-items__r">
                      <span class="pd-items__idx">{{ i + 1 }}</span>
                      <span class="pd-items__model">{{ it.model }}</span>
                      <span class="pd-items__qty">{{ qtyText(it.qty, it.unit) }}</span>
                      <span class="pd-items__remark">{{ it.remark || '—' }}</span>
                      <span class="pd-items__pic"><img v-if="itemPic(it, i)" :src="itemPic(it, i)" :alt="`${it.model} 图片`" loading="lazy" /><template v-else>—</template></span>
                    </div>
                  </div>
                </td>
              </tr>
              <tr>
                <th>预算</th>
                <td class="pd-price">{{ budgetText(info) }}</td>
              </tr>
              <tr>
                <th>需求描述</th>
                <td class="pd-desc">{{ info.description || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <section class="pd-card">
          <h2 class="pd-card__ttl">联系方式</h2>
          <template v-if="info.contacts && info.contacts.length">
            <ul class="pd-contacts">
              <li v-for="c in info.contacts" :key="c.type">
                <span>{{ contactLabel(c.type) }}</span>
                <b>{{ c.value }}</b>
              </li>
            </ul>
          </template>
          <p v-else class="pd-note">发布者未公开联系方式。</p>
          <p class="pd-note">请通过以上联系方式与发布者直接沟通。平台仅提供信息展示，不参与交易、不担保真实性。</p>
        </section>

        <p class="pd-disclaimer">
          免责声明：以上信息由采购商自行提供，其真实性由发布者负责。建议交易前确认对方资质，批量采购请签署正规合同。
        </p>
      </main>

      <aside class="pd-aside">
        <div class="pd-side-card">
          <div class="pd-buyer">
            <span class="pd-buyer__avatar">{{ (info.publisher_display_name || '匿').slice(0, 1) }}</span>
            <div>
              <p class="pd-buyer__name">{{ info.publisher_display_name }}</p>
              <p class="pd-buyer__sub">匿名采购</p>
            </div>
          </div>

          <template v-if="info.is_owner">
            <NuxtLink class="pd-btn is-ghost" to="/user/market/purchase">管理我的求购</NuxtLink>
            <NuxtLink class="pd-btn" :to="`/purchase/publish?id=${info.id}`">编辑需求</NuxtLink>
          </template>
          <template v-else>
            <button class="pd-btn" type="button" @click="toggleFav">{{ info.favorited ? '已收藏' : '收藏该求购' }}</button>
            <button v-if="loggedIn" class="pd-btn is-ghost" type="button" @click="blockPublisher">屏蔽发布者</button>
          </template>
        </div>

        <div class="pd-side-card pd-side-card--tip">
          <h3>联系说明</h3>
          <ol>
            <li>买卖双方通过公开联系方式直接联系</li>
            <li>平台不提供在线报价、站内私信与担保交易</li>
            <li>请自行核实发布者身份与需求真实性</li>
          </ol>
        </div>
      </aside>
    </div>

  </div>
</template>

<script setup lang="ts">
import { apiGet, apiPost } from '~/composables/useApi'

const route = useRoute()
const { loggedIn } = useAuth()
const id = computed(() => Number(route.params.id))
const info = ref<any>(null)
// multiItems：料号不少于 2 条时才切到明细表格；单条沿用原来的「型号」「需求数量」两行
const multiItems = computed(() => Array.isArray(info.value?.items) && info.value.items.length > 1)
// itemPics：收集每条产品行上传的图片，供详情页商品图片区展示
const itemPics = computed(() => {
  // 接口没返回产品行时返回空数组，避免模板报错
  const rows = Array.isArray(info.value?.items) ? info.value.items : []
  // 逐行取图：优先行级 pic，旧数据兜底整体 pics 按行下标取
  const fromRows = rows.map((it: any, i: number) => itemPic(it, i))
  // 过滤掉空值
  const rowPics = fromRows.filter((src: string) => src !== '')
  // 行级完全没有图时退回整体 pics，避免老数据图片不显示
  return rowPics.length ? rowPics : (Array.isArray(info.value?.pics) ? info.value.pics : [])
})
// gallery：汇总顶部大图区要展示的图片列表，兼容 itemPics 与接口 image 字段
const gallery = computed<string[]>(() => {
  // 优先用产品行汇总的 itemPics
  if (itemPics.value.length) return itemPics.value
  // 其次兜底接口直接返回的 image 字段
  if (info.value?.image) return [String(info.value.image)]
  // 都没有则返回空数组，模板自动隐藏大图区
  return []
})
// activePic：当前大图展示的图片地址，默认第一张
const activePic = ref('')
// watch：图片列表变化时自动把主图重置为第一张，避免切页后显示旧图
watch(
  // 监听 gallery 变化
  gallery,
  // 拿到新列表后默认选中第一张
  (arr) => {
    // 有图选第一张，无图置空
    activePic.value = arr[0] || ''
  },
  // 进入页面立即执行一次，保证首屏就有主图
  { immediate: true }
)

// itemPic：取某一行的图片；新后端读行级 pic，未部署时按顺序兜底整体 pics
function itemPic(it: any, i: number) {
  // 行级 pic 有值就直接用
  const own = String(it?.pic || '')
  // 有行级图直接返回
  if (own) return own
  // 整体 pics 存在时按行下标取一张
  const pics = Array.isArray(info.value?.pics) ? info.value.pics : []
  // 没有对应下标就返回空串
  return String(pics[i] || '')
}

async function load() {
  try {
    info.value = await apiGet('/api/webPurchase/info', { id: id.value })
  } catch {
    info.value = null
  }
}

function conditionText(c: any) {
  return { 1: '全新', 2: '二手', 3: '不限' }[Number(c)] || '不限'
}
// typeText：把采购类型码转成中文；0 全新、1 二手或回收
function typeText(t: any) {
  // 用映射表兜底，未知值显示全新
  return { 0: '全新', 1: '二手或回收' }[Number(t)] || '全新'
}
// invoiceText：把发票类型码转成中文；0 不需要、1 专票、2 普票
function invoiceText(f: any) {
  // 用映射表兜底，未知值显示不需要发票
  return { 0: '不需要发票', 1: '增值税专用发票', 2: '增值税普通发票' }[Number(f)] || '不需要发票'
}
// qtyText：数量为空或 0 时显示「面议」，否则拼上单位
function qtyText(q: any, u: any) {
  // 后端用 0 表示未填数量
  const n = Number(q)
  // 0 或非法值直接显示面议
  if (!n || n < 1) return '面议'
  // 有数量就带上单位，单位缺省用「个」
  return `${n}${u || '个'}`
}

async function toggleFav() {
  if (!loggedIn.value) return navigateTo(`/login?redirect=${encodeURIComponent(route.fullPath)}`)
  try {
    const d: any = await apiPost('/api/webMarket/favoriteToggle', { biz_type: 3, biz_id: id.value })
    info.value.favorited = d.favorited
    info.value.collect_count = d.collect_count
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '操作失败')
  }
}

async function blockPublisher() {
  if (!info.value?.publisher_uid) return
  if (import.meta.client && !confirm('屏蔽后，您将不再看到该用户发布的出售/求购信息。确定？')) return
  try {
    await apiPost('/api/webMarket/blockAdd', { blocked_user_id: info.value.publisher_uid })
    if (import.meta.client) alert('已屏蔽')
    await navigateTo('/purchase')
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '操作失败')
  }
}
function contactLabel(type: any) {
  return { 1: '电话', 2: '微信', 3: 'QQ' }[Number(type)] || '联系'
}
function budgetText(p: any) {
  const min = p?.budget_min
  const max = p?.budget_max
  if (min == null && max == null) return '面议'
  if (min != null && max != null) return `¥${min} – ¥${max}`
  if (min != null) return `≥ ¥${min}`
  return `≤ ¥${max}`
}
function fmtDate(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const d = new Date(n * 1000)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

useHead({
  title: `${info.value?.title || '求购详情'} - 供应求购 | 电子元器件之家`,
  meta: [{ name: 'robots', content: 'noindex,follow' }]
})
await load()
</script>

<style scoped>
.pd-page {
  padding-bottom: 44px;
  background: var(--c-bg);
}
.pd-bar {
  background: var(--c-card);
  border-bottom: 1px solid var(--c-line);
}
.pd-bar__in {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 40px;
  color: var(--c-label);
  font-size: 13px;
}
.pd-bar__in a {
  color: var(--c-label);
  text-decoration: none;
}
.pd-bar__in a:hover {
  color: var(--c-accent);
}
.pd-bar__cur {
  color: var(--c-muted);
}
.pd-layout {
  display: flex;
  align-items: flex-start;
  gap: 18px;
  padding-top: 16px;
}
.pd-main {
  flex: 1 1 auto;
  min-width: 0;
}
.pd-head {
  margin-bottom: 14px;
  padding: 20px 24px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pd-head__ttl {
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 21.5px;
  font-weight: 800;
  line-height: 1.45;
}
.pd-head__meta {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  color: var(--c-label);
  font-size: 13px;
}
.pd-badge {
  padding: 2px 10px;
  border-radius: var(--r-pill);
  background: rgba(46, 204, 113, 0.12);
  color: #1e9e5a;
  font-weight: 600;
}
.pd-card {
  margin-bottom: 14px;
  padding: 18px 24px 22px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pd-card__ttl {
  margin: 0 0 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--c-line-2);
  color: var(--c-ink);
  font-size: 15.5px;
  font-weight: 700;
}
/* ---------- 顶部大图展示 ---------- */
.pd-gallery {
  padding: 16px;
}
.pd-gallery__stage {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: min(460px, 60vh);
  background: #fff;
  border-radius: var(--r-sm, 4px);
  overflow: hidden;
}
.pd-gallery__stage img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.pd-gallery__thumbs {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px dashed var(--c-line);
}
.pd-gallery__thumb {
  width: 68px;
  height: 68px;
  padding: 4px;
  border: 2px solid var(--c-line);
  border-radius: var(--r-sm, 4px);
  background: #fff;
  cursor: pointer;
  overflow: hidden;
  transition: var(--ease);
}
.pd-gallery__thumb:hover,
.pd-gallery__thumb.is-on {
  border-color: var(--c-accent);
}
.pd-gallery__thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.pd-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}
.pd-table th,
.pd-table td {
  padding: 9px 12px;
  border-bottom: 1px dashed var(--c-line-2);
  text-align: left;
  vertical-align: top;
}
.pd-table th {
  width: 120px;
  color: var(--c-label);
  font-weight: 500;
}
.pd-table td {
  color: var(--c-ink-2);
}
.pd-desc {
  line-height: 1.8;
  white-space: pre-wrap;
}
.pd-price {
  color: var(--c-price) !important;
  font-weight: 700;
}
.pd-pics {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 14px;
}
.pd-pic {
  width: 108px;
  height: 108px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
}
.pd-pic img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.pd-note {
  margin: 0;
  padding: 14px 16px;
  border-radius: var(--r-sm);
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 13.5px;
  line-height: 1.8;
}
.pd-owner-tip {
  margin: 0 0 10px;
  color: var(--c-hot);
  font-size: 12.5px;
}
.pd-contacts {
  margin: 0;
  padding: 0;
  list-style: none;
}
.pd-contacts li {
  display: flex;
  gap: 12px;
  padding: 8px 0;
  border-bottom: 1px dashed var(--c-line-2);
  font-size: 14px;
}
.pd-contacts span {
  width: 60px;
  color: var(--c-label);
}
.pd-contacts b {
  color: var(--c-ink);
  font-family: var(--font-mono);
}
.pd-contact-pub {
  font-style: normal;
  font-size: 11.5px;
  color: var(--c-label);
  border: 1px solid var(--c-line);
  border-radius: var(--r-pill);
  padding: 1px 8px;
  margin-left: auto;
}
.pd-contact-pub.is-on {
  color: var(--c-green);
  border-color: var(--c-green);
}
.pd-disclaimer {
  margin: 0;
  padding: 14px 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-label);
  font-size: 12.5px;
  line-height: 1.8;
}
.pd-aside {
  position: sticky;
  top: 12px;
  flex: 0 0 300px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.pd-side-card {
  padding: 18px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: var(--sh-soft);
}
.pd-buyer {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}
.pd-buyer__avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--c-accent);
  color: #fff;
  font-size: 18.5px;
  font-weight: 700;
}
.pd-buyer__name {
  margin: 0 0 2px;
  color: var(--c-ink);
  font-size: 15px;
  font-weight: 700;
}
.pd-buyer__sub {
  margin: 0;
  color: var(--c-label);
  font-size: 12.5px;
}
.pd-btn {
  display: block;
  width: 100%;
  height: 40px;
  margin-top: 10px;
  padding: 0 18px;
  border: 0;
  border-radius: var(--r-sm);
  background: var(--c-accent);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 600;
  line-height: 40px;
  text-align: center;
  text-decoration: none;
  cursor: pointer;
}
.pd-btn:hover {
  background: var(--c-accent-dark);
}
.pd-btn.is-ghost {
  border: 1px solid var(--c-line);
  background: transparent;
  color: var(--c-muted);
}
.pd-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.pd-side-note {
  margin: 0;
  color: var(--c-label);
  font-size: 13px;
  text-align: center;
}
.pd-side-card--tip h3 {
  margin: 0 0 10px;
  color: var(--c-ink);
  font-size: 14.5px;
}
.pd-side-card--tip ol {
  margin: 0;
  padding-left: 18px;
  color: var(--c-muted);
  font-size: 13px;
  line-height: 1.9;
}
.pd-empty {
  max-width: 720px;
  margin: 60px auto;
  padding: 60px 20px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-md);
  background: var(--c-card);
  color: var(--c-muted);
  text-align: center;
}
.pd-empty a {
  display: inline-block;
  margin-top: 14px;
  padding: 8px 22px;
  border-radius: var(--r-pill);
  background: var(--c-accent);
  color: #fff;
  text-decoration: none;
}
.pd-mask {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 40px 16px;
  background: rgba(11, 31, 51, 0.5);
  overflow-y: auto;
}
.pd-modal {
  width: 920px;
  max-width: 100%;
  border-radius: var(--r-md);
  background: var(--c-card);
  box-shadow: 0 24px 64px rgba(11, 31, 51, 0.3);
}
.pd-modal__hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--c-line-2);
}
.pd-modal__hd h2 {
  margin: 0;
  color: var(--c-ink);
  font-size: 17.5px;
}
.pd-modal__hd button {
  border: 0;
  background: transparent;
  color: var(--c-label);
  font-size: 24.5px;
  line-height: 1;
  cursor: pointer;
}
.pd-modal__bd {
  padding: 16px 20px;
}
.pd-form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-bottom: 16px;
}
.pd-form-grid label {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--c-muted);
  font-size: 13px;
}
.pd-form-grid label input,
.pd-form-grid label select {
  flex: 1 1 auto;
  min-width: 0;
  height: 34px;
  padding: 0 8px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  font-family: inherit;
  font-size: 13.5px;
  outline: none;
}
.pd-quote-lines {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.pd-quote-lines th,
.pd-quote-lines td {
  padding: 5px;
  border: 1px solid var(--c-line-2);
  text-align: left;
}
.pd-quote-lines th {
  background: var(--c-bg);
  color: var(--c-label);
  font-weight: 500;
}
.pd-quote-lines input {
  width: 100%;
  border: 0;
  outline: none;
  font-family: inherit;
  font-size: 13px;
}
.pd-total {
  margin: 12px 0;
  color: var(--c-muted);
  font-size: 13.5px;
  text-align: right;
}
.pd-total b {
  color: var(--c-price);
  font-size: 17.5px;
}
.pd-remark {
  display: flex;
  gap: 10px;
  margin-top: 8px;
  color: var(--c-muted);
  font-size: 13px;
}
.pd-remark textarea {
  flex: 1 1 auto;
  padding: 8px;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
  font-family: inherit;
  font-size: 13.5px;
  resize: vertical;
}
.pd-quote-msg {
  margin: 10px 0 0;
  color: var(--c-hot);
  font-size: 13px;
}
.pd-modal__ft {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding: 0 20px 18px;
}
.pd-modal__ft .pd-btn {
  width: auto;
  min-width: 120px;
  margin-top: 0;
}
@media (max-width: 980px) {
  .pd-layout {
    flex-direction: column;
  }
  .pd-aside {
    position: static;
    width: 100%;
    flex-basis: auto;
  }
}
@media (max-width: 640px) {
  .pd-form-grid {
    grid-template-columns: 1fr;
  }
}
.pd-items {
  border: 1px solid var(--c-line);
  border-radius: var(--r-sm);
  overflow: hidden;
}
.pd-items__hd,
.pd-items__r {
  display: grid;
  grid-template-columns: 40px minmax(0, 2fr) 110px minmax(0, 1fr) 74px;
  gap: 10px;
  padding: 9px 12px;
  font-size: 13.5px;
}
.pd-items__hd {
  background: var(--c-bg);
  color: var(--c-muted);
  font-size: 12.5px;
}
.pd-items__r + .pd-items__r {
  border-top: 1px solid var(--c-line);
}
.pd-items__idx {
  color: var(--c-muted);
}
.pd-items__model {
  color: var(--c-accent);
  font-weight: 600;
  word-break: break-all;
}
.pd-items__qty {
  white-space: nowrap;
}
.pd-items__remark {
  color: var(--c-muted);
}
.pd-items__pic img {
  width: 56px;
  height: 56px;
  object-fit: cover;
  border: 1px solid var(--c-line);
  border-radius: var(--r-xs);
}
</style>
