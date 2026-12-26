<template>
  <!-- 未选择 BOM：上传 / 查询 -->
  <div v-if="!bom" class="replace">
    <div class="rep-ban ban-bgimg">
      <div class="container rep" style="display: none">
        <div class="message-div">
          <h2 style="color: #fff">BOM智能配单，给您最优的选择，一键下单</h2>
          <p><span><img :src="img('new_pic01.c11a3fc9.png')"></span>海量现货库存，一站式配单</p>
          <p><span><img :src="img('new_pic02.dbb22caf.png')"></span>智能推荐，优先保证现货与低价，省时省力</p>
          <p><span><img :src="img('new_pic03.c12acd62.png')"></span>随意切换搜索条件，快速同步匹配结果</p>
        </div>
      </div>
    </div>
    <div class="container rep">
      <div class="rep-box bbbm">
        <div class="rep-form">
          <NuxtLink class="manage-bom" to="/user/bom">管理BOM列表</NuxtLink>
          <form id="allProjectFrom" name="allProjectFrom" action="#" method="post" @submit.prevent="loadCode">
            <div class="upload-div">
              <div class="upload-wrapper">
                <div class="layui-col-md12">
                  <div class="layui-card">
                    <div class="layui-card-body">
                      <div id="test-upload-drag" class="layui-upload-drag" @click="fileInput?.click()">
                        <span class="bombnt">上传BOM表</span>
                        <p>点击或将EXCEL文件拖拽到此处</p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="require">
                <p>要求： <i class="icontwo icon-wenjian"></i><a href="/statics/excel/bom.xlsx?v=20261226" class="download-bom">下载BOM表模版</a> </p>
                <p>文件必须是xls、xlsx、csv格式</p>
                <p>文件大小必须小于4MB</p>
                <p>支持电子元件之家的商品编号精确搜索</p>
                <p>为了获得更好的BOM搜索体验，您可以参考模板修改</p>
              </div>
            </div>
          </form>
          <input ref="fileInput" type="file" accept=".xls,.xlsx,.csv" style="display: none" @change="onFile">
          <p v-if="uploadMsg" class="muted" style="margin-top: 10px;">{{ uploadMsg }}</p>
          <div class="clear"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- BOM 明细（华秋形态） -->
  <div v-else class="bomRes">
    <div class="bomHdPos">
      <div class="bomHd" :style="loggedIn ? {} : { background: '#c9c9c9' }">
        <div class="container bomHdCon">
          <h1 class="bomHdCap">
            <span>{{ bomData?.name }}</span>
            <i class="iconfont icon-bianji2"></i>
          </h1>
          <div class="progress-bar is-show">BOM编号：<span id="bom">{{ bomData?.bh }}</span></div>
          <!-- 页头右侧按钮组：DOM 顺序 = 视觉顺序，一键匹配在重新上传左边 -->
          <div class="bomHdBtns">
            <button type="button" class="btn btn-default ft ft-primary" @click="openBatch"><i class="layui-icon">&#xe615;</i>一键匹配</button>
            <button type="button" class="btn btn-default ft ft-default" @click="fileInput?.click()"><i class="layui-icon">&#xe681;</i>重新上传BOM</button>
          </div>
          <div v-if="!loggedIn" class="noLogin onLogin">登陆后，查看所有</div>
        </div>
      </div>
    </div>
    <input ref="fileInput" type="file" accept=".xls,.xlsx,.csv" style="display: none" @change="onFile">
    <p v-if="error" class="text-danger" style="padding: 12px 0;">{{ error }}</p>

    <div class="bomLst">
      <!-- 4 状态标签页 -->
      <div class="bomLst_hd">
        <table>
          <tbody>
            <tr>
              <td>
                <ul class="bomTabs">
                  <li :class="{ 'is-active': activeTab === 'all' }" @click="activeTab='all'">全部(<em>{{ count }}</em>)</li>
                  <li :class="{ 'is-active': activeTab === 'match1' }" @click="activeTab='match1'">完全匹配(<em>{{ match1count }}</em>)</li>
                  <li :class="{ 'is-active': activeTab === 'match2' }" @click="activeTab='match2'">待确认(<em>{{ match2count }}</em>)</li>
                  <li :class="{ 'is-active': activeTab === 'match0' }" @click="activeTab='match0'">无匹配(<em>{{ match0count }}</em>)</li>
                  <li class="bomTabs-add" @click="openAdd"><i class="layui-icon">&#xe654;</i>新增物料</li>
                </ul>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 9 列：复选框 / 图片 / 商品名称 / 型号 / 型号信息 / 参数 / 数量 / 价格 / 操作 -->
      <table class="bomLstTab" cellpadding="0" cellspacing="0">
        <thead>
          <tr>
            <th width="40"><input type="checkbox" @change="toggleAll"></th>
            <th width="100">图片</th>
            <th width="220">商品名称</th>
            <th width="240">型号</th>
            <th width="110">型号信息</th>
            <th width="300">参数</th>
            <th width="110">数量</th>
            <th width="110">价格</th>
            <th width="160">操作</th>
          </tr>
        </thead>
        <tbody id="bomLstTbody">
          <tr v-for="c in filtered" :id="`o${c.keys}`" :key="c.keys">
            <!-- 复选框：仅匹配到商品的行可选 -->
            <td class="v-chk">
              <input v-if="c.isn === 1" v-model="selected" type="checkbox" :value="c.list?.id" class="ckOrder">
            </td>
            <!-- 图片：匹配到商品时显示 sp_goods 主图，未匹配显示占位横线；尺寸交给 CSS 铺满 -->
            <td class="v-img">
              <img v-if="c.isn === 1 && c.list?.imgurl" :src="c.list.imgurl" alt="">
              <span v-else>—</span>
            </td>

            <!-- 商品名称：匹配到商品显示库里的 name，未匹配显示表格里填的型号名称 -->
            <td class="v-name">
              <template v-if="c.isn === 1 && c.list?.name">{{ c.list.name }}</template>
              <template v-else>{{ c.cont?.name || '—' }}</template>
            </td>

            <!-- 型号：模糊匹配时显示匹配型号，多出的字符标橙并提示甄别 -->
            <td class="v2">
              <NuxtLink v-if="c.isn === 1" class="sname" :to="`/goods/${c.list?.id}`" target="_blank">
                <template v-if="c.match === 2">
                  <span class="text-warning">{{ diffPrefix(c) }}</span>{{ c.cont?.sku }}<span class="text-warning">{{ diffSuffix(c) }}</span>
                </template>
                <template v-else>{{ c.cont?.sku || c.cont?.arr }}</template>
              </NuxtLink>
              <span v-else class="text-danger">{{ c.cont?.sku || c.cont?.arr }}</span>
              <div v-if="c.match === 2" class="match-tip">模糊匹配，请核对型号是否一致</div>
              <br><i class="layui-icon icon-xiugai" :data-id="c.keys" title="修改需求" @click="openEdit(c)">&#xe642;</i>
            </td>

            <!-- 型号信息：品牌(seller code) + 分类(一级/二级)，灰色前缀紧凑排版 -->
            <td class="v-modelinfo">
              <template v-if="c.isn === 1">
                <div class="mi-line"><b>品牌</b>{{ c.list?.brandname || '---' }}</div>
                <div class="mi-line"><b>分类</b>{{ c.list?.catename || '---' }}</div>
              </template>
              <span v-else>—</span>
            </td>

            <!-- 参数：sp_goods.attrs 解析出的「名称：值」多行 -->
            <td class="v-rule">
              <template v-if="c.isn === 1 && c.list?.attrrows?.length">
                <div v-for="(line, i) in c.list.attrrows" :key="i">{{ line }}</div>
              </template>
              <span v-else>—</span>
            </td>

            <!-- 数量：该行实际下单数量（默认 10，不低于起订量；一键匹配带数量的按带的数量） -->
            <td class="v-num">{{ rowQty(c) }}</td>

            <!-- 价格：数量 10 对应的梯度价，后端已按 num=10 算好 cprice -->
            <td class="cprice"><span class="text-warning">￥{{ c.isn === 1 ? c.list?.cprice : '—' }}</span></td>

            <!-- 操作：保留更换型号 + 删除 -->
            <td class="moq">
              <div class="bomLst_opbox" style="white-space: nowrap;">
                <a class="iconfont icon-replace" href="javascript:" :data-id="c.keys" :data-sku="c.cont?.sku" @click="openReplace(c)">更换型号</a>
                <button class="iconfont icon-delete" @click="removeRow(c)"><i class="layui-icon">&#xe640;</i></button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 更换型号弹窗（复用 searchBom） -->
    <div class="com-diaBg" :style="{ display: replaceOpen ? 'block' : 'none' }">
      <div class="bomProDia">
        <a class="com-diaClose icon-x iconfont" href="javascript:void(0);" @click="replaceOpen = false"><i class="layui-icon">&#x1006;</i></a>
        <h1>更换型号</h1>
        <div class="bomProDia_con">
          <div class="text-center">
            <div class="bomProDia_srh">
              <input id="searchKey" v-model.trim="searchKey" placeholder="请输入产品型号或相关信息" type="text" @keyup.enter="doSearch">
              <button id="searchBnt" type="button" @click="doSearch">搜索</button>
            </div>
          </div>
          <div class="bomProDia_wrp">
            <table class="c-table-pro is-dia">
              <thead>
                <tr>
                  <th style="text-align: center;" width="216">推荐商品</th>
                  <th style="text-align: center;" width="336">参数</th>
                  <th style="text-align: center;">库存</th>
                  <th style="text-align: center;">单价</th>
                  <th style="text-align: center;">起订量</th>
                  <th style="text-align: center;">结果</th>
                  <th style="text-align: center;">操作</th>
                </tr>
              </thead>
              <tbody id="searchBody">
                <tr v-for="(r, i) in searchList" :key="i">
                  <td style="text-align: center;">{{ r.sku }}</td>
                  <td style="text-align: center;">{{ r.rule }}</td>
                  <td style="text-align: center;">{{ r.stock }}</td>
                  <td style="text-align: center;">￥{{ r.cprice }}</td>
                  <td style="text-align: center;">{{ r.moq }}</td>
                  <td style="text-align: center;">
                    <i v-if="r.match === 1" class="layui-icon color-green">&#x1005;</i>
                    <i v-else class="layui-icon color-red">&#x1007;</i>
                  </td>
                  <td style="text-align: center;"><a href="javascript:" @click="doReplace(r)">替换</a></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- 修改需求 / 新增物料弹窗 -->
    <div class="com-diaBg" :style="{ display: reqOpen ? 'block' : 'none' }">
      <div class="reqDia">
        <a class="com-diaClose icon-x iconfont" href="javascript:void(0);" @click="reqOpen = false"><i class="layui-icon">&#x1006;</i></a>
        <div class="reqDia_body">
          <div class="reqDia_row">
            <label>需求型号/规格<span>*</span></label>
            <input v-model.trim="reqForm.sku" type="text" placeholder="请输入型号或规格">
          </div>
          <div class="reqDia_ft">
            <button type="button" class="reqDia_cancel" @click="reqOpen = false">取消</button>
            <button type="button" class="reqDia_ok" :disabled="reqSaving" @click="saveReq">{{ reqSaving ? '保存中...' : '确定' }}</button>
          </div>
        </div>
      </div>
    </div>

    <!-- 底部固定操作栏：全选 / 已选数 / 总价 / 客服二维码 / 一键下单 -->
    <div class="bomFooterFixed">
      <label class="bff-all"><input type="checkbox" @change="toggleAll"> 全选</label>
      <span>已选择 <em class="text-warning">{{ selectedCount }}</em> 个型号</span>
      <span class="bff-total">总价：<b class="text-danger">￥{{ grandTotal }}</b></span>
      <a class="bff-export" href="javascript:" @click="exportData">导出数据</a>
      <a class="bff-cs" href="javascript:" @click="qrOpen = true">联系客服报整单</a>
      <a class="bff-order" href="javascript:" @click="checkout">一键下单</a>
    </div>

    <!-- 一键匹配弹窗：粘贴一坨文本（一行一条），确定后逐行匹配并追加到明细 -->
    <div class="com-diaBg" :style="{ display: batchOpen ? 'block' : 'none' }">
      <div class="batchDia">
        <a class="com-diaClose icon-x iconfont" href="javascript:void(0);" @click="batchOpen = false"><i class="layui-icon">&#x1006;</i></a>
        <div class="batchDia_body">
          <label class="batchDia_lab">粘贴型号 / 料号，一行一条</label>
          <textarea v-model="batchText" class="batchDia_ta" rows="12" placeholder="示例：&#10;STM32F103C8T6&#10;贴片电容 0402 100nF 50V&#10;AMS1117-3.3 50（末尾数字为数量，不填默认 10）"></textarea>
          <p class="batchDia_tip">每行按「料号 → 型号名称」顺序匹配；已在列表里的料号会自动跳过</p>
          <div class="reqDia_ft">
            <button type="button" class="reqDia_cancel" @click="batchOpen = false">取消</button>
            <button type="button" class="reqDia_ok" :disabled="batchLoading" @click="submitBatch">{{ batchLoading ? '匹配中...' : '开始匹配' }}</button>
          </div>
        </div>
      </div>
    </div>

    <!-- 客服二维码弹窗：点「联系客服报整单」弹出，点遮罩或关闭按钮收起 -->
    <div class="com-diaBg" :style="{ display: qrOpen ? 'block' : 'none' }" @click.self="qrOpen = false">
      <div class="qrDia">
        <a class="com-diaClose icon-x iconfont" href="javascript:void(0);" @click="qrOpen = false"><i class="layui-icon">&#x1006;</i></a>
        <div class="qrDia_body">
          <img :src="qrCodeUrl" alt="客服二维码">
          <p>扫码添加客服，发送整单型号获取报价</p>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup lang="ts">
