<template>
  <el-card shadow="never">
    <div class="bar">
      <el-input v-model="keyword" placeholder="规格名称" clearable style="width:180px" />
      <el-select v-model="filterCid" placeholder="规格分类" clearable filterable style="width:220px">
        <el-option v-for="c in cateFlat" :key="c.id" :label="c.label" :value="c.id" />
      </el-select>
      <el-button :icon="Search" @click="() => {}">查询</el-button>
      <el-button :icon="Refresh" :loading="loading" @click="load">刷新</el-button>
      <div class="ops">
        <el-button type="primary" :icon="Plus" @click="openTop">添加顶级规格</el-button>
        <span class="tip-text">（绑定分类不能重复）</span>
      </div>
    </div>

    <el-table
      v-loading="loading"
      :data="pagedTree"
      row-key="id"
      border
      stripe
      :row-class-name="rowClassName"
      height="calc(100vh - 245px)"
    >
      <el-table-column label="绑定分类" width="250" class-name="cate-col">
        <template #default="{ row }">
          <span class="cate-badge" :class="'lv-' + levelOf(row.cid)">{{ levelText(row.cid) }}</span>
          <span class="cate-name" :title="catePathOf(row.cid)">{{ catePathOf(row.cid) }}</span>
        </template>
      </el-table-column>
      <el-table-column label="名称" min-width="210">
        <template #default="{ row }">
          <div class="name-wrap">
            <span class="name-cell" :class="{ 'is-parent': isTop(row) }" :title="row.name">{{ row.name }}</span>
            <el-tag
              v-if="isTop(row) && (row.children || []).length"
              size="small"
              effect="plain"
              class="child-count"
            >{{ (row.children || []).length }} 子规格</el-tag>
          </div>
        </template>
      </el-table-column>
      <el-table-column label="规格项 / 规格值" min-width="480">
        <template #default="{ row }">
          <template v-if="(row.items_count || 0) > 0">
            <div class="spec-head">
              <span class="spec-stat">{{ row.items_count }} 项</span>
              <span class="spec-stat">{{ row.values_count }} 个规格值</span>
              <el-link type="primary" :underline="false" class="spec-toggle" @click="toggle(row)">
                {{ isOpen(row.id) ? '收起' : '展开' }}
                <el-icon><ArrowUp v-if="isOpen(row.id)" /><ArrowDown v-else /></el-icon>
              </el-link>
            </div>
            <!-- 收起态：只列规格项名称，一眼看清结构（明细要展开才拉） -->
            <div v-if="!isOpen(row.id)" class="spec-preview">
              <span v-for="(t, ti) in row.item_titles" :key="ti" class="spec-preview__t">{{ t }}</span>
            </div>
            <!-- 展开态：规格项 + 规格值 chip，明细按需请求 /admin/goodsRule/edit -->
            <div v-else class="spec-body">
              <div v-if="detailOf(row.id).loading" class="spec-loading">
                <el-icon class="is-loading"><Loading /></el-icon> 加载中…
              </div>
              <div v-else-if="detailOf(row.id).error" class="spec-empty">
                明细加载失败，<el-link type="primary" :underline="false" @click="fetchDetail(row.id, true)">重试</el-link>
              </div>
              <template v-else>
                <div v-for="it in detailOf(row.id).items" :key="it.id" class="spec-item">
                  <span class="spec-item__k">{{ it.title }}</span>
                  <span class="spec-item__vs">
                    <template v-if="(it.values || []).length">
                      <el-tag
                        v-for="(v, vi) in it.values"
                        :key="vi"
                        size="small"
                        effect="plain"
                        class="spec-chip"
                        :title="chipTitle(it, v)"
                      >{{ chipLabel(it, v) }}</el-tag>
                    </template>
                    <span v-else class="spec-empty">无</span>
                  </span>
                </div>
              </template>
            </div>
          </template>
          <span v-else class="spec-empty">无</span>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="200" fixed="right" align="center">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="success" @click="openChild(row)">子规格</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
      <template #empty><el-empty description="暂无规格模板" :image-size="70" /></template>
    </el-table>
    <el-pagination
      v-model:current-page="currentPage"
      v-model:page-size="pageSize"
      :page-sizes="[20, 50, 100]"
      :total="filteredTree.length"
      layout="total, sizes, prev, pager, next"
      class="spec-pager"
      background
    />
    <div class="pager">共 {{ totalCount }} 条规格</div>

    <el-dialog v-model="dialogVisible" :title="dialogTitle" width="820px" top="6vh" destroy-on-close>
      <el-form ref="formRef" :model="form" label-width="90px" :rules="formRules">
        <el-form-item label="规格名称" prop="name">
          <el-input v-model="form.name" maxlength="55" show-word-limit placeholder="如：记忆卡座" />
        </el-form-item>
        <el-form-item label="绑定分类" prop="cid">
          <el-select v-model="form.cid" filterable style="width:100%" :placeholder="cidPlaceholder">
            <el-option v-for="c in cidOptions" :key="c.id" :label="c.label" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-divider content-position="left">规格项 / 规格值</el-divider>
        <div class="items">
          <div class="items__bar">
            <el-input v-model="itemKeyword" size="small" clearable placeholder="按规格名过滤" style="width:200px" />
            <span class="items__stat">共 {{ form.items.length }} 项</span>
            <el-button link type="primary" @click="expandAll">全部展开</el-button>
            <el-button link type="primary" @click="collapseAll">全部收起</el-button>
            <span class="items__tip">一级模板聚合了各子分类的规格项，条目多时默认收起</span>
          </div>
          <template v-for="(it, ii) in form.items" :key="it._k">
            <div v-if="itemMatched(it)" class="item" :class="{ 'is-open': isItemOpen(it) }">
              <!-- 收起态：只看「项名 + 值数量」，一眼看清结构 -->
              <div class="item__hd">
                <span class="item__idx">{{ ii + 1 }}</span>
                <span class="item__title" :class="{ 'is-empty': !it.title }" :title="it.title">
                  {{ it.title || '（未命名规格项）' }}
                </span>
                <span class="item__count">{{ (it.values || []).length }} 个值</span>
                <el-button link type="primary" @click="toggleItem(it)">{{ isItemOpen(it) ? '收起' : '展开' }}</el-button>
                <el-button link type="danger" :icon="Delete" @click="removeItem(ii)">删除规格项</el-button>
              </div>
              <!-- 展开态才渲染输入控件：几百项时不用为收起项创建上千个 input -->
              <div v-if="isItemOpen(it)" class="item__body">
                <div class="item__name">
                  <el-input v-model="it.title" placeholder="规格名称，如：颜色 / 总PIN数" style="width:260px" />
                </div>
                <div class="item__vals">
                  <div v-for="(v, vi) in it.values" :key="vi" class="val">
                    <el-input v-model="v.value" size="small" placeholder="规格值" style="width:150px" />
                    <el-select
                      v-if="isBrandItem(it)"
                      v-model="v.seller_id"
                      size="small"
                      filterable
                      clearable
                      placeholder="绑定供应商"
                      style="width:210px"
                    >
                      <el-option v-for="s in sellers" :key="s.id" :label="s.name" :value="s.id" />
                    </el-select>
                    <el-button link type="danger" :icon="Close" @click="removeValue(ii, vi)" />
                  </div>
                  <el-button size="small" :icon="Plus" @click="addValue(ii)">添加规格值</el-button>
                </div>
                <p v-if="isBrandItem(it)" class="item__tip">
                  品牌：这里的规格值是立创/华秋抓来的**品牌名单**（连接器、端子、按键开关三个根类目照抄立创类目页，子类目与之逐条一致），
                  本质是品牌字典，供商品参数与品牌绑定使用。
                  每个规格值可绑定供应商（seller_id）：商品按「所属供应商」与品牌值一一对应，商品参数里的「品牌」就是这里绑定的值。
                  ⚠ 前台分类页的「品牌」筛选**不读这份名单** —— 它按该分类在售商品实际所属的供应商聚合，条目数与这里对不上是正常的。
                </p>
              </div>
            </div>
          </template>
          <el-empty v-if="!form.items.length" description="请添加规格项" :image-size="60" />
        </div>
        <el-button type="primary" plain :icon="Plus" style="margin-top:8px" @click="addItem">添加规格项</el-button>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="save">确定</el-button>
      </template>
    </el-dialog>
  </el-card>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Refresh, Delete, Close, Search, ArrowUp, ArrowDown, Loading } from '@element-plus/icons-vue'
