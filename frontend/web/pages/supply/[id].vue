<template>
  <div v-if="!info" class="detail-empty">
    <div class="detail-empty__box">
      <p>该供货信息不存在或已删除</p>
      <NuxtLink to="/supply/list">返回供应列表</NuxtLink>
    </div>
  </div>
  <div v-else class="product-page">
    <nav class="product-breadcrumb">
      <NuxtLink to="/">首页</NuxtLink>
      <template v-if="info?.catename">
        <i class="layui-icon">&#xe602;</i>
        <NuxtLink :to="`/supply?cid=${info?.cate_id || ''}`">{{ info.catename }}</NuxtLink>
      </template>
      <template v-if="info?.title">
        <i class="layui-icon">&#xe602;</i>
        <span>{{ info.title }}</span>
      </template>
    </nav>

    <section class="product-display">
      <div class="product-images">
        <figure class="featured-image">
          <img :src="activePic || noPic" :alt="info?.title">
        </figure>
        <div class="image-thumbnails">
          <div
            v-for="(pic, i) in pics"
            :key="i"
            class="thumbnail"
            :class="{ active: (activePic || pics[0]) === pic }"
            @click="activePic = pic"
          >
            <img :src="pic || noPic" :alt="info?.title">
          </div>
        </div>
      </div>

      <div class="product-summary">
        <header class="product-header">
          <h1>{{ info?.title }}</h1>
          <p class="product-subtitle">{{ info?.title }}</p>
        </header>

        <div class="product-pricing">
          <div class="price-info">
            <span class="price-label">价格</span>
            <span class="price-amount">{{ Number(info?.price) > 0 ? `￥${info?.price}` : '面议' }}</span>
          </div>
          <div class="inventory-info">
            <span class="inventory-label">供货量</span>
            <span class="inventory-amount">{{ info?.num }}{{ info?.unit }}</span>
          </div>
        </div>

        <ul class="product-attributes">
          <li>
            <span class="attribute-name">发货地:</span>
            <span class="attribute-value">{{ info?.province || '--' }} {{ info?.city || '--' }}</span>
          </li>
          <li>
            <span class="attribute-name">发货期限:</span>
            <span class="attribute-value">1天内发货</span>
          </li>
          <li>
            <span class="attribute-name">供货总量:</span>
            <span class="attribute-value">{{ info?.num }}{{ info?.unit }}</span>
          </li>
        </ul>

        <div class="product-overview" v-html="miaoshuHtml"></div>
        <div class="product-bnt2">
          <div class="addnum">
            <span class="nump">数量:</span>
            <button type="button" class="detailAdd_minus" @click="changeNum(-1)">-</button>
            <input v-model.number="num" class="detailAdd_num" name="currentNum" :data-max="info?.num" type="text">
            <button type="button" class="detailAdd_add" @click="changeNum(1)">+</button>
          </div>
          <a v-if="Number(info?.price) > 0" href="javascript:;" id="buy" :data-id="info?.id" @click="buyNow">直接购买</a>
          <a id="openConsultBtn2" href="javascript:;" class="top-online-contact" @click="openConsult">在线留言</a>
          <a class="top-n-p" href="javascript:;" style="cursor: pointer" @click="openPrice">获取最低报价</a>
        </div>
      </div>
    </section>

    <div class="leftm">
      <div class="fl-clr mt_20">
        <div class="column_left">
          <!-- 店铺联系人信息 -->
          <div class="business-card">
            <div class="title-level xmt">
              <span>{{ Number(sinfo?.type_id) === 2 ? '企业用户' : '个人用户' }}</span>
            </div>
            <div class="company-info">
              <span class="company-name">{{ sinfo?.name }}</span>
              <span class="company-cert">注册时间 第<i>1</i>年</span>
              <ul>
                <li class="zizhi">{{ Number(sinfo?.type_id) === 2 ? '已核验企业营业执照' : '已实名认证' }}</li>
              </ul>
            </div>
            <div class="company-contact">
              <ul>
                <li class="fl-clr">
                  <label>联系人：</label>
                  <span><em>{{ uinfo?.contacts || sinfo?.contacts }}</em></span>
                </li>
                <li class="fl-clr"><label>所在地区：</label><span>{{ sinfo?.address }}</span></li>
                <li class="fl-clr"><label>简介：</label><span>{{ sinfo?.desc }}</span></li>
              </ul>
            </div>
            <div class="btn-box">
              <a href="javascript:;" style="cursor: pointer; color: #fff" @click="openPrice">获取最低报价</a>
              <a id="openConsultBtn" href="javascript:;" class="online-contact" @click="openConsult">在线留言</a>
            </div>
          </div>

          <div class="column_box mt_10">
            <div class="column_title">产品分类</div>
            <ul class="supply_ul">
              <li v-for="s in slist" :key="s.id">
                <div class="t hover">
                  <span></span>
                  <NuxtLink rel="Nofollow" :to="`/supply?cid=${s.id}`" :title="s.name" data-scode="60638">{{ s.name }}</NuxtLink>
                </div>
              </li>
            </ul>
          </div>

          <div class="column_box mt_10">
            <div class="column_title">产品推荐</div>
            <ul class="recommend_ul">
              <li v-for="p in lists" :key="p.id">
                <NuxtLink :to="`/supply/${p.id}`" target="_blank" :title="p.title" data-scode="60639">
                  <img class="img lazy-load" :src="firstImage(p.pics) || p.pic || noPic" :alt="p.title" style="display: inline;">
                  <i class="video-icon"></i>
                </NuxtLink>
                <p class="jg">{{ Number(p.price) > 0 ? `￥${p.price}` : '面议' }}</p>
                <p class="wz">
                  <NuxtLink :to="`/supply/${p.id}`" target="_blank" :title="p.title">{{ p.title }}</NuxtLink>
                </p>
              </li>
            </ul>
          </div>

          <div class="column_box mt_10">
            <div class="column_txt">
              本页信息为{{ sinfo?.name }}为您提供的"<a href="javascript:;" :title="info?.title">{{ info?.title }}可提供报关单</a>"产品信息，如您想了解更多关于"<span class="f-bold"><a href="javascript:;" :title="info?.title">{{ info?.title }}可提供报关单</a></span>"价格、型号、厂家请联系厂家，或给厂家留言。
            </div>
          </div>
        </div>

        <div class="column_right pt_60">
          <div class="product_nav fl-clr float_nav">
            <div class="sign_left xmt_big"><i></i></div>
            <div id="menu" class="nav_box">
              <a class="menu_a hover" href="#a1" name="a1" title="产品信息">产品信息<span></span></a>
              <a class="menu_a" href="#a2" name="a2" title="供应商信息">供应商信息<span></span></a>
              <a class="menu_a" href="#a3" name="a3" title="联系方式">联系方式<span></span></a>
            </div>
            <span class="Update_time">更新时间 : {{ fmtDateTime(info?.up_time) }}</span>
          </div>

          <div id="content_a" class="column_r_box">
            <div class="category_an">
              <a id="a1" class="name_a"></a>
              <div class="specifications">
                <table class="spec-table">
                  <tr>
                    <td class="spec-item"><span class="spec-title">是否进口：</span><span class="spec-desc">否</span></td>
                    <td class="spec-item"><span class="spec-title">产地：</span><span class="spec-desc">{{ info?.chandi || '---' }}</span></td>
                  </tr>
                  <tr>
                    <td class="spec-item"><span class="spec-title">型号：</span><span class="spec-desc">{{ info?.sku || '---' }}</span></td>
                    <td class="spec-item"><span class="spec-title">品牌：</span><span class="spec-desc">{{ info?.brand || '---' }}</span></td>
                  </tr>
                  <tr>
                    <td class="spec-item"><span class="spec-title">订货号：</span><span class="spec-desc">{{ info?.dhh || '---' }}</span></td>
                    <td class="spec-item"><span class="spec-title">货号：</span><span class="spec-desc">{{ info?.hh || '---' }}</span></td>
                  </tr>
                </table>
              </div>
              <div class="intro fl-clr" v-html="info?.content"></div>
            </div>

            <div class="category_title"><span>供应商信息<em></em></span><i></i></div>
            <div class="category_an">
              <a id="a2" class="name_a"></a>
              <div class="vendor_show">
                <img class="ing lazy-load-other" :src="sinfo?.shop_logo || img('cs4.jpg')">
                <div class="vendor_title">
                  <span><a href="javascript:;" target="_blank" :title="sinfo?.name" data-scode="60630">{{ sinfo?.name }}</a></span>
                </div>
                <div class="vendor_txt">
                  <h3>{{ sinfo?.desc }}</h3>
                </div>
                <a href="javascript:;" class="more_a" style="display: none" title="查看更多">查看更多 &gt;</a>
              </div>
            </div>

            <div class="category_title"><span>联系方式<em></em></span><i></i></div>
            <div class="category_an fl-clr">
              <a id="a3" class="name_a"></a>
              <div class="contact_left">
                <div class="personal_xx">
                  <div class="txx_img"><img class="lazy-load-other" :src="sinfo?.shop_logo"></div>
                  <div class="personal_top">
                    <div class="tinfo">
                      <span><p>联系人：</p>{{ uinfo?.contacts || sinfo?.contacts }}</span><br>
                      <span><p>电话：</p>{{ uinfo?.phone || sinfo?.phone }}</span><br>
                      <span><p>地址：</p>{{ sinfo?.address }}</span>
                    </div>
                  </div>
                  <i></i>
                </div>
              </div>
            </div>
          </div>

          <div class="product_tj product_tjright mt_20">
            <div class="t">产品推荐</div>
            <ul class="ul fl-clr">
              <li v-for="p in lists" :key="p.id">
                <NuxtLink :to="`/supply/${p.id}`" target="_blank" :title="p.title" data-scode="60635">
                  <img class="img lazy-load" :src="firstImage(p.pics) || p.pic || noPic" :alt="p.title">
                  <i class="video-icon"></i>
                </NuxtLink>
                <p class="jg">￥<span>{{ p.price }}</span></p>
                <p class="wz"><NuxtLink :to="`/supply/${p.id}`" target="_blank" :title="p.title">{{ p.title }}</NuxtLink></p>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="warn_wrap mt_10">
      <div class="warn fl-clr">
        <div class="warn-pic fl-left"></div>
        <div class="warn-detail-rig fl-right fl-clr">
          <dl class="fl-clr">
            <dt>免责声明：</dt>
            <dd>本页面所展现的 <a href="javascript:;" :title="info?.title">{{ info?.title }}可提供报关单</a> 信息及其他相关推荐信息，均来源于其对应的商铺，信息的真实性、准确性和合法性由该信息的来源商铺所属企业完全负责。供应商网对此不承担任何保证责任。</dd>
          </dl>
          <dl class="fl-clr">
            <dt>友情提醒：</dt>
            <dd>建议您在购买相关产品前务必确认供应商资质及产品质量，过低的价格有可能是虚假信息，请谨慎对待，谨防欺诈行为。</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>

  <!-- 获取最低报价 -->
  <div id="priceModalOverlay" class="price-modal-overlay" :style="{ display: priceOpen ? 'block' : 'none' }" @click="priceOpen = false"></div>
  <div id="priceModalContainer" class="price-modal-container" :style="{ display: priceOpen ? 'block' : 'none' }">
    <div class="price-modal-content">
      <div class="price-modal-header">
        <p class="price-modal-title">获取最低报价</p>
        <span id="priceModalCloser" class="price-modal-closer" @click="priceOpen = false">&times;</span>
      </div>
      <div class="price-modal-body">
        <form id="getPrice_form" name="getPrice_form" @submit.prevent="submitPrice">
          <ul style="list-style: none; padding: 0;">
            <li style="margin-bottom: 15px;">
              <label>采购产品</label>
              <input id="proname" v-model="priceForm.title" class="txt" name="title" type="text" placeholder="请输入产品标题">
            </li>
            <li style="margin-bottom: 15px;">
              <label>采购数量</label>
              <input id="proamount" v-model.number="priceForm.buyamount" class="txt" name="buyamount" type="text" placeholder="请选择采购产品数">
            </li>
            <li style="margin-bottom: 15px;">
              <label>联系电话</label>
              <input id="phonenum" v-model.trim="priceForm.phone" class="txt" name="phone" type="text" placeholder="请填写联系电话方便商家联系您">
            </li>
          </ul>
        </form>
      </div>
      <div class="price-modal-footer">
        <div>
          <button type="button" class="price-modal-btn price-modal-btn-default" @click="priceOpen = false">暂不需要</button>
          <button type="button" class="price-modal-btn price-modal-btn-primary" @click="submitPrice">获取报价</button>
        </div>
        <div class="terms-wrap">
          <div>
            <label class="check-box checked">
              <input id="termsCheckbox" type="checkbox" checked>&nbsp;&nbsp;同意
            </label>
            <NuxtLink class="terms-link" to="/article/help" target="_blank">《服务条款》</NuxtLink>并允许推荐更多供应商为您服务
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- 在线留言 -->
  <div id="consultOverlay" class="consult-overlay" :style="{ display: consultOpen ? 'block' : 'none' }" @click="consultOpen = false"></div>
  <div id="consultContainer" class="consult-container" :style="{ display: consultOpen ? 'block' : 'none' }">
    <div class="consult-content">
      <div class="consult-header">
        <div class="consult-title">在线留言咨询</div>
        <div id="consultClose" class="consult-close" @click="consultOpen = false">&times;</div>
        <input id="entityId2" type="hidden" name="entityId" :value="info?.id">
      </div>
      <form id="consultForm" @submit.prevent="submitConsult">
        <div class="form-group">
          <label class="form-label">您的姓名</label>
          <input id="userName" v-model.trim="consultForm.name" class="form-input" type="text">
        </div>
        <div class="form-group">
          <label class="form-label">联系电话</label>
          <input id="userPhone" v-model.trim="consultForm.phone" class="form-input" type="text">
        </div>
        <div class="form-group">
          <label class="form-label">留言内容</label>
          <textarea id="message" v-model.trim="consultForm.message" class="form-input"></textarea>
        </div>
        <div class="button-group">
          <button type="button" class="btn btn-default" @click="consultOpen = false">取消</button>
          <button type="submit" class="btn btn-primary">提交留言</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