// 未登录访问 BOM 页面直接跳登录页（和购物车/用户中心同一套 auth 中间件），登录后回到原 BOM 链接
definePageMeta({ middleware: 'auth' })
usePageCss('bom')
const route = useRoute()
const router = useRouter()
const { loggedIn, user } = useAuth()
const { refresh: refreshCart } = useCart()
// 按当前登录账号隔离本地存储的键：换账号后不会把上一个账号的 BOM 编号恢复出来
const lastBomKey = computed(() => `bom_last_bh_${user.value?.id || 0}`)

const img = (n: string) => `/statics/home/default/image/${n}`

const bom = computed(() => String(route.query.bom || ''))
const bomCode = ref('')
const bomData = ref<any>(null)
const list = ref<any[]>([])
// 计数改为从 list 派生：编辑需求/新增物料/删除/更换型号后标签页数字实时同步
const count = computed(() => list.value.length)
const match1count = computed(() => list.value.filter((c) => c.match === 1).length)
const match2count = computed(() => list.value.filter((c) => c.match === 2).length)
const match0count = computed(() => list.value.filter((c) => c.match === 0).length)
const error = ref('')
const uploadMsg = ref('')

// 本地派生状态（不入库，刷新回默认）
const purchaseSet = ref(1)                          // 采购套数
const buyQty = reactive<Record<string, number>>({})   // 最终购买数量（初值=单机用量×套数）
const selected = ref<number[]>([])                  // 选中 goods_id 数组
const activeTab = ref<'all' | 'match1' | 'match2' | 'match0'>('all')
const replaceOpen = ref(false)
const searchKey = ref('')
const searchList = ref<any[]>([])
const replaceTarget = ref<any>(null)
// 修改需求 / 新增物料弹窗状态
const reqOpen = ref(false)
const reqMode = ref<'edit' | 'add'>('edit')
const reqSaving = ref(false)
const reqTarget = ref<any>(null)
const reqForm = reactive({ sku: '', brand: '', arr: '', baozhuang: '' })
// qrOpen：控制客服二维码弹窗的显示，点「联系客服报整单」时打开
const qrOpen = ref(false)
// 一键匹配弹窗：batchOpen 控制显示，batchText 是粘贴的文本，batchLoading 防重复提交
const batchOpen = ref(false)
const batchText = ref('')
const batchLoading = ref(false)
// 客服二维码地址：写成变量供模板动态绑定，避免 Vite 构建时把 /storage 静态路径当模块解析
const qrCodeUrl = '/storage/local/20260113/7eadfe7f620b7bf5eb80c41221c41e36.png'
// 新增行用的递增 keys，保证每行 id/复选框 value 唯一
const nextKey = ref(1)

