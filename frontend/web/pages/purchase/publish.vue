<template>
  <div class="po-page">
    <div class="container po-wrap">
      <header class="po-head">
        <div>
          <h1 class="po-head__ttl">{{ isEdit ? `编辑${pageText.noun}单` : `${pageText.noun}单` }}</h1>
          <p class="po-head__sub">诚信发布，为了更方便地管理{{ pageText.noun }}信息，请如实填写产品与联系方式。</p>
        </div>
        <NuxtLink class="po-head__back" :to="isSupply ? '/market' : '/purchase'">{{ isSupply ? '返回供应求购' : '返回求购列表' }}</NuxtLink>
      </header>

      <form class="po-form" @submit.prevent="submit">
        <section class="po-card">
          <h2 class="po-card__ttl">{{ pageText.noun }}标题</h2>
          <input v-model.trim="form.title" class="po-input" maxlength="80" :placeholder="isSupply ? '输入供应产品的主要内容' : '输入采购的主要内容'" />
        </section>

        <section class="po-card">
          <h2 class="po-card__ttl">{{ pageText.product }}</h2>
          <div class="po-table">
            <div class="po-tr po-tr--head">
              <span>{{ pageText.product }}</span>
              <span>{{ pageText.qty }}</span>
              <span>{{ pageText.price }}</span>
              <span>其他备注</span>
              <span>图片</span>
              <span></span>
            </div>
            <div v-for="(it, i) in form.items" :key="i" class="po-tr">
              <input v-model.trim="it.productname" class="po-input" maxlength="100" :placeholder="isSupply ? '产品名称或型号' : '产品名称'" />
              <input v-model.trim="it.qty" class="po-input" type="number" min="0" max="999999999" :placeholder="isSupply ? '必填' : '面议'" />
              <input v-model.trim="it.unitprice" class="po-input" type="number" min="0" step="0.01" :placeholder="isSupply ? '留空为面议' : '面议'" />
              <textarea v-model.trim="it.remark" class="po-input po-remark" maxlength="200" placeholder="选填"></textarea>
              <label class="po-pic">
                <input type="file" accept="image/jpeg,image/png,image/webp" hidden @change="onPickItemPic(i, $event)" />
                <img v-if="it.pic" :src="it.pic" alt="产品图" />
                <span v-else>{{ uploading === i ? '上传中' : '＋ 上传' }}</span>
              </label>
              <button type="button" class="po-del" title="删除该行" :disabled="form.items.length <= 1" @click="removeItem(i)">×</button>
            </div>
          </div>
          <button type="button" class="po-add" :disabled="form.items.length >= maxItems" @click="addItem">＋ 添加产品</button>
        </section>

        <section class="po-card">
          <h2 class="po-card__ttl">{{ pageText.section }}</h2>
          <div class="po-row">
            <span class="po-label">{{ isSupply ? '有效期至' : '报价截止日期' }}</span>
            <input v-model="form.ctime" class="po-input po-input--date" type="datetime-local" />
          </div>
          <div class="po-row">
            <span class="po-label">{{ pageText.type }}</span>
            <div class="po-opts">
              <button v-for="t in purchaseTypes" :key="t.value" type="button" class="po-opt" :class="{ 'is-on': form.type === t.value }" @click="form.type = t.value">{{ t.label }}</button>
            </div>
          </div>
          <div class="po-row">
            <span class="po-label">是否需要发票</span>
            <div class="po-opts">
              <button v-for="f in invoiceTypes" :key="f.value" type="button" class="po-opt" :class="{ 'is-on': form.fapiao === f.value }" @click="form.fapiao = f.value">{{ f.label }}</button>
            </div>
          </div>
          <div class="po-row">
            <span class="po-label">{{ isSupply ? '发货地' : '收货地' }}</span>
            <div class="po-region">
              <RegionCascader v-model="region" placeholder="请选择省份 / 城市 / 区县" />
              <p class="po-hint">不填也可以，默认按手机 IP 属地显示。</p>
            </div>
          </div>
          <div class="po-row">
            <span class="po-label">补充说明</span>
            <div class="po-editor">
              <RichTextEditor v-model="form.content" />
              <p class="po-hint">{{ isSupply ? '写明详细要求，采购方能更快了解您的供应信息。' : '写明详细要求，供应商能更快了解您的采购需求。' }}</p>
            </div>
          </div>
        </section>

        <section class="po-card">
          <h2 class="po-card__ttl">联系人</h2>
          <div class="po-row">
            <span class="po-label"><b>*</b>您的姓名</span>
            <div class="po-name">
              <input v-model.trim="form.name" class="po-input po-input--name" maxlength="20" placeholder="联系人姓名" />
              <button v-for="g in genders" :key="g.value" type="button" class="po-opt" :class="{ 'is-on': form.sex === g.value }" @click="form.sex = g.value">{{ g.label }}</button>
            </div>
          </div>
          <div class="po-row">
            <span class="po-label"><b>*</b>联系电话</span>
            <input v-model.trim="form.tel" class="po-input" maxlength="30" placeholder="手机号码" />
          </div>
          <div class="po-row">
            <span class="po-label">QQ 或微信</span>
            <div class="po-contact-line">
              <input v-model.trim="form.qq" class="po-input" maxlength="40" placeholder="QQ 号" />
              <span class="po-or">或</span>
              <input v-model.trim="form.wechat" class="po-input" maxlength="40" placeholder="微信号" />
              <span class="po-hint">二者填一项即可</span>
            </div>
          </div>
        </section>

        <p v-if="errMsg" class="po-err">{{ errMsg }}</p>
        <div class="po-actions">
          <button class="po-submit" type="submit" :disabled="saving">{{ saving ? '提交中…' : (isEdit ? '保存修改' : '立即发布') }}</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
