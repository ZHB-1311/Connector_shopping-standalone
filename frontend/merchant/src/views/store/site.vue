<template>
  <div class="site-page" v-loading="loading">
    <!-- ===== 顶部操作条：保存（滚动时吸顶） ===== -->
    <div class="topbar">
      <div class="topbar__left">
        <h2>店铺装修</h2>
        <p>按顺序完善店铺内容即可。没有图片或文案也没关系，前台会自动用品牌占位样式，不会出现空格子。</p>
      </div>
      <div class="topbar__right">
        <span v-if="savedAt && !dirty" class="saved-tip">已保存 {{ savedAt }}</span>
        <span v-if="dirty" class="dirty-tip">有未保存改动</span>
        <el-button type="primary" :loading="saving" @click="save">保存并生效</el-button>
      </div>
    </div>

    <!-- ===== 编辑区（单列从上到下） ===== -->
    <div class="content">
        <!-- ① 店铺形象 -->
        <section id="sec-brand" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">1</span>店铺形象</h3>
            <span class="pane__status" :class="{ 'is-done': secDone.brand }">{{ secDone.brand ? '已填写' : '可补充' }}</span>
          </div>
          <p class="pane__desc">LOGO 会出现在店铺头部与首屏；轮播图会作为店铺首页顶部大图，其余图片用于首页展示。</p>

          <div class="assets">
            <div class="asset">
              <div class="asset__hd">
                <b>店铺 LOGO</b>
                <i :class="{ 'is-on': !!form.shop_logo }">{{ form.shop_logo ? '已上传' : '未上传' }}</i>
              </div>
              <ImageUploader v-model="logoList" :multiple="false" :limit="1" :size="96" />
              <p class="asset__tip">建议 200×200 透明底 PNG，用于店铺头部与首屏</p>
            </div>

            <div class="asset">
              <div class="asset__hd">
                <b>首页轮播图</b>
                <i :class="{ 'is-on': form.spics.length > 0 }">{{ form.spics.length }} 张</i>
              </div>
              <ImageUploader v-model="form.spics" :size="96" />
              <p class="asset__tip">建议 1920×480 横图，1–5 张；不上传时前台自动使用品牌渐变首屏</p>
            </div>

            <div class="asset">
              <div class="asset__hd">
                <b>公司实景</b>
                <i :class="{ 'is-on': form.shop_pic.length > 0 }">{{ form.shop_pic.length }} 张</i>
              </div>
              <ImageUploader v-model="form.shop_pic" :size="96" />
              <p class="asset__tip">工厂、产线、仓库、展厅照片，建议 4:3 横图，3 张以上更饱满</p>
            </div>

            <div class="asset">
              <div class="asset__hd">
                <b>荣誉资质</b>
                <i :class="{ 'is-on': form.honor.length > 0 }">{{ form.honor.length }} 张</i>
              </div>
              <ImageUploader v-model="form.honor" :size="96" />
              <p class="asset__tip">证书、授权书、专利扫描件，建议横版清晰图</p>
            </div>
          </div>
        </section>

        <!-- ② 公司名片 -->
        <section id="sec-text" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">2</span>公司名片</h3>
            <span class="pane__status" :class="{ 'is-done': secDone.text }">{{ secDone.text ? '已填写' : '待补充' }}</span>
          </div>
          <p class="pane__desc">一句话卖点会显示在首屏主标题和店铺头部，公司简介会出现在「公司介绍」区块。</p>

          <div class="field">
            <div class="field__hd">
              <label>公司优势（一句话卖点）</label>
              <el-button link type="primary" size="small" @click="fillSampleYs">填入示例</el-button>
            </div>
            <el-input v-model="form.ys" type="textarea" :rows="2" maxlength="200" show-word-limit placeholder="例如：深耕连接器 16 年，自有贴片产线，3 天出货" />
          </div>

          <div class="field">
            <div class="field__hd">
              <label>公司简介</label>
              <el-button link type="primary" size="small" @click="fillSampleDesc">填入示例</el-button>
            </div>
            <el-input v-model="form.desc" type="textarea" :rows="7" maxlength="2000" show-word-limit placeholder="建议写：成立时间 / 主营产品 / 产能与设备 / 认证 / 服务客户" />
            <p class="field__tip">前台会按段落展示；不填时前台会显示中性的占位介绍，不会留白。</p>
          </div>
        </section>

        <!-- ③ 联系方式 -->
        <section id="sec-contact" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">3</span>联系方式</h3>
            <span class="pane__status" :class="{ 'is-done': secDone.contact }">{{ secDone.contact ? '已填写' : '必填' }}</span>
          </div>
          <p class="pane__desc">买家在店铺「联系我们」区块看到这些信息，带 <em class="req">*</em> 的为必填项。</p>

          <el-form label-position="top">
            <div class="form-grid">
              <el-form-item label="联系人" required><el-input v-model="form.contacts" placeholder="请输入联系人姓名" /></el-form-item>
              <el-form-item label="手机号" required><el-input v-model="form.phone" placeholder="用于买家联系，需未绑定其它店铺" /></el-form-item>
              <el-form-item label="备用联系人"><el-input v-model="form.contacts1" placeholder="选填" /></el-form-item>
              <el-form-item label="备用电话"><el-input v-model="form.phone1" placeholder="选填" /></el-form-item>
              <el-form-item label="客服 QQ"><el-input v-model="form.qq" placeholder="选填" /></el-form-item>
              <el-form-item label="邮箱"><el-input v-model="form.email" placeholder="选填" /></el-form-item>
              <el-form-item label="成立日期"><el-input v-model="form.cdate" placeholder="如 2009-05-12" /></el-form-item>
              <el-form-item label="官网网址">
                <el-input v-model="form.web" placeholder="https://www.example.com" />
              </el-form-item>
            </div>
            <el-form-item label="联系地址"><el-input v-model="form.address" placeholder="省 / 市 / 区 + 详细地址" /></el-form-item>
          </el-form>
          <p class="field__tip">官网网址必须以 http:// 或 https:// 开头，否则保存时会被清空。</p>
        </section>

        <!-- ④ 我们的优势 -->
        <section id="sec-adv" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">4</span>我们的优势</h3>
            <span class="pane__status" :class="{ 'is-done': secDone.adv }">{{ secDone.adv ? `已配置 ${form.advantageCards.length} 张` : '可选' }}</span>
          </div>
          <p class="pane__desc">配置后，首页「我们的优势」以卡片轮播展示；不配置则自动展示默认的四个优势说明。</p>

          <div v-for="(c, i) in form.advantageCards" :key="i" class="adv-row">
            <div class="adv-row__hd">
              <b>第 {{ i + 1 }} 张</b>
              <span class="adv-row__ops">
                <el-button size="small" :disabled="i === 0" @click="moveCard(i, -1)">上移</el-button>
                <el-button size="small" :disabled="i === form.advantageCards.length - 1" @click="moveCard(i, 1)">下移</el-button>
                <el-button size="small" type="danger" plain @click="form.advantageCards.splice(i, 1)">删除</el-button>
              </span>
            </div>
            <div class="adv-row__grid">
              <div class="adv-row__pic">
                <ImageUploader :model-value="c.bg ? [c.bg] : []" :multiple="false" :limit="1" :size="72"
                  @update:model-value="(v) => (c.bg = v[0] || '')" />
                <span>背景图（可选）</span>
              </div>
              <div class="adv-row__fields">
                <el-input v-model="c.title" placeholder="标题，如：品质保证" maxlength="40" show-word-limit />
                <el-input v-model="c.desc" type="textarea" :rows="2" placeholder="一句话说明，如：所有产品均通过 ISO9001 认证" maxlength="120" show-word-limit />
                <el-input v-model="c.link" placeholder="跳转链接（可选，http(s) 或 / 开头）" />
              </div>
            </div>
          </div>

          <div class="adv-actions">
            <el-button :disabled="form.advantageCards.length >= 12" @click="addCard">+ 添加卡片</el-button>
            <el-button :disabled="form.advantageCards.length >= 12" @click="fillDemoCards">载入示例卡片</el-button>
            <span>已配置 {{ form.advantageCards.length }} / 12 张</span>
          </div>
        </section>

        <!-- ⑤ 合作品牌 -->
        <section id="sec-partner" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">5</span>合作品牌</h3>
            <span class="pane__status" :class="{ 'is-done': secDone.partner }">{{ secDone.partner ? `已配置 ${form.partners.length} 个` : '可选' }}</span>
          </div>
          <p class="pane__desc">上传代理或长期合作品牌的 LOGO；不配置时前台会自动使用在售商品的品牌名称，仍为空则展示占位品牌格。</p>

          <div v-for="(p, i) in form.partners" :key="i" class="partner-row">
            <ImageUploader :model-value="p.logo ? [p.logo] : []" :multiple="false" :limit="1" :size="72"
              @update:model-value="(v) => (p.logo = v[0] || '')" />
            <el-input v-model="p.name" placeholder="品牌名称（可选）" maxlength="30" />
            <el-button type="danger" plain @click="form.partners.splice(i, 1)">删除</el-button>
          </div>
          <el-button :disabled="form.partners.length >= 30" @click="form.partners.push({ name: '', logo: '' })">+ 添加品牌</el-button>
          <p class="field__tip">最多 30 个；建议 300×150 以内透明底 LOGO，名称不填时前台只显示图片。</p>
        </section>

        <!-- ⑥ 页面模块 -->
        <section id="sec-layout" class="pane">
          <div class="pane__hd">
            <h3><span class="pane__no">6</span>页面模块</h3>
            <span class="pane__status is-done">可调整</span>
          </div>
          <p class="pane__desc">拖动左侧手柄调整页面上到下的展示顺序；关掉开关可在前台隐藏该模块。前台按此顺序紧凑排列。</p>

          <div ref="layoutList" class="layout-list">
            <div v-for="key in form.layout.order" :key="key" :data-key="key" class="layout-row" :class="{ 'is-hidden': !form.layout.visible[key] }">
              <span class="layout-row__drag" title="拖动排序">⠿</span>
              <span class="layout-row__name">{{ moduleNames[key] }}</span>
              <el-switch v-model="form.layout.visible[key]" size="small" active-text="显示" inactive-text="隐藏" />
            </div>
          </div>
          <el-button size="small" @click="resetLayout">恢复默认顺序</el-button>
          <p class="field__tip">隐藏模块不会出现在店铺页；默认顺序参考企业站：Banner → 热销产品 → 公司介绍 → 我们的优势 → 分类/档案/实景/荣誉/品牌/资讯/联系。改完点顶部「保存并生效」。</p>
        </section>
    </div>
  </div>