const fileInput = ref<HTMLInputElement | null>(null)

// 按 activeTab 过滤
const filtered = computed(() => {
  if (activeTab.value === 'all') return list.value
  return list.value.filter((c) => {
    if (activeTab.value === 'match1') return c.match === 1
    if (activeTab.value === 'match2') return c.match === 2
    if (activeTab.value === 'match0') return c.match === 0
    return true
  })
})

// diffPrefix：取匹配型号中需求词之前多出的字符（如 10086→710086 的「7」），用于橙色高亮提示甄别
function diffPrefix(c: any) {
  // 需求词转字符串去空格，为空则不高亮
  const req = String(c?.cont?.sku || '').trim()
  // 匹配到的商品型号转字符串去空格
  const hit = String(c?.list?.sku || '').trim()
  // 匹配型号里找不到需求词时返回空，避免误标
  const idx = hit.indexOf(req)
  if (!req || idx < 0) return ''
  // 返回需求词之前多出的前缀
  return hit.slice(0, idx)
}

// diffSuffix：取匹配型号中需求词之后多出的字符，用于橙色高亮提示甄别
function diffSuffix(c: any) {
  // 需求词转字符串去空格，为空则不高亮
  const req = String(c?.cont?.sku || '').trim()
  // 匹配到的商品型号转字符串去空格
  const hit = String(c?.list?.sku || '').trim()
  // 匹配型号里找不到需求词时返回空，避免误标
  const idx = hit.indexOf(req)
  if (!req || idx < 0) return ''
  // 返回需求词之后多出的后缀
  return hit.slice(idx + req.length)
}

// totalQty：计算该行数量 = 单机用量 × 采购套数（备损列已去掉，不再乘损耗系数）
function totalQty(c: any) {
  // 单机用量缺失时按 1 兜底，避免整行数量为 0 无法下单
  const num = Number(c?.cont?.num || 0) || 1
  // 套数小于 1 时按 1 套计算
  const set = Number(purchaseSet.value) > 0 ? Number(purchaseSet.value) : 1
  // 向上取整，保证不会小于实际需求
  return Math.ceil(num * set)
}