// 采购单新建/编辑页：不套站点头尾，表单按截图分区；数据仍走 /api/webPurchase/save
import { apiGet, apiPost, csrfHeaders } from '~/composables/useApi'

// blank 布局去掉导航和页脚；auth 中间件保证未登录不能进入发布页
definePageMeta({ layout: 'blank', middleware: 'auth' })

// 路由对象：编辑态通过 ?id= 判断
const route = useRoute()
// 是否为编辑态：id 大于 0 就是编辑已有采购单
const isEdit = computed(() => Number(route.query.id || 0) > 0)
// 编辑记录 id：新建时为 0
const editId = computed(() => Number(route.query.id || 0))
// isSupply：地址带 ?type=supply 时切换到供应发布口径，表单结构不变只换字段与保存接口
const isSupply = computed(() => route.query.type === 'supply')
// pageText：求购/供应两种口径的界面文案，避免模板里散落大量三元判断
const pageText = computed(() => (isSupply.value
  // 供应口径文案
  ? { noun: '供应', product: '供应产品', qty: '可供数量', price: '单价(元)', section: '供应需求', type: '供应类型' }
  // 求购口径文案，保持原页面不变
  : { noun: '采购', product: '采购产品', qty: '采购数量', price: '目标单价(元)', section: '采购需求', type: '采购类型' }))

// 单位默认兜底，拿到接口配置后会被替换
const units = ref<string[]>(['颗', '个', '片', '盘', '卷', '盒', '包', '管', '托', '批'])
// 发票类型默认兜底，展示文案与后端 formConfig 保持一致
const invoiceTypes = ref<any[]>([{ value: 0, label: '不需要发票' }, { value: 1, label: '增值税专用发票' }, { value: 2, label: '增值税普通发票' }])
// 采购类型默认兜底，全新与二手回收两档
const purchaseTypes = ref<any[]>([{ value: 0, label: '全新' }, { value: 1, label: '二手或回收' }])
// 性别默认兜底，只保留先生/女士；0 未选择已从界面去掉，默认按先生提交
const genders = ref<any[]>([{ value: 1, label: '先生' }, { value: 2, label: '女士' }])
// 分类下拉的扁平选项，只取末级分类
const cateOptions = ref<any[]>([])
// 最多产品行数，和后端 normalizeItems 的 20 条上限一致
const maxItems = ref(20)
// 提交中标记，防止重复点击
const saving = ref(false)
// 正在上传的产品行下标，-1 表示没有上传任务
const uploading = ref(-1)
// 表单错误提示，统一显示在按钮上方
const errMsg = ref('')

// newItem：生成一行空白产品，新增产品时直接 push 这个结构
function newItem() {
  // 产品名留空等待填写；数量默认空，界面显示面议
  return { productname: '', cid: '', qty: '', unit: '个', unitprice: '', remark: '', pic: '' }
}

// 表单主体：字段与 sp_purchase 列一一对应，产品行写在 items 里随 JSON 提交
const form = reactive<any>({
  // 标题：求购采购标题 / 供应标题共用
  title: '',
  // 供应发布必填的末级分类，求购模式不使用
  cate_id: '',
  // 报价截止时间，datetime-local 需要 YYYY-MM-DDTHH:mm 格式
  ctime: '',
  // 采购类型：0 全新，1 二手或回收
  type: 0,
  // 发票类型：0 不需要，1 专票，2 普票
  fapiao: 0,
  // 联系人性别：0 未选择，1 先生，2 女士
  sex: 1,
  // 联系人姓名
  name: '',
  // 联系电话
  tel: '',
  // QQ 号
  qq: '',
  // 微信号
  wechat: '',
  // 省
  province: '',
  // 市
  city: '',
  // 区
  county: '',
  // 收货地拼接文本，留空表示按 IP 属地
  address: '',
  // 补充说明，富文本 HTML
  content: '',
  // 整体参考图，兼容老字段
  pics: [] as string[],
  // 技术资料 PDF，兼容老字段
  tech_files: [] as any[],
  // 采购产品行，至少保留一行
  items: [newItem()]
})