</template>

<script setup>
// 店铺装修页：维护品牌素材、公司文案、联系方式、优势卡片、合作品牌与模块布局，
// 保存到 sp_seller / site_diy（接口 /merchant/store/save）；单列表单从上到下，手动保存并带改动提示。
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import Sortable from 'sortablejs'
import request from '@/utils/request'
import ImageUploader from '@/components/ImageUploader.vue'

// MODULES：店铺首页可排序模块清单，key 与前台 store-modules 组件一一对应
const MODULES = [
  // 顶部通栏 Banner（有轮播图用轮播，没有则品牌渐变占位）
  { key: 'banner', name: '首页首屏 Banner' },
  // 热销产品（对齐参考站：产品中心排在首屏下方）
  { key: 'goods', name: '热销产品' },
  // 公司介绍
  { key: 'about', name: '公司介绍' },
  // 我们的优势
  { key: 'advantage', name: '我们的优势' },
  // 产品分类
  { key: 'cate', name: '产品分类' },
  // 诚信档案
  { key: 'profile', name: '诚信档案' },
  // 公司实景
  { key: 'gallery', name: '公司实景' },
  // 荣誉资质
  { key: 'honor', name: '荣誉资质' },
  // 合作品牌
  { key: 'partner', name: '合作品牌' },
  // 店铺资讯
  { key: 'news', name: '店铺资讯' },
  // 联系我们
  { key: 'contact', name: '联系我们' }
]