// defaultBuyQty：该行默认购买数量 = 该行需求数量（表格行固定 10，一键匹配可自带数量），但不低于起订量，
// 避免加购被后端起订量校验拦住
function defaultBuyQty(c: any) {
  // 商品起订量可能为空，兜底 0
  const moq = Number(c?.list?.moq || 0) || 0
  // 需求数量取后端解析出的 cont.num，没有就按 10
  const need = Number(c?.cont?.num || 0) || 10
  // 两者取大：数量不低于起订量
  return Math.max(need, moq)
}

// rowQty：表格「数量」列和下单/导出用的该行实际数量，优先取用户当前值，没有就用默认值
function rowQty(c: any) {
  // buyQty 里没有该行（比如刚匹配完还没写入）时回退到默认值，再兜底 10
  return Number(buyQty[c?.keys as string] ?? defaultBuyQty(c)) || 10
}

// rowSubtotal：小计 = 单价 × 该行实际数量（价格是后端按该行数量算好的梯度价）
function rowSubtotal(c: any) {
  // 单价取后端按数量算好的 cprice
  const unit = Number(c?.list?.cprice || 0)
  // 数量取该行实际值
  const n = rowQty(c)
  return (unit * n).toFixed(2)
}

// 总价(含税) = Σ 选中行小计（不二次加税）
const grandTotal = computed(() => {
  let sum = 0
  for (const id of selected.value) {
    const c = list.value.find((x) => x?.list?.id === id)
    if (c) sum += Number(rowSubtotal(c))
  }
  return sum.toFixed(2)
})

const selectedCount = computed(() => selected.value.length)

function loadCode() {
  if (!bomCode.value) return
  router.push({ query: { bom: bomCode.value } })
}

// loadBom：按当前路由里的 bom 编号拉取 BOM 详情并重置本地编辑状态
async function loadBom() {
  error.value = ''
  try {
    const d = await apiGet<any>('/api/webBom/detail', { bom: bom.value })
    bomData.value = d.bomData || null
    list.value = d.list || []
    selected.value = []
    // 记住当前查看的 BOM 编号，切到别的页面再回来自动恢复，不用重新上传
    if (import.meta.client && bom.value) {
      try { localStorage.setItem(lastBomKey.value, bom.value) } catch { /* 隐私模式忽略 */ }
    }
    // 重新计算 keys 计数，后续新增物料从最大 key + 1 开始
    nextKey.value = list.value.reduce((max, c) => Math.max(max, Number(c.keys) || 0), 0) + 1
    // 购买数量初值 = max(总数, 起订量)，避免默认数量小于起订量导致加购失败
    for (const c of list.value) {
      if (c?.list?.id) buyQty[c.keys] = defaultBuyQty(c)
    }
  } catch (e: any) {
    error.value = e?.message || 'BOM 查询失败'
    list.value = []
    // 自动恢复的历史 BOM 若已被删除，清掉本地记录并回到上传页，避免一直卡在报错页
    if (import.meta.client && bom.value) {
      let saved = ''
      try { saved = localStorage.getItem(lastBomKey.value) || '' } catch { /* ignore */ }
      if (saved && saved === bom.value) {
        try { localStorage.removeItem(lastBomKey.value) } catch { /* ignore */ }
        await router.replace({ query: {} })
      }
    }
  }
}

// removeRow：点击行尾删除按钮时移除该行；计数由 computed 自动更新
function removeRow(c: any) {
  list.value = list.value.filter((x) => x !== c)
  // 清理该行的勾选状态，避免总价继续算到已删行
  const gid = c?.list?.id
  if (gid) selected.value = selected.value.filter((id) => id !== gid)
}

function toggleAll(e: Event) {
  const checked = (e.target as HTMLInputElement).checked
  if (checked) {
    selected.value = list.value.filter((c) => c.isn === 1 && c?.list?.id).map((c) => c.list.id)
  } else {
    selected.value = []
  }
}

function openReplace(c: any) {
  replaceOpen.value = true
  replaceTarget.value = c
  searchKey.value = c?.cont?.sku || ''
  searchList.value = []
}

async function doSearch() {
  if (!searchKey.value) return
  try {
    const d: any = await apiGet('/api/webBom/search', { searchKty: searchKey.value, num: 1000, limit: 10 })
    searchList.value = d?.list || d?.data || []
  } catch {
    searchList.value = []
  }
}

// matchRow：修改需求或新增物料后，用 /api/webBom/search 重新匹配该行并回填三态结果
async function matchRow(c: any) {
  // 需求型号为空时直接按无匹配处理
  const sku = String(c?.cont?.sku || '').trim()
  if (!sku) {
    c.isn = 0
    c.match = 0
    c.list = null
    return
  }
  // 先把该行重置为无匹配，接口失败时界面不会留着旧匹配结果
  c.isn = 0
  c.match = 0
  c.list = null
  try {
    // 带品牌先查一次，品牌不匹配时去掉品牌再查，避免品牌填错导致整行搜不到
    let d: any = await apiGet('/api/webBom/search', {
      searchKty: sku,
      brand: c.cont.brand || '',
      num: c.cont.num || 1,
      limit: 5
    })
    let first = Array.isArray(d?.list) && d.list.length ? d.list[0] : null
    if (!first && c.cont.brand) {
      d = await apiGet('/api/webBom/search', {
        searchKty: sku,
        brand: '',
        num: c.cont.num || 1,
        limit: 5
      })
      first = Array.isArray(d?.list) && d.list.length ? d.list[0] : null
    }
    if (first) {
      c.isn = 1
      // 接口 match=1 为精确匹配，其余（模糊命中）需要用户确认，统一显示为待确认 2
      c.match = first.match === 1 ? 1 : 2
      c.list = first
      buyQty[c.keys] = defaultBuyQty(c)
    }
  } catch {
    // 搜索接口异常时保持无匹配状态
  }
}

// 选中替换候选 → 更新该行 match 与 list
function doReplace(r: any) {
  const c = replaceTarget.value
  if (!c) return
  c.list = r
  c.match = r.match === 1 ? 1 : 2
  c.isn = 1
  buyQty[c.keys] = defaultBuyQty(c)
  replaceOpen.value = false
}