import request from '@/utils/request'

const loading = ref(false)
const tree = ref([])
const cateFlat = ref([])
const cateMap = ref({})
const catePath = ref({}) // cid -> [一级名, 二级名, ...]
const keyword = ref('')
const filterCid = ref('')

// 展开态（key = 规格模板 id）。列表接口不再下发规格值明细（曾达 12.8MB），
// 因此默认全部折叠，某行展开时才按需拉该行明细。
const expandedMap = reactive({})
// 明细缓存：ruleId -> { loading, error, items }
const detailMap = reactive({})

const dialogVisible = ref(false)
const saving = ref(false)
const formRef = ref()
const mode = ref('top') // top | child | edit
const parentCid = ref('')
const form = reactive({ id: 0, name: '', cid: '', items: [] })
// 商户全量选项（含虚拟商户）：规格值绑定供应商用
const sellers = ref([])
const sellerNameById = computed(() => {
  const m = {}
  for (const s of sellers.value) m[Number(s.id)] = s.name
  return m
})
// 「品牌」规格项才需要绑定供应商（前台品牌筛选据此判定商品）
const isBrandItem = (it) => String(it?.title || '').includes('品牌')
function chipLabel(it, v) {
  const sid = Number(v.seller_id || 0)
  if (!isBrandItem(it) || !sid) return v.value
  return `${v.value} · ${sellerNameById.value[sid] || '#' + sid}`
}
function chipTitle(it, v) {
  const sid = Number(v.seller_id || 0)
  return isBrandItem(it) && sid ? `已绑定供应商：${sellerNameById.value[sid] || '#' + sid}` : ''
}
const formRules = {
  name: [{ required: true, message: '请填写规格名称', trigger: 'blur' }],
  cid: [{ required: true, message: '请选择绑定分类', trigger: 'change' }]
}