// region：把 RegionCascader 的数组值拆回表单里的省/市/区三个字符串
const region = computed<string[]>({
  // 读：把三个字段拼成组件要的数组
  get: () => [form.province || '', form.city || '', form.county || ''],
  // 写：组件选完后分别写回三个字段
  set: (v) => {
    // 省
    form.province = v?.[0] || ''
    // 市
    form.city = v?.[1] || ''
    // 区
    form.county = v?.[2] || ''
  }
})

// toLocalInput：把后端的 Y-m-d H:i:s 转成 input[type=datetime-local] 能回显的格式
function toLocalInput(v: any) {
  // 先转字符串并去空格，空值直接返回空串
  const s = String(v || '').trim()
  // 没有值就不用转换
  if (!s) return ''
  // 匹配日期和时分，兼容空格与 T 两种分隔
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/)
  // 格式不匹配就不显示，避免把原始字符串塞进时间控件
  return m ? `${m[1]}-${m[2]}-${m[3]}T${m[4]}:${m[5]}` : ''
}

// loadForm：读取发布配置，用后端枚举替换前端兜底值并给新建页填默认截止时间
async function loadForm() {
  try {
    // formConfig 是公开接口，不需要登录也能取
    const d: any = await apiGet('/api/webPurchase/formConfig')
    // 单位列表，后端给的是数组
    if (Array.isArray(d.units) && d.units.length) units.value = d.units
    // 后端把数字键的关联数组转成对象，这里转成 {value,label} 数组给 v-for 用
    invoiceTypes.value = Object.entries(d.invoice_types || {}).map(([k, v]) => ({ value: Number(k), label: v }))
    // 采购类型同理
    purchaseTypes.value = Object.entries(d.purchase_types || {}).map(([k, v]) => ({ value: Number(k), label: v }))
    // 性别同理，过滤掉 0 未选择，界面只留先生/女士
    genders.value = Object.entries(d.gender || {}).map(([k, v]) => ({ value: Number(k), label: v })).filter((g) => g.value > 0)
    // 产品行上限以后端为准，避免前后端不一致
    maxItems.value = Number(d.max_items || 20)
    // 新建页默认给 30 天后的截止时间，编辑页不覆盖已填的值
    if (!isEdit.value && d.deadline_default) form.ctime = d.deadline_default
  } catch {
    // 配置接口失败就用上面的兜底值，不阻断表单填写
  }
}

// loadCates：取全站分类并只保留末级节点，作为每行的「所属行业」下拉
async function loadCates() {
  try {
    // 供应模式：只取已启用二手市场的末级分类，否则供应保存接口会拒绝
    if (isSupply.value) {
      // 供应发布元数据接口返回分类树
      const d: any = await apiGet('/api/webMarket/saleForm')
      // 收集末级分类的数组
      const leaves: any[] = []
      // walkCates：深度优先遍历分类树，把没有子节点的末级分类放进下拉
      const walkCates = (nodes: any[]) => {
        // 逐个节点处理
        for (const n of (Array.isArray(nodes) ? nodes : [])) {
          // 有子节点就继续往下找
          if (Array.isArray(n.children) && n.children.length) walkCates(n.children)
          // 没有子节点就是可选末级分类
          else leaves.push({ id: Number(n.id), name: String(n.name || '') })
        }
      }
      // 从根节点开始收集
      walkCates(d?.cate_tree || [])
      // 写回下拉选项，界面不再展示分类选择
      cateOptions.value = leaves
      // 供应保存仍要带末级分类，这里自动取第一个可用分类
      form.cate_id = leaves.length ? String(leaves[0].id) : ''
      // 供应模式不需要全站分类，直接结束
      return
    }
    // 分类接口返回扁平 pid 列表
    const rows: any = await apiGet('/api/goodsCate/index')
    // 不是数组就当没有分类
    if (!Array.isArray(rows)) return
    // 先把每个节点放进以 id 为键的映射，方便找子级
    const map = new Map<string, any>()
    // 逐个建立映射
    for (const r of rows) map.set(String(r.id), { id: Number(r.id), name: String(r.name || ''), pid: Number(r.pid || 0), children: [] as any[] })
    // 再把子节点挂到父节点上
    for (const r of rows) {
      // 当前节点
      const node = map.get(String(r.id))
      // 父节点
      const parent = map.get(String(r.pid || 0))
      // 有父节点就挂上去，没有就是根节点
      if (parent && node) parent.children.push(node)
    }
    // 递归收集没有子节点的分类，作为可选行业
    const out: any[] = []
    // walk：深度优先遍历分类树
    const walk = (list: any[]) => {
      // 遍历当前层
      for (const n of list) {
        // 没有子节点就是末级，加入下拉
        if (!n.children.length) out.push({ id: n.id, name: n.name })
        // 有子节点就继续往下走
        else walk(n.children)
      }
    }
    // 从根节点开始收集
    walk([...map.values()].filter((n: any) => !map.has(String(n.pid))))
    // 写回下拉选项
    cateOptions.value = out
  } catch {
    // 分类加载失败时下拉只剩「请选择」，用户仍可手填其他字段
    cateOptions.value = []
  }
}