// openEdit：点击行内「修改需求」铅笔图标时打开弹窗并回填该行当前需求
function openEdit(c: any) {
  reqMode.value = 'edit'
  reqTarget.value = c
  reqForm.sku = c?.cont?.sku || ''
  reqForm.brand = c?.cont?.brand || ''
  reqForm.arr = c?.cont?.arr || ''
  reqForm.baozhuang = c?.cont?.baozhuang || ''
  reqOpen.value = true
}

// openAdd：点击「新增物料」时打开空白弹窗，确定后插入到明细列表末尾
function openAdd() {
  reqMode.value = 'add'
  reqTarget.value = null
  reqForm.sku = ''
  reqForm.brand = ''
  reqForm.arr = ''
  reqForm.baozhuang = ''
  reqOpen.value = true
}

// saveReq：弹窗点「确定」时校验必填并写回行数据，随后重新匹配该行得出三态结果
async function saveReq() {
  if (!reqForm.sku) {
    toast('请输入需求型号', 'error')
    return
  }
  reqSaving.value = true
  try {
    if (reqMode.value === 'edit' && reqTarget.value) {
      // 修改现有行：只覆盖弹窗里展示的需求字段，保留 xuhao/fenlei/beizhu 与旧单机用量
      const c = reqTarget.value
      c.cont = {
        ...(c.cont || {}),
        sku: reqForm.sku,
        brand: reqForm.brand,
        arr: reqForm.arr,
        baozhuang: reqForm.baozhuang
      }
      await matchRow(c)
    } else {
      // 新增物料：构造一行与后端解析结构一致的数据并追加到列表（数量默认 10，和表格行口径一致）
      const row: any = {
        keys: nextKey.value,
        cont: {
          xuhao: '',
          fenlei: '',
          brand: reqForm.brand,
          sku: reqForm.sku,
          // 型号名称：新增物料只填了型号，名称留空，列表「商品名称」列显示 —
          name: '',
          arr: reqForm.arr,
          baozhuang: reqForm.baozhuang,
          weihao: '',
          num: 10,
          beizhu: ''
        }
      }
      nextKey.value++
      list.value.push(row)
      await matchRow(row)
    }
    reqOpen.value = false
  } finally {
    reqSaving.value = false
  }
}

async function onFile(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0]
  if (!f) return
  uploadMsg.value = ''
  // 未登录不允许上传：先跳登录页，登录后回到当前 BOM 页面
  if (!loggedIn.value) {
    await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  try {
    const fd = new FormData()
    fd.append('file', f)
    // 复用 useApi 的动态反爬 token（浏览器取 cookie、SSR 取上下文），不要写死 'pc'
    const res: any = await $fetch('/api/webBom/upload', { method: 'POST', body: fd, headers: csrfHeaders() })
    if (res?.code === 0) {
      uploadMsg.value = '上传成功，正在解析...'
      const bh = res?.data?.bh
      if (bh) router.push({ query: { bom: bh } })
    } else if (res?.code === 403 || res?.code === 401) {
      // 会话过期时后端返回请登录，同样跳登录页
      await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    } else {
      uploadMsg.value = res?.msg || '上传失败'
    }
  } catch (err: any) {
    uploadMsg.value = err?.data?.msg || err?.message || '上传失败'
  }
}