usePageCss('supply')
const route = useRoute()
const id = computed(() => Number(route.params.id))
const noPic = '/statics/home/default/image/no-pic.jpg'
const img = (n: string) => `/statics/home/default/image/${n}`

const { data } = await useAsyncData(`supply-${id.value}`, async () => {
  try {
    return await apiGet<any>('/api/webSupply/info', { id: id.value })
  } catch {
    return {}
  }
})

const info = computed(() => data.value?.info)
const sinfo = computed(() => data.value?.sinfo || {})
const uinfo = computed(() => data.value?.uinfo || null)
const slist = computed<any[]>(() => data.value?.slist || [])
const lists = computed<any[]>(() => data.value?.lists || [])
const pics = computed<string[]>(() => {
  // 兼容空值 / 数组 / JSON 字符串（如 '["https://..."]'）/ 单张路径
  let p = info.value?.pics
  if (typeof p === 'string' && p.trim().startsWith('[')) {
    try {
      p = JSON.parse(p)
    } catch {
      return [p.trim()]
    }
  }
  if (Array.isArray(p)) return p.filter(Boolean)
  if (typeof p === 'string' && p.trim()) return [p.trim()]
  return []
})

const activePic = ref('')
watch(pics, (v) => {
  if (v.length) activePic.value = v[0]
}, { immediate: true })