// loadEdit：编辑态从 myEdit 回填所有字段，包括产品行、联系人、发票与截止时间
async function loadEdit() {
  // 新建态不用请求
  if (!editId.value) return
  try {
    // 供应编辑走市场接口，字段结构与求购不同
    if (isSupply.value) {
      // 只返回本人记录，后端会校验 uid
      const d: any = await apiGet('/api/webMarket/saleMyEdit', { id: editId.value })
      // 标题
      form.title = d.title || ''
      // 末级分类
      form.cate_id = String(d.cate_id || '')
      // 有效期仅作展示，供应接口不保存该字段
      form.ctime = toLocalInput(d.ctime)
      // 供应类型
      form.type = Number(d.type || 0)
      // 发票类型沿用默认值
      form.fapiao = Number(d.fapiao || 0)
      // 联系人姓名兜底取供应记录里的 name
      form.name = d.name || ''
      // 补充说明优先富文本，老数据退回纯文本
      form.content = d.content || d.description || ''
      // 整体图片
      form.pics = Array.isArray(d.pics) ? d.pics : []
      // 省
      form.province = d.province || ''
      // 市
      form.city = d.city || ''
      // 区
      form.county = d.county || ''
      // 详细地址
      form.address = d.address || ''
      // 供应只有一条产品主体，回填成表格第一行
      form.items = [{
        // 产品名称用型号兜底
        productname: String(d.sku || d.title || ''),
        // 分类
        cid: String(d.cate_id || ''),
        // 可供数量，0 时留空
        qty: Number(d.num) > 0 ? String(d.num) : '',
        // 单位
        unit: String(d.unit || '个'),
        // 面议时单价留空
        unitprice: Number(d.quote_type) === 3 || !Number(d.price) ? '' : String(d.price),
        // 备注用商品描述
        remark: String(d.miaoshu || d.description || ''),
        // 第一张图作为行图
        pic: String((Array.isArray(d.pics) ? d.pics[0] : '') || '')
      }]
      // 联系方式按类型分别回填
      for (const c of (Array.isArray(d.contacts) ? d.contacts : [])) {
        // 电话
        if (Number(c.type) === 1) form.tel = c.value || ''
        // 微信
        if (Number(c.type) === 2) form.wechat = c.value || ''
        // QQ
        if (Number(c.type) === 3) form.qq = c.value || ''
      }
      // 供应回填完毕，不再走求购逻辑
      return
    }
    // 只返回本人记录，后端会校验 uid
    const d: any = await apiGet('/api/webPurchase/myEdit', { id: editId.value })
    // 标题
    form.title = d.title || ''
    // 截止时间转成时间控件格式
    form.ctime = toLocalInput(d.ctime)
    // 采购类型
    form.type = Number(d.type || 0)
    // 发票类型
    form.fapiao = Number(d.fapiao || 0)
    // 性别：只保留先生 1 / 女士 2，0 未选择按先生显示
    form.sex = Number(d.sex) === 2 ? 2 : 1
    // 联系人姓名
    form.name = d.contact_name || ''
    // 补充说明：优先富文本内容，老数据退回纯文本
    form.content = d.content || d.description || ''
    // 整体图片，保持老字段不丢
    form.pics = Array.isArray(d.pics) ? d.pics : []
    // 技术资料，保持老字段不丢
    form.tech_files = Array.isArray(d.tech_files) ? d.tech_files : []
    // 省市区
    form.province = d.province || ''
    // 市
    form.city = d.city || ''
    // 区
    form.county = d.county || ''
    // 收货地文本
    form.address = d.address || ''
    // 产品行：后端始终返回数组，老数据会自动兜底一行
    const rows = Array.isArray(d.items) ? d.items : []
    // 至少保留一行空白行，避免编辑页表格空掉
    form.items = rows.length ? rows.map((it: any) => ({
      // 产品名，老数据用全局商品名兜底
      productname: String(it.productname || d.product_name || ''),
      // 所属行业，老数据用全局分类兜底
      cid: String(it.cid || d.cate_id || ''),
      // 数量：0 表示面议，回显时留空
      qty: Number(it.qty) > 0 ? String(it.qty) : '',
      // 单位
      unit: String(it.unit || d.unit || '个'),
      // 目标单价，空值表示面议
      unitprice: it.unitprice != null && it.unitprice !== '' ? String(it.unitprice) : '',
      // 备注
      remark: String(it.remark || ''),
      // 每行图片
      pic: String(it.pic || '')
    })) : [newItem()]
    // 联系方式按类型分别回填，公开与否沿用原值
    for (const c of (Array.isArray(d.contacts) ? d.contacts : [])) {
      // 电话
      if (Number(c.type) === 1) form.tel = c.value || ''
      // 微信
      if (Number(c.type) === 2) form.wechat = c.value || ''
      // QQ
      if (Number(c.type) === 3) form.qq = c.value || ''
    }
  } catch (e: any) {
    // 加载失败把原因显示出来，不让用户对着空表单猜
    errMsg.value = e?.message || '加载失败'
  }
}