function buildCateFlat(nodes, out = [], depth = 0) {
  for (const n of nodes || []) {
    out.push({ id: n.id, pid: n.pid ?? 0, name: n.name, label: (depth ? '　'.repeat(depth) + '└ ' : '') + n.name })
    if (n.children && n.children.length) buildCateFlat(n.children, out, depth + 1)
  }
  return out
}

function buildCatePath(nodes, trail = []) {
  for (const n of nodes || []) {
    const t = [...trail, n.name]
    catePath.value[n.id] = t
    if (n.children && n.children.length) buildCatePath(n.children, t)
  }
}

function cateName(id) {
  return cateMap.value[id] || (id || '-')
}

// 分类全路径，如「记忆卡座 / SIM卡座」，子分类一眼看出归属
function catePathOf(cid) {
  const p = catePath.value[cid]
  return p && p.length ? p.join(' / ') : cateName(cid)
}

// 层级 = 分类在分类树里的深度
function levelOf(cid) {
  const p = catePath.value[cid]
  return p && p.length ? p.length : 1
}

function levelText(cid) {
  const lv = levelOf(cid)
  return ['一级', '二级', '三级', '四级'][lv - 1] || `L${lv}`
}

const isTop = (row) => Number(row.pid) === 0

function rowClassName({ row }) {
  return isTop(row) ? 'row-parent' : 'row-child'
}

function isOpen(id) { return !!expandedMap[id] }

// 展开某行：首次展开时按需取规格项/规格值明细（用 edit 的 GET，已有接口）
async function toggle(row) {
  const id = row.id
  if (expandedMap[id]) {
    expandedMap[id] = false
    return
  }
  expandedMap[id] = true
  if (detailMap[id] && !detailMap[id].error) return
  await fetchDetail(id)
}

async function fetchDetail(id, force = false) {
  if (detailMap[id] && !detailMap[id].error && !force) return
  detailMap[id] = { loading: true, error: false, items: [] }
  try {
    const d = await request.get('/admin/goodsRule/edit', { params: { id } })
    detailMap[id] = {
      loading: false,
      error: false,
      items: (d.items || []).map((it) => ({
        id: it.id,
        title: it.title,
        values: (it.values || []).map((v) => ({ id: v.id, value: v.value, seller_id: v.seller_id || 0 }))
      }))
    }
  } catch (e) {
    detailMap[id] = { loading: false, error: true, items: [] }
  }
}

function detailOf(id) {
  return detailMap[id] || { loading: true, error: false, items: [] }
}

const topCates = computed(() => cateFlat.value.filter((c) => Number(c.pid) === 0))
const childCatesOf = (cid) => cateFlat.value.filter((c) => Number(c.pid) === Number(cid))

// 所有已绑定分类（去重），用于「绑定分类不能重复」
const usedCids = computed(() => {
  const s = new Set()
  const walk = (ns) => {
    for (const n of ns || []) {
      s.add(Number(n.cid))
      walk(n.children || [])
    }
  }
  walk(tree.value)
  return s
})