const num = ref(1)
function changeNum(delta: number) {
  const max = Number(info.value?.num || 0)
  let v = Number(num.value || 1) + delta
  if (v < 1) v = 1
  if (max > 0 && v > max) v = max
  num.value = v
}

const miaoshuHtml = computed(() => String(info.value?.miaoshu || '').replace(/\n/g, '<br>'))

function fmtDateTime(ts: any) {
  const n = Number(ts)
  if (!n) return ''
  const d = new Date(n * 1000)
  const p = (x: number) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`
}

const { loggedIn } = useAuth()

const priceOpen = ref(false)
const priceForm = reactive({ title: '', buyamount: 1, phone: '' })
function openPrice() {
  priceForm.title = info.value?.title || ''
  priceForm.buyamount = Number(num.value || 1)
  priceOpen.value = true
}
async function submitPrice() {
  if (!priceForm.phone) {
    if (import.meta.client) alert('请填写联系电话')
    return
  }
  try {
    const r: any = await apiPost('/api/webSupply/quickQuote', {
      product_id: id.value,
      quantity: priceForm.buyamount,
      contact_phone: priceForm.phone,
      requirements: ''
    })
    if (import.meta.client) alert(r?.msg || '询价请求已发送')
    priceOpen.value = false
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '提交失败')
  }
}

const consultOpen = ref(false)
const consultForm = reactive({ name: '', phone: '', message: '' })
function openConsult() {
  consultOpen.value = true
}
async function submitConsult() {
  if (!consultForm.phone) {
    if (import.meta.client) alert('请输入有效的手机号码')
    return
  }
  try {
    const r: any = await apiPost('/api/webSupply/messageApi', {
      entityId: id.value,
      title: info.value?.title,
      buyamount: num.value,
      phone: consultForm.phone
    })
    if (import.meta.client) alert(r?.message || r?.msg || '留言提交成功')
    consultOpen.value = false
  } catch (e: any) {
    if (import.meta.client) alert(e?.message || '提交失败')
  }
}

async function buyNow() {
  if (!loggedIn.value) {
    await navigateTo(`/login?redirect=${encodeURIComponent(`/supply/${id.value}`)}`)
    return
  }
  openPrice()
}

useHead(() => ({ title: `${info.value?.title || '供货详情'} - 电子元器件之家` }))
</script>

<style scoped>
.detail-empty {
  max-width: 1200px;
  margin: 40px auto;
  padding: 0 12px;
}
.detail-empty__box {
  background: #fff;
  border-radius: var(--r-sm);
  padding: 80px 20px;
  text-align: center;
  color: #666;
}
.detail-empty__box p { margin: 0 0 16px; font-size: 16.5px; }
.detail-empty__box a {
  display: inline-block;
  padding: 8px 22px;
  background: var(--c-accent);
  color: #fff;
  border-radius: var(--r-xs);
}

/* ---------- 响应式（窄屏适配，桌面端不变） ---------- */
@media (max-width: 980px) {
  /* 外层容器宽度改为自适应 */
  .leftm { width: 100%; }
  /* 左栏（商家/分类）与右栏（详情）上下堆叠 */
  .column_left,
  .column_right {
    float: none;
    width: 100%;
  }
  .column_right { border-top: 1px solid #ccc; }
  /* 侧栏推荐位每行两个 */
  .recommend_ul li { width: calc(50% - 5px); margin-right: 10px; }
  .recommend_ul li:nth-child(2n) { margin-right: 0; }
  .recommend_ul img { width: 100%; height: auto; }
  /* 产品推荐每行两个 */
  .product_tj li { width: calc(50% - 10px); margin-right: 10px; }
  .product_tj li:nth-child(2n) { margin-right: 0; }
  .product_tj img { width: 100%; height: auto; }
}
@media (max-width: 760px) {
  /* 图片区与摘要堆叠时缩小间距与内边距 */
  .product-display { gap: 16px; }
  .featured-image { min-height: 0; max-height: none; padding: 10px; }
  .image-thumbnails { flex-wrap: wrap; }
  /* 规格表允许横向滚动，避免挤压 */
  .specifications { overflow-x: auto; }
  .spec-table { min-width: 480px; }
  /* 联系方式卡片宽度自适应 */
  .contact_left,
  .personal_xx { width: 100%; float: none; }
  .personal_top { width: auto; margin-left: 0; }
  /* 免责声明图标区改为上下排列 */
  .warn { padding: 70px 16px 16px; }
  .warn-pic { left: 16px; top: 10px; margin-top: 0; }
  /* 商品锚点导航改为静态、允许换行 */
  .nav_box { position: static; }
  .menu_a { padding: 0 16px; }
  .Update_time { position: static; display: block; padding: 0 16px 8px; }
  /* 弹窗宽度自适应 */
  .price-modal-content,
  .consult-content { width: 92vw; max-width: 92vw; box-sizing: border-box; }
  .form-input { width: 100%; box-sizing: border-box; }
}
@media (max-width: 480px) {
  .product-pricing { flex-direction: column; gap: 8px; }
  .product-attributes li { flex-wrap: wrap; }
  .attribute-name { width: 84px; }
  /* 推荐位改为单列 */
  .product_tj li,
  .recommend_ul li { width: 100%; margin-right: 0; }
  .product-bnt2 { flex-wrap: wrap; }
}
</style>