// addItem：点「添加产品」时追加一行；到上限后按钮本身会禁用
function addItem() {
  // 超过上限直接退出
  if (form.items.length >= maxItems.value) return
  // 追加一行空白产品
  form.items.push(newItem())
}

// removeItem：点行尾 × 删除该产品；只剩一行时不允许删除
function removeItem(i: number) {
  // 至少保留一行
  if (form.items.length <= 1) return
  // 按下标删除
  form.items.splice(i, 1)
}

// uploadOne：把选中的图片上传到公共接口，返回可访问 URL
async function uploadOne(file: File): Promise<string> {
  // FormData 是文件上传的标准格式
  const fd = new FormData()
  // 后端约定字段名是 file
  fd.append('file', file)
  // 带上反爬 token 与登录头，避免上传被 403 拦掉
  const res: any = await $fetch('/api/common/uploadFile', { method: 'POST', body: fd, headers: csrfHeaders() })
  // 成功时取 URL
  if (res?.code === 0 && res?.data?.url) return res.data.url
  // 失败时把后端提示抛出去
  throw new Error(res?.msg || '上传失败')
}

// onPickItemPic：给某一行上传图片，成功后写回该行的 pic 字段
async function onPickItemPic(i: number, ev: Event) {
  // 从 input 事件里取出文件列表
  const input = ev.target as HTMLInputElement
  // 只取第一个文件，每行只允许一张图
  const file = input.files?.[0]
  // 没选文件就退出
  if (!file) return
  // 限制图片类型，和后端白名单一致
  if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
    // 类型不对直接提示
    errMsg.value = '仅支持 jpg / png / webp 图片'
    // 清空 input 方便重选
    input.value = ''
    // 结束
    return
  }
  // 单张不超过 5MB
  if (file.size > 5 * 1024 * 1024) {
    // 超限提示
    errMsg.value = '单张图片不能超过 5MB'
    // 清空 input
    input.value = ''
    // 结束
    return
  }
  // 记录当前上传行，界面显示「上传中」
  uploading.value = i
  // 清空上一次的错误
  errMsg.value = ''
  try {
    // 调用上传并写回该行
    const url = await uploadOne(file)
    // 行级 pic 供新后端使用
    form.items[i].pic = url
    // 同步写进旧的 pics 数组，线上未部署新后端时详情也能读到图片
    if (!form.pics.includes(url)) form.pics.push(url)
  } catch (e: any) {
    // 上传失败显示原因
    errMsg.value = e?.message || '上传失败'
  } finally {
    // 重置上传状态
    uploading.value = -1
    // 清空 input，允许重复选同一个文件
    input.value = ''
  }
}

// buildContacts：把电话/QQ/微信整理成后端要的联系方式数组，默认全部公开
function buildContacts() {
  // 输出数组
  const out: any[] = []
  // 电话类型 1
  if (form.tel.trim()) out.push({ type: 1, value: form.tel.trim(), is_public: 1 })
  // 微信类型 2
  if (form.wechat.trim()) out.push({ type: 2, value: form.wechat.trim(), is_public: 1 })
  // QQ 类型 3
  if (form.qq.trim()) out.push({ type: 3, value: form.qq.trim(), is_public: 1 })
  // 返回整理结果
  return out
}