const cidOptions = computed(() => {
  if (mode.value === 'edit') return cateFlat.value
  const base = mode.value === 'child' ? childCatesOf(parentCid.value) : topCates.value
  return base.filter((c) => !usedCids.value.has(Number(c.id)))
})

const cidPlaceholder = computed(() => {
  if (mode.value === 'child') return '选择本项下的子分类'
  if (mode.value === 'edit') return '选择分类（一个分类只能有一个规格）'
  return '选择顶级分类（一个分类只能有一个规格）'
})

const dialogTitle = computed(() => {
  if (mode.value === 'edit') return '编辑 · 商品规格'
  if (mode.value === 'child') return '添加子规格'
  return '添加顶级规格'
})

let totalCount = computed(() => {
  let n = 0
  const walk = (ns) => {
    for (const x of ns || []) {
      n++
      walk(x.children || [])
    }
  }
  walk(tree.value)
  return n
})

const filteredTree = computed(() => {
  const kw = keyword.value.trim()
  const cid = filterCid.value
  const apply = (node) => {
    const kids = (node.children || []).map(apply).filter(Boolean)
    const selfCid = !cid || Number(node.cid) === Number(cid)
    const selfKw = !kw || String(node.name || '').includes(kw)
    if (selfCid && selfKw) return { ...node, children: node.children || [] }
    if (kids.length) return { ...node, children: kids }
    return null
  }
  return (tree.value || []).map(apply).filter(Boolean)
})

// pageSize：表格每页展示多少个顶级规格模板，避免一次把全部行渲染进 DOM
const pageSize = ref(50)
// currentPage：当前页码；筛选或重新加载后回到第一页
const currentPage = ref(1)

// pagedTree：按当前页截取过滤后的顶级模板，el-table 只渲染这一页的数据
const pagedTree = computed(() => {
  // 先算出当前页第一条在整个列表里的起始下标
  const start = (currentPage.value - 1) * pageSize.value
  // slice 遇到越界下标会返回空数组，所以这里不需要额外判断
  return filteredTree.value.slice(start, start + pageSize.value)
})

// watchFilters：筛选条件变化时回到第一页，避免停在高页却只筛出少量结果
watch([keyword, filterCid], () => {
  // 页码归 1 后 pagedTree 自动变成第一页数据
  currentPage.value = 1
})

async function load() {
  loading.value = true
  try {
    const res = await request.get('/admin/goodsRule/index')
    const cate = res?.cate || []
    cateFlat.value = buildCateFlat(cate)
    const map = {}
    for (const c of cateFlat.value) map[c.id] = c.name
    cateMap.value = map
    catePath.value = {}
    buildCatePath(cate)
    // 后端 getList 内层又包了一层 dataReturn，真身在 res.list.data.data
    const wrap = res?.list?.data
    const payload = wrap && wrap.data ? wrap.data : wrap
    tree.value = Array.isArray(payload) ? payload : []
    // 重新加载后回到第一页，避免新数据下停在没有内容的旧页
    currentPage.value = 1
    // 明细缓存与展开态跟列表数据同生命周期，重载后失效
    for (const k of Object.keys(detailMap)) delete detailMap[k]
    for (const k of Object.keys(expandedMap)) delete expandedMap[k]
  } catch (e) {
    tree.value = []
  } finally {
    loading.value = false
  }
}

// —— 编辑弹窗：规格项折叠 ——
// 一级模板聚合了几十个子分类的规格项（可达数百项），全展开是一张极长的表单；
// 这里每个规格项做成可折叠卡片：收起只显示「项名 + 值数量」，展开才渲染值编辑控件
const openMap = reactive({})
let itemSeq = 0
const itemKeyword = ref('')

// isItemOpen：某个规格项当前是否展开（默认收起）
const isItemOpen = (it) => !!openMap[it._k]

// toggleItem：点某行的「展开/收起」时翻转该项的折叠状态
function toggleItem(it) {
  openMap[it._k] = !openMap[it._k]
}

// expandAll / collapseAll：顶部「全部展开 / 全部收起」，批量设置所有规格项
function expandAll() {
  for (const it of form.items) openMap[it._k] = true
}
function collapseAll() {
  for (const it of form.items) openMap[it._k] = false
}

// itemMatched：按规格名过滤（大小写不敏感的包含匹配）；关键词为空时全部显示。
// 注意用 v-if 过滤而不是重构数组——removeItem/removeValue 用的是原始下标
function itemMatched(it) {
  const kw = String(itemKeyword.value || '').trim().toLowerCase()
  if (!kw) return true
  return String(it.title || '').toLowerCase().includes(kw)
}