// moduleNames：把模块 key 映射成中文名，供布局列表显示
const moduleNames = Object.fromEntries(MODULES.map((m) => [m.key, m.name]))

// defaultLayout：生成一份全新的默认布局（顺序、栏位、全显示）
function defaultLayout() {
  return {
    // order：默认先后顺序，数组顺序即配置列表顺序
    order: MODULES.map((m) => m.key),
    // slots：默认栏位分配，保留兼容后端字段（前台已统一为单列紧凑布局）
    slots: Object.fromEntries(MODULES.map((m) => [m.key, m.key === 'banner' ? 'top' : 'right'])),
    // visible：默认全部显示
    visible: Object.fromEntries(MODULES.map((m) => [m.key, true]))
  }
}

// loading：页面拉取装修数据中，控制整体遮罩
const loading = ref(false)
// saving：保存中，控制按钮转圈
const saving = ref(false)
// savedAt：最近一次保存时间
const savedAt = ref('')
// info：后端返回的店铺行，含 id 与 site_diy
const info = ref({})
// openSite：官网化开关（0/1）；界面已去掉开关，但提交时必须原样带回，避免误关
const openSite = ref(0)
// snapshot：最近一次加载/保存时的表单快照，用来判断是否有未保存改动
const snapshot = ref('')
// layoutList：布局排序列表 DOM 引用，Sortable 挂在它上面
const layoutList = ref(null)
// sortable：模块拖拽实例，卸载时销毁
let sortable = null