// validate：提交前逐项校验，返回第一处错误文案，空串表示通过
function validate() {
  // 供应口径单独校验，后端 saleSave 的必填项与求购不同
  if (isSupply.value) {
    // 供应标题按后端限制 2–60 字
    if (form.title.trim().length < 2 || form.title.trim().length > 60) return '供应标题需 2–60 字'
    // 分类由系统自动带出，拿不到说明配置接口异常，提示刷新重试
    if (!form.cate_id) return '分类数据加载失败，请刷新页面重试'
    // 取第一行作为供应主体
    const main = form.items[0]
    // 产品名同时作为型号提交，必须 2–100 字
    if (String(main?.productname || '').trim().length < 2) return '请填写供应产品名称（至少 2 字）'
    // 可供数量必须大于 0
    if (!(Number(main?.qty) > 0)) return '请填写可供数量（大于 0）'
    // 单价留空代表面议，填了必须大于 0
    if (main?.unitprice !== '' && !(Number(main?.unitprice) > 0)) return '单价需大于 0，留空表示面议'
    // 至少留一种联系方式
    if (!buildContacts().length) return '请至少填写电话、QQ 或微信中的一项'
    // 补充说明按纯文本算字数
    if (String(form.content || '').replace(/<[^>]*>/g, '').length > 2000) return '补充说明不能超过 2000 字'
    // 供应校验通过
    return ''
  }
  // 标题长度 2–80
  if (form.title.trim().length < 2 || form.title.trim().length > 80) return '采购标题需 2–80 字'
  // 去掉产品名为空的行
  const rows = form.items.filter((it: any) => String(it.productname || '').trim())
  // 至少要有一行产品
  if (!rows.length) return '请至少填写一行采购产品'
  // 检查联系人姓名
  if (form.name.trim().length < 1 || form.name.trim().length > 20) return '请填写 1–20 字的联系人姓名'
  // 至少留一种联系方式
  if (!buildContacts().length) return '请至少填写电话、QQ 或微信中的一项'
  // 去掉标签后按纯文本算字数，防止富文本标签占额度
  const plain = String(form.content || '').replace(/<[^>]*>/g, '')
  // 补充说明不能超过 2000 字
  if (plain.length > 2000) return '补充说明不能超过 2000 字'
  // 逐行校验产品
  for (let i = 0; i < rows.length; i++) {
    // 当前行
    const it = rows[i]
    // 数量留空表示面议，填了就必须是非负整数
    if (it.qty !== '' && (!Number.isFinite(Number(it.qty)) || Number(it.qty) < 0)) return `第 ${i + 1} 行采购数量不正确`
    // 目标单价填了就必须是非负数
    if (it.unitprice !== '' && (Number(it.unitprice) < 0 || !Number.isFinite(Number(it.unitprice)))) return `第 ${i + 1} 行目标单价不正确`
  }
  // 没有错误
  return ''
}

