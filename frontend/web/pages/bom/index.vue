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
                <p>要求： <i class="icontwo icon-wenjian"></i><a href="/statics/excel/bom.xlsx?v=20261221" class="download-bom">下载BOM表模版</a> </p>
                <p>文件必须是xls、xlsx、csv格式</p>
                <p>文件大小必须小于4MB</p>
                <p>支持电子元件之家的商品编号精确搜索</p>
                <p>为了获得更好的BOM搜索体验，您可以参考模板修改</p>
              </div>
            </div>
          </form>
          <input ref="fileInput" type="file" accept=".xls,.xlsx,.csv" style="display: none" @change="onFile">
          <div class="rep-code" style="margin-top: 16px;">
            <input v-model.trim="bomCode" class="layui-input inp" placeholder="或输入BOM编号查询" @keyup.enter="loadCode">
            <span class="ser" @click="loadCode">查询</span>
          </div>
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
          <button type="button" class="fr btn btn-default ft" @click="fileInput?.click()"><i class="layui-icon">&#xe681;</i> 重新上传BOM</button>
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
                </ul>
              </td>
              <td style="text-align: right; float: right; margin-top: 10px; font-size: 14.5px;">
                <a class="operation-btn editNum" href="javascript:" style="display: none;"><i class="layui-icon">&#xe6b2;</i>修改采购数量<span></span></a>
                <a class="operation-btn" href="javascript:" @click.prevent="openAdd"><i class="layui-icon">&#xe654;</i>新增物料</a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 7 列：图片 / 需求型号 / 型号信息 / 参数 / 数量 / 价格 / 操作 -->
      <table class="bomLstTab" cellpadding="0" cellspacing="0">
        <thead>
          <tr>
            <th width="100">图片</th>
            <th width="240">需求型号/规格</th>
            <th width="300">型号信息</th>
            <th width="300">参数</th>
            <th width="110">数量</th>
            <th width="110">价格</th>
            <th width="160">操作</th>
          </tr>
        </thead>
        <tbody id="bomLstTbody">
          <tr v-for="c in filtered" :id="`o${c.keys}`" :key="c.keys">
            <!-- 图片：匹配到商品时显示 sp_goods 主图，未匹配显示占位横线 -->
            <td class="v-img">
              <img v-if="c.isn === 1 && c.list?.imgurl" :src="c.list.imgurl" width="60" height="60" alt="">
              <span v-else>—</span>
            </td>

            <!-- 需求型号/规格：点型号跳商品详情，未匹配时只显示文字 -->
            <td class="v2">
              <NuxtLink v-if="c.isn === 1" class="sname" :to="`/goods/${c.list?.id}`" target="_blank">{{ c.cont?.sku || c.cont?.arr }}</NuxtLink>
              <span v-else class="text-danger">{{ c.cont?.sku || c.cont?.arr }}</span>
              <br><i class="layui-icon icon-xiugai" :data-id="c.keys" title="修改需求" @click="openEdit(c)">&#xe642;</i>
            </td>

            <!-- 型号信息：品牌 + 分类，都来自 sp_goods（封装字段已去掉） -->
            <td class="v-modelinfo">
              <template v-if="c.isn === 1">
                品牌：{{ c.list?.brandname || '---' }}<br>
                分类：{{ c.list?.catename || '---' }}
              </template>
              <span v-else>—</span>
            </td>

            <!-- 参数：sp_goods 的 rule（快捷参数） -->
            <td class="v-rule">{{ c.isn === 1 ? (c.list?.rule || '—') : '—' }}</td>

            <!-- 数量：固定 1000（示例口径） -->
            <td class="v-num">1000</td>

            <!-- 价格：数量 1000 对应的梯度价，后端已按 num=1000 算好 cprice -->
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
        <h1>{{ reqMode === 'add' ? '新增物料' : '修改需求' }}</h1>
        <div class="reqDia_body">
          <div class="reqDia_row">
            <label>需求型号/规格<span>*</span></label>
            <input v-model.trim="reqForm.sku" type="text" placeholder="请输入需求型号或规格参数">
          </div>
          <div class="reqDia_row">
            <label>品牌</label>
            <input v-model.trim="reqForm.brand" type="text" placeholder="选填，精确匹配时用于限定品牌">
          </div>
          <div class="reqDia_row">
            <label>参数描述</label>
            <input v-model.trim="reqForm.arr" type="text" placeholder="选填">
          </div>
          <div class="reqDia_row">
            <label>封装</label>
            <input v-model.trim="reqForm.baozhuang" type="text" placeholder="选填">
          </div>
          <div class="reqDia_ft">
            <button type="button" class="reqDia_cancel" @click="reqOpen = false">取消</button>
            <button type="button" class="reqDia_ok" :disabled="reqSaving" @click="saveReq">{{ reqSaving ? '保存中...' : '确定' }}</button>
          </div>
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

// totalQty：计算该行数量 = 单机用量 × 采购套数（备损列已去掉，不再乘损耗系数）
function totalQty(c: any) {
  // 单机用量缺失时按 1 兜底，避免整行数量为 0 无法下单
  const num = Number(c?.cont?.num || 0) || 1
  // 套数小于 1 时按 1 套计算
  const set = Number(purchaseSet.value) > 0 ? Number(purchaseSet.value) : 1
  // 向上取整，保证不会小于实际需求
  return Math.ceil(num * set)
}

// defaultBuyQty：计算该行默认购买数量，取「总数」与商品起订量(moq)的较大值，避免加购被后端起订量校验拦住
function defaultBuyQty(c: any) {
  // 商品起订量可能为空，兜底 0
  const moq = Number(c?.list?.moq || 0) || 0
  // 购买数量至少满足起订量
  return Math.max(totalQty(c), moq)
}

// 小计(含税) = 单价(含税) × 购买数量
function rowSubtotal(c: any) {
  const unit = Number(c?.list?.cprice || 0)
  const n = Number(buyQty[c.keys] ?? totalQty(c))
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
      // 新增物料：构造一行与后端解析结构一致的数据并追加到列表（表单不再有单机用量，默认 1）
      const row: any = {
        keys: nextKey.value,
        cont: {
          xuhao: '',
          fenlei: '',
          brand: reqForm.brand,
          sku: reqForm.sku,
          arr: reqForm.arr,
          baozhuang: reqForm.baozhuang,
          weihao: '',
          num: 1000,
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
  width: 460px;
  margin-left: -230px;
  margin-top: -220px;
  background: #fff;
  border-radius: 4px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
}
.reqDia > h1 {
  background: #f2f2f2;
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  border-bottom: 1px solid #e5e5e5;
  height: 46px;
  line-height: 45px;
  padding: 0 30px;
  border-radius: 4px 4px 0 0;
}
.reqDia_body {
  padding: 20px 30px 24px;
}
.reqDia_row {
  display: flex;
  align-items: center;
  margin-bottom: 12px;
}
.reqDia_row label {
  width: 80px;
  text-align: right;
  margin: 0 10px 0 0;
  color: #333;
  font-size: 13.5px;
  flex: none;
}
.reqDia_row label span {
  color: #e64545;
  margin-left: 2px;
}
.reqDia_row input {
  flex: 1;
  height: 34px;
  border: 1px solid #e4e4e4;
  padding: 0 10px;
  font-size: 13.5px;
  box-sizing: border-box;
  border-radius: 2px;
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
  border-radius: 2px;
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
</style>