// watchItemKeyword：搜索时自动展开命中的规格项，省得搜到之后还要一个个点开
watch(itemKeyword, (kw) => {
  if (!kw) return
  for (const it of form.items) if (itemMatched(it)) openMap[it._k] = true
})

function resetForm() {
  form.id = 0
  form.name = ''
  form.cid = ''
  form.items = []
  itemKeyword.value = ''
  for (const k of Object.keys(openMap)) delete openMap[k]
}

// newItem：新建一个空白规格项。_k 是前端临时 key（不用下标，避免删除后折叠状态错位）
function newItem() {
  return { _k: ++itemSeq, title: '', values: [{ id: 0, value: '', seller_id: 0 }] }
}

function openTop() {
  resetForm()
  mode.value = 'top'
  form.items = [newItem()]
  openMap[form.items[0]._k] = true   // 只有一项，直接展开
  dialogVisible.value = true
}

function openChild(row) {
  resetForm()
  mode.value = 'child'
  parentCid.value = row.cid
  form.items = [newItem()]
  openMap[form.items[0]._k] = true   // 只有一项，直接展开
  dialogVisible.value = true
}

function openEdit(row) {
  resetForm()
  mode.value = 'edit'
  dialogVisible.value = true
  request
    .get('/admin/goodsRule/edit', { params: { id: row.id } })
    .then((d) => {
      form.id = d.id
      form.name = d.name
      form.cid = d.cid
      form.items = (d.items || []).map((it) => ({
        _k: ++itemSeq,
        id: it.id,
        title: it.title,
        values: (it.values || []).map((v) => ({ id: v.id, value: v.value, seller_id: v.seller_id || 0 }))
      }))
      // 条目少的模板（≤10 项）默认全展开；多的默认全收起（一级聚合模板会到几百项）
      if (form.items.length <= 10) expandAll()
    })
    .catch(() => {})
}

function addItem() {
  const it = newItem()
  openMap[it._k] = true
  form.items.push(it)
}
function removeItem(i) {
  form.items.splice(i, 1)
}
function addValue(i) {
  form.items[i].values.push({ id: 0, value: '', seller_id: 0 })
}
function removeValue(i, j) {
  form.items[i].values.splice(j, 1)
}

async function save() {
  try {
    await formRef.value.validate()
  } catch (e) {
    return
  }
  const items = form.items
    .map((it) => ({
      id: it.id || 0,
      title: String(it.title || '').trim(),
      values: (it.values || [])
        .map((v) => ({ id: v.id || 0, value: String(v.value || '').trim(), seller_id: Number(v.seller_id || 0) || 0 }))
        .filter((v) => v.value)
    }))
    .filter((it) => it.title)
  if (!items.length) {
    ElMessage.warning('请至少添加一个规格项')
    return
  }
  for (const it of items) {
    if (!it.values.length) {
      ElMessage.warning(`规格项「${it.title}」的规格值不能为空`)
      return
    }
  }

  const p = new URLSearchParams()
  if (mode.value === 'edit') p.append('id', form.id)
  p.append('name', form.name)
  p.append('cid', form.cid)
  items.forEach((it, i) => {
    if (it.id) p.append(`items[${i}][id]`, it.id)
    p.append(`items[${i}][title]`, it.title)
    it.values.forEach((v, j) => {
      if (v.id) p.append(`items[${i}][values][${j}][id]`, v.id)
      p.append(`items[${i}][values][${j}][value]`, v.value)
      p.append(`items[${i}][values][${j}][seller_id]`, v.seller_id || 0)
    })
  })

  saving.value = true
  try {
    await request.post(mode.value === 'edit' ? '/admin/goodsRule/edit' : '/admin/goodsRule/add', p)
    ElMessage.success(mode.value === 'edit' ? '保存成功' : '添加成功')
    dialogVisible.value = false
    load()
  } catch (e) {
    /* 拦截器已提示 */
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`确定删除规格「${row.name}」？`, '提示', { type: 'warning' })
  } catch (e) {
    return
  }
  try {
    await request.get('/admin/goodsRule/del', { params: { id: row.id } })
    ElMessage.success('删除成功')
    load()
  } catch (e) {
    /* ignore */
  }
}

async function loadSellers() {
  try {
    const d = await request.get('/admin/seller/options')
    sellers.value = Array.isArray(d) ? d : (d?.data || [])
  } catch (e) {
    sellers.value = []
  }
}