// submit：把表单整理成后端 save 接口认的字段，新建与编辑共用
async function submit() {
  // 先校验，失败就不发请求
  errMsg.value = validate()
  // 有错误直接停住
  if (errMsg.value) return
  // 标记提交中
  saving.value = true
  try {
    // 供应口径：字段与求购不同，单独组装并走市场保存接口
    if (isSupply.value) {
      // 第一行就是供应主体
      const main = form.items[0]
      // 单价留空表示面议，后端用 quote_type=3 表达
      const price = main.unitprice === '' ? 0 : Number(main.unitprice)
      // 组装供应保存请求体
      const body: any = {
        // 供应标题
        title: form.title.trim(),
        // 已选末级分类
        cate_id: String(form.cate_id),
        // 产品名同时作为型号提交，后端要求 2–100 字
        sku: String(main.productname).trim(),
        // 品牌界面未收集，留空
        brand: '',
        // 简单描述用备注列
        miaoshu: String(main.remark || '').trim(),
        // 供应类型：0 全新，1 二手或回收
        type: Number(form.type),
        // 可供数量
        num: Number(main.qty),
        // 库存单位固定个
        unit: '个',
        // 有价按单价报价，无价按面议
        quote_type: price > 0 ? 1 : 3,
        // 面议时价格写 0
        price: price > 0 ? price : 0,
        // 计价单位与库存单位一致
        price_unit: price > 0 ? '个' : '',
        // 补充说明
        content: form.content,
        // 行图同步到整体图片
        pics: [...new Set([...form.pics, ...form.items.map((it: any) => String(it.pic || '')).filter(Boolean)])],
        // 技术资料保持空数组
        tech_files: [],
        // 省
        province: form.province,
        // 市
        city: form.city,
        // 区
        county: form.county,
        // 详细地址
        address: form.address,
        // 联系方式数组
        contacts: buildContacts()
      }
      // 编辑态带上记录 id
      if (isEdit.value) body.id = editId.value
      // 调用市场保存接口
      const d: any = await apiPost('/api/webMarket/saleSave', body)
      // 保存成功跳供应详情页
      await navigateTo(d?.id ? `/supply/${d.id}` : '/market')
      // 供应分支结束，不执行后面的求购提交
      return
    }
    // 取所有非空的目标单价，用来生成列表上的预算区间
    const prices = form.items
      // 过滤掉没填单价的行
      .map((it: any) => Number(it.unitprice))
      // 只要大于 0 的数字
      .filter((n: number) => Number.isFinite(n) && n > 0)
    // 第一行作为汇总字段的来源，兼容老模板与旧列表
    const first = form.items.filter((it: any) => String(it.productname || '').trim())[0]
    // 组装请求体
    const body: any = {
      // 采购标题
      title: form.title.trim(),
      // 商品名取第一行的产品名
      product_name: String(first.productname).trim(),
      // 所属行业字段已去掉，提交时取第一个可选分类兜底，避免旧接口拦「请选择商品分类」
      cate_id: String(cateOptions.value[0]?.id || ''),
      // 单位固定个，界面已去掉单位字段
      unit: '个',
      // 预算下限取最低单价
      budget_min: prices.length ? Math.min(...prices) : null,
      // 预算上限取最高单价
      budget_max: prices.length ? Math.max(...prices) : null,
      // 补充说明，富文本 HTML
      note: form.content,
      // content 列与 note 保持同一份内容
      content: form.content,
      // 联系人姓名
      name: form.name.trim(),
      // 联系人性别
      sex: Number(form.sex),
      // 发票类型
      fapiao: Number(form.fapiao),
      // 采购类型
      type: Number(form.type),
      // 截止时间转成后端认识的格式
      ctime: form.ctime ? form.ctime.replace('T', ' ') + ':00' : '',
      // 省
      province: form.province,
      // 市
      city: form.city,
      // 区
      county: form.county,
      // 收货地文本
      address: form.address,
      // 整体图片：行级 pic 同步进来，未部署新后端时详情也能显示
      pics: [...new Set([...form.pics, ...form.items.map((it: any) => String(it.pic || '')).filter(Boolean)])],
      // 技术资料
      tech_files: form.tech_files,
      // 联系方式数组
      contacts: buildContacts(),
      // 产品行；model 用产品名兜底，因为后端仍按型号做汇总与去重
      items: form.items
        // 去掉产品名为空的行
        .filter((it: any) => String(it.productname || '').trim())
        // 逐行转成后端字段
        .map((it: any) => ({
          // 产品名
          productname: String(it.productname).trim(),
          // 型号沿用产品名
          model: String(it.productname).trim(),
          // 所属行业字段已去掉，每行带同一个兜底分类，避免旧接口拦截
          cid: String(cateOptions.value[0]?.id || ''),
          // 数量留空表示面议，后端按 0 存
          qty: it.qty === '' ? 0 : Number(it.qty),
          // 单位固定个
          unit: '个',
          // 目标单价
          unitprice: it.unitprice === '' ? '' : Number(it.unitprice),
          // 备注
          remark: String(it.remark || '').trim(),
          // 每行图片
          pic: String(it.pic || '')
        }))
    }
    // 编辑态带上记录 id
    if (isEdit.value) body.id = editId.value
    // 调用统一保存接口
    const d: any = await apiPost('/api/webPurchase/save', body)
    // 保存成功跳详情页
    await navigateTo(d?.id ? `/purchase/${d.id}` : '/user/market/purchase')
  } catch (e: any) {
    // 失败把后端文案显示出来
    errMsg.value = e?.message || '提交失败'
  } finally {
    // 无论成败都解除提交中标记
    saving.value = false
  }
}

// 页面标题与 SEO：发布/编辑页不需要被搜索引擎收录
useHead({
  // 标题按求购/供应与新建/编辑切换
  title: `${isEdit.value ? '编辑' : '发布'}${pageText.value.noun}单 - 供应求购 | 电子元器件之家`,
  // 不索引但允许跟随链接
  meta: [{ name: 'robots', content: 'noindex,follow' }]
})

// 首屏并行取配置与分类，再单独回填编辑数据
await Promise.all([loadForm(), loadCates()])
// 编辑回填放在配置之后，确保下拉选项已经就绪
await loadEdit()
</script>

