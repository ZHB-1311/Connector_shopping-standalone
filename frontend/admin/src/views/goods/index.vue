<template>
  <div class="goods-page">
    <!-- 顶部标题 + 全局操作 -->
    <header class="page-head">
      <div class="page-head__txt">
        <h2>商品管理</h2>
        <p>共 <b class="num">{{ total }}</b> 件商品 · 当前分类：{{ cateLabel }}</p>
      </div>
      <div class="page-head__ops">
        <el-button type="primary" :icon="Plus" @click="openEditor()">添加商品</el-button>
        <el-button :icon="Upload" @click="openImportDialog(load)">产品导入</el-button>
      </div>
    </header>

    <!-- 状态页签 -->
    <section class="panel tabs-panel">
      <div class="tabs">
        <button v-for="t in tabs" :key="t.type" type="button" class="tab"
          :class="{ active: activeTab === t.type }" @click="onTabChange(t.type)">
          {{ t.label }}
          <span v-if="countOf(t) > 0" class="tab__num">{{ countOf(t) }}</span>
        </button>
      </div>
      <div class="latest">最新盖楼码：<b>{{ latestGlm || '-' }}</b></div>
    </section>

    <!-- 筛选 -->
    <section class="panel filter-panel">
      <div class="filter-grid">
        <div class="field">
          <label>商品名称</label>
          <el-input v-model="filters.name" placeholder="商品名称" clearable @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <label>SKU</label>
          <el-input v-model="filters.sku" placeholder="SKU" clearable @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <label>盖楼码</label>
          <el-input v-model="filters.glm" placeholder="盖楼码" clearable @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <!-- 数据来源筛选：输入数字；0商户自建/1自营/2立创/3华秋；空=不限 -->
          <label>数据来源</label>
          <el-input v-model="filters.source" type="number" :min="0" :max="3"
            placeholder="输入数字" clearable style="width:100%"
            @keyup.enter="reload" @clear="reload" />
        </div>
        <div class="field">
          <label>商户</label>
          <SellerSelect v-model="filters.seller_id" width="100%" />
        </div>
        <div class="field">
          <label>商品分类</label>
          <el-tree-select v-model="filters.cate_id" :data="cateTree" node-key="id"
            :props="{ label: 'name', children: 'children' }" check-strictly clearable filterable
            :filter-node-method="filterCateNode"
            placeholder="全部分类" style="width:100%" />
        </div>
        <div class="field">
          <label>添加时间</label>
          <el-date-picker v-model="dateRange" type="daterange" value-format="YYYY-MM-DD"
            range-separator="~" start-placeholder="开始" end-placeholder="结束" style="width:100%" />
        </div>
        <div class="filter-ops">
          <el-button type="primary" :icon="Search" @click="reload">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
        </div>
      </div>
    </section>

    <!-- 列表 -->
    <section class="panel table-panel">
      <DataTable ref="tableRef" :data="list" :loading="loading" :total="total" :page="page"
        :page-size="pageSize" height="calc(100vh - 430px)" @change="onPagerChange"
        @selection-change="onSelect">
        <template #toolbar>
          <div class="toolbar">
            <div class="toolbar__left">
              <el-button :icon="Download" :disabled="!selection.length" @click="openExport">导出</el-button>
              <el-button :icon="Operation" :disabled="!selection.length" @click="openPrivilege()">批量设置</el-button>
              <!-- toggleTimeSort：点一下在「时间↓ 最新在前」/「时间↑ 最早在前」之间切换；未排序时先落到 时间↓ -->
              <el-button :type="filters.sort ? 'primary' : 'default'" @click="toggleTimeSort()">
                时间{{ filters.sort === 2 ? '↑' : '↓' }}
              </el-button>
            </div>
            <div class="toolbar__right">
              <span v-if="selection.length" class="sel">已选 {{ selection.length }} 项</span>
              <template v-if="isRecycle">
                <el-button size="small" type="primary" :disabled="!selection.length" @click="batch('recover')">批量恢复</el-button>
                <el-button size="small" type="danger" :disabled="!selection.length" @click="batch('delgoods')">彻底删除</el-button>
                <el-button size="small" type="danger" plain :icon="Delete" @click="clearAll">清空回收站</el-button>
              </template>
              <template v-else-if="isCheck">
                <el-button size="small" type="success" :disabled="!selection.length" @click="batchExamine">批量审核通过</el-button>
              </template>
              <template v-else>
                <el-button size="small" :disabled="!selection.length" @click="batchShelf(1)">上架</el-button>
                <el-button size="small" :disabled="!selection.length" @click="batchShelf(2)">下架</el-button>
                <el-button size="small" type="warning" :disabled="!selection.length" @click="batchExposure">曝光审核</el-button>
                <el-button size="small" type="danger" :disabled="!selection.length" @click="batch('del')">删除</el-button>
              </template>
            </div>
          </div>
        </template>

        <el-table-column type="selection" width="46" />
        <el-table-column label="商品" min-width="280">
          <template #default="{ row }">
            <div class="gcell">
              <!-- 用浏览器原生 loading=lazy（延迟屏外图的下载），不要用 el-image 的 lazy：
                   后者走 IntersectionObserver，在后台/未聚焦的标签页里帧循环被挂起时不触发 -->
              <el-image v-if="firstImg(row)" :src="firstImg(row)" class="gcell__img" fit="cover" loading="lazy"
                :preview-src-list="imgList(row)" preview-teleported />
              <div v-else class="gcell__img gcell__img--ph">
                <el-icon><Picture /></el-icon>
              </div>
              <div class="gcell__body">
                <!-- 商品名改成新标签页链接，直达前台对应商品的详情页 -->
                <a class="gcell__name gcell__name--link" :href="goodsFrontUrl(row.id)" target="_blank" rel="noopener" :title="row.name">{{ row.name }}</a>
                <div class="gcell__meta">
                  <span class="sku">{{ row.sku || '-' }}</span>
                  <el-tag v-if="Number(row.fl) === 0" size="small" type="warning" effect="plain">未设置参数</el-tag>
                  <el-tag v-if="Number(row.vip) === 1" size="small" type="danger" effect="plain">会员价</el-tag>
                </div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="seller_name" label="所属商户" width="140" show-overflow-tooltip />
        <el-table-column prop="cate" label="商品分类" width="150" show-overflow-tooltip>
          <template #default="{ row }">{{ row.cate || '未分类' }}</template>
        </el-table-column>
        <!-- 包装数/包装单位：bzs=最小包装数量，bzdw=包装单位（编带/管装等），读 sp_goods 同名列 -->
        <el-table-column prop="bzs" label="包装数" width="90" align="right" />
        <el-table-column prop="bzdw" label="包装单位" width="90" align="center" />
        <el-table-column label="价格" width="104" align="right">
          <template #default="{ row }">
            <div class="price num">￥{{ Number(row.price || 0).toFixed(3) }}</div>
            <div class="price-sub num">高 {{ Number(row.highest_price || 0).toFixed(3) }}</div>
          </template>
        </el-table-column>
        <el-table-column label="销量/库存" width="110" align="center">
          <template #default="{ row }">
            <div class="num">{{ row.sales || 0 }}</div>
            <div class="stock" :class="{ warn: Number(row.stock) < 10 }">库存 {{ row.stock ?? 0 }}</div>
          </template>
        </el-table-column>
        <el-table-column v-if="!isRecycle" label="排序" width="170" align="center">
          <template #default="{ row }">
            <div class="sort-cell">
              <!-- 楼层号由后端读时计算（后添加=1F，先添加的顺延），无盖楼码/不在售=0，不允许编辑 -->
              <span class="sort-floor" :title="row.floor > 0 ? '同盖楼码第 ' + row.floor + ' 楼' : '无盖楼码或不在售，无楼层'">{{ row.floor > 0 ? row.floor + 'F' : '0' }}</span>
              <!-- 权重：只有正在编辑的格子才挂 el-input-number，其余行只是纯文本：一页最多只有 1 个输入框，
                   避免原来常驻上百个数字输入框拖垮主线程 -->
              <el-input-number v-if="editingSort === row.id + '-sort'" :model-value="Number(row.sort) || 0"
                size="small" :controls="false" :min="0" style="width:58px" autofocus
                @change="(v) => saveSort(row, v)" @blur="editingSort = ''" />
              <span v-else class="sort-num" @click="editingSort = row.id + '-sort'">{{ Number(row.sort) || 0 }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="90" align="center">
          <template #default="{ row }">
            <el-tag :type="statusType(row)" size="small" effect="light">{{ statusText(row) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column v-if="isRecycle" label="最后更新" width="170" align="center">
          <template #default="{ row }">{{ row.update_time || '-' }}</template>
        </el-table-column>
        <el-table-column label="操作" width="140" fixed="right" align="center">
          <template #default="{ row }">
            <template v-if="isRecycle">
              <el-button link type="primary" @click="rowAction('recover', row)">恢复</el-button>
              <el-button link type="danger" @click="rowAction('delgoods', row)">彻底删除</el-button>
            </template>
            <template v-else-if="isCheck">
              <el-button link type="success" @click="rowExamine(row)">审核通过</el-button>
              <el-button link @click="viewDetail(row)">详情</el-button>
            </template>
            <template v-else>
              <el-button link type="primary" @click="openEditor(row)">编辑</el-button>
              <!-- 用单个共享弹层替代每行一个 el-dropdown（原来 100 行 = 100 个 popper 触发器），大幅减少组件实例 -->
              <el-button link type="primary" @click="openMore(row)">更多</el-button>
            </template>
          </template>
        </el-table-column>
      </DataTable>
    </section>

    <DescriptionsDialog v-model="detailVisible" title="商品详情" :data="current" :fields="detailFields" />

    <WholesaleDialog v-model="wholesaleVisible" :goods-id="wholesaleId" :goods-name="wholesaleName" @saved="load" />

    <el-dialog v-model="privilegeVisible" title="批量设置" width="420px" destroy-on-close>
      <el-form label-width="80px">
        <el-form-item label="字段">
          <el-select v-model="privilege.type" style="width:100%">
            <el-option label="热门" value="is_hot" />
            <el-option label="推荐" value="is_recommend" />
            <el-option label="新品" value="is_new" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="privilege.status" style="width:100%">
            <el-option label="是" :value="1" />
            <el-option label="否" :value="2" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="privilegeVisible = false">取消</el-button>
        <el-button type="primary" @click="submitPrivilege">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="clearanceVisible" title="加入清仓" width="540px" destroy-on-close>
      <el-form label-width="90px">
        <el-form-item label="商品">
          <div class="cl-goods">
            <span class="cl-goods__name">{{ clearanceRow?.name }}</span>
            <span class="cl-goods__sku">{{ clearanceRow?.sku }}</span>
          </div>
        </el-form-item>
        <el-form-item label="折扣" required>
          <el-input-number v-model="clearanceForm.zhe" :min="0.1" :max="10" :step="0.5" :precision="1" />
          <span class="cl-hint">折（7 = 7 折）</span>
        </el-form-item>
        <el-form-item label="清仓原因" required>
          <el-input v-model="clearanceForm.reason" maxlength="100" show-word-limit placeholder="5–100 字" />
        </el-form-item>
        <el-form-item label="成色说明" required>
          <el-input v-model="clearanceForm.condition_desc" maxlength="100" show-word-limit placeholder="2–100 字，如：全新未拆封" />
        </el-form-item>
        <el-form-item label="瑕疵说明">
          <el-input v-model="clearanceForm.defect_desc" type="textarea" :rows="2" maxlength="300" show-word-limit placeholder="选填，≤300 字" />
        </el-form-item>
        <el-form-item label="选项">
          <el-checkbox v-model="clearanceForm.is_show" :true-value="1" :false-value="0">展示</el-checkbox>
          <el-checkbox v-model="clearanceForm.allow_purchase" :true-value="1" :false-value="0">允许购买</el-checkbox>
          <el-checkbox v-model="clearanceForm.is_featured" :true-value="1" :false-value="0">精选</el-checkbox>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="clearanceVisible = false">取消</el-button>
        <el-button type="primary" :loading="clearanceSaving" @click="submitClearance">确定加入</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="moreVisible" title="更多操作" width="320px" destroy-on-close>
      <div class="more-list">
        <el-button link type="primary" @click="onMoreCommand('detail')">查看详情</el-button>
        <el-button link type="primary" @click="onMoreCommand('wholesale')">设置批发价</el-button>
        <el-button link type="primary" @click="onMoreCommand('privilege')">权限设置</el-button>
        <el-button link type="primary" @click="onMoreCommand('clearance')">加入清仓</el-button>
        <el-button link type="danger" @click="onMoreCommand('del')">删除</el-button>
      </div>
    </el-dialog>

    <ExportProductsDialog v-model="exportVisible" :ids="exportIds" />
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  Plus, Search, Refresh, Download, Upload, Delete, Operation, Picture, ArrowDown
} from '@element-plus/icons-vue'
import request from '@/utils/request'
import { pickList, pickTotal } from '@/utils/list'
import DataTable from '@/components/DataTable.vue'
import DescriptionsDialog from '@/components/DescriptionsDialog.vue'
import SellerSelect from '@/components/SellerSelect.vue'
import WholesaleDialog from './components/WholesaleDialog.vue'
import ExportProductsDialog from './components/ExportProductsDialog.vue'
// 产品导入弹窗已提升到 layout 全局挂载（切菜单不销毁），这里只调用打开方法
import { openImportDialog } from '@/composables/useImportDialog'
// 商品新增/编辑已改成顶部页签整页，这里用路由跳转而不是弹窗
import { useRouter } from 'vue-router'

// router：跳转到整页编辑器（列表页本身不缓存，回来会自动重新拉数据）
const router = useRouter()

// goodsFrontUrl：把后台列表的商品 id 拼成前台详情页地址，点商品名时新标签页打开
function goodsFrontUrl(id) {
  // 取当前站点域名（window.location.origin），任意部署站点都能复用
  const origin = location.origin
  // Nuxt 页面文件是 pages/goods/[id].vue，但真实路由是 /goods/:id，不带 .vue
  const path = `/goods/${id}`
  // 拼成完整地址，交给模板里 <a :href> 使用
  return origin + path
}

const tabs = [
  { label: '销售中', type: 2, countKey: 'sellNum' },
  { label: '批发产品', type: 10, countKey: 'wNum' },
  { label: '曝光产品', type: 8, countKey: 'bgNum' },
  { label: '仓库中', type: 3, countKey: 'storeNum' },
  { label: '曝光审核', type: 9, countKey: 'bg1Num' },
  { label: '预警中', type: 4, countKey: 'warningNum' },
  { label: '回收站中', type: 5, countKey: 'delNum' },
  { label: '待审核', type: 6, countKey: 'checkNum' },
  { label: '审核未通过', type: 7, countKey: 'denyNum' }
]

const activeTab = ref(2)
const list = ref([])
const loading = ref(false)
const total = ref(0)
const page = ref(1)
const pageSize = ref(20)
const goodsNum = ref({})
const latestGlm = ref('')
const cateTree = ref([])
const selection = ref([])
const tableRef = ref()
// editingSort：记录当前点开编辑的「权重」格子，值是 `${row.id}-sort`；空串表示没有格子处于编辑态。
// 只有这一行的输入框才会挂载，其余行是纯文本，避免一页常驻上百个 el-input-number。
const editingSort = ref('')
// moreVisible：控制「更多操作」弹层显隐；一个弹层复用给所有行，替代原来每行一个 el-dropdown。
const moreVisible = ref(false)
// moreRow：当前点「更多」的那一行数据，弹层里的按钮都作用在它上面。
const moreRow = ref(null)

const filters = reactive({ name: '', sku: '', glm: '', seller_id: '', cate_id: '', sort: 0, source: '' })
const dateRange = ref([])

const detailVisible = ref(false)
const current = ref(null)

const wholesaleVisible = ref(false)
const wholesaleId = ref(0)
const wholesaleName = ref('')

const privilegeVisible = ref(false)
const privilege = reactive({ type: 'is_hot', status: 1 })
const privilegeIds = ref('')

const clearanceVisible = ref(false)
const clearanceSaving = ref(false)
const clearanceRow = ref(null)
const clearanceForm = reactive({
  zhe: 7,
  reason: '商品清仓处理',
  condition_desc: '全新未拆封',
  defect_desc: '',
  is_show: 1,
  allow_purchase: 1,
  is_featured: 0
})

const exportVisible = ref(false)
const exportIds = ref('')

const isRecycle = computed(() => activeTab.value === 5)
const isCheck = computed(() => activeTab.value === 6)

const cateLabel = computed(() => {
  if (!filters.cate_id) return '全部分类'
  const hit = findCate(cateTree.value, filters.cate_id)
  return hit ? hit.name : '全部分类'
})
function findCate(nodes, id) {
  for (const n of nodes || []) {
    if (String(n.id) === String(id)) return n
    if (n.children?.length) {
      const r = findCate(n.children, id)
      if (r) return r
    }
  }
  return null
}

function countOf(t) {
  return Number(goodsNum.value?.[t.countKey] || 0)
}

// filterCateNode：搜索过滤树节点，名称包含关键词，或任一子节点命中
function filterCateNode(value, data) {
  // 值为空时全部显示，避免清空输入后树消失
  if (!value) return true
  // 关键词统一转小写，与节点名称逐个比较
  const kw = String(value).toLowerCase()
  const name = String(data?.name || '').toLowerCase()
  // 当前节点直接命中就直接显示，不必看子节点
  if (name.includes(kw)) return true
  // 当前节点未命中但子节点有命中，父节点也要保留，否则子命中项无法展示
  return (data?.children || []).some((child) => filterCateNode(value, child))
}

// firstImg：列表格小图地址——优先用后端算好的 400px 缩略图（thumb_img，单张几十 KB），
// 没有再回退轮播原图；点击放大预览仍走 :preview-src-list 的原图列表，不受影响
function firstImg(row) { return (row && row.thumb_img) || (imgList(row)[0] || '') }
// 图片列表来自 slider_image（JSON 字符串），每行渲染会问到 3 次以上（v-if / :src / 预览列表），
// 用 WeakMap 按行对象缓存解析结果，避免同一个 JSON 反复 parse。
const imgCache = new WeakMap()
function imgList(row) {
  if (!row || typeof row !== 'object') return []
  const hit = imgCache.get(row)
  if (hit) return hit
  const list = parseImgList(row)
  imgCache.set(row, list)
  return list
}
function parseImgList(row) {
  const v = row.slider_image || row.sliderImage || row.img
  if (Array.isArray(v)) return v
  if (typeof v === 'string' && v) {
    try { const p = JSON.parse(v); if (Array.isArray(p)) return p } catch (e) {}
    return v.split(',').filter(Boolean)
  }
  return []
}
function statusText(row) {
  if (Number(row.status) === 1) return '待审核'
  if (Number(row.status) === 3) return '未通过'
  return Number(row.is_show) === 1 ? '上架' : '下架'
}
function statusType(row) {
  if (Number(row.status) === 1) return 'warning'
  if (Number(row.status) === 3) return 'danger'
  return Number(row.is_show) === 1 ? 'success' : 'info'
}

const detailFields = [
  { label: 'ID', prop: 'id' },
  { label: 'SKU', prop: 'sku' },
  { label: '商品名', prop: 'name', span: 2 },
  { label: '副标题', prop: 'sub_name', span: 2 },
  { label: '料号', prop: 'glm' },
  { label: '分类', prop: 'cate' },
  { label: '售价', prop: 'price', type: 'money' },
  { label: '历史最高价', prop: 'highest_price', type: 'money' },
  { label: '原价', prop: 'original_price', type: 'money' },
  { label: '成本价', prop: 'cost_price', type: 'money' },
  { label: '邮费', prop: 'postage', type: 'money' },
  { label: '库存', prop: 'stock' },
  { label: '销量', prop: 'sales' },
  { label: '重量', prop: 'weight' },
  { label: '起订量', prop: 'moq' },
  { label: '商户', prop: 'seller_name' },
  { label: '品牌', prop: 'brand' },
  { label: '状态', prop: 'status', type: 'tag', formatter: (d) => statusText(d), tagType: (d) => statusType(d) },
  { label: '创建时间', prop: 'create_time', span: 2 },
  { label: '商品图', prop: 'slider_image', type: 'images', span: 2, formatter: (d) => imgList(d) }
]

async function load() {
  loading.value = true
  try {
    const body = {
      page: page.value, limit: pageSize.value,
      tab_type: activeTab.value, type: 1,
      // 选了数据来源才下发 Product_Source，空=不限（后端按此列等值筛选）
      ...(filters.source !== '' ? { Product_Source: Number(filters.source) } : {}),
      name: filters.name, sku: filters.sku, glm: filters.glm,
      seller_id: filters.seller_id ?? '', cate_id: filters.cate_id ?? '',
      start_time: dateRange.value?.[0] || '', end_time: dateRange.value?.[1] || '',
      sort: filters.sort
    }
    const res = await request.post('/admin/goods/index', body)
    list.value = pickList(res)
    total.value = pickTotal(res, list.value.length)
    if (res?.goodsNum) goodsNum.value = res.goodsNum
    if (res?.glm !== undefined) latestGlm.value = res.glm
    if (Array.isArray(res?.cate) && res.cate.length) cateTree.value = res.cate
  } catch (e) {
    list.value = []
    total.value = 0
  } finally {
    loading.value = false
    selection.value = []
    tableRef.value?.clearSelection()
  }
}

function reload() { page.value = 1; load() }
function reset() {
  Object.assign(filters, { name: '', sku: '', glm: '', seller_id: '', cate_id: '', sort: 0, source: '' })
  dateRange.value = []
  reload()
}
function onTabChange(type) { activeTab.value = type; page.value = 1; load() }
function onPagerChange(p, s) { page.value = p; pageSize.value = s; load() }
function onSelect(rows) { selection.value = rows }
function setTimeSort(sort) { filters.sort = sort; reload() }
/* toggleTimeSort：单个时间排序按钮的点击处理——未排序(0)→时间↓(1)，时间↓→时间↑(2)，时间↑→时间↓ */
function toggleTimeSort() { setTimeSort(filters.sort === 1 ? 2 : 1) }

function viewDetail(row) { current.value = row; detailVisible.value = true }
// openEditor：点「添加商品」或行内「编辑」——跳到整页编辑器，顶部页签自动多开一个
function openEditor(row) {
  // 列表接口下发的「最新盖楼码」带着走，编辑器页头直接展示（直达链接时没有就显示 -）
  const glm = latestGlm.value || ''
  // 新增走 goods/add，编辑带 id 走 goods/edit?id=xxx
  if (row) router.push({ path: '/goods/edit', query: { id: row.id, glm } })
  else router.push({ path: '/goods/add', query: { glm } })
}

// openMore：点某一行的「更多」时打开操作弹层；谁触发——操作列的「更多」按钮，效果——记住该行并弹出操作项。
function openMore(row) {
  // 先把当前行存起来，弹层里的按钮要靠它的 id 定位目标商品
  moreRow.value = row
  // 再打开弹层
  moreVisible.value = true
}

// onMoreCommand：弹层里点某一项时执行对应动作；执行前先收起弹层，避免它盖住后面的确认框。
function onMoreCommand(cmd) {
  // 取出刚才记住的那一行
  const row = moreRow.value
  // 先把弹层收起
  moreVisible.value = false
  // 没有行就什么都不做（防御）
  if (!row) return
  // 复用原来的命令分发逻辑，行为和之前的「更多」下拉完全一致
  onRowCommand(cmd, row)
}

function onRowCommand(cmd, row) {
  if (cmd === 'detail') viewDetail(row)
  else if (cmd === 'wholesale') openWholesale(row)
  else if (cmd === 'privilege') openPrivilege(row)
  else if (cmd === 'clearance') openClearance(row)
  else if (cmd === 'del') rowAction('del', row)
}

function openClearance(row) {
  clearanceRow.value = row
  Object.assign(clearanceForm, {
    zhe: 7,
    reason: '商品清仓处理',
    condition_desc: '全新未拆封',
    defect_desc: '',
    is_show: 1,
    allow_purchase: 1,
    is_featured: 0
  })
  clearanceVisible.value = true
}

async function submitClearance() {
  const reason = (clearanceForm.reason || '').trim()
  const condition = (clearanceForm.condition_desc || '').trim()
  if (reason.length < 5 || reason.length > 100) return ElMessage.warning('清仓原因需 5–100 字')
  if (condition.length < 2 || condition.length > 100) return ElMessage.warning('成色说明需 2–100 字')
  clearanceSaving.value = true
  try {
    await request.post('/admin/clearance/save', {
      goods_id: clearanceRow.value?.id,
      discount_rate: Number((Number(clearanceForm.zhe) / 10).toFixed(4)),
      reason,
      condition_desc: condition,
      defect_desc: (clearanceForm.defect_desc || '').trim(),
      is_enabled: 1,
      is_show: clearanceForm.is_show,
      allow_purchase: clearanceForm.allow_purchase,
      is_featured: clearanceForm.is_featured
    })
    ElMessage.success('已加入清仓')
    clearanceVisible.value = false
  } catch (e) {
    /* request 已提示 */
  } finally {
    clearanceSaving.value = false
  }
}

function openWholesale(row) {
  wholesaleId.value = row.id
  wholesaleName.value = row.name || ''
  wholesaleVisible.value = true
}
function openPrivilege(row) {
  privilegeIds.value = row ? String(row.id) : selectedIds().join(',')
  privilegeVisible.value = true
}

function selectedIds() { return selection.value.map((r) => r.id) }

function confirmBox(text, danger) {
  return ElMessageBox.confirm(text, danger ? '危险操作' : '提示', { type: 'warning' })
}

async function batch(action) {
  const ids = selectedIds().join(',')
  if (!ids) return
  const map = {
    del: { text: '确定将选中商品移入回收站？', url: '/admin/goods/del' },
    recover: { text: '确定恢复选中商品？恢复后商品将直接上架', url: '/admin/goods/recover' },
    delgoods: { text: '确定彻底删除选中商品？商品数据与其图片/资料文件夹将一并删除，不可恢复', url: '/admin/goods/delgoods' }
  }
  const cfg = map[action]
  try { await confirmBox(cfg.text, action === 'delgoods') } catch (e) { return }
  try {
    await request.post(cfg.url, { id: ids })
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

async function rowAction(action, row) {
  const map = {
    del: { text: '确定将商品移入回收站？', url: '/admin/goods/del' },
    recover: { text: '确定恢复该商品？恢复后商品将直接上架', url: '/admin/goods/recover' },
    delgoods: { text: '确定彻底删除该商品？商品数据与其图片/资料文件夹将一并删除，不可恢复', url: '/admin/goods/delgoods' }
  }
  const cfg = map[action]
  try { await confirmBox(cfg.text, action === 'delgoods') } catch (e) { return }
  try {
    await request.post(cfg.url, { id: row.id })
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

async function batchShelf(isShow) {
  const ids = selectedIds().join(',')
  if (!ids) return
  try { await confirmBox(`确定批量${isShow === 1 ? '上架' : '下架'}选中商品？`) } catch (e) { return }
  try {
    await request.post('/admin/goods/shelf', { ids, is_show: isShow })
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

async function batchExamine() {
  const ids = selectedIds().join(',')
  if (!ids) return
  try { await confirmBox('确定审核通过选中商品？') } catch (e) { return }
  try {
    await request.post('/admin/goods/examine', { id: ids, type: 1, remark: '' })
    ElMessage.success('审核通过')
    load()
  } catch (e) {}
}
async function rowExamine(row) {
  try { await confirmBox('确定审核通过该商品？') } catch (e) { return }
  try {
    await request.post('/admin/goods/examine', { id: row.id, type: 1, remark: '' })
    ElMessage.success('审核通过')
    load()
  } catch (e) {}
}

async function batchExposure() {
  const rows = selection.value.slice()
  if (!rows.length) return
  try { await confirmBox(`确定将选中 ${rows.length} 个商品设为曝光？`) } catch (e) { return }
  try {
    for (const r of rows) {
      await request.post('/admin/goods/setExposure', { id: r.id, is_open: 1 })
    }
    ElMessage.success('操作成功')
    load()
  } catch (e) {}
}

// saveSort：排序格子里改「权重」后触发（回车/失焦）；把新值写到 sp_goods.sort，楼层号不在这里改
async function saveSort(row, value) {
  // 发起保存请求，只更新这一行的 sort 字段
  try {
    // POST 到后台的权重更新接口，后端原样落库
    await request.post('/admin/goods/cateSortUpdate', { id: row.id, sort: value })
    // 保存成功后把新值写回行数据，避免整页重新拉列表
    row.sort = value
    // 提示保存成功
    ElMessage.success('排序已更新')
  } catch (e) {}
}

async function submitPrivilege() {
  const ids = privilegeIds.value
  if (!ids) return
  try {
    await request.post('/admin/goods/batchSetPrivilege', { ids, type: privilege.type, status: privilege.status })
    ElMessage.success('设置成功')
    privilegeVisible.value = false
    load()
  } catch (e) {}
}

function openExport() {
  const ids = selectedIds().join(',')
  if (!ids) return
  exportIds.value = ids
  exportVisible.value = true
}

// clearAll：点「清空回收站」时触发；按批循环调接口直到删完（一次删 16000+ 条会 500 超时）
// 已删的批次不会回滚，中断后再次点击可继续
async function clearAll() {
  // 先让用户确认，红色危险弹窗，避免误点
  try { await confirmBox('确定清空回收站？回收站内商品的数据与图片/资料文件夹都会一并删除，不可恢复', true) } catch (e) { return }
  // 记录开始时的回收站总数，用于最后的成功提示
  const totalStart = total.value || 0
  // 累计本次已删条数
  let deleted = 0
  // 连续无进展次数，防止服务端异常时空转重试
  let fails = 0
  // 常驻进度提示，duration:0 表示不自动关闭，循环里手动改文字
  const tip = ElMessage({ message: '正在清空回收站…', duration: 0, type: 'info' })
  try {
    // 死循环，由内部 break 或 throw 退出（删完 / 卡住 / 出错）
    while (true) {
      // 每批最多 200 条；单批给足 10 分钟（每批要删磁盘目录，比普通接口慢）
      const res = await request.post('/admin/goods/clearall', { id: 'all', limit: 200 }, { timeout: 10 * 60 * 1000 })
      // 后端没返回时用空对象兜底
      const data = res || {}
      // 本批删掉的数量：优先用 deleted，没有就数 ids 长度
      const n = Number(data.deleted || (Array.isArray(data.ids) ? data.ids.length : 0))
      // 累计已删
      deleted += n
      // 回收站剩余数量
      const remain = Number(data.remaining ?? 0)
      // 实时刷新进度文字
      tip.message = `正在清空回收站… 已删 ${deleted}，剩余 ${remain}`
      // 剩余为 0 说明清完了
      if (remain <= 0) break
      // 本批一条都没删却有剩余：说明卡住了（权限/文件锁），计数后决定是否放弃
      if (n === 0) {
        fails += 1
        // 连续两批没进展就报错退出，不再无限循环
        if (fails >= 2) throw new Error('有商品未能删除')
      } else {
        // 有进展就把失败计数清零
        fails = 0
      }
    }
    // 全部删完给成功提示
    ElMessage.success(totalStart ? `回收站已清空（共 ${totalStart} 件）` : '回收站已清空')
  } catch (e) {
    // 任一批失败：不自动重试，告诉用户已删多少、可再次点击继续
    ElMessage.warning(`清空中断：已删 ${deleted} 件，可再次点击「清空回收站」继续`)
  } finally {
    // 关掉常驻提示
    tip.close()
    // 无论成功失败都刷新列表和 tab 计数
    load()
  }
}

onMounted(async () => {
  await load()
  await nextTick()
})
</script>

<style scoped>
.goods-page { display: flex; flex-direction: column; gap: 14px; }
.num { font-variant-numeric: tabular-nums; }

.page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.page-head__txt h2 { margin: 0; font-size: 20.5px; color: #1f2d3d; }
.page-head__txt p { margin: 6px 0 0; font-size: 13.5px; color: #909399; }
.page-head__txt p b { color: #409eff; }
.page-head__ops { display: flex; gap: 10px; flex-wrap: wrap; }

.panel { background: #fff; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
.tabs-panel { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 16px; flex-wrap: wrap; }
.tabs { display: flex; gap: 6px; flex-wrap: wrap; }
.tab {
  border: 0; background: transparent; color: #606266; cursor: pointer;
  padding: 6px 12px; border-radius: 16px; font-size: 13.5px; transition: all .15s;
  display: inline-flex; align-items: center; gap: 5px;
}
.tab:hover { background: #f2f6fc; color: #409eff; }
.tab.active { background: #409eff; color: #fff; }
.tab__num {
  min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
  background: rgba(0,0,0,.08); font-size: 11.5px; line-height: 18px; text-align: center;
}
.tab.active .tab__num { background: rgba(255,255,255,.28); }
.latest { font-size: 13.5px; color: #909399; }
.latest b { color: #f56c6c; }

.filter-panel { padding: 14px 16px; }
.filter-grid { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 12px 16px; align-items: end; }
.field { display: flex; flex-direction: column; gap: 6px; }
.field label { font-size: 12.5px; color: #909399; }
.filter-ops { display: flex; gap: 8px; grid-column: -2 / -1; justify-content: flex-end; }

.table-panel { padding: 14px 16px; }
.table-panel :deep(.el-card) { border: 0; box-shadow: none; }
.table-panel :deep(.el-card__body) { padding: 0; }
.toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; width: 100%; }
.toolbar__left, .toolbar__right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sel { font-size: 13.5px; color: #606266; }

.gcell { display: flex; align-items: center; gap: 10px; }
.gcell__img { width: 46px; height: 46px; border-radius: 6px; flex-shrink: 0; }
.gcell__img--ph { display: flex; align-items: center; justify-content: center; background: #f5f7fa; color: #c0c4cc; }
.gcell__body { min-width: 0; }
.gcell__name { color: #303133; line-height: 18px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
/* 商品名链接：保留原来的截断省略号，只加蓝色与悬停下划线提示可点 */
.gcell__name--link { color: #1f6feb; text-decoration: none; }
.gcell__name--link:hover { text-decoration: underline; }
.gcell__meta { display: flex; align-items: center; gap: 8px; margin-top: 4px; }
.gcell__meta .sku { font-size: 12.5px; color: #909399; }

.price { color: #1f6feb; font-weight: 600; }
.price-sub { font-size: 12.5px; color: #a8abb2; }
.stock { font-size: 12.5px; color: #909399; }
.stock.warn { color: #f56c6c; font-weight: 600; }
.sort-cell { display: flex; align-items: center; justify-content: center; gap: 6px; }
.sort-num { cursor: pointer; padding: 0 6px; border-bottom: 1px dashed #dcdfe6; line-height: 22px; }
/* sort-floor：楼层号样式——淡色小字，与可点击的权重数字区分开 */
.sort-floor { color: #909399; font-size: 12.5px; padding: 0 6px; line-height: 22px; }
.more-list { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; }
.export-msg { margin-top: 10px; color: #606266; }
.cl-goods { display: flex; flex-direction: column; line-height: 1.5; }
.cl-goods__name { color: #303133; }
.cl-goods__sku { color: #909399; font-size: 12.5px; }
.cl-hint { margin-left: 10px; color: #909399; font-size: 12.5px; }

@media (max-width: 1400px) {
  .filter-grid { grid-template-columns: repeat(3, minmax(180px, 1fr)); }
}
@media (max-width: 1100px) {
  .filter-grid { grid-template-columns: repeat(2, minmax(160px, 1fr)); }
  .filter-ops { grid-column: auto; justify-content: flex-start; }
}
</style>