onMounted(() => {
  load()
  loadSellers()
})
</script>

<style scoped>
.bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.ops { margin-left: auto; display: flex; align-items: center; gap: 8px; }
.tip-text { color: #909399; font-size: 12.5px; }
.pager { margin-top: 12px; display: flex; justify-content: flex-end; color: #909399; font-size: 13.5px; }
.spec-pager { margin-top: 12px; justify-content: flex-end; }

/* 一级行左侧主色竖条 */
:deep(.el-table__body tr.row-parent > td.el-table__cell:first-child) {
  box-shadow: inset 3px 0 0 0 var(--el-color-primary);
}
:deep(.el-table__body tr.row-child > td.el-table__cell:first-child) {
  box-shadow: inset 3px 0 0 0 var(--el-border-color);
}

/* 绑定分类列：层级徽标 + 分类面包屑，与树箭头同排 */
:deep(.cate-col .cell) { display: flex; align-items: center; }
.cate-badge {
  flex: 0 0 auto;
  display: inline-block;
  padding: 0 6px;
  margin-right: 6px;
  height: 20px;
  line-height: 20px;
  border-radius: 3px;
  font-size: 12.5px;
  font-weight: 600;
}
.cate-badge.lv-1 { background: var(--el-color-primary); color: #fff; }
.cate-badge.lv-2 { background: var(--el-color-success-light-8); color: var(--el-color-success); }
.cate-badge.lv-3 { background: var(--el-color-warning-light-8); color: var(--el-color-warning); }
.cate-badge.lv-4 { background: var(--el-color-info-light-8); color: var(--el-color-info); }
.cate-name {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #606266;
}

.name-wrap { display: flex; align-items: center; gap: 6px; min-width: 0; }
.name-cell {
  flex: 0 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #303133;
}
.name-cell.is-parent { font-weight: 600; color: #303133; }
.child-count { flex: 0 0 auto; margin: 0; }

/* 规格项 / 规格值 */
.spec-head { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
.spec-stat {
  display: inline-block;
  padding: 0 6px;
  height: 20px;
  line-height: 20px;
  border-radius: 3px;
  font-size: 12.5px;
  color: #606266;
  background: #f4f4f5;
}
.spec-toggle { font-size: 13.5px; }
.spec-toggle .el-icon { margin-left: 2px; vertical-align: -2px; }

.spec-preview {
  color: #909399;
  font-size: 13.5px;
  line-height: 1.7;
  word-break: break-all;
}
.spec-preview__t { margin-right: 12px; }
.spec-preview__t::before { content: '· '; color: #c0c4cc; }

.spec-body { display: flex; flex-direction: column; gap: 6px; }
.spec-loading { display: flex; align-items: center; gap: 6px; color: #909399; font-size: 13.5px; }
.spec-item {
  display: grid;
  grid-template-columns: 96px 1fr;
  gap: 2px 10px;
  align-items: start;
  line-height: 22px;
}
.spec-item__k { color: #303133; font-weight: 600; font-size: 13.5px; word-break: break-all; }
.spec-item__vs { display: flex; flex-wrap: wrap; gap: 4px; min-width: 0; }
.spec-chip { flex: 0 0 auto; margin: 0; }
.spec-empty { color: #c0c4cc; }

.items { display: flex; flex-direction: column; gap: 8px; }
/* 顶部工具栏：过滤 + 全部展开/收起 */
.items__bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 2px; }
.items__stat { color: #606266; font-size: 13px; }
.items__tip { color: #909399; font-size: 12.5px; }
.item { border: 1px solid #ebeef5; border-radius: 6px; padding: 8px 12px; background: #fafafa; }
.item.is-open { background: #fff; }
.item__hd { display: flex; align-items: center; gap: 10px; }
.item__title {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #303133;
  font-weight: 600;
}
.item__title.is-empty { color: #c0c4cc; font-weight: 400; }
.item__count { flex: 0 0 auto; color: #909399; font-size: 12.5px; }
.item__body { margin-top: 10px; }
.item__name { margin-bottom: 8px; }
.item__idx { flex: 0 0 auto; width: 22px; height: 22px; line-height: 22px; text-align: center; border-radius: 50%; background: #409eff; color: #fff; font-size: 12.5px; }
.item__vals { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.item__tip { margin: 6px 0 0; color: #909399; font-size: 12.5px; line-height: 1.6; }
.val { display: inline-flex; align-items: center; gap: 4px; }
</style>