// form：可编辑字段，键名与后端 StoreSiteService::FIELDS 白名单一一对应
const form = reactive({
  // site_tpl：保留当前模板键，保存时原样带回避免被后端重置
  site_tpl: 'a',
  // shop_logo：店铺 LOGO 单图地址
  shop_logo: '',
  // spics：首页轮播图数组
  spics: [],
  // shop_pic：公司实景图数组
  shop_pic: [],
  // honor：荣誉资质图数组
  honor: [],
  // ys：公司优势（一句话卖点，200 字内）
  ys: '',
  // desc：公司简介（2000 字内）
  desc: '',
  // contacts：主联系人（必填）
  contacts: '',
  // phone：主手机号（必填且全局唯一）
  phone: '',
  // contacts1：备用联系人
  contacts1: '',
  // phone1：备用电话
  phone1: '',
  // qq：客服 QQ
  qq: '',
  // email：邮箱
  email: '',
  // cdate：成立日期
  cdate: '',
  // web：企业官网地址（必须 http(s)）
  web: '',
  // address：联系地址
  address: '',
  // partners：合作品牌列表 [{name, logo}]，保存到 site_diy.partners
  partners: [],
  // advantageCards：「我们的优势」卡片列表 [{title, desc, bg, link}]，保存到 site_diy.advantageCards
  advantageCards: [],
  // layout：模块布局 { order, slots, visible }，保存到 site_diy.layout
  layout: defaultLayout()
})

// logoList：ImageUploader 只认数组，而库里 shop_logo 是单串，这里做双向转换
const logoList = computed({
  // 读：有值就包成单元素数组，空则空数组
  get: () => (form.shop_logo ? [form.shop_logo] : []),
  // 写：取第一张回写单串，删除后数组为空自然置空
  set: (arr) => { form.shop_logo = arr?.[0] || '' }
})

// secDone：各区块是否已填写，用于区块右上角的状态标签
const secDone = computed(() => ({
  // 店铺形象：任意一项素材已上传即算完成
  brand: !!(form.shop_logo || form.spics.length || form.shop_pic.length || form.honor.length),
  // 公司名片：卖点或简介任一有内容
  text: !!(form.ys.trim() || form.desc.trim()),
  // 联系方式：联系人与手机号都填了
  contact: !!(form.contacts.trim() && form.phone.trim()),
  // 我们的优势：至少配置了一张卡片
  adv: form.advantageCards.length > 0,
  // 合作品牌：至少配置了一个品牌
  partner: form.partners.length > 0
}))