<style scoped>
.po-page { min-height: 100vh; padding: 20px 0 44px; background: var(--c-bg); }
.po-wrap { max-width: 1080px; }
.po-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
.po-head__ttl { margin: 0; color: var(--c-ink); font-size: var(--fs-xl); font-weight: 800; }
.po-head__sub { margin: 6px 0 0; color: var(--c-muted); font-size: var(--fs-xs); }
.po-head__back { color: var(--c-accent); font-size: var(--fs-xs); text-decoration: none; }
.po-head__back:hover { text-decoration: underline; }
.po-form { display: flex; flex-direction: column; gap: 14px; }
.po-card { padding: 18px 20px 22px; border: 1px solid var(--c-line); border-radius: var(--r-md); background: var(--c-card); box-shadow: var(--sh-soft); }
.po-card__ttl { display: flex; align-items: center; gap: 8px; margin: 0 0 16px; color: var(--c-ink); font-size: var(--fs-sm); font-weight: 700; }
.po-card__ttl::before { content: ''; width: 3px; height: 15px; border-radius: 2px; background: var(--c-accent); }
.po-input { width: 100%; min-width: 0; height: 38px; padding: 0 11px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); color: var(--c-ink); font-family: inherit; font-size: var(--fs-xs); outline: none; }
.po-input:focus { border-color: var(--c-accent); box-shadow: 0 0 0 3px var(--c-accent-soft); }
.po-input--date { width: 230px; }
.po-input--unit { width: 72px; }
.po-input--name { width: 210px; }
.po-table { overflow-x: auto; }
.po-tr { display: grid; grid-template-columns: 1.4fr 100px 110px minmax(220px, 1.6fr) 110px 30px; gap: 8px; align-items: start; min-width: 900px; margin-bottom: 8px; }
.po-tr--head { color: var(--c-muted); font-size: 12.5px; align-items: center; }
.po-tr--head b, .po-label b { color: var(--c-hot); font-weight: 400; }
.po-remark { height: 72px; padding: 8px 11px; line-height: 1.5; resize: vertical; }
.po-pic { display: flex; align-items: center; justify-content: center; width: 110px; height: 72px; overflow: hidden; border: 1px dashed var(--c-line); border-radius: var(--r-sm); color: var(--c-accent); font-size: 12px; cursor: pointer; }
.po-pic img { width: 100%; height: 100%; object-fit: cover; }
.po-del { height: 34px; border: 1px solid var(--c-line); border-radius: var(--r-sm); background: var(--c-card); color: var(--c-muted); font-size: 17px; cursor: pointer; }
.po-del:hover:not(:disabled) { border-color: var(--c-hot); color: var(--c-hot); }
.po-del:disabled { opacity: .35; cursor: default; }
.po-add { margin-top: 6px; padding: 7px 18px; border: 1px dashed var(--c-accent); border-radius: var(--r-sm); background: var(--c-accent-soft); color: var(--c-accent-dark); font-family: inherit; font-size: var(--fs-xs); cursor: pointer; }
.po-row { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 14px; }
.po-label { flex: 0 0 100px; padding-top: 10px; color: var(--c-muted); font-size: var(--fs-xs); text-align: right; }
.po-opts { display: flex; flex-wrap: wrap; gap: 8px; }
.po-opt { padding: 8px 18px; border: 1px solid var(--c-line); border-radius: var(--r-pill); background: var(--c-card); color: var(--c-muted); font-family: inherit; font-size: var(--fs-xs); cursor: pointer; }
.po-opt.is-on { border-color: var(--c-accent); background: var(--c-accent-soft); color: var(--c-accent-dark); font-weight: 600; }
.po-region, .po-editor, .po-name, .po-contact-line { flex: 1 1 auto; min-width: 0; }
.po-hint { margin: 6px 0 0; color: var(--c-label); font-size: 12.5px; }
.po-name { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.po-contact-line { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.po-contact-line .po-input { width: 190px; flex: 0 1 190px; }
.po-or { color: var(--c-label); font-size: var(--fs-xs); }
.po-err { margin: 0; padding: 10px 14px; border: 1px solid var(--c-hot); border-radius: var(--r-sm); background: var(--c-hot-soft); color: var(--c-hot); font-size: var(--fs-xs); }
.po-actions { display: flex; justify-content: center; }
.po-submit { min-width: 180px; height: 44px; border: 0; border-radius: var(--r-sm); background: var(--c-accent); color: #fff; font-family: inherit; font-size: var(--fs-sm); font-weight: 600; cursor: pointer; }
.po-submit:hover { background: var(--c-accent-dark); }
.po-submit:disabled { opacity: .6; cursor: default; }
@media (max-width: 860px) {
  .po-row { flex-direction: column; gap: 6px; }
  .po-label { flex: 0 0 auto; padding-top: 0; text-align: left; }
  .po-input--date, .po-input--name { width: 100%; }
  .po-head { align-items: flex-start; flex-direction: column; }
}
</style>