// addSelected：点击「一键下单」把勾选行加入购物车并跳转购物车；未登录先去登录，未勾选给提示
async function addSelected() {
  // 未登录跳登录页，登录后回跳当前 BOM
  if (!loggedIn.value) {
    await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  // 一个都没勾选时给出明确提示，避免看起来「点了没反应」
  if (!selected.value.length) {
    toast('请先勾选要下单的型号', 'error')
    return
  }
  try {
    await apiPost('/api/webBom/addCart', {
      pid: selected.value,
      num: selected.value.map((id) => {
        const c = list.value.find((x) => x?.list?.id === id)
        return Number(buyQty[c?.keys as string] ?? defaultBuyQty(c)) || 1
      })
    })
    await refreshCart()
    toast('已加入购物车')
    await navigateTo('/cart')
  } catch (e: any) {
    toast(e?.message || '加入失败', 'error')
  }
}

// checkout：把 BOM 勾选商品加入购物车，写入结算 state 后跳订单页显示这些商品
async function checkout() {
  // 未登录先跳登录页，登录后回跳当前 BOM
  if (!loggedIn.value) {
    await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  // 没勾选时给提示，避免点了没反应
  if (!selected.value.length) {
    toast('请先勾选要下单的型号', 'error')
    return
  }
  try {
    // 选中的 goods_id 列表
    const pids = selected.value
    // 每行数量取该行实际数量（默认 10，不低于起订量）
    const nums = pids.map((id) => {
      // 按勾选的 goods_id 找回对应行
      const c = list.value.find((x) => x?.list?.id === id)
      // 没找到行时兜底 10
      return c ? rowQty(c) : 10
    })
    // 调加购接口，返回本次行的 cart_id 与实际单价
    const res: any = await apiPost('/api/webBom/addCart', { pid: pids, num: nums })
    // 刷新购物车角标
    await refreshCart()
    // 取出 cart_id 与单价数组，兼容不同返回结构
    const cartIds: any[] = res?.data?.cart_ids || []
    const prices: any[] = res?.data?.prices || []
    // 按订单页期望结构组装 items，字段与 cart.vue 的 checkout 一致
    const items = pids.map((id, i) => {
      // 找回该行，用于取名称/图片/型号
      const c = list.value.find((x) => x?.list?.id === id)
      return {
        id: id,
        rule_id: 0,
        // 数量与加购时保持一致
        num: nums[i],
        cart_id: Number(cartIds[i]) || 0,
        pinname: '',
        title: c?.list?.name || c?.cont?.sku || '',
        image: c?.list?.imgurl || '',
        sku: c?.list?.sku || c?.cont?.sku || '',
        price: Number(prices[i]) || Number(c?.list?.cprice || 0)
      }
    })
    // 写入结算 state：先取再赋值，确保覆盖购物车页可能写过的旧值（useState 带初始值不会覆盖已存在的 state）
    const checkoutState = useState<any>('checkout', () => null)
    checkoutState.value = items
    // 跳确认订单页
    await navigateTo('/order')
  } catch (e: any) {
    toast(e?.message || '加入失败', 'error')
  }
}

// exportQuote：点击「导出报价单」把勾选行提交后端生成 xlsx，再用浏览器原生 fetch 下载二进制
async function exportQuote() {
  // 未登录先登录
  if (!loggedIn.value) {
    await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  const rows = selected.value.map((id) => {
    const c = list.value.find((x) => x?.list?.id === id)
    return {
      sku: c?.cont?.sku,
      brand: c?.cont?.brand,
      num: Number(buyQty[c?.keys as string] ?? defaultBuyQty(c)) || 1,
      match: c?.match ?? 0,
      goods_id: c?.list?.id,
    }
  })
  // 未勾选时提示
  if (!rows.length) { toast('请先勾选要导出的型号', 'error'); return }
  try {
    // 用原生 fetch 而不是 $fetch：导出返回的是二进制 xlsx，且需要自己检查 JSON 错误包
    const res = await fetch('/api/webBom/export', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', ...csrfHeaders() },
      body: JSON.stringify({ bom: bom.value, rows })
    })
    const ct = res.headers.get('content-type') || ''
    // HTTP 非 2xx 或返回 JSON（如未登录/无数据）时按错误提示处理
    if (!res.ok || ct.includes('application/json')) {
      let msg = '导出失败'
      try {
        const j: any = await res.json()
        msg = j?.msg || j?.message || msg
      } catch { /* 非 JSON 忽略 */ }
      toast(msg, 'error')
      return
    }
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `BOM报价单_${bom.value}.xlsx`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)
  } catch (e: any) {
    toast(e?.message || '导出失败', 'error')
  }
}

// openBatch：点页头「一键匹配」时打开弹窗，并清空上次粘贴的文本
function openBatch() {
  // 每次打开都是干净的输入框，避免误把上次的文本再提交一遍
  batchText.value = ''
  // 显示弹窗
  batchOpen.value = true
}

// submitBatch：点「开始匹配」时把粘贴的文本交给后端逐行匹配，结果追加到明细列表末尾
async function submitBatch() {
  // 去掉首尾空白后为空就不提交
  if (!batchText.value.trim()) {
    toast('请先粘贴要匹配的型号', 'error')
    return
  }
  // 防止连续点击重复提交
  batchLoading.value = true
  try {
    // 后端返回与 BOM 明细同结构的行，以及完全匹配/待确认/无匹配的数量
    const d: any = await apiPost('/api/webBom/batchMatch', { text: batchText.value })
    // 取出行列表，接口异常时按空数组处理
    const rows: any[] = d?.list || []
    // 收集列表里已有的料号（统一大写去空格），用来跳过重复项
    const existed = new Set(list.value.map((c) => String(c?.cont?.sku || '').trim().toUpperCase()))
    // 统计实际追加了几行、跳过几行
    let added = 0
    let skipped = 0
    for (const row of rows) {
      // 该行的料号同样规范化后比对
      const key = String(row?.cont?.sku || '').trim().toUpperCase()
      // 已存在就跳过，不重复占一行
      if (existed.has(key)) {
        skipped++
        continue
      }
      // 登记新料号，防止同一段文本内部的重复行也追加两次
      existed.add(key)
      // 给新行分配唯一 keys（行 id / 复选框依赖它）
      row.keys = nextKey.value++
      // 匹配到的行写入购买数量（需求数量与起订量取大）
      if (row.isn === 1 && row.list?.id) buyQty[row.keys] = defaultBuyQty(row)
      // 追加到明细末尾
      list.value.push(row)
      added++
    }
    // 关闭弹窗
    batchOpen.value = false
    // 切到「全部」标签，保证新追加的行能看到
    activeTab.value = 'all'
    // 用后端统计给出口径明确的提示
    toast(`已添加 ${added} 条：完全匹配 ${d?.match1count ?? 0}、待确认 ${d?.match2count ?? 0}、无匹配 ${d?.match0count ?? 0}` + (skipped ? `，跳过重复 ${skipped} 条` : ''))
  } catch (e: any) {
    // 接口报错时保留弹窗和文本，方便用户重试
    toast(e?.message || '匹配失败', 'error')
  } finally {
    // 无论成功失败都解除按钮禁用
    batchLoading.value = false
  }
}

// downloadXlsx：POST 一个导出接口并把返回的二进制 xlsx 存成文件；返回是否成功
async function downloadXlsx(url: string, body: Record<string, any>, filename: string) {
  // 用原生 fetch 而不是 $fetch：导出返回的是二进制 xlsx，且需要自己检查 JSON 错误包
  const res = await fetch(url, {
    method: 'POST',
    // 带上登录 cookie
    credentials: 'same-origin',
    // 按普通账号口径提交 JSON，并带反爬头
    headers: { 'Content-Type': 'application/json', ...csrfHeaders() },
    // 请求体序列化成 JSON 字符串
    body: JSON.stringify(body)
  })
  // 读响应头里的内容类型，判断是文件还是 JSON 错误包
  const ct = res.headers.get('content-type') || ''
  // HTTP 非 2xx 或返回 JSON（如未登录/无数据）时按错误提示处理
  if (!res.ok || ct.includes('application/json')) {
    // 默认提示
    let msg = '导出失败'
    try {
      // 尝试把响应解析成 JSON 取后端的 msg
      const j: any = await res.json()
      msg = j?.msg || j?.message || msg
    } catch { /* 非 JSON 忽略 */ }
    toast(msg, 'error')
    return false
  }
  // 把响应体读成 Blob
  const blob = await res.blob()
  // 生成临时下载地址
  const urlObj = URL.createObjectURL(blob)
  // 创建一个隐藏的 <a> 触发浏览器下载
  const a = document.createElement('a')
  a.href = urlObj
  // 下载文件名
  a.download = filename
  // 必须挂到文档上才能触发点击
  document.body.appendChild(a)
  a.click()
  // 用完移除
  document.body.removeChild(a)
  // 释放临时地址
  URL.revokeObjectURL(urlObj)
  return true
}

// exportData：点「导出数据」把商品导出成 Excel（图片/商品名称/型号/品牌/数量/价格，图片是嵌入的缩略图）
async function exportData() {
  // 未登录先登录
  if (!loggedIn.value) {
    await navigateTo('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  // 有勾选就只导出勾选的，一个都没勾就导出列表里全部已匹配的行
  const onlySelected = selected.value.length > 0
  // 组装后端要的行：只导出匹配到商品的行（无匹配行没有名称/品牌/价格）
  const rows = list.value
    // 只保留有勾选时被勾中的行
    .filter((c) => (onlySelected ? selected.value.includes(c?.list?.id) : true))
    // 只保留匹配到商品的行
    .filter((c) => c?.isn === 1 && c?.list?.id)
    .map((c) => ({ goods_id: c.list.id, num: rowQty(c) }))
  // 没有可导出的行时提示
  if (!rows.length) { toast('没有可导出的已匹配商品', 'error'); return }
  try {
    // 调导出接口并下载
    const ok = await downloadXlsx('/api/webBom/exportData', { rows }, `BOM数据_${bom.value || Date.now()}.xlsx`)
    // 成功后提示导出了几行
    if (ok) toast(`已导出 ${rows.length} 条`)
  } catch (e: any) {
    toast(e?.message || '导出失败', 'error')
  }
}

useHead({ title: 'BOM配单 - 电子元器件之家' })
if (bom.value) await loadBom()
watch(bom, (v) => {
  if (v) loadBom()
})
// 套数变化 → 购买数量初值同步（仅未手动覆盖的行），同样不低于起订量
watch(purchaseSet, () => {
  for (const c of list.value) {
    if (c?.list?.id) buyQty[c.keys] = defaultBuyQty(c)
  }
})

// onMounted：进入 /bom 未带 bom 参数时，自动恢复上一次看过的 BOM（localStorage）
// 带 ?new=1 时表示用户明确要上传新 BOM，不恢复
onMounted(() => {
  if (route.query.new === '1' || bom.value) return
  let saved = ''
  try { saved = localStorage.getItem(lastBomKey.value) || '' } catch { /* 隐私模式忽略 */ }
  if (saved) {
    router.replace({ query: { bom: saved } })
  }
})
</script>

<style scoped>
/* BOM 图片列：铺满 100px 单元格，居中裁切，浅灰底避免白图突兀 */
.v-img { width: 100px; height: 100px; padding: 0; background: #f7f7f7; }
.v-img img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center; }
.v-img span { display: block; text-align: center; line-height: 100px; color: #999; }

/* 型号信息：灰色前缀 + 紧凑两行 */
.v-modelinfo { text-align: left; font-size: 12px; line-height: 1.6; word-break: break-all; }
.mi-line b { color: #999; font-weight: normal; margin-right: 4px; }

/* 参数列：缩小字号、段间留白，避免密集难读 */
.v-rule { font-size: 12px; line-height: 1.7; word-break: break-all; }
.v-rule div { margin-bottom: 4px; }
.v-rule div:last-child { margin-bottom: 0; }
/* 平板：BOM 明细大表外层横向滚动，弹窗表格同样可滚动 */
@media (max-width: 980px) {
  .bomLst {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .bomLstTab {
    min-width: 900px;
  }
  .bomProDia {
    width: 94%;
    max-width: 94%;
  }
  .bomProDia_wrp {
    overflow-x: auto;
  }
  .c-table-pro.is-dia {
    min-width: 720px;
  }
}
/* 窄屏：上传区竖排、页头按钮不再右浮动、标题字号收小 */
@media (max-width: 760px) {
  .upload-div {
    display: flex;
    flex-direction: column;
  }
  .bomHdCap {
    font-size: 18.5px;
  }
  .bomHdCon {
    padding-left: 12px;
    padding-right: 12px;
  }
  .bomHd .ft {
    float: none;
    display: inline-block;
    margin: 6px 8px 0 0;
  }
  .bomTabs {
    flex-wrap: wrap;
  }
}
/* 手机：表格再收窄，查询输入框占满整行 */
@media (max-width: 480px) {
  .bomLstTab {
    min-width: 780px;
  }
  .bomHdCap {
    font-size: 16.5px;
  }
  .rep-code .inp {
    width: 100%;
  }
}

/* 华秋形态：采购套数输入区 */
.purchase-set {
  float: right;
  margin: 8px 12px 0 0;
  display: flex;
  align-items: center;
  gap: 6px;
}
.purchase-set label {
  margin: 0;
  font-weight: normal;
  color: #fff;
}
.purchase-set .inp {
  width: 80px;
  display: inline-block;
}

/* 4 状态标签页 */
.bomTabs {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  gap: 4px;
}
.bomTabs li {
  cursor: pointer;
  padding: 6px 14px;
  background: #f5f5f5;
  border-radius: 4px;
  color: #666;
}
.bomTabs li.is-active {
  background: #e64545;
  color: #fff;
}
.bomTabs li em {
  font-style: normal;
  margin-left: 2px;
}

/* 新增物料：作为标签页最后一项，靠右对齐 */
.bomTabs-add {
  margin-left: auto;
  background: #e64545;
  color: #fff;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.bomTabs-add:hover { background: #cf3a3a; }

/* 三态配色 */
.color-green { color: #00c050; }
.color-red { color: #e64545; }
.color-orange { color: #ff8800; font-weight: bold; }
.rednote { color: #e64545; }

/* 购买数量输入 */
.v-total input {
  width: 60px;
}
.calc-hint {
  display: block;
  font-size: 11px;
  color: #999;
  margin-top: 2px;
}

/* 底部操作栏：不吸底，固定 1600px 宽居中（窄屏自适应） */
.bomFooterFixed {
  position: static;
  width: 1600px;
  max-width: 100%;
  margin: 16px auto 0;
  min-height: 56px;
  background: #fff;
  border-top: 2px solid #e64545;
  box-shadow: 0 -3px 12px rgba(0,0,0,0.1);
  padding: 10px 24px;
  display: flex;
  align-items: center;
  gap: 22px;
  flex-wrap: wrap;
  font-size: 14px;
}
.bff-all { display: flex; align-items: center; gap: 6px; cursor: pointer; }
.bff-total { margin-left: auto; font-size: 15px; }
.bff-cs {
  color: #0a6fd6;
  text-decoration: none;
  border: 1px solid #0a6fd6;
  border-radius: 4px;
  padding: 7px 14px;
}
.bff-order {
  background: #e64545;
  color: #fff;
  text-decoration: none;
  border-radius: 4px;
  padding: 8px 22px;
  font-weight: 600;
}
.bff-order:hover { background: #cf3a3a; }

/* 客服二维码弹窗 */
.qrDia {
  position: absolute;
  left: 50%; top: 50%;
  width: 320px;
  margin-left: -160px;
  margin-top: -140px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 12px 48px rgba(0,0,0,0.25);
  overflow: hidden;
}
.qrDia_body { padding: 20px; text-align: center; }
.qrDia_body img { width: 220px; height: 220px; object-fit: contain; }
.qrDia_body p { margin: 12px 0 0; color: #666; font-size: 13px; }

/* 底部结算栏 */
.bomFooter {
  position: sticky;
  bottom: 0;
  background: #fff;
  border-top: 2px solid #e64545;
  padding: 12px 16px;
  display: flex;
  align-items: center;
  gap: 18px;
  flex-wrap: wrap;
  box-shadow: 0 -2px 8px rgba(0,0,0,0.08);
}
.bomFooter .grand-total {
  margin-left: auto;
  font-size: 16px;
}
.bomFooter .contact-cs {
  color: #0a6fd6;
  text-decoration: none;
}
.bomRes_add {
  margin-left: 12px;
}
.bomRes_add.onLogin {
  cursor: not-allowed;
  opacity: 0.6;
}

/* 修改需求 / 新增物料弹窗 */
.reqDia {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 420px;
  margin-left: -210px;
  margin-top: -100px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
}
.reqDia_body {
  padding: 26px 28px 28px;
}
.reqDia_row {
  display: flex;
  align-items: center;
  margin-bottom: 12px;
}
.reqDia_row label {
  width: 96px;
  text-align: right;
  margin: 0 10px 0 0;
  color: #333;
  font-size: 13.5px;
  flex: none;
  white-space: nowrap;
}
.reqDia_row label span {
  color: #e64545;
  margin-left: 2px;
}
.reqDia_row input {
  width: 250px;
  flex: none;
  height: 34px;
  border: 1px solid #e4e4e4;
  padding: 0 10px;
  font-size: 13.5px;
  box-sizing: border-box;
  border-radius: 5px;
}
.reqDia_row input:focus {
  outline: none;
  border-color: #e64545;
  box-shadow: 0 0 0 3px rgba(230,69,69,0.12);
}
.reqDia_ft {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}
.reqDia_cancel,
.reqDia_ok {
  height: 34px;
  padding: 0 20px;
  border: 0;
  border-radius: 5px;
  cursor: pointer;
  font-size: 13.5px;
}
.reqDia_cancel {
  background: #f2f2f2;
  color: #666;
}
.reqDia_ok {
  background: #e64545;
  color: #fff;
}
.reqDia_ok:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
/* 弹窗关闭按钮：绝对定位靠右上，加大点击热区与内边距 */
.reqDia .com-diaClose,
.batchDia .com-diaClose,
.qrDia .com-diaClose {
  position: absolute;
  top: 10px;
  right: 10px;
  padding: 6px;
  width: 30px;
  height: 30px;
  line-height: 18px;
  text-align: center;
  font-size: 18px;
  cursor: pointer;
}
/* 模糊匹配甄别提示 */
.match-tip { color: #ff8800; font-size: 11px; line-height: 1.4; }

/* 商品名称列：左对齐、可换行，长名称不撑破表格 */
.v-name { text-align: left; font-size: 12px; line-height: 1.6; word-break: break-all; }

/* 页头按钮组：整体右浮并垂直居中在 56px 高的蓝色页头里。
   旧主题只写了 .bomHdCon>.btn（直接子元素），包进按钮组后吃不到，所以这里补全套 */
.bomHdBtns {
  float: right;
  display: flex;
  align-items: center;
  gap: 10px;
  height: 56px;
}
.bomHdBtns .ft {
  float: none;
  margin: 0;
  height: 34px;
  line-height: 32px;
  padding: 0 16px;
  font-size: 13.5px;
  border-radius: 4px;
  white-space: nowrap;
  cursor: pointer;
  transition: background-color .15s, border-color .15s, color .15s;
}
.bomHdBtns .ft .layui-icon {
  font-size: 14px;
  margin-right: 5px;
  vertical-align: -1px;
}
/* 一键匹配：主操作，红底白字，与页面主色一致 */
.bomHdBtns .ft-primary {
  background: #e64545;
  border: 1px solid #e64545;
  color: #fff;
}
.bomHdBtns .ft-primary:hover {
  background: #cf3a3a;
  border-color: #cf3a3a;
}
/* 重新上传BOM：次操作，白底深灰字 */
.bomHdBtns .ft-default {
  background: #fff;
  border: 1px solid #fff;
  color: #333;
}
.bomHdBtns .ft-default:hover {
  background: #f2f2f2;
  border-color: #e4e4e4;
}
/* 窄屏：按钮组不再右浮，跟在标题下面横排并允许换行 */
@media (max-width: 760px) {
  .bomHdBtns {
    float: none;
    flex-wrap: wrap;
    height: auto;
    margin-top: 6px;
  }
  .bomHdBtns .ft {
    margin: 0 0 6px;
  }
}

/* 底部「导出数据」按钮：与联系客服同款描边样式，放在总价右边 */
.bff-export {
  color: #0a6fd6;
  text-decoration: none;
  border: 1px solid #0a6fd6;
  border-radius: 4px;
  padding: 7px 14px;
}

/* 一键匹配弹窗：比修改需求弹窗更宽更高，放多行文本框 */
.batchDia {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 560px;
  margin-left: -280px;
  margin-top: -230px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
}
.batchDia_body { padding: 30px 28px 28px; }
.batchDia_lab { display: block; color: #333; font-size: 13.5px; margin-bottom: 10px; }
.batchDia_ta {
  display: block;
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #e4e4e4;
  border-radius: 5px;
  padding: 10px;
  font-size: 13.5px;
  line-height: 1.7;
  resize: vertical;
}
.batchDia_ta:focus {
  outline: none;
  border-color: #e64545;
  box-shadow: 0 0 3px rgba(230,69,69,0.3);
}
.batchDia_tip { margin: 10px 0 0; color: #999; font-size: 12px; }
/* 手机：弹窗占满屏宽 */
@media (max-width: 600px) {
  .batchDia {
    width: 94%;
    margin-left: -47%;
  }
}
</style>