// buildPayload：组装提交体，保存与快照比对共用它，保证字段完全一致
function buildPayload() {
  return {
    // 展开表单里的普通字段
    ...form,
    // 轮播图数组转 JSON（URLSearchParams 表达不了嵌套数组）
    spics: JSON.stringify(form.spics || []),
    // 公司实景图数组转 JSON
    shop_pic: JSON.stringify(form.shop_pic || []),
    // 荣誉资质数组转 JSON
    honor: JSON.stringify(form.honor || []),
    // 合作品牌、优势卡片与模块布局都放进 site_diy，后端按键合并
    site_diy: JSON.stringify({ partners: form.partners || [], advantageCards: form.advantageCards || [], layout: form.layout }),
    // 开关归一成 0/1 再发，避免误关官网化
    site_open: openSite.value
  }
}

// payloadText：把提交体序列化成字符串，用于与快照比对判断是否 dirty
const payloadText = computed(() => JSON.stringify(buildPayload()))

// dirty：当前表单与最近一次加载/保存的快照不同，说明有未保存改动
const dirty = computed(() => !!snapshot.value && payloadText.value !== snapshot.value)

// scrollTo：保存校验失败时滚动到对应区块，方便商户定位必填项
function scrollTo(key) {
  // 找到对应区块元素
  const el = document.getElementById(`sec-${key}`)
  // 存在就平滑滚动到视口顶部，留出吸顶条空间
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

// fillSampleYs：把示例卖点填入输入框；已有内容时先确认再覆盖
function fillSampleYs() {
  // 已有内容时让用户确认是否覆盖
  if (form.ys.trim() && !window.confirm('将覆盖当前已填写的公司优势，确认继续？')) return
  // 写入示例卖点
  form.ys = '深耕电子元器件行业，原厂渠道直供，常用型号现货充足，支持快速发货'
}

// fillSampleDesc：把示例公司简介填入输入框；已有内容时先确认再覆盖
function fillSampleDesc() {
  // 已有内容时让用户确认是否覆盖
  if (form.desc.trim() && !window.confirm('将覆盖当前已填写的公司简介，确认继续？')) return
  // 写入多段示例简介，商户按实际情况修改
  form.desc = [
    '公司专注电子元器件分销与配套服务，主营连接器、被动元件、半导体等品类，服务工业控制、通信、汽车电子等行业客户。',
    '拥有稳定的原厂与授权代理渠道，常用型号常备现货库存，配备专业团队协助选型，支持小批量试样与批量采购。',
    '坚持品质优先、快速响应的服务理念，提供规格确认、报价与售后等一站式支持。'
  ].join('\n\n')
}

// addCard：在优势卡片末尾追加一张空卡；到 12 张就不加，与后端清洗上限保持一致
function addCard() {
  // 已达上限直接返回，按钮虽已置灰，这里再做一道保险
  if (form.advantageCards.length >= 12) return
  // 四个字段都给空串，避免控件绑到 undefined
  form.advantageCards.push({ title: '', desc: '', bg: '', link: '' })
}

// moveCard：调整卡片顺序，dir=-1 上移、dir=1 下移；边界处不动
function moveCard(i, dir) {
  // 算出交换目标下标
  const j = i + dir
  // 越界（第一张再上移、最后一张再下移）就什么都不做
  if (j < 0 || j >= form.advantageCards.length) return
  // 先取出两张卡到临时变量，便于互换
  const a = form.advantageCards[i]
  // 另一张也取出来
  const b = form.advantageCards[j]
  // 互换写回，Vue 能跟踪数组变化
  form.advantageCards[i] = b
  // 另一边同步写回，完成顺序调整
  form.advantageCards[j] = a
}

// fillDemoCards：一键填入 4 张示例卡，方便先看效果再改成自己的内容
function fillDemoCards() {
  // 先清空已有卡片，避免「载入示例」变成追加导致重复
  form.advantageCards = []
  // 沿用四条通用优势文案，背景留空让前台画渐变占位卡
  form.advantageCards = [
    // 第 1 张：品质保证
    { title: '品质保证', desc: '所有产品均通过 ISO9001 质量体系认证，严格把控生产流程', bg: '', link: '' },
    // 第 2 张：专业制造
    { title: '专业制造', desc: '20 年行业经验，拥有先进生产设备和专业技术团队', bg: '', link: '' },
    // 第 3 张：快速交付
    { title: '快速交付', desc: '常规产品 72 小时发货，紧急订单 24 小时加急处理', bg: '', link: '' },
    // 第 4 张：专业服务
    { title: '专业服务', desc: '7×24 小时客服在线，一对一技术支持和售后服务', bg: '', link: '' }
  ]
}

// resetLayout：把模块顺序/栏位/显隐恢复成默认值
function resetLayout() {
  // 用全新默认布局整体替换
  form.layout = defaultLayout()
}

// load：拉取当前店铺装修数据并回填表单
async function load() {
  // 开遮罩，防止用户在半加载状态下编辑
  loading.value = true
  try {
    // 接口返回 { info, templates }
    const res = await request.get('/merchant/store/info')
    // info 里的 site_diy 用于回填合作品牌、优势卡片与布局
    info.value = res?.info || {}
    // 逐字段回填；数组字段给空数组、其余给空串，保持控件类型稳定
    const d = info.value
    // 这三个键不在 d 顶层（存在 d.site_diy 里），必须跳过，否则会被覆盖成 '' / [] 导致保存时写回空值
    const skipKeys = ['partners', 'advantageCards', 'layout']
    for (const k of Object.keys(form)) {
      // 跳过单独回填的键，避免被通用逻辑冲掉
      if (skipKeys.includes(k)) continue
      // 取后端字段值
      const v = d[k]
      // 数组字段保证是数组，其它字段保证是字符串或数字
      form[k] = Array.isArray(form[k]) ? (Array.isArray(v) ? v : []) : (v ?? '')
    }
    // 官网化开关是 0/1，后端可能给 '1'/true，统一归一
    openSite.value = Number(d.site_open || 0) === 1 ? 1 : 0
    // 合作品牌不在 form 逐字段回填的覆盖范围内（后端放在 site_diy.partners 里），单独回填
    const plist = d.site_diy?.partners
    // 脏数据一律回空数组，条目缺失的字段补默认值，避免控件绑定 undefined
    form.partners = Array.isArray(plist)
      ? plist.map((p) => ({ name: String(p?.name || ''), logo: String(p?.logo || '') }))
      : []
    // 优势卡片也在 site_diy 里，单独回填
    const clist = d.site_diy?.advantageCards
    // 脏数据回空数组；每张卡补齐四个字符串字段
    form.advantageCards = Array.isArray(clist)
      // 有配置就逐条规范成固定四字段，数组顺序即前台播放顺序
      ? clist.map((c) => ({
          // 标题转字符串
          title: String(c?.title || ''),
          // 描述转字符串
          desc: String(c?.desc || ''),
          // 背景图转字符串，空串表示用占位背景
          bg: String(c?.bg || ''),
          // 跳转链接转字符串，空串表示不可点
          link: String(c?.link || '')
        }))
      // 没配置就是空数组，前台会走默认优势卡
      : []
    // 模块布局也在 site_diy 里；单独回填并按默认布局补齐缺失字段，兼容老店铺
    const lay = d.site_diy?.layout
    // 用一份全新默认布局打底，逐项覆盖已保存的配置
    const def = defaultLayout()
    // order：只接受已知 key，去重后补齐缺失模块
    const rawOrder = Array.isArray(lay?.order) ? lay.order : []
    // 逐个过滤非法/重复的 key
    const cleanOrder = []
    for (const k of rawOrder) {
      // 只收白名单内、且还没出现过的 key
      if (def.order.includes(k) && !cleanOrder.includes(k)) cleanOrder.push(k)
    }
    // 默认顺序里没出现的补到末尾，保证所有模块都在列表里
    for (const k of def.order) {
      // 没出现过的才补
      if (!cleanOrder.includes(k)) cleanOrder.push(k)
    }
    // 栏位与显隐逐项覆盖，非法值回落到默认
    for (const k of def.order) {
      // 栏位只接受 top/left/right
      const s = lay?.slots?.[k]
      def.slots[k] = ['top', 'left', 'right'].includes(s) ? s : def.slots[k]
      // 显隐缺省 true，显式 false/0/'0'/'false' 才隐藏
      const v = lay?.visible?.[k]
      def.visible[k] = v === undefined ? true : v !== false && v !== 0 && v !== '0' && v !== 'false'
    }
    // 整体替换成新对象，确保 form.layout 永远是 {order,slots,visible} 结构
    def.order = cleanOrder
    form.layout = def
    // 等表单回填后的响应式更新完成，再记录快照，避免被初始赋值误判成 dirty
    await nextTick()
    snapshot.value = payloadText.value
  } catch (e) {
    /* 请求拦截器已弹提示 */
  } finally {
    // 无论成功失败都要收遮罩，否则页面永远转圈
    loading.value = false
  }
}

// save：手动保存装修配置，提交后前台店铺页立即生效
async function save() {
  // 联系人是后端硬校验，先在前端拦一下并定位到联系方式区块
  if (!form.contacts.trim()) {
    scrollTo('contact')
    ElMessage.warning('请填写联系人')
    return
  }
  // 手机号同样必填，格式交给后端校验
  if (!form.phone.trim()) {
    scrollTo('contact')
    ElMessage.warning('请填写手机号')
    return
  }
  // 进入保存中状态，按钮转圈并禁止重复点
  saving.value = true
  try {
    // 提交体与后端白名单一致；site_diy 里含合作品牌、优势卡片与模块排序
    await request.post('/merchant/store/save', buildPayload())
    // 保存成功后刷新快照，去掉未保存改动提示
    snapshot.value = payloadText.value
    // 记录保存时间，顶部提示商户
    savedAt.value = new Date().toLocaleTimeString('zh-CN', { hour12: false })
    // 明确提示已保存，前台即时生效
    ElMessage.success('已保存，前台店铺页已更新')
  } catch (e) {
    /* 请求拦截器已弹提示 */
  } finally {
    // 收掉转圈状态
    saving.value = false
  }
}

// onLeave：刷新或关闭页面前，如有未保存改动就弹出浏览器确认
function onLeave(e) {
  // 没有未保存改动时不做任何事
  if (!dirty.value) return
  // 现代浏览器忽略自定义文案，只弹默认确认框
  e.preventDefault()
  // 兼容旧浏览器的返回值写法
  e.returnValue = ''
}

onMounted(async () => {
  // 注册离页提醒
  window.addEventListener('beforeunload', onLeave)
  // 拉取店铺装修数据并回填表单
  await load()
  // 等布局列表渲染出来再挂拖拽，否则 ref 还是 null
  await nextTick()
  // 数据回填完成后再初始化 Sortable，避免拖拽把加载中的占位行也排进去
  if (layoutList.value) {
    // 只让手柄可拖，避免误触开关
    sortable = Sortable.create(layoutList.value, {
      // 拖拽手柄选择器
      handle: '.layout-row__drag',
      // 拖动时的过渡动画毫秒数
      animation: 150,
      // 拖完把 DOM 的新顺序同步回 form.layout.order
      onEnd: () => {
        // 从 DOM 里按渲染顺序读出每个行的 data-key
        const rows = layoutList.value.querySelectorAll('[data-key]')
        // 收集成 key 数组写回，Vue 会据此重渲染列表
        form.layout.order = Array.from(rows).map((el) => el.getAttribute('data-key'))
      }
    })
  }
})

onBeforeUnmount(() => {
  // 移除离页提醒，避免影响其它页面
  window.removeEventListener('beforeunload', onLeave)
  // 销毁布局模块拖拽实例，避免残留事件监听
  if (sortable) sortable.destroy()
})
</script>

<style scoped>
/* ---------- 页面骨架 ---------- */
.site-page { padding: 12px; }

/* ---------- 顶部操作条 ---------- */
.topbar {
  position: sticky; top: 0; z-index: 6;
  display: flex; align-items: center; justify-content: space-between; gap: 16px;
  margin-bottom: 12px; padding: 12px 18px;
  background: #fff; border: 1px solid var(--m-border); border-radius: 6px;
  box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
}
.topbar__left h2 { margin: 0 0 4px; font-size: 18px; }
.topbar__left p { max-width: 720px; margin: 0; color: var(--m-muted); font-size: 12px; line-height: 1.7; }
.topbar__right { display: flex; flex: 0 0 auto; align-items: center; gap: 10px; }
.dirty-tip { color: #e6a23c; font-size: 12px; white-space: nowrap; }
.saved-tip { color: #909399; font-size: 12px; white-space: nowrap; }

/* ---------- 编辑区块 ---------- */
.pane { margin-bottom: 12px; padding: 18px 20px; background: #fff; border: 1px solid var(--m-border); border-radius: 6px; scroll-margin-top: 74px; }
.pane__hd { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 6px; }
.pane__hd h3 { display: inline-flex; align-items: center; gap: 8px; margin: 0; color: #1f2d3d; font-size: 15px; }
.pane__no { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #ecf5ff; color: var(--m-primary); font-size: 12px; font-weight: 700; }
.pane__status { padding: 2px 9px; border-radius: 10px; background: #f4f6f9; color: #8a95a3; font-size: 11px; }
.pane__status.is-done { background: #f0f9eb; color: #67c23a; }
.pane__desc { margin: 0 0 14px; color: var(--m-muted); font-size: 12px; line-height: 1.7; }
.req { color: #f56c6c; font-style: normal; }

/* ---------- 素材位 ---------- */
.assets { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.asset { padding: 14px; border: 1px solid #f0f2f5; border-radius: 6px; background: #fcfdfe; }
.asset__hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.asset__hd b { font-size: 13px; }
.asset__hd i { padding: 1px 8px; border-radius: 9px; background: #f4f6f9; color: #9aa3af; font-size: 11px; font-style: normal; }
.asset__hd i.is-on { background: #f0f9eb; color: #67c23a; }
.asset__tip { margin: 9px 0 0; color: #9aa3af; font-size: 11px; line-height: 1.6; }

/* ---------- 文字字段 ---------- */
.field { margin-bottom: 14px; }
.field__hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
.field__hd > label { color: var(--m-text); font-size: 13px; }
.field__tip { margin: 6px 0 0; color: #9aa3af; font-size: 11px; line-height: 1.6; }

/* ---------- 联系表单 ---------- */
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px; }
:deep(.el-form-item) { margin-bottom: 14px; }
:deep(.el-form-item__label) { padding-bottom: 2px !important; color: #4b5563; font-size: 12px; line-height: 1.6; }

/* ---------- 合作品牌编辑行 ---------- */
.partner-row { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 10px; align-items: center; margin-bottom: 10px; padding: 10px; border: 1px solid #f0f2f5; border-radius: 6px; background: #fcfdfe; }

/* ---------- 优势卡片 DIY ---------- */
.adv-row { margin-bottom: 10px; padding: 10px 12px; border: 1px solid #f0f2f5; border-radius: 6px; background: #fcfdfe; }
.adv-row__hd { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.adv-row__hd b { font-size: 12px; }
.adv-row__ops { display: flex; gap: 4px; }
.adv-row__grid { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 12px; align-items: start; }
.adv-row__pic { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.adv-row__pic span { color: #9aa3af; font-size: 11px; white-space: nowrap; }
.adv-row__fields { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
.adv-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.adv-actions span { color: #9aa3af; font-size: 12px; }

/* ---------- 页面模块 ---------- */
.layout-list { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
.layout-row { display: flex; align-items: center; gap: 12px; padding: 9px 12px; border: 1px solid #eef0f4; border-radius: 6px; background: #fcfdfe; }
.layout-row.is-hidden { opacity: .55; }
.layout-row__drag { flex: 0 0 auto; width: 22px; color: #9aa3af; font-size: 17px; cursor: grab; user-select: none; text-align: center; }
.layout-row__drag:active { cursor: grabbing; }
.layout-row__name { flex: 1 1 auto; min-width: 90px; font-size: 13px; font-weight: 600; }
/* ---------- 窄屏 ---------- */
@media (max-width: 1280px) {
  .assets { grid-template-columns: 1fr; }
}
@media (max-width: 1000px) {
  .topbar { flex-direction: column; align-items: stretch; }
  .topbar__right { flex-wrap: wrap; }
  .form-grid { grid-template-columns: 1fr; }
  .adv-row__grid { grid-template-columns: 1fr; }
  .layout-row { flex-wrap: wrap; gap: 8px; }
  .layout-row__name { flex-basis: 100%; }
}
</style>
